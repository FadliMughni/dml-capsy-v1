import * as store from './order-store';
import { toast } from './toast';
import { t } from './i18n';

const labelAdd = () => t('+ Tambah ke Daftar Permintaan');
const labelAdded = () => t('✓ Ditambahkan');

function orderListUrl() {
    return document.body.dataset.orderListUrl || '/daftar-permintaan';
}

/* ---------- Badge jumlah item di navigasi ---------- */
function refreshBadges() {
    const total = store.count();
    document.querySelectorAll('[data-order-count]').forEach((el) => {
        el.textContent = String(total);
        el.closest('a')?.setAttribute('aria-label', t('Daftar Permintaan, :count produk', { count: total }));
    });
}

/* ---------- Tombol "+ Tambah ke Daftar Permintaan" ---------- */
function productOf(button) {
    try {
        return JSON.parse(button.dataset.product);
    } catch {
        return null;
    }
}

function refreshAddButtons() {
    document.querySelectorAll('[data-add-to-order]').forEach((button) => {
        const product = productOf(button);
        if (!product) return;
        const added = Boolean(store.findByProduct(product.id));
        button.dataset.added = String(added);
        button.setAttribute('aria-pressed', String(added));
        const label = button.querySelector('[data-label]') || button;
        label.textContent = added ? (button.dataset.labelAdded || labelAdded()) : (button.dataset.labelAdd || labelAdd());
    });
}

/** Kolom jumlah di halaman Detail: naikkan ke minimum pemesanan dan beri tahu pengunjung. */
function enforceMinimum(input) {
    const min = Math.max(1, parseInt(input.min, 10) || 1);
    const value = parseInt(input.value, 10);
    input.value = String(Math.max(min, value || min));
    if (value >= min) return;
    const hint = document.getElementById(input.getAttribute('aria-describedby'));
    if (!hint) return;
    hint.textContent = t('Jumlah minimal :min — otomatis diubah ke :min.', { min: input.dataset.minLabel || min });
    hint.classList.add('text-amber-400');
}

document.addEventListener('change', (event) => {
    if (event.target.matches?.('input[data-min-label]')) enforceMinimum(event.target);
});

function readOptions(button) {
    const qtyInput = button.dataset.quantityInput ? document.querySelector(button.dataset.quantityInput) : null;
    const sizeInput = button.dataset.sizeInput ? document.querySelector(button.dataset.sizeInput) : null;
    if (qtyInput) enforceMinimum(qtyInput);
    const quantity = parseInt(qtyInput?.value, 10) || 0; // 0 = pakai minimum produk
    return { quantity, size: sizeInput?.value || '' };
}

function handleAdd(button) {
    const product = productOf(button);
    if (!product) return;

    const options = readOptions(button);
    const goToList = button.dataset.then === 'go';
    const existing = store.findByProduct(product.id);

    if (existing) {
        if (button.dataset.quantityInput) {
            store.updateItem(existing.uid, { quantity: options.quantity, ...(options.size ? { size: options.size } : {}) });
        }
        if (goToList) {
            window.location.href = orderListUrl();
            return;
        }
        toast(
            button.dataset.quantityInput
                ? t('Jumlah :name diperbarui di Daftar Permintaan.', { name: product.name })
                : t(':name sudah ada di Daftar Permintaan.', { name: product.name }),
            { actions: [{ label: t('Lihat daftar'), href: orderListUrl() }] },
        );
        return;
    }

    const item = store.addProduct(product, options);
    if (goToList) {
        window.location.href = orderListUrl();
        return;
    }

    toast(t(':name ditambahkan ke Daftar Permintaan.', { name: product.name }), {
        actions: [
            {
                label: t('Urungkan'),
                onClick: () => {
                    store.removeItem(item.uid);
                    toast(t('Penambahan dibatalkan.'), { duration: 3000 });
                },
            },
            { label: t('Lihat daftar'), href: orderListUrl() },
        ],
    });
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-add-to-order]');
    if (button) {
        event.preventDefault();
        handleAdd(button);
    }
});

/* ---------- Menu seluler ---------- */
function initMobileMenu() {
    const btn = document.getElementById('mobileMenuBtn');
    const menu = document.getElementById('mobileMenu');
    if (!btn || !menu) return;
    btn.addEventListener('click', () => {
        const open = menu.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', open ? t('Tutup menu navigasi') : t('Buka menu navigasi'));
        btn.querySelector('[data-icon-open]')?.classList.toggle('hidden', open);
        btn.querySelector('[data-icon-close]')?.classList.toggle('hidden', !open);
    });
}

/* ---------- Mode terang / gelap (pilihan disimpan di browser) ---------- */
const THEME_KEY = 'dml-theme';

function isLight() {
    return document.documentElement.classList.contains('theme-light');
}

function applyTheme(theme) {
    const root = document.documentElement;
    root.classList.toggle('theme-light', theme === 'light');
    root.classList.toggle('dark', theme !== 'light');
    refreshThemeButtons();
}

/** Tandai pilihan mode yang sedang aktif di menu Pengaturan. */
function refreshThemeButtons() {
    const current = isLight() ? 'light' : 'dark';
    document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
        btn.setAttribute('aria-pressed', String(btn.dataset.themeChoice === current));
    });
}

function initThemeChoice() {
    refreshThemeButtons();
    document.querySelectorAll('[data-theme-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const theme = btn.dataset.themeChoice === 'light' ? 'light' : 'dark';
            applyTheme(theme);
            try {
                window.localStorage.setItem(THEME_KEY, theme);
            } catch {
                /* penyimpanan diblokir: tema tetap berlaku sampai halaman ditutup */
            }
        });
    });
}

/* ---------- Dropdown <details>: tutup saat klik di luar / tekan Esc ---------- */
function initDropdowns() {
    document.addEventListener('click', (event) => {
        document.querySelectorAll('details[data-dropdown][open]').forEach((el) => {
            if (!el.contains(event.target)) el.removeAttribute('open');
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('details[data-dropdown][open]').forEach((el) => {
            el.removeAttribute('open');
            el.querySelector('summary')?.focus();
        });
    });
}

/* ---------- Filter katalog: terapkan otomatis saat chip/pilihan berubah ---------- */
function initAutoSubmit() {
    document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
        form.addEventListener('change', (event) => {
            if (event.target.matches('select, input[type="checkbox"], input[type="radio"]')) {
                form.querySelector('[data-filter-status]')?.classList.remove('hidden');
                form.requestSubmit();
            }
        });
    });
}

window.addEventListener('orderlist:change', () => {
    refreshBadges();
    refreshAddButtons();
});

document.addEventListener('DOMContentLoaded', () => {
    refreshBadges();
    refreshAddButtons();
    initMobileMenu();
    initThemeChoice();
    initDropdowns();
    initAutoSubmit();
});
