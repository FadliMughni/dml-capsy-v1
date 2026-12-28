/**
 * Penyimpanan Daftar Permintaan (Letter of Interest) di browser pengunjung.
 * Tanpa login: data disimpan di localStorage; bila tidak tersedia (mode privat),
 * tetap berjalan di memori selama halaman terbuka.
 *
 * Setiap perubahan memicu event `orderlist:change` di window dengan detail { type }.
 * type: add | update | remove | restore | clear | sync
 */
const STORAGE_KEY = 'dml_daftar_permintaan_v1';
let memoryItems = [];

function read() {
    try {
        const parsed = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '[]');
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return memoryItems.slice();
    }
}

function write(items, type) {
    memoryItems = items.slice();
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
        /* localStorage penuh / diblokir: pakai memori saja */
    }
    window.dispatchEvent(new CustomEvent('orderlist:change', { detail: { type } }));
}

function uid() {
    return Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
}

export function getItems() {
    return read();
}

export function count() {
    return read().length;
}

export function findByProduct(productId) {
    return read().find((item) => item.productId === productId) || null;
}

/** Jumlah terkecil yang boleh dipesan untuk satu baris (produk custom: 1). */
export function minimumOf(item) {
    return Math.max(1, parseInt(item?.minQty, 10) || 1);
}

/**
 * Terapkan aturan minimum terbaru dari server ke daftar yang sudah tersimpan di browser.
 * Kembalikan uid baris yang jumlahnya dinaikkan.
 */
export function applyMinimums(minimums) {
    const raised = [];
    const items = read().map((item) => {
        const rule = minimums[item.productId];
        if (!rule) return item;
        const next = { ...item, ...rule, unit: rule.minQty > 1 ? rule.unit : item.unit };
        if (!(next.quantity >= rule.minQty)) {
            next.quantity = rule.minQty;
            raised.push(item.uid);
        }
        return next;
    });
    write(items, 'sync');
    return raised;
}

/** Tambah produk katalog. Kembalikan item baru, atau null bila produk sudah ada. */
export function addProduct(product, { quantity = 0, size = '' } = {}) {
    const items = read();
    if (items.some((item) => item.productId === product.id)) {
        return null;
    }
    const item = {
        uid: uid(),
        productId: product.id,
        custom: false,
        name: product.name,
        url: product.url || '',
        image: product.image || '',
        category: product.category || '',
        material: product.material || '',
        minOrder: product.minOrder || '',
        minQty: minimumOf(product),
        minLabel: product.minLabel || '',
        sizes: product.sizes || [],
        variants: product.variants || [],
        unit: product.unit || 'Pcs',
        quantity: Math.max(minimumOf(product), parseInt(quantity, 10) || 0),
        size: size || '',
        variant: '',
        notes: '',
    };
    items.push(item);
    write(items, 'add');
    return item;
}

/** Baris isian bebas untuk produk custom / tidak ada di katalog. */
export function addCustom() {
    const items = read();
    const item = {
        uid: uid(),
        productId: null,
        custom: true,
        name: '',
        url: '',
        image: '',
        category: 'Produk custom',
        material: '',
        minOrder: '',
        sizes: [],
        variants: [],
        unit: 'Pcs',
        quantity: 1,
        size: '',
        variant: '',
        notes: '',
    };
    items.push(item);
    write(items, 'add');
    return item;
}

export function updateItem(itemUid, patch) {
    const items = read();
    const index = items.findIndex((item) => item.uid === itemUid);
    if (index === -1) return null;
    items[index] = { ...items[index], ...patch };
    write(items, 'update');
    return items[index];
}

/** Hapus item; kembalikan { item, index } agar bisa di-undo. */
export function removeItem(itemUid) {
    const items = read();
    const index = items.findIndex((item) => item.uid === itemUid);
    if (index === -1) return null;
    const [item] = items.splice(index, 1);
    write(items, 'remove');
    return { item, index };
}

export function restoreItem(item, index) {
    const items = read().filter((existing) => existing.uid !== item.uid);
    items.splice(Math.min(index, items.length), 0, item);
    write(items, 'restore');
}

/** Kosongkan daftar; kembalikan isi sebelumnya agar bisa di-undo. */
export function clear() {
    const previous = read();
    write([], 'clear');
    return previous;
}

export function replaceAll(items) {
    write(items, 'restore');
}

// Sinkron antar-tab: badge & daftar ikut berubah bila tab lain mengubah daftar.
window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY) {
        window.dispatchEvent(new CustomEvent('orderlist:change', { detail: { type: 'sync' } }));
    }
});
