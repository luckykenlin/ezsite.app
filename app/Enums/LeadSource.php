<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Which capture surface produced an enquiry.
 *
 * The `leads.source` column has `contact_form` as its default and a migration
 * comment anticipating "a future channel". The contact block's form is the only
 * public capture surface the themes draw, so it is the only case; a theme that
 * brings another surface adds its case here.
 */
enum LeadSource: string implements HasColor, HasLabel
{
    case ContactForm = 'contact_form';

    public function getLabel(): string
    {
        return match ($this) {
            self::ContactForm => __('Contact form'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ContactForm => 'primary',
        };
    }
}
