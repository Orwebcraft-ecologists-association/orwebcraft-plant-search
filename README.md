# Orwebcraft Plant Search — experimental 1.6.0-beta.1

**Development branch only.** The live WordPress site and `main` remain on stable v1.5.1. Do not install this package on production yet.

- [Experimental plugin ZIP](docs/downloads/orwebcraft-plantnet-search-1.6.0-beta.1.zip) - SHA-256: `1e4d11205a59dbf60e8365d344b9aebb52f24e64b53f2e8627b6b5cace9bc31f`
- [MIT language core](orwebcraft-plantnet-search/language-core/)
- [Regression tests](tests/)
- [Live staging validation report](docs/staging-validation.md)
- [WordPress REST fixture tests](tests/wordpress-rest-fixtures.php) (12/12 passed in Playground)
- [Open isolated WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/Orwebcraft-ecologists-association/orwebcraft-plant-search/experimental-v1.6.0/playground/blueprint.json)
- [Stable WordPress plugin documentation and download](https://github.com/Orwebcraft-ecologists-association/orwebcraft-plant-search/tree/main)
- [Live search](https://donations.orwebcraft.com/plantnet-plant-search/)

## What's new

The standalone, newly written language core centralizes browser-language selection, selected-language Wikipedia searches, separately labeled English fallback articles, name provenance, duplicate suppression, and latest-request guards. Visitors can change language even during catalog loading. Obsolete catalog, project, photo/name and Wikipedia responses are prevented from replacing the current selection. Photo identification results can be relabeled without resending the image.

All three existing catalogs, settings, quotas and Browse all/Load more behavior are preserved. Scientific names stay unchanged; provider common-name coverage varies, and the interface itself remains English.

## Test and release

Test on a staging WordPress site before production. The local Node mock tests cover all 68 language choices, six browser preference scenarios, stale-response races, provenance, three catalogs and pagination. Run:

```sh
node --test tests/language-core.test.cjs
node tests/catalog.test.cjs
php -l orwebcraft-plantnet-search/orwebcraft-plantnet-search.php
```

Local JavaScript tests passed. WordPress Playground activation on PHP 8.3.38 and WordPress 7.2 passed, with live iNaturalist browsing, language switching and Wikipedia resolution. 12 additional WordPress REST fixture checks passed with no PHP errors and no stored-setting changes, covering Pl@ntNet and Trefle responses, language fallbacks, photo/name enrichment, and access safeguards. GitHub Actions did not start due to an account billing lock; real authenticated Pl@ntNet and Trefle testing and full photo identification are still pending. See the staging report above. Never commit API keys.

## Licensing

The WordPress integration remains GPL-2.0-or-later. Only the independently written [language core](orwebcraft-plantnet-search/language-core/LICENSE) is MIT-licensed (copyright 2026 Orwebcraft Ecologist Association). External data, photographs, trademarks and APIs remain governed by their respective licenses and terms. Contributions should be submitted with rights to license them under the relevant directory's license. 
