# 1.6.0-beta.1 staging validation — 2026-12-28

Tested commit: `17b3617fe64f49fda9c01968c82bb8947c196df7`. Plugin ZIP SHA-256: `1e4d11205a59dbf60e8365d344b9aebb52f24e64b53f2e8627b6b5cace9bc31f`.

## Reproduce in an isolated WordPress instance

[Open WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/Orwebcraft-ecologists-association/orwebcraft-plant-search/experimental-v1.6.0/playground/blueprint.json). This blueprint downloads the pinned experimental ZIP, activates it, enables public access only in the disposable browser environment, and creates a page with the plugin shortcode. It contains no credentials. WordPress Playground runs a separate browser-based WordPress instance; it does not change the public Orwebcraft website. Network access is enabled for live iNaturalist and Wikipedia requests. The default stage does not enable photo identification; Pl@ntNet and Trefle require separate test credentials. Do not copy production secrets into a shared or exported Playground.

## Observed results

| Check | Result | Evidence |
|---|---|---|
| Plugin installation and activation | Pass | WordPress 7.2, PHP 8.3.38; shortcode rendered and JavaScript initialized |
| Browser preference | Pass | Automatic selected Hebrew (עברית) |
| iNaturalist live catalog | Pass | 50 of 285,902 species on initial page |
| Hebrew Wikipedia | Pass | Olea europaea: זית אירופי, Hebrew article |
| French common name and Wikipedia | Pass | Oliviers; fr.wikipedia.org/wiki/Olea_europaea |
| Rapid German → Arabic selection | Pass | Final Arabic result displayed الزيتون, article زيتون; Arabic Wikipedia URL |
| Return to automatic language | Pass | Hebrew article again, retained scientific name |
| Wikipedia missing localized article | Pass | Some initial plants had a Hebrew search plus separately labeled English fallback |
| Licensed reference photos | Pass | Olive result and several initial cards showed credited CC BY/CC BY-SA/CC0 photos |
| Browse all and manual pagination | Pass | 20 then 40 unique species; no duplicate scientific names in sampled pages |
| Pl@ntNet without key | Pass (error handling) | Explicit missing-key setup message |
| Trefle without token | Pass (error handling) | Explicit missing-token setup message |
| Pl@ntNet and Trefle authenticated requests | Pending | No production keys transferred to staging |
| Upload identification | Pending | Disabled in this credential-free staging instance |
| GitHub Actions | Blocked | The job was not started because the GitHub account is locked due to a billing issue; this is not evidence of failing source tests. [Run](https://github.com/Orwebcraft-ecologists-association/orwebcraft-plant-search/actions/runs/52317790513) |

The local JavaScript core and catalog mocks passed previously, including all 68 advertised locales and delayed-response races. This smoke test validates one WordPress/PHP combination and selected live-provider queries, not every locale or taxon. No changes to production or main. Before stable release, test registered Pl@ntNet and Trefle connections and consented photo identification in a private staging copy, signed-out access and the production caching configuration. Provider common-name gaps and English-only controls remain limitations.
