/* V Hunt Properties admin panel.
 * Data lives in storage/content/*.json and photos in /media (see /php/app/api/admin.php).
 * Saving updates the live site within seconds. No rebuild, no GitHub.
 * Plain JavaScript, no build step. */
(() => {
  'use strict';

  // ───────────────────────── Field definitions (what the admin can edit) ─────────────────────────
  const PROPERTY_FIELDS = [
    { section: 'Basics' },
    { name: 'id', label: 'Property ID', type: 'string', required: true, pattern: /^VH-[A-Z][0-9]{3}$/, patternMsg: 'Use the format VH-L001', hint: 'VH-L005 for land, VH-H002 for a house. Must be unique.' },
    { name: 'title', label: 'Title', type: 'string', required: true, wide: true, hint: 'Shown on cards and as the page heading. The web address is made from this the first time you save, and does not change after that.' },
    { name: 'category', label: 'Category', type: 'select', options: [['land', 'Land / Plot'], ['house', 'Independent House'], ['commercial', 'Commercial']], default: 'land' },
    { name: 'availability', label: 'Availability', type: 'select', options: [['available', 'Available'], ['reserved', 'Reserved'], ['sold', 'Sold']], default: 'available' },
    { name: 'location', label: 'Location', type: 'location', required: true },
    { name: 'locality', label: 'Locality / area', type: 'string', required: true, hint: 'e.g. Scott Nagar, Nagercoil' },
    { name: 'listedAt', label: 'Listed on', type: 'date', required: true },

    { section: 'Cover image' },
    { name: 'cover', label: 'Cover image (landscape)', type: 'image', landscape: true, wide: true, hint: 'The designed creative shown on listing cards, the homepage and when the link is shared on WhatsApp/Facebook. Must be landscape — best 1600 × 900 px (16:9). Keep text away from the edges.' },
    { name: 'coverAlt', label: 'Cover description', type: 'string', wide: true, hint: 'Describe it in words people search, e.g. "40 cents residential land for sale in Palugal, Kanyakumari". Left empty, one is written automatically.' },

    { section: 'Site photos' },
    { name: 'images', label: 'Site photos', type: 'photos', wide: true, hint: 'Real photos of the property: road, plot boundary, front view, rooms. They appear in the gallery on the property page. Drag (or use the arrows) to reorder, and describe each one — it helps Google and visitors using screen readers.' },

    { section: 'Price & size' },
    { name: 'priceTotal', label: 'Total price (₹)', type: 'money', hint: 'Full rupees, no commas. 6500000 = ₹65 lakh' },
    { name: 'pricePerCent', label: 'Price per cent (₹)', type: 'money', hint: 'Land only. 375000 = ₹3.75 lakh per cent' },
    { name: 'priceConfirmed', label: 'Price confirmed with owner', type: 'bool', default: true, hint: 'If off, the price shows with * and is left out of budget filters.' },
    { name: 'negotiable', label: 'Price negotiable', type: 'bool', default: true },
    { name: 'priceNote', label: 'Price note', type: 'string', wide: true, hint: 'Shown when the price is not confirmed, e.g. "Pricing unit being confirmed — call to verify"' },
    { name: 'sizeCents', label: 'Land size (cents)', type: 'float' },
    { name: 'builtUpSqft', label: 'Built-up area (sq. ft.)', type: 'int', hint: 'Houses only' },
    { name: 'bedrooms', label: 'Bedrooms', type: 'int', hint: 'Houses only' },

    { section: 'Description' },
    { name: 'summary', label: 'Short summary', type: 'text', required: true, wide: true, hint: 'One or two sentences for cards and Google.' },
    { name: 'description', label: 'Description paragraphs', type: 'list', item: 'text', addLabel: 'Add paragraph', wide: true },
    { name: 'highlights', label: 'Highlights', type: 'list', item: 'string', addLabel: 'Add highlight', wide: true },
    { name: 'landmarks', label: 'Nearby landmarks', type: 'list', item: 'string', addLabel: 'Add landmark', wide: true },
    { name: 'idealFor', label: 'Ideal for', type: 'list', item: 'string', addLabel: 'Add use', wide: true, hint: 'e.g. Own house, Investment, Builders' },
    { name: 'facts', label: 'Confirmed details', type: 'facts', wide: true, hint: 'Only details confirmed with the owner (road width, facing, water, approvals…).' },

    { section: 'Video, brochure & map' },
    { name: 'videoUrl', label: 'YouTube video', type: 'youtube', wide: true, hint: 'Paste any YouTube link. It is turned into an embed link automatically.' },
    { name: 'brochureUrl', label: 'Brochure (PDF)', type: 'file', accept: 'application/pdf', wide: true },
    { name: 'mapQuery', label: 'Map location', type: 'string', wide: true, hint: 'Exact "lat,lng" (e.g. 8.1833,77.4119) or a place name' },

    { section: 'Google & AI search (optional)' },
    { name: 'seoTitle', label: 'Google title', type: 'string', wide: true, max: 65, hint: 'Leave empty to use the automatic title, e.g. "40 Cents Residential Plot for Sale in Palugal, Kanyakumari | ₹1.5 crore".' },
    { name: 'seoDescription', label: 'Google description', type: 'text', wide: true, max: 160, hint: 'Leave empty for an automatic one (size, price per cent, landmarks, ID).' },
    { name: 'keywords', label: 'Search phrases', type: 'list', item: 'string', addLabel: 'Add phrase', wide: true, hint: 'How buyers would search for this, e.g. "plot for sale near Scott Christian College", "land for sale in Nagercoil per cent".' },

    { section: 'Visibility' },
    { name: 'featured', label: 'Show on homepage', type: 'bool', default: false },
    { name: 'urgent', label: 'Priority sale badge', type: 'bool', default: false },
    { name: 'draft', label: 'Hide from website (draft)', type: 'bool', default: false },
  ];

  const LOCATION_FIELDS = [
    { section: 'Location' },
    { name: 'name', label: 'Name', type: 'string', required: true, hint: 'The web address is made from this the first time you save.' },
    { name: 'order', label: 'Display order', type: 'int', default: 10, hint: 'Lower numbers show first.' },
    { name: 'nameTa', label: 'Name in Tamil', type: 'string', hint: 'e.g. நாகர்கோவில் — helps Tamil searches.' },
    { name: 'aliases', label: 'Other spellings', type: 'list', item: 'string', addLabel: 'Add spelling', wide: true, hint: 'Spellings people also use, e.g. Killiyoor for Kiliyoor, Palukal for Palugal.' },
    { name: 'headline', label: 'Page heading', type: 'string', required: true, wide: true },
    { name: 'image', label: 'Photo', type: 'image', wide: true, hint: 'A real photo of the area (landmark, street, view).' },
    { name: 'imageAlt', label: 'Photo description', type: 'string', wide: true },
    { name: 'intro', label: 'Intro paragraphs', type: 'list', item: 'text', addLabel: 'Add paragraph', wide: true, hint: 'The first paragraph appears under the heading.' },
    { section: 'Google' },
    { name: 'seoTitle', label: 'Google title', type: 'string', required: true, wide: true, max: 60, hint: 'Under 60 characters' },
    { name: 'seoDescription', label: 'Google description', type: 'text', required: true, wide: true, max: 155, hint: 'Under 155 characters' },
    { name: 'keywords', label: 'Target keywords', type: 'list', item: 'string', addLabel: 'Add keyword', wide: true },
  ];

  const SETTINGS_FIELDS = [
    { section: 'Company & contact' },
    { name: 'name', label: 'Company name', type: 'string', required: true },
    { name: 'tagline', label: 'Tagline', type: 'string' },
    { name: 'phone', label: 'Phone (for calls)', type: 'string', required: true, hint: 'International format, e.g. +919486600014' },
    { name: 'phoneDisplay', label: 'Phone (as shown)', type: 'string', required: true, hint: 'e.g. +91 94866 00014' },
    { name: 'whatsapp', label: 'WhatsApp number', type: 'string', required: true, pattern: /^[0-9]{10,15}$/, patternMsg: 'Digits only, with country code', hint: 'Digits only with country code, e.g. 919486600014' },
    { name: 'email', label: 'Email', type: 'string', required: true },
    { name: 'address', label: 'Address', type: 'string', wide: true },
    { name: 'hours', label: 'Office hours', type: 'string', wide: true },
    { section: 'Social links' },
    { name: 'social.instagram', label: 'Instagram', type: 'string', wide: true },
    { name: 'social.facebook', label: 'Facebook', type: 'string', wide: true },
    { name: 'social.threads', label: 'Threads', type: 'string', wide: true },
    { section: 'Site photos' },
    { name: 'heroImage', label: 'Homepage hero photo', type: 'image', wide: true, hint: 'Wide landscape photo (land, a finished home, or a Kanyakumari view). At least 2000 px wide.' },
    { name: 'heroImageAlt', label: 'Hero photo description', type: 'string', wide: true },
    { name: 'aboutImage', label: 'About page photo', type: 'image', wide: true, hint: 'A team or office photo works best.' },
    { name: 'aboutImageAlt', label: 'About photo description', type: 'string', wide: true },
  ];

  // ───────────────────────── Helpers ─────────────────────────
  const app = document.getElementById('app');
  const toastEl = document.getElementById('toast');
  const state = { content: null, dirty: false, filter: 'all', q: '' };

  function h(tag, attrs, ...kids) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v == null || v === false) continue;
      if (k === 'class') el.className = v;
      else if (k === 'style') el.style.cssText = v;
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k in el && k !== 'list' && k !== 'form') el[k] = v;
      else el.setAttribute(k, v === true ? '' : v);
    }
    for (const kid of kids.flat()) if (kid != null && kid !== false) el.append(kid.nodeType ? kid : String(kid));
    return el;
  }

  let toastTimer;
  function toast(msg, bad) {
    toastEl.textContent = msg;
    toastEl.className = 'show' + (bad ? ' bad' : '');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (toastEl.className = ''), bad ? 5000 : 2600);
  }

  async function api(path, opts = {}) {
    const res = await fetch(path, { credentials: 'same-origin', ...opts });
    const body = await res.json().catch(() => ({}));
    if (res.status === 401 && !path.endsWith('/session')) { renderLogin('Your session ended. Please sign in again.'); throw new Error('signed out'); }
    if (!res.ok) throw new Error(body.error || `Something went wrong (${res.status})`);
    return body;
  }

  const slugify = (s) => String(s || '').toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/&/g, ' and ')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90).replace(/-+$/, '');

  function inr(n) {
    if (n == null || n === '' || isNaN(n)) return '';
    n = Number(n);
    if (n >= 1e7) return `₹${+(n / 1e7).toFixed(2)} crore`;
    if (n >= 1e5) return `₹${+(n / 1e5).toFixed(2)} lakh`;
    return `₹${n.toLocaleString('en-IN')}`;
  }

  const getPath = (obj, path) => path.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj);
  function setPath(obj, path, val) {
    const keys = path.split('.');
    let o = obj;
    keys.slice(0, -1).forEach((k) => (o = o[k] = o[k] && typeof o[k] === 'object' ? o[k] : {}));
    o[keys.at(-1)] = val;
  }

  function youtubeEmbed(url) {
    url = String(url || '').trim();
    if (!url) return '';
    const m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/))([\w-]{11})/);
    return m ? `https://www.youtube.com/embed/${m[1]}` : url;
  }

  const markDirty = () => {
    state.dirty = true;
    const s = document.querySelector('.savebar__status');
    if (s) { s.textContent = 'Unsaved changes'; s.classList.add('dirty'); }
  };
  window.addEventListener('beforeunload', (e) => { if (state.dirty) { e.preventDefault(); e.returnValue = ''; } });

  // ───────────────────────── Photo upload (resized to WebP in the browser) ─────────────────────────
  async function shrink(file) {
    if (!/^image\//.test(file.type) || file.type === 'image/gif' || file.type === 'image/svg+xml') return file;
    let bmp;
    try { bmp = await createImageBitmap(file, { imageOrientation: 'from-image' }); } catch { return file; }
    const scale = Math.min(1, 2000 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * scale);
    c.height = Math.round(bmp.height * scale);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    bmp.close?.();
    let blob = await new Promise((r) => c.toBlob(r, 'image/webp', 0.82));
    if (!blob || blob.type !== 'image/webp') blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.85)); // older Safari
    if (!blob) return file;
    const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type });
  }

  async function upload(file, nameHint) {
    const small = await shrink(file);
    const fd = new FormData();
    fd.append('file', small);
    fd.append('name', nameHint || small.name);
    return (await api('/api/admin/upload', { method: 'POST', body: fd })).url;
  }

  const pickFiles = (accept, multiple) => new Promise((resolve) => {
    const inp = h('input', { type: 'file', accept, multiple, style: 'display:none' });
    inp.addEventListener('change', () => { resolve([...inp.files]); inp.remove(); });
    document.body.append(inp);
    inp.click();
  });

  // ───────────────────────── Field widgets ─────────────────────────
  // Each returns { el, get(), check() } where check() returns an error message or ''.
  function widget(f, value, ctx) {
    const id = 'f-' + f.name.replace(/\W/g, '-');
    const hint = f.hint ? h('div', { class: 'hint' }, f.hint) : null;
    const err = h('div', { class: 'err', hidden: true });
    const label = (forId) => h(forId ? 'label' : 'div', { class: forId ? null : 'lbl', for: forId || null }, f.label, f.required ? h('span', { class: 'req' }, ' *') : null);
    const wrap = (...kids) => h('div', { class: 'field' + (f.wide ? ' field--wide' : '') }, ...kids, hint, err);
    let get, extraCheck = () => '';

    switch (f.type) {
      case 'string': case 'youtube': {
        const inp = h('input', { type: 'text', id, value: value ?? '', oninput: markDirty, maxLength: 500 });
        const counter = f.max ? h('div', { class: 'help' }) : null;
        const count = () => counter && (counter.textContent = `${inp.value.length} / ${f.max} characters`);
        if (counter) { inp.addEventListener('input', count); count(); }
        if (f.type === 'youtube') inp.addEventListener('change', () => (inp.value = youtubeEmbed(inp.value)));
        get = () => (f.type === 'youtube' ? youtubeEmbed(inp.value) : inp.value.trim());
        var el = wrap(label(id), inp, counter);
        break;
      }
      case 'text': {
        const ta = h('textarea', { id, oninput: markDirty, rows: 3 });
        ta.value = value ?? '';
        const counter = f.max ? h('div', { class: 'help' }) : null;
        const count = () => counter && (counter.textContent = `${ta.value.length} / ${f.max} characters`);
        if (counter) { ta.addEventListener('input', count); count(); }
        get = () => ta.value.trim();
        el = wrap(label(id), ta, counter);
        break;
      }
      case 'int': case 'float': case 'money': {
        const inp = h('input', { type: 'number', id, inputMode: f.type === 'float' ? 'decimal' : 'numeric', step: f.type === 'float' ? '0.5' : '1', min: '0', value: value ?? '', oninput: markDirty });
        const helper = f.type === 'money' ? h('div', { class: 'help' }) : null;
        const show = () => helper && (helper.textContent = inr(inp.value));
        if (helper) { inp.addEventListener('input', show); show(); }
        get = () => (inp.value === '' ? null : f.type === 'float' ? parseFloat(inp.value) : parseInt(inp.value, 10));
        el = wrap(label(id), inp, helper);
        break;
      }
      case 'bool': {
        const inp = h('input', { type: 'checkbox', id, checked: value ?? f.default ?? false, onchange: markDirty });
        get = () => inp.checked;
        el = wrap(h('label', { class: 'switch', for: id }, inp, f.label));
        break;
      }
      case 'select': case 'location': {
        const opts = f.type === 'location'
          ? (ctx.content.locations || []).map((l) => [l.slug, l.data.name || l.slug]).sort((a, b) => a[1].localeCompare(b[1]))
          : f.options;
        const sel = h('select', { id, onchange: markDirty }, f.type === 'location' ? h('option', { value: '' }, 'Choose a location…') : null, opts.map(([v, t]) => h('option', { value: v }, t)));
        sel.value = value ?? f.default ?? '';
        get = () => sel.value;
        el = wrap(label(id), sel);
        break;
      }
      case 'date': {
        const inp = h('input', { type: 'date', id, value: value ? String(value).slice(0, 10) : new Date().toISOString().slice(0, 10), oninput: markDirty });
        get = () => inp.value;
        el = wrap(label(id), inp);
        break;
      }
      case 'list': case 'facts': {
        const box = h('div');
        const isFacts = f.type === 'facts';
        const addRow = (v) => {
          let field, read;
          if (isFacts) {
            const a = h('input', { type: 'text', placeholder: 'Label, e.g. Road width', value: v?.label ?? '', oninput: markDirty });
            const b = h('input', { type: 'text', placeholder: 'Value, e.g. 20 ft', value: v?.value ?? '', oninput: markDirty });
            field = h('div', { class: 'pair' }, a, b);
            read = () => ({ label: a.value.trim(), value: b.value.trim() });
          } else if (f.item === 'text') {
            field = h('textarea', { rows: 3, oninput: markDirty });
            field.value = v ?? '';
            read = () => field.value.trim();
          } else {
            field = h('input', { type: 'text', value: v ?? '', oninput: markDirty });
            read = () => field.value.trim();
          }
          const row = h('div', { class: 'list-item' }, field, h('div', { class: 'ctl' },
            h('button', { type: 'button', class: 'icon-btn', title: 'Move up', 'aria-label': 'Move up', onclick: () => { row.previousElementSibling && box.insertBefore(row, row.previousElementSibling); markDirty(); } }, '↑'),
            h('button', { type: 'button', class: 'icon-btn', title: 'Remove', 'aria-label': 'Remove', onclick: () => { row.remove(); markDirty(); } }, '✕')));
          row._read = read;
          box.append(row);
          return field;
        };
        (Array.isArray(value) ? value : []).forEach(addRow);
        const add = h('button', { type: 'button', class: 'btn btn--sm', onclick: () => { const fld = addRow(); (fld.querySelector?.('input') || fld).focus(); markDirty(); } }, '+ ' + (f.addLabel || 'Add detail'));
        get = () => [...box.children].map((r) => r._read()).filter((v) => (isFacts ? v.label && v.value : v));
        el = wrap(label(), box, add);
        break;
      }
      case 'image': case 'file': {
        let url = value || '';
        const isImg = f.type === 'image';
        const preview = h('div', { class: 'single' });
        const draw = () => {
          preview.replaceChildren(...[
            isImg ? h('div', { class: 'single__img', style: url ? `background-image:url("${encodeURI(url)}")` : '' }) : (url ? h('a', { href: url, target: '_blank', rel: 'noopener' }, 'Open current file') : h('span', { class: 'hint' }, 'No file yet')),
            h('button', { type: 'button', class: 'btn btn--sm', onclick: choose }, url ? 'Replace' : isImg ? 'Upload photo' : 'Upload PDF'),
            url ? h('button', { type: 'button', class: 'btn btn--sm btn--danger', onclick: () => { url = ''; markDirty(); draw(); } }, 'Remove') : null,
          ].filter(Boolean));
        };
        async function choose() {
          const [file] = await pickFiles(isImg ? 'image/*' : f.accept, false);
          if (!file) return;
          if (f.landscape) {
            try {
              const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
              const ratio = bmp.width / bmp.height; bmp.close?.();
              if (ratio < 1.3) { toast(`Cover must be landscape (wider than tall). This one is ${ratio < 1 ? 'portrait' : 'almost square'}. Use 1600 × 900 px.`, true); return; }
            } catch {}
          }
          preview.querySelector('.btn').textContent = 'Uploading…';
          try { url = await upload(file, ctx.nameHint()); markDirty(); } catch (e) { toast(e.message, true); }
          draw();
        }
        draw();
        get = () => url;
        el = wrap(label(), preview);
        break;
      }
      case 'photos': {
        el = photosWidget(f, value, ctx, wrap, label);
        get = el._get;
        extraCheck = el._check;
        break;
      }
    }
    const check = () => {
      const v = get();
      let msg = '';
      if (f.required && (v === '' || v == null || (Array.isArray(v) && !v.length))) msg = 'Required';
      else if (f.pattern && v && !f.pattern.test(v)) msg = f.patternMsg;
      else msg = extraCheck();
      err.hidden = !msg;
      err.textContent = msg;
      el.classList.toggle('invalid', !!msg);
      return msg;
    };
    return { f, el, get, check };
  }

  function photosWidget(f, value, ctx, wrap, label) {
    const grid = h('div', { class: 'photos' });
    let items = (Array.isArray(value) ? value : []).filter((i) => i && i.src).map((i) => ({ ...i }));
    let busy = 0, dragFrom = null;

    const move = (from, to) => { if (to < 0 || to >= items.length) return; const [x] = items.splice(from, 1); items.splice(to, 0, x); markDirty(); draw(); };

    function tile(item, i) {
      const alt = h('textarea', { placeholder: 'Describe this photo, e.g. "Front view of the plot with road access"', rows: 2, oninput: () => { item.alt = alt.value; markDirty(); } });
      alt.value = item.alt || '';
      const t = h('div', { class: 'ph', draggable: !item.uploading },
        h('div', { class: 'ph__img', style: item.src ? `background-image:url("${encodeURI(item.src)}")` : '' },
          i === 0 && !item.uploading ? h('span', { class: 'ph__cover' }, 'First') : null,
          item.uploading ? h('div', { class: 'ph__busy' }, 'Uploading…') : h('div', { class: 'ph__ctl' },
            h('button', { type: 'button', class: 'icon-btn', title: 'Move left', 'aria-label': 'Move left', disabled: i === 0, onclick: () => move(i, i - 1) }, '←'),
            h('button', { type: 'button', class: 'icon-btn', title: 'Move right', 'aria-label': 'Move right', disabled: i === items.length - 1, onclick: () => move(i, i + 1) }, '→'),
            h('button', { type: 'button', class: 'icon-btn', title: 'Remove photo', 'aria-label': 'Remove photo', onclick: () => { if (confirm('Remove this photo from the listing?')) { items.splice(i, 1); markDirty(); draw(); } } }, '✕'))),
        item.uploading ? null : alt);
      t.addEventListener('dragstart', (e) => { dragFrom = i; t.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; });
      t.addEventListener('dragend', () => { t.classList.remove('dragging'); dragFrom = null; });
      t.addEventListener('dragover', (e) => { if (dragFrom != null) { e.preventDefault(); t.classList.add('over'); } });
      t.addEventListener('dragleave', () => t.classList.remove('over'));
      t.addEventListener('drop', (e) => { e.preventDefault(); t.classList.remove('over'); if (dragFrom != null && dragFrom !== i) move(dragFrom, i); });
      return t;
    }

    async function add(files) {
      files = files.filter((x) => /^image\//.test(x.type));
      if (!files.length) return;
      const pending = files.map((file) => {
        const it = { src: URL.createObjectURL(file), alt: '', uploading: true };
        items.push(it);
        return [file, it];
      });
      busy += pending.length;
      draw();
      for (const [file, it] of pending) {
        try {
          const url = await upload(file, ctx.nameHint());
          URL.revokeObjectURL(it.src);
          it.src = url;
          delete it.uploading;
          markDirty();
        } catch (e) {
          items = items.filter((x) => x !== it);
          toast(`${file.name}: ${e.message}`, true);
        }
        busy--;
        draw();
      }
    }

    const drop = h('div', { class: 'drop', tabIndex: 0, role: 'button', onclick: async () => add(await pickFiles('image/*', true)), onkeydown: async (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); add(await pickFiles('image/*', true)); } } },
      h('div', null, h('strong', null, '+ Add photos'), 'Tap to choose, or drop photos here. Big phone photos are shrunk automatically.'));
    drop.addEventListener('dragover', (e) => { if (dragFrom == null) { e.preventDefault(); drop.classList.add('over'); } });
    drop.addEventListener('dragleave', () => drop.classList.remove('over'));
    drop.addEventListener('drop', (e) => { if (dragFrom != null) return; e.preventDefault(); drop.classList.remove('over'); add([...e.dataTransfer.files]); });

    function draw() { grid.replaceChildren(...items.map(tile), drop); }
    draw();

    const el = wrap(grid);
    el._get = () => items.filter((i) => !i.uploading).map((i) => ({ src: i.src, alt: (i.alt || '').trim() }));
    el._check = () => (busy ? 'Wait for photos to finish uploading' : items.some((i) => !i.uploading && !(i.alt || '').trim()) ? 'Add a short description to every photo' : '');
    return el;
  }

  // ───────────────────────── Views ─────────────────────────
  function topbar(active) {
    const tab = (href, text, key) => h('a', { href, 'aria-current': active === key ? 'page' : null }, text);
    return h('header', { class: 'bar' }, h('div', { class: 'bar__in' },
      h('a', { href: '#/properties', 'aria-label': 'Admin home' }, h('img', { class: 'bar__logo', src: '/brand/logo-dark.webp', alt: 'V Hunt Properties' })),
      h('nav', { class: 'bar__nav' }, tab('#/properties', 'Properties', 'properties'), tab('#/locations', 'Locations', 'locations'), tab('#/settings', 'Site settings', 'settings'), h('a', { href: '/', target: '_blank', rel: 'noopener' }, 'View site ↗')),
      h('button', { class: 'bar__out', onclick: async () => { if (state.dirty && !confirm('Discard unsaved changes and sign out?')) return; state.dirty = false; await api('/api/admin/session', { method: 'DELETE' }).catch(() => {}); renderLogin(); } }, 'Sign out')));
  }

  function renderLogin(message) {
    state.content = null;
    const em = h('input', { type: 'email', id: 'em', autocomplete: 'username', required: true, value: localStorage.getItem('vh_admin_email') || '' });
    const pw = h('input', { type: 'password', id: 'pw', autocomplete: 'current-password', required: true });
    const err = h('div', { class: 'err', hidden: !message }, message || '');
    const btn = h('button', { class: 'btn btn--primary', type: 'submit' }, 'Sign in');
    const form = h('form', { onsubmit: async (e) => {
      e.preventDefault();
      btn.disabled = true; btn.textContent = 'Signing in…'; err.hidden = true;
      try {
        await api('/api/admin/session', { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ email: em.value, password: pw.value }) });
        try { localStorage.setItem('vh_admin_email', em.value.trim()); } catch {}
        await load();
        route();
      } catch (ex) { err.textContent = ex.message; err.hidden = false; btn.disabled = false; btn.textContent = 'Sign in'; pw.select(); }
    } },
      h('img', { src: '/brand/logo.webp', alt: 'V Hunt Properties' }),
      h('h1', null, 'Admin sign in'),
      h('div', { class: 'field' }, h('label', { for: 'em' }, 'Email'), em),
      h('div', { class: 'field' }, h('label', { for: 'pw' }, 'Password'), pw), err, btn);
    app.replaceChildren(h('div', { class: 'login' }, form));
    (em.value ? pw : em).focus();
  }

  async function load() {
    state.content = await api('/api/admin/content');
  }

  function cover(p) { return p.data.cover || (p.data.images || []).find((i) => i && i.src)?.src; }

  function renderProperties() {
    const all = [...state.content.properties].sort((a, b) => String(b.data.listedAt).localeCompare(String(a.data.listedAt)));
    const FILTERS = [['all', 'All'], ['land', 'Land'], ['house', 'Houses'], ['available', 'Available'], ['sold', 'Sold'], ['draft', 'Drafts']];
    const gridEl = h('div', { class: 'grid' });
    const search = h('input', { type: 'search', placeholder: 'Search by title, ID or area…', value: state.q, oninput: () => { state.q = search.value; draw(); } });
    const chips = FILTERS.map(([k, t]) => h('button', { type: 'button', class: 'chip', 'aria-pressed': String(state.filter === k), onclick: () => { state.filter = k; chips.forEach((c, i) => c.setAttribute('aria-pressed', String(FILTERS[i][0] === k))); draw(); } }, t));

    function draw() {
      const q = state.q.trim().toLowerCase();
      const list = all.filter(({ data: d }) => {
        const f = state.filter;
        if (f === 'land' || f === 'house') { if (d.category !== f) return false; }
        else if (f === 'draft') { if (!d.draft) return false; }
        else if (f !== 'all' && d.availability !== f) return false;
        return !q || [d.title, d.id, d.locality, d.location].join(' ').toLowerCase().includes(q);
      });
      gridEl.replaceChildren(...(list.length ? list.map((p) => {
        const d = p.data, img = cover(p);
        return h('a', { class: 'card', href: `#/properties/${p.slug}` },
          h('div', { class: 'card__img', style: img ? `background-image:url("${encodeURI(img)}")` : '' }, img ? null : 'No photos yet'),
          h('div', { class: 'card__body' },
            h('div', { class: 'card__meta' }, d.id, h('span', { class: `badge badge--${d.availability}` }, d.availability), d.draft ? h('span', { class: 'badge badge--draft' }, 'Draft') : null, d.featured ? h('span', { class: 'badge' }, 'Homepage') : null),
            h('div', { class: 'card__title' }, d.title || '(untitled)'),
            h('div', { class: 'card__meta' }, [d.locality, d.priceTotal ? inr(d.priceTotal) : d.pricePerCent ? inr(d.pricePerCent) + '/cent' : ''].filter(Boolean).join(' · '))));
      }) : [h('div', { class: 'empty', style: 'grid-column:1/-1' }, all.length ? 'No properties match.' : 'No properties yet. Add your first one.')]));
    }
    draw();
    app.replaceChildren(topbar('properties'), h('main', null,
      h('div', { class: 'head' }, h('div', null, h('h1', null, 'Properties'), h('p', { class: 'sub' }, `${all.length} listing${all.length === 1 ? '' : 's'} · changes go live in a few seconds`)), h('a', { class: 'btn btn--primary', href: '#/properties/new' }, '+ New property')),
      h('div', { class: 'tools' }, search, ...chips), gridEl));
  }

  function renderLocations() {
    const all = [...state.content.locations].sort((a, b) => (a.data.order ?? 99) - (b.data.order ?? 99));
    const count = (slug) => state.content.properties.filter((p) => p.data.location === slug).length;
    app.replaceChildren(topbar('locations'), h('main', null,
      h('div', { class: 'head' }, h('div', null, h('h1', null, 'Locations'), h('p', { class: 'sub' }, 'Each location has its own page on the site.')), h('a', { class: 'btn btn--primary', href: '#/locations/new' }, '+ New location')),
      h('div', { class: 'grid' }, all.length ? all.map((l) => h('a', { class: 'card', href: `#/locations/${l.slug}` },
        h('div', { class: 'card__img', style: l.data.image ? `background-image:url("${encodeURI(l.data.image)}")` : '' }, l.data.image ? null : 'No photo yet'),
        h('div', { class: 'card__body' }, h('div', { class: 'card__title' }, l.data.name), h('div', { class: 'card__meta' }, `${count(l.slug)} propert${count(l.slug) === 1 ? 'y' : 'ies'} · order ${l.data.order ?? '–'}`)))) : h('div', { class: 'empty' }, 'No locations yet.'))));
  }

  // Generic editor for one document.
  function renderEditor({ collection, slug, fields, title, backHref, backText, viewPath, isNew, nameField }) {
    const existing = isNew ? null : (collection === 'settings' ? state.content.settings.find((s) => s.slug === 'site') : state.content[collection].find((d) => d.slug === slug));
    if (!isNew && !existing && collection !== 'settings') { toast('That item no longer exists', true); location.hash = backHref; return; }
    const data = structuredClone(existing?.data || {});
    const ctx = { content: state.content, nameHint: () => slugify(widgets.find((w) => w.f.name === nameField)?.get() || slug || collection) };
    const widgets = [];
    const sections = [];
    let cur;
    for (const f of fields) {
      if (f.section) { cur = h('div', { class: 'cols' }); sections.push(h('section', { class: 'sec' }, h('h2', null, f.section), cur)); continue; }
      const w = widget(f, getPath(data, f.name), ctx);
      widgets.push(w);
      cur.append(w.el);
    }

    state.dirty = false;
    const status = h('span', { class: 'savebar__status' }, existing?.updatedAt ? `Last saved ${new Date(existing.updatedAt.replace(' ', 'T') + 'Z').toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })}` : isNew ? 'Not saved yet' : '');
    const saveBtn = h('button', { class: 'btn btn--primary', type: 'button', onclick: save }, isNew ? 'Publish' : 'Save changes');
    const viewBtn = !isNew && viewPath ? h('a', { class: 'btn', href: viewPath, target: '_blank', rel: 'noopener' }, 'View on site ↗') : null;
    const delBtn = !isNew && collection !== 'settings' ? h('button', { class: 'btn btn--danger', type: 'button', onclick: del }, 'Delete') : null;

    async function save() {
      const bad = widgets.map((w) => w.check()).filter(Boolean);
      if (bad.length) { toast('Please fix the highlighted fields', true); document.querySelector('.invalid')?.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
      const out = structuredClone(data);
      for (const w of widgets) setPath(out, w.f.name, w.get());
      let target = slug;
      if (isNew) {
        target = slugify(out[nameField]);
        if (!target) { toast('Add a title first', true); return; }
      }
      saveBtn.disabled = true; saveBtn.textContent = 'Saving…';
      try {
        await api(`/api/admin/doc?collection=${collection}&slug=${encodeURIComponent(target)}`, { method: 'PUT', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ data: out, create: isNew }) });
        state.dirty = false;
        await load();
        toast(isNew ? 'Published. It is live on the site now.' : 'Saved. The site is updated.');
        if (isNew) location.hash = `${backHref}/${target}`;
        else route();
      } catch (e) {
        if (e.message !== 'signed out') toast(e.message, true);
        saveBtn.disabled = false; saveBtn.textContent = isNew ? 'Publish' : 'Save changes';
      }
    }

    async function del() {
      if (!confirm(`Delete "${data[nameField] || slug}" from the website? This can't be undone.\n\nTip: to keep it but hide it, use "Hide from website (draft)" or set it to Sold.`)) return;
      try {
        await api(`/api/admin/doc?collection=${collection}&slug=${encodeURIComponent(slug)}`, { method: 'DELETE' });
        state.dirty = false;
        await load();
        toast('Deleted');
        location.hash = backHref;
      } catch (e) { if (e.message !== 'signed out') toast(e.message, true); }
    }

    app.replaceChildren(topbar(collection), h('main', null,
      backHref !== null ? h('a', { class: 'back', href: backHref }, '← ' + backText) : null,
      h('div', { class: 'head' }, h('div', null, h('h1', null, title), !isNew && collection !== 'settings' ? h('p', { class: 'sub' }, `Web address: ${viewPath}`) : null)),
      h('form', { onsubmit: (e) => { e.preventDefault(); save(); }, novalidate: true }, ...sections)),
      h('div', { class: 'savebar' }, h('div', { class: 'savebar__in' }, status, delBtn, viewBtn, saveBtn)));
    window.scrollTo(0, 0);
  }

  // ───────────────────────── Router ─────────────────────────
  let lastHash = location.hash;
  function route() {
    if (!state.content) return;
    const [, section = 'properties', slug] = (location.hash || '#/properties').split('/');
    lastHash = location.hash;
    if (section === 'properties' && !slug) return renderProperties();
    if (section === 'locations' && !slug) return renderLocations();
    if (section === 'settings') return renderEditor({ collection: 'settings', slug: 'site', fields: SETTINGS_FIELDS, title: 'Site settings', backHref: null, nameField: 'name', viewPath: '/' });
    if (section === 'properties') {
      const isNew = slug === 'new';
      const p = state.content.properties.find((x) => x.slug === slug);
      return renderEditor({ collection: 'properties', slug: isNew ? null : slug, fields: PROPERTY_FIELDS, title: isNew ? 'New property' : p?.data.title || 'Property', backHref: '#/properties', backText: 'All properties', viewPath: `/properties/${slug}`, isNew, nameField: 'title' });
    }
    if (section === 'locations') {
      const isNew = slug === 'new';
      const l = state.content.locations.find((x) => x.slug === slug);
      return renderEditor({ collection: 'locations', slug: isNew ? null : slug, fields: LOCATION_FIELDS, title: isNew ? 'New location' : l?.data.name || 'Location', backHref: '#/locations', backText: 'All locations', viewPath: `/locations/${slug}`, isNew, nameField: 'name' });
    }
    location.hash = '#/properties';
  }
  window.addEventListener('hashchange', () => {
    if (state.dirty && !confirm('You have unsaved changes. Leave without saving?')) { history.replaceState(null, '', lastHash); return; }
    state.dirty = false;
    route();
  });

  // ───────────────────────── Start ─────────────────────────
  (async () => {
    try {
      const s = await api('/api/admin/session');
      if (!s.configured) return renderLogin('Admin sign-in is not set up yet. Add ADMIN_PASSWORD_HASH and SESSION_SECRET in app/config.php (see README-PHP.md).');
      if (!s.signedIn) return renderLogin();
      await load();
      route();
    } catch (e) {
      if (e.message !== 'signed out') app.replaceChildren(h('p', { class: 'boot' }, 'Could not load the admin panel: ' + e.message));
    }
  })();
})();
