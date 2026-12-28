=== Orwebcraft Plant Search ===
Version: 1.6.0-beta.1 (experimental - staging only)
Requires WordPress 6.0 or later and PHP 7.4 or later.

INSTALL
1. WordPress > Plugins > Add New Plugin > Upload Plugin.
2. Upload the ZIP, install and activate.
3. Obtain an API key from https://my.plantnet.org/.
4. Settings > Plant Search: set the key (or define OW_PLANTNET_API_KEY
   in wp-config.php), save and test while signed in. Never expose your key
   in page content, JavaScript or screenshots.
5. Optionally enable photo identification and public access. To enable Trefle, create a free account at https://trefle.io/, confirm your email and enter the private token in Settings > Plant Search > Trefle API token. Save, then use Test Trefle connection. Leave the Pl@ntNet API key field blank to preserve it.
6. Add [orwebcraft_plantnet_search] to a WordPress Shortcode block.
   Suggested page: /plantnet-plant-search/
7. Test in a signed-out/incognito session; verify page caching does not
   serve a logged-in REST nonce to anonymous users. Exclude this page
   from full-page caching for authenticated visitors.

FEATURES
- Official Pl@ntNet scientific-name prefix searches with changing flora
  choices loaded from its projects endpoint, paginated plant results, and
  English, Hebrew, Arabic, French and Spanish common-name output where supplied.
- Common-name search is linked to the public Pl@ntNet catalog; the free
  API does not provide a public common-name search endpoint.
- Species, genus and family when available, links to Pl@ntNet and GBIF.
- Optional single-photo identification (JPG/PNG, <=5 MB and 25 megapixels).
  Shows likely matches, not confirmed identities.
- Photo cards show attributed Pl@ntNet photos when available, or licensed exact-species iNaturalist reference photos. Each card links to its source and shows credit and license. Scientific names only are sent to iNaturalist (never the uploaded photo or Pl@ntNet key). Photos are not added to WordPress Media Library. Thumbnails load from third-party sources; include this in your privacy notice.
- Server-only API key, fixed HTTPS upstream, daily site-wide API call
  counter and best-effort per-IP request throttling. The default site
  cap of 400 counts uncached upstream requests across features.
- Search results are cached for six hours and flora lists for 12 hours.
  Visitors share the configured API allowance; do not assume public
  rate limits prevent determined abuse. Add hosting-level rate limits
  if public traffic is significant.
- Photo uploads are transferred to Pl@ntNet after explicit visitor consent.
  Photos can include embedded metadata; ask users to remove it first.
  Update the site's privacy notice accordingly. No photo is deliberately
  retained by the plugin. Hosting infrastructure may have its own rules.

FREE PLAN / NONPROFIT
https://my.plantnet.org/pricing
Free plan: 500 identifications/day at the time of preparation.
Other API routes can have their own quota. Nonprofits can request
extended access subject to approval, and approved nonprofit access
requires the provider's Powered by Pl@ntNet logo. Add the official
logo according to the provider's instructions if granted that plan.

REFERENCE
https://my.plantnet.org/doc/api/taxonomy
https://my.plantnet.org/doc/api/identify
https://my.plantnet.org/doc/api/quota
https://my.plantnet.org/terms_of_use

VALIDATION
JavaScript syntax checked locally. The package has not been executed on
a WordPress server or tested against a live API key. Before public launch,
verify scientific name search (Olea europaea), changing flora, language,
pagination, unauthorized visitors, photo upload, API quota errors
and mobile display. Identification is educational and not suitable for
deciding which plants are safe to eat or touch.

VERSION 1.0.1: Fix REST permission callback visibility; retain the existing public-access, login and API limits. Update front-end cache version and provide a clearer WordPress permission-error message. Re-test live after replacing version 1.0.0.

VERSION 1.0.2: Add administrator-only, nonce-protected connection test and optional public outgoing IPv4 check through api.ipify.org. No key or raw API response is displayed, no credential is sent to IPify, and diagnostics do not change settings.

VERSION 1.1.0: Add reference photo galleries and local upload preview. Request related Pl@ntNet identification images; lazily retrieve licensed iNaturalist photos if needed. Cache reference photo results and throttle uncached lookups separately. Existing settings and shortcode are retained.



VERSION 1.1.1: Version asset filenames to avoid stale files on hosts that remove cache-busting query strings.


