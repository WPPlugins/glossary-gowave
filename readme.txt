=== Go Wave Glossary ===
Contributors: gowave
Tags: glossary, tooltip, dictionary, definitions, index
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.3.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A glossary for your site: words in your content link to their entry with a tooltip, and an A–Z index page has instant search.

== Description ==

Go Wave Glossary keeps a list of terms and their explanations, and uses it in two places: inside your content and on a glossary page.

**Glossary entries.** Each entry is a normal WordPress item with a title, a description and an optional short excerpt. You add them under **Glossary** in the admin menu.

**Automatic links with a tooltip.** In single blog posts, and in pages or any other content type you tick under **Glossary → Appearance**, the first time an entry's title appears it becomes a link to the entry. A small box with the start of the explanation opens on hover, on keyboard focus or on the first tap on a phone; Esc closes it. Words inside headings, existing links, code, buttons and captions are never linked. Only the first occurrence of each word is linked, so posts stay readable.

**A–Z index with search.** The `[gw_glossary]` shortcode shows every entry grouped by letter, with a row of letter buttons and a search box that filters as you type. Without JavaScript the full list stays visible. Options: `search="yes|no"` and `count="yes|no"`. A `?letter=m` address opens the page at that letter.

**Shortcodes.** Besides the index, two shortcodes give you control over single words:

* `[gw_glossary]` shows the A–Z index. Example: `[gw_glossary search="no" count="yes"]`.
* `[gw_glossary_term entry="Cognitive bias"]bias[/gw_glossary_term]` makes the wrapped text a tooltip for that entry. `entry` is the entry's title or its ID. It works even when automatic links are switched off, in posts, pages and any other content.
* `[gw_glossary_no_tooltips]...[/gw_glossary_no_tooltips]` marks a zone where automatic links are skipped.
* A `[gw_glossary_no_tooltips]` zone must be closed with `[/gw_glossary_no_tooltips]`, and zones cannot be nested. Manual `[gw_glossary_term]` tooltips still work inside a zone.
* For a tooltip on the entry title with no wrapped text, use the self-closing form `[gw_glossary_term entry="Cognitive bias" /]`.

**Glossary index block.** In the block editor, add the **Glossary index** block to show the A–Z index without typing a shortcode. Search and count follow the Appearance settings unless you set them on the block.

**Shortcodes page.** **Glossary → Shortcodes** lists every shortcode with a live generator: choose the options, see the result and copy it.

**Appearance panel.** **Glossary → Appearance** sets the tooltip colours, width, text size, corners and shadow, the underline style and colour of linked words, and the look of the index: columns, letter buttons, headings and short descriptions. A live preview shows each change before you save. **Restore defaults** brings everything back.

**Addresses.** You choose the first part of the web address of your entries (by default `/glossary/term-name/`).

**First steps.** After activation a notice offers to create the glossary page for you, as a draft you can review.

**Coming from CM Tooltip Glossary.** Your existing entries work straight away, and a conversion screen moves them to the plugin's own format when you are ready. See the FAQ below.

Go Wave Glossary is ready for translation.

= Pro =

Go Wave Glossary Pro adds:

* categories and tags for entries, with their own pages, and the `category` option of the index shortcode;
* synonyms and abbreviations: each one links to its entry like the title does, and the index search finds them too;
* the entry's featured image, in the index and in the tooltip.

