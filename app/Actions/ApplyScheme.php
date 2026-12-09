<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Themes\Scheme;

/**
 * Applies a theme scheme by writing its slug onto the business — nothing else;
 * the tokens are read back through the scheme at render. Part of the AI tool surface: the draft generator calls this
 * with the scheme the model chose.
 */
final readonly class ApplyScheme
{
    public function handle(Business $business, Scheme $scheme): Business
    {
        $business->update(['scheme' => $scheme->slug]);

        return $business;
    }
}
