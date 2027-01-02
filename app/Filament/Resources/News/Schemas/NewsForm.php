<?php

namespace App\Filament\Resources\News\Schemas;

use App\Enums\NewsStatus;
use App\Models\News;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NewsForm
{
    private const int STEP_MINUTES = 15;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('filament.news_content'))
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextInput::make('subject')
                            ->label(__('filament.news_subject'))
                            ->string()
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            // Fill the slug while it is still empty; an edited slug is
                            // never overwritten by a subject change.
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })
                            ->columnSpanFull(),

                        TextInput::make('slug')
                            ->label(__('filament.news_slug'))
                            ->helperText(__('filament.news_slug_helper'))
                            ->string()
                            ->maxLength(255)
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && Str::slug((string) $value) === '') {
                                    $fail(__('filament.news_slug_invalid'));
                                }
                            })
                            // The detail route matches one path segment, so a custom
                            // slug is stored as a single URL-safe slug.
                            ->dehydrateStateUsing(static fn (?string $state): ?string => filled($state) ? Str::slug($state) : null)
                            ->placeholder(fn (Get $get): string => Str::slug((string) $get('subject')))
                            ->columnSpanFull(),

                        RichEditor::make('body')
                            ->label(__('filament.news_body'))
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make(__('filament.news_publishing'))
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'news-publishing'])
                    ->schema([
                        Radio::make('status')
                            ->label(__('filament.news_status'))
                            ->options(fn (?News $record): array => [
                                NewsStatus::Draft->value     => NewsStatus::Draft->getLabel(),
                                NewsStatus::Published->value => $record?->isLive()
                                    ? NewsStatus::Published->getLabel()
                                    : __('filament.news_publish_now'),
                                NewsStatus::Scheduled->value => NewsStatus::Scheduled->getLabel(),
                            ])
                            ->default(NewsStatus::Draft->value)
                            ->required()
                            ->live(),

                        DatePicker::make('publish_date')
                            ->label(__('filament.news_publish_date'))
                            ->native(false)
                            ->live()
                            ->visible(self::isScheduled(...))
                            ->required(),

                        Select::make('publish_time')
                            ->label(__('filament.news_publish_time'))
                            ->helperText(__('filament.news_publish_time_helper'))
                            ->options(fn (Get $get, ?News $record): array => self::times($get('publish_date'), $record))
                            ->searchable()
                            ->native(false)
                            ->visible(self::isScheduled(...))
                            ->required()
                            ->rule(static fn (Get $get, ?News $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $at = self::scheduledAt($get('publish_date'), $value, $record);

                                // An unchanged time stays valid, even once it has passed.
                                if ($at instanceof Carbon && !$at->isFuture() && !$record?->published_at?->equalTo($at)) {
                                    $fail(__('filament.news_publish_time_past'));
                                }
                            }),

                        Toggle::make('public')
                            ->label(__('filament.news_public'))
                            ->belowLabel(__('filament.news_public_helper'))
                            ->inlineLabel()
                            ->default(false)
                            ->onColor('success')
                            ->onIcon(Phosphor::CheckLight)
                            ->offColor('danger')
                            ->offIcon(Phosphor::XLight),

                        Toggle::make('send_notifications')
                            ->label(__('filament.news_send_notifications'))
                            ->belowLabel(__('filament.news_notify_helper'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->default(false)
                            ->onColor('success')
                            ->onIcon(Phosphor::CheckLight)
                            ->offColor('danger')
                            ->offIcon(Phosphor::XLight),
                    ]),
            ]);
    }

    /**
     * The form's data as news attributes: the publishing fields become `published_at`.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function toAttributes(array $data, ?News $record = null): array
    {
        $publishedAt = match (NewsStatus::from($data['status'])) {
            NewsStatus::Draft     => null,
            NewsStatus::Published => $record?->isLive() ? $record->published_at : now(),
            NewsStatus::Scheduled => self::scheduledAt($data['publish_date'], $data['publish_time'], $record),
        };

        return [
            ...Arr::except($data, ['status', 'publish_date', 'publish_time']),
            'published_at' => $publishedAt,
        ];
    }

    /**
     * The publishing fields for a stored news item.
     *
     * @return array<string, mixed>
     */
    public static function publishingState(News $record): array
    {
        $status = $record->status();
        $scheduled = $status === NewsStatus::Scheduled;

        return [
            'status'             => $status->value,
            'publish_date'       => $scheduled ? $record->published_at?->format('Y-m-d') : null,
            'publish_time'       => $scheduled ? $record->published_at?->format('H:i') : null,
            'send_notifications' => $record->notify_on_publish,
        ];
    }

    private static function isScheduled(Get $get): bool
    {
        return $get('status') === NewsStatus::Scheduled->value;
    }

    /**
     * Every quarter hour of the day, because that is how often scheduled news
     * is announced. An item stored at another time keeps that time on its own day.
     *
     * @return array<string, string>
     */
    private static function times(mixed $date, ?News $record): array
    {
        $times = [];

        for ($minute = 0; $minute < 24 * 60; $minute += self::STEP_MINUTES) {
            $times[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
        }

        if ($record?->published_at !== null && filled($date) && $record->published_at->isSameDay(Carbon::parse($date))) {
            $times[] = $record->published_at->format('H:i');
        }

        $times = array_unique($times);
        sort($times);

        return array_combine($times, $times);
    }

    /**
     * The chosen moment. The stored one comes back unchanged, with its seconds.
     */
    private static function scheduledAt(mixed $date, mixed $time, ?News $record): ?Carbon
    {
        if (blank($date) || blank($time)) {
            return null;
        }

        $at = Carbon::parse($date)->setTimeFromTimeString((string) $time);
        $stored = $record?->published_at;

        return $stored?->copy()->startOfMinute()->equalTo($at) ? $stored : $at;
    }
}
