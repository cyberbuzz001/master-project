<?php

namespace App\Filament\Resources\MessageTemplates\Pages;

use App\Filament\Resources\MessageTemplates\MessageTemplateResource;
use Database\Seeders\WhatsAppTemplateCatalogueSeeder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageMessageTemplates extends ManageRecords
{
    protected static string $resource = MessageTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('seedCatalogue')
                ->label('Load bilingual draft catalogue')
                ->visible(fn (): bool => auth()->user()->can('templates.manage'))
                ->requiresConfirmation()
                ->action(function (): void {
                    app(WhatsAppTemplateCatalogueSeeder::class)->run();
                    Notification::make()->title('English & Hindi draft templates loaded')->success()->send();
                }),
            MessageTemplateResource::createDraftAction(),
        ];
    }
}
