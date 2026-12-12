(function () {
  const base = (window.DJT && window.DJT.base) || '/';

  function qs(sel, root) { return (root || document).querySelector(sel); }
  function qsa(sel, root) { return Array.from((root || document).querySelectorAll(sel)); }

  async function post(path, data) {
    const body = new FormData();
    Object.entries(data || {}).forEach(([k, v]) => body.append(k, v));
    const res = await fetch(base.replace(/\/?$/, '/') + path.replace(/^\//, ''), {
      method: 'POST',
      body,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok || json.ok === false) {
      throw new Error(json.error || 'Request failed');
    }
    return json;
  }

  function setCartCount(n) {
    qsa('[data-cart-count]').forEach((el) => { el.textContent = String(n); });
    if (window.DJT) window.DJT.cartCount = n;
  }

  function openDrawer(html) {
    const drawer = qs('[data-cart-drawer]');
    if (!drawer) return;
    qs('[data-cart-drawer-body]', drawer).innerHTML = html || '<p>Added to cart.</p>';
    drawer.hidden = false;
  }

  function lineNoteRequired() {
    return document.body.getAttribute('data-line-note-required') === '1';
  }

  function riverReadyPicker() {
    return document.body.getAttribute('data-river-ready-picker') === '1';
  }

  function isRiverReadyWalleye15Style(style) {
    return /walleye\s*1\.5/i.test(String(style ?? ''));
  }

  function riverReadyWeightNote() {
    const styleBtn = qs('[data-rr-jig-style] [aria-checked="true"]');
    const style = styleBtn ? styleBtn.getAttribute('data-rr-value') : '';
    if (isRiverReadyWalleye15Style(style)) {
      return '1.5 oz';
    }
    const wtEl = qs('[data-rr-weight] [aria-checked="true"]');
    if (!wtEl) return '';
    return (wtEl.getAttribute('data-rr-note') || wtEl.getAttribute('data-rr-value') || '').trim();
  }

  function riverReadySelectionsComplete() {
    const boxBtn = qs('[data-rr-box-size] [aria-checked="true"]');
    const styleBtn = qs('[data-rr-jig-style] [aria-checked="true"]');
    if (!boxBtn || !styleBtn) return false;
    if (isRiverReadyWalleye15Style(styleBtn.getAttribute('data-rr-value'))) return true;
    return !!qs('[data-rr-weight] [aria-checked="true"]');
  }

  function setLineNoteEnabled(enabled) {
    const note = qs('[data-line-note]');
    const wrap = qs('[data-line-note-wrap]');
    const hint = qs('[data-line-note-hint]');
    if (!note && !wrap) return;

    const wasHidden = wrap ? wrap.hasAttribute('hidden') : true;
    if (wrap) {
      wrap.classList.toggle('is-enabled', !!enabled);
      if (enabled) wrap.removeAttribute('hidden');
      else wrap.setAttribute('hidden', '');
    }
    if (hint) hint.hidden = !!enabled;

    if (note) {
      if (enabled) {
        note.removeAttribute('disabled');
        note.disabled = false;
        note.setAttribute('aria-disabled', 'false');
        if (wasHidden) {
          try {
            wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          } catch (_) {}
          // Defer focus so layout can settle after un-hiding.
          setTimeout(() => {
            try { note.focus({ preventScroll: true }); } catch (_) { try { note.focus(); } catch (__) {} }
          }, 50);
        }
      } else {
        note.disabled = true;
        note.setAttribute('disabled', '');
        note.setAttribute('aria-disabled', 'true');
      }
    }
  }

  function showLineNoteError(msg) {
    const err = qs('[data-line-note-error]');
    if (!err) {
      if (msg) alert(msg);
      return;
    }
    if (!msg) {
      err.hidden = true;
      err.textContent = '';
      return;
    }
    err.hidden = false;
    err.textContent = msg;
  }

  document.addEventListener('click', async (e) => {
    const addBtn = e.target.closest('[data-add-to-cart]');
    if (addBtn) {
      e.preventDefault();
      const variationId = addBtn.getAttribute('data-variation-id') || qs('[name="variation_id"]')?.value;
      const qty = qs('[name="qty"]')?.value || addBtn.getAttribute('data-qty') || '1';
      if (!variationId) {
        if (riverReadyPicker()) {
          showLineNoteError('Choose box size, jig style, and weight before adding to cart.');
        }
        return;
      }

      let lineNote = '';
      if (lineNoteRequired()) {
        if (riverReadyPicker() && !riverReadySelectionsComplete()) {
          showLineNoteError('Choose box size, jig style, and weight before adding to cart.');
          return;
        }
        const noteEl = qs('[data-line-note]');
        lineNote = (noteEl && noteEl.value ? noteEl.value : '').trim();
        if (!lineNote) {
          showLineNoteError('Please describe your color selections before adding to cart.');
          if (noteEl && !noteEl.disabled) noteEl.focus();
          return;
        }
        if (riverReadyPicker()) {
          const box = qs('[data-rr-box-size] [aria-checked="true"]').getAttribute('data-rr-value');
          const style = qs('[data-rr-jig-style] [aria-checked="true"]').getAttribute('data-rr-value');
          const wt = riverReadyWeightNote();
          lineNote = 'Box size: ' + box + '\nJig style: ' + style + '\nJig weight: ' + wt + '\n\n' + lineNote;
        }
        showLineNoteError('');
      }

      addBtn.disabled = true;
      try {
        const payload = { action: 'add', variation_id: variationId, qty };
        if (lineNote) payload.line_note = lineNote;
        const json = await post('cart/api.php', payload);
        setCartCount(json.count || 0);
        openDrawer(json.drawer_html || '<p>Added to cart.</p>');
        if (lineNoteRequired()) {
          const noteEl = qs('[data-line-note]');
          if (noteEl) noteEl.value = '';
          if (riverReadyPicker()) {
            qsa('[data-rr-box-size] [data-rr-value], [data-rr-jig-style] [data-rr-value], [data-rr-weight] [data-rr-value]').forEach((b) => {
              b.setAttribute('aria-checked', 'false');
            });
            applyVariation(null);
            document.dispatchEvent(new CustomEvent('river-ready-reset'));
          }
        }
      } catch (err) {
        if (lineNoteRequired()) {
          showLineNoteError(err.message);
        } else {
          alert(err.message);
        }
      } finally {
        addBtn.disabled = false;
      }
      return;
    }

    const wishBtn = e.target.closest('[data-wishlist-toggle]');
    if (wishBtn) {
      e.preventDefault();
      const productId = wishBtn.getAttribute('data-product-id');
      try {
        const json = await post('wishlist/api.php', { action: 'toggle', product_id: productId });
        wishBtn.setAttribute('aria-pressed', json.added ? 'true' : 'false');
        wishBtn.textContent = json.added ? 'Saved' : 'Save';
      } catch (err) {
        alert(err.message);
      }
      return;
    }

    if (e.target.closest('[data-cart-close]') || e.target.matches('[data-cart-drawer]')) {
      const drawer = qs('[data-cart-drawer]');
      if (drawer && (e.target.matches('[data-cart-drawer]') || e.target.closest('[data-cart-close]'))) {
        drawer.hidden = true;
      }
    }
  });

  function applyVariation(v) {
    const input = qs('[name="variation_id"]');
    if (input) input.value = v ? v.id : '';
    const priceEl = qs('[data-product-price]');
    if (priceEl && v) priceEl.textContent = v.price;
    const badge = qs('[data-stock-badge]');
    if (badge) {
      if (v) {
        badge.className = 'badge ' + (v.stock_class || 'in-stock');
        badge.textContent = v.stock;
      } else if (lineNoteRequired()) {
        badge.className = 'badge in-stock';
        badge.textContent = 'Select options';
      } else {
        badge.className = 'badge sold-out';
        badge.textContent = 'Unavailable';
      }
    }
    const skuEl = qs('[data-selected-sku]');
    if (skuEl) skuEl.textContent = v && v.sku ? 'SKU: ' + v.sku : '';
    const add = qs('[data-add-to-cart]');
    if (add) {
      add.setAttribute('data-variation-id', v ? v.id : '');
      add.disabled = !v || v.sold_out;
    }
    const alertInput = qs('form input[name="variation_id"]');
    if (alertInput && v) alertInput.value = v.id;
    const img = qs('[data-product-image]');
    if (img && v && v.image) {
      img.src = v.image;
    }
    if (lineNoteRequired()) {
      setLineNoteEnabled(!!v && !v.sold_out);
      if (!v) showLineNoteError('');
    }
  }

  // Legacy flat variation picker
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-variation]');
    if (!btn) return;
    qsa('[data-variation]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
    btn.setAttribute('aria-pressed', 'true');
    applyVariation({
      id: btn.getAttribute('data-variation'),
      price: btn.getAttribute('data-price'),
      stock: btn.getAttribute('data-stock'),
      stock_class: btn.getAttribute('data-stock-class'),
      sold_out: (btn.getAttribute('data-stock-class') || '') === 'sold-out'
    });
  });

  // River Ready: box size + jig style (Square SKU) + jig weight + colors.
  (function initRiverReadyPicker() {
    if (!riverReadyPicker()) return;
    const root = qs('[data-river-ready-picker-root]');
    const dataEl = qs('[data-variations-json]');
    if (!root || !dataEl) return;
    let variations = [];
    try { variations = JSON.parse(dataEl.textContent || '[]'); } catch (_) { return; }

    const state = { boxSize: '', jigStyle: '', weight: '' };

    function findVariation(boxSize, jigStyle) {
      if (!boxSize || !jigStyle) return null;
      let v = variations.find((x) => {
        const o = x.options || {};
        return o['Box Size'] === boxSize && o['Jig Style'] === jigStyle;
      });
      if (!v) {
        v = variations.find((x) => {
          if (x.sold_out) return false;
          const n = (x.name || '').toLowerCase();
          const boxOk = n.includes(boxSize.toLowerCase());
          const styleKey = jigStyle.toLowerCase();
          const styleOk = styleKey.includes('round')
            ? n.includes('round')
            : (styleKey.includes('1.5') ? n.includes('1.5') : n.includes('walleye') && !n.includes('1.5') && !n.includes('round'));
          return boxOk && styleOk;
        });
      }
      return v || null;
    }

    function weightPickerRequired() {
      return state.jigStyle !== '' && !isRiverReadyWalleye15Style(state.jigStyle);
    }

    function selectionsComplete() {
      if (!state.boxSize || !state.jigStyle) return false;
      if (isRiverReadyWalleye15Style(state.jigStyle)) return true;
      return !!state.weight;
    }

    function updateLineNotePlaceholder() {
      const noteEl = qs('[data-line-note]');
      if (!noteEl) return;
      if (!selectionsComplete()) {
        noteEl.placeholder = weightPickerRequired()
          ? 'Choose box size, jig style, and weight first…'
          : 'Choose box size and jig style first…';
      } else if (state.boxSize === 'Small') {
        noteEl.placeholder = 'List 4 colors (one per line), e.g. Fire Tiger, Purple Pearl…';
      } else {
        noteEl.placeholder = 'List 8 colors (one per line), e.g. Fire Tiger, Purple Pearl…';
      }
    }

    function refresh() {
      const skuReady = state.boxSize && state.jigStyle;
      const v = skuReady ? findVariation(state.boxSize, state.jigStyle) : null;
      const enableNote = selectionsComplete() && v && !v.sold_out;
      applyVariation(v || null);
      if (lineNoteRequired()) {
        setLineNoteEnabled(enableNote);
      }
      const add = qs('[data-add-to-cart]');
      if (add) {
        add.disabled = !enableNote;
      }
      const hint = qs('[data-line-note-hint]');
      if (hint) hint.hidden = selectionsComplete();
      const weightWrap = qs('[data-rr-weight-wrap]');
      if (weightWrap) {
        weightWrap.hidden = !(state.jigStyle && weightPickerRequired());
      }
      updateLineNotePlaceholder();
    }

    function selectInGroup(group, btn) {
      if (!btn || !group || !group.contains(btn)) return;
      const val = btn.getAttribute('data-rr-value');
      if (!val) return;
      if (group.hasAttribute('data-rr-box-size')) state.boxSize = val;
      else if (group.hasAttribute('data-rr-jig-style')) {
        state.jigStyle = val;
        if (isRiverReadyWalleye15Style(val)) {
          state.weight = '';
          qsa('[data-rr-weight] [data-rr-value]').forEach((b) => {
            b.setAttribute('aria-checked', 'false');
          });
        }
      } else state.weight = val;
      qsa('[data-rr-value]', group).forEach((b) => {
        b.setAttribute('aria-checked', b === btn ? 'true' : 'false');
      });
      refresh();
    }

    root.addEventListener('click', (e) => {
      const boxBtn = e.target.closest('[data-rr-box-size] [data-rr-value]');
      if (boxBtn) {
        e.preventDefault();
        selectInGroup(qs('[data-rr-box-size]'), boxBtn);
        return;
      }
      const styleBtn = e.target.closest('[data-rr-jig-style] [data-rr-value]');
      if (styleBtn) {
        e.preventDefault();
        selectInGroup(qs('[data-rr-jig-style]'), styleBtn);
        return;
      }
      const wtBtn = e.target.closest('[data-rr-weight] [data-rr-value]');
      if (wtBtn) {
        e.preventDefault();
        selectInGroup(qs('[data-rr-weight]'), wtBtn);
      }
    });

    document.addEventListener('river-ready-reset', () => {
      state.boxSize = '';
      state.jigStyle = '';
      state.weight = '';
      updateLineNotePlaceholder();
      const hint = qs('[data-line-note-hint]');
      if (hint) hint.hidden = false;
    });

    refresh();
  })();

  // Option-group picker (Size × Color …)
  (function initOptionPicker() {
    const picker = qs('[data-option-picker]');
    const dataEl = qs('[data-variations-json]');
    if (!picker || !dataEl) return;
    let variations = [];
    try { variations = JSON.parse(dataEl.textContent || '[]'); } catch (_) { return; }

    const groups = qsa('[data-option-group]', picker).map((g) => g.getAttribute('data-option-group'));
    const current = {};
    groups.forEach((name) => {
      const checked = qs('[data-option-name="' + CSS.escape(name) + '"][aria-checked="true"]', picker);
      if (checked) current[name] = checked.getAttribute('data-option-value');
    });

    function matches(v, sel) {
      return Object.keys(sel).every((k) => v.options[k] === sel[k]);
    }

    function refresh() {
      // Mark which values are still purchasable given the other selections
      groups.forEach((name) => {
        const others = Object.assign({}, current);
        delete others[name];
        qsa('[data-option-name="' + CSS.escape(name) + '"]', picker).forEach((btn) => {
          const val = btn.getAttribute('data-option-value');
          const candidates = variations.filter((v) => v.options[name] === val && matches(v, others));
          const available = candidates.some((v) => !v.sold_out);
          btn.classList.toggle('is-unavailable', candidates.length === 0 || !available);
          btn.setAttribute('aria-checked', current[name] === val ? 'true' : 'false');
        });
        const label = qs('[data-option-group="' + CSS.escape(name) + '"] [data-option-current]', picker);
        if (label) label.textContent = current[name] || 'Choose…';
      });

      const complete = groups.every((name) => current[name]);
      const v = complete ? variations.find((x) => matches(x, current)) : null;
      applyVariation(v || null);
    }

    // Only ignore the duplicate pointerup+click pair for the SAME option.
    // A global debounce was blocking quick picks of a second option group in Chrome.
    let lastOptionEventKey = '';
    let lastOptionEventAt = 0;
    function selectOption(btn) {
      if (!btn || !picker.contains(btn)) return;
      const name = btn.getAttribute('data-option-name');
      const value = btn.getAttribute('data-option-value');
      if (!name) return;
      const key = name + '\0' + value;
      const now = Date.now();
      if (key === lastOptionEventKey && now - lastOptionEventAt < 400) return;
      lastOptionEventKey = key;
      lastOptionEventAt = now;
      current[name] = value;
      // Keep flat option groups open; collapse classic dropdowns after a pick.
      if (!picker.classList.contains('option-groups--flat')) {
        const group = btn.closest('details.option-dropdown');
        if (group) group.open = false;
      } else {
        const group = btn.closest('details.option-dropdown');
        if (group) group.open = true;
      }
      refresh();
    }

    picker.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-option-name]');
      if (!btn) return;
      e.preventDefault();
      selectOption(btn);
    });

    // Flat groups must stay expanded (River Ready).
    if (picker.classList.contains('option-groups--flat')) {
      qsa('details.option-dropdown', picker).forEach((d) => {
        d.open = true;
        d.addEventListener('toggle', () => { d.open = true; });
      });
    }

    function previewColorImage(colorValue) {
      const img = qs('[data-product-image]');
      if (!img) return;
      const probe = Object.assign({}, current, { Color: colorValue });
      const hit = variations.find((x) => matches(x, probe) && x.image);
      if (hit && hit.image) {
        img.src = hit.image;
      }
    }

    function restoreSelectedImage() {
      const complete = groups.every((name) => current[name]);
      const v = complete ? variations.find((x) => matches(x, current)) : null;
      const img = qs('[data-product-image]');
      if (img && v && v.image) {
        img.src = v.image;
      }
    }

    const colorGroup = qs('[data-option-group="Color"]', picker);
    if (colorGroup) {
      colorGroup.addEventListener('mouseover', (e) => {
        const btn = e.target.closest('[data-option-name="Color"]');
        if (!btn || !colorGroup.contains(btn)) return;
        previewColorImage(btn.getAttribute('data-option-value'));
      });
      colorGroup.addEventListener('mouseleave', () => {
        restoreSelectedImage();
      });
      colorGroup.addEventListener('focusin', (e) => {
        const btn = e.target.closest('[data-option-name="Color"]');
        if (!btn || !colorGroup.contains(btn)) return;
        previewColorImage(btn.getAttribute('data-option-value'));
      });
      colorGroup.addEventListener('focusout', (e) => {
        if (e.relatedTarget && colorGroup.contains(e.relatedTarget)) return;
        restoreSelectedImage();
      });
    }

    refresh();
  })();

  // Products without option picker but with line-note requirement: enable when variation selected
  if (lineNoteRequired() && !qs('[data-option-picker]') && !riverReadyPicker()) {
    const vid = qs('[name="variation_id"]')?.value;
    setLineNoteEnabled(!!vid);
  }

  // Recently viewed
  const productId = document.body.getAttribute('data-product-id');
  if (productId) {
    try {
      const key = 'djt_recent';
      const list = JSON.parse(localStorage.getItem(key) || '[]').filter((id) => id !== productId);
      list.unshift(productId);
      localStorage.setItem(key, JSON.stringify(list.slice(0, 8)));
    } catch (_) {}
  }
})();
