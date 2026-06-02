'use strict';

// ============================================================
// PROJECT SAPRAS — script.js
// BUG FIX: satu DOMContentLoaded, filter & search digabung,
//          highlight tidak merusak data-searchable
// ============================================================

// ─── INISIALISASI ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    inisialisasiForm();
    inisialisasiSearch();      // search pakai jalankanFilter() yg terpadu
    inisialisasiScrollTop();
    inisialisasiAlertOtomatisTutup();
    inisialisasiInputNumber();
    animasiBaris();
    updateKonterKarakter();
    inisialisasiExportMenu();
    // FIX: tidak perlu set data-kondisi/data-kategori via JS
    // karena sudah diset langsung dari PHP di atribut HTML
});

// ============================================================
// 1. FORM — Buka / Tutup / Validasi
// ============================================================
function inisialisasiForm() {
    const formAset = document.getElementById('formAset');
    if (!formAset) return;

    formAset.addEventListener('submit', function (e) {
        if (!validasiFormLengkap()) {
            e.preventDefault();
            const errEl = formAset.querySelector('.input-error');
            if (errEl) { errEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); errEl.focus(); }
        } else {
            const btn = document.getElementById('btnSubmitForm');
            if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
        }
    });

    formAset.querySelectorAll('.form-input,.form-select,.form-textarea').forEach(function (el) {
        el.addEventListener('input',  () => hapusErrorInput(el));
        el.addEventListener('change', () => hapusErrorInput(el));
    });
}

function bukaFormTambah() {
    const s = document.getElementById('sectionForm');
    if (!s) return;
    const aksi = document.getElementById('inputAksi');
    if (aksi && aksi.value === 'edit') { window.location.href = 'index.php?form=tambah'; return; }
    s.classList.add('form-terbuka');
    resetForm();
    setTimeout(() => { s.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const f = document.getElementById('kode_aset');
        if (f) setTimeout(() => f.focus(), 300);
    }, 80);
}

function tutupForm() {
    const s = document.getElementById('sectionForm');
    if (s) s.classList.remove('form-terbuka');
    resetForm();
    const url = new URL(window.location.href);
    if (url.searchParams.has('form')) {
        url.searchParams.delete('form');
        url.searchParams.delete('id');
        window.history.replaceState({}, '', url.toString());
    }
}

function resetForm() {
    const f = document.getElementById('formAset');
    if (!f) return;
    f.reset();
    f.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
    f.querySelectorAll('.form-error').forEach(el => { el.textContent = ''; el.classList.remove('tampil'); });
}

// ============================================================
// 2. VALIDASI
// ============================================================
function validasiFormLengkap() {
    let ok = true;

    function cek(id, errId, rules) {
        const el = document.getElementById(id);
        if (!el) return;
        const v = el.value.trim();
        for (const [kondisi, pesan] of rules) {
            if (kondisi(v, el)) { tampilkanError(el, errId, pesan); ok = false; return; }
        }
        hapusErrorInput(el);
    }

    cek('kode_aset', 'err_kode_aset', [
        [v => !v,        'Kode Aset tidak boleh kosong.'],
        [v => v.length > 30, 'Kode Aset maks. 30 karakter.'],
        [v => !/^[A-Za-z0-9\-_]+$/.test(v), 'Hanya huruf, angka, -, _'],
    ]);
    cek('nama_aset', 'err_nama_aset', [
        [v => !v,        'Nama Aset tidak boleh kosong.'],
        [v => v.length < 3, 'Nama Aset min. 3 karakter.'],
        [v => v.length > 150, 'Nama Aset maks. 150 karakter.'],
    ]);
    cek('kategori', 'err_kategori', [[v => !v, 'Pilih kategori aset.']]);
    cek('jumlah', 'err_jumlah', [
        [v => !v, 'Jumlah tidak boleh kosong.'],
        [(v, el) => isNaN(parseInt(el.value)) || parseInt(el.value) < 1, 'Jumlah minimal 1.'],
        [(v, el) => parseInt(el.value) > 9999, 'Jumlah maksimal 9999.'],
    ]);
    cek('kondisi', 'err_kondisi', [[v => !v, 'Pilih kondisi barang.']]);
    cek('lokasi_ruangan', 'err_lokasi_ruangan', [
        [v => !v, 'Lokasi Ruangan tidak boleh kosong.'],
        [v => v.length < 2, 'Lokasi minimal 2 karakter.'],
    ]);
    cek('tanggal_masuk', 'err_tanggal_masuk', [
        [v => !v, 'Tanggal Masuk tidak boleh kosong.'],
        [v => new Date(v) > new Date(), 'Tanggal tidak boleh melebihi hari ini.'],
    ]);

    return ok;
}

function tampilkanError(el, idErr, pesan) {
    if (!el) return;
    el.classList.add('input-error');
    const errEl = document.getElementById(idErr);
    if (errEl) { errEl.textContent = '⚠ ' + pesan; errEl.classList.add('tampil'); }
}

