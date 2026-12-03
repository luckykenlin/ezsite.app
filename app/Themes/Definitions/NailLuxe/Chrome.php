<?php

declare(strict_types=1);

namespace App\Themes\Definitions\NailLuxe;

/**
 * The studio header and footer every site on this theme opens with: the
 * `studio` header with its hand-written nav labels ("Visit", not "Contact")
 * and a Book button, and the dark `card` footer.
 *
 * Structure and copy belong to the theme, not to a template, so a second
 * template on this theme inherits the same chrome. The footer's closing line is
 * a fact about how the studio books, so it is a placeholder.
 */
final readonly class Chrome
{
    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function blocks(): array
    {
        return [
            ['type' => 'header', 'data' => [
                'variant' => 'studio',
                'nav_links' => [
                    ['label' => 'Home', 'url' => '/'],
                    ['label' => 'Services', 'url' => '/services'],
                    ['label' => 'Visit', 'url' => '/contact'],
                ],
                'cta_label' => 'Book',
                'cta_url' => '/contact',
            ]],
            ['type' => 'footer', 'data' => [
                'variant' => 'card',
                'nav_links' => [
                    ['label' => 'Services', 'url' => '/services'],
                    ['label' => 'Visit', 'url' => '/contact'],
                ],
                'note' => '{business_name} — {city}. {footer_note}',
            ]],
        ];
    }
}
