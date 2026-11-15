/* assets/js/app.js JavaScript untuk semua halaman
   Hanya JavaScript biasa (tanpa jQuery). Tiap blok punya judul sendiri.

   Cara kerja singkat: HTML memberi "penanda" lewat class js-xxx atau data-xxx,
   lalu kode di sini mencari penanda itu. Contoh: tombol dengan class "js-add-cart"
   dan data-id="5" otomatis menambah produk 5 ke keranjang. */
(function () {
  'use strict';

/* Helper umum */
  const $  = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const meta = (name) => (document.querySelector('meta[name="' + name + '"]') || {}).content || '';
  const BASE = meta('base-url');
  const CSRF = meta('csrf-token');

/* 3500000 -> "Rp 3.500.000" (samakan dengan fungsi rupiah() di PHP) */
  function rupiah(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  window.rkRupiah = rupiah;   // dipakai juga oleh builder.js

/* Notifikasi kecil pojok kanan atas. type: success | danger | warning | info */
  function showToast(message, type) {
    const wrap = $('#toastWrap');
    if (!wrap || !window.bootstrap) return;
    const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    type = type || 'success';
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0';
    el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="d-flex"><div class="toast-body d-flex align-items-center gap-2">' +
      '<i class="bi ' + (icons[type] || icons.info) + ' text-' + type + '"></i><span></span></div>' +
      '<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
    el.querySelector('span').textContent = message;   // textContent = aman dari XSS
    wrap.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 3200 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    t.show();
  }
  window.rkToast = showToast;

/* Kirim POST ke api/cart.php. data = objek biasa; nilai array dikirim sebagai key[] */
  async function cartApi(data) {
    const body = new URLSearchParams();
    body.append('csrf', CSRF);
    Object.keys(data).forEach((k) => {
      if (Array.isArray(data[k])) data[k].forEach((v) => body.append(k + '[]', v));
      else body.append(k, data[k]);
    });
    try {
      const res = await fetch(BASE + '/api/cart.php', { method: 'POST', body, headers: { Accept: 'application/json' } });
      return await res.json();
    } catch (err) {
      return { ok: false, msg: 'Koneksi bermasalah, coba lagi.' };
    }
  }
  window.rkCartApi = cartApi;

  function setCartBadge(count) {
    const b = $('#cartBadge');
    if (!b) return;
    b.textContent = count;
    b.dataset.count = count;
  }
  window.rkSetCartBadge = setCartBadge;

/* Ubah tombol jadi "loading" lalu kembalikan setelah promise selesai. */
  async function withSpinner(btn, work) {
    const original = btn.innerHTML;
    btn.classList.add('is-loading');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Memproses...';
    try { return await work(); }
    finally { btn.classList.remove('is-loading'); btn.innerHTML = original; }
  }

/* Skeleton: hilangkan state loading */
  window.addEventListener('load', () => {
    setTimeout(() => document.documentElement.classList.remove('js-loading'), 300);
  });

/* Navbar: bayangan saat di scroll */
  const nav = $('#mainNavbar');
  if (nav) {
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

/* Tambah ke keranjang */
  // <button class="js-add-cart" data-id="5" [data-qty-input="#qtyInput"] [data-then="cart"]>
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.js-add-cart');
    if (!btn) return;
    ev.preventDefault();
    const qtyEl = btn.dataset.qtyInput ? $(btn.dataset.qtyInput) : null;
    const qty = qtyEl ? Math.max(1, parseInt(qtyEl.value, 10) || 1) : 1;
    const res = await withSpinner(btn, () => cartApi({ action: 'add', id: btn.dataset.id, qty }));
    if (res.ok) {
      setCartBadge(res.count);
      if (btn.dataset.then === 'cart') { window.location.href = BASE + '/cart.php'; return; }
    }
    showToast(res.msg || (res.ok ? 'Masuk keranjang.' : 'Gagal menambah.'), res.ok ? 'success' : 'danger');
  });

  // Tambah banyak sekaligus: <button class="js-add-bundle" data-ids="1,2,3">
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.js-add-bundle');
    if (!btn) return;
    ev.preventDefault();
    const ids = (btn.dataset.ids || '').split(',').filter(Boolean);
    const res = await withSpinner(btn, () => cartApi({ action: 'add_many', ids }));
    if (res.ok) setCartBadge(res.count);
    showToast(res.msg || 'Selesai.', res.ok ? 'success' : 'danger');
  });

/* Tombol +/- jumlah */
  // <button class="js-step" data-target="#qtyInput" data-dir="-1">
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.js-step');
    if (!b) return;
    const input = $(b.dataset.target);
    if (!input) return;
    const min = parseInt(input.min, 10) || 1;
    const max = parseInt(input.max, 10) || 999;
    const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(b.dataset.dir, 10)));
    if (String(next) !== input.value) {
      input.value = next;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });

