<?php

namespace App\Services\Payment;

use App\Models\ServiceConfiguration;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class PayPalService
{
    protected ?ServiceConfiguration $config = null;
    protected string $baseUrl;
    protected string $clientId;
    protected string $clientSecret;
    protected string $mode; // 'sandbox' or 'live'

    public function __construct()
    {
        $this->config = ServiceConfiguration::getPayPalConfig();

        if ($this->config && $this->config->isPayPalConfigured()) {
            $this->mode = $this->config->paypal_mode ?? 'sandbox';
            $this->clientId = $this->config->paypal_client_id;
            $this->clientSecret = $this->config->paypal_client_secret;

            // Set base URL based on mode
            $this->baseUrl = $this->mode === 'live'
                ? 'https://api-m.paypal.com'
                : 'https://api-m.sandbox.paypal.com';
        }
    }

    /**
     * Get PayPal access token
     */
    protected function getAccessToken(): string
    {
        $cacheKey = 'paypal_access_token_' . $this->mode;

        return Cache::remember($cacheKey, now()->addMinutes(50), function () {
            Log::info('[PayPal Service] 🔑 Fetching new access token');

            try {
                $response = Http::asForm()
                    ->withBasicAuth($this->clientId, $this->clientSecret)
                    ->post("{$this->baseUrl}/v1/oauth2/token", [
                        'grant_type' => 'client_credentials',
                    ]);

                if (!$response->successful()) {
                    Log::error('[PayPal Service] ❌ Failed to get access token', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                    throw new Exception('Failed to get PayPal access token');
                }

                $data = $response->json();
                Log::info('[PayPal Service] ✅ Access token obtained successfully');

                return $data['access_token'];
            } catch (Exception $e) {
                Log::error('[PayPal Service] ❌ Exception getting access token', [
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }
        });
    }

    /**
     * Create PayPal order for payment
     *
     * @param User $user
     * @param float $amount
     * @param string $currency (default: USD)
     * @param string $description
     * @return array Order details
     * @throws Exception
     */
    public function createOrder(
        User $user,
        float $amount,
        string $currency = 'USD',
        string $description = 'Wallet deposit'
    ): array {
        if (!$this->config || !$this->config->isPayPalConfigured()) {
            throw new Exception('PayPal service is not configured properly');
        }

        Log::info("╔════════════════════════════════════════════════════════════════════╗");
        Log::info("║ [PayPal Service] 💳 CREATING PAYPAL ORDER                         ║");
        Log::info("╚════════════════════════════════════════════════════════════════════╝");
        Log::info("   👤 User: {$user->name} (ID: {$user->id})");
        Log::info("   💰 Amount: {$amount} {$currency}");
        Log::info("   📝 Description: {$description}");
        Log::info("   🌍 Mode: {$this->mode}");

        try {
            $accessToken = $this->getAccessToken();

            $returnUrl = config('app.url') . '/api/payments/paypal/success';
            $cancelUrl = config('app.url') . '/api/payments/paypal/cancel';

            $orderData = [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'amount' => [
                            'currency_code' => $currency,
                            'value' => number_format($amount, 2, '.', ''),
                        ],
                        'description' => $description,
                    ],
                ],
                'application_context' => [
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'brand_name' => config('app.name', 'TABAYA'),
                ],
            ];

            Log::info("   📦 Order Data: " . json_encode($orderData));

            $response = Http::withToken($accessToken)
                ->timeout(120) // Increase timeout to 120 seconds for sandbox
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Prefer' => 'return=representation',
                ])
                ->post("{$this->baseUrl}/v2/checkout/orders", $orderData);

            if (!$response->successful()) {
                Log::error('[PayPal Service] ❌ Failed to create order', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Failed to create PayPal order: ' . $response->body());
            }

            $order = $response->json();
            Log::info("   ✅ PayPal Order Created: {$order['id']}");
            Log::info("   🔗 Status: {$order['status']}");
            Log::info("   📋 Full PayPal Response: " . json_encode($order));

            // Extract approval URL
            $approvalUrl = collect($order['links'] ?? [])
                ->firstWhere('rel', 'approve')['href'] ?? null;

            if (!$approvalUrl) {
                throw new Exception('Approval URL not found in PayPal response');
            }

            Log::info("   🌐 Approval URL: {$approvalUrl}");

            return [
                'order_id' => $order['id'],
                'status' => $order['status'],
                'approval_url' => $approvalUrl,
                'amount' => $amount,
                'currency' => $currency,
            ];
        } catch (Exception $e) {
            Log::error('[PayPal Service] ❌ Exception creating order', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Capture/Complete a PayPal order
     *
     * @param string $orderId
     * @return array Capture details
     * @throws Exception
     */
    public function captureOrder(string $orderId): array
    {
        if (!$this->config || !$this->config->isPayPalConfigured()) {
            throw new Exception('PayPal service is not configured properly');
        }

        Log::info("╔════════════════════════════════════════════════════════════════════╗");
        Log::info("║ [PayPal Service] 💰 CAPTURING PAYPAL ORDER                        ║");
        Log::info("╚════════════════════════════════════════════════════════════════════╝");
        Log::info("   📦 Order ID: {$orderId}");

        try {
            $accessToken = $this->getAccessToken();

            $response = Http::withToken($accessToken)
                ->timeout(120) // Increase timeout to 120 seconds for sandbox
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Prefer' => 'return=representation',
                ])
                ->withBody('{}', 'application/json')
                ->post("{$this->baseUrl}/v2/checkout/orders/{$orderId}/capture");

            if (!$response->successful()) {
                Log::error('[PayPal Service] ❌ Failed to capture order', [
                    'order_id' => $orderId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Failed to capture PayPal order: ' . $response->body());
            }

            $capture = $response->json();
            Log::info("   ✅ Order Captured Successfully");
            Log::info("   🔗 Status: {$capture['status']}");

            return $capture;
        } catch (Exception $e) {
            Log::error('[PayPal Service] ❌ Exception capturing order', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get order details
     *
     * @param string $orderId
     * @return array Order details
     * @throws Exception
     */
    public function getOrderDetails(string $orderId): array
    {
        if (!$this->config || !$this->config->isPayPalConfigured()) {
            throw new Exception('PayPal service is not configured properly');
        }

        try {
            $accessToken = $this->getAccessToken();

            $response = Http::withToken($accessToken)
                ->timeout(120) // Increase timeout to 120 seconds for sandbox
                ->get("{$this->baseUrl}/v2/checkout/orders/{$orderId}");

            if (!$response->successful()) {
                Log::error('[PayPal Service] ❌ Failed to get order details', [
                    'order_id' => $orderId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new Exception('Failed to get PayPal order details');
            }

            return $response->json();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Handle timeout gracefully
            Log::warning('[PayPal Service] ⚠️ Timeout getting order details (will retry)', [
                'order_id' => $orderId,
            ]);
            // Return a pending status instead of throwing
            return [
                'id' => $orderId,
                'status' => 'PENDING',
                'note' => 'PayPal API timeout - status unknown',
            ];
        } catch (Exception $e) {
            Log::error('[PayPal Service] ❌ Exception getting order details', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Initialize a payment with PayPal
     *
     * @param User $user
     * @param float $amount Amount in FCFA (local currency)
     * @param string $description
     * @param string|null $externalId
     * @param mixed|null $payable
     * @param float|null $amountUSD Amount in USD for PayPal (if null, will use $amount)
     * @return Payment
     * @throws Exception
     */
    public function initPayment(
        User $user,
        float $amount,
        string $description,
        ?string $externalId = null,
        $payable = null,
        ?float $amountUSD = null
    ): Payment {
        if (!$this->config || !$this->config->isPayPalConfigured()) {
            throw new Exception('PayPal service is not configured properly');
        }

        // Generate external ID if not provided
        if (!$externalId) {
            $externalId = 'PAYPAL_' . time() . '_' . $user->id;
        }

        // Use USD amount if provided, otherwise use the amount as-is
        $paypalAmount = $amountUSD ?? $amount;

        Log::info("   💱 Payment amounts:");
        Log::info("      Local (FCFA): " . number_format($amount, 2));
        Log::info("      PayPal (USD): $" . number_format($paypalAmount, 2));

        // Create PayPal order with USD amount
        $orderData = $this->createOrder($user, $paypalAmount, 'USD', $description);

        // Create payment record in DB with FCFA amount
        $payment = Payment::create([
            'user_id' => $user->id,
            'amount' => $amount,  // Store FCFA amount
            'fees' => 0, // PayPal fees will be deducted by PayPal
            'total' => $amount,  // Store FCFA amount
            'payment_method' => 'paypal',
            'provider' => 'paypal',
            'transaction_reference' => $orderData['order_id'],
            'external_id' => $externalId,
            'provider_reference' => $orderData['order_id'],
            'status' => 'pending',
            'description' => $description,
            'payment_provider_response' => $orderData,
            'payable_type' => $payable ? get_class($payable) : null,
            'payable_id' => $payable?->id,
        ]);

        Log::info("   ✅ Payment record created with ID: {$payment->id}");

        return $payment;
    }
}
