<?php
/**
 * College Event Management System
 * Student Sidebar Navigation
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth-check.php';

$current_page = basename($_SERVER['PHP_SELF']);
$user = get_logged_user();
?>
<!-- Mobile Overlay Backdrop -->
<div class="sidebar-backdrop"></div>

<!-- Student Sidebar -->
<aside class="dashboard-sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
        <a href="<?php echo url('student/dashboard.php'); ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="bg-primary text-white rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-mortarboard-fill fs-5"></i>
            </div>
            <div>
                <div class="fw-bold font-serif text-dark lh-1"><?php echo SITE_NAME; ?></div>
                <small class="text-primary fw-semibold" style="font-size: 0.75rem;">STUDENT PORTAL</small>
            </div>
        </a>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle-btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" aria-label="Toggle theme" title="Toggle Light/Dark Mode">
                <i class="bi bi-moon-stars-fill theme-icon"></i>
            </button>
            <button type="button" class="btn btn-sm btn-light border-0 d-lg-none" id="sidebarCloseBtn" onclick="document.querySelector('.dashboard-sidebar').classList.remove('show'); document.querySelector('.sidebar-backdrop').classList.remove('show');">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <!-- Student Profile Card -->
    <div class="sidebar-profile-card">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="sidebar-avatar">
                    <img src="<?php echo url('get-user-avatar.php?id=' . (int)($user['id'] ?? 0)); ?>" alt="Avatar" class="w-100 h-100" style="border-radius: 10px; object-fit: cover;">
                    <span class="avatar-status-dot" title="Active"></span>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate small text-dark"><?php echo e($user['name'] ?? 'Student'); ?></div>
                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                        <?php echo !empty($user['student_id']) ? e($user['student_id']) : e($user['department'] ?? 'Student'); ?>
                    </div>
                </div>
            </div>
            <a href="<?php echo url('student/profile.php'); ?>" class="sidebar-profile-edit flex-shrink-0" title="Edit Profile">
                <i class="bi bi-pencil-square"></i>
            </a>
        </div>
    </div>

    <!-- Navigation Menu Items -->
    <div class="sidebar-menu">
        <div class="sidebar-section-label">Portal Menu</div>

        <a href="<?php echo url('student/dashboard.php'); ?>" class="sidebar-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?php echo url('student/events.php'); ?>" class="sidebar-link <?php echo in_array($current_page, ['events.php', 'event-details.php']) ? 'active' : ''; ?>">
            <i class="bi bi-calendar-event"></i>
            <span>All Events</span>
        </a>

        <a href="<?php echo url('student/my-registrations.php'); ?>" class="sidebar-link <?php echo $current_page === 'my-registrations.php' ? 'active' : ''; ?>">
            <i class="bi bi-ticket-perforated"></i>
            <span>My Registrations</span>
        </a>

        <hr class="my-3 text-secondary opacity-25">

        <div class="sidebar-section-label">Account</div>

        <a href="<?php echo url('student/profile.php'); ?>" class="sidebar-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <i class="bi bi-person-gear"></i>
            <span>Edit Profile</span>
        </a>

        <a href="<?php echo url(); ?>" target="_blank" class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Public Home</span>
        </a>
    </div>

    <!-- Footer & Logout -->
    <div class="sidebar-footer">
        <a href="<?php echo url('auth/logout.php'); ?>" class="btn btn-sm btn-outline-danger w-100 d-flex align-items-center justify-content-center gap-2 fw-semibold mb-2">
            <i class="bi bi-box-arrow-right"></i>
            <span>Sign Out</span>
        </a>
        <div class="text-center text-muted" style="font-size: 0.72rem;">
            &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?> &bull; Student Portal
        </div>
    </div>
</aside>

