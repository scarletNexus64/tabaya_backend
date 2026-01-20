<?php

namespace App\Filament\Widgets;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalContributions = Contribution::where('status', 'completed')->sum('amount');
        $totalCampaigns = Campaign::count();
        $activeCampaigns = Campaign::where('status', 'active')->count();
        $totalUsers = User::count();
        $pendingCampaigns = Campaign::where('status', 'pending')->count();

        return [
            Stat::make('Total Contributions', number_format($totalContributions, 0, ',', ' ') . ' FCFA')
                ->description('Montant total collecté')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->chart([7, 2, 10, 3, 15, 4, 17]),

            Stat::make('Campagnes Actives', $activeCampaigns)
                ->description($totalCampaigns . ' campagnes au total')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary')
                ->chart([3, 2, 5, 4, 6, 5, 7]),

            Stat::make('Campagnes en Attente', $pendingCampaigns)
                ->description('À valider')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->chart([1, 2, 1, 3, 2, 4, 3]),

            Stat::make('Utilisateurs', $totalUsers)
                ->description('Membres inscrits')
                ->descriptionIcon('heroicon-m-users')
                ->color('info')
                ->chart([10, 12, 15, 18, 22, 25, 30]),
        ];
    }
}
