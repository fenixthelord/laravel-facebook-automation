<?php

namespace Fenixthelord\FacebookAutomation\Filament\Pages;

use BackedEnum;
use DateTimeZone;
use Fenixthelord\FacebookAutomation\Services\SettingsRepository;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

class FacebookAutomationSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static ?string $navigationLabel = 'Settings';

    protected static string|UnitEnum|null $navigationGroup = 'Facebook Automation';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 40;

    protected string $view = 'facebook-automation::filament.pages.settings';

    public ?array $data = [];

    public function getTitle(): string
    {
        return 'Facebook Automation Settings';
    }

    public function mount(SettingsRepository $settings): void
    {
        $this->form->fill([
            'enabled' => $settings->bool('enabled', true),
            'automatic_posts' => $settings->bool('features.automatic_posts', true),
            'ai_generation' => $settings->bool('features.ai_generation', true),
            'template_fallback' => $settings->bool('features.template_fallback', true),
            'private_replies' => $settings->bool('features.private_replies', true),
            'public_replies' => $settings->bool('features.public_replies', true),
            'link_comment' => $settings->bool('features.link_comment', true),
            'mode' => $settings->get('schedule.mode', 'review'),
            'timezone' => $settings->get('schedule.timezone', config('app.timezone', 'UTC')),
            'times' => $settings->array('schedule.times', ['09:00', '12:00', '15:00', '18:00', '21:00']),
            'prepare_minutes' => $settings->int('schedule.prepare_minutes', 30),
            'grace_minutes' => $settings->int('schedule.grace_minutes', 15),
            'repeat_days' => $settings->int('schedule.repeat_days', 30),
            'include_out_of_stock' => $settings->bool('schedule.include_out_of_stock', false),
            'max_images' => $settings->int('content.max_images', 4),
            'style_prompt' => $settings->get('content.style_prompt', config('facebook-automation.content.style_prompt')),
            'public_reply_template' => $settings->get('content.public_reply_template', config('facebook-automation.content.public_reply_template')),
            'link_comment_template' => $settings->get('content.link_comment_template', config('facebook-automation.content.link_comment_template')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Features')->schema([
                    Grid::make(3)->schema([
                        Toggle::make('enabled')->label('Enable package'),
                        Toggle::make('automatic_posts')->label('Automatic product posts'),
                        Toggle::make('ai_generation')->label('OpenAI copy generation'),
                        Toggle::make('template_fallback')->label('Template fallback'),
                        Toggle::make('private_replies')->label('Private Messenger replies'),
                        Toggle::make('public_replies')->label('Public comment replies'),
                        Toggle::make('link_comment')->label('Product link in first comment'),
                    ]),
                ]),

                Section::make('Schedule')->schema([
                    Grid::make(3)->schema([
                        Select::make('mode')
                            ->options([
                                'review' => 'Prepare drafts for review',
                                'automatic' => 'Publish automatically',
                            ])
                            ->required(),
                        TextInput::make('timezone')
                            ->label('Timezone')
                            ->helperText('Example: Asia/Damascus or Europe/Bucharest')
                            ->required(),
                        Toggle::make('include_out_of_stock')->label('Include out-of-stock products'),
                    ]),
                    TagsInput::make('times')
                        ->label('Daily publish times')
                        ->suggestions(['09:00', '12:00', '15:00', '18:00', '21:00'])
                        ->required(),
                    Grid::make(4)->schema([
                        TextInput::make('prepare_minutes')->numeric()->integer()->minValue(0)->maxValue(1440)->required(),
                        TextInput::make('grace_minutes')->numeric()->integer()->minValue(1)->maxValue(60)->required(),
                        TextInput::make('repeat_days')->numeric()->integer()->minValue(1)->maxValue(365)->required(),
                        TextInput::make('max_images')->numeric()->integer()->minValue(1)->maxValue(10)->required(),
                    ]),
                ]),

                Section::make('Content')->schema([
                    Textarea::make('style_prompt')
                        ->label('Post style instructions')
                        ->rows(5)
                        ->required()
                        ->maxLength(4000),
                    Textarea::make('public_reply_template')
                        ->label('Public reply template')
                        ->helperText('Use {name} for the commenter name.')
                        ->rows(3)
                        ->required(),
                    Textarea::make('link_comment_template')
                        ->label('First-comment link template')
                        ->helperText('Must contain {product_url}. Optional: {product_name}, {sku}.')
                        ->rows(5)
                        ->required(),
                ]),
            ])
            ->statePath('data');
    }

    public function save(SettingsRepository $settings): void
    {
        $data = $this->form->getState();
        $times = collect($data['times'] ?? [])
            ->map(fn (mixed $time): string => trim((string) $time))
            ->filter(fn (string $time): bool => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($times === []) {
            throw ValidationException::withMessages(['data.times' => 'Enter at least one valid HH:MM time.']);
        }

        $timezone = trim((string) ($data['timezone'] ?? ''));

        try {
            new DateTimeZone($timezone);
        } catch (Throwable) {
            throw ValidationException::withMessages(['data.timezone' => 'Invalid timezone.']);
        }

        $publicReply = trim((string) $data['public_reply_template']);

        if (! str_contains($publicReply, '{name}')) {
            $publicReply = '{name} '.$publicReply;
        }

        $linkComment = trim((string) $data['link_comment_template']);

        if (! str_contains($linkComment, '{product_url}')) {
            $linkComment .= "\n\n{product_url}";
        }

        $map = [
            'enabled' => (bool) $data['enabled'],
            'features.automatic_posts' => (bool) $data['automatic_posts'],
            'features.ai_generation' => (bool) $data['ai_generation'],
            'features.template_fallback' => (bool) $data['template_fallback'],
            'features.private_replies' => (bool) $data['private_replies'],
            'features.public_replies' => (bool) $data['public_replies'],
            'features.link_comment' => (bool) $data['link_comment'],
            'schedule.mode' => (string) $data['mode'],
            'schedule.timezone' => $timezone,
            'schedule.times' => $times,
            'schedule.prepare_minutes' => min(1440, max(0, (int) $data['prepare_minutes'])),
            'schedule.grace_minutes' => min(60, max(1, (int) $data['grace_minutes'])),
            'schedule.repeat_days' => min(365, max(1, (int) $data['repeat_days'])),
            'schedule.include_out_of_stock' => (bool) $data['include_out_of_stock'],
            'content.max_images' => min(10, max(1, (int) $data['max_images'])),
            'content.style_prompt' => trim((string) $data['style_prompt']),
            'content.public_reply_template' => $publicReply,
            'content.link_comment_template' => $linkComment,
        ];

        foreach ($map as $key => $value) {
            $settings->set($key, $value);
        }

        Notification::make()->title('Facebook Automation settings saved')->success()->send();
    }
}
