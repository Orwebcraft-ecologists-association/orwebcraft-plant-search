/*! SPDX-License-Identifier: MIT | Copyright (c) 2026 Orwebcraft Ecologist Association */
(function(root, factory) {
  "use strict";
  const core = factory();
  if (typeof module === "object" && module.exports) module.exports = core;
  else root.OrwebcraftLanguageCore = core;
})(typeof globalThis === "object" ? globalThis : this, function() {
  "use strict";

  const aliases = new Map([["iw","he"],["in","id"],["nb","no"],["nn","no"],["fil","tl"]]);
  const cleanText = value => typeof value === "string" ? value.trim().replace(/\s+/gu," ") : "";
  const comparable = value => cleanText(value).normalize("NFC").toLowerCase();
  const baseCode = value => {
    const base = cleanText(value).toLowerCase().replace(/_/g,"-").split("-")[0];
    return aliases.get(base) || base;
  };
  function createLanguagePolicy(entries, browserPreferences = []) {
    const names = new Map([["en","English"]]);
    for (const entry of entries || []) {
      if (!Array.isArray(entry) || !/^[a-z]{2,3}$/.test(entry[0]) || !cleanText(entry[1])) continue;
      names.set(entry[0], cleanText(entry[1]));
    }
    const preferences = Array.isArray(browserPreferences) ? browserPreferences : [];
    const browser = preferences.map(baseCode).find(code => names.has(code)) || "en";
    function resolve(selection) {
      return selection === "auto" ? browser : names.has(selection) ? selection : "en";
    }
    function label(selection) { return names.get(resolve(selection)); }
    const host = selection => resolve(selection) + ".wikipedia.org";
    function articleUrl(value, code) {
      if (!names.has(code) || typeof value !== "string") return "";
      try {
        const url = new URL(value);
        if (url.protocol !== "https:" || url.hostname !== host(code) || url.username || url.password || url.port || !url.pathname.startsWith("/wiki/") || url.pathname.length <= 6 || url.pathname.startsWith("/wiki/Special:")) return "";
        return url.href;
      } catch (_) { return ""; }
    }
    function wikipedia(scientificName, selection, record) {
      const code = resolve(selection), name = cleanText(scientificName);
      const search = {language:code, host:host(code), kind:"search", url:"https://" + host(code) + "/wiki/Special:Search?search=" + encodeURIComponent(name) + "&go=Go"};
      const output = {primary:search, fallback:null, title:""};
      // Match the requested species exactly; don't trust a mismatched response.
      if (!record || comparable(record.name) !== comparable(name)) return output;
      const candidate = record.language;
      if (candidate !== code && candidate !== "en") return output;
      const url = articleUrl(record.url, candidate);
      if (!url) return output;
      const article = {language:candidate,host:host(candidate),kind:"article",url};
      if (candidate === code) {
        output.primary = article;
        const title = cleanText(record.title);
        if (title && comparable(title) !== comparable(name)) output.title = title;
      } else output.fallback = article;
      return output;
    }
    // Expose provenance, rather than treating a requested locale as proof of
    // translation. Each actual name is displayed at most once.
    function sourcedNames(item, selection, enrichment = {}) {
      const code = resolve(selection), seen = new Set([comparable(item?.name), comparable(item?.full)]);
      const list = [];
      function add(value, source, kind = "name") {
        const text = cleanText(value), key = comparable(text);
        if (!text || seen.has(key)) return;
        seen.add(key); list.push({text,source,kind});
      }
      if (code !== "en" && enrichment.namePreference === code) add(enrichment.preferredName,"iNaturalist","preferred");
      if (enrichment.wiki?.primary?.language === code && enrichment.wiki?.primary?.kind === "article") add(enrichment.wiki.title,"Wikipedia","article");
      const source = cleanText(item?.source) || "Catalog";
      for (const name of Array.isArray(item?.names) ? item.names : []) add(name,source,"catalog");
      return list;
    }
    return Object.freeze({browser,resolve,label,host,wikipedia,sourcedNames});
  }

  // The UI may cancel obsolete work without depending on network abort support.
  // Each ticket's identity is checked even if a transport ignores its signal.
  function createLatestRequest() {
    let current = null;
    function cancel() {
      if (current) current.controller?.abort();
      current = null;
    }
    function begin() {
      cancel();
      const controller = typeof AbortController === "function" ? new AbortController() : null;
      const ticket = {controller,signal:controller?.signal,isCurrent:() => current === ticket};
      current = ticket;
      return ticket;
    }
    function release(ticket) { if (current === ticket) current = null; }
    return Object.freeze({begin,cancel,release});
  }
  return Object.freeze({createLanguagePolicy,createLatestRequest});
});
