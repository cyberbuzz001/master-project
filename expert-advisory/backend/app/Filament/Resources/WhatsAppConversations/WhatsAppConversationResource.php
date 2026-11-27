<?php

namespace App\Filament\Resources\WhatsAppConversations;

use App\Domain\Communications\WhatsAppInboxService;
use App\Domain\Communications\WhatsAppService;
use App\Filament\Resources\WhatsAppConversations\Pages\ManageWhatsAppConversations;
use App\Models\AiConversation;
use App\Models\Lead;
use App\Models\MessageTemplate;
use App\Models\SuppressionRecord;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

class WhatsAppConversationResource extends Resource
{
    protected static ?string $model = AiConversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Communications';

    protected static ?string $navigationLabel = 'WhatsApp inbox';

    public static function canViewAny(): bool
    {
        return auth()->user()->can('messages.send_approved');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('channel', 'whatsapp')->with('lead')->whereIn('lead_id', Lead::query()->visibleTo(auth()->user())->select('id'));
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('last_activity_at', 'desc')->columns([
            TextColumn::make('lead.full_name')->label('Contact')->searchable(),
            TextColumn::make('lead.mobile')->label('Mobile')->searchable(),
            TextColumn::make('lead.preferred_language')->label('Lang')->badge()->formatStateUsing(fn (?string $state) => strtoupper($state ?: 'en')),
            TextColumn::make('lead.communication_state')->label('Consent / State')->badge(),
            TextColumn::make('window_status')->label('24h Window')->badge()
                ->state(fn (AiConversation $record): string => $record->lead && app(WhatsAppService::class)->isInsideCustomerServiceWindow($record->lead) ? 'Open' : 'Template Only')
                ->color(fn (string $state): string => $state === 'Open' ? 'success' : 'warning'),
            IconColumn::make('is_paused_for_human')->label('Human takeover')->boolean(),
            TextColumn::make('total_messages')->label('Msgs'),
            TextColumn::make('last_activity_at')->dateTime('d M Y H:i', 'Asia/Kolkata'),
        ])->recordActions([
            Action::make('history')->label('Conversation')->schema([
                Textarea::make('history')->rows(16)->disabled()->dehydrated(false)->default(function (AiConversation $record): string {
                    Gate::authorize('view', $record->lead);

                    return $record->messages()->reorder('id', 'desc')->limit(100)->get()->reverse()->map(fn ($m) => $m->created_at->timezone('Asia/Kolkata')->format('d M H:i').' '.$m->sender_type.' ['.$m->delivery_status.']'.($m->error_message ? ' ('.$m->error_message.')' : '')."\n".$m->message_text)->implode("\n\n");
                }),
            ])->modalSubmitAction(false),
            Action::make('sendTemplate')->label('Send template')
                ->schema([
                    Select::make('template_key')
                        ->label('Approved WhatsApp Template')
                        ->options(fn () => MessageTemplate::query()
                            ->where('channel', 'whatsapp')
                            ->where('status', 'approved')
                            ->where('provider_status', 'APPROVED')
                            ->get()
                            ->mapWithKeys(fn (MessageTemplate $t) => [$t->key => "{$t->name} [{$t->language_code}]"]))
                        ->required()
                        ->searchable(),
                    TextInput::make('param_1')->label('Parameter 1 (Name)')->default(fn (AiConversation $record) => $record->lead?->full_name ?? 'Trader'),
                    TextInput::make('param_2')->label('Parameter 2 (Optional / Link / Expiry)'),
                    TextInput::make('param_3')->label('Parameter 3 (Optional / Portal Link)'),
                ])
                ->action(function (AiConversation $record, array $data): void {
                    Gate::authorize('messages.send_approved');
                    Gate::authorize('update', $record->lead);
                    $template = MessageTemplate::where('key', $data['template_key'])->firstOrFail();
                    $vars = $template->variables ?? [];
                    $inputs = array_values(array_filter([$data['param_1'] ?? null, $data['param_2'] ?? null, $data['param_3'] ?? null], fn ($v) => $v !== null && $v !== ''));
                    $params = array_slice($inputs, 0, count($vars));
                    $result = app(WhatsAppService::class)->sendTemplate($record->lead->mobile, $template->key, $params, $record->lead, $template->language_code);
                    $notice = Notification::make()->title('Template status: '.$result['status']);
                    if ($result['success']) {
                        $notice->success()->body('Provider ID: '.($result['provider_message_id'] ?? 'accepted'));
                    } else {
                        $notice->warning()->body($result['error'] ?? 'Template blocked or rejected.');
                    }
                    $notice->send();
                }),
            Action::make('reply')->label('Reply & take over')->schema([
                Hidden::make('request_key')->default(fn (): string => (string) Str::uuid()),
                Textarea::make('text')->label('Reply')->required()->maxLength(4096)->helperText('Free-text replies require a verified inbound message within the last 24 hours. Sending pauses automated replies.'),
            ])->action(function (AiConversation $record, array $data): void {
                $message = app(WhatsAppInboxService::class)->reply(auth()->user(), $record, $data['text'], $data['request_key']);
                $notice = Notification::make()->title('Reply: '.$message->delivery_status);
                if (in_array($message->delivery_status, ['accepted', 'delivered', 'read'], true)) {
                    $notice->success();
                } else {
                    $notice->warning()->body($message->error_message);
                }
                $notice->send();
            }),
            Action::make('takeover')->label(fn (AiConversation $record): string => $record->is_paused_for_human ? 'Resume automation' : 'Take over')->schema([Textarea::make('reason')->required()->minLength(10)->maxLength(500)])
                ->action(fn (AiConversation $record, array $data) => app(WhatsAppInboxService::class)->takeover(auth()->user(), $record, ! $record->is_paused_for_human, $data['reason'])),
            Action::make('suppress')->label('Opt-out / Suppress')->color('danger')->requiresConfirmation()
                ->visible(fn (AiConversation $record): bool => $record->lead?->communication_state !== 'OPTED_OUT')
                ->action(function (AiConversation $record): void {
                    Gate::authorize('update', $record->lead);
                    SuppressionRecord::create([
                        'phone_e164' => $record->lead->mobile,
                        'email' => $record->lead->email,
                        'reason' => 'STAFF_MANUAL_OPTOUT',
                        'channel' => 'whatsapp',
                        'evidence_text' => 'Suppressed by staff user #'.auth()->id(),
                        'source' => 'CRM_INBOX',
                        'suppressed_at' => now(),
                    ]);
                    $record->lead->update(['communication_state' => 'OPTED_OUT', 'status' => 'DND', 'is_ai_paused' => true, 'whatsapp_opted_out_at' => now()]);
                    Notification::make()->title('Contact suppressed from WhatsApp')->success()->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWhatsAppConversations::route('/')];
    }
}
