/* =====================================================================
   assets/js/builder.js  -  LOGIKA PC BUILDER (dipakai builder.php)

   Alur: user klik "Pilih" -> modal terbuka -> data produk diambil dari
   api/products.php?category=<slot> -> user memilih -> state disimpan di
   localStorage -> ringkasan & cek kompatibilitas dihitung ulang.

   BAGIAN
State (data pilihan user)
Aturan kompatibilitas   <-- UBAH ATURAN DI SINI
Tampilan slot & ringkasan
Modal pilih part
Tombol aksi
   ===================================================================== */
(function () {
  'use strict';

  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const BASE = (document.querySelector('meta[name="base-url"]') || {}).content || '';
  const rupiah = window.rkRupiah;
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* STATE */
  const STORE_KEY = 'rk_build';
  const slotRows = {};                       // slug -> elemen baris slot
  $$('.rk-slot').forEach((row) => { slotRows[row.dataset.slot] = row; });
  const SLOT_KEYS = Object.keys(slotRows);

  let state = {};                            // { processor: {produk}, motherboard: {produk}, ... }
  try { state = JSON.parse(localStorage.getItem(STORE_KEY)) || {}; } catch (e) { state = {}; }

  // Jika dibuka dengan ?parts=..., pakai part tersebut (menggantikan pilihan lama)
  if (Array.isArray(window.RK_PRELOAD) && window.RK_PRELOAD.length) {
    state = {};
    window.RK_PRELOAD.forEach((p) => { state[p.cat] = p; });
    history.replaceState(null, '', location.pathname);
  }
  Object.keys(state).forEach((k) => { if (!SLOT_KEYS.includes(k)) delete state[k]; });

  function save() { try { localStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (e) { /* abaikan */ } }

/* ATURAN KOMPATIBILITAS */
  const OVERHEAD_WATT = 100;   // perkiraan daya motherboard, RAM, SSD, kipas
  const PSU_HEADROOM  = 1.3;   // PSU disarankan 30% di atas kebutuhan

  function neededWatt(s) {
    const cpu = s.processor, gpu = s.vga;
    if (!cpu && !gpu) return 0;
    return (cpu ? cpu.tdp || 0 : 0) + (gpu ? gpu.tdp || 0 : 0) + OVERHEAD_WATT;
  }
  const recommendedWatt = (s) => Math.ceil((neededWatt(s) * PSU_HEADROOM) / 50) * 50;

/* 
Hitung semua temuan kompatibilitas dari sebuah susunan part.
Tiap temuan: { level: danger|warning|success|info, text, slots: [slot yang terlibat] }
Ingin menambah aturan baru (mis. ukuran casing)? Tambahkan push() baru di fungsi ini.
*/
  function findIssues(s) {
    const out = [];
    const cpu = s.processor, mb = s.motherboard, ram = s.ram, gpu = s.vga, psu = s.psu;

    if (cpu && mb && cpu.socket && mb.socket) {
      if (cpu.socket !== mb.socket) out.push({ level: 'danger', slots: ['processor', 'motherboard'], text: 'Socket processor (' + cpu.socket + ') tidak cocok dengan motherboard (' + mb.socket + ').' });
      else out.push({ level: 'success', slots: [], text: 'Socket processor dan motherboard cocok (' + cpu.socket + ').' });
    }
    if (mb && ram && mb.ram_type && ram.ram_type) {
      if (mb.ram_type !== ram.ram_type) out.push({ level: 'danger', slots: ['motherboard', 'ram'], text: 'Motherboard memakai ' + mb.ram_type + ', sedangkan RAM yang dipilih ' + ram.ram_type + '.' });
      else out.push({ level: 'success', slots: [], text: 'Tipe RAM cocok (' + ram.ram_type + ').' });
    }
    if (psu && psu.wattage && (cpu || gpu)) {
      const need = neededWatt(s), rec = recommendedWatt(s);
      if (psu.wattage < need) out.push({ level: 'danger', slots: ['psu', 'processor', 'vga'], text: 'Daya PSU (' + psu.wattage + ' W) kurang. Kebutuhan sistem sekitar ' + need + ' W.' });
      else if (psu.wattage < rec) out.push({ level: 'warning', slots: [], text: 'Daya PSU cukup tapi pas-pasan. Disarankan minimal ' + rec + ' W.' });
      else out.push({ level: 'success', slots: [], text: 'Daya PSU mencukupi (' + psu.wattage + ' W untuk kebutuhan ± ' + need + ' W).' });
    }
    if (cpu && !gpu) out.push({ level: 'info', slots: [], text: 'Belum ada VGA. Pastikan processor punya grafis bawaan (iGPU); seri berakhiran F tidak punya.' });
    return out;
  }

/* Apakah `product` boleh dipasang di `slot` bersama pilihan lain yang sudah ada? */
  function checkCandidate(slot, product) {
    if (product.stock <= 0) return { ok: false, reason: 'Stok habis' };
    const test = Object.assign({}, state);
    test[slot] = product;
    const bad = findIssues(test).find((i) => i.level === 'danger' && i.slots.includes(slot));
    return bad ? { ok: false, reason: bad.text } : { ok: true, reason: '' };
  }

/* TAMPILAN SLOT & RINGKASAN */
  function chipsFor(p) {
    const c = [];
    if (p.socket) c.push(p.socket);
    if (p.ram_type) c.push(p.ram_type);
    if (p.wattage) c.push(p.wattage + ' W');
    if (p.tdp) c.push('TDP ' + p.tdp + ' W');
    return c;
  }

  function thumbHtml(p) {
    return p.image ? '<img src="' + esc(p.image) + '" alt="">' : '<i class="bi ' + esc(p.icon) + '"></i>';
  }

  function renderSlots(conflictSlots) {
    SLOT_KEYS.forEach((key) => {
      const row = slotRows[key];
      const p = state[key];
      const nameEl = $('.rk-slot__name', row);
      const metaEl = $('.rk-slot__meta', row);
      const iconEl = $('.rk-slot__icon', row);
      const pickBtn = $('.js-pick', row);
      row.classList.toggle('is-filled', !!p);
      row.classList.toggle('is-conflict', !!p && conflictSlots.has(key));
      if (p) {
        iconEl.innerHTML = thumbHtml(p);
        nameEl.classList.remove('rk-slot__empty');
        nameEl.innerHTML = '<a href="' + esc(p.url) + '" class="text-reset text-decoration-none" target="_blank" rel="noopener">' + esc(p.name) + '</a>';
        metaEl.innerHTML = '<b class="text-white">' + rupiah(p.price) + '</b>' + (chipsFor(p).length ? ' &middot; ' + esc(chipsFor(p).join(' · ')) : '');
        pickBtn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Ganti';
        pickBtn.classList.replace('btn-primary', 'btn-outline-light');
      } else {
        iconEl.innerHTML = '<i class="bi ' + esc(row.dataset.icon) + '"></i>';
        nameEl.classList.add('rk-slot__empty');
        nameEl.textContent = 'Belum dipilih';
        metaEl.textContent = '';
        pickBtn.innerHTML = '<i class="bi bi-plus-lg me-1"></i>Pilih';
        pickBtn.classList.replace('btn-outline-light', 'btn-primary');
      }
      $('.js-clear', row).classList.toggle('d-none', !p);
    });
  }

  function renderSummary() {
    const issues = findIssues(state);
    const conflicts = new Set();
    issues.filter((i) => i.level === 'danger').forEach((i) => i.slots.forEach((s) => { if (state[s]) conflicts.add(s); }));
    renderSlots(conflicts);

    const chosen = SLOT_KEYS.filter((k) => state[k]);
    const total = chosen.reduce((sum, k) => sum + state[k].price, 0);
    const required = SLOT_KEYS.filter((k) => slotRows[k].dataset.required === '1');
    const done = required.filter((k) => state[k]).length;

    $('#bTotal').textContent = rupiah(total);
    $('#bCount').textContent = chosen.length;
    $('#bProgress').style.width = (required.length ? (done / required.length) * 100 : 0) + '%';
    $('#bProgressText').textContent = done + '/' + required.length;
    $('#addAll').disabled = chosen.length === 0;

    const need = neededWatt(state);
    $('#bWatt').textContent = need ? 'estimasi daya ± ' + need + ' W' : 'estimasi daya belum tersedia';

    const missing = required.filter((k) => !state[k]).map((k) => slotRows[k].dataset.label);
    let html = '';
    const order = { danger: 0, warning: 1, info: 2, success: 3 };
    const icon = { danger: 'bi-x-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill', success: 'bi-check-circle-fill' };
    issues.sort((a, b) => order[a.level] - order[b.level]).forEach((i) => {
      html += '<div class="rk-compat rk-compat--' + i.level + '"><i class="bi ' + icon[i.level] + '"></i><span>' + esc(i.text) + '</span></div>';
    });
    if (missing.length && chosen.length) {
      html += '<div class="rk-compat rk-compat--info"><i class="bi bi-list-check"></i><span>Belum dipilih: ' + esc(missing.join(', ')) + '.</span></div>';
    }
    $('#bIssues').innerHTML = html;
  }

/* MODAL PILIH PART */
  const modalEl = $('#pickerModal');
  const modal = new bootstrap.Modal(modalEl);
  const listEl = $('#pickerList');
  const cache = {};            // slug -> daftar produk (diambil sekali per slot)
  let currentSlot = null;
  let currentList = [];

  function skeletonRows(n) {
    let h = '';
    for (let i = 0; i < n; i++) {
      h += '<div class="rk-pick" aria-hidden="true"><div class="rk-pick__img rk-skeleton"></div><div class="rk-pick__main">' +
        '<div class="rk-skeleton rk-skeleton--line w-75 mb-2"></div><div class="rk-skeleton rk-skeleton--line w-25"></div></div>' +
        '<div class="rk-skeleton rk-skeleton--line" style="width:90px"></div></div>';
    }
    return h;
  }

  async function loadProducts(slot) {
    if (cache[slot]) return cache[slot];
    const res = await fetch(BASE + '/api/products.php?category=' + encodeURIComponent(slot));
    const json = await res.json();
    cache[slot] = json.products || [];
    return cache[slot];
  }

  function renderList() {
    const term = $('#pickerSearch').value.trim().toLowerCase();
    const onlyOk = $('#onlyCompat').checked;
    let html = '';
    let shown = 0;
    currentList.forEach((p) => {
      if (term && !(p.name + ' ' + p.brand).toLowerCase().includes(term)) return;
      const chk = checkCandidate(currentSlot, p);
      if (onlyOk && !chk.ok) return;
      shown++;
      const selected = state[currentSlot] && state[currentSlot].id === p.id;
      html += '<button type="button" class="rk-pick" data-id="' + p.id + '"' + (chk.ok ? '' : ' disabled') + '>' +
        '<div class="rk-pick__img">' + thumbHtml(p) + '</div>' +
        '<div class="rk-pick__main"><div class="fw-semibold text-truncate">' + esc(p.name) + (selected ? ' <span class="badge text-bg-primary ms-1">Dipilih</span>' : '') + '</div>' +
        '<div class="small text-body-secondary">' + esc(p.brand) + (chipsFor(p).length ? ' &middot; ' + esc(chipsFor(p).join(' · ')) : '') + '</div>' +
        (chk.ok ? '' : '<div class="small text-danger"><i class="bi bi-slash-circle me-1"></i>' + esc(chk.reason) + '</div>') + '</div>' +
        '<div class="text-end text-nowrap">' + (p.old_fmt ? '<div class="rk-price-old">' + esc(p.old_fmt) + '</div>' : '') +
        '<div class="rk-price" style="font-size:.95rem">' + esc(p.price_fmt) + '</div></div></button>';
    });
    listEl.innerHTML = shown ? html : '<div class="p-5 text-center text-body-secondary"><i class="bi bi-search fs-1 d-block mb-2"></i>Tidak ada part yang cocok dengan pilihanmu.<br>Matikan "Hanya yang cocok" untuk melihat semuanya.</div>';
  }

  async function openPicker(slot) {
    currentSlot = slot;
    $('#pickerTitle').textContent = 'Pilih ' + slotRows[slot].dataset.label;
    $('#pickerSearch').value = '';
    listEl.innerHTML = skeletonRows(6);          // skeleton selama data diambil
    modal.show();
    try {
      currentList = await loadProducts(slot);
      renderList();
    } catch (err) {
      listEl.innerHTML = '<div class="p-4 text-center text-danger">Gagal memuat produk. Coba lagi.</div>';
    }
  }

  listEl.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.rk-pick[data-id]');
    if (!btn || btn.disabled) return;
    const p = currentList.find((x) => String(x.id) === btn.dataset.id);
    if (!p) return;
    state[currentSlot] = p;
    save();
    modal.hide();
    renderSummary();
    window.rkToast(p.name + ' dipilih.', 'success');
  });
  $('#pickerSearch').addEventListener('input', renderList);
  $('#onlyCompat').addEventListener('change', renderList);

/* TOMBOL AKSI */
  $$('.js-pick').forEach((b) => b.addEventListener('click', () => openPicker(b.closest('.rk-slot').dataset.slot)));
  $$('.js-clear').forEach((b) => b.addEventListener('click', () => {
    delete state[b.closest('.rk-slot').dataset.slot];
    save();
    renderSummary();
  }));

  $('#resetBuild').addEventListener('click', () => {
    if (!Object.keys(state).length || confirm('Kosongkan semua pilihan part?')) {
      state = {};
      save();
      renderSummary();
    }
  });

  $('#addAll').addEventListener('click', async (ev) => {
    const btn = ev.currentTarget;
    const hasDanger = findIssues(state).some((i) => i.level === 'danger');
    if (hasDanger && !confirm('Ada part yang tidak cocok satu sama lain. Tetap tambahkan ke keranjang?')) return;
    const ids = SLOT_KEYS.filter((k) => state[k]).map((k) => state[k].id);
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menambahkan...';
    const res = await window.rkCartApi({ action: 'add_many', ids });
    btn.disabled = false;
    btn.innerHTML = original;
    if (res.ok) {
      window.rkSetCartBadge(res.count);
      window.rkToast(res.msg, 'success');
      setTimeout(() => { window.location.href = BASE + '/cart.php'; }, 800);
    } else {
      window.rkToast(res.msg || 'Gagal menambahkan.', 'danger');
    }
  });

  renderSummary();
})();
