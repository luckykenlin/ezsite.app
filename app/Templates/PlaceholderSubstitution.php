<?php

declare(strict_types=1);

namespace App\Templates;

/**
 * The one substitution primitive shared by everything that turns `{token}`
 * copy into a real business's copy: a single recursive pass of literal
 * `strtr` over every string in a block tree.
 *
 * Shared by {@see \App\Actions\Templates\FillTemplatePlaceholders} and
 * {@see \App\Actions\Pages\BuildThemePageBlocks} — a theme page personalizes
 * one page the same way a template personalizes a whole site, and duplicating
 * the walk would let the two drift. What an unanswered token means is ONE
 * policy, {@see values()}: a profile token falls back to neutral copy, a fact
 * token to the theme catalog's "replace this" prompt. Who supplies the answers
 * (a demo's values, a signup, the tenant's own rows) is the caller's business.
 *
 * `strtr` rather than a loop of `str_replace` on purpose: it is single-pass,
 * so a value that itself contains braces (someone types `{city}` into the
 * city field) is never re-substituted.
 */
final readonly class PlaceholderSubstitution
{
    /**
     * The five profile tokens every theme page may use, with the neutral copy
     * an unanswered one falls back to. Inventing a plausible city or phone
     * number on a real owner's page would be worse than an obvious replace-me.
     */
    public const array PROFILE_FALLBACKS = [
        'business_name' => 'Your business',
        'tagline' => 'A line that says what you do',
        'city' => 'your area',
        'phone' => '(000) 000-0000',
        'email' => 'hello@example.com',
    ];

    /**
     * The substitution map for one fill: every profile token and every token
     * of the theme's catalog, resolved to its answer (trimmed; blank counts as
     * unanswered) or else to its fallback, so {@see fill()} is a plain `strtr`
     * with no decisions in it. Answers for tokens outside both sets are
     * ignored — a form field cannot mint a token.
     *
     * @param  array<string, string>  $catalog  the theme's fact tokens and their owner fallbacks
     * @param  array<array-key, mixed>  $answers  `token => value`, tokens without braces
     * @return array<string, string> `{token} => replacement`
     */
    public static function values(array $catalog, array $answers): array
    {
        $values = [];

        foreach ([...self::PROFILE_FALLBACKS, ...$catalog] as $token => $fallback) {
            $answer = $answers[$token] ?? null;
            $values['{'.$token.'}'] = is_string($answer) && mb_trim($answer) !== '' ? mb_trim($answer) : $fallback;
        }

        return $values;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @param  array<string, string>  $values  `{token} => replacement`, already resolved
     * @return array<array-key, mixed>
     */
    public static function fill(array $node, array $values): array
    {
        foreach ($node as $key => $value) {
            if (is_string($value)) {
                $node[$key] = strtr($value, $values);
            } elseif (is_array($value)) {
                $node[$key] = self::fill($value, $values);
            }
        }

        return $node;
    }
}
