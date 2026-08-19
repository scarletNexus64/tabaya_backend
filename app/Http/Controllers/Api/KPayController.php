<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\KPayException;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\Transaction;
use App\Models\UserNotification;
use App\Models\Withdrawal;
use App\Services\KPayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Encaissement des contributions TABAYA via KPay.
 *
 * Toutes les routes de ce contrôleur sont PUBLIQUES : une contribution peut
 * être faite sans compte, et les rappels de KPay (webhook, retour passerelle)
 * arrivent sans session ni jeton.
 *
 * Règle d'or : une contribution n'est jamais marquée « completed » sans un
 * statut COMPLETED confirmé (webhook signé ou GET /api/v1/payments/:id).
 */
class KPayController extends Controller
{
    /**
     * Clé de cache de l'état des opérateurs.
     */
    protected const AVAILABILITY_CACHE_KEY = 'kpay:providers_availability:v1';

    public function __construct(protected KPayService $kpay)
    {
    }

    // =================================================================
    // 0. Disponibilité des opérateurs (PUBLIC)
    // =================================================================

    /**
     * État opérationnel des opérateurs Mobile Money pour un encaissement.
     *
     * Route PUBLIQUE, appelée par le front avant le choix du moyen de
     * paiement. Le résultat est mis en cache 60 s (KPay met déjà ces données
     * en cache une minute de son côté).
     *
     * Un échec de l'appel ne casse JAMAIS la page : on renvoie alors le
     * catalogue complet marqué disponible, avec « degraded: true ».
     */
    public function providersAvailability(Request $request): JsonResponse
    {
        $snapshot = $this->availabilitySnapshot();
        $providers = $snapshot['providers'];

        // Filtre facultatif : ?country=CMR
        $country = strtoupper(trim((string) $request->query('country', '')));

        if ($country !== '') {
            $providers = array_values(array_filter(
                $providers,
                fn (array $item): bool => $item['country'] === $country
            ));
        }

        return response()->json([
            'success' => true,
            // true = information de disponibilité non fiable (KPay injoignable).
            'degraded' => $snapshot['degraded'],
            'data' => $providers,
        ]);
    }

    // =================================================================
    // 1. Initialisation d'une contribution (PUBLIC)
    // =================================================================

