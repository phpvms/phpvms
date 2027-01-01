<?php

namespace App\Filament\Resources\News\Schemas;

use App\Models\News;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NewsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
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

                Toggle::make('public')
                    ->label(__('filament.news_public'))
                    ->belowLabel(__('filament.news_public_helper'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->default(false)
                    ->onColor('success')
                    ->onIcon(Phosphor::CheckLight)
                    ->offColor('danger')
                    ->offIcon(Phosphor::XLight),

                // Form-only switch: published_at (null = draft) stays the source of truth.
                Toggle::make('is_draft')
                    ->label(__('filament.news_draft'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->live()
                    ->dehydrated(false)
                    ->default(false)
                    ->afterStateHydrated(fn (Toggle $component, ?News $record): Toggle => $component->state($record instanceof News && $record->published_at === null))
                    ->onColor('success')
                    ->onIcon(Phosphor::CheckLight)
                    ->offColor('danger')
                    ->offIcon(Phosphor::XLight),

                DateTimePicker::make('published_at')
                    ->label(__('filament.news_published_at'))
                    ->helperText(__('filament.news_published_at_helper'))
                    ->nullable()
                    ->native(false)
                    ->columnSpanFull()
                    ->live()
                    ->hidden(fn (Get $get): bool => (bool) $get('is_draft'))
                    // A hidden field must still be saved, so a draft clears an old date.
                    ->dehydratedWhenHidden()
                    ->mutateDehydratedStateUsing(fn (Get $get, mixed $state): mixed => $get('is_draft') ? null : ($state ?? now())),

                Toggle::make('send_notifications')
                    ->label(__('filament.news_send_notifications'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    // Nobody can see a draft or a scheduled item yet. A hidden field is not
                    // dehydrated, so a switch left on sends nothing.
                    ->hidden(fn (Get $get): bool => $get('is_draft') || (filled($get('published_at')) && Carbon::parse($get('published_at'))->isFuture()))
                    ->default(false)
                    ->onColor('success')
                    ->onIcon(Phosphor::CheckLight)
                    ->offColor('danger')
                    ->offIcon(Phosphor::XLight),
            ]);
    }
}
