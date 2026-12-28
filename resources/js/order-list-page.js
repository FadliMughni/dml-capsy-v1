/**
 * Halaman Daftar Permintaan (/daftar-permintaan).
 * - Menampilkan & mengedit produk terpilih (jumlah, satuan, ukuran, warna/varian, catatan)
 * - Baris produk custom
 * - Satu klik: (kontak opsional) → simpan LOI ke server → buka WhatsApp → halaman konfirmasi
 */
import * as store from './order-store';
import { toast } from './toast';
import { t } from './i18n';

const root = document.getElementById('orderListApp');

if (root) {
    const units = JSON.parse(root.dataset.units || '["Pcs"]');
    const storeUrl = root.dataset.storeUrl;
    const salesWa = root.dataset.waNumber;
    const catalogUrl = root.dataset.catalogUrl;

    const listEl = root.querySelector('[data-items]');
    const emptyEl = root.querySelector('[data-empty]');
    const filledEls = root.querySelectorAll('[data-when-filled]');
    const summaryCount = root.querySelectorAll('[data-summary-count]');
    const formError = root.querySelector('[data-form-error]');

    const contactForm = root.querySelector('[data-contact-form]');
    const sendButton = root.querySelector('[data-open-send]');

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /* ---------- Render ---------- */
    function datalist(id, options) {
        if (!options.length) return '';
        return `<datalist id="${id}">${options.map((o) => `<option value="${esc(o)}"></option>`).join('')}</datalist>`;
    }

    function qtyHint(item) {
        return item.minOrder ? t('Min. pemesanan katalog: :value', { value: item.minOrder }) : t('Minimal 1');
    }

    function itemTemplate(item, index) {
        const id = `item-${item.uid}`;
        const title = item.custom
            ? `<div class="sm:col-span-2">
                   <label class="label" for="${id}-name">${t('Nama produk custom')} <span class="text-red-400">*</span></label>
                   <input id="${id}-name" class="field" data-field="name" value="${esc(item.name)}" maxlength="200"
                          placeholder="${esc(t('Contoh: Karet peredam mesin diameter 80 mm'))}" required>
                   <p class="mt-1 hidden text-xs text-red-400" data-error-for="name">${t('Nama produk custom wajib diisi.')}</p>
               </div>`
            : '';

        const media = item.custom
            ? `<div class="flex h-20 w-20 items-center justify-center rounded-xl bg-slate-800 text-2xl font-black text-slate-400" aria-hidden="true">+</div>`
            : `<img src="${esc(item.image)}" alt="" class="h-20 w-20 rounded-xl bg-slate-900 object-cover" loading="lazy">`;

        const heading = item.custom
            ? `<p class="text-base font-bold text-white">${t('Produk custom / tidak ada di katalog')}</p>`
            : `<a href="${esc(item.url)}" class="text-base font-bold text-white hover:text-red-400">${esc(item.name)}</a>`;

        const meta = [item.custom ? t('Produk custom') : item.category, item.material].filter(Boolean).map((m) => `<span class="tag">${esc(m)}</span>`).join(' ');
        // Produk dengan minimum tetap hanya memakai satuan katalog, supaya angkanya bisa dibandingkan.
        const unitOptions = (store.minimumOf(item) > 1 ? [item.unit] : [...new Set([item.unit, ...units])]).map((u) => `<option value="${esc(u)}" ${u === item.unit ? 'selected' : ''}>${esc(t(u))}</option>`).join('');

        return `
        <li class="grid gap-4 py-6 sm:grid-cols-[5rem_1fr]" data-uid="${esc(item.uid)}">
            ${media}
            <div class="min-w-0">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-500">${t('Produk :number', { number: index + 1 })}</p>
                        ${heading}
                        <div class="mt-1 flex flex-wrap gap-1.5">${meta}</div>
                    </div>
                    <button type="button" class="btn-danger-link shrink-0" data-remove>${t('Hapus')}<span class="sr-only"> ${esc(item.name || t('Produk custom'))}</span></button>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    ${title}
                    <div>
                        <label class="label" for="${id}-qty">${t('Jumlah')}</label>
                        <div class="flex gap-2">
                            <div class="flex flex-1 items-stretch overflow-hidden rounded-lg border border-slate-700 bg-slate-950 focus-within:border-red-500">
                                <button type="button" class="px-3 text-lg font-bold text-slate-300 hover:bg-slate-800" data-step="-1" aria-label="${t('Kurangi jumlah')}">−</button>
                                <input id="${id}-qty" type="number" inputmode="numeric" min="${store.minimumOf(item)}" step="1" value="${esc(item.quantity)}"
                                       class="w-full min-w-0 bg-transparent px-2 py-2.5 text-center text-sm font-bold text-white outline-none" data-field="quantity">
                                <button type="button" class="px-3 text-lg font-bold text-slate-300 hover:bg-slate-800" data-step="1" aria-label="${t('Tambah jumlah')}">+</button>
                            </div>
                            <label class="sr-only" for="${id}-unit">${t('Satuan')}</label>
                            <select id="${id}-unit" class="field w-28" data-field="unit">${unitOptions}</select>
                        </div>
                        <p class="mt-1 text-xs text-slate-500" data-qty-hint>${esc(qtyHint(item))}</p>
                    </div>
                    <div>
                        <label class="label" for="${id}-size">${t('Ukuran')} <span class="font-normal text-slate-500">${t('(opsional)')}</span></label>
                        <input id="${id}-size" class="field" data-field="size" value="${esc(item.size)}" maxlength="150"
                               list="${id}-sizes" placeholder="${esc(item.sizes.length ? t('Pilih atau ketik ukuran') : t('Contoh: ID 50 mm, tebal 6 mm'))}">
                        ${datalist(`${id}-sizes`, item.sizes)}
                    </div>
                    <div>
                        <label class="label" for="${id}-variant">${t('Warna / Varian')} <span class="font-normal text-slate-500">${t('(opsional)')}</span></label>
                        <input id="${id}-variant" class="field" data-field="variant" value="${esc(item.variant)}" maxlength="150"
                               list="${id}-variants" placeholder="${esc(t('Contoh: hitam, Shore A 70'))}">
                        ${datalist(`${id}-variants`, item.variants)}
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="${id}-notes">${t('Catatan')} <span class="font-normal text-slate-500">${t('(opsional)')}</span></label>
                        <textarea id="${id}-notes" class="field" rows="2" maxlength="1000" data-field="notes"
                                  placeholder="${esc(t('Contoh: butuh sertifikat uji, kirim bertahap, sesuai sampel'))}">${esc(item.notes)}</textarea>
                    </div>
                </div>
            </div>
        </li>`;
    }

    function render() {
        const items = store.getItems();
        listEl.innerHTML = items.map(itemTemplate).join('');
        emptyEl.classList.toggle('hidden', items.length > 0);
        filledEls.forEach((el) => el.classList.toggle('hidden', items.length === 0));
        updateSummary();
    }

    function updateSummary() {
        const items = store.getItems();
        summaryCount.forEach((el) => { el.textContent = t(':count produk', { count: items.length }); });
    }

    /* ---------- Edit field ---------- */
    function itemUidOf(el) {
        return el.closest('[data-uid]')?.dataset.uid;
    }

    function itemOf(uid) {
        return store.getItems().find((item) => item.uid === uid);
    }

    listEl.addEventListener('input', (event) => {
        const field = event.target.dataset.field;
        if (!field) return;
        const uid = itemUidOf(event.target);
        if (field === 'quantity') {
            const value = parseInt(event.target.value, 10);
            if (value >= store.minimumOf(itemOf(uid))) store.updateItem(uid, { quantity: value });
            return;
        }
        store.updateItem(uid, { [field]: event.target.value });
        if (field === 'name') markInvalid(event.target, false);
    });

    listEl.addEventListener('change', (event) => {
        if (event.target.dataset.field === 'unit') {
            store.updateItem(itemUidOf(event.target), { unit: event.target.value });
        }
        if (event.target.dataset.field === 'quantity') normalizeQuantity(event.target);
    });

    function normalizeQuantity(input) {
        const item = itemOf(itemUidOf(input));
        const min = store.minimumOf(item);
        const value = parseInt(input.value, 10);
        const quantity = Math.max(min, value || min);
        input.value = String(quantity);
        if (value >= min) {
            const hint = input.closest('li').querySelector('[data-qty-hint]');
            hint.textContent = qtyHint(item);
            hint.classList.remove('text-amber-400');
        } else {
            showRaised(input, item);
        }
        store.updateItem(item.uid, { quantity });
    }

    function showRaised(input, item) {
        const hint = input.closest('li').querySelector('[data-qty-hint]');
        hint.textContent = t('Jumlah minimal :min — otomatis diubah ke :min.', { min: item.minLabel || store.minimumOf(item) });
        hint.classList.add('text-amber-400');
    }

    listEl.addEventListener('click', (event) => {
        const stepBtn = event.target.closest('[data-step]');
        if (stepBtn) {
            const input = stepBtn.parentElement.querySelector('[data-field="quantity"]');
            input.value = String((parseInt(input.value, 10) || 0) + Number(stepBtn.dataset.step));
            normalizeQuantity(input);
            return;
        }

        const removeBtn = event.target.closest('[data-remove]');
        if (removeBtn) {
            const removed = store.removeItem(itemUidOf(removeBtn));
            if (!removed) return;
            toast(t(':name dihapus dari daftar.', { name: removed.item.name || t('Produk custom') }), {
                actions: [{ label: t('Urungkan'), onClick: () => store.restoreItem(removed.item, removed.index) }],
            });
        }
    });

    /* ---------- Aksi sidebar ---------- */
    root.querySelectorAll('[data-add-custom]').forEach((btn) => btn.addEventListener('click', () => {
        const item = store.addCustom();
        requestAnimationFrame(() => document.getElementById(`item-${item.uid}-name`)?.focus());
    }));

    root.querySelector('[data-clear]')?.addEventListener('click', () => {
        const total = store.count();
        if (!total) return;
        if (!window.confirm(t('Kosongkan Daftar Permintaan? :count produk akan dihapus dari daftar.', { count: total }))) return;
        const previous = store.clear();
        toast(t('Daftar Permintaan dikosongkan.'), {
            actions: [{ label: t('Urungkan'), onClick: () => store.replaceAll(previous) }],
            duration: 8000,
        });
    });

    window.addEventListener('orderlist:change', (event) => {
        if (event.detail.type === 'update') {
            updateSummary();
        } else {
            render();
        }
    });

    /* ---------- Validasi sebelum kirim (error prevention) ---------- */
    function markInvalid(input, invalid) {
        input.setAttribute('aria-invalid', String(invalid));
        input.parentElement.querySelector('[data-error-for]')?.classList.toggle('hidden', !invalid);
    }

    function validateList() {
        const items = store.getItems();
        if (!items.length) {
            showFormError(t('Daftar Permintaan masih kosong. Tambahkan produk dari katalog atau isi produk custom.'));
            return false;
        }
        let firstInvalid = null;
        listEl.querySelectorAll('[data-field="name"]').forEach((input) => {
            const invalid = input.value.trim() === '';
            markInvalid(input, invalid);
            if (invalid && !firstInvalid) firstInvalid = input;
        });
        if (firstInvalid) {
            showFormError(t('Lengkapi nama produk custom yang masih kosong, atau hapus barisnya.'));
            firstInvalid.focus();
            return false;
        }
        showFormError('');
        return true;
    }

    function showFormError(message) {
        formError.textContent = message;
        formError.classList.toggle('hidden', !message);
    }

    // Satu klik: simpan LOI lalu buka WhatsApp (tanpa langkah/modal tambahan).
    sendButton.addEventListener('click', () => {
        if (!validateList()) return;
        send();
    });

    /* ---------- Pesan WhatsApp cadangan (bila server gagal menyimpan) ---------- */
    function fallbackMessage(contact) {
        const lines = ['Halo Tim Marketing PT Duta Mitra Luhur (Duta Rubber),', '', 'Saya ingin mengajukan pemesanan untuk produk berikut:', ''];
        if (contact.name) lines.push(`*Nama:* ${contact.name}`);
        if (contact.company) lines.push(`*Perusahaan:* ${contact.company}`);
        if (contact.email) lines.push(`*Email:* ${contact.email}`);
        lines.push('', '*Daftar Produk:*');
        store.getItems().forEach((item, i) => {
            lines.push(`${i + 1}. ${item.name}${item.custom ? ' (produk custom)' : ''}`);
            lines.push(`   - Jumlah: ${item.quantity} ${item.unit}`);
            if (item.size) lines.push(`   - Ukuran: ${item.size}`);
            if (item.variant) lines.push(`   - Warna/Varian: ${item.variant}`);
            if (item.notes) lines.push(`   - Catatan: ${item.notes}`);
        });
        lines.push('', 'Mohon informasi ketersediaan, harga, dan estimasi waktu produksinya. Terima kasih.');
        return `https://wa.me/${salesWa}?text=${encodeURIComponent(lines.join('\n'))}`;
    }

    /* ---------- Kirim ---------- */
    function setLoading(loading) {
        sendButton.disabled = loading;
        sendButton.setAttribute('aria-busy', String(loading));
        const label = sendButton.querySelector('[data-label]');
        if (label) label.textContent = loading ? t('Menyimpan permintaan…') : sendButton.dataset.labelIdle;
    }

    function setDialogError(html) {
        formError.innerHTML = html;
        formError.classList.toggle('hidden', !html);
    }

    function contactData() {
        const fd = new FormData(contactForm);
        return { name: String(fd.get('name') || '').trim(), company: String(fd.get('company') || '').trim(), email: String(fd.get('email') || '').trim() };
    }

    function openPendingWindow() {
        // Dibuka saat klik (sebelum request) agar tidak diblokir pop-up blocker.
        const win = window.open('', '_blank');
        if (win) {
            win.document.title = t('Membuka WhatsApp…');
            win.document.body.style.cssText = 'font-family:sans-serif;padding:2rem;background:#0b0f19;color:#e2e8f0';
            win.document.body.textContent = t('Menyiapkan pesan WhatsApp Anda…');
        }
        return win;
    }

    async function send() {
        const contact = contactData();
        const emailInput = contactForm.querySelector('[name="email"]');
        if (contact.email && !emailInput.checkValidity()) {
            setDialogError(`<p>${esc(t('Format email belum benar. Kosongkan saja bila tidak ingin mengisi.'))}</p>`);
            root.querySelector('[data-contact-details]').open = true;
            emailInput.focus();
            return;
        }

        const items = store.getItems().map((item) => ({
            product_id: item.productId,
            name: item.custom ? item.name.trim() : item.name,
            quantity: Math.max(store.minimumOf(item), parseInt(item.quantity, 10) || 0),
            unit: item.unit,
            size: item.size,
            variant: item.variant,
            notes: item.notes,
        }));

        setDialogError('');
        setLoading(true);
        const waWindow = openPendingWindow();

        let response;
        let body = {};
        try {
            response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ...contact, items }),
            });
            body = await response.json().catch(() => ({}));
        } catch {
            response = null;
        }

        if (response && response.ok) {
            if (waWindow) {
                waWindow.opener = null;
                waWindow.location.href = body.whatsapp_url;
            }
            store.clear();
            window.location.href = body.confirmation_url + (waWindow ? '' : '?wa=0');
            return;
        }

        waWindow?.close();
        setLoading(false);

        if (response && response.status === 422) {
            const messages = [...new Set(Object.values(body.errors || {}).flat())];
            setDialogError(`<p class="font-bold">${esc(t('Permintaan belum bisa dikirim:'))}</p><ul class="mt-1 list-disc pl-5">${messages.map((m) => `<li>${esc(m)}</li>`).join('')}</ul>`);
            return;
        }

        const reason = response ? t('Server merespons dengan kode :code.', { code: response.status }) : t('Koneksi internet terputus atau server tidak dapat dihubungi.');
        setDialogError(`
            <p class="font-bold">${esc(t('Permintaan belum tersimpan di sistem kami.'))}</p>
            <p class="mt-1">${esc(reason)} ${esc(t('Daftar Anda tetap aman di perangkat ini. Anda bisa mencoba lagi, atau langsung mengirim daftar ini via WhatsApp (tanpa nomor permintaan).'))}</p>
            <a href="${esc(fallbackMessage(contact))}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-wa mt-3">${esc(t('Kirim langsung via WhatsApp'))}</a>`);
    }

    contactForm.addEventListener('submit', (event) => { event.preventDefault(); sendButton.click(); });

    // Daftar lama di browser bisa berisi jumlah di bawah minimum: sesuaikan lalu beri tahu di barisnya.
    const raised = store.applyMinimums(JSON.parse(root.dataset.minimums || '{}'));
    render();
    raised.forEach((uid) => {
        const input = listEl.querySelector(`[data-uid="${uid}"] [data-field="quantity"]`);
        if (input) showRaised(input, itemOf(uid));
    });
}
