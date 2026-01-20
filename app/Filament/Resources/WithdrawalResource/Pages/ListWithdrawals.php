<?php

namespace App\Filament\Resources\WithdrawalResource\Pages;

use App\Filament\Resources\WithdrawalResource;
use App\Models\Contribution;
use App\Models\Withdrawal;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListWithdrawals extends ListRecords
{
    protected static string $resource = WithdrawalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            WithdrawalResource\Widgets\WithdrawalStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tous')
                ->badge(Withdrawal::count()),
            'pending' => Tab::make('En Attente')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending'))
                ->badge(Withdrawal::where('status', 'pending')->count())
                ->badgeColor('warning'),
            'approved' => Tab::make('Approuvés')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'approved'))
                ->badge(Withdrawal::where('status', 'approved')->count())
                ->badgeColor('info'),
            'completed' => Tab::make('Terminés')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge(Withdrawal::where('status', 'completed')->count())
                ->badgeColor('success'),
            'rejected' => Tab::make('Rejetés')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'rejected'))
                ->badge(Withdrawal::where('status', 'rejected')->count())
                ->badgeColor('danger'),
        ];
    }
}
