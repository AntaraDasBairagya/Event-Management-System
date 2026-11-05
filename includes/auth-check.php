<?php
/**
 * College Event Management System
 * Authentication & Role-Based Access Control (RBAC)
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Check if any user is currently logged in
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Get current user role ('admin' or 'student')
 */
function get_user_role(): ?string {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current logged in user details
 */
function get_logged_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'         => (int)$_SESSION['user_id'],
        'name'       => $_SESSION['name'] ?? '',
        'email'      => $_SESSION['email'] ?? '',
        'role'       => $_SESSION['role'] ?? '',
        'student_id' => $_SESSION['student_id'] ?? '',
        'department' => $_SESSION['department'] ?? '',
        'semester'   => $_SESSION['semester'] ?? ''
    ];
}

/**
 * Protect Admin pages - Only allows authenticated administrators
 */
function require_admin(): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access the Administrator Portal.');
        header('Location: ' . url('auth/admin-login.php'));
        exit;
    }

    if (get_user_role() !== 'admin') {
        set_flash('danger', 'Access denied! You do not have permission to access the Administrator Portal.');
        header('Location: ' . url('student/dashboard.php'));
        exit;
    }
}

/**
 * Protect Student pages - Only allows authenticated students
 */
function require_student(): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access the Student Portal.');
        header('Location: ' . url('auth/student-login.php'));
        exit;
    }

    if (get_user_role() !== 'student') {
        set_flash('danger', 'Access restricted! Administrators cannot register for events as students.');
        header('Location: ' . url('admin/dashboard.php'));
        exit;
    }
}

/**
 * Redirect logged in users away from login/registration pages
 */
function redirect_if_logged_in(): void {
    if (is_logged_in()) {
        if (get_user_role() === 'admin') {
            header('Location: ' . url('admin/dashboard.php'));
            exit;
        } else {
            header('Location: ' . url('student/dashboard.php'));
            exit;
        }
    }
}

