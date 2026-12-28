# Orwebcraft Plant Search

An independent WordPress integration for biodiversity education by **Orwebcraft Ecologist Association**. Explore the live plant catalogs of Pl@ntNet, iNaturalist and Trefle, compare licensed reference photographs, and open species articles on Wikipedia.

- [Live Plant Search Engine](https://donations.orwebcraft.com/plantnet-plant-search/)
- [Download the installable WordPress plugin, v1.5.1](docs/downloads/orwebcraft-plantnet-search-1.5.1.zip)
- [Plugin source](orwebcraft-plantnet-search/)
- [Project website on GitHub Pages](https://orwebcraft-ecologists-association.github.io/orwebcraft-plant-search/)

## Features

- Browse all active iNaturalist plant species in live batches; search common or scientific names.
- Browse Pl@ntNet's all-projects catalog or select a regional flora; search scientific-name prefixes.
- Explore the Trefle main-species catalog with scientific and common-name searches, source links, and licensed iNaturalist reference photographs. Trefle limits paging to 50,000 records per query; narrower searches reach other plants.
- All three catalogs retain Browse all plants and Load more; select 20, 50 (default), or 100 plants per batch and optionally load additional batches as you scroll. A loaded-species counter tracks progress. 
- Reference photographs with source links and license/photographer attribution when eligible images are available.
- 68 plant-name/Wikipedia language choices, starting with the visitor's browser language automatically on every page visit. Manual selection is available; unsupported browser languages fall back to English. Provider common-name coverage varies: Pl@ntNet uses its live supported-language list, iNaturalist uses its locale preference, and Trefle supplies its own common names and additionally requests iNaturalist names with the selected language preference during the existing exact-species photo lookup. Localized Wikipedia article titles are shown separately when available; the selected Wikipedia edition is always retained, with an English article offered separately if it is the only located article. Interface controls remain in English.
- Optional photo identification via Pl@ntNet, with an explicit upload-consent prompt and a local preview.
- Server-side API key handling, caching, and best-effort rate limits. No bulk copy of the external catalogs.

## Install

Requires WordPress 6.0+ and PHP 7.4+. Use a supported PHP release on production.

1. Download the ZIP above; do not upload GitHub's whole repository archive as a plugin.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the ZIP and activate it.
3. For Pl@ntNet search and identification, obtain your own API key at [my.plantnet.org](https://my.plantnet.org/). Set it in **Settings → Plant Search** (or define `OW_PLANTNET_API_KEY` in server-side `wp-config.php`). Never put a key into this repository, public JavaScript or a page.
4. Create a free account at [Trefle](https://trefle.io/), confirm your email and enter the private Trefle token in **Settings → Plant Search** (or define `OW_TREFLE_API_TOKEN` in server-side `wp-config.php`). Save and run Test Trefle connection. Leave the Pl@ntNet field blank to preserve the installed key.
5. Configure public access and optional photo identification. Add this shortcode to a WordPress page:

```text
[orwebcraft_plantnet_search]
```

6. Test signed-out access, site caching/nonces, photo identification and quota behavior before opening the service to visitors.

The iNaturalist catalog is available without a Pl@ntNet key when the site's access setting allows use. The GitHub Pages project site is a static landing page; WordPress and PHP are required to execute the plugin.

## Data sources and privacy

- [Pl@ntNet API documentation](https://my.plantnet.org/doc/api/taxonomy) and [terms](https://my.plantnet.org/terms_of_use)
- [iNaturalist API](https://api.inaturalist.org/v1/docs/) and [recommended practices](https://www.inaturalist.org/pages/api+recommended+practices)
- [Trefle API documentation](https://docs.trefle.io/docs/guides/getting-started/) and [pagination limits](https://docs.trefle.io/docs/guides/pagination/)
- [Wikimedia / MediaWiki API](https://www.mediawiki.org/wiki/API:Main_page)

The plugin sends catalog queries and optional user-consented images to the relevant services. Each provider receives only its own credential. Trefle queries use a separate server-only token and a separate rate limit. Trefle record image URLs are not rendered without verifiable usage rights; licensed iNaturalist reference photo lookup is used instead. Thumbnails load from their credited third-party source. Administrators should update their site's privacy notice and confirm provider plan, attribution, license, and usage requirements. Reference photos are not guaranteed for every species; identifiers are educational predictions, not proof of safe edibility or handling. Hosting-level rate limiting is recommended for high traffic.

## Validation and release

Version 1.5.1 preserves the selected-language Wikipedia search even when an English article is the only verified result; an English fallback is clearly labeled separately. Common names appear above reference photos. Trefle cards can show additional iNaturalist preferred names and localized Wikipedia article titles when available. Scientific names remain unchanged and names from providers may still fall back. JavaScript syntax and mocked catalog, locale, localized-title and fallback behavior tests passed. SHA-256: **d95e3a68549434cf7ef3c31833713973466931d53c24ee56fdfb62f93c32fd71**.

[Version 1.5.0 ZIP](docs/downloads/orwebcraft-plantnet-search-1.5.0.zip) remains available.

Version 1.5.0 expands language selection from 5 to 68 languages plus automatic browser preference. JavaScript tests passed for regional/script locale variants, multiple browser preferences, unsupported-language fallback, manual language selection, returning to browser language, and all existing catalog and pagination behavior. Full live provider testing is not exhaustive. SHA-256 for v1.5.0: **f875926721fa369bf45cb5d63b062684679e1cb8fe0a62f655c9470f6ad20423**.

[Version 1.4.0 ZIP](docs/downloads/orwebcraft-plantnet-search-1.4.0.zip) remains available.

Version 1.4.0 adds Trefle as the third live database. JavaScript tests passed for all three catalog modes, 20/50/100 batch sizes, missing-token handling, Trefle name search and paging cap, scroll and manual paging, and Wikipedia batches. Version 1.4.0 is installed on the live Orwebcraft WordPress site. Live testing verified the three-catalog selector, 50 results from each existing catalog, the clear missing-token message when selecting Trefle, and the separate Trefle token setting and diagnostic button. The existing Pl@ntNet key remains configured. The site administrator subsequently reported that the Trefle connection is configured and working.

[Version 1.3.1 ZIP](docs/downloads/orwebcraft-plantnet-search-1.3.1.zip) remains available. SHA-256 for v1.4.0: **ffb08fb97e74ffd93545ebd6231276f1224769be9e2e312d049ceece53abc0cf**.

Version 1.3.1 retains Browse all plants for both catalogs and adds selectable batch sizes, scroll-triggered loading, duplicate filtering, an error pause with manual retry, and a progress counter. Local JavaScript tests passed for both catalog modes, all batch sizes, manual and automatic loading, retry, and Wikipedia request batching. Version 1.3.1 is now installed on the live Orwebcraft WordPress website. Live testing confirmed the default 50-species batch, Browse all plants restarting iNaturalist, automatic scrolling reaching 100 iNaturalist species, and manual Load more reaching 100 Pl@ntNet species. The iNaturalist total reported at testing was 285,857 species. Provider requests can take several seconds to complete. Previously, live testing of version 1.3.0 verified two pages of both catalogs (40 unique results per source), common-name search, reference photographs and Wikipedia links. Full photo-upload identification, signed-out/mobile behavior and every taxon have not been exhaustively tested.

[Previous version 1.3.0 ZIP](docs/downloads/orwebcraft-plantnet-search-1.3.0.zip) is retained. SHA-256 for the version 1.3.1 ZIP: **e2acfb85b8265d3256b8e758bcf015b92f0d8bcc4affcf0f07432d97d39feced**.

## License

Plugin code: GPL-2.0-or-later, as declared in the PHP header. The third-party plant data, images, names and brands remain subject to their own terms and licenses. This independent project is not an official product of Pl@ntNet, iNaturalist, Trefle or Wikimedia.
