<?php

namespace App\Filament\Resources\ScheduledActions\Pages;

use App\Domain\Crm\AutomationWorkflowEngine;
use App\Filament\Resources\ScheduledActions\ScheduledActionResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageScheduledActions extends ManageRecords
{
    protected static string $resource = ScheduledActionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runPendingNow')
                ->label('Run pending queue now')
                ->visible(fn (): bool => auth()->user()->can('automation.manage'))
                ->requiresConfirmation()
                ->action(function (): void {
                    $processed = app(AutomationWorkflowEngine::class)->processPendingActions(50);
                    Notification::make()->title("Processed {$processed} queued action(s)")->success()->send();
                }),
        ];
    }
}
