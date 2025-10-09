<?php

namespace App\Filament\Resources\ProductionPlanResource\Pages;

use App\Filament\Resources\ProductionPlanResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewProductionPlan extends ViewRecord
{
    protected static string $resource = ProductionPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
            Actions\Action::make('schedule')
                ->label('Jadwalkan')
                ->icon('heroicon-o-calendar-days')
                ->color('warning')
                ->visible(function () {
                    return $this->getRecord()->status === 'draft';
                })
                ->requiresConfirmation()
                ->action(function () {
                    $this->getRecord()->update(['status' => 'scheduled']);
                    // TODO: Add to production schedule logic
                }),
        ];
    }
}