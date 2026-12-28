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


## Additional WordPress REST integration fixture checks

Tested the same beta ZIP on WordPress Playground with PHP 8.3.38, independent of GitHub Actions. The real WordPress REST handlers were run with controlled provider responses. The [fixture script](../tests/wordpress-rest-fixtures.php) requires a credential-free isolated Playground instance and uses in-process settings filters, not saved credentials. All WordPress HTTP requests during the test are intercepted; unrecognized requests are blocked. A simulated language availability map was provided. The synthetic query and species names use a unique suffix to avoid existing cached results. The test may create sandbox-only cache/counter entries; use a disposable instance, not a production site.

To reproduce, open the isolated Playground blueprint above, then use its PHP execution tool to run the fixture script with the plugin active (PHP 8.3). The fixture is a test-only file and is not included in the installable plugin ZIP.

**Observed result: 12/12 checks passed, PHP exit code 0, no PHP warnings or errors, 12 upstream requests intercepted, original saved plugin options verified unchanged.**

- Pl@ntNet localized catalog names, 20 + 1 species pagination, unsupported-language English fallback and Chinese provider-locale alias.
- Pl@ntNet credential rejection and rate-limit responses.
- Trefle 20 + 1 species pagination with original English common name, unverified image rejection, credential error, rate-limit response and paging cap.
- iNaturalist exact-species localized-name enrichment and filtering of unlicensed or untrusted-host reference photos.
- Wikipedia localized article, separate English fallback and disambiguation rejection.
- Invalid photo lookup token, missing upload consent and restricted anonymous access correctly rejected.

The upstream responses were fixtures, not authenticated live Pl@ntNet/Trefle API tests. Live iNaturalist and Wikipedia tests are documented separately above. Full production authentication, photo uploads, API plan limits, additional language coverage, and actual host behavior still need validation. The GitHub Actions retry was also blocked by the same billing lock. No production changes.


## PHP 7.4 compatibility smoke test

December 28: the pinned beta ZIP was installed and activated in a second isolated WordPress Playground, running WordPress 7.2 and PHP 7.4.33. The shortcode rendered, the browser-language default resolved to Hebrew, and a real iNaturalist REST lookup for `Olea europaea` returned HTTP 200, one match and the Hebrew common name `זית אירופי`. PHP execution completed with exit code 0 and no errors. This is a limited smoke test on PHP 7.4, not a full integration suite or an authenticated Pl@ntNet/Trefle test. The experimental branch remains separate from stable; no production installation or PHP configuration changes were made. PHP 7.4 is end-of-life and is not recommended for production.
