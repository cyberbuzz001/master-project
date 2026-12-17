<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Domain\Crm\LeadStatus;
use App\Filament\Exports\LeadExporter;
use App\Filament\Imports\LeadImporter;
use App\Filament\Resources\Leads\Actions\LeadActions;
use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Models\Campaign;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Vendor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        $tz = config('platform.timezone_display');

        return $table
            ->defaultSort('created_at', 'desc')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->striped()
            ->columns([
                TextColumn::make('full_name')
                    ->label('Lead')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Lead $record) => $record->mobile)
                    ->icon(fn (Lead $record) => $record->escalated_at ? 'heroicon-s-exclamation-triangle' : null)
                    ->iconColor('danger')
                    ->tooltip(fn (Lead $record) => $record->escalated_at ? 'Escalated — needs attention' : null),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => LeadStatus::tryFrom($state)?->getLabel() ?? $state)
                    ->color(fn (string $state) => LeadStatus::tryFrom($state)?->getColor() ?? 'gray')
                    ->sortable(),
                TextColumn::make('communication_state')
                    ->label('Consent & WA')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'CONSENT_VERIFIED', 'ELIGIBLE_WHATSAPP' => 'success',
                        'ELIGIBLE_PHONE' => 'info',
                        'CONSENT_PENDING' => 'warning',
                        'OPTED_OUT', 'DO_NOT_CONTACT' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state) => Lead::COMMUNICATION_STATES[$state] ?? ($state ?: 'Unknown'))
                    ->toggleable(),
                TextColumn::make('ai_score')
                    ->label('AI Score')
                    ->badge()
                    ->alignEnd()
                    ->color(fn (?int $score) => match (true) {
                        $score >= 75 => 'danger',
                        $score >= 50 => 'warning',
                        $score >= 25 => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?int $score, Lead $record) => $score !== null ? "{$score} ({$record->ai_grade})" : '—')
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_ai_paused')
                    ->label('AI Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-hand-raised')
                    ->falseIcon('heroicon-o-cpu-chip')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->tooltip(fn (Lead $record) => $record->is_ai_paused ? 'Human Takeover Active (AI Paused)' : 'AI Automated Nurturing Active')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('preferred_segments')
                    ->label('Markets')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state) => LeadForm::SEGMENTS[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assignedEmployee.user.name')->label('Owner')->placeholder('Unassigned')->toggleable(),
                TextColumn::make('next_followup_at')
                    ->label('Next follow-up')
                    ->dateTime('d M, h:i A', $tz)
                    ->sortable()
                    ->color(fn (Lead $record) => $record->next_followup_at?->isPast() ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('last_contacted_at')->label('Last contact')->since($tz)->sortable()->placeholder('Never')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source.name')->label('Source')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('campaign.name')->label('Campaign')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('duplicate_of_lead_id')
                    ->label('Dup.')
                    ->icon(fn ($state) => $state ? 'heroicon-o-document-duplicate' : null)
                    ->color('warning')
                    ->tooltip('Possible duplicate')
                    ->toggleable(),
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y', $tz)->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->multiple()->options(LeadStatus::options()),
                SelectFilter::make('lead_source_id')->label('Source')->options(fn () => LeadSource::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('campaign_id')->label('Campaign')->options(fn () => Campaign::query()->orderByDesc('id')->pluck('name', 'id'))->searchable(),
                SelectFilter::make('vendor_id')->label('Vendor')->options(fn () => Vendor::query()->orderBy('name')->pluck('name', 'id'))->searchable(),
                SelectFilter::make('assigned_employee_id')
                    ->label('Owner')
                    ->visible(fn () => auth()->user()->canAny(['leads.view_team', 'leads.view_all']))
                    ->options(fn () => Employee::query()->with('user:id,name')->get()->mapWithKeys(fn (Employee $e) => [$e->id => $e->displayName()])),
                TernaryFilter::make('unassigned')
                    ->label('Ownership')
                    ->placeholder('All')
                    ->trueLabel('Unassigned only')
                    ->falseLabel('Assigned only')
                    ->queries(true: fn (Builder $query) => $query->whereNull('assigned_employee_id'), false: fn (Builder $query) => $query->whereNotNull('assigned_employee_id'))
                    ->visible(fn () => auth()->user()->can('leads.view_all')),
                Filter::make('followup_due')
                    ->label('Follow-up due by today')
                    ->query(fn (Builder $query) => $query->whereNotNull('next_followup_at')->where('next_followup_at', '<=', now($tz)->endOfDay()->utc())),
                Filter::make('escalated')->label('Escalated')->query(fn (Builder $query) => $query->whereNotNull('escalated_at')),
                Filter::make('duplicates')->label('Possible duplicates')->query(fn (Builder $query) => $query->whereNotNull('duplicate_of_lead_id')),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Open Lead 360°'),
                Action::make('liveChat')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->iconButton()
                    ->color('success')
                    ->tooltip('Open in WhatsApp Shared Inbox')
                    ->visible(fn () => auth()->user()?->can('messages.send_approved') ?? false)
                    ->action(function (Lead $record) {
                        $conv = app(\App\Domain\Communications\WhatsAppInboxService::class)->openOrCreateForLead(auth()->user(), $record);

                        return redirect(\App\Filament\Pages\WhatsAppSharedInbox::getUrl(['c' => $conv->id]));
                    }),
                ActionGroup::make([
                    ViewAction::make(),
                    LeadActions::recordConsent(),
                    LeadActions::whatsapp(),
                    LeadActions::toggleAiPause(),
                    LeadActions::recalculateScore(),
                    LeadActions::logCall(),
                    LeadActions::scheduleFollowup(),
                    LeadActions::startFreeTrial(),
                    LeadActions::createProposal(),
                    LeadActions::changeStatus(),
                    LeadActions::assign(),
                ]),
            ])
            ->headerActions([
                ImportAction::make()
                    ->label('Import CSV')
                    ->importer(LeadImporter::class)
                    ->maxRows(20000)
                    ->chunkSize(200)
                    ->visible(fn () => auth()->user()->can('leads.import')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    LeadActions::bulkAssign(),
                    ExportBulkAction::make()->exporter(LeadExporter::class)->visible(fn () => auth()->user()->can('leads.export')),
                ]),
            ]);
    }
}