VERSION 1.2.0: Each species and identification result has a Wikipedia link. Batch the exact scientific names via the Wikimedia API, follow article redirects, reject disambiguation pages, and use the selected language's article if linked from English. Otherwise use English or a scientific-name search link. No Pl@ntNet key or uploaded photo is sent to Wikimedia. Article links are cached for 24 hours; automatic lookup failures leave the fallback links usable.


VERSION 1.3.0: Two live source catalogs: iNaturalist (active species in Plantae, scientific and common name search, cursor pagination by taxon ID) and Pl@ntNet (all projects or selected flora, scientific prefix, page pagination). Browse blank queries, 20 results at a time. iNaturalist loads by default. Licensed default photos are used when available and reference photos otherwise. Each source has its own link; Wikipedia enrichment remains. No bulk import. iNaturalist uncached lookups share best-effort limits and cached pages. Pl@ntNet quota and photo identification remain unchanged.


VERSION 1.3.1: Both catalogs support 20/50/100 species per batch (50 by default), a persistent loaded-species counter, manual Load more, and optional continuous loading near the bottom while scrolling. No background crawl. Automatic loading pauses on a failed request; use Load more to retry. Repeated results are suppressed, and duplicate-only pages stop further requests. Wikipedia enrichment remains in 20-item batches, and licensed photos load lazily. Changing batch size resets pagination. iNaturalist reports a total when available; Pl@ntNet shows the loaded count only.


VERSION 1.4.0: Trefle is the third live source. Its server-side token is stored separately and never returned in public REST responses or included in the plugin ZIP. Search main plant species by scientific or common name; select 20/50/100 results per batch, manual or scroll loading, and view Trefle and Wikipedia links. The provider supports paging at most 50,000 rows per query; narrow by name to access other taxa. The collection API does not provide adequate photo attribution, so the existing licensed iNaturalist photo lookup is used. The independent Trefle global site limit is 45 uncached requests per minute (12 best-effort per visitor), under the provider free plan of 60/min; results are cached for six hours. No bulk download. A credential is required to perform live tests. The JavaScript catalog mock tests and syntax checks passed; PHP runtime and credentialed Trefle live testing are pending. See https://docs.trefle.io/docs/guides/getting-started/ and https://docs.trefle.io/docs/guides/pagination/.

VERSION 1.5.0: Expand the Plant names and Wikipedia selector from 5 to 68 language choices, with readable native/English names. Browser language (automatic) is the initial selection on each page visit; the first supported browser preference, including regional variants, is used, otherwise English. Visitors can manually choose another language or switch back to automatic. Only the resolved supported language code is sent with requests. An allowlist restricts Wikipedia hostnames and locale codes. Pl@ntNet language codes are discovered via its /v2/languages API and cached; unsupported languages fall back to English without affecting the selected Wikipedia language. iNaturalist receives the selected locale (including nb/fil mapping for Norwegian/Tagalog); its data determines whether a localized common name is available. Trefle supplies its own common names; the selection changes Wikipedia only. Scientific names remain unchanged. Interface controls remain in English. JavaScript language routing, Wikipedia fallback, all three catalogs, batch sizes and pagination tests passed locally; live provider testing is required.

VERSION 1.5.1: The chosen Wikipedia edition remains the primary link, with English article fallback offered separately instead of replacing the preferred-language search. Show matching localized article titles as sourced labels when different from the scientific and supplied names. Move common names above photographs. For non-English Trefle results, the existing exact-species, licensed iNaturalist photo lookup also requests the selected locale and displays a preferred name when returned. Names are not machine-translated and provider fallback may still apply. Language preferences and scientific names are preserved; all prior catalog features remain.


VERSION 1.6.0-beta.1: Experimental standalone MIT-licensed language core in language-core/; WordPress integration remains GPL-2.0-or-later. Browser locale selection, selected-language Wikipedia links, separately labeled English fallback, provenance and duplicate suppression are centralized. Catalog language changes cancel obsolete catalog, flora, photo and Wikipedia work; stale responses cannot change the new selection. Photo identification matches can be relabeled without resending the photo. Existing settings, provider quotas and all three catalog pagination modes are preserved. Common-name coverage remains provider-dependent; interface labels are not fully translated. Test on a staging WordPress site before production use.
