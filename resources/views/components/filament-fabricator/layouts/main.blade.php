{{--
    The single page layout: a page's own blocks inside the shared public document.

    `x-site.document` owns the base layout, the site chrome and the call bar, so a
    change to either is one edit in one place.

    `editorKeys`/`editorChrome` are only ever passed by the page editor's canvas
    preview: `editorKeys` flows to the page's own blocks (click-to-select), and
    `editorChrome` carries the header/footer DRAFT entries, which the document
    renders selectable under the slot's pseudo key (see App\Enums\ChromeSlot; an
    empty slot renders a clickable dashed strip). Live-site renders pass neither
    and are unchanged.

    The page's blocks are resolved against the active scheme here, over the whole
    ordered list, because a section's tone depends on its neighbours. Nothing is
    written back: the scheme decides what a block left unset.
--}}
@props(['page', 'editorKeys' => null, 'editorChrome' => null])
@php
    // Public renders get the full SEO head (title, description, canonical,
    // OpenGraph/Twitter, LocalBusiness JSON-LD); the editor's canvas preview
    // deliberately gets none — see the base layout's note.
    $seoData = is_array($editorKeys) ? null : resolve(\App\Actions\BuildPageSeoData::class)->handle($page);
@endphp
<x-site.document
    :page="$page"
    :title="$page->title"
    :seo-data="$seoData"
    :editor-keys="$editorKeys"
    :editor-chrome="$editorChrome"
>
    <x-filament-fabricator::page-blocks
        :blocks="resolve(\App\Actions\Pages\ResolveBlockStyles::class)->handle($page->blocks)"
        :editor-keys="$editorKeys"
        :insertable="is_array($editorKeys)"
    />
</x-site.document>
