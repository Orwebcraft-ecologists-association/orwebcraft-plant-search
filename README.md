# Orwebcraft Plant Search

An independent WordPress integration for biodiversity education by **Orwebcraft Ecologist Association**. Explore the live plant catalogs of Pl@ntNet and iNaturalist, compare licensed reference photographs, and open species articles on Wikipedia.

- [Live Plant Search Engine](https://donations.orwebcraft.com/plantnet-plant-search/)
- [Download the installable WordPress plugin, v1.3.0](docs/downloads/orwebcraft-plantnet-search-1.3.0.zip)
- [Plugin source](orwebcraft-plantnet-search/)
- [Project website on GitHub Pages](https://orwebcraft-ecologists-association.github.io/orwebcraft-plant-search/)

## Features

- Browse all active iNaturalist plant species in live, 20-item pages; search common or scientific names.
- Browse Pl@ntNet's all-projects catalog or select a regional flora; search scientific-name prefixes.
- Reference photographs with source links and license/photographer attribution when eligible images are available.
- Wikipedia article resolution, including available English, Hebrew, Arabic, French and Spanish language editions; search fallback.
- Optional photo identification via Pl@ntNet, with an explicit upload-consent prompt and a local preview.
- Server-side API key handling, caching, and best-effort rate limits. No bulk copy of the external catalogs.

## Install

Requires WordPress 6.0+ and PHP 7.4+. Use a supported PHP release on production.

1. Download the ZIP above; do not upload GitHub's whole repository archive as a plugin.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the ZIP and activate it.
3. For Pl@ntNet search and identification, obtain your own API key at [my.plantnet.org](https://my.plantnet.org/). Set it in **Settings → Plant Search** (or define `OW_PLANTNET_API_KEY` in server-side `wp-config.php`). Never put a key into this repository, public JavaScript or a page.
4. Configure public access and optional photo identification. Add this shortcode to a WordPress page:

```text
[orwebcraft_plantnet_search]
```

5. Test signed-out access, site caching/nonces, photo identification and quota behavior before opening the service to visitors.

The iNaturalist catalog is available without a Pl@ntNet key when the site's access setting allows use. The GitHub Pages project site is a static landing page; WordPress and PHP are required to execute the plugin.

## Data sources and privacy

- [Pl@ntNet API documentation](https://my.plantnet.org/doc/api/taxonomy) and [terms](https://my.plantnet.org/terms_of_use)
- [iNaturalist API](https://api.inaturalist.org/v1/docs/) and [recommended practices](https://www.inaturalist.org/pages/api+recommended+practices)
- [Wikimedia / MediaWiki API](https://www.mediawiki.org/wiki/API:Main_page)

The plugin sends catalog queries and optional user-consented images to the relevant services. Pl@ntNet credentials are not sent to iNaturalist or Wikimedia. Thumbnails load from their credited third-party source. Administrators should update their site's privacy notice and confirm provider plan, attribution, license, and usage requirements. Reference photos are not guaranteed for every species; identifiers are educational predictions, not proof of safe edibility or handling. Hosting-level rate limiting is recommended for high traffic.

## Validation and release

Version 1.3.0 is the package deployed to the Orwebcraft website. Live testing verified the first two pages of both catalogs (40 distinct results per source), iNaturalist common-name search, reference photo rendering and Wikipedia links. English and Hebrew article resolution was tested in v1.2.0. Full photo-upload identification, signed-out/mobile behavior and every taxon have not been exhaustively tested.

The ZIP is the exact deployed v1.3.0 package; its historical bundled README includes preliminary validation notes from earlier versions. SHA-256:

```text
4ba1b81eca4ce2cd382e28537090023c462b2015f631b4afbf16a5a4f7dd27d9
```

## License

Plugin code: GPL-2.0-or-later, as declared in the PHP header. The third-party plant data, images, names and brands remain subject to their own terms and licenses. This independent project is not an official product of Pl@ntNet, iNaturalist or Wikimedia.
