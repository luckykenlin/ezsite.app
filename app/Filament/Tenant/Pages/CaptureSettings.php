<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Pages;

use App\Actions\SaveSiteCapture;
use App\Models\SiteSetting;
use App\Site\SiteCapture;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Editor for the site-wide capture surface: the sticky mobile call bar.
 *
 * Not a page block, and that is the point: a block is a section in a page's
 * vertical rhythm, and the bar floats above every page instead.
 */
final class CaptureSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $title = 'Call bar';

    /**
     * Right after the Leads inbox: this page is where an operator goes when
     * the inbox is emptier than they want.
     */
    protected static ?int $navigationSort = 2;

    public function mount(): void
    {
        // `->` not `?->`: `??` has isset() semantics, so it absorbs a missing
        // row without reading the property at all.
        $capture = SiteSetting::query()->first()->capture ?? [];

        $this->form->fill([
            'call_bar' => is_array($capture['call_bar'] ?? null) ? $capture['call_bar'] : [],
        ]);
    }

    protected function components(): array
    {
        return [
            Section::make('Mobile call bar')
                ->description('A button fixed to the bottom of the screen on phones, dialling the number from your business profile. Most people who find a local business on a phone would rather call than fill in a form.')
                ->schema([
                    Toggle::make('call_bar.enabled')
                        ->label('Show the call bar')
                        ->live(),
                    Group::make([
                        TextInput::make('call_bar.label')
                            ->label('Button')
                            ->maxLength(40)
                            ->placeholder(SiteCapture::DEFAULT_CALL_BAR_LABEL),
                    ])->visible(fn (Get $get): bool => $get('call_bar.enabled') === true),
                ]),
        ];
    }

    protected function persist(array $state): void
    {
        $callBar = is_array($state['call_bar'] ?? null) ? $state['call_bar'] : [];

        $fields = [];

        foreach ($callBar as $field => $value) {
            $fields[(string) $field] = $value;
        }

        resolve(SaveSiteCapture::class)->handle($fields);
    }

    protected function savedNotificationTitle(): string
    {
        return 'Call bar saved';
    }
}
