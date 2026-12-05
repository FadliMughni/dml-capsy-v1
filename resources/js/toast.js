import { t } from './i18n';

/**
 * Toast konfirmasi dengan tombol aksi (mis. "Urungkan", "Lihat daftar").
 * Heuristik: visibility of system status + user control & freedom.
 */
export function toast(message, { actions = [], tone = 'success', duration = 6000 } = {}) {
    const region = document.getElementById('toastRegion');
    if (!region) return () => {};

    const el = document.createElement('div');
    el.className = [
        'pointer-events-auto flex w-full max-w-md items-center gap-3 rounded-xl border px-4 py-3 text-sm shadow-2xl shadow-black/50',
        'translate-y-2 opacity-0 transition duration-200',
        tone === 'error' ? 'border-red-500/50 bg-red-950 text-red-100' : 'border-slate-700 bg-slate-900 text-slate-100',
    ].join(' ');

    const icon = document.createElement('span');
    icon.setAttribute('aria-hidden', 'true');
    icon.className = tone === 'error' ? 'text-red-400 font-black' : 'text-emerald-400 font-black';
    icon.textContent = tone === 'error' ? '!' : '✓';

    const text = document.createElement('p');
    text.className = 'flex-1';
    text.textContent = message;

    el.append(icon, text);

    let timer;
    const dismiss = () => {
        clearTimeout(timer);
        el.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => el.remove(), 200);
    };

    actions.forEach((action) => {
        const btn = document.createElement(action.href ? 'a' : 'button');
        if (action.href) {
            btn.href = action.href;
        } else {
            btn.type = 'button';
        }
        btn.className = 'shrink-0 rounded-md px-2 py-1 text-xs font-bold text-red-300 hover:bg-slate-800 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400';
        btn.textContent = action.label;
        btn.addEventListener('click', () => {
            action.onClick?.();
            dismiss();
        });
        el.append(btn);
    });

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'shrink-0 rounded-md px-1.5 text-slate-500 hover:text-white';
    close.setAttribute('aria-label', t('Tutup notifikasi'));
    close.textContent = '✕';
    close.addEventListener('click', dismiss);
    el.append(close);

    region.append(el);
    requestAnimationFrame(() => el.classList.remove('opacity-0', 'translate-y-2'));

    const schedule = () => { timer = setTimeout(dismiss, duration); };
    el.addEventListener('mouseenter', () => clearTimeout(timer));
    el.addEventListener('mouseleave', schedule);
    el.addEventListener('focusin', () => clearTimeout(timer));
    schedule();

    return dismiss;
}
