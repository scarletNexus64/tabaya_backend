<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\PayPalService;
use App\Services\WalletService;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class PayPalController extends Controller
{
    protected PayPalService $paypalService;
    protected WalletService $walletService;

    public function __construct(PayPalService $paypalService, WalletService $walletService)
    {
        $this->paypalService = $paypalService;
        $this->walletService = $walletService;
    }

    /**
     * Handle successful PayPal payment
     */
    public function success(Request $request)
    {
        try {
            $token = $request->query('token'); // PayPal order ID

            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing PayPal token',
                ], 400);
            }

            Log::info('[PayPal] ✅ Payment success callback received', [
                'token' => $token,
                'query' => $request->query(),
            ]);

            // Find payment by PayPal order ID
            $payment = Payment::where('provider', 'paypal')
                ->where('provider_reference', $token)
                ->first();

            if (!$payment) {
                Log::error('[PayPal] ❌ Payment not found', ['token' => $token]);
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found',
                ], 404);
            }

            // If already completed, return success
            if ($payment->status === 'completed') {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment already completed',
                    'data' => [
                        'payment' => $payment,
                    ],
                ]);
            }

            // Capture the order
            $captureResult = $this->paypalService->captureOrder($token);

            // Update payment status
            $payment->update([
                'status' => 'completed',
                'paid_at' => now(),
                'payment_provider_response' => $captureResult,
            ]);

            // Process wallet deposit
            $transaction = $this->walletService->processDeposit($payment->user, $payment);

            Log::info('[PayPal] ✅ Payment completed and wallet credited', [
                'payment_id' => $payment->id,
                'transaction_id' => $transaction->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment completed successfully',
                'data' => [
                    'payment' => $payment->fresh(),
                    'transaction' => $transaction,
                    'wallet' => $this->walletService->getWalletStats($payment->user),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('[PayPal] ❌ Error processing success callback', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle cancelled PayPal payment
     */
    public function cancel(Request $request)
    {
        try {
            $token = $request->query('token'); // PayPal order ID

            Log::info('[PayPal] ❌ Payment cancelled', [
                'token' => $token,
                'query' => $request->query(),
            ]);

            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing PayPal token',
                ], 400);
            }

            // Find payment by PayPal order ID
            $payment = Payment::where('provider', 'paypal')
                ->where('provider_reference', $token)
                ->first();

            if ($payment && $payment->status === 'pending') {
                $payment->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'failure_reason' => 'User cancelled the payment',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Payment was cancelled',
                'data' => [
                    'payment' => $payment,
                ],
            ]);
        } catch (Exception $e) {
            Log::error('[PayPal] ❌ Error processing cancel callback', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process cancellation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check PayPal order status
     */
    public function checkStatus(Request $request, $orderId)
    {
        try {
            $payment = Payment::where('provider', 'paypal')
                ->where('provider_reference', $orderId)
                ->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found',
                ], 404);
            }

            // Ensure the payment belongs to the authenticated user
            if ($payment->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Get order details from PayPal
            $orderDetails = $this->paypalService->getOrderDetails($orderId);

            // If we got a timeout/pending status due to API issues, return early
            if (isset($orderDetails['note']) && str_contains($orderDetails['note'], 'timeout')) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'payment' => $payment,
                        'paypal_status' => 'PENDING',
                        'timeout_issue' => true,
                    ],
                ]);
            }

            // Update payment if status changed
            if ($orderDetails['status'] === 'COMPLETED' && $payment->status !== 'completed') {
                $payment->update([
                    'status' => 'completed',
                    'paid_at' => now(),
                    'payment_provider_response' => $orderDetails,
                ]);

                // Process wallet deposit if not already done
                $existingTransaction = $this->walletService->getTransactionByPayment($payment);
                if (!$existingTransaction) {
                    $transaction = $this->walletService->processDeposit($payment->user, $payment);

                    return response()->json([
                        'success' => true,
                        'message' => 'Payment completed',
                        'data' => [
                            'payment' => $payment->fresh(),
                            'transaction' => $transaction,
                            'wallet' => $this->walletService->getWalletStats($payment->user),
                        ],
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'payment' => $payment,
                    'paypal_status' => $orderDetails['status'],
                ],
            ]);
        } catch (Exception $e) {
            Log::error('[PayPal] ❌ Error checking order status', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