Pro is a separate plugin by Go Wave, sold through [Freemius](https://freemius.com/), Go Wave's reseller. Everything described above is free and works without Pro.

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New**, search for "Go Wave Glossary" and click **Install Now**, then **Activate**.
2. Add a few entries under **Glossary** in the admin menu.
3. Click **Create the glossary page** in the welcome notice, or add `[gw_glossary]` to any page yourself.
4. Adjust colours and options under **Glossary → Appearance**.

== Frequently Asked Questions ==

= Where do glossary words get linked? =

In the text of single blog posts, and of any other content type you tick under **Glossary → Appearance → Where words are linked** (pages, for example). Each entry is linked once per page, at its first occurrence. You can turn automatic links off on the same screen.

= How do I show the glossary page? =

Use the welcome notice to create it, or put `[gw_glossary]` on any page. `[gw_glossary search="no"]` hides the search box and `[gw_glossary count="yes"]` shows the number of entries.

= Coming from CM Tooltip Glossary? =

Deactivate CM Tooltip Glossary first: while it is active, Go Wave Glossary stays idle and shows a notice. Then activate Go Wave Glossary. Your entries, their addresses and the `[glossary]`, `[glossary_search]` and `[glossary_terms_amount]` shortcodes keep working as they are, because the plugin reads them with CM's own names.

When you are ready, open **Glossary → Convert glossary**. The screen lists what will change and the pages that use glossary shortcodes. Conversion happens in place: every entry keeps its ID, content and address, and nothing is deleted. It is reversible from the same screen, which then offers to return the entries to CM Tooltip Glossary's format.

Before and after converting:

* back up your database and files first;
* reassign any theme or page-builder templates that were built for the old glossary content type;
* if you use Yoast SEO, run **Yoast SEO → Tools → Optimize SEO data** afterwards, so it picks up the new content type name.

Categories, tags, synonyms and abbreviations are kept in the database. This plugin does not use them; Go Wave Glossary Pro does. Without Pro, menu links to glossary categories are not shown, and category and tag addresses lead to the glossary page.

= Does it call external services? =

No. The plugin sends nothing to other sites and loads no external fonts, scripts or images.

The **Upgrade** link in the Glossary menu only opens the Pro checkout page of [Freemius](https://freemius.com/), Go Wave's reseller, in your browser. Freemius [terms of service](https://freemius.com/terms/) and [privacy policy](https://freemius.com/privacy/).

= Can I change the glossary address? =

Yes, under **Glossary → Appearance → Addresses**, once your entries use Go Wave Glossary's own format. A site still using CM Tooltip Glossary's names keeps CM's addresses until it is converted.

== Screenshots ==

1. The A–Z glossary index with letter buttons and instant search.
2. A tooltip on a glossary word inside a blog post.
3. The Appearance panel with its live preview.

== Changelog ==

= 0.3.2 - 2026-12-21 =
* The shortcodes are now `[gw_glossary_term]` and `[gw_glossary_no_tooltips]`, with the same prefix as the rest of the plugin.
* `[gw_glossary_no_tooltips]` filters the content it returns.
* CM Tooltip shortcodes (`[glossary]`, `[glossary_search]`, `[glossary_terms_amount]`) are registered only on sites that come from CM Tooltip Glossary.
* Fix: reactivating the plugin keeps custom entry addresses.

= 0.3.1 - 2026-12-17 =
* New name: Go Wave Glossary.
* New: choose where glossary words are linked: posts, pages or any other public content type.
* `[gw_glossary_term]` works on any page.
* Links and images in tooltips are escaped as URLs.
* Translations now come from translate.wordpress.org.

= 0.3.0 - 2026-12-15 =
* New: `[gw_glossary_term]` shortcode for a manual tooltip on any word, also when automatic links are off.
* New: `[gw_glossary_no_tooltips]` shortcode to skip automatic links inside a zone.
* New: "Glossary index" block for the block editor.
* New: **Glossary → Shortcodes** page with a live generator and Copy buttons.
* Italian translation updated.

= 0.2.0 =
* Entries use the plugin's own content type. Sites coming from CM Tooltip Glossary keep CM's names until they convert.
* New: conversion screen to move a CM Tooltip glossary to the plugin's format and back, in place, with a reminder notice until it is done.
* New: configurable addresses for entries, categories and tags.
* New: welcome notice that creates the glossary page.
* New: free and Pro versions. Categories, tags, synonyms, abbreviations and featured images are Pro. Without Pro, category and tag addresses lead to the glossary page.
* Neutral default colours and a more readable tooltip link colour.
* Requires WordPress 6.5 and PHP 8.0.
* Fix: the Appearance panel preview and colour pickers now load on sites using the plugin's own content type.
* Security review of input handling and output escaping.

= 0.1.1 =
* First version: entries, automatic links with tooltip, A–Z index with search, Appearance panel.

== Upgrade Notice ==

= 0.3.2 =
Shortcodes renamed to [gw_glossary_term] and [gw_glossary_no_tooltips]. Fixes custom entry addresses after reactivation.

= 0.3.1 =
New name, Go Wave Glossary. Glossary words can now be linked in pages and other content types too.

= 0.3.0 =
Adds the [gw_glossary_term] and [gw_glossary_no_tooltips] shortcodes, the Glossary index block and a Shortcodes page.

= 0.2.0 =
Adds the conversion screen for CM Tooltip Glossary sites and the free/Pro split. Back up before converting.
