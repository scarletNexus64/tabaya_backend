<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\KPayException;
use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Models\Withdrawal;
use App\Services\KPayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Gestion des retraits côté ADMINISTRATEUR.
 *
 * Le porteur de projet DEMANDE un retrait (statut « pending ») ; seul un
 * administrateur peut l'approuver — ce qui déclenche le payout KPay — ou le
 * rejeter. Aucun versement n'est jamais déclenché par l'utilisateur.
 *
 * Routes à protéger par les middlewares : auth:sanctum + admin.
 */
class WithdrawalController extends Controller
{
    /**
     * Statuts autorisés pour le filtre de la liste.
     */
    protected const STATUSES = ['pending', 'approved', 'processing', 'completed', 'rejected', 'failed'];

    public function __construct(protected KPayService $kpay)
    {
    }

    /**
     * Liste paginée des demandes de retrait, filtrable par statut.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $campaignId = $request->query('campaign_id');
        $perPage = min(100, max(5, (int) $request->query('per_page', 20)));

        if ($status !== null && ! in_array($status, self::STATUSES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Statut de filtre invalide.',
                'allowed' => self::STATUSES,
            ], 422);
        }

        $withdrawals = Withdrawal::query()
            ->with([
                'campaign:id,title,slug,user_id,current_amount,goal_amount,status',
                'user:id,name,email,phone',
                'approvedBy:id,name',
            ])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($campaignId, fn ($query) => $query->where('campaign_id', (int) $campaignId))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $withdrawals,
            'meta' => [
                'counts_by_status' => Withdrawal::query()
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
            ],
        ]);
    }

    /**
     * Détail d'une demande de retrait.
     */
    public function show(string $id): JsonResponse
    {
        $withdrawal = Withdrawal::with([
            'campaign:id,title,slug,user_id,current_amount,goal_amount,status,end_date',
            'user:id,name,email,phone',
            'approvedBy:id,name',
        ])->find($id);

        if (! $withdrawal) {
            return response()->json([
                'success' => false,
                'message' => 'Demande de retrait introuvable.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $withdrawal,
        ]);
    }

    /**
     * Approuve une demande et déclenche le versement KPay.
     *
     * Séquence : pending → approved (traçabilité admin) → appel payout KPay
     * → processing + provider_reference. L'issue définitive arrive par le
     * webhook payout.completed / payout.failed.
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            // Optionnels : permettent à l'admin de corriger le bénéficiaire.
            'provider' => ['nullable', 'string', 'in:' . implode(',', (array) config('kpay.providers', []))],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'provider.in' => "Cet opérateur Mobile Money n'est pas pris en charge.",
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Les informations fournies sont invalides.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $withdrawal = Withdrawal::with('campaign', 'user')->find($id);

        if (! $withdrawal) {
            return response()->json([
                'success' => false,
                'message' => 'Demande de retrait introuvable.',
            ], 404);
        }

        if ($withdrawal->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Seule une demande en attente peut être approuvée. Statut actuel : ' . $withdrawal->status . '.',
            ], 422);
        }

        $data = $validator->validated();
        $phoneNumber = $data['phone_number'] ?? $withdrawal->phone_number;
        $admin = $request->user();

        // 1. Passage en « approved » avec traçabilité.
        DB::transaction(function () use ($withdrawal, $admin, $data, $phoneNumber) {
            $withdrawal->update([
                'status' => 'approved',
                'approved_by' => $admin?->id,
                'approved_at' => now(),
                'phone_number' => $phoneNumber,
                'notes' => $data['notes'] ?? $withdrawal->notes,
            ]);
        });

        // 2. Détermination de l'opérateur du bénéficiaire.
        $provider = $data['provider'] ?? $this->resolveProvider($phoneNumber);

        // 3. Appel du payout KPay.
        $externalId = sprintf('TBY-WD-%d-%s', $withdrawal->id, strtoupper(Str::random(6)));

        try {
            $response = $this->kpay->withdraw([
                'amount' => (float) $withdrawal->net_amount ?: (float) $withdrawal->amount,
                'provider' => $provider,
                'phoneNumber' => $phoneNumber,
                'externalId' => $externalId,
                'description' => 'Retrait TABAYA - campagne #' . $withdrawal->campaign_id,
                'metadata' => [
                    'withdrawal_id' => (string) $withdrawal->id,
                    'campaign_id' => (string) $withdrawal->campaign_id,
                    'platform' => 'TABAYA',
                ],
            ]);
        } catch (KPayException $exception) {
            // Le retrait reste « approved » : l'admin pourra relancer.
            $withdrawal->update([
                'reference' => $withdrawal->reference ?: $externalId,
                'notes' => trim((string) $withdrawal->notes . "\n" . 'Échec du versement : ' . $exception->getMessage()),
            ]);

            Log::channel(config('kpay.log_channel', 'stack'))->error('[KPay] Payout refusé', [
                'withdrawal_id' => $withdrawal->id,
                'status_code' => $exception->getStatusCode(),
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Le versement a été refusé par le prestataire : ' . $exception->userMessage(),
                'data' => $withdrawal->fresh(),
            ], 502);
        } catch (Throwable $exception) {
            Log::error('[KPay] Erreur inattendue lors du payout', [
                'withdrawal_id' => $withdrawal->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => "Le versement n'a pas pu être déclenché. Veuillez réessayer.",
            ], 500);
        }

        // 4. Passage en « processing » : l'issue arrivera par webhook payout.*.
        $withdrawal->update([
            'status' => 'processing',
            'processed_at' => now(),
            'reference' => $withdrawal->reference ?: $externalId,
            'provider_reference' => $response['id'] ?? ($response['reference'] ?? null),
            'provider_response' => $response,
            'fees' => (float) ($response['feeAmount'] ?? $withdrawal->fees),
        ]);

        $this->notifyUser(
            $withdrawal->user_id,
            'Retrait approuvé',
            'Votre demande de retrait de ' . number_format((float) $withdrawal->amount, 0, ',', ' ')
            . ' ' . config('kpay.currency', 'XAF') . ' a été approuvée. Le versement est en cours.',
            ['withdrawal_id' => $withdrawal->id, 'status' => 'processing']
        );

        return response()->json([
            'success' => true,
            'message' => 'Retrait approuvé et versement déclenché.',
            'data' => $withdrawal->fresh(['campaign', 'user', 'approvedBy']),
        ]);
    }

    /**
     * Rejette une demande de retrait (motif obligatoire).
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Le motif du rejet est obligatoire.',
            'rejection_reason.min' => 'Le motif du rejet doit être explicite (5 caractères minimum).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Les informations fournies sont invalides.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $withdrawal = Withdrawal::find($id);

        if (! $withdrawal) {
            return response()->json([
                'success' => false,
                'message' => 'Demande de retrait introuvable.',
            ], 404);
        }

        if (! in_array($withdrawal->status, ['pending', 'approved'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Cette demande ne peut plus être rejetée. Statut actuel : ' . $withdrawal->status . '.',
            ], 422);
        }

        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => $validator->validated()['rejection_reason'],
            'approved_by' => $request->user()?->id,
        ]);

        $this->notifyUser(
            $withdrawal->user_id,
            'Retrait refusé',
            'Votre demande de retrait a été refusée. Motif : ' . $withdrawal->rejection_reason,
            ['withdrawal_id' => $withdrawal->id, 'status' => 'rejected']
        );

        return response()->json([
            'success' => true,
            'message' => 'Demande de retrait rejetée.',
            'data' => $withdrawal->fresh(),
        ]);
    }

    // -----------------------------------------------------------------
    // Utilitaires
    // -----------------------------------------------------------------

    /**
     * Détermine l'opérateur Mobile Money du bénéficiaire.
     *
     * On interroge KPay ; en cas d'indisponibilité on retombe sur la
     * détection locale par préfixe, puis sur l'opérateur par défaut.
     */
    protected function resolveProvider(string $phoneNumber): string
    {
        try {
            $prediction = $this->kpay->predictProvider($phoneNumber);

            if (! empty($prediction['provider'])) {
                return (string) $prediction['provider'];
            }
        } catch (Throwable $exception) {
            Log::channel(config('kpay.log_channel', 'stack'))->warning(
                '[KPay] Prédiction d\'opérateur indisponible, repli sur la détection locale',
                ['error' => $exception->getMessage()]
            );
        }

        return $this->kpay->guessCameroonProvider($phoneNumber);
    }

    /**
     * Notifie le porteur de projet si le système de notification existe.
     *
     * @param  array<string, mixed>  $data
     */
    protected function notifyUser(?int $userId, string $title, string $content, array $data = []): void
    {
        if (! $userId || ! class_exists(UserNotification::class)) {
            return;
        }

        try {
            UserNotification::create([
                'user_id' => $userId,
                'title' => $title,
                'content' => $content,
                'type' => 'withdrawal',
                'data' => $data,
                'is_read' => false,
            ]);
        } catch (Throwable $exception) {
            Log::warning('[Retrait] Notification non créée', ['error' => $exception->getMessage()]);
        }
    }
}
