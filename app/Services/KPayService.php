<?php

namespace App\Services;

use App\Exceptions\KPayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client du prestataire de paiement KPay (Mobile Money, carte bancaire, PayPal).
 *
 * Référence : docs-kpay.md
 * - URL de base unique : https://admin.kpay.site
 * - Authentification par en-têtes X-API-Key et X-Secret-Key
 * - L'environnement (sandbox/production) est déduit du préfixe de la clé d'API
 *
 * Aucune clé n'est écrite en dur : tout provient de config/kpay.php,
 * lui-même alimenté par les variables d'environnement.
 */
class KPayService
{
    /**
     * Statuts terminaux d'une transaction KPay.
     */
    public const TERMINAL_STATUSES = ['COMPLETED', 'FAILED', 'CANCELLED', 'REFUNDED'];

    /**
     * En-têtes / champs à masquer dans les journaux.
     */
    protected const MASKED_KEYS = [
        'x-api-key',
        'x-secret-key',
        'authorization',
        'api_key',
        'apikey',
        'secret_key',
        'secretkey',
        'accesstoken',
        'access_token',
        'sig',
        'signature',
    ];

    /**
     * Construit un client HTTP préconfiguré (en-têtes, timeouts, réessais).
     *
     * Réessais : uniquement sur 429 et 5xx (ainsi que sur les erreurs réseau),
     * avec un backoff exponentiel 1 s / 2 s / 4 s conformément à la doc.
     */
    protected function client(): PendingRequest
    {
        $this->assertConfigured();

        $baseDelay = max(100, (int) config('kpay.retry_base_delay', 1000));

        return Http::baseUrl(rtrim((string) config('kpay.base_url'), '/'))
            ->withHeaders([
                'X-API-Key' => (string) config('kpay.api_key'),
                'X-Secret-Key' => (string) config('kpay.secret_key'),
                'Accept' => 'application/json',
            ])
            ->asJson()
            ->timeout((int) config('kpay.timeout', 30))
            ->connectTimeout((int) config('kpay.connect_timeout', 10))
            ->retry(
                max(1, (int) config('kpay.retry_times', 3)),
                // Backoff exponentiel : 1 s, 2 s, 4 s… en respectant Retry-After si présent.
                function (int $attempt, ?Throwable $exception = null) use ($baseDelay): int {
                    $retryAfter = $this->retryAfterMilliseconds($exception);

                    return $retryAfter ?? (int) ($baseDelay * (2 ** max(0, $attempt - 1)));
                },
                // On ne réessaie QUE sur 429 / 5xx / erreur réseau.
                function (Throwable $exception): bool {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException && $exception->response !== null) {
                        $status = $exception->response->status();

                        return $status === 429 || $status >= 500;
                    }

                    return false;
                },
                // On ne laisse pas le client lever : les erreurs sont traduites
                // en KPayException par handleResponse().
                false
            );
    }

    // -----------------------------------------------------------------
    // Paiements (encaissements)
    // -----------------------------------------------------------------

    /**
     * Initie un paiement Mobile Money en mode USSD (push sur le téléphone).
     *
     * Champs attendus : amount, provider, phoneNumber, externalId,
     * description, customerName, customerEmail, metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function initUssdPayment(array $data): array
    {
        $amount = $this->normalizeAmount($data['amount'] ?? null);
        $phoneNumber = $this->normalizePhoneNumber((string) ($data['phoneNumber'] ?? ''));
        $provider = (string) ($data['provider'] ?? config('kpay.default_provider'));
        $externalId = (string) ($data['externalId'] ?? '');

        if ($amount < (int) config('kpay.min_amount', 50)) {
            throw new KPayException(
                'Le montant est inférieur au minimum autorisé (' . config('kpay.min_amount', 50) . ' ' . config('kpay.currency', 'XAF') . ').'
            );
        }

        if ($phoneNumber === '') {
            throw new KPayException('Le numéro de téléphone Mobile Money est obligatoire pour un paiement USSD.');
        }

        if ($externalId === '') {
            throw new KPayException("L'identifiant de transaction (externalId) est obligatoire.");
        }

        // En mode USSD, provider + phoneNumber sont REQUIS ; returnUrl est interdit.
        $payload = array_filter([
            'amount' => $amount,
            'provider' => $provider,
            'phoneNumber' => $phoneNumber,
            'externalId' => $externalId,
            'description' => $data['description'] ?? null,
            'customerName' => $data['customerName'] ?? null,
            'customerEmail' => $data['customerEmail'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return $this->request('POST', '/api/v1/payments/init', $payload, 'init_ussd_payment');
    }

    /**
     * Initie un paiement via la passerelle hébergée KPay (carte / PayPal /
     * choix de l'opérateur par le client).
     *
     * IMPORTANT : en mode GATEWAY, phoneNumber / provider / customerName sont
     * INTERDITS ; returnUrl est REQUIS.
     *
     * Champs attendus : amount, externalId, returnUrl, cancelUrl,
     * paymentMethod (CARD|PAYPAL|null), customerEmail, metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function initGatewayPayment(array $data): array
    {
        $amount = $this->normalizeAmount($data['amount'] ?? null);
        $externalId = (string) ($data['externalId'] ?? '');
        $returnUrl = (string) ($data['returnUrl'] ?? config('kpay.return_url'));
        $cancelUrl = $data['cancelUrl'] ?? config('kpay.cancel_url');
        $paymentMethod = $data['paymentMethod'] ?? null;

        if ($amount < (int) config('kpay.min_amount', 50)) {
            throw new KPayException(
                'Le montant est inférieur au minimum autorisé (' . config('kpay.min_amount', 50) . ' ' . config('kpay.currency', 'XAF') . ').'
            );
        }

        if ($externalId === '') {
            throw new KPayException("L'identifiant de transaction (externalId) est obligatoire.");
        }

        if ($returnUrl === '') {
            throw new KPayException("L'URL de retour (returnUrl) est obligatoire pour un paiement par passerelle.");
        }

        if ($paymentMethod !== null && ! in_array($paymentMethod, ['CARD', 'PAYPAL'], true)) {
            throw new KPayException('Le moyen de paiement doit être CARD ou PAYPAL.');
        }

        $payload = array_filter([
            'amount' => $amount,
            'externalId' => $externalId,
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl,
            'paymentMethod' => $paymentMethod,
            'description' => $data['description'] ?? null,
            'customerEmail' => $data['customerEmail'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return $this->request('POST', '/api/v1/payments/init', $payload, 'init_gateway_payment');
    }

    /**
     * Récupère le statut d'un paiement.
     *
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function getPayment(string $id): array
    {
        if (trim($id) === '') {
            throw new KPayException("L'identifiant du paiement est obligatoire.");
        }

        return $this->request('GET', '/api/v1/payments/' . rawurlencode($id), [], 'get_payment');
    }

    /**
     * Rembourse intégralement un paiement encaissé (fenêtre de 7 jours).
     *
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function refund(string $id, ?string $reason = null, ?string $externalId = null): array
    {
        if (trim($id) === '') {
            throw new KPayException("L'identifiant du paiement à rembourser est obligatoire.");
        }

        $payload = array_filter([
            'reason' => $reason !== null ? mb_substr($reason, 0, 255) : null,
            'externalId' => $externalId !== null ? mb_substr($externalId, 0, 100) : null,
        ], fn ($value) => $value !== null && $value !== '');

        return $this->request('POST', '/api/v1/payments/' . rawurlencode($id) . '/refund', $payload, 'refund');
    }

    // -----------------------------------------------------------------
    // Retraits (payouts)
    // -----------------------------------------------------------------

    /**
     * Initie un retrait Mobile Money (payout) depuis le wallet KPay.
     *
     * Champs attendus : amount, provider, phoneNumber, externalId,
     * description, metadata, et éventuellement sourceCountry /
     * recipientFirstName / recipientLastName / purposeOfFunds / sourceOfFunds
     * pour un payout interfrontalier.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function withdraw(array $data): array
    {
        $amount = $this->normalizeAmount($data['amount'] ?? null);
        $phoneNumber = isset($data['phoneNumber'])
            ? $this->normalizePhoneNumber((string) $data['phoneNumber'])
            : '';
        $bankAccountId = $data['bankAccountId'] ?? null;

        if ($amount < (int) config('kpay.min_withdrawal_amount', 100)) {
            throw new KPayException(
                'Le montant du retrait est inférieur au minimum autorisé ('
                . config('kpay.min_withdrawal_amount', 100) . ' ' . config('kpay.currency', 'XAF') . ').'
            );
        }

        if ($bankAccountId === null && $phoneNumber === '') {
            throw new KPayException('Le numéro Mobile Money du bénéficiaire est obligatoire pour un retrait.');
        }

        $payload = array_filter([
            'amount' => $amount,
            // bankAccountId remplace provider + phoneNumber (virement bancaire).
            'bankAccountId' => $bankAccountId,
            'provider' => $bankAccountId === null
                ? ($data['provider'] ?? config('kpay.default_provider'))
                : null,
            'phoneNumber' => $bankAccountId === null ? $phoneNumber : null,
            'externalId' => $data['externalId'] ?? null,
            'description' => $data['description'] ?? null,
            'sourceCountry' => $data['sourceCountry'] ?? null,
            'recipientFirstName' => $data['recipientFirstName'] ?? null,
            'recipientLastName' => $data['recipientLastName'] ?? null,
            'purposeOfFunds' => $data['purposeOfFunds'] ?? null,
            'sourceOfFunds' => $data['sourceOfFunds'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return $this->request('POST', '/api/v1/payments/withdraw', $payload, 'withdraw');
    }

    /**
     * Récupère le statut d'un retrait.
     *
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function getWithdrawal(string $id): array
    {
        if (trim($id) === '') {
            throw new KPayException("L'identifiant du retrait est obligatoire.");
        }

        return $this->request('GET', '/api/v1/payments/withdraw/' . rawurlencode($id), [], 'get_withdrawal');
    }

    // -----------------------------------------------------------------
    // Utilitaires KPay
    // -----------------------------------------------------------------

    /**
     * Devine l'opérateur et le pays d'un numéro Mobile Money.
     *
     * Le résultat est une suggestion : le provider transmis à l'init reste
     * sous notre responsabilité.
     *
     * @return array<string, mixed>
     *
     * @throws KPayException
     */
    public function predictProvider(string $phoneNumber): array
    {
        $normalized = $this->normalizePhoneNumber($phoneNumber);

        if ($normalized === '') {
            throw new KPayException('Le numéro de téléphone est obligatoire.');
        }

        return $this->request(
            'POST',
            '/api/v1/payments/predict-provider',
            ['phoneNumber' => $normalized],
            'predict_provider'
        );
    }

    /**
     * Solde des wallets KPay de l'application.
     *
     * @return array<int|string, mixed>
     *
     * @throws KPayException
     */
    public function balance(): array
    {
        return $this->request('GET', '/api/v1/payments/balance', [], 'balance');
    }

    /**
     * État opérationnel des providers par pays et type d'opération.
     *
     * @return array<int|string, mixed>
     *
     * @throws KPayException
     */
    public function availability(): array
    {
        return $this->request('GET', '/api/v1/payments/availability', [], 'availability');
    }

    // -----------------------------------------------------------------
    // Sécurité : signatures
    // -----------------------------------------------------------------

    /**
     * Vérifie la signature d'un webhook KPay.
     *
     * L'en-tête X-KPAY-Signature contient un HMAC-SHA256 (hex) calculé sur le
     * corps JSON BRUT reçu (jamais re-sérialisé). Comparaison en temps
     * constant via hash_equals().
     */
    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = (string) config('kpay.webhook_secret');

        if ($secret === '') {
            $this->log('error', 'Secret webhook KPay absent : toutes les notifications sont rejetées.', [
                'hint' => 'Renseignez KPAY_WEBHOOK_SECRET dans le fichier .env',
            ]);

            return false;
        }

        $signature = trim($signature);

        if ($signature === '' || $rawBody === '') {
            return false;
        }

        // Certaines passerelles préfixent la signature (ex. « sha256=… »).
        if (str_contains($signature, '=') && ! ctype_xdigit($signature)) {
            $signature = substr($signature, strrpos($signature, '=') + 1);
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, strtolower($signature));
    }

    /**
     * Vérifie la query signée du retour passerelle.
     *
     * Chaîne signée : « status|reference|externalId|ts »
     * HMAC-SHA256 hex calculé avec le secret PASSERELLE (distinct du secret
     * webhook). Rejet si « ts » a plus de 10 minutes (anti-rejeu).
     *
     * @param  array<string, mixed>  $query
     */
    public function verifyGatewayReturn(array $query): bool
    {
        $secret = (string) config('kpay.gateway_secret');

        if ($secret === '') {
            $this->log('error', 'Secret passerelle KPay absent : le retour passerelle est rejeté.', [
                'hint' => 'Renseignez KPAY_GATEWAY_SECRET dans le fichier .env',
            ]);

            return false;
        }

        $status = (string) ($query['status'] ?? '');
        $reference = (string) ($query['reference'] ?? '');
        $externalId = (string) ($query['externalId'] ?? '');
        $ts = (string) ($query['ts'] ?? '');
        $sig = strtolower(trim((string) ($query['sig'] ?? '')));

        if ($status === '' || $reference === '' || $externalId === '' || $ts === '' || $sig === '') {
            $this->log('warning', 'Retour passerelle incomplet : paramètre manquant.', [
                'query' => $this->mask($query),
            ]);

            return false;
        }

        // Anti-rejeu : le « ts » est exprimé en millisecondes dans la doc,
        // on tolère aussi une valeur en secondes par prudence.
        $timestamp = (int) $ts;
        $timestampMs = $timestamp > 100000000000 ? $timestamp : $timestamp * 1000;
        $ageSeconds = abs((int) (round(microtime(true) * 1000)) - $timestampMs) / 1000;
        $maxAge = (int) config('kpay.gateway_return_max_age', 600);

        if ($ageSeconds > $maxAge) {
            $this->log('warning', 'Retour passerelle rejeté : horodatage trop ancien (anti-rejeu).', [
                'age_seconds' => (int) $ageSeconds,
                'max_age_seconds' => $maxAge,
                'externalId' => $externalId,
            ]);

            return false;
        }

        $expected = hash_hmac('sha256', "{$status}|{$reference}|{$externalId}|{$ts}", $secret);

        if (! hash_equals($expected, $sig)) {
            $this->log('warning', 'Retour passerelle rejeté : signature invalide.', [
                'externalId' => $externalId,
                'reference' => $reference,
            ]);

            return false;
        }

        return true;
    }

    // -----------------------------------------------------------------
    // Helpers publics
    // -----------------------------------------------------------------

    /**
     * Indique si les identifiants KPay sont renseignés.
     */
    public function isConfigured(): bool
    {
        return (string) config('kpay.api_key') !== ''
            && (string) config('kpay.secret_key') !== ''
            && (string) config('kpay.base_url') !== '';
    }

    /**
     * Indique si un statut KPay est terminal (plus aucune évolution attendue).
     */
    public static function isTerminalStatus(?string $status): bool
    {
        return in_array(strtoupper((string) $status), self::TERMINAL_STATUSES, true);
    }

    /**
     * Normalise un numéro au format international attendu par KPay
     * (sans « + », sans « 0 » initial). Un numéro camerounais local à
     * 9 chiffres est automatiquement préfixé par 237.
     */
    public function normalizePhoneNumber(string $phone): string
    {
        $cleaned = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($cleaned === '') {
            return '';
        }

        // Suppression des zéros initiaux (format national).
        $cleaned = ltrim($cleaned, '0');

        // Numéro camerounais local (9 chiffres commençant par 6).
        if (strlen($cleaned) === 9 && str_starts_with($cleaned, '6')) {
            $cleaned = '237' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Déduit localement l'opérateur camerounais à partir du préfixe du numéro.
     * Aucun appel réseau : sert de repli à predictProvider().
     */
    public function guessCameroonProvider(string $phone): string
    {
        $normalized = $this->normalizePhoneNumber($phone);

        if (! str_starts_with($normalized, '237') || strlen($normalized) < 6) {
            return (string) config('kpay.default_provider', 'MTN_MOMO_CMR');
        }

        $prefix2 = substr($normalized, 3, 2);
        $prefix3 = substr($normalized, 3, 3);

        // MTN : 67, 68, 650-654
        if (in_array($prefix2, ['67', '68'], true)
            || in_array($prefix3, ['650', '651', '652', '653', '654'], true)) {
            return 'MTN_MOMO_CMR';
        }

        // Orange : 69, 655-659
        if ($prefix2 === '69'
            || in_array($prefix3, ['655', '656', '657', '658', '659'], true)) {
            return 'ORANGE_CMR';
        }

        return (string) config('kpay.default_provider', 'MTN_MOMO_CMR');
    }

    // -----------------------------------------------------------------
    // Interne
    // -----------------------------------------------------------------

    /**
     * Exécute une requête vers l'API KPay et journalise l'échange (masqué).
     *
     * @param  array<string, mixed>  $payload
     * @return array<int|string, mixed>
     *
     * @throws KPayException
     */
    protected function request(string $method, string $uri, array $payload, string $operation): array
    {
        $startedAt = microtime(true);

        $this->log('info', "[KPay] Requête {$operation}", [
            'method' => $method,
            'uri' => $uri,
            'payload' => $this->mask($payload),
        ]);

        try {
            $client = $this->client();

            $response = match (strtoupper($method)) {
                'GET' => $client->get($uri, $payload),
                'POST' => $client->post($uri, $payload),
                'PUT' => $client->put($uri, $payload),
                'PATCH' => $client->patch($uri, $payload),
                'DELETE' => $client->delete($uri, $payload),
                default => throw new KPayException("Méthode HTTP non supportée : {$method}"),
            };
        } catch (ConnectionException $exception) {
            $this->log('error', "[KPay] Échec réseau {$operation}", [
                'uri' => $uri,
                'error' => $exception->getMessage(),
                'duration_ms' => (int) ((microtime(true) - $startedAt) * 1000),
            ]);

            throw new KPayException(
                'Le service de paiement est injoignable. Veuillez réessayer dans quelques instants.',
                0,
                ['uri' => $uri],
                $exception
            );
        } catch (KPayException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->log('error', "[KPay] Erreur inattendue {$operation}", [
                'uri' => $uri,
                'error' => $exception->getMessage(),
            ]);

            throw new KPayException(
                "Une erreur est survenue lors de l'appel au service de paiement.",
                0,
                ['uri' => $uri],
                $exception
            );
        }

        return $this->handleResponse($response, $operation, $uri, $startedAt);
    }

    /**
     * Traduit une réponse HTTP en tableau, ou lève une KPayException claire.
     *
     * @return array<int|string, mixed>
     *
     * @throws KPayException
     */
    protected function handleResponse(Response $response, string $operation, string $uri, float $startedAt): array
    {
        $durationMs = (int) ((microtime(true) - $startedAt) * 1000);
        $body = $response->json();

        if (! is_array($body)) {
            $body = [];
        }

        if ($response->successful()) {
            $this->log('info', "[KPay] Réponse {$operation}", [
                'uri' => $uri,
                'status' => $response->status(),
                'duration_ms' => $durationMs,
                'body' => $this->mask($body),
            ]);

            return $body;
        }

        // Enveloppe d'erreur KPay : { statusCode, message, error }
        $message = (string) ($body['message'] ?? $body['error'] ?? 'Erreur inconnue du service de paiement.');

        $this->log('error', "[KPay] Erreur {$operation}", [
            'uri' => $uri,
            'status' => $response->status(),
            'duration_ms' => $durationMs,
            'body' => $this->mask($body),
        ]);

        throw new KPayException($message, $response->status(), $body);
    }

    /**
     * Extrait l'en-tête Retry-After d'une réponse 429, en millisecondes.
     */
    protected function retryAfterMilliseconds(?Throwable $exception): ?int
    {
        if (! $exception instanceof RequestException || $exception->response === null) {
            return null;
        }

        $retryAfter = $exception->response->header('Retry-After');

        if ($retryAfter === '' || ! is_numeric($retryAfter)) {
            return null;
        }

        // Plafonné à 30 s pour ne pas bloquer une requête HTTP entrante.
        return min(30000, (int) $retryAfter * 1000);
    }

    /**
     * Vérifie que les identifiants sont bien configurés.
     *
     * @throws KPayException
     */
    protected function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new KPayException(
                "Le service de paiement n'est pas configuré. Veuillez contacter l'administrateur."
            );
        }
    }

    /**
     * Convertit et valide un montant.
     *
     * @throws KPayException
     */
    protected function normalizeAmount(mixed $amount): int
    {
        if (! is_numeric($amount)) {
            throw new KPayException('Le montant du paiement est invalide.');
        }

        // Zone XAF/XOF : montants en unité entière (pas de décimales).
        return (int) round((float) $amount);
    }

    /**
     * Masque récursivement les clés sensibles avant journalisation.
     *
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    protected function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->mask($value);

                continue;
            }

            if (is_string($key) && in_array(strtolower($key), self::MASKED_KEYS, true)) {
                $data[$key] = $this->maskValue((string) $value);
            }
        }

        return $data;
    }

    /**
     * Masque une valeur en n'en conservant que les extrémités.
     */
    protected function maskValue(string $value): string
    {
        $length = strlen($value);

        if ($length === 0) {
            return '';
        }

        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($value, 0, 4) . str_repeat('*', 6) . substr($value, -4);
    }

    /**
     * Journalise sur le canal dédié, avec repli sur le canal par défaut si le
     * canal configuré n'existe pas.
     *
     * @param  array<string, mixed>  $context
     */
    protected function log(string $level, string $message, array $context = []): void
    {
        $channel = (string) config('kpay.log_channel', 'kpay');

        try {
            Log::channel($channel)->{$level}($message, $context);
        } catch (Throwable) {
            Log::{$level}($message, $context);
        }
    }
}
