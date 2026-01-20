<?php

namespace App\Filament\Widgets;

use App\Services\WalletService;
use App\Models\WalletTransaction;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformRevenueWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $walletService = app(WalletService::class);
        $revenue = $walletService->getPlatformRevenue();

        // Total wallets balance
        $totalWalletsBalance = \App\Models\Wallet::sum('balance');

        // Recent commissions (last 30 days)
        $recentCommissions = WalletTransaction::where('type', 'commission')
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('commission');

        return [
            Stat::make('Revenue Total Plateforme', number_format($revenue['total_commissions'], 0, ',', ' ') . ' XAF')
                ->description('Total des commissions encaissées')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart([7, 12, 15, 18, 22, 25, 30]),

            Stat::make('Commissions (30j)', number_format($recentCommissions, 0, ',', ' ') . ' XAF')
                ->description('Commissions des 30 derniers jours')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('warning'),

            Stat::make('Total Dépôts', number_format($revenue['total_deposits'], 0, ',', ' ') . ' XAF')
                ->description('Somme de tous les dépôts')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('info'),

            Stat::make('Solde Total Wallets', number_format($totalWalletsBalance, 0, ',', ' ') . ' XAF')
                ->description('Somme disponible dans tous les wallets')
                ->descriptionIcon('heroicon-m-wallet')
                ->color('primary'),
        ];
    }
}
