<?php

declare(strict_types=1);

namespace App\Actions\Templates;

use App\Enums\ChromeSlot;
use App\Templates\PlaceholderSubstitution;
use App\Templates\TemplateDefinition;

/**
 * Turn a template's theme pages into one business's copy.
 *
 * The whole personalization mechanism, and deliberately the dumbest possible
 * one: a single pass of literal `{token}` → answer over every string in the
 * pages the template includes and the theme's chrome. No AI at apply time — the
 * copy was written by a person, the substitution is deterministic, and the same
 * input always produces the same site. (AI editing exists, in the editor, after
 * the site lands.)
 *
 * Runs BEFORE {@see \App\Ai\SiteDraftValidator}, so a filled value goes
 * through exactly the same sanitization as model-authored text — an answer
 * with a `<script>` in it is de-tagged like anything else.
 *
 * Two callers, one policy ({@see PlaceholderSubstitution::values()}). The demo
 * site passes no answers and gets the template's own demo values
 * ({@see TemplateDefinition::demoValues()}), so it reads like a real shop. A
 * signup passes the owner's answers, and every token they did not answer keeps
 * the theme's honest fallback — a neutral line for a profile token, the
 * catalog's "replace this" prompt for a fact. Demo values never reach an
 * owner's pages; `ApplyTemplateToTenantTest` fails if one does.
 */
final readonly class FillTemplatePlaceholders
{
    /**
     * The chrome comes back SPLIT BY SLOT rather than as the flat list the
     * theme declares it in, because that is the shape
     * {@see \App\Actions\SaveSiteChrome} takes — it has a header argument and a
     * footer argument, and handing it the whole list put the footer block in
     * the header slot, which rendered the footer twice: once above the hero
     * and once where it belonged.
     *
     * @param  array<string, string>|null  $answers  an owner's answers, keyed by token
     *                                               (blank counts as unanswered); null fills
     *                                               the template's own demo values
     * @return array{pages: non-empty-list<array<string, mixed>>, header: list<array{type: string, data: array<string, mixed>}>, footer: list<array{type: string, data: array<string, mixed>}>}
     */
    public function handle(TemplateDefinition $definition, ?array $answers = null): array
    {
        $values = PlaceholderSubstitution::values(
            $definition->theme->definition()->placeholders,
            $answers ?? $definition->demoValues(),
        );

        /** @var non-empty-list<array<string, mixed>> $pages */
        $pages = PlaceholderSubstitution::fill($definition->pages(), $values);

        /** @var list<array{type: string, data: array<string, mixed>}> $chrome */
        $chrome = PlaceholderSubstitution::fill($definition->chrome(), $values);

        return [
            'pages' => $pages,
            'header' => $this->slot($chrome, ChromeSlot::Header),
            'footer' => $this->slot($chrome, ChromeSlot::Footer),
        ];
    }

    /**
     * @param  list<array{type: string, data: array<string, mixed>}>  $chrome
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function slot(array $chrome, ChromeSlot $slot): array
    {
        return array_values(array_filter(
            $chrome,
            static fn (array $block): bool => $block['type'] === $slot->value,
        ));
    }
}
