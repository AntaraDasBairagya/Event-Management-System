/**
 * College Event Management System (EduEvents)
 * Client-side JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar Toggle
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const dashboardSidebar = document.querySelector('.dashboard-sidebar');
    const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

    if (sidebarToggleBtn && dashboardSidebar) {
        sidebarToggleBtn.addEventListener('click', function () {
            dashboardSidebar.classList.toggle('show');
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('show');
            }
        });
    }

    if (sidebarBackdrop && dashboardSidebar) {
        sidebarBackdrop.addEventListener('click', function () {
            dashboardSidebar.classList.remove('show');
            sidebarBackdrop.classList.remove('show');
        });
    }

    // 2. Image File Upload Preview
    const imageUploadInput = document.getElementById('bannerInput');
    const imagePreview = document.getElementById('bannerPreview');
    const previewContainer = document.getElementById('previewContainer');

    if (imageUploadInput && imagePreview) {
        imageUploadInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (max 5 MB)
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    alert('Selected image exceeds the 5 MB maximum limit. Please choose a smaller image.');
                    imageUploadInput.value = '';
                    return;
                }

                // Check file type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                if (!validTypes.includes(file.type)) {
                    alert('Invalid file format. Allowed formats: JPG, JPEG, PNG, WEBP.');
                    imageUploadInput.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    imagePreview.src = event.target.result;
                    if (previewContainer) {
                        previewContainer.classList.remove('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Confirm Delete Prompts
    const deleteButtons = document.querySelectorAll('.btn-confirm-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            const itemName = this.getAttribute('data-item-name') || 'this item';
            if (!confirm(`Are you sure you want to delete ${itemName}? This action cannot be undone.`)) {
                e.preventDefault();
            }
        });
    });

    // 4. Password Confirmation Validation
    const passwordForm = document.querySelector('.validate-password-match');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function (e) {
            const pass = document.getElementById('password');
            const confirmPass = document.getElementById('confirm_password');
            if (pass && confirmPass && pass.value !== confirmPass.value) {
                e.preventDefault();
                alert('Passwords do not match. Please re-enter matching passwords.');
                confirmPass.focus();
            }
        });
    }

    // 5. Automatic dismissal of success alerts after 6 seconds
    const autoDismissAlerts = document.querySelectorAll('.alert-success');
    autoDismissAlerts.forEach(function (alertElem) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertElem);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 6000);
    });

    // 6. Profile Avatar Live Preview
    const avatarInput = document.getElementById('avatarInput');
    const avatarPreviewImg = document.getElementById('avatarPreviewImg');
    if (avatarInput && avatarPreviewImg) {
        avatarInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
                alert('Please select a JPG, PNG, or WEBP image under 5 MB.');
                avatarInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                avatarPreviewImg.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // 7. Show/Hide Password Toggle Buttons
    const togglePasswordButtons = document.querySelectorAll('.toggle-password-btn');
    togglePasswordButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isHidden);
                icon.classList.toggle('bi-eye-slash', isHidden);
            }
        });
    });

    // 8. Dynamic Event Schedule Rows (Admin Add/Edit Event)
    const scheduleContainer = document.getElementById('scheduleRowsContainer');
    const addScheduleBtn = document.getElementById('addScheduleRowBtn');
    if (scheduleContainer && addScheduleBtn) {
        addScheduleBtn.addEventListener('click', function () {
            const eventDateInput = document.getElementById('event_date');
            const defaultDate = (eventDateInput && eventDateInput.value)
                ? eventDateInput.value
                : (addScheduleBtn.getAttribute('data-default-date') || '');

            const row = document.createElement('div');
            row.className = 'schedule-row p-3 rounded-3 border bg-light';
            row.innerHTML = `
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Session / Activity Name</label>
                        <input type="text" name="schedule_name[]" class="form-control form-control-sm" placeholder="e.g. First Panel Discussion">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Date</label>
                        <input type="date" name="schedule_date[]" class="form-control form-control-sm" value="${defaultDate}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Start Time</label>
                        <input type="time" name="schedule_start[]" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">End Time</label>
                        <input type="time" name="schedule_end[]" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <input type="text" name="schedule_desc[]" class="form-control form-control-sm flex-grow-1" placeholder="Brief description (optional)">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-schedule-row flex-shrink-0" title="Remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            `;
            scheduleContainer.appendChild(row);
        });

        scheduleContainer.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.remove-schedule-row');
            if (removeBtn) {
                const row = removeBtn.closest('.schedule-row');
                if (row) {
                    row.remove();
                }
            }
        });
    }
});

