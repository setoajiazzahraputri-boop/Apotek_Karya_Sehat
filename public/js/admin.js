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

    document.querySelectorAll('[data-confirm-order-cancel]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Batalkan pesanan ini? Stok yang telah dipotong akan dikembalikan.')) {
                event.preventDefault();
            }
        });
    });

    const verificationItems = [...document.querySelectorAll('.verification-check input')];
    const approveButton = document.querySelector('#approve-prescription');

    const updateApprovalState = () => {
        if (approveButton) {
            approveButton.disabled = !verificationItems.length
                || !verificationItems.every((item) => item.checked)
                || approveButton.dataset.approvalAllowed !== 'true';
        }
    };

    verificationItems.forEach((item) => item.addEventListener('change', updateApprovalState));
    updateApprovalState();

    let prescriptionZoom = 1;
    const prescriptionPaper = document.querySelector('#prescription-paper');
    document.querySelectorAll('[data-zoom]').forEach((button) => {
        button.addEventListener('click', () => {
            prescriptionZoom = Math.min(1.3, Math.max(0.8, prescriptionZoom + (button.dataset.zoom === 'in' ? 0.1 : -0.1)));
            prescriptionPaper?.style.setProperty('--prescription-zoom', prescriptionZoom.toFixed(1));
        });
    });

    const inventory = document.querySelector('#medicine-inventory');
    const medicineList = document.querySelector('#medicine-list');
    if (inventory && medicineList) {
        const searchInput = document.querySelector('#medicine-search');
        const emptyState = document.querySelector('#medicine-empty-state');
        const dialog = document.querySelector('#medicine-dialog');
        const medicineForm = document.querySelector('#medicine-form');
        const dialogHeading = document.querySelector('#medicine-dialog-heading');
        const photoPreviewImage = document.querySelector('#medicine-photo-preview-image');
        const photoPreviewEmpty = document.querySelector('#medicine-photo-preview-empty');
        let currentPhotoUrl = '';
        let photoPreviewObjectUrl = null;

        const renderPhotoPreview = (url) => {
            if (photoPreviewObjectUrl && photoPreviewObjectUrl !== url) {
                URL.revokeObjectURL(photoPreviewObjectUrl);
                photoPreviewObjectUrl = null;
            }

            photoPreviewImage.hidden = !url;
            photoPreviewEmpty.hidden = Boolean(url);
            photoPreviewImage.removeAttribute('src');

            if (url) {
                photoPreviewImage.src = url;
            }
        };

        const closeDialog = () => {
            dialog.close();
            medicineForm.reset();
            currentPhotoUrl = '';
            renderPhotoPreview('');
        };

        const openDialog = (row = null) => {
            medicineForm.reset();
            currentPhotoUrl = row?.dataset.medicinePhotoUrl ?? '';
            renderPhotoPreview(currentPhotoUrl);
            medicineForm.action = row?.dataset.medicineUpdateUrl ?? medicineForm.dataset.storeUrl;
            medicineForm.elements._method.value = row ? 'PATCH' : '';
            dialogHeading.textContent = row ? 'Edit Data Obat' : 'Tambah Obat Baru';

            if (row) {
                medicineForm.elements.name.value = row.dataset.medicineName;
                medicineForm.elements.sku.value = row.dataset.medicineSku;
                medicineForm.elements.category.value = row.dataset.medicineCategory;
                medicineForm.elements.type.value = row.dataset.medicineType;
                medicineForm.elements.stock.value = row.dataset.medicineStock;
                medicineForm.elements.unit.value = row.dataset.medicineUnit;
                medicineForm.elements.price.value = row.dataset.medicinePrice;
                medicineForm.elements.sku.readOnly = true;
            } else {
                medicineForm.elements.sku.readOnly = false;
            }

            dialog.showModal();
            medicineForm.elements.name.focus();
        };

        medicineForm.elements.photo.addEventListener('change', () => {
            const [file] = medicineForm.elements.photo.files;
            if (file) {
                const photoUrl = URL.createObjectURL(file);
                renderPhotoPreview(photoUrl);
                photoPreviewObjectUrl = photoUrl;
            } else {
                renderPhotoPreview(currentPhotoUrl);
            }
        });

        document.querySelector('#add-medicine').addEventListener('click', () => openDialog());
        document.querySelectorAll('[data-close-medicine-dialog]').forEach((button) => {
            button.addEventListener('click', closeDialog);
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
        });
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.trim().toLocaleLowerCase('id');
            let visibleCount = 0;

            medicineList.querySelectorAll('[data-medicine-row]').forEach((row) => {
                const searchable = [
                    row.dataset.medicineName,
                    row.dataset.medicineSku,
                    row.dataset.medicineCategory,
                    row.dataset.medicineType,
                ].join(' ').toLocaleLowerCase('id');
                row.hidden = !searchable.includes(query);
                visibleCount += row.hidden ? 0 : 1;
            });

            emptyState.hidden = visibleCount > 0;
        });

        medicineList.addEventListener('click', (event) => {
            const button = event.target.closest('[data-medicine-action]');
            if (!button || button.dataset.medicineAction !== 'edit') {
                return;
            }

            openDialog(button.closest('[data-medicine-row]'));
        });

        document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(`Hapus ${form.dataset.confirmDelete} dari inventaris?`)) {
                    event.preventDefault();
                }
            });
        });

        medicineForm.addEventListener('submit', (event) => {
            if (!medicineForm.reportValidity()) {
                event.preventDefault();
            }
        });

        const profileForm = document.querySelector('#pharmacy-profile-form');
        profileForm?.addEventListener('submit', (event) => {
            if (!profileForm.reportValidity()) {
                event.preventDefault();
            }
        });

        const updateActiveMedicineSection = () => {
            const activeSection = window.location.hash === '#pharmacy-profile'
                ? 'pharmacy-profile'
                : 'medicine-inventory';

            document.querySelectorAll('[data-medicine-section]').forEach((link) => {
                const isActive = link.dataset.medicineSection === activeSection;
                link.classList.toggle('is-active', isActive);
                link.classList.toggle('inventory-nav-active', isActive);

                if (isActive) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        updateActiveMedicineSection();
        window.addEventListener('hashchange', updateActiveMedicineSection);
    }

    document.querySelectorAll('[data-order-report-period-form] select').forEach((select) => {
        select.addEventListener('change', () => {
            select.form.requestSubmit();
        });
    });

});
