# Orwebcraft plant language core

A dependency-free MIT-licensed module. It works in a browser (as
`OrwebcraftLanguageCore`) and in Node.js (via CommonJS).

```js
const {createLanguagePolicy, createLatestRequest} = require("./language-core");
const policy = createLanguagePolicy(
  [["he","Hebrew"],["de","German"],["fr","French"]],
  ["he-IL","en-US"]
);
policy.resolve("auto"); // "he"
policy.resolve("de");   // "de"
policy.wikipedia("Olea europaea","de",null).primary.url;
```

The caller supplies its supported language list. Only exact allowlisted
Wikipedia hosts and HTTPS article URLs are accepted. If a localized article
cannot be found, the selected-language search stays primary and an English
article may be shown as a separate fallback. The module keeps scientific names
unchanged, deduplicates actual sourced names, and never invents a translation.

The latest-request guard exposes an optional AbortSignal and an identity check
so a stale asynchronous response cannot replace a new result.

No WordPress, DOM, network, secrets, or third-party data are required by the
module. The surrounding WordPress integration is GPL-2.0-or-later. This module's
MIT license does not change any third-party data or image license.