function hapusErrorInput(el) {
    if (!el) return;
    el.classList.remove('input-error');
    const errEl = document.getElementById('err_' + (el.id || el.name));
    if (errEl) { errEl.textContent = ''; errEl.classList.remove('tampil'); }
}

// ============================================================
// 3. KONFIRMASI HAPUS
// ============================================================
function konfirmasiHapus(event, namaAset) {
    if (!window.confirm('⚠️ Hapus aset:\n» ' + namaAset + '\n\nData tidak dapat dikembalikan!\nLanjutkan?')) {
        event.preventDefault();
        return false;
    }
    const btn = event.currentTarget ? event.currentTarget.querySelector('button[type="submit"]') : null;
    if (btn) { btn.disabled = true; btn.textContent = 'Menghapus...'; }
    return true;
}

// ============================================================
// 4. SEARCH + FILTER TERPADU
// FIX: search dan filter digabung dalam satu fungsi agar
//      tidak tumpang tindih dan hasilnya konsisten
// ============================================================
function inisialisasiSearch() {
    const inp = document.getElementById('inputSearch');
    if (!inp) return;
    let timer = null;
    inp.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(jalankanFilter, 180);
        const btn = document.getElementById('btnClearSearch');
        if (btn) btn.style.display = this.value ? 'flex' : 'none';
    });
    inp.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') bersihkanSearch();
    });
}

// FIX: satu fungsi filter untuk search + dropdown kategori + kondisi
function jalankanFilter() {
    // FIX: kondisi & kategori di-match case-sensitive sesuai nilai HTML dari PHP
    const searchVal = (document.getElementById('inputSearch')?.value || '').trim().toLowerCase();
    const katVal    = (document.getElementById('filterKategori')?.value || '').toLowerCase();
    const kndVal    = (document.getElementById('filterKondisi')?.value  || '').toLowerCase();

    const baris  = document.querySelectorAll('#bodyTabel .baris-aset');
    let tampil   = 0;

    baris.forEach(function (tr) {
        // FIX: ambil langsung dari data-attribute yang sudah di-set PHP
        const searchable = tr.getAttribute('data-searchable') || '';
        const kondisi    = tr.getAttribute('data-kondisi')    || '';  // sudah lowercase dari PHP
        const kategori   = tr.getAttribute('data-kategori')   || '';  // sudah lowercase dari PHP

        const okSearch = !searchVal || searchable.includes(searchVal);
        const okKat    = !katVal    || kategori === katVal;
        const okKnd    = !kndVal    || kondisi  === kndVal;

        // FIX: pakai display:none saja, konsisten — tidak pakai class 'tersembunyi'
        tr.style.display = (okSearch && okKat && okKnd) ? '' : 'none';
        if (okSearch && okKat && okKnd) tampil++;
    });

    const jmlEl = document.getElementById('jmlTampil');
    if (jmlEl) {
        jmlEl.textContent  = tampil;
        jmlEl.style.color  = (tampil === 0 && (searchVal || katVal || kndVal)) ? '#dc2626' : '';
    }

    const emptyEl = document.getElementById('searchEmpty');
    if (emptyEl) emptyEl.style.display = (tampil === 0 && (searchVal || katVal || kndVal)) ? 'flex' : 'none';

    // Highlight hanya jika ada kata kunci search
    if (searchVal) highlightKataCari(searchVal);
    else hapusHighlight();
}

// Alias untuk kompatibilitas pemanggilan lama
function filterTabel() { jalankanFilter(); }

function bersihkanSearch() {
    const inp = document.getElementById('inputSearch');
    if (inp) { inp.value = ''; inp.focus(); }
    const btn = document.getElementById('btnClearSearch');
    if (btn) btn.style.display = 'none';
    // Reset filter dropdown juga
    const fKat = document.getElementById('filterKategori');
    const fKnd = document.getElementById('filterKondisi');
    if (fKat) fKat.value = '';
    if (fKnd) fKnd.value = '';
    jalankanFilter();
}

