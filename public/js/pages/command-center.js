/* Pusat Kendali: saring "perlu tindakan", muat ulang tanpa reload halaman, auto-refresh 5 menit. */
(function () {
    const root = () => document.getElementById('commandCenter');

    function bind() {
        const seg = document.getElementById('ccSeg');
        if (seg) seg.addEventListener('click', e => {
            const b = e.target.closest('button[data-f]');
            if (!b) return;
            seg.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
            document.querySelectorAll('.cc-actions li[data-sev]').forEach(li => {
                li.style.display = (b.dataset.f === 'all' || li.dataset.sev === b.dataset.f) ? '' : 'none';
            });
        });
        const r = document.getElementById('ccRefresh');
        if (r) r.addEventListener('click', () => refresh(true));
    }

    async function refresh(manual) {
        const btn = document.getElementById('ccRefresh');
        if (btn) { btn.disabled = true; btn.textContent = 'Memuat...'; }
        try {
            const res = await fetch(location.pathname + location.search, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const fresh = doc.getElementById('commandCenter');
            if (fresh && root()) { root().innerHTML = fresh.innerHTML; bind(); }
        } catch (e) {
            if (manual && btn) { btn.textContent = 'Gagal, coba lagi'; btn.disabled = false; }
            return;
        }
    }

    bind();
    setInterval(() => { if (!document.hidden) refresh(false); }, 5 * 60 * 1000);
})();
