import * as store from './order-store';
import { toast } from './toast';

const LABEL_ADD = '+ Tambah ke Daftar Pesanan';
const LABEL_ADDED = '✓ Ditambahkan';

function orderListUrl() {
    return document.body.dataset.orderListUrl || '/daftar-permintaan';
}

/* ---------- Badge jumlah item di navigasi ---------- */
function refreshBadges() {
    const total = store.count();
    document.querySelectorAll('[data-order-count]').forEach((el) => {
        el.textContent = String(total);
        el.closest('a')?.setAttribute('aria-label', `Daftar Permintaan, ${total} produk`);
    });
}

/* ---------- Tombol "+ Tambah ke Daftar Pesanan" ---------- */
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
        label.textContent = added ? (button.dataset.labelAdded || LABEL_ADDED) : (button.dataset.labelAdd || LABEL_ADD);
    });
}

function readOptions(button) {
    const qtyInput = button.dataset.quantityInput ? document.querySelector(button.dataset.quantityInput) : null;
    const sizeInput = button.dataset.sizeInput ? document.querySelector(button.dataset.sizeInput) : null;
    const quantity = Math.max(1, parseInt(qtyInput?.value, 10) || 1);
    if (qtyInput) qtyInput.value = String(quantity); // jumlah minimal 1 (error prevention)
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
            button.dataset.quantityInput ? `Jumlah ${product.name} diperbarui di Daftar Permintaan.` : `${product.name} sudah ada di Daftar Permintaan.`,
            { actions: [{ label: 'Lihat daftar', href: orderListUrl() }] },
        );
        return;
    }

    const item = store.addProduct(product, options);
    if (goToList) {
        window.location.href = orderListUrl();
        return;
    }

    toast(`${product.name} ditambahkan ke Daftar Pesanan.`, {
        actions: [
            {
                label: 'Urungkan',
                onClick: () => {
                    store.removeItem(item.uid);
                    toast('Penambahan dibatalkan.', { duration: 3000 });
                },
            },
            { label: 'Lihat daftar', href: orderListUrl() },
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
        btn.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        btn.querySelector('[data-icon-open]')?.classList.toggle('hidden', open);
        btn.querySelector('[data-icon-close]')?.classList.toggle('hidden', !open);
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
    initAutoSubmit();
});
