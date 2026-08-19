<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WalletService;
use App\Services\Payment\FreeMoPayService;
use App\Services\Payment\PayPalService;
use App\Models\Campaign;
use App\Models\PlatformSetting;
use App\Models\Payment;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Exception;

class WalletController extends Controller
{
    protected $walletService;
    protected $freeMoPayService;
    protected $paypalService;

    public function __construct(
        WalletService $walletService,
        FreeMoPayService $freeMoPayService,
        PayPalService $paypalService
    ) {
        $this->walletService = $walletService;
        $this->freeMoPayService = $freeMoPayService;
        $this->paypalService = $paypalService;
    }

    /**
     * Get wallet balance and stats
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $stats = $this->walletService->getWalletStats($user);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch wallet information',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get transaction history
     */
    public function transactions(Request $request)
    {
        try {
            $user = $request->user();
            $type = $request->query('type');
            $perPage = $request->query('per_page', 20);

            $transactions = $this->walletService->getTransactionHistory($user, $type, $perPage);

            return response()->json([
                'success' => true,
                'data' => $transactions,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch transaction history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Initiate deposit
     */
    public function deposit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:' . PlatformSetting::getMinimumDeposit(),
            'payment_method' => 'required|in:mtn_money,orange_money,paypal,credit_card,debit_card',
            'phone_number' => 'required_if:payment_method,mtn_money,orange_money|string|nullable',
        ]);

        if ($validator->fails()) {
            \Log::warning('[Wallet Deposit] Validation failed', [
                'errors' => $validator->errors()->toArray(),
                'input' => $request->all(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();

            \Log::info('[Wallet Deposit] ╔════════════════════════════════════════════════════════════════════╗');
            \Log::info('[Wallet Deposit] ║ 💰 INITIATING WALLET DEPOSIT                                      ║');
            \Log::info('[Wallet Deposit] ╚════════════════════════════════════════════════════════════════════╝');
            \Log::info('[Wallet Deposit]    👤 User: ' . $user->name . ' (ID: ' . $user->id . ')');
            \Log::info('[Wallet Deposit]    💵 Amount: ' . $request->amount);
            \Log::info('[Wallet Deposit]    💳 Method: ' . $request->payment_method);

            // Determine payment provider based on method
            $isPayPalMethod = in_array($request->payment_method, ['paypal', 'credit_card', 'debit_card']);

            if ($isPayPalMethod) {
                // PayPal payment flow (includes credit/debit cards via PayPal)
                \Log::info('[Wallet Deposit]    🌐 Using PayPal for payment');

                // Convert FCFA to USD for PayPal
                $amountFCFA = $request->amount;
                $exchangeRate = PlatformSetting::getExchangeRate();
                $amountUSD = round($amountFCFA / $exchangeRate, 2);

                \Log::info('[Wallet Deposit]    💱 Currency conversion:');
                \Log::info('[Wallet Deposit]       FCFA: ' . number_format($amountFCFA, 0, '.', ' ') . ' FCFA');
                \Log::info('[Wallet Deposit]       Rate: 1 USD = ' . $exchangeRate . ' FCFA');
                \Log::info('[Wallet Deposit]       USD: $' . number_format($amountUSD, 2));

                // Check minimum PayPal amount
                $minUSD = PlatformSetting::getPayPalMinAmountUSD();
                if ($amountUSD < $minUSD) {
                    return response()->json([
                        'success' => false,
                        'message' => "Le montant minimum pour PayPal est de " . ($minUSD * $exchangeRate) . " FCFA ($" . $minUSD . " USD)",
                    ], 422);
                }

                $payment = $this->paypalService->initPayment(
                    $user,
                    $amountFCFA,  // Store FCFA amount in DB
                    'Wallet deposit - TABAYA',
                    null, // externalId will be auto-generated
                    null,  // no payable entity for wallet deposit
                    $amountUSD  // Pass USD amount for PayPal API
                );

                // PayPal returns immediately with approval URL (user redirects to PayPal)
                return response()->json([
                    'success' => true,
                    'message' => 'PayPal order created. Please complete payment.',
                    'data' => [
                        'payment' => $payment,
                        'approval_url' => $payment->payment_provider_response['approval_url'] ?? null,
                        'order_id' => $payment->provider_reference,
                        'status' => 'pending',
                        'payment_method' => 'paypal',
                        'amount_fcfa' => $amountFCFA,
                        'amount_usd' => $amountUSD,
                        'exchange_rate' => $exchangeRate,
                    ],
                ]);
            } else {
                // FreeMoPay payment flow (Mobile Money)
                \Log::info('[Wallet Deposit]    📱 Using FreeMoPay for payment');
                \Log::info('[Wallet Deposit]    📱 Phone: ' . $request->phone_number);

                // Initiate payment via FreeMoPay (this creates the Payment record internally)
                $payment = $this->freeMoPayService->initPayment(
                    $user,
                    $request->amount,
                    $request->phone_number,
                    'Recharge wallet',
                    null, // externalId will be auto-generated
                    null  // no payable entity for wallet deposit
                );

                \Log::info('[Wallet Deposit]    ✅ Payment created with ID: ' . $payment->id);
                \Log::info('[Wallet Deposit]    📊 Payment status: ' . $payment->status);

                // Check if payment was completed
                if ($payment->status === 'completed') {
                    \Log::info('[Wallet Deposit]    🎉 Payment completed immediately, processing deposit...');

                    // Process deposit and update wallet
                    $transaction = $this->walletService->processDeposit($user, $payment);

                    \Log::info('[Wallet Deposit]    ✅ Wallet transaction created with ID: ' . $transaction->id);
                    \Log::info('[Wallet Deposit]    💰 New wallet balance: ' . $transaction->balance_after);

                    return response()->json([
                        'success' => true,
                        'message' => 'Deposit completed successfully',
                        'data' => [
                            'payment' => $payment->fresh(),
                            'transaction' => $transaction,
                            'wallet' => $this->walletService->getWalletStats($user),
                            'status' => 'completed',
                        ],
                    ]);
                } else {
                    \Log::info('[Wallet Deposit]    ⏳ Payment pending, waiting for user confirmation');

                    return response()->json([
                        'success' => true,
                        'message' => 'Payment is being processed',
                        'data' => [
                            'payment' => $payment->fresh(),
                            'status' => 'pending',
                        ],
                    ]);
                }
            }
        } catch (Exception $e) {
            \Log::error('[Wallet Deposit] ╔════════════════════════════════════════════════════════════════════╗');
            \Log::error('[Wallet Deposit] ║ ❌ DEPOSIT FAILED                                                 ║');
            \Log::error('[Wallet Deposit] ╚════════════════════════════════════════════════════════════════════╝');
            \Log::error('[Wallet Deposit]    ❌ Error: ' . $e->getMessage());
            \Log::error('[Wallet Deposit]    📍 File: ' . $e->getFile() . ':' . $e->getLine());
            \Log::error('[Wallet Deposit]    📚 Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Deposit failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * DÉSACTIVÉ — Retrait direct par l'utilisateur.
     *
     * Le retrait direct n'existe plus : le porteur de projet DEMANDE un
     * retrait (voir requestWithdrawal()) et seul un administrateur peut
     * l'approuver puis déclencher le versement via KPay
     * (App\Http\Controllers\Admin\WithdrawalController::approve()).
     *
     * Cette méthode est conservée uniquement pour éviter une erreur 500 si
     * une ancienne route ou un ancien client l'appelle encore.
     *
     * @deprecated Utiliser requestWithdrawal().
     */
    public function withdraw(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => "Le retrait direct n'est plus disponible. Veuillez soumettre une demande de retrait ; "
                . "elle sera validée par un administrateur.",
        ], 410);
    }

    /**
     * Demande de retrait par le porteur de projet.
     *
     * Crée UNIQUEMENT une Withdrawal en statut « pending » :
     * aucun appel au prestataire de paiement, aucun débit.
     * L'approbation et le versement relèvent exclusivement de l'administrateur.
     */
    public function requestWithdrawal(Request $request)
    {
        $minimum = PlatformSetting::getMinimumWithdrawal();

        $validator = Validator::make($request->all(), [
            'campaign_id' => 'required|integer|exists:campaigns,id',
            'amount' => 'required|numeric|min:' . $minimum,
            'phone_number' => 'required|string|max:20',
            'payment_method' => 'nullable|in:mobile_money,bank_transfer,cash',
            'notes' => 'nullable|string|max:1000',
        ], [
            'campaign_id.required' => 'La campagne est obligatoire.',
            'campaign_id.exists' => "Cette campagne n'existe pas.",
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => "Le montant minimum d'un retrait est de {$minimum} FCFA.",
            'phone_number.required' => 'Le numéro Mobile Money du bénéficiaire est obligatoire.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Les informations fournies sont invalides.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = $request->user();
            $data = $validator->validated();
            $amount = (float) $data['amount'];

            /** @var Campaign|null $campaign */
            $campaign = Campaign::find($data['campaign_id']);

            // 1. La campagne doit appartenir au demandeur.
            if (! $campaign || (int) $campaign->user_id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => "Cette campagne ne vous appartient pas.",
                ], 403);
            }

            // 2. Campagne terminée OU fonds effectivement disponibles.
            $isFinished = $campaign->status === 'completed'
                || ($campaign->end_date && now()->startOfDay()->gt($campaign->end_date));

            // Fonds déjà engagés dans d'autres demandes de retrait.
            $alreadyRequested = (float) Withdrawal::where('campaign_id', $campaign->id)
                ->whereIn('status', ['pending', 'approved', 'processing', 'completed'])
                ->sum('amount');

            $available = (float) $campaign->current_amount - $alreadyRequested;

            if (! $isFinished && $available < $amount) {
                return response()->json([
                    'success' => false,
                    'message' => "Les fonds ne sont pas encore disponibles pour cette campagne.",
                    'data' => [
                        'available' => max(0, $available),
                        'requested' => $amount,
                    ],
                ], 422);
            }

            if ($available < $amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Montant supérieur aux fonds disponibles pour cette campagne.',
                    'data' => [
                        'available' => max(0, $available),
                        'requested' => $amount,
                    ],
                ], 422);
            }

            // 3. Création de la demande (aucun débit, aucun appel KPay).
            $paymentMethod = $data['payment_method'] ?? 'mobile_money';
            $fees = Withdrawal::calculateFees($amount, $paymentMethod);

            $withdrawal = Withdrawal::create([
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'fees' => $fees,
                'net_amount' => $amount - $fees,
                'phone_number' => $data['phone_number'],
                'payment_method' => $paymentMethod,
                'status' => 'pending',
                'reference' => Withdrawal::generateReference(),
                'notes' => $data['notes'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Votre demande de retrait a été enregistrée. Elle sera examinée par un administrateur.',
                'data' => $withdrawal,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "La demande de retrait n'a pas pu être enregistrée.",
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Historique des demandes de retrait de l'utilisateur connecté.
     */
    public function myWithdrawals(Request $request)
    {
        $withdrawals = Withdrawal::where('user_id', $request->user()->id)
            ->with('campaign:id,title,slug')
            ->orderByDesc('created_at')
            ->paginate(min(100, max(5, (int) $request->query('per_page', 20))));

        return response()->json([
            'success' => true,
            'data' => $withdrawals,
        ]);
    }

    /**
     * Check payment status (for polling)
     */
    public function checkPaymentStatus(Request $request, $paymentId)
    {
        try {
            $payment = Payment::findOrFail($paymentId);

            // Ensure the payment belongs to the authenticated user
            if ($payment->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // If payment is completed but wallet not credited, process it
            if ($payment->status === 'completed' && !WalletTransaction::where('transactionable_id', $payment->id)
                ->where('transactionable_type', get_class($payment))
                ->where('type', 'deposit')
                ->exists()) {

                $transaction = $this->walletService->processDeposit($request->user(), $payment);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment completed',
                    'data' => [
                        'payment' => $payment,
                        'transaction' => $transaction,
                        'wallet' => $this->walletService->getWalletStats($request->user()),
                    ],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'payment' => $payment,
                    'status' => $payment->status,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
