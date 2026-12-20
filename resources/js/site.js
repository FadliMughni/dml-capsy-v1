import { t } from './i18n';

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

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initThemeChoice();
    initDropdowns();
    initAutoSubmit();
});
