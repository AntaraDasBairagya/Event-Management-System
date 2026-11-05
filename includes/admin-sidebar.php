<?php
/**
 * College Event Management System
 * Admin Sidebar Navigation
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth-check.php';

$current_page = basename($_SERVER['PHP_SELF']);
$user = get_logged_user();
?>
<!-- Mobile Overlay Backdrop -->
<div class="sidebar-backdrop"></div>

<!-- Admin Sidebar -->
<aside class="dashboard-sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
        <a href="<?php echo url('admin/dashboard.php'); ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="bg-danger text-white rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-shield-lock-fill fs-5"></i>
            </div>
            <div>
                <div class="fw-bold text-dark lh-1"><?php echo SITE_NAME; ?></div>
                <small class="text-danger fw-semibold" style="font-size: 0.75rem;">ADMIN PANEL</small>
            </div>
        </a>
        <button type="button" class="btn btn-sm btn-light border-0 d-lg-none" id="sidebarCloseBtn" onclick="document.querySelector('.dashboard-sidebar').classList.remove('show'); document.querySelector('.sidebar-backdrop').classList.remove('show');">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Admin Profile Quick Card -->
    <div class="px-3 py-3 border-bottom bg-light">
        <div class="d-flex align-items-center gap-2">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                <?php echo strtoupper(substr($user['name'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="overflow-hidden">
                <div class="fw-semibold text-truncate small text-dark"><?php echo e($user['name'] ?? 'Administrator'); ?></div>
                <div class="text-muted small text-truncate" style="font-size: 0.725rem;"><?php echo e($user['email'] ?? ''); ?></div>
            </div>
        </div>
    </div>

    <!-- Navigation Menu Items -->
    <div class="sidebar-menu">
        <div class="text-uppercase text-muted fw-bold px-3 mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Navigation</div>

        <a href="<?php echo url('admin/dashboard.php'); ?>" class="sidebar-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?php echo url('admin/events.php'); ?>" class="sidebar-link <?php echo in_array($current_page, ['events.php', 'add-event.php', 'edit-event.php']) ? 'active' : ''; ?>">
            <i class="bi bi-calendar3"></i>
            <span>Manage Events</span>
        </a>

        <a href="<?php echo url('admin/participants.php'); ?>" class="sidebar-link <?php echo $current_page === 'participants.php' ? 'active' : ''; ?>">
            <i class="bi bi-people"></i>
            <span>Participants</span>
        </a>

        <a href="<?php echo url('admin/schedules.php'); ?>" class="sidebar-link <?php echo $current_page === 'schedules.php' ? 'active' : ''; ?>">
            <i class="bi bi-clock-history"></i>
            <span>Event Schedule</span>
        </a>

        <hr class="my-3 text-secondary opacity-25">

        <div class="text-uppercase text-muted fw-bold px-3 mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Quick Actions</div>

        <a href="<?php echo url('admin/add-event.php'); ?>" class="sidebar-link text-primary <?php echo $current_page === 'add-event.php' ? 'active' : ''; ?>">
            <i class="bi bi-plus-circle text-primary"></i>
            <span>Add New Event</span>
        </a>

        <a href="<?php echo url(); ?>" target="_blank" class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View Public Site</span>
        </a>

        <a href="<?php echo url('auth/logout.php'); ?>" class="sidebar-link text-danger mt-3">
            <i class="bi bi-box-arrow-right text-danger"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Footer info in sidebar -->
    <div class="p-3 border-top text-center text-muted small mt-auto" style="font-size: 0.75rem;">
        <div>Academic Project &bull; 2026</div>
        <div>PHP & MySQL (XAMPP)</div>
    </div>
</aside>

