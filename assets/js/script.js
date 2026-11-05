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
});

