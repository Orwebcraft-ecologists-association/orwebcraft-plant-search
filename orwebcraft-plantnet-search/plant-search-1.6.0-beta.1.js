(() => {
  "use strict";
  const node = (tag, text, cls) => {
    const element = document.createElement(tag);
    if (text != null) element.textContent = text;
    if (cls) element.className = cls;
    return element;
  };
  function mount(root) {
    const role = name => root.querySelector('[data-role="' + name + '"]');
    const search = role("search"), identify = role("identify");
    if (!search || root.dataset.ready) return;
    root.dataset.ready = "yes";
    const project = role("project"), lang = role("lang"), source = role("source"), browse = role("browse"), help = role("search-help"), status = role("status"),
      results = role("results"), more = role("more"), size = role("size"), auto = role("auto"), pagination = role("pagination"), progress = role("progress");
    const core = globalThis.OrwebcraftLanguageCore;
    if (!core) { status.textContent = "Language module unavailable. Refresh this page."; return; }
    const policy = core.createLanguagePolicy(Array.from(lang.options).filter(o => o.value !== "auto").map(o => [o.value,o.textContent]), typeof navigator === "undefined" ? [] : [...(navigator.languages || []),navigator.language]);
    const automaticOption = Array.from(lang.options).find(o => o.value === "auto");
    if (automaticOption) {
      automaticOption.textContent = "Browser language (automatic) - " + policy.label("auto");
      lang.value = "auto";
    }
    const selectedLanguage = () => policy.resolve(lang.value);
    let active = null, busy = false, busyMode = "", autoPaused = false, scrollFrame = false, lastAuto = 0;
    const searchGate = core.createLatestRequest(), floraGate = core.createLatestRequest();
    let viewEpoch = 0, enrichmentController = null, identificationSnapshot = null;
    const seen = new Set();
    const setBusy = (value,mode="catalog") => {
      busy = value; busyMode = value ? mode : "";
      root.querySelectorAll("button").forEach(button => {button.disabled = value;});
      results.setAttribute("aria-busy", String(value));
      [source,project,size,search.elements.q].forEach(input => {if(input) input.disabled=value;});
      lang.disabled = value && mode === "identify";
    };
    const notice = (message, error = false) => {
      status.textContent = message;
      status.classList.toggle("owpn-error", error);
    };
    async function api(path, params, signal) {
      const headers = {};
      if (root.dataset.nonce) headers["X-WP-Nonce"] = root.dataset.nonce;
      const body = params instanceof FormData ? params : new URLSearchParams(params);
      const res = await fetch(root.dataset.endpoint + path, {
        method: "POST", body, headers, credentials: "same-origin", cache: "no-store", signal
      });
      let json;
      try { json = await res.json(); } catch (_) { throw Error("Unable to read the website response. Try again."); }
      if (!res.ok) {
        if (json.code === "rest_cookie_invalid_nonce") throw Error("Your session has expired. Reload this page and try again.");
        if (json.code === "rest_forbidden") throw Error("WordPress denied this plant-search request. The site administrator should check Plant Search public access and REST API restrictions.");
        throw Error(typeof json.message === "string" ? json.message : "The service is unavailable.");
      }
      return json;
    }
    const link = (href, label, expected) => {
      try {
        const url = new URL(href);
        if (url.protocol !== "https:" || url.hostname !== expected || url.username || url.password || url.port) return null;
        const a = node("a",label);
        a.href = url.href; a.target = "_blank"; a.rel = "noopener noreferrer";
        return a;
      } catch (_) { return null; }
    };
    const photoHosts = new Set(["bs.plantnet.org","inaturalist-open-data.s3.amazonaws.com","inaturalist-open-data.s3.us-west-2.amazonaws.com","static.inaturalist.org"]);
    const sourceHosts = new Set([...photoHosts,"www.inaturalist.org"]);
    function safePhotoURL(value, hosts) {
      try {
        const u = new URL(value);
        return u.protocol === "https:" && !u.username && !u.password && !u.port && hosts.has(u.hostname) ? u.href : "";
      } catch (_) { return ""; }
    }
    const queue = [];
    let pending = 0;
    const observer = typeof IntersectionObserver === "function" ? new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        observer.unobserve(entry.target);
        const job = entry.target.owpnPhotoJob;
        if (job) { if (job.epoch === viewEpoch) queue.push(job); entry.target.owpnPhotoJob = null; }
      });
      pump();
    },{rootMargin:"160px"}) : null;
    function pump() {
      while (pending < 2 && queue.length) {
        const job = queue.shift();
        if (job.epoch !== viewEpoch || !job.slot.isConnected) continue;
        pending++;
        job.run().catch(() => {}).finally(() => {pending--; pump();});
      }
    }
    function showPhotos(slot, images, item) {
      const gallery = node("div",null,"owpn-gallery");
      const heading = node("div","Reference photographs","owpn-photo-heading");
      for (const photo of (Array.isArray(images) ? images : []).slice(0,3)) {
        if (!photo || !photo.license || !photo.credit) continue;
        const url = safePhotoURL(photo.url,photoHosts);
        const source = safePhotoURL(photo.link,sourceHosts);
        if (!url || !source) continue;
        const figure = node("figure",null,"owpn-figure");
        const anchor = node("a",null,"owpn-photo-link");
        anchor.href = source; anchor.target = "_blank"; anchor.rel = "noopener noreferrer";
        const img = node("img",null,"owpn-reference");
        img.alt = (item.name || "Plant species") + (photo.organ ? " — " + photo.organ : " reference photo");
        img.loading = "lazy"; img.decoding = "async"; img.referrerPolicy = "no-referrer";
        img.addEventListener("error",() => {
          figure.remove();
          if (!gallery.children.length && slot.isConnected) slot.replaceChildren(node("p","Reference photos could not be loaded.","owpn-photo-state"));
        },{once:true});
        anchor.append(img);
        const caption = node("figcaption");
        caption.append(node("span",(photo.organ ? photo.organ + " · " : "") + photo.source,"owpn-photo-source"));
        caption.append(node("span",photo.credit + " · " + photo.license,"owpn-photo-credit"));
        figure.append(anchor,caption);
        gallery.append(figure);
        img.src = url;
      }
      if (!gallery.children.length) return false;
      slot.replaceChildren(heading,gallery);
      return true;
    }
    function attachPhotos(slot,item,language,onName) {
      if (showPhotos(slot,item.images,item)) return;
      if (!item.photoToken) {
        slot.replaceChildren(node("p","No reference photo available.","owpn-photo-state"));
        return;
      }
      slot.append(node("p","Loading reference photographs…","owpn-photo-state"));
      const epoch = viewEpoch, signal = enrichmentController?.signal;
      const job = {slot, epoch, run: async () => {
        try {
          const namePreference = item.source === "Trefle" && language !== "en" ? language : "en";
          const data = await api("photo",{name:item.name,token:item.photoToken,lang:namePreference},signal);
          if (epoch !== viewEpoch || !slot.isConnected) return;
          if (namePreference !== "en") onName(data);
          if (!showPhotos(slot,data.images,item)) slot.replaceChildren(node("p","No licensed reference photo found.","owpn-photo-state"));
        } catch (_) {
          if (epoch === viewEpoch && slot.isConnected) slot.replaceChildren(node("p","Reference photos temporarily unavailable.","owpn-photo-state"));
        }
      }};
      if (observer) {slot.owpnPhotoJob = job; observer.observe(slot);}
      else {queue.push(job); pump();}
    }
    function clearResults() {
      viewEpoch++; enrichmentController?.abort();
      enrichmentController = typeof AbortController === "function" ? new AbortController() : null;
      if (observer) results.querySelectorAll(".owpn-photo-slot").forEach(slot => observer.unobserve(slot));
      queue.length = 0; wikiQueue.length = 0; seen.clear();
      if (pagination) pagination.hidden = true; if (progress) progress.textContent = ""; autoPaused = false;
      results.replaceChildren();
    }
    function wikiLink(descriptor) {
      const label = descriptor.kind === "search" ? "Wikipedia search" : "Wikipedia";
      return link(descriptor.url,label + " (" + policy.label(descriptor.language) + ")",descriptor.host);
    }
    async function syncWikipedia(items,language,cards,epoch,signal) {
      const requested = items.filter(item => item.name && item.photoToken).map(item => ({name:item.name,token:item.photoToken}));
      if (!requested.length || epoch !== viewEpoch) return;
      try {
        const data = await api("wiki",{entries:JSON.stringify(requested),lang:language},signal);
        if (epoch !== viewEpoch || !Array.isArray(data.items)) return;
        const matched = new Map(data.items.filter(item=>item && item.name).map(item=>[item.name,item]));
        cards.forEach(({card,item,renderWiki}) => {
          if (card.isConnected) renderWiki(matched.get(item.name));
        });
      } catch (_) {
        // Keep the selected-language scientific-name search when resolution fails.
      }
    }
    const wikiQueue = [];
    let wikiBusy = false;
    async function pumpWiki() {
      if (wikiBusy) return;
      wikiBusy = true;
      try {
        while (wikiQueue.length) {
          const job = wikiQueue.shift();
          if (job.epoch !== viewEpoch) continue;
          const cards = job.cards.filter(entry => entry.card.isConnected);
          if (cards.length) await syncWikipedia(cards.map(entry => entry.item),job.language,cards,job.epoch,job.signal);
        }
      } finally { wikiBusy = false; }
    }
    function drawItems(items,language) {
      const cards = items.map(item => draw(item,language));
      // Keep the existing Wikipedia server endpoint's 20-species batch limit.
      for (let offset=0;offset<cards.length;offset+=20) wikiQueue.push({cards:cards.slice(offset,offset+20),language,epoch:viewEpoch,signal:enrichmentController?.signal});
      pumpWiki();
    }
    function draw(item,language) {
      const card = node("article",null,"owpn-result");
      const top = node("div",null,"owpn-result-top");
      const title = node("h3",item.name || "Plant species");
      top.append(title);
      if (typeof item.score === "number") top.append(node("span",Math.round(item.score*100)+"% confidence","owpn-score"));
      card.append(top);
      if (item.source) card.append(node("p",item.source + (typeof item.observations === "number" ? " · " + item.observations.toLocaleString() + " observations" : ""),"owpn-catalog-source"));
      if (item.full && item.full !== item.name) card.append(node("p",item.full,"owpn-author"));
      const nameSlot = node("div");
      const enrichment = {};
      function renderNames() {
        nameSlot.replaceChildren();
        for (const entry of policy.sourcedNames(item, language, enrichment)) {
          const label = entry.kind === "article" ? "Wikipedia title" : entry.source + " name";
          const p = node("p",label + ": " + entry.text,"owpn-names");
          p.dir = "auto"; nameSlot.append(p);
        }
      }
      renderNames(); card.append(nameSlot);
      const photoSlot = node("div",null,"owpn-photo-slot");
      card.append(photoSlot);
      if (item.genus || item.family) card.append(node("p",[item.genus && "Genus: "+item.genus,item.family && "Family: "+item.family].filter(Boolean).join(" · "),"owpn-taxa"));
      const actions = node("div",null,"owpn-links");
      const pn = link(item.plantnet,"Explore on Pl@ntNet","identify.plantnet.org");
      const gb = link(item.gbif,"GBIF species data","www.gbif.org");
      if (pn) actions.append(pn); if (gb) actions.append(gb);
      const inat = link(item.inaturalist,"Explore on iNaturalist","www.inaturalist.org"); if (inat) actions.append(inat);
      const trefle = link(item.trefle,"Explore on Trefle","trefle.io"); if (trefle) actions.append(trefle);
      const wikiSlot = node("span",null,"owpn-wiki-links");
      function renderWiki(record) {
        enrichment.wiki = policy.wikipedia(item.name,language,record);
        const primary = wikiLink(enrichment.wiki.primary);
        wikiSlot.replaceChildren();
        if (primary) wikiSlot.append(primary);
        if (enrichment.wiki.fallback) {
          const fallback = link(enrichment.wiki.fallback.url,"Wikipedia (English fallback)",enrichment.wiki.fallback.host);
          if (fallback) wikiSlot.append(fallback);
        }
        renderNames();
      }
      renderWiki(); actions.append(wikiSlot);
      card.append(actions);
      results.append(card);
      attachPhotos(photoSlot,item,language,data => {
        enrichment.namePreference = data.namePreference; enrichment.preferredName = data.preferredName; renderNames();
      });
      return {card,item,renderWiki};
    }
    async function flora() {
      const ticket = floraGate.begin(), selected = project.value;
      try {
        const list = await api("projects",{lang:selectedLanguage()},ticket.signal);
        if (!ticket.isCurrent() || !Array.isArray(list)) return;
        project.replaceChildren();
        const all = node("option","All Pl@ntNet projects"); all.value = "all"; project.append(all);
        const world = node("option","World flora"); world.value = "k-world-flora"; project.append(world);
        list.filter(x => x.id && x.id !== "k-world-flora").sort((a,b) => String(a.title).localeCompare(String(b.title))).forEach(x => {
          const option = node("option",x.title || x.id);
          option.value = x.id; project.append(option);
        });
        if (Array.from(project.options).some(x=>x.value===selected)) project.value=selected;
      } catch (_) {
        // World flora remains available even if the additional flora list fails.
      } finally { floraGate.release(ticket); }
    }
    const catalogName = value => value === "inaturalist" ? "iNaturalist" : value === "trefle" ? "Trefle" : "Pl@ntNet";
    function updateHelp() {
      if (help) help.textContent = source.value === "inaturalist"
        ? "Browse all active iNaturalist plant species or search by common or scientific name. Common names follow your language preference when available; iNaturalist may supply a fallback. Scroll down to load the next batch."
        : source.value === "trefle" ? "Browse Trefle plants or search by scientific or common name. Scroll down to load more. Trefle limits paging to 50,000 records per query. Trefle's names may be English; iNaturalist names and Wikipedia titles are added for the selected language when available. Scientific names do not change."
        : "Browse every species in the selected Pl@ntNet flora or enter a scientific-name prefix. Scroll down to load the next batch. All-projects browsing uses World flora for photo identification. Common names use the selected language if supported; otherwise Pl@ntNet uses English.";
    }
    function countLabel(catalog) {
      const count=results.children.length;
      return count.toLocaleString() + (active && active.total !== null ? " of " + active.total.toLocaleString() : "") + " " + catalog + " plant species loaded";
    }
    function showProgress(catalog,hasMore) {
      if (!pagination || !progress) return;
      pagination.hidden = results.children.length === 0 && !hasMore;
      progress.textContent = countLabel(catalog) + (active && active.limited ? " · Trefle paging limit reached; search by name for more" : hasMore ? (auto && auto.checked && !autoPaused ? " · Scroll down for more" : " · Select Load more to continue") : " · End of available results");
    }
    async function runSearch(append = false) {
      if (busy && (append || busyMode === "identify")) return;
      if (!append) {
        const q=search.elements.q.value.trim();
        if (q && q.length<2) {notice("Enter at least two characters, or leave blank to browse all plants.",true); return;}
        identificationSnapshot = null;
        const batch=size ? Number(size.value) : 20;
        active = {q, source:source.value, project:project.value, lang:selectedLanguage(), size:[20,50,100].includes(batch)?batch:20, page:0, after:0, total:null, limited:false};
        clearResults(); more.hidden=true;
      }
      if (!active) return;
      const query = {...active,page:active.page+1};
      const catalog = catalogName(query.source);
      const ticket = searchGate.begin();
      setBusy(true);
      notice(append ? "Loading up to "+query.size+" more "+catalog+" plants ("+results.children.length.toLocaleString()+" loaded)..." : query.q ? "Searching "+catalog+"..." : "Loading "+catalog+" plants...");
      try {
        const data = await api(query.source === "inaturalist" ? "inaturalist" : query.source === "trefle" ? "trefle" : "search",{q:query.q,project:query.project,lang:query.lang,page:query.page,after:query.after,size:query.size},ticket.signal);
        if (!ticket.isCurrent()) return;
        if (!Array.isArray(data.items)) throw Error("Unexpected catalog response.");
        const unique = data.items.filter(item => {
          const key=item.trefleId ? "trefle:"+item.trefleId : item.inaturalist || item.trefle || ((item.plantnet || "")+"|"+item.name);
          if(seen.has(key)) return false;
          seen.add(key); return true;
        });
        drawItems(unique,query.lang);
        active = {...query,after:Number(data.nextCursor || 0),total:query.page===1 && typeof data.total==="number" ? data.total : query.total,limited:data.limited===true};
        // Repeated pages must not trigger an infinite request loop.
        const repeated = append && data.items.length > 0 && unique.length === 0;
        more.hidden = !data.more || repeated;
        autoPaused = repeated;
        const count=results.children.length;
        const label=countLabel(catalog);
        if (repeated) notice(label+". No new species were returned; pagination stopped to avoid duplicate results.",true);
        else if (active.limited) notice(label+". Trefle paging limit reached. Search by scientific or common name to explore other plants.");
        else notice(count ? label + (more.hidden ? " · End of available results" : "") + (data.languageFallback ? " · Pl@ntNet common names use English; Wikipedia uses your chosen language when available." : "") : "No matching plants. Try another name or database.");
        showProgress(catalog,!more.hidden);
      } catch (err) {
        if (!ticket.isCurrent()) return;
        autoPaused = true;
        notice((err.message || "Catalog failed to load.") + (append ? " Automatic loading paused. Choose Load more plants to retry." : ""),true);
        if (append) showProgress(catalog,!more.hidden);
      } finally { if (ticket.isCurrent()) { searchGate.release(ticket); setBusy(false); } }
    }
    // Only react to actual scrolling of a visible document. No timer or unattended crawl.
    function checkScroll() {
      scrollFrame = false;
      if (!auto || !auto.checked || autoPaused || !active || busy || more.hidden || document.hidden || search.elements.q.value.trim()!==active.q) return;
      const rect=more.getBoundingClientRect();
      if (rect.top > window.innerHeight + 240 || rect.bottom < 0 || Date.now()-lastAuto < 1200) return;
      lastAuto=Date.now();
      runSearch(true);
    }
    function scheduleScroll() {
      if (scrollFrame) return;
      scrollFrame=true;
      window.requestAnimationFrame(checkScroll);
    }
    search.addEventListener("submit", e => {e.preventDefault(); runSearch();});
    more.addEventListener("click", () => {if (active) runSearch(true);});
    if (size) size.addEventListener("change",() => runSearch());
    if (auto) auto.addEventListener("change",() => {if (active && active.page) showProgress(catalogName(active.source),!more.hidden);});
    window.addEventListener("scroll",scheduleScroll,{passive:true,capture:true});
    source.addEventListener("change",() => {updateHelp(); runSearch();});
    browse.addEventListener("click",() => {search.elements.q.value=""; runSearch();});
    project.addEventListener("change",() => {if (source.value === "plantnet") runSearch();});
    lang.addEventListener("change",() => {
      if (busyMode === "identify") return;
      flora();
      if (identificationSnapshot) {
        clearResults(); drawItems(identificationSnapshot.items,selectedLanguage());
        notice("Identification matches retained. Catalog names are from the original identification; Wikipedia follows the selected language. No photo was uploaded again.");
      } else {
        // Rerun the last valid query even if an unsubmitted partial query is in the input.
        if (search.elements.q.value.trim().length === 1 && active) search.elements.q.value = active.q;
        runSearch();
      }
    });
    if (identify) {
      const input = identify.elements.photo;
      const preview = node("figure",null,"owpn-upload-preview");
      const previewImage = node("img"); previewImage.alt = "Your selected plant photo";
      preview.append(previewImage,node("figcaption","Your selected plant photograph"));
      preview.hidden = true;
      input.closest("label").after(preview);
      let objectURL;
      const release = () => { if (objectURL) {URL.revokeObjectURL(objectURL); objectURL = null;} };
      input.addEventListener("change",() => {
        release(); preview.hidden = true; previewImage.removeAttribute("src");
        const file = input.files[0];
        if (file && /^image\/(jpeg|png)$/.test(file.type) && file.size <= 5*1024*1024) {
          objectURL = URL.createObjectURL(file);
          previewImage.src = objectURL;
          preview.hidden = false;
        }
      });
      previewImage.addEventListener("error",() => {preview.hidden = true; release();});
      previewImage.addEventListener("load",release);
      identify.addEventListener("submit", async e => {
        e.preventDefault();
        if (busy) return;
        const file = identify.elements.photo.files[0];
        if (!file || file.size>5*1024*1024) {notice("Select a JPG or PNG photo under 5 MB.",true); return;}
        if (!identify.elements.consent.checked) {notice("Please agree to send your photo.",true); return;}
        const form = new FormData(identify);
        form.append("project",project.value); form.append("lang",selectedLanguage());
        active=null; identificationSnapshot=null; clearResults(); more.hidden=true;
        setBusy(true,"identify"); notice("Identifying your plant...");
        try {
          const data = await api("identify",form);
          if (!Array.isArray(data.items)) throw Error("Unexpected identification response.");
          identificationSnapshot = {items:data.items,language:form.get("lang")};
          drawItems(data.items,form.get("lang"));
          notice(data.items.length ? "Possible matches: verify identification before relying on it." + (data.languageFallback ? " Pl@ntNet common names use English; Wikipedia uses your chosen language when available." : "") : "No matches. Try a clearer photograph.");
        } catch (err) {notice(err.message || "Identification failed.",true);}
        finally {setBusy(false);}
      });
    }
    updateHelp(); flora(); runSearch();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded",() => document.querySelectorAll(".owpn").forEach(mount));
  else document.querySelectorAll(".owpn").forEach(mount);
})();
