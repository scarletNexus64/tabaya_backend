<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\PlatformSetting;
use App\Models\Payment;
use App\Models\Contribution;
use Illuminate\Support\Facades\DB;
use Exception;

class WalletService
{
    /**
     * Get or create wallet for user
     */
    public function getOrCreateWallet(User $user): Wallet
    {
        return $user->wallet ?? $this->createWallet($user);
    }

    /**
     * Create wallet for user
     */
    public function createWallet(User $user): Wallet
    {
        return Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'currency' => 'XAF',
            'status' => 'active',
        ]);
    }

    /**
     * Get wallet balance
     */
    public function getBalance(User $user): float
    {
        $wallet = $this->getOrCreateWallet($user);
        return (float) $wallet->balance;
    }

    /**
     * Process deposit (after payment is completed)
     */
    public function processDeposit(User $user, Payment $payment): WalletTransaction
    {
        $wallet = $this->getOrCreateWallet($user);

        if (!$wallet->isActive()) {
            throw new Exception('Wallet is not active');
        }

        // Calculate commission
        $commissionPercentage = PlatformSetting::getDepositCommission();
        $commission = ($payment->amount * $commissionPercentage) / 100;
        $netAmount = $payment->amount - $commission;

        return DB::transaction(function () use ($wallet, $user, $payment, $commission, $netAmount, $commissionPercentage) {
            $balanceBefore = $wallet->balance;
            $balanceAfter = $wallet->balance + $netAmount;

            // Record wallet transaction
            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'deposit',
                'amount' => $payment->amount,
                'fees' => $payment->fees ?? 0,
                'commission' => $commission,
                'net_amount' => $netAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'payment_method' => $payment->payment_method,
                'phone_number' => $payment->phone_number,
                'provider_reference' => $payment->provider_reference,
                'transactionable_type' => get_class($payment),
                'transactionable_id' => $payment->id,
                'description' => "Dépôt wallet via {$payment->payment_method}" . ($commission > 0 ? " (Commission: {$commissionPercentage}%)" : ""),
                'completed_at' => now(),
            ]);

            // Update wallet balance
            $wallet->update([
                'balance' => $balanceAfter,
                'total_deposited' => $wallet->total_deposited + $netAmount,
            ]);

            return $transaction;
        });
    }

    /**
     * Process contribution from wallet
     */
    public function processContribution(User $user, Contribution $contribution, float $amount): WalletTransaction
    {
        $wallet = $this->getOrCreateWallet($user);

        if (!$wallet->isActive()) {
            throw new Exception('Wallet is not active');
        }

        if (!$wallet->hasSufficientBalance($amount)) {
            throw new Exception('Insufficient wallet balance');
        }

        return DB::transaction(function () use ($wallet, $user, $contribution, $amount) {
            $balanceBefore = $wallet->balance;
            $balanceAfter = $wallet->balance - $amount;

            // Record wallet transaction
            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'contribution',
                'amount' => $amount,
                'fees' => 0,
                'commission' => 0,
                'net_amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'transactionable_type' => get_class($contribution),
                'transactionable_id' => $contribution->id,
                'description' => 'Contribution à la campagne: ' . $contribution->campaign->title,
                'completed_at' => now(),
            ]);

            // Update wallet balance
            $wallet->update([
                'balance' => $balanceAfter,
                'total_contributed' => $wallet->total_contributed + $amount,
            ]);

            return $transaction;
        });
    }

    /**
     * Process withdrawal
     */
    public function processWithdrawal(User $user, float $amount, string $phoneNumber, string $paymentMethod): WalletTransaction
    {
        $wallet = $this->getOrCreateWallet($user);

        if (!$wallet->isActive()) {
            throw new Exception('Wallet is not active');
        }

        $minimumWithdrawal = PlatformSetting::getMinimumWithdrawal();
        if ($amount < $minimumWithdrawal) {
            throw new Exception("Minimum withdrawal amount is {$minimumWithdrawal} XAF");
        }

        if (!$wallet->hasSufficientBalance($amount)) {
            throw new Exception('Insufficient wallet balance');
        }

        // Calculate commission
        $commissionPercentage = PlatformSetting::getWithdrawalCommission();
        $commission = ($amount * $commissionPercentage) / 100;
        $netAmount = $amount - $commission;

        return DB::transaction(function () use ($wallet, $user, $amount, $commission, $netAmount, $commissionPercentage, $phoneNumber, $paymentMethod) {
            $balanceBefore = $wallet->balance;
            $balanceAfter = $wallet->balance - $amount;

            // Record withdrawal transaction (pending until processed)
            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'fees' => 0,
                'commission' => $commission,
                'net_amount' => $netAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'phone_number' => $phoneNumber,
                'description' => "Demande de retrait wallet vers {$paymentMethod}" . ($commission > 0 ? " (Commission: {$commissionPercentage}%)" : ""),
            ]);

            // Deduct from wallet immediately (reserved for withdrawal)
            $wallet->update([
                'balance' => $balanceAfter,
                'total_withdrawn' => $wallet->total_withdrawn + $amount,
            ]);

            return $transaction;
        });
    }

    /**
     * Refund a transaction
     */
    public function refundTransaction(WalletTransaction $transaction): WalletTransaction
    {
        if ($transaction->type !== 'contribution' && $transaction->type !== 'withdrawal') {
            throw new Exception('Only contributions and withdrawals can be refunded');
        }

        if ($transaction->status !== 'completed' && $transaction->status !== 'failed') {
            throw new Exception('Transaction cannot be refunded');
        }

        $wallet = $transaction->wallet;

        return DB::transaction(function () use ($wallet, $transaction) {
            $balanceBefore = $wallet->balance;
            $balanceAfter = $wallet->balance + $transaction->amount;

            // Create refund transaction
            $refund = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $transaction->user_id,
                'type' => 'refund',
                'amount' => $transaction->amount,
                'fees' => 0,
                'commission' => 0,
                'net_amount' => $transaction->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'transactionable_type' => get_class($transaction),
                'transactionable_id' => $transaction->id,
                'description' => 'Remboursement - ' . $transaction->description,
                'completed_at' => now(),
            ]);

            // Update wallet balance
            $wallet->update([
                'balance' => $balanceAfter,
            ]);

            // Mark original transaction as refunded
            $transaction->update(['status' => 'refunded']);

            return $refund;
        });
    }

    /**
     * Get transaction history
     */
    public function getTransactionHistory(User $user, ?string $type = null, int $perPage = 20)
    {
        $wallet = $this->getOrCreateWallet($user);

        $query = $wallet->transactions()
            ->orderBy('created_at', 'desc');

        if ($type) {
            $query->where('type', $type);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get wallet statistics
     */
    public function getWalletStats(User $user): array
    {
        $wallet = $this->getOrCreateWallet($user);

        return [
            'balance' => (float) $wallet->balance,
            'total_deposited' => (float) $wallet->total_deposited,
            'total_withdrawn' => (float) $wallet->total_withdrawn,
            'total_contributed' => (float) $wallet->total_contributed,
            'currency' => $wallet->currency,
            'status' => $wallet->status,
        ];
    }

    /**
     * Get transaction by payment
     */
    public function getTransactionByPayment(Payment $payment): ?WalletTransaction
    {
        return WalletTransaction::where('transactionable_type', get_class($payment))
            ->where('transactionable_id', $payment->id)
            ->where('type', 'deposit')
            ->first();
    }

    /**
     * Get platform revenue (total commissions)
     */
    public function getPlatformRevenue(): array
    {
        // Sum commissions from deposits
        $depositCommissions = WalletTransaction::where('type', 'deposit')
            ->where('status', 'completed')
            ->sum('commission');

        // Sum commissions from withdrawals
        $withdrawalCommissions = WalletTransaction::where('type', 'withdrawal')
            ->where('status', 'completed')
            ->sum('commission');

        $totalCommissions = $depositCommissions + $withdrawalCommissions;

        $totalDeposits = WalletTransaction::where('type', 'deposit')
            ->where('status', 'completed')
            ->sum('amount');

        $totalWithdrawals = WalletTransaction::where('type', 'withdrawal')
            ->where('status', 'completed')
            ->sum('amount');

        $totalContributions = WalletTransaction::where('type', 'contribution')
            ->where('status', 'completed')
            ->sum('amount');

        return [
            'total_commissions' => (float) $totalCommissions,
            'deposit_commissions' => (float) $depositCommissions,
            'withdrawal_commissions' => (float) $withdrawalCommissions,
            'total_deposits' => (float) $totalDeposits,
            'total_withdrawals' => (float) $totalWithdrawals,
            'total_contributions' => (float) $totalContributions,
            'currency' => 'XAF',
        ];
    }
}
