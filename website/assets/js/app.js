(() => {
    'use strict';

    /* Sidebar mobile */
    const body = document.body;
    const scrim = document.querySelector('[data-sidebar-close]');
    const openBtn = document.querySelector('[data-sidebar-toggle]');

    const setSidebar = (open) => {
        body.classList.toggle('sidebar-open', open);
        if (scrim) scrim.hidden = !open;
        if (openBtn) openBtn.setAttribute('aria-expanded', String(open));
    };

    if (openBtn) {
        openBtn.addEventListener('click', () => setSidebar(!body.classList.contains('sidebar-open')));
    }
    if (scrim) {
        scrim.addEventListener('click', () => setSidebar(false));
    }

    /* Toast */
    const closeToast = (toast) => {
        if (!toast || toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 230);
    };

    document.querySelectorAll('.toast').forEach((toast) => {
        const timer = window.setTimeout(() => closeToast(toast), 5600);
        const btn = toast.querySelector('[data-toast-close]');
        if (btn) {
            btn.addEventListener('click', () => {
                window.clearTimeout(timer);
                closeToast(toast);
            });
        }
    });

    /* Modal hapus */
    const modal = document.getElementById('deleteModal');
    const label = modal ? modal.querySelector('[data-delete-label]') : null;
    const confirmBtn = modal ? modal.querySelector('[data-confirm-delete]') : null;
    let pendingForm = null;

    const closeModal = () => {
        if (!modal) return;
        modal.hidden = true;
        pendingForm = null;
        document.body.style.overflow = '';
    };

    const openModal = (form) => {
        if (!modal) return;
        pendingForm = form;
        if (label) label.textContent = form.dataset.name || 'Data ini';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        window.setTimeout(() => confirmBtn && confirmBtn.focus(), 40);
    };

    document.querySelectorAll('form.js-delete-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            openModal(form);
        });
    });

    if (modal) {
        modal.querySelectorAll('[data-modal-close]').forEach((el) => {
            el.addEventListener('click', closeModal);
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            if (!pendingForm) return;
            const form = pendingForm;
            pendingForm = null;
            modal.hidden = true;
            document.body.style.overflow = '';
            HTMLFormElement.prototype.submit.call(form);
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (modal && !modal.hidden) closeModal();
            setSidebar(false);
        }
        if (event.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) {
            const search = document.querySelector('.topbar-search input, .mini-search input');
            if (search) {
                event.preventDefault();
                search.focus();
            }
        }
    });

    /* Print */
    document.querySelectorAll('[data-print]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    /* Auto submit filter */
    document.querySelectorAll('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', () => {
            if (el.form) el.form.submit();
        });
    });

    /* Form pembayaran: ringkasan otomatis */
    const penghuni = document.getElementById('id_penghuni');
    if (penghuni) {
        const amount = document.getElementById('jumlah_bayar');
        const room = document.querySelector('[data-room-display]');
        const price = document.querySelector('[data-price-display]');
        const name = document.querySelector('[data-name-display]');
        const type = document.querySelector('[data-type-display]');
        const amountDisplay = document.querySelector('[data-amount-display]');
        const periodeDisplay = document.querySelector('[data-periode-display]');
        const metodeDisplay = document.querySelector('[data-metode-display]');
        const paymentStatus = document.querySelector('[data-payment-status]');
        const periodeSelect = document.getElementById('periode_bulan');
        const statusSelect = document.getElementById('status_pembayaran');
        const fill = document.querySelector('[data-fill-amount]');

        const rupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

        const syncPerson = () => {
            const opt = penghuni.options[penghuni.selectedIndex];
            const harga = Number(opt?.dataset.harga || 0);
            if (room) room.textContent = opt?.dataset.nomor || '—';
            if (price) price.textContent = opt?.dataset.harga ? rupiah(harga) : '—';
            if (name) name.textContent = opt?.dataset.nama || 'Belum ada penghuni dipilih';
            if (type) type.textContent = opt?.dataset.tipe || '—';
        };

        const syncAmount = () => {
            if (amountDisplay) amountDisplay.textContent = rupiah(amount?.value);
        };

        const syncPeriode = () => {
            if (periodeDisplay && periodeSelect) {
                periodeDisplay.textContent = periodeSelect.options[periodeSelect.selectedIndex]?.text || '—';
            }
        };

        const syncMetode = () => {
            const checked = document.querySelector('input[name="metode_pembayaran"]:checked');
            if (metodeDisplay) metodeDisplay.textContent = checked ? checked.value : '—';
        };

        const syncStatus = () => {
            if (paymentStatus && statusSelect) paymentStatus.textContent = statusSelect.value;
        };

        penghuni.addEventListener('change', () => {
            syncPerson();
            syncAmount();
        });
        amount?.addEventListener('input', syncAmount);
        periodeSelect?.addEventListener('change', syncPeriode);
        statusSelect?.addEventListener('change', syncStatus);
        document.querySelectorAll('input[name="metode_pembayaran"]').forEach((radio) => {
            radio.addEventListener('change', syncMetode);
        });

        if (fill) {
            fill.addEventListener('click', () => {
                const opt = penghuni.options[penghuni.selectedIndex];
                if (amount && opt?.dataset.harga) {
                    amount.value = opt.dataset.harga;
                    amount.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        }

        syncPerson();
        syncAmount();
        syncPeriode();
        syncMetode();
        syncStatus();
    }

    /* Form penghuni: ringkasan kamar */
    const kamarSelect = document.getElementById('id_kamar');
    if (kamarSelect) {
        const nameInput = document.getElementById('nama_penghuni');
        const namePreview = document.querySelector('[data-name-preview]');
        const initialPreview = document.querySelector('[data-initials-preview]');
        const roomSummary = document.querySelector('[data-room-summary]');
        const roomType = document.querySelector('[data-room-type]');
        const roomPrice = document.querySelector('[data-room-price]');
        const roomStatus = document.querySelector('[data-room-status]');

        const initialsOf = (value) => {
            const parts = value.trim().split(/\s+/).filter(Boolean);
            if (!parts.length) return '?';
            const first = parts[0][0] || '';
            const last = parts.length > 1 ? parts[parts.length - 1][0] : '';
            return (first + last).toUpperCase();
        };

        const syncRoom = () => {
            const opt = kamarSelect.options[kamarSelect.selectedIndex];
            if (roomSummary) roomSummary.textContent = opt?.dataset.nomor || '—';
            if (roomType) roomType.textContent = opt?.dataset.tipe || '—';
            if (roomPrice) {
                roomPrice.textContent = opt?.dataset.harga
                    ? 'Rp ' + Number(opt.dataset.harga).toLocaleString('id-ID')
                    : '—';
            }
            if (roomStatus) roomStatus.textContent = opt?.dataset.status || '—';
        };

        const syncName = () => {
            const value = nameInput?.value.trim() || '';
            if (namePreview) namePreview.textContent = value || 'Penghuni baru';
            if (initialPreview) initialPreview.textContent = initialsOf(value);
        };

        kamarSelect.addEventListener('change', syncRoom);
        nameInput?.addEventListener('input', syncName);
        syncRoom();
        syncName();
    }

    /* Form kamar: ringkasan otomatis */
    const nomorKamar = document.getElementById('nomor_kamar');
    if (nomorKamar) {
        const tipe = document.getElementById('tipe_kamar');
        const harga = document.getElementById('harga_bulanan');
        const status = document.getElementById('status_kamar');
        const nomorSummary = document.querySelector('[data-kamar-nomor]');
        const hargaSummary = document.querySelector('[data-kamar-harga]');
        const tipeSummary = document.querySelector('[data-kamar-tipe]');
        const statusSummary = document.querySelector('[data-kamar-status]');
        const fasilitasCount = document.querySelector('[data-fasilitas-count]');
        const checks = [...document.querySelectorAll('[data-facility-checkbox]')];

        const syncKamar = () => {
            if (nomorSummary) nomorSummary.textContent = nomorKamar.value.trim() || 'Kamar baru';
            if (hargaSummary) {
                const value = Number(harga?.value || 0);
                hargaSummary.textContent = 'Rp ' + value.toLocaleString('id-ID');
            }
            if (tipeSummary) tipeSummary.textContent = tipe?.value || '—';
            if (statusSummary) statusSummary.textContent = status?.value || '—';
            if (fasilitasCount) fasilitasCount.textContent = checks.filter((c) => c.checked).length;
        };

        [nomorKamar, tipe, harga, status].forEach((el) => el?.addEventListener('input', syncKamar));
        [tipe, status].forEach((el) => el?.addEventListener('change', syncKamar));
        checks.forEach((c) => c.addEventListener('change', syncKamar));
        syncKamar();
    }

    /* Highlight baris tabel */
    document.querySelectorAll('[data-href]').forEach((row) => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, form, input, select')) return;
            window.location.href = row.dataset.href;
        });
    });
})();
