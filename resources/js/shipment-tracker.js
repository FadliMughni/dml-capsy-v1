/**
 * Pelacakan pengiriman di Member Portal.
 * - Kendaraan (truk, kapal, atau pesawat) melaju dari titik sebelumnya ke posisi terakhir.
 * - Setelah diterima, truk tiba lalu barang diturunkan di tujuan (dimulai saat terlihat di layar).
 * - "Putar ulang perjalanan" menampilkan seluruh rute sejak dimuat di gudang sampai posisi terakhir.
 * - Selama Dalam Pengiriman, posisi terbaru diperiksa berkala tanpa memuat ulang halaman.
 */
const REFRESH_MS = 30000;
const LEG_MS = 1500;
const ARRIVAL_MS = 4500; // sampai tanda centang muncul, lihat .arrival-* di app.css
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const find = (root = document) => root.querySelector('[data-shipment-tracker]');

function drive(tracker, from) {
    const truck = tracker.querySelector('.shipment-truck');
    const to = Number(tracker.dataset.position);

    if (from === to || reduced()) return null;

    return truck.animate([{ left: `${from}%` }, { left: `${to}%` }], { duration: 2200, easing: 'cubic-bezier(.45,.05,.3,1)' });
}

/** Putar ulang yang sedang berjalan; isi asli disimpan agar bisa dikembalikan persis setelah selesai / dihentikan. */
let playing = null;

function stopReplay() {
    if (!playing) return;
    const { tracker, html } = playing;
    const focused = tracker.contains(document.activeElement);
    playing = null;
    tracker.innerHTML = html;
    if (focused) tracker.querySelector('[data-replay-toggle]').focus({ preventScroll: true });
}

/** Lewati animasi awal halaman yang mungkin masih berjalan, langsung ke keadaan akhirnya. */
function settle(tracker) {
    tracker.querySelector('.shipment-truck').getAnimations().forEach((animation) => animation.cancel());
    tracker.querySelector('.shipment-scene').classList.toggle('is-moving', tracker.dataset.moving === '1');
    const arrival = tracker.querySelector('[data-arrival]');
    arrival?.classList.remove('is-waiting');
    arrival?.classList.add('is-done');
}

async function replay(tracker) {
    settle(tracker);
    const run = { tracker, html: tracker.innerHTML };
    playing = run;

    const steps = JSON.parse(tracker.dataset.replay);
    const pick = (selector) => tracker.querySelector(selector);
    const [scene, truck, line, toggle] = ['.shipment-scene', '.shipment-truck', '[data-route-line]', '[data-replay-toggle]'].map(pick);
    const stops = [...tracker.querySelectorAll('[data-route-stop]')];
    const active = () => playing === run;
    const lineAt = (index) => `${(index * 100) / (stops.length - 1)}%`;

    const setVehicle = (kind) => {
        truck.innerHTML = pick(`[data-vehicle-template="${kind}"]`).innerHTML;
        truck.classList.toggle('is-sailing', kind === 'ship');
    };
    const arrive = (index) => {
        pick('[data-caption-title]').textContent = steps[index].title;
        pick('[data-caption-time]').textContent = steps[index].time;
        truck.style.left = `${steps[index].x}%`;
        line.style.width = lineAt(index);
        stops.forEach((stop, i) => {
            const [dot, label] = stop.children;
            ['border-red-600', 'bg-red-600'].forEach((name) => dot.classList.toggle(name, i <= index));
            ['border-slate-600', 'bg-page'].forEach((name) => dot.classList.toggle(name, i > index));
            ['ring-4', 'ring-red-600/25'].forEach((name) => dot.classList.toggle(name, i === index));
            label.classList.toggle('text-white', i === index);
            label.classList.toggle('text-slate-300', i < index);
            label.classList.toggle('text-slate-500', i > index);
        });
    };
    const move = async (from, to, ms, fade = [1, 1]) => {
        truck.animate([{ left: `${from}%`, opacity: fade[0] }, { opacity: 1, offset: 0.5 }, { left: `${to}%`, opacity: fade[1] }], { duration: ms, easing: 'ease-in-out', fill: 'forwards' });
        await wait(ms);
    };
    const arrival = pick('[data-arrival]');
    arrival?.remove();

    toggle.querySelector('span').textContent = toggle.dataset.stopLabel;
    toggle.querySelector('svg').innerHTML = '<path d="M4 4h12v12H4z"/>';
    setVehicle(steps[0].vehicle);
    truck.classList.remove('is-flying');
    scene.classList.remove('is-moving');
    // Tinggi keterangan dikunci ke yang terpanjang agar animasi tidak naik turun.
    const caption = pick('[role="status"]');
    caption.style.minHeight = `${Math.max(...steps.map((_, i) => (arrive(i), caption.offsetHeight)))}px`;
    arrive(0);

    // Barang dimuat ke truk di gudang.
    if (!reduced()) {
        for (let i = 0; i < 3 && active(); i++) {
            const box = document.createElement('span');
            box.className = 'shipment-box';
            box.style.left = `${steps[0].x}%`;
            scene.append(box);
            box.animate([{ transform: 'translate(-50%, -300%)', opacity: 0 }, { opacity: 1, offset: 0.3 }, { transform: 'translate(-50%, 0)' }], { duration: 450, easing: 'ease-in', fill: 'forwards' });
            await wait(480);
            box.remove();
        }
    } else {
        await wait(LEG_MS);
    }

    for (let i = 1; i < steps.length && active(); i++) {
        const [previous, next] = [steps[i - 1], steps[i]];
        if (reduced()) {
            if (previous.vehicle !== next.vehicle) setVehicle(next.vehicle);
        } else {
            scene.classList.add('is-moving');
            line.animate([{ width: lineAt(i - 1) }, { width: lineAt(i) }], { duration: LEG_MS, easing: 'ease-in-out' });
            if (previous.vehicle === next.vehicle) {
                truck.classList.toggle('is-flying', next.flying);
                await move(previous.x, next.x, LEG_MS);
            } else {
                await move(previous.x, next.edge, LEG_MS / 2, [1, 0]);
                if (!active()) return;
                setVehicle(next.vehicle);
                truck.classList.toggle('is-flying', next.flying);
                await move(next.edge, next.x, LEG_MS / 2, [0, 1]);
            }
        }
        if (!active()) return;
        arrive(i);
        await wait(reduced() ? LEG_MS : 650);
    }
    if (!active()) return;

    // Sudah diterima: tutup dengan barang diturunkan di tujuan.
    if (arrival) {
        scene.classList.remove('is-moving');
        arrival.classList.remove('is-done');
        arrival.classList.add('is-replay');
        scene.prepend(arrival);
        await wait(reduced() ? LEG_MS : ARRIVAL_MS);
    }
    if (active()) stopReplay();
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-replay-toggle]')) return;
    if (playing) stopReplay();
    else replay(find());
});

