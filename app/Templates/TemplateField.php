<?php

declare(strict_types=1);

namespace App\Templates;

/**
 * One question the apply wizard asks on step 2 — "what is your signature
 * service", "what does a gel manicure cost" — and the fact placeholder its
 * answer fills.
 *
 * Only a fact the owner genuinely types at signup is a field. The {@see $key}
 * is a token of the template's theme catalog
 * ({@see \App\Themes\ThemeDefinition::$placeholders}): a field keyed
 * `service_one` replaces every `{service_one}` in the theme's pages. An
 * unanswered field is not an error and not filled with demo content — it keeps
 * the catalog's honest "replace this" prompt. What the demo site shows there is
 * {@see TemplateDefinition::$demoFacts}, which the wizard also reads as the
 * input's example text.
 *
 * The question and its hint are NOT here. They are marketing copy in two
 * languages and live in `lang/{locale}/marketing.php`, reached through
 * {@see SiteTemplate::fieldLabel()} — a field alone cannot resolve them,
 * because the same key asks a different question in a different template.
 */
final readonly class TemplateField
{
    public function __construct(
        public string $key,
        public bool $multiline = false,
    ) {
        //
    }
}
