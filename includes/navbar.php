<?php
/**
 * College Event Management System
 * Shared Navbar Component
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth-check.php';

$user = get_logged_user();
?>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo url(); ?>">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-2" style="width: 38px; height: 38px;">
                <i class="bi bi-mortarboard-fill fs-5"></i>
            </span>
            <span class="fw-bold font-serif tracking-tight"><?php echo SITE_NAME; ?></span>
            <span class="badge bg-light text-primary border border-primary-subtle rounded-pill d-none d-sm-inline ms-1 px-2 py-1 small">University Portal</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link fw-medium" href="<?php echo url(); ?>">
                        <i class="bi bi-house me-1"></i> Home
                    </a>
                </li>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-medium" href="<?php echo $user['role'] === 'admin' ? url('admin/events.php') : url('student/events.php'); ?>">
                            <i class="bi bi-calendar-event me-1"></i> Browse Events
                        </a>
                    </li>
                    <?php if ($user['role'] === 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link fw-medium" href="<?php echo url('student/my-registrations.php'); ?>">
                                <i class="bi bi-ticket-perforated me-1"></i> My Registrations
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link fw-medium" href="<?php echo url('auth/student-login.php'); ?>" title="Login required to browse events">
                            <i class="bi bi-lock me-1 text-muted"></i> Browse Events
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary theme-toggle-btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" aria-label="Toggle theme" title="Toggle Light/Dark Mode">
                    <i class="bi bi-moon-stars-fill theme-icon"></i>
                </button>
                <?php if (is_logged_in()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2 py-1 px-3 rounded-pill" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5 text-primary"></i>
                            <span class="fw-medium text-dark small"><?php echo e($user['name']); ?></span>
                            <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary'; ?> text-uppercase" style="font-size: 0.65rem;">
                                <?php echo e($user['role']); ?>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="userMenuDropdown">
                            <?php if ($user['role'] === 'admin'): ?>
                                <li><a class="dropdown-item py-2" href="<?php echo url('admin/dashboard.php'); ?>"><i class="bi bi-speedometer2 me-2 text-primary"></i> Admin Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo url('admin/events.php'); ?>"><i class="bi bi-calendar-event me-2 text-primary"></i> Manage Events</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo url('admin/participants.php'); ?>"><i class="bi bi-people me-2 text-primary"></i> Participants</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2" href="<?php echo url('student/dashboard.php'); ?>"><i class="bi bi-speedometer2 me-2 text-primary"></i> Student Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo url('student/my-registrations.php'); ?>"><i class="bi bi-ticket-perforated me-2 text-primary"></i> My Registrations</a></li>
                                <li><a class="dropdown-item py-2" href="<?php echo url('student/profile.php'); ?>"><i class="bi bi-person-gear me-2 text-primary"></i> My Profile</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?php echo url('auth/logout.php'); ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?php echo url('auth/student-login.php'); ?>" class="btn btn-outline-primary rounded-pill px-3 py-1 fw-medium small">
                        <i class="bi bi-mortarboard me-1"></i> Student Login
                    </a>
                    <a href="<?php echo url('auth/admin-login.php'); ?>" class="btn btn-dark rounded-pill px-3 py-1 fw-medium small">
                        <i class="bi bi-shield-lock me-1"></i> Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

