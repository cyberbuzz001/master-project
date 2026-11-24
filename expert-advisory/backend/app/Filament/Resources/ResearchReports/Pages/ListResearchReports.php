<?php

namespace App\Filament\Resources\ResearchReports\Pages;

use App\Filament\Resources\ResearchReports\ResearchReportResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;

class ListResearchReports extends ListRecords
{
    protected static string $resource = ResearchReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateQuantitativeReport')
                ->label('Generate Daily Quantitative Report')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Generate & Distribute Daily Research Report')
                ->modalDescription('Triggers the automated Indian-market quantitative signal engine, verifies SEBI Compliance Gate separation of duties, publishes actionable recommendations, and distributes to active subscribers and trial users via WhatsApp and Email.')
                ->action(function () {
                    try {
                        Artisan::call('research:generate-and-distribute', [
                            '--auto-publish' => true,
                            '--force-dispatch' => true,
                        ]);
                        Notification::make()
                            ->title('Quantitative Research Report Generated & Published')
                            ->body('Report created, verified under SEBI compliance, and dispatched to eligible subscribers and trial leads via WhatsApp & Email.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Generation Failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}
