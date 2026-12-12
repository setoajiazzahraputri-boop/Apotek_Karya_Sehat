document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.querySelector('.admin-mobile-menu');
    const sidebar = document.querySelector('.admin-sidebar');

    menuButton?.addEventListener('click', () => {
        const isOpen = sidebar?.classList.toggle('is-open');
        menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.querySelectorAll('.admin-nav-item').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (link.getAttribute('href') === '#') {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('#dashboard-month, #dashboard-year').forEach((select) => {
        select.addEventListener('change', (event) => {
            event.currentTarget.form.requestSubmit();
        });
    });

    document.querySelectorAll('.order-row[data-order-url]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button')) {
                return;
            }

            window.location.assign(row.dataset.orderUrl);
        });

        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.assign(row.dataset.orderUrl);
            }
        });
    });

    const ordersFeedback = document.querySelector('#orders-feedback');
    document.querySelectorAll('[data-process-order]').forEach((button) => {
        button.addEventListener('click', () => {
            ordersFeedback.textContent = `Pesanan #${button.dataset.processOrder} siap diproses ke tahap pengemasan (simulasi).`;
            ordersFeedback.hidden = false;
        });
    });

    const verificationItems = [...document.querySelectorAll('.verification-check input')];
    const approveButton = document.querySelector('#approve-prescription');
    const reviewStatus = document.querySelector('#review-status');
    const verificationFeedback = document.querySelector('#verification-feedback');

    const updateApprovalState = () => {
        if (approveButton) {
            approveButton.disabled = !verificationItems.length || !verificationItems.every((item) => item.checked);
        }
    };

    verificationItems.forEach((item) => item.addEventListener('change', updateApprovalState));
    updateApprovalState();

    approveButton?.addEventListener('click', () => {
        if (approveButton.disabled) {
            return;
        }

        reviewStatus.textContent = 'Resep Disetujui (Mock)';
        reviewStatus.classList.add('complete');
        verificationFeedback.textContent = 'Resep disetujui untuk pesanan ini. Perubahan ini hanya simulasi dan belum disimpan ke database.';
        verificationFeedback.classList.remove('is-warning');
        verificationFeedback.hidden = false;
        approveButton.disabled = true;
    });

    document.querySelector('#request-upload')?.addEventListener('click', () => {
        reviewStatus.textContent = 'Menunggu Unggah Ulang';
        reviewStatus.classList.remove('complete');
        verificationFeedback.textContent = 'Permintaan unggah ulang resep dicatat sebagai simulasi. Pelanggan belum menerima notifikasi.';
        verificationFeedback.classList.add('is-warning');
        verificationFeedback.hidden = false;
    });

    let prescriptionZoom = 1;
    const prescriptionPaper = document.querySelector('#prescription-paper');
    document.querySelectorAll('[data-zoom]').forEach((button) => {
        button.addEventListener('click', () => {
            prescriptionZoom = Math.min(1.3, Math.max(0.8, prescriptionZoom + (button.dataset.zoom === 'in' ? 0.1 : -0.1)));
            prescriptionPaper?.style.setProperty('--prescription-zoom', prescriptionZoom.toFixed(1));
        });
    });

});
