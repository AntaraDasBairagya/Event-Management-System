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
                <div class="fw-bold text-dark lh-1"><?php echo SITE_NAME; ?></div>
                <small class="text-primary fw-semibold" style="font-size: 0.75rem;">STUDENT PORTAL</small>
            </div>
        </a>
        <button type="button" class="btn btn-sm btn-light border-0 d-lg-none" id="sidebarCloseBtn" onclick="document.querySelector('.dashboard-sidebar').classList.remove('show'); document.querySelector('.sidebar-backdrop').classList.remove('show');">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Student Profile Quick Card -->
    <div class="px-3 py-3 border-bottom bg-light">
        <div class="d-flex align-items-center gap-2">
            <div class="bg-primary-subtle text-primary border border-primary-subtle rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                <?php echo strtoupper(substr($user['name'] ?? 'S', 0, 1)); ?>
            </div>
            <div class="overflow-hidden">
                <div class="fw-semibold text-truncate small text-dark"><?php echo e($user['name'] ?? 'Student'); ?></div>
                <div class="text-muted small text-truncate" style="font-size: 0.725rem;">
                    <?php if (!empty($user['student_id'])): ?>
                        <span class="badge bg-secondary-subtle text-dark border me-1"><?php echo e($user['student_id']); ?></span>
                    <?php endif; ?>
                    <?php echo e($user['department'] ?? 'Student'); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Menu Items -->
    <div class="sidebar-menu">
        <div class="text-uppercase text-muted fw-bold px-3 mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Menu</div>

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

        <a href="<?php echo url('student/schedule.php'); ?>" class="sidebar-link <?php echo $current_page === 'schedule.php' ? 'active' : ''; ?>">
            <i class="bi bi-clock-history"></i>
            <span>Event Schedule</span>
        </a>

        <a href="<?php echo url('student/profile.php'); ?>" class="sidebar-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <i class="bi bi-person-gear"></i>
            <span>My Profile</span>
        </a>

        <hr class="my-3 text-secondary opacity-25">

        <a href="<?php echo url(); ?>" target="_blank" class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Public Home</span>
        </a>

        <a href="<?php echo url('auth/logout.php'); ?>" class="sidebar-link text-danger mt-3">
            <i class="bi bi-box-arrow-right text-danger"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Footer info in sidebar -->
    <div class="p-3 border-top text-center text-muted small mt-auto" style="font-size: 0.75rem;">
        <div>Academic Project &bull; 2026</div>
        <div>College Event Management</div>
    </div>
</aside>

