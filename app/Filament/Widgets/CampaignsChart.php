<?php

namespace App\Filament\Widgets;

use App\Models\Campaign;
use Filament\Widgets\ChartWidget;

class CampaignsChart extends ChartWidget
{
    protected static ?string $heading = 'Statut des Campagnes';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $statusCounts = Campaign::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        $statusLabels = [
            'draft' => 'Brouillon',
            'pending' => 'En Attente',
            'active' => 'Active',
            'completed' => 'Terminée',
            'suspended' => 'Suspendue',
            'rejected' => 'Rejetée',
        ];

        $colors = [
            'draft' => '#9CA3AF',
            'pending' => '#F59E0B',
            'active' => '#10B981',
            'completed' => '#3B82F6',
            'suspended' => '#EF4444',
            'rejected' => '#DC2626',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Campagnes',
                    'data' => $statusCounts->pluck('count')->toArray(),
                    'backgroundColor' => $statusCounts->map(fn($s) => $colors[$s->status] ?? '#6B7280')->toArray(),
                ],
            ],
            'labels' => $statusCounts->map(fn($s) => $statusLabels[$s->status] ?? $s->status)->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
