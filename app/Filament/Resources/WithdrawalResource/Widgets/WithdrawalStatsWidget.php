<?php

namespace App\Filament\Resources\WithdrawalResource\Widgets;

use App\Models\Contribution;
use App\Models\Withdrawal;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WithdrawalStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        // Somme totale des contributions complétées
        $totalContributions = Contribution::where('status', 'completed')->sum('amount');

        // Somme totale des retraits complétés
        $totalWithdrawn = Withdrawal::whereIn('status', ['approved', 'processing', 'completed'])
            ->sum('amount');

        // Somme disponible pour retrait
        $availableForWithdrawal = $totalContributions - $totalWithdrawn;

        // Montant en attente d'approbation
        $pendingWithdrawals = Withdrawal::where('status', 'pending')->sum('amount');

        // Nombre de retraits en attente
        $pendingCount = Withdrawal::where('status', 'pending')->count();

        // Retraits complétés ce mois
        $monthlyWithdrawals = Withdrawal::where('status', 'completed')
            ->whereMonth('completed_at', now()->month)
            ->sum('amount');

        return [
            Stat::make('Montant Total Disponible', number_format($availableForWithdrawal, 0, ',', ' ') . ' FCFA')
                ->description('Disponible pour retrait')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->chart([5, 10, 15, 20, 25, 30, 35]),

            Stat::make('Retraits en Attente', number_format($pendingWithdrawals, 0, ',', ' ') . ' FCFA')
                ->description($pendingCount . ' demande(s) en attente')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->chart([2, 4, 3, 5, 4, 6, 5]),

            Stat::make('Retraits du Mois', number_format($monthlyWithdrawals, 0, ',', ' ') . ' FCFA')
                ->description('Complétés en ' . now()->format('F Y'))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info')
                ->chart([10, 15, 12, 20, 18, 25, 22]),

            Stat::make('Total Retraité', number_format($totalWithdrawn, 0, ',', ' ') . ' FCFA')
                ->description('Tous les retraits')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('primary')
                ->chart([30, 40, 50, 60, 70, 80, 90]),
        ];
    }
}
