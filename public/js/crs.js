/* CRS Platform — perilaku UI ringan (tanpa build step). */
(function () {
    'use strict';
    const store = {
        get(k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
        set(k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* abaikan */ } },
    };

    // Sidebar collapse (desktop) & off-canvas (mobile)
    if (store.get('crs.sidebar') === 'collapsed' && window.innerWidth >= 992) {
        document.body.classList.add('sidebar-collapsed');
    }
    document.addEventListener('click', function (e) {
        const toggle = e.target.closest('[data-sidebar-toggle]');
        if (toggle) {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
                store.set('crs.sidebar', document.body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'open');
            }
            return;
        }
        if (document.body.classList.contains('sidebar-open') && !e.target.closest('.crs-sidebar')) {
            document.body.classList.remove('sidebar-open');
        }
    });

    // Konfirmasi aksi penting: <form data-confirm="Pesan">
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.matches('[data-confirm]') || form.dataset.confirmed === '1') {
            if (form.dataset.busy === '1') { e.preventDefault(); return; }
            form.dataset.busy = '1';
            form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; });
            setTimeout(() => { form.dataset.busy = '0'; form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = false; }); }, 8000);
            return;
        }
        e.preventDefault();
        const message = form.dataset.confirm;
        const go = () => { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); };
        if (window.Swal) {
            Swal.fire({ title: 'Konfirmasi', text: message, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal', confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--crs-primary').trim() || undefined })
                .then(r => { if (r.isConfirmed) go(); });
        } else if (window.confirm(message)) {
            go();
        }
    });

    // Toast flash
    window.crsToast = function (icon, title) {
        if (!window.Swal) return;
        Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: icon === 'error' ? 6000 : 3500, timerProgressBar: true });
    };

    // Format angka ke Rupiah
    window.crsMoney = function (n, currency) {
        currency = currency || 'IDR';
        const v = Number(n || 0);
        return currency + ' ' + v.toLocaleString('id-ID', { minimumFractionDigits: currency === 'IDR' ? 0 : 2, maximumFractionDigits: currency === 'IDR' ? 0 : 2 });
    };

    // Kunci idempotensi untuk form transaksi (mencegah double submit membuat transaksi ganda)
    document.querySelectorAll('input[name=idempotency_key]').forEach(function (input) {
        if (!input.value) {
            input.value = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
        }
    });
})();