// ============================================================
// 5. HIGHLIGHT KATA CARI
// FIX: operasi highlight pada textContent clone saja,
//      TIDAK memodif data-searchable atau data attribute
// ============================================================
function highlightKataCari(kunci) {
    hapusHighlight();
    const regex = new RegExp('(' + escapeRegex(kunci) + ')', 'gi');
    document.querySelectorAll('#bodyTabel .baris-aset').forEach(function (tr) {
        if (tr.style.display === 'none') return;
        ['col-kode','col-nama','col-kategori','col-lokasi'].forEach(function (cls) {
            const sel = tr.querySelector('.' + cls);
            if (!sel) return;
            // FIX: iterasi text nodes saja agar tidak merusak event handler & attribute
            const walker = document.createTreeWalker(sel, NodeFilter.SHOW_TEXT, null);
            const nodes  = [];
            let n;
            while ((n = walker.nextNode())) nodes.push(n);
            nodes.forEach(function (node) {
                const txt   = node.textContent;
                const parts = txt.split(regex);
                if (parts.length < 2) return;
                const frag = document.createDocumentFragment();
                parts.forEach(function (p) {
                    if (regex.test(p)) {
                        const mark = document.createElement('mark');
                        mark.className   = 'hl-cari';
                        mark.textContent = p;
                        frag.appendChild(mark);
                    } else {
                        frag.appendChild(document.createTextNode(p));
                    }
                    regex.lastIndex = 0;
                });
                node.parentNode.replaceChild(frag, node);
            });
        });
    });
    if (!document.getElementById('styleHL')) {
        const s = document.createElement('style');
        s.id = 'styleHL';
        s.textContent = 'mark.hl-cari{background:#fef08a;color:#713f12;border-radius:2px;padding:0 2px;font-weight:700}';
        document.head.appendChild(s);
    }
}

function hapusHighlight() {
    document.querySelectorAll('mark.hl-cari').forEach(function (m) {
        m.parentNode.replaceChild(document.createTextNode(m.textContent), m);
        m.parentNode.normalize();
    });
}

function escapeRegex(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

// ============================================================
// 6. ALERT
// ============================================================
function tutupAlert() {
    const el = document.getElementById('alertPesan');
    if (!el) return;
    el.style.transition = 'opacity .3s, transform .3s, max-height .4s, margin .4s, padding .4s';
    el.style.opacity    = '0';
    el.style.transform  = 'translateY(-8px)';
    el.style.maxHeight  = '0';
    el.style.overflow   = 'hidden';
    el.style.margin     = '0';
    el.style.padding    = '0';
    setTimeout(() => {
        el.remove();
        const url = new URL(window.location.href);
        if (url.searchParams.has('status') || url.searchParams.has('pesan')) {
            url.searchParams.delete('status');
            url.searchParams.delete('pesan');
            window.history.replaceState({}, '', url.toString());
        }
    }, 400);
}

function inisialisasiAlertOtomatisTutup() {
    const el = document.getElementById('alertPesan');
    if (!el || el.classList.contains('alert--error')) return;
    setTimeout(() => { if (document.getElementById('alertPesan')) tutupAlert(); }, 6000);
}

// ============================================================
// 7. EXPORT MENU
// FIX: digabungkan dalam satu inisialisasi agar tidak duplikat
// ============================================================
function inisialisasiExportMenu() {
    document.addEventListener('click', function (e) {
        const btn  = document.getElementById('btnExport');
        const menu = document.getElementById('exportMenu');
        if (!menu || !btn) return;
        if (!btn.contains(e.target) && !menu.contains(e.target)) {
            menu.style.display = 'none';
        }
    });
}

function toggleExportMenu() {
    const menu = document.getElementById('exportMenu');
    if (!menu) return;
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

// ============================================================
// 8. SCROLL TOP
// ============================================================
function inisialisasiScrollTop() {
    const btn = document.getElementById('scrollTop');
    if (!btn) return;
    window.addEventListener('scroll', function () {
        btn.classList.toggle('tampil', window.scrollY > 300);
    }, { passive: true });
}

// ============================================================
// 9. INPUT NUMBER
// ============================================================
function inisialisasiInputNumber() {
    const el = document.getElementById('jumlah');
    if (!el) return;
    el.addEventListener('keypress', e => { if (!/[0-9]/.test(String.fromCharCode(e.which))) e.preventDefault(); });
    el.addEventListener('blur', function () { if (!isNaN(parseInt(this.value)) && parseInt(this.value) < 1) this.value = 1; });
    el.addEventListener('paste', function (e) {
        if (!/^\d+$/.test((e.clipboardData || window.clipboardData).getData('text'))) e.preventDefault();
    });
}

// ============================================================
// 10. ANIMASI BARIS
// ============================================================
function animasiBaris() {
    document.querySelectorAll('.baris-aset').forEach((b, i) => { b.style.animationDelay = (i * 30) + 'ms'; });
}

// ============================================================
// 11. KONTER KARAKTER TEXTAREA
// ============================================================
function updateKonterKarakter() {
    const ta = document.getElementById('keterangan');
    if (!ta) return;
    const max = parseInt(ta.getAttribute('maxlength') || '500', 10);
    const el  = document.createElement('span');
    el.className = 'form-hint karakter-konter';
    el.style.cssText = 'text-align:right;display:block';
    function update() {
        el.textContent  = ta.value.length + ' / ' + max + ' karakter';
        el.style.color  = (max - ta.value.length) < 50 ? '#dc2626' : '';
    }
    const hint = ta.parentNode.querySelector('.form-hint');
    if (hint) hint.insertAdjacentElement('afterend', el);
    else ta.insertAdjacentElement('afterend', el);
    ta.addEventListener('input', update);
    update();
}
