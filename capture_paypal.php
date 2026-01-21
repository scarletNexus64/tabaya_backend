<?php

/**
 * Script pour capturer un paiement PayPal approuvé
 *
 * Usage: php capture_paypal.php <order_id>
 * Example: php capture_paypal.php 8U611753AH8149916
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Payment\PayPalService;
use App\Services\WalletService;
use App\Models\Payment;

if ($argc < 2) {
    echo "Usage: php capture_paypal.php <order_id>\n";
    echo "Example: php capture_paypal.php 8U611753AH8149916\n";
    exit(1);
}

$orderId = $argv[1];

echo "🔍 Recherche du paiement PayPal : {$orderId}\n";

// Find payment in database
$payment = Payment::where('provider', 'paypal')
    ->where('provider_reference', $orderId)
    ->first();

if (!$payment) {
    echo "❌ Paiement non trouvé dans la base de données\n";
    exit(1);
}

echo "✅ Paiement trouvé (ID: {$payment->id})\n";
echo "   User ID: {$payment->user_id}\n";
echo "   Amount: {$payment->amount} FCFA\n";
echo "   Status: {$payment->status}\n";

if ($payment->status === 'completed') {
    echo "✅ Ce paiement est déjà complété !\n";
    exit(0);
}

echo "\n📡 Vérification du statut sur PayPal...\n";

try {
    $paypalService = app(PayPalService::class);
    $walletService = app(WalletService::class);

    // Get order details from PayPal
    echo "   Récupération des détails de l'ordre...\n";
    $orderDetails = $paypalService->getOrderDetails($orderId);

    echo "   Status PayPal: {$orderDetails['status']}\n";

    if ($orderDetails['status'] === 'APPROVED') {
        echo "\n💰 Le paiement est APPROUVÉ ! Capture en cours...\n";

        // Capture the payment
        $captureResult = $paypalService->captureOrder($orderId);

        echo "   ✅ Paiement capturé avec succès !\n";

        // Update payment status
        $payment->update([
            'status' => 'completed',
            'paid_at' => now(),
            'payment_provider_response' => $captureResult,
        ]);

        echo "   ✅ Statut du paiement mis à jour\n";

        // Process wallet deposit
        $transaction = $walletService->processDeposit($payment->user, $payment);

        echo "   ✅ Wallet crédité ! Transaction ID: {$transaction->id}\n";
        echo "   💵 Nouveau solde: {$transaction->balance_after} FCFA\n";

        echo "\n🎉 Paiement complété avec succès !\n";

    } elseif ($orderDetails['status'] === 'COMPLETED') {
        echo "\n✅ Le paiement est déjà COMPLÉTÉ sur PayPal\n";

        // Update payment status
        $payment->update([
            'status' => 'completed',
            'paid_at' => now(),
            'payment_provider_response' => $orderDetails,
        ]);

        // Process wallet deposit if not done
        $existingTransaction = $walletService->getTransactionByPayment($payment);
        if (!$existingTransaction) {
            $transaction = $walletService->processDeposit($payment->user, $payment);
            echo "   ✅ Wallet crédité ! Transaction ID: {$transaction->id}\n";
        } else {
            echo "   ℹ️  Wallet déjà crédité (Transaction ID: {$existingTransaction->id})\n";
        }

        echo "\n🎉 Paiement complété avec succès !\n";

    } else {
        echo "\n⚠️  Status PayPal: {$orderDetails['status']}\n";
        echo "   Le paiement n'est pas encore approuvé ou a été annulé.\n";
    }

} catch (Exception $e) {
    echo "\n❌ Erreur: {$e->getMessage()}\n";
    echo "   Fichier: {$e->getFile()}:{$e->getLine()}\n";
    exit(1);
}
