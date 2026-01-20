<?php

namespace App\Filament\Widgets;

use App\Models\Contribution;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ContributionsChart extends ChartWidget
{
    protected static ?string $heading = 'Contributions par Mois';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $monthlyStats = Contribution::where('status', 'completed')
            ->selectRaw('strftime("%Y-%m", created_at) as month, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->take(6)
            ->get()
            ->reverse();

        return [
            'datasets' => [
                [
                    'label' => 'Montant (FCFA)',
                    'data' => $monthlyStats->pluck('total')->toArray(),
                    'backgroundColor' => '#D4AF37',
                    'borderColor' => '#D4AF37',
                ],
            ],
            'labels' => $monthlyStats->map(function ($stat) {
                $date = \DateTime::createFromFormat('Y-m', $stat->month);
                return $date ? $date->format('M Y') : $stat->month;
            })->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