/* Halaman keranjang: ubah jumlah & hapus */
  function refreshCartSummary(res) {
    const sub = $('#cartSubtotal');
    if (sub) sub.textContent = res.subtotal_fmt;
    const total = $('#cartTotal');
    if (total) total.textContent = res.subtotal_fmt;
    const cnt = $('#cartCountText');
    if (cnt) cnt.textContent = res.count;
    setCartBadge(res.count);
    const box = $('#shipBox');
    if (box) {
      const min = parseInt(box.dataset.min, 10) || 0;
      const left = Math.max(0, min - res.subtotal);
      $('#shipBar').style.width = Math.min(100, min ? (res.subtotal / min) * 100 : 100) + '%';
      $('#shipText').innerHTML = left > 0
        ? 'Belanja <b>' + rupiah(left) + '</b> lagi untuk <b>gratis ongkir</b>'
        : '<i class="bi bi-check-circle-fill text-success me-1"></i>Selamat, kamu dapat <b>gratis ongkir</b>!';
    }
  }

  document.addEventListener('change', async (ev) => {
    const input = ev.target.closest('.js-cart-qty');
    if (!input) return;
    const res = await cartApi({ action: 'set', id: input.dataset.id, qty: parseInt(input.value, 10) || 1 });
    if (!res.ok && res.msg) showToast(res.msg, 'danger');
    if (res.qty) input.value = res.qty;
    const line = $('[data-line="' + input.dataset.id + '"]');
    if (line && res.line_fmt) line.textContent = res.line_fmt;
    refreshCartSummary(res);
  });

  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('.js-remove-item');
    if (!btn) return;
    const res = await cartApi({ action: 'remove', id: btn.dataset.id });
    const row = $('[data-row="' + btn.dataset.id + '"]');
    if (row) row.remove();
    refreshCartSummary(res);
    showToast('Produk dihapus dari keranjang.', 'info');
    if (res.count === 0) window.location.reload();   // tampilkan keranjang kosong
  });

/* Bandingkan produk (disimpan di localStorage) */
  const CMP_KEY = 'rk_compare';
  const CMP_MAX = 4;
  const cmpGet = () => { try { return JSON.parse(localStorage.getItem(CMP_KEY)) || []; } catch (e) { return []; } };
  const cmpSet = (list) => { try { localStorage.setItem(CMP_KEY, JSON.stringify(list)); } catch (e) { /* abaikan */ } };

  function cmpRender() {
    const list = cmpGet();
    $$('.js-compare').forEach((b) => b.classList.toggle('is-active', list.includes(String(b.dataset.id))));
    const bar = $('#compareBar');
    if (!bar) return;
    $('#compareCount').textContent = list.length;
    $('#compareGo').href = BASE + '/compare.php?ids=' + list.join(',');
    bar.classList.toggle('is-visible', list.length > 0 && !$('#compareData'));
  }
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.js-compare');
    if (!b) return;
    ev.preventDefault();
    const id = String(b.dataset.id);
    let list = cmpGet();
    if (list.includes(id)) list = list.filter((x) => x !== id);
    else if (list.length >= CMP_MAX) { showToast('Maksimal ' + CMP_MAX + ' produk untuk dibandingkan.', 'warning'); return; }
    else list.push(id);
    cmpSet(list);
    cmpRender();
  });
  const cmpClear = $('#compareClear');
  if (cmpClear) cmpClear.addEventListener('click', () => { cmpSet([]); cmpRender(); });

  // Di halaman compare.php: samakan localStorage dengan isi URL
  const cmpData = $('#compareData');
  if (cmpData) {
    const ids = (cmpData.dataset.ids || '').split(',').filter(Boolean);
    if (ids.length) cmpSet(ids);
    else if (cmpGet().length) window.location.replace(BASE + '/compare.php?ids=' + cmpGet().join(','));
  }
  cmpRender();

/* Form: tampil/sembunyi password, validasi */
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.js-toggle-pass');
    if (!b) return;
    const input = $(b.dataset.target);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
  });

  // <form class="needs-validation" novalidate> -> validasi bawaan Bootstrap
  $$('.needs-validation').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (!form.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      form.classList.add('was-validated');
    });
  });

  // Cek "konfirmasi password" sama dengan password: <input data-match="#password">
  $$('input[data-match]').forEach((conf) => {
    const target = $(conf.dataset.match);
    const check = () => conf.setCustomValidity(target && conf.value !== target.value ? 'Tidak sama' : '');
    conf.addEventListener('input', check);
    if (target) target.addEventListener('input', check);
  });

/* Katalog: filter otomatis & slider harga */
  $$('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => { const f = el.form || el.closest('form'); if (f) f.submit(); });
  });
  const range = $('#priceRange');
  const maxInput = $('#priceMax');
  if (range && maxInput) {
    range.addEventListener('input', () => { maxInput.value = range.value; });
    maxInput.addEventListener('input', () => { range.value = maxInput.value || range.max; });
  }

/* Detail produk: ganti gambar utama */
  $$('.js-thumb').forEach((t) => {
    t.addEventListener('click', () => {
      const main = $('#mainImg');
      if (main) main.src = t.dataset.src;
      $$('.js-thumb').forEach((x) => x.classList.remove('active'));
      t.classList.add('active');
    });
  });

/* Checkout: hitung ongkir & total langsung */
  const co = $('#checkoutForm');
  if (co) {
    const sumShip = $('#sumShipping');
    const sumTotal = $('#sumTotal');
    const sub = parseInt(sumTotal.dataset.subtotal, 10) || 0;
    const freeMin = parseInt(sumTotal.dataset.free, 10) || 0;
    const recalc = () => {
      const sel = $('input[name="courier"]:checked', co);
      let cost = sel ? parseInt(sel.dataset.cost, 10) || 0 : 0;
      if (freeMin > 0 && sub >= freeMin) cost = 0;
      sumShip.textContent = cost === 0 ? 'Gratis' : rupiah(cost);
      sumTotal.textContent = rupiah(sub + cost);
    };
    $$('input[name="courier"]', co).forEach((r) => r.addEventListener('change', recalc));
    recalc();
    co.addEventListener('submit', () => {
      const b = $('#placeOrderBtn');
      if (b && co.checkValidity()) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Membuat pesanan...'; }
    });
  }
})();