async function refresh() {
    const tracker = find();
    if (!tracker || document.hidden || playing) return;

    try {
        const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });
        if (!response.ok) return;

        const latest = find(new DOMParser().parseFromString(await response.text(), 'text/html'));
        if (playing) return; // jangan memotong putar ulang; diperiksa lagi berikutnya

        // Sudah diterima, atau sesi berakhir → muat ulang agar seluruh halaman sesuai.
        if (!latest || latest.dataset.moving !== '1') {
            window.location.reload();
            return;
        }

        if (latest.innerHTML !== tracker.innerHTML) {
            const from = Number(tracker.dataset.position);
            tracker.replaceWith(latest);
            // Berganti kendaraan → mulai dari batas darat dan laut/udara, bukan dari posisi kendaraan lama.
            drive(latest, latest.dataset.vehicle === tracker.dataset.vehicle ? from : Number(latest.dataset.from));
        }
    } catch {
        // Koneksi terputus: coba lagi pada pemeriksaan berikutnya.
    }
}

/** Tahan animasi sampai elemennya terlihat di layar. */
function whenVisible(element, start) {
    new IntersectionObserver((entries, observer) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        observer.disconnect();
        start();
    }, { threshold: 0.6 }).observe(element);
}

const initial = find();
if (initial) {
    const arrival = initial.querySelector('[data-arrival]');
    // Pesanan Selesai: barang sudah diturunkan, truk diam di tujuan.
    const driving = arrival?.classList.contains('is-done') ? null : drive(initial, Number(initial.dataset.from));

    if (arrival && driving) {
        const scene = initial.querySelector('.shipment-scene');
        driving.pause();
        arrival.classList.add('is-waiting');
        whenVisible(scene, () => {
            if (playing) return;
            driving.play();
            driving.onfinish = () => scene.classList.remove('is-moving');
            scene.classList.add('is-moving');
            arrival.classList.remove('is-waiting');
        });
    }

    if (initial.dataset.moving === '1') {
        setInterval(refresh, REFRESH_MS);
        document.addEventListener('visibilitychange', refresh);
    }
}

// Animasi penutup pesanan Selesai menunggu sampai terlihat di layar.
const complete = document.querySelector('[data-order-complete]');
if (complete) {
    complete.classList.add('is-waiting');
    whenVisible(complete, () => complete.classList.remove('is-waiting'));
}
