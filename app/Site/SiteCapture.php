<?php

declare(strict_types=1);

namespace App\Site;

/**
 * The tenant's site-wide capture surface, the sticky mobile call bar, read out
 * of `site_settings.capture` as `{call_bar: {enabled, label}}`.
 *
 * Every accessor here is fail-SAFE. The column is tenant-authored JSON, so it
 * is read defensively rather than trusted: anything unreadable degrades to
 * "switched off", which is the safe direction, because a missing bar is a lost
 * opportunity and a malformed one is a broken site.
 *
 * Request-scoped alongside {@see SiteChrome}, so the settings row is read once
 * per render whichever of the two asks for it first.
 */
final readonly class SiteCapture
{
    /**
     * The render fallback the panel shows as a placeholder
     * ({@see \App\Filament\Tenant\Pages\CaptureSettings}), so what the
     * operator previews is what the site actually says. Translated at read
     * time, because a constant holds the source string.
     */
    public const string DEFAULT_CALL_BAR_LABEL = 'Call now';

    public function __construct(private SiteSettingsLoader $settingsLoader)
    {
        //
    }

    public function callBarEnabled(): bool
    {
        return ($this->callBar()['enabled'] ?? null) === true;
    }

    public function callBarLabel(): string
    {
        $label = $this->callBar()['label'] ?? null;
        $label = is_string($label) ? mb_trim($label) : '';

        return $label === '' ? __(self::DEFAULT_CALL_BAR_LABEL) : $label;
    }

    /**
     * The call bar's settings, or an empty array when none are stored.
     * Cheap to rebuild per call: {@see SiteSettingsLoader} already memoized
     * the row.
     *
     * @return array<mixed>
     */
    private function callBar(): array
    {
        $capture = $this->settingsLoader->get()?->capture;
        $callBar = is_array($capture) ? ($capture['call_bar'] ?? null) : null;

        return is_array($callBar) ? $callBar : [];
    }
}
