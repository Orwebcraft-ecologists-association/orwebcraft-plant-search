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
      results = role("results"), more = role("more");
    let active = null, busy = false, floraVersion = 0;
    const setBusy = value => {
      busy = value;
      root.querySelectorAll("button").forEach(button => {button.disabled = value;});
      results.setAttribute("aria-busy", String(value));
      [source,project,lang,search.elements.q].forEach(input => {if(input) input.disabled=value;});
    };
    const notice = (message, error = false) => {
      status.textContent = message;
      status.classList.toggle("owpn-error", error);
    };
    async function api(path, params) {
      const headers = {};
      if (root.dataset.nonce) headers["X-WP-Nonce"] = root.dataset.nonce;
      const body = params instanceof FormData ? params : new URLSearchParams(params);
      const res = await fetch(root.dataset.endpoint + path, {
        method: "POST", body, headers, credentials: "same-origin", cache: "no-store"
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
        if (url.protocol !== "https:" || url.hostname !== expected) return null;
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
        if (job) { queue.push(job); entry.target.owpnPhotoJob = null; }
      });
      pump();
    },{rootMargin:"160px"}) : null;
    function pump() {
      while (pending < 2 && queue.length) {
        const job = queue.shift();
        if (!job.slot.isConnected) continue;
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
    function attachPhotos(slot,item) {
      if (showPhotos(slot,item.images,item)) return;
      if (!item.photoToken) {
        slot.replaceChildren(node("p","No reference photo available.","owpn-photo-state"));
        return;
      }
      slot.append(node("p","Loading reference photographs…","owpn-photo-state"));
      const job = {slot, run: async () => {
        try {
          const data = await api("photo",{name:item.name,token:item.photoToken});
          if (slot.isConnected && !showPhotos(slot,data.images,item)) slot.replaceChildren(node("p","No licensed reference photo found.","owpn-photo-state"));
        } catch (_) {
          if (slot.isConnected) slot.replaceChildren(node("p","Reference photos temporarily unavailable.","owpn-photo-state"));
        }
      }};
      if (observer) {slot.owpnPhotoJob = job; observer.observe(slot);}
      else {queue.push(job); pump();}
    }
    function clearResults() {
      if (observer) results.querySelectorAll(".owpn-photo-slot").forEach(slot => observer.unobserve(slot));
      queue.length = 0;
      results.replaceChildren();
    }
    function wikiFallback(item,language) {
      const wikiLang = ["en","he","ar","fr","es"].includes(language) ? language : "en";
      const host = wikiLang + ".wikipedia.org";
      return link("https://" + host + "/wiki/Special:Search?search=" + encodeURIComponent(item.name) + "&go=Go","Search Wikipedia",host);
    }
    async function syncWikipedia(items,language,cards) {
      const requested = items.filter(item => item.name && item.photoToken).map(item => ({name:item.name,token:item.photoToken}));
      if (!requested.length) return;
      try {
        const data = await api("wiki",{entries:JSON.stringify(requested),lang:language});
        if (!Array.isArray(data.items)) return;
        const matched = new Map(data.items.filter(item=>item && item.name).map(item=>[item.name,item]));
        cards.forEach(({card,item,wiki}) => {
          if (!card.isConnected || !wiki) return;
          const found = matched.get(item.name);
          if (!found || !found.url || !["en","he","ar","fr","es"].includes(found.language)) return;
          const wikipedia = link(found.url,"Wikipedia" + (found.language !== language ? " (English)" : ""),found.language+".wikipedia.org");
          if (wikipedia) {
            wikipedia.setAttribute("aria-label","Read about " + item.name + " on " + (found.language === "en" ? "English " : "") + "Wikipedia");
            wiki.replaceWith(wikipedia);
          }
        });
      } catch (_) {
        // Keep a working scientific-name Wikipedia search link even if resolution fails.
      }
    }
    function drawItems(items,language) {
      const cards = items.map(item => draw(item,language));
      syncWikipedia(items,language,cards);
    }
    function draw(item,language) {
      const card = node("article",null,"owpn-result");
      const top = node("div",null,"owpn-result-top");
      const title = node("h3",item.name || "Plant species");
      top.append(title);
      if (typeof item.score === "number") top.append(node("span",Math.round(item.score*100)+"% confidence","owpn-score"));
      card.append(top);
      if (item.source) card.append(node("p",item.source + (typeof item.observations === "number" ? " · " + item.observations.toLocaleString() + " observations" : ""),"owpn-catalog-source"));
      const photoSlot = node("div",null,"owpn-photo-slot");
      card.append(photoSlot);
      if (item.full && item.full !== item.name) card.append(node("p",item.full,"owpn-author"));
      if (Array.isArray(item.names) && item.names.length) {
        const p = node("p",item.names.join(" · "),"owpn-names");
        p.dir = "auto"; card.append(p);
      }
      if (item.genus || item.family) card.append(node("p",[item.genus && "Genus: "+item.genus,item.family && "Family: "+item.family].filter(Boolean).join(" · "),"owpn-taxa"));
      const actions = node("div",null,"owpn-links");
      const pn = link(item.plantnet,"Explore on Pl@ntNet","identify.plantnet.org");
      const gb = link(item.gbif,"GBIF species data","www.gbif.org");
      if (pn) actions.append(pn); if (gb) actions.append(gb);
      const inat = link(item.inaturalist,"Explore on iNaturalist","www.inaturalist.org"); if (inat) actions.append(inat);
      const wiki = wikiFallback(item,language);
      if (wiki) actions.append(wiki);
      card.append(actions);
      results.append(card);
      attachPhotos(photoSlot,item);
      return {card,item,wiki};
    }
    async function flora() {
      const version = ++floraVersion;
      const selected = project.value;
      try {
        const list = await api("projects",{lang:lang.value});
        if (version !== floraVersion || !Array.isArray(list)) return;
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
      }
    }
    function updateHelp() {
      if (help) help.textContent = source.value === "inaturalist"
        ? "Browse active iNaturalist plant species globally, or search by common or scientific name. Pl@ntNet flora does not filter iNaturalist."
        : "Browse every species in the chosen Pl@ntNet flora, or enter a scientific name prefix. The all-projects catalog uses World flora for identification.";
    }
    async function runSearch(append = false) {
      if (busy) return;
      if (!append) {
        const q=search.elements.q.value.trim();
        if (q && q.length<2) {notice("Enter at least two characters, or leave blank to browse all plants.",true); return;}
        active = {q, source:source.value, project:project.value, lang:lang.value, page:0, after:0, total:null};
        clearResults(); more.hidden=true;
      }
      if (!active) return;
      const query = {...active,page:active.page+1};
      const catalog = query.source === "inaturalist" ? "iNaturalist" : "Pl@ntNet";
      setBusy(true); notice(query.q ? "Searching "+catalog+"..." : "Loading "+catalog+" plants...");
      try {
        const data = await api(query.source === "inaturalist" ? "inaturalist" : "search",{q:query.q,project:query.project,lang:query.lang,page:query.page,after:query.after});
        if (!Array.isArray(data.items)) throw Error("Unexpected catalog response.");
        drawItems(data.items,query.lang);
        active = {...query,after:Number(data.nextCursor || 0),total:query.page===1 && typeof data.total==="number" ? data.total : query.total};
        more.hidden = !data.more;
        const count=results.children.length;
        notice(count ? count.toLocaleString() + (active.total !== null ? " of " + active.total.toLocaleString() : "") + " " + catalog + " plant species loaded" : "No matching plants. Try another name or database.");
      } catch (err) { notice(err.message || "Catalog failed to load.",true); }
      finally { setBusy(false); }
    }
    search.addEventListener("submit", e => {e.preventDefault(); runSearch();});
    more.addEventListener("click", () => {if (active) runSearch(true);});
    source.addEventListener("change",() => {updateHelp(); runSearch();});
    browse.addEventListener("click",() => {search.elements.q.value=""; runSearch();});
    project.addEventListener("change",() => {if (source.value === "plantnet") runSearch();});
    lang.addEventListener("change",() => {flora(); if (active) runSearch();});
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
        form.append("project",project.value); form.append("lang",lang.value);
        active=null; clearResults(); more.hidden=true;
        setBusy(true); notice("Identifying your plant...");
        try {
          const data = await api("identify",form);
          if (!Array.isArray(data.items)) throw Error("Unexpected identification response.");
          drawItems(data.items,form.get("lang"));
          notice(data.items.length ? "Possible matches — verify identification before relying on it." : "No matches. Try a clearer photograph.");
        } catch (err) {notice(err.message || "Identification failed.",true);}
        finally {setBusy(false);}
      });
    }
    updateHelp(); flora(); runSearch();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded",() => document.querySelectorAll(".owpn").forEach(mount));
  else document.querySelectorAll(".owpn").forEach(mount);
})();




