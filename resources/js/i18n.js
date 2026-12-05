/**
 * Terjemahan untuk JavaScript. Kamus diisi server di <head> (window.DML_LANG) sesuai bahasa aktif;
 * kunci = teks sumber Bahasa Indonesia. Placeholder gaya Laravel: t('Produk :number', { number: 2 }).
 */
export function t(key, replace = {}) {
    const dict = window.DML_LANG || {};
    let text = Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
    Object.keys(replace).forEach((name) => {
        text = text.split(`:${name}`).join(String(replace[name]));
    });
    return text;
}
