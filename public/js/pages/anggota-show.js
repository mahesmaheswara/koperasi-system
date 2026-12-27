/* Detail anggota: tab, buka-tutup rincian pinjaman, dan modal edit. */
(function () {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ---------- Tab (ingat tab terakhir lewat hash) ---------- */
    function openTab(name) {
        const btn = document.querySelector(`.dtab[data-tab="${name}"]`);
        if (!btn) return;
        document.querySelectorAll('.dtab').forEach(b => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('active', p.id === 'tab-' + name));
        try { history.replaceState(null, '', '#' + name); } catch (e) {}
    }
    document.querySelectorAll('.dtab').forEach(b => b.addEventListener('click', () => openTab(b.dataset.tab)));
    if (location.hash) openTab(location.hash.slice(1));

    /* ---------- Rincian pinjaman ---------- */
    document.querySelectorAll('[data-toggle]').forEach(el => el.addEventListener('click', () => {
        const body = document.getElementById(el.dataset.toggle);
        if (!body) return;
        body.hidden = !body.hidden;
        const more = body.parentElement.querySelector('.loan-more');
        if (more) more.textContent = body.hidden ? 'Lihat jadwal & pembayaran' : 'Sembunyikan rincian';
    }));
    // Pinjaman yang masih berjalan langsung terbuka.
    document.querySelectorAll('.loan-card').forEach(card => {
        if (card.querySelector('.badge-info, .badge-danger')) {
            card.querySelector('.loan-head')?.click();
        }
    });

    /* ---------- Modal edit ---------- */
    const modal = () => document.getElementById('modalEdit');
    function closeEdit() { modal()?.classList.remove('open'); }

    function openEdit(btn) {
        document.getElementById('editId').value       = btn.dataset.id;
        document.getElementById('editName').value     = btn.dataset.name;
        document.getElementById('editEmail').value    = btn.dataset.email;
        document.getElementById('editPassword').value = '';
        const toggle = document.getElementById('editIsActive');
        toggle.checked = btn.dataset.active === '1';
        const label = document.getElementById('editStatusLabel');
        label.textContent = toggle.checked ? 'Aktif' : 'Non-aktif';
        toggle.onchange = () => { label.textContent = toggle.checked ? 'Aktif' : 'Non-aktif'; };
        modal().classList.add('open');
    }

    async function update() {
        const name  = document.getElementById('editName').value.trim();
        const email = document.getElementById('editEmail').value.trim();
        const password = document.getElementById('editPassword').value;
        if (!name || !email) return;

        const body = { name, email, is_active: document.getElementById('editIsActive').checked, _method: 'PUT' };
        if (password) body.password = password;

        try {
            const res  = await fetch(ROUTES_SHOW.update, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                           'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify(body),
            });
            const data = await res.json();
            if (data.success) location.reload();
        } catch (e) { console.error('[AnggotaShow]', e); }
    }

    document.getElementById('btnEditDetail')?.addEventListener('click', e => openEdit(e.currentTarget));
    const save = document.getElementById('btnSimpanEdit');
    if (save) save.onclick = update;
    document.addEventListener('click', e => { if (e.target.id === 'modalEdit') closeEdit(); });

    // modal-edit.blade.php memanggil anggota.closeEdit()/anggota.update()
    window.anggota = Object.assign(window.anggota || {}, { closeEdit, update });
})();