    /**
     * Crée une contribution en attente et initie le paiement chez KPay.
     *
     * Deux parcours selon « method » :
     *  - mobile_money : mode USSD, le client valide sur son téléphone
     *  - card / paypal : passerelle hébergée, on renvoie « gateway_url »
     */
    public function initContribution(Request $request): JsonResponse
    {
        $minAmount = (int) config('kpay.min_amount', 50);

        // La route est publique : on résout l'utilisateur si un jeton Sanctum
        // valide est présent, sans jamais l'exiger.
        $user = $this->resolveUser($request);
        $isAuthenticated = $user !== null;

        $validator = Validator::make($request->all(), [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', "min:{$minAmount}"],
            'method' => ['required', 'string', 'in:mobile_money,card,paypal'],
            'phone_number' => ['required_if:method,mobile_money', 'nullable', 'string', 'max:20'],
            'provider' => [
                'required_if:method,mobile_money',
                'nullable',
                'string',
                'in:' . implode(',', (array) config('kpay.providers', [])),
            ],
            'message' => ['nullable', 'string', 'max:500'],
            'is_anonymous' => ['nullable', 'boolean'],
            // Donateur sans compte : identité obligatoire pour le reçu.
            'guest_name' => [$isAuthenticated ? 'nullable' : 'required', 'string', 'max:120'],
            'guest_email' => [$isAuthenticated ? 'nullable' : 'required', 'email', 'max:180'],
            'guest_phone' => ['nullable', 'string', 'max:20'],
        ], [
            'campaign_id.required' => 'La campagne est obligatoire.',
            'campaign_id.exists' => "Cette campagne n'existe pas.",
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => "Le montant minimum d'une contribution est de {$minAmount} " . config('kpay.currency', 'XAF') . '.',
            'method.required' => 'Le moyen de paiement est obligatoire.',
            'method.in' => 'Le moyen de paiement doit être mobile_money, card ou paypal.',
            'phone_number.required_if' => 'Le numéro Mobile Money est obligatoire.',
            'provider.required_if' => "L'opérateur Mobile Money est obligatoire.",
            'provider.in' => "Cet opérateur Mobile Money n'est pas pris en charge.",
            'guest_name.required' => 'Votre nom est obligatoire pour contribuer sans compte.',
            'guest_email.required' => 'Votre adresse e-mail est obligatoire pour contribuer sans compte.',
            'guest_email.email' => "L'adresse e-mail est invalide.",
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Les informations fournies sont invalides.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $campaign = Campaign::find($data['campaign_id']);

        // La campagne doit être active et non expirée.
        if (! $campaign || $campaign->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => "Cette campagne n'accepte pas de contributions pour le moment.",
            ], 422);
        }

        if ($campaign->end_date && now()->startOfDay()->gt($campaign->end_date)) {
            return response()->json([
                'success' => false,
                'message' => 'Cette campagne est terminée.',
            ], 422);
        }

        $amount = (int) round((float) $data['amount']);
        $method = $data['method'];

        // 0. Mobile Money : l'opérateur demandé doit accepter les encaissements.
        // On vérifie AVANT de créer quoi que ce soit, afin de ne pas laisser
        // une contribution « failed » derrière une simple indisponibilité.
        if ($method === 'mobile_money') {
            $unavailable = $this->providerUnavailablePayload((string) $data['provider']);

            if ($unavailable !== null) {
                return response()->json($unavailable, 422);
            }
        }

        // 1. Création de la contribution en attente.
        $contribution = Contribution::create([
            'user_id' => $user?->id,
            'campaign_id' => $campaign->id,
            'amount' => $amount,
            'status' => 'pending',
            'payment_method' => $method,
            'message' => $data['message'] ?? null,
            'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
            'guest_name' => $user ? null : ($data['guest_name'] ?? null),
            'guest_email' => $user ? null : ($data['guest_email'] ?? null),
            'guest_phone' => $user ? null : ($data['guest_phone'] ?? null),
        ]);

        // 2. Identifiant d'idempotence unique côté KPay.
        $externalId = $this->buildExternalId($campaign->id, $contribution->id);
        $contribution->update(['payment_external_id' => $externalId]);

        $customerEmail = $user?->email ?? ($data['guest_email'] ?? null);
        $customerName = $user?->name ?? ($data['guest_name'] ?? null);

        $metadata = [
            'contribution_id' => (string) $contribution->id,
            'campaign_id' => (string) $campaign->id,
            'campaign_title' => Str::limit((string) $campaign->title, 80, ''),
            'platform' => 'TABAYA',
        ];

        try {
            if ($method === 'mobile_money') {
                // --- Mode USSD : push direct sur le téléphone du donateur ---
                $response = $this->kpay->initUssdPayment([
                    'amount' => $amount,
                    'provider' => $data['provider'],
                    'phoneNumber' => $data['phone_number'],
                    'externalId' => $externalId,
                    'description' => 'Contribution TABAYA - ' . Str::limit((string) $campaign->title, 60, ''),
                    'customerName' => $customerName,
                    'customerEmail' => $customerEmail,
                    'metadata' => $metadata,
                ]);

                $contribution->update([
                    'payment_id' => $response['id'] ?? null,
                    'payment_reference' => $response['reference'] ?? null,
                    'payment_provider' => $response['provider'] ?? $data['provider'],
                ]);

                return response()->json([
                    'success' => true,
                    'message' => $response['message']
                        ?? 'Paiement initié. Validez la demande sur votre téléphone.',
                    'data' => [
                        'mode' => 'USSD',
                        'contribution_id' => $contribution->id,
                        'external_id' => $externalId,
                        'payment_id' => $response['id'] ?? null,
                        'payment_reference' => $response['reference'] ?? null,
                        'status' => 'pending',
                        'provider_status' => $response['status'] ?? 'PENDING',
                        'amount' => $amount,
                        'currency' => $response['currency'] ?? config('kpay.currency', 'XAF'),
                        // Le front interroge cette URL toutes les 3 s environ.
                        'poll_url' => url('/api/contributions/payment-status/' . $externalId),
                    ],
                ], 201);
            }

            // --- Mode passerelle hébergée : carte bancaire ou PayPal ---
            $response = $this->kpay->initGatewayPayment([
                'amount' => $amount,
                'externalId' => $externalId,
                'returnUrl' => (string) config('kpay.return_url'),
                'cancelUrl' => (string) config('kpay.cancel_url'),
                'paymentMethod' => $method === 'card' ? 'CARD' : 'PAYPAL',
                'description' => 'Contribution TABAYA - ' . Str::limit((string) $campaign->title, 60, ''),
                'customerEmail' => $customerEmail,
                'metadata' => $metadata,
            ]);

            $gatewayUrl = $response['gatewayUrl'] ?? null;

            if (! $gatewayUrl) {
                throw new KPayException("La passerelle de paiement n'a pas renvoyé d'URL de redirection.");
            }

            $contribution->update([
                'payment_id' => $response['id'] ?? null,
                'payment_reference' => $response['reference'] ?? null,
                'payment_provider' => $method === 'card' ? 'CARD' : 'PAYPAL',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Redirigez le donateur vers la page de paiement sécurisée.',
                'data' => [
                    'mode' => 'GATEWAY',
                    'contribution_id' => $contribution->id,
                    'external_id' => $externalId,
                    'payment_id' => $response['id'] ?? null,
                    'payment_reference' => $response['reference'] ?? null,
                    'status' => 'pending',
                    'gateway_url' => $gatewayUrl,
                    'expires_at' => $response['expiresAt'] ?? null,
                    'amount' => $amount,
                    'currency' => $response['currency'] ?? config('kpay.currency', 'XAF'),
                    'poll_url' => url('/api/contributions/payment-status/' . $externalId),
                ],
            ], 201);
        } catch (KPayException $exception) {
            $contribution->update(['status' => 'failed']);

            Log::channel(config('kpay.log_channel', 'stack'))->error(
                '[KPay] Échec de l\'initialisation de la contribution',
                [
                    'contribution_id' => $contribution->id,
                    'external_id' => $externalId,
                    'status_code' => $exception->getStatusCode(),
                    'error' => $exception->getMessage(),
                ]
            );

            // KPay peut signaler l'indisponibilité d'un opérateur au moment
            // même de l'init (l'état a changé depuis notre dernière lecture) :
            // on le traduit en français et on propose des alternatives.
            $requestedProvider = $method === 'mobile_money' ? (string) ($data['provider'] ?? '') : null;
            $providerDown = $this->detectClosedProvider($exception, $requestedProvider);

            if ($providerDown !== null) {
                // L'instantané en cache est périmé : on le purge.
                Cache::forget(self::AVAILABILITY_CACHE_KEY);

                $alternatives = $this->operationalAlternatives($providerDown);

                return response()->json([
                    'success' => false,
                    'code' => 'provider_unavailable',
                    'message' => $this->providerUnavailableMessage($providerDown, $alternatives),
                    'provider' => $providerDown,
                    'alternatives' => $alternatives,
                    'data' => ['contribution_id' => $contribution->id],
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => $exception->userMessage(),
                'data' => ['contribution_id' => $contribution->id],
            ], 502);
        } catch (Throwable $exception) {
            $contribution->update(['status' => 'failed']);

            Log::error('[KPay] Erreur inattendue à l\'initialisation de la contribution', [
                'contribution_id' => $contribution->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Le paiement n'a pas pu être initié. Veuillez réessayer.",
            ], 500);
        }
    }

    // =================================================================
    // 2. Statut d'une contribution (PUBLIC — polling du front)
    // =================================================================

    /**
     * Renvoie le statut d'une contribution à partir de son externalId,
     * de son payment_id ou de sa référence KPay.
     */
    public function paymentStatus(string $id): JsonResponse
    {
        $contribution = $this->findContribution($id);

        if (! $contribution) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction introuvable.',
            ], 404);
        }

        $providerStatus = null;

        // Tant que la contribution n'est pas terminale, on interroge KPay
        // (complément du webhook, qui reste la source d'autorité).
        if (! $contribution->isTerminal() && $contribution->payment_id) {
            try {
                $payment = $this->kpay->getPayment($contribution->payment_id);
                $providerStatus = strtoupper((string) ($payment['status'] ?? ''));

                if ($providerStatus === 'COMPLETED') {
                    $this->completeContribution($contribution, $payment);
                    $contribution->refresh();
                } elseif (in_array($providerStatus, ['FAILED', 'CANCELLED'], true)) {
                    $this->failContribution($contribution, $payment['failureReason'] ?? null);
                    $contribution->refresh();
                }
            } catch (KPayException $exception) {
                // On n'échoue pas le polling : le webhook fera foi.
                Log::channel(config('kpay.log_channel', 'stack'))->warning(
                    '[KPay] Vérification de statut impossible',
                    [
                        'contribution_id' => $contribution->id,
                        'error' => $exception->getMessage(),
                    ]
                );
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'contribution_id' => $contribution->id,
                'campaign_id' => $contribution->campaign_id,
                'external_id' => $contribution->payment_external_id,
                'payment_id' => $contribution->payment_id,
                'payment_reference' => $contribution->payment_reference,
                'status' => $contribution->status,
                'provider_status' => $providerStatus,
                'amount' => (float) $contribution->amount,
                'currency' => config('kpay.currency', 'XAF'),
                'is_final' => $contribution->isTerminal(),
                'created_at' => $contribution->created_at,
            ],
        ]);
    }

    // =================================================================
    // 3. Webhook KPay (PUBLIC, sans CSRF ni auth)
    // =================================================================

    /**
     * Réception des notifications KPay.
     *
     * - Signature HMAC-SHA256 vérifiée sur le corps BRUT.
     * - Idempotent : un même événement peut arriver plusieurs fois.
     * - Répond 200 rapidement (hors signature invalide → 401, pas de réessai).
     */
    public function webhook(Request $request): JsonResponse
    {
        // Renseigné par la route lorsque KPay tape une URL dédiée
        // (/webhooks/deposits, /payouts, /refunds). Sert uniquement de repli
        // si le corps ne porte pas le nom de l'événement.
        $channel = (string) ($request->route()?->defaults['channel'] ?? '');

        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-KPAY-Signature', '');

        if (! $this->kpay->verifyWebhookSignature($rawBody, $signature)) {
            Log::channel(config('kpay.log_channel', 'stack'))->warning(
                '[KPay] Webhook rejeté : signature invalide',
                [
                    'event' => $request->header('X-KPAY-Event'),
                    'ip' => $request->ip(),
                ]
            );

            // 4xx : KPay ne réessaiera pas une requête non authentique.
            return response()->json(['success' => false, 'message' => 'Signature invalide.'], 401);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['success' => true, 'message' => 'Corps ignoré.'], 200);
        }

        $event = (string) ($payload['event'] ?? $request->header('X-KPAY-Event', ''));

        // Repli : l'URL dédiée nous dit de quelle famille il s'agit, et le
        // statut du corps nous donne le verbe (completed / failed / cancelled).
        if ($event === '' && $channel !== '') {
            $prefix = match ($channel) {
                'deposits' => 'payment',
                'payouts' => 'payout',
                'refunds' => 'refund',
                default => '',
            };

            $verb = strtolower((string) ($payload['status'] ?? ''));
            $verb = match ($verb) {
                'completed' => 'completed',
                'failed' => 'failed',
                'cancelled', 'canceled' => 'cancelled',
                'processing' => 'processing',
                'pending' => 'initiated',
                default => '',
            };

            if ($prefix !== '' && $verb !== '') {
                $event = "{$prefix}.{$verb}";
            }
        }

        Log::channel(config('kpay.log_channel', 'stack'))->info('[KPay] Webhook reçu', [
            'event' => $event,
            'channel' => $channel ?: 'generic',
            'paymentId' => $payload['paymentId'] ?? null,
            'externalId' => $payload['externalId'] ?? null,
            'status' => $payload['status'] ?? null,
        ]);

        try {
            match (true) {
                str_starts_with($event, 'payment.') => $this->handlePaymentEvent($event, $payload),
                str_starts_with($event, 'payout.') => $this->handlePayoutEvent($event, $payload),
                str_starts_with($event, 'refund.') => $this->handleRefundEvent($event, $payload),
                default => Log::channel(config('kpay.log_channel', 'stack'))
                    ->info('[KPay] Événement non géré', ['event' => $event]),
            };
        } catch (Throwable $exception) {
            // On journalise sans propager : KPay ne doit pas boucler sur une
            // erreur applicative de notre côté.
            Log::error('[KPay] Erreur de traitement du webhook', [
                'event' => $event,
                'externalId' => $payload['externalId'] ?? null,
                'error' => $exception->getMessage(),
            ]);
        }

        return response()->json(['success' => true], 200);
    }

    // =================================================================
    // 4. Retour de passerelle (PUBLIC — redirection du navigateur)
    // =================================================================

    /**
     * Retour du client depuis la page de paiement hébergée KPay.
     *
     * La query est signée (status|reference|externalId|ts). On ne décide
     * JAMAIS sur la seule base de cette redirection : le statut est reconfirmé
     * via GET /api/v1/payments/:id.
     */
    public function gatewayReturn(Request $request): RedirectResponse
    {
        $query = $request->query();
        $externalId = (string) ($query['externalId'] ?? '');

        if (! $this->kpay->verifyGatewayReturn($query)) {
            return $this->redirectToFrontend('invalid', $externalId, null,
                'Le retour de paiement n\'a pas pu être authentifié.');
        }

        $contribution = $this->findContribution($externalId);

        if (! $contribution) {
            return $this->redirectToFrontend('not_found', $externalId, null,
                'Contribution introuvable.');
        }

        // Confirmation du statut réel auprès de KPay (règle d'or).
        try {
            $payment = $contribution->payment_id
                ? $this->kpay->getPayment($contribution->payment_id)
                : [];
        } catch (KPayException $exception) {
            Log::channel(config('kpay.log_channel', 'stack'))->error(
                '[KPay] Confirmation du retour passerelle impossible',
                [
                    'contribution_id' => $contribution->id,
                    'error' => $exception->getMessage(),
                ]
            );

            return $this->redirectToFrontend('pending', $externalId, $contribution->id,
                'Paiement en cours de vérification.');
        }

        $status = strtoupper((string) ($payment['status'] ?? ''));

        if ($status === 'COMPLETED') {
            $this->completeContribution($contribution, $payment);

            return $this->redirectToFrontend('completed', $externalId, $contribution->id,
                'Merci ! Votre contribution a bien été enregistrée.');
        }

        if (in_array($status, ['FAILED', 'CANCELLED'], true)) {
            $this->failContribution($contribution, $payment['failureReason'] ?? null);

            $reason = $payment['failureReason'] ?? null;

            return $this->redirectToFrontend(strtolower($status), $externalId, $contribution->id,
                is_scalar($reason) ? (string) $reason : "Le paiement n'a pas abouti.");
        }

        return $this->redirectToFrontend('pending', $externalId, $contribution->id,
            'Votre paiement est en cours de traitement.');
    }

    // =================================================================
    // Traitement des événements
    // =================================================================

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handlePaymentEvent(string $event, array $payload): void
    {
        $contribution = $this->findContribution(
            (string) ($payload['externalId'] ?? ''),
            (string) ($payload['paymentId'] ?? ''),
            (string) ($payload['reference'] ?? '')
        );

        if (! $contribution) {
            Log::channel(config('kpay.log_channel', 'stack'))->warning(
                '[KPay] Webhook sans contribution correspondante',
                [
                    'event' => $event,
                    'externalId' => $payload['externalId'] ?? null,
                    'paymentId' => $payload['paymentId'] ?? null,
                ]
            );

            return;
        }

        // Idempotence : on ignore tout événement sur une contribution close.
        if ($contribution->isTerminal()) {
            Log::channel(config('kpay.log_channel', 'stack'))->info(
                '[KPay] Événement ignoré (contribution déjà terminale)',
                [
                    'contribution_id' => $contribution->id,
                    'status' => $contribution->status,
                    'event' => $event,
                ]
            );

            return;
        }

        switch ($event) {
            case 'payment.completed':
                // Le statut du corps signé doit lui aussi valoir COMPLETED.
                if (strtoupper((string) ($payload['status'] ?? '')) !== 'COMPLETED') {
                    return;
                }

                $this->completeContribution($contribution, $payload);
                break;

            case 'payment.failed':
            case 'payment.cancelled':
                $this->failContribution($contribution, $payload['failureReason'] ?? null);
                break;

            default:
                // payment.initiated / payment.processing : purement informatifs.
                Log::channel(config('kpay.log_channel', 'stack'))->info(
                    '[KPay] Événement informatif',
                    ['event' => $event, 'contribution_id' => $contribution->id]
                );
        }
    }

    /**
     * Met à jour le retrait correspondant à un événement payout.*.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handlePayoutEvent(string $event, array $payload): void
    {
        $paymentId = (string) ($payload['paymentId'] ?? '');
        $reference = (string) ($payload['reference'] ?? '');
        $externalId = (string) ($payload['externalId'] ?? '');

        // Sans aucun identifiant exploitable, on ne tente pas de correspondance
        // (une requête sans filtre retournerait un retrait au hasard).
        if ($paymentId === '' && $reference === '' && $externalId === '') {
            return;
        }

        $providerReferences = array_values(array_filter([$paymentId, $reference]));
        $ourReferences = array_values(array_filter([$externalId, $reference]));

        $withdrawal = Withdrawal::query()
            ->where(function ($query) use ($providerReferences, $ourReferences) {
                if ($providerReferences !== []) {
                    $query->orWhereIn('provider_reference', $providerReferences);
                }

                if ($ourReferences !== []) {
                    $query->orWhereIn('reference', $ourReferences);
                }
            })
            ->first();

        if (! $withdrawal) {
            // Repli : l'externalId encode l'identifiant du retrait (TBY-WD-{id}-…).
            if (preg_match('/^TBY-WD-(\d+)-/', $externalId, $matches)) {
                $withdrawal = Withdrawal::find((int) $matches[1]);
            }
        }

        if (! $withdrawal) {
            Log::channel(config('kpay.log_channel', 'stack'))->warning(
                '[KPay] Webhook payout sans retrait correspondant',
                ['event' => $event, 'externalId' => $externalId, 'paymentId' => $paymentId]
            );

            return;
        }

        // Idempotence : un retrait déjà clos n'est plus modifié.
        if (in_array($withdrawal->status, ['completed', 'rejected', 'failed'], true)) {
            return;
        }

        $updates = ['provider_response' => $payload];

        switch ($event) {
            case 'payout.completed':
                $updates['status'] = 'completed';
                $updates['completed_at'] = now();
                break;

            case 'payout.failed':
            case 'payout.cancelled':
                $updates['status'] = 'failed';
                $updates['notes'] = trim(($withdrawal->notes ?? '') . "\n" .
                    'Échec KPay : ' . ($payload['failureReason'] ?? 'motif non communiqué'));
                break;

            default:
                $updates['status'] = 'processing';
        }

        if (! empty($payload['paymentId'])) {
            $updates['provider_reference'] = $payload['paymentId'];
        }

        $withdrawal->update($updates);

        $this->notifyUser(
            $withdrawal->user_id,
            $updates['status'] === 'completed' ? 'Retrait effectué' : 'Retrait en échec',
            $updates['status'] === 'completed'
                ? 'Votre retrait de ' . number_format((float) $withdrawal->net_amount, 0, ',', ' ')
                    . ' ' . config('kpay.currency', 'XAF') . ' a été versé.'
                : "Votre demande de retrait n'a pas pu être versée. Notre équipe vous recontactera.",
            'withdrawal',
            ['withdrawal_id' => $withdrawal->id, 'status' => $updates['status']]
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handleRefundEvent(string $event, array $payload): void
    {
        $contribution = $this->findContribution(
            (string) ($payload['externalId'] ?? ''),
            (string) ($payload['paymentId'] ?? ''),
            (string) ($payload['reference'] ?? '')
        );

        if (! $contribution || $contribution->status === 'refunded') {
            return;
        }

        if ($event === 'refund.completed') {
            DB::transaction(function () use ($contribution) {
                $campaign = Campaign::query()->whereKey($contribution->campaign_id)->lockForUpdate()->first();

                $contribution->update(['status' => 'refunded']);

                if ($campaign) {
                    $campaign->decrement('current_amount', (float) $contribution->amount);
                }

                $contribution->transaction()->update(['status' => 'refunded']);
            });
        }
    }

    // =================================================================
    // Transitions d'état d'une contribution
    // =================================================================

    /**
     * Passe la contribution en « completed », crédite la campagne et crée la
     * transaction associée. Opération atomique, verrouillée et idempotente.
     *
     * @param  array<string, mixed>  $payload  Corps du webhook ou réponse GET /payments/:id
     */
    protected function completeContribution(Contribution $contribution, array $payload = []): void
    {
        $notify = false;

        DB::transaction(function () use ($contribution, $payload, &$notify) {
            /** @var Contribution|null $locked */
            $locked = Contribution::query()->whereKey($contribution->id)->lockForUpdate()->first();

            if (! $locked || $locked->isTerminal()) {
                return; // Déjà traité : idempotence garantie.
            }

            /** @var Campaign|null $campaign */
            $campaign = Campaign::query()->whereKey($locked->campaign_id)->lockForUpdate()->first();

            $locked->update([
                'status' => 'completed',
                'payment_id' => $locked->payment_id ?: ($payload['paymentId'] ?? $payload['id'] ?? null),
                'payment_reference' => $locked->payment_reference ?: ($payload['reference'] ?? null),
                'payment_provider' => $locked->payment_provider ?: ($payload['provider'] ?? null),
            ]);

            if ($campaign) {
                $campaign->increment('current_amount', (float) $locked->amount);

                // Un donateur connecté n'est compté qu'une fois par campagne.
                $alreadyCounted = $locked->user_id !== null
                    && Contribution::query()
                        ->where('campaign_id', $campaign->id)
                        ->where('user_id', $locked->user_id)
                        ->where('status', 'completed')
                        ->where('id', '!=', $locked->id)
                        ->exists();

                if (! $alreadyCounted) {
                    $campaign->increment('contributors_count');
                }
            }

            // Transaction comptable (transaction_id unique).
            $transactionId = (string) (
                $payload['paymentId']
                ?? $payload['id']
                ?? $locked->payment_id
                ?? $locked->payment_external_id
                ?? ('TBY-TX-' . $locked->id)
            );

            Transaction::firstOrCreate(
                ['transaction_id' => $transactionId],
                [
                    'contribution_id' => $locked->id,
                    'payment_gateway' => 'kpay',
                    'amount' => (float) $locked->amount,
                    'fees' => (float) ($payload['feeAmount'] ?? 0),
                    'status' => 'completed',
                    'payment_method' => $locked->payment_method,
                    'gateway_response' => $payload,
                    'completed_at' => now(),
                ]
            );

            $notify = true;
        });

        if (! $notify) {
            return;
        }

        $contribution->refresh();
        $campaign = Campaign::find($contribution->campaign_id);

        if ($campaign) {
            // Notification du porteur de projet.
            $this->notifyUser(
                $campaign->user_id,
                'Nouvelle contribution reçue',
                'Vous avez reçu ' . number_format((float) $contribution->amount, 0, ',', ' ')
                . ' ' . config('kpay.currency', 'XAF') . ' pour « ' . $campaign->title . ' ».',
                'campaign',
                [
                    'campaign_id' => $campaign->id,
                    'contribution_id' => $contribution->id,
                    'amount' => (float) $contribution->amount,
                ]
            );
        }
    }

    /**
     * Passe la contribution en « failed » (idempotent).
     */
    protected function failContribution(Contribution $contribution, mixed $reason = null): void
    {
        $reason = is_scalar($reason) ? (string) $reason : null;

        DB::transaction(function () use ($contribution, $reason) {
            /** @var Contribution|null $locked */
            $locked = Contribution::query()->whereKey($contribution->id)->lockForUpdate()->first();

            if (! $locked || $locked->isTerminal()) {
                return;
            }

            $locked->update(['status' => 'failed']);

            $locked->transaction()->updateOrCreate(
                ['contribution_id' => $locked->id],
                [
                    'transaction_id' => (string) ($locked->payment_id ?: $locked->payment_external_id ?: ('TBY-TX-' . $locked->id)),
                    'payment_gateway' => 'kpay',
                    'amount' => (float) $locked->amount,
                    'status' => 'failed',
                    'payment_method' => $locked->payment_method,
                    'error_message' => $reason,
                ]
            );
        });
    }

    // =================================================================
    // Disponibilité des opérateurs
    // =================================================================

    /**
     * Instantané (mis en cache) de l'état des opérateurs.
     *
     * @return array{degraded: bool, providers: array<int, array<string, mixed>>}
     */
    protected function availabilitySnapshot(): array
    {
        $ttl = max(10, (int) config('kpay.availability_cache_ttl', 60));

        /** @var array{degraded: bool, providers: array<int, array<string, mixed>>} $snapshot */
        $snapshot = Cache::remember(self::AVAILABILITY_CACHE_KEY, $ttl, function (): array {
            try {
                return [
                    'degraded' => false,
                    'providers' => $this->normalizeAvailability($this->kpay->availability()),
                ];
            } catch (Throwable $exception) {
                // Mode dégradé : on n'empêche jamais un donateur de payer
                // parce que la page d'état de KPay est injoignable.
                Log::channel(config('kpay.log_channel', 'stack'))->warning(
                    '[KPay] Disponibilité des opérateurs indisponible : réponse dégradée',
                    ['error' => $exception->getMessage()]
                );

                return [
                    'degraded' => true,
                    'providers' => $this->allProvidersAsAvailable(),
                ];
            }
        });

        return $snapshot;
    }

    /**
     * Aplatit la réponse KPay (pays > providers > operationTypes) en une liste
     * simple, filtrée sur les opérateurs que TABAYA accepte.
     *
     * @param  array<int|string, mixed>  $raw
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeAvailability(array $raw): array
    {
        $known = (array) config('kpay.providers', []);
        $entries = [];

        foreach ($raw as $countryBlock) {
            if (! is_array($countryBlock)) {
                continue;
            }

            $country = strtoupper((string) ($countryBlock['country'] ?? ''));

            foreach ((array) ($countryBlock['providers'] ?? []) as $provider) {
                if (! is_array($provider)) {
                    continue;
                }

                $code = (string) ($provider['provider'] ?? '');

                if ($code === '' || ! in_array($code, $known, true)) {
                    continue;
                }

                // Seul l'encaissement (DEPOSIT) nous intéresse ici ; en son
                // absence on considère l'opérateur comme opérationnel.
                $status = 'OPERATIONAL';

                foreach ((array) ($provider['operationTypes'] ?? []) as $operation) {
                    if (! is_array($operation)) {
                        continue;
                    }

                    if (strtoupper((string) ($operation['operationType'] ?? '')) === 'DEPOSIT') {
                        $status = strtoupper((string) ($operation['status'] ?? 'OPERATIONAL'));
                        break;
                    }
                }

                $entries[$code] = [
                    'provider' => $code,
                    'country' => $country !== '' ? $country : $this->countryOfProvider($code),
                    'label' => $this->providerLabel($code),
                    'deposit_status' => $status,
                    'available' => $status !== 'CLOSED',
                ];
            }
        }

        // Les opérateurs non mentionnés par KPay restent proposables.
        foreach ($known as $code) {
            $code = (string) $code;

            if (! isset($entries[$code])) {
                $entries[$code] = [
                    'provider' => $code,
                    'country' => $this->countryOfProvider($code),
                    'label' => $this->providerLabel($code),
                    'deposit_status' => 'OPERATIONAL',
                    'available' => true,
                ];
            }
        }

        return array_values($entries);
    }

    /**
     * Catalogue complet marqué disponible (repli en mode dégradé).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function allProvidersAsAvailable(): array
    {
        return array_values(array_map(fn ($code): array => [
            'provider' => (string) $code,
            'country' => $this->countryOfProvider((string) $code),
            'label' => $this->providerLabel((string) $code),
            'deposit_status' => 'OPERATIONAL',
            'available' => true,
        ], (array) config('kpay.providers', [])));
    }

    /**
     * Corps de réponse 422 si l'opérateur demandé est fermé, sinon null.
     *
     * @return array<string, mixed>|null
     */
    protected function providerUnavailablePayload(string $provider): ?array
    {
        $snapshot = $this->availabilitySnapshot();

        // Information non fiable : on laisse passer plutôt que de bloquer.
        if ($snapshot['degraded'] === true) {
            return null;
        }

        $entry = null;

        foreach ($snapshot['providers'] as $item) {
            if (($item['provider'] ?? null) === $provider) {
                $entry = $item;
                break;
            }
        }

        if ($entry === null || ($entry['deposit_status'] ?? '') !== 'CLOSED') {
            return null;
        }

        $alternatives = $this->operationalAlternatives($provider);

        Log::channel(config('kpay.log_channel', 'stack'))->info(
            '[KPay] Contribution refusée : opérateur fermé',
            ['provider' => $provider, 'alternatives' => array_column($alternatives, 'provider')]
        );

        return [
            'success' => false,
            'code' => 'provider_unavailable',
            'message' => $this->providerUnavailableMessage($provider, $alternatives),
            'provider' => $provider,
            'alternatives' => $alternatives,
        ];
    }

    /**
     * Opérateurs opérationnels du même pays que celui demandé.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function operationalAlternatives(string $provider): array
    {
        $country = $this->countryOfProvider($provider);
        $snapshot = $this->availabilitySnapshot();

        return array_values(array_filter(
            $snapshot['providers'],
            fn (array $item): bool => $item['provider'] !== $provider
                && $item['country'] === $country
                && ($item['deposit_status'] ?? '') === 'OPERATIONAL'
        ));
    }

    /**
     * Message français proposé au donateur lorsqu'un opérateur est fermé.
     *
     * @param  array<int, array<string, mixed>>  $alternatives
     */
    protected function providerUnavailableMessage(string $provider, array $alternatives): string
    {
        $labels = array_slice(array_column($alternatives, 'label'), 0, 2);

        if ($labels === []) {
            return $this->providerLabel($provider)
                . ' est momentanément indisponible. Essayez une carte bancaire ou PayPal.';
        }

        return $this->providerLabel($provider)
            . ' est momentanément indisponible. Essayez ' . implode(' ou ', $labels)
            . ', une carte bancaire ou PayPal.';
    }

    /**
     * Détecte, dans une erreur KPay, l'indisponibilité d'un opérateur.
     *
     * KPay renvoie un message anglais du type :
     * « The provider 'ORANGE_CMR' is currently not able to process payments… ».
     */
    protected function detectClosedProvider(KPayException $exception, ?string $fallbackProvider = null): ?string
    {
        $message = strtolower($exception->getMessage());

        $mentionsOutage = str_contains($message, 'not able to process payments')
            || str_contains($message, 'currently not able to process')
            || str_contains($message, 'provider is unavailable')
            || str_contains($message, 'temporarily unavailable');

        if (! $mentionsOutage) {
            return null;
        }

        if (preg_match("/'([A-Z0-9_]+)'/", $exception->getMessage(), $matches) === 1
            && in_array($matches[1], (array) config('kpay.providers', []), true)) {
            return $matches[1];
        }

        return $fallbackProvider !== null && $fallbackProvider !== '' ? $fallbackProvider : null;
    }

    /**
     * Libellé commercial d'un opérateur (repli : son code).
     */
    protected function providerLabel(string $provider): string
    {
        $labels = (array) config('kpay.provider_labels', []);

        return (string) ($labels[$provider] ?? $provider);
    }

    /**
     * Code pays ISO3 déduit du suffixe du code opérateur (MTN_MOMO_CMR → CMR).
     */
    protected function countryOfProvider(string $provider): string
    {
        $segments = explode('_', $provider);

        return strtoupper((string) end($segments));
    }

    // =================================================================
    // Utilitaires
    // =================================================================

    /**
     * Résout l'utilisateur connecté sur une route PUBLIQUE.
     *
     * Aucune authentification n'est exigée : si un jeton Sanctum valide est
     * transmis, la contribution est rattachée au compte ; sinon elle est
     * enregistrée comme contribution invitée.
     */
    protected function resolveUser(Request $request): ?\App\Models\User
    {
        $user = $request->user();

        if ($user) {
            return $user;
        }

        try {
            return auth('sanctum')->user();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Retrouve une contribution par externalId, payment_id ou référence KPay.
     */
    protected function findContribution(string ...$identifiers): ?Contribution
    {
        $identifiers = array_values(array_filter(array_map('trim', $identifiers), fn ($v) => $v !== ''));

        if ($identifiers === []) {
            return null;
        }

        return Contribution::query()
            ->where(function ($query) use ($identifiers) {
                $query->whereIn('payment_external_id', $identifiers)
                    ->orWhereIn('payment_id', $identifiers)
                    ->orWhereIn('payment_reference', $identifiers);
            })
            ->latest('id')
            ->first();
    }

    /**
     * Construit un externalId unique : TBY-{campaign}-{contribution}-{random}.
     */
    protected function buildExternalId(int $campaignId, int $contributionId): string
    {
        return sprintf('TBY-%d-%d-%s', $campaignId, $contributionId, strtoupper(Str::random(6)));
    }

    /**
     * Crée une notification interne si le système de notification est présent.
     *
     * @param  array<string, mixed>  $data
     */
    protected function notifyUser(?int $userId, string $title, string $content, string $type, array $data = []): void
    {
        if (! $userId || ! class_exists(UserNotification::class)) {
            return;
        }

        try {
            UserNotification::create([
                'user_id' => $userId,
                'title' => $title,
                'content' => $content,
                'type' => $type,
                'data' => $data,
                'is_read' => false,
            ]);
        } catch (Throwable $exception) {
            Log::warning('[KPay] Notification non créée', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * Redirige le navigateur vers le front TABAYA avec le résultat.
     */
    /**
     * Annulation depuis la page de paiement hébergée.
     *
     * KPay renvoie ici quand le client abandonne. Aucun statut n'est décidé :
     * la contribution reste `pending` et c'est le webhook `payment.cancelled`
     * qui fera foi. On se contente de ramener le client sur le front.
     */
    public function gatewayCancel(Request $request): RedirectResponse
    {
        $externalId = (string) ($request->query('externalId') ?? $request->query('external_id') ?? '');

        Log::channel(config('kpay.log_channel', 'stack'))->info('[KPay] Paiement abandonné par le client', [
            'external_id' => $externalId ?: null,
        ]);

        $contribution = $externalId !== ''
            ? Contribution::query()->where('payment_external_id', $externalId)->first()
            : null;

        return $this->redirectToFrontend(
            'cancelled',
            $externalId,
            $contribution?->id,
            'Paiement annulé. Aucun montant n\'a été débité.'
        );
    }

    protected function redirectToFrontend(
        string $status,
        string $externalId,
        ?int $contributionId,
        string $message
    ): RedirectResponse {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');

        $url = $base . '/paiement/retour?' . http_build_query(array_filter([
            'status' => $status,
            'external_id' => $externalId ?: null,
            'contribution_id' => $contributionId,
            'message' => $message,
        ], fn ($value) => $value !== null && $value !== ''));

        return redirect()->away($url);
    }
}
