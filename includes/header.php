<?php
/**
 * College Event Management System
 * Shared Page Header Include
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth-check.php';

$title = isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_TITLE . ' - ' . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo url('assets/images/favicon.svg?v=1'); ?>">
    <link rel="shortcut icon" type="image/svg+xml" href="<?php echo url('assets/images/favicon.svg?v=1'); ?>">

    <!-- Prevent theme flash before CSS loads & provide global theme toggle -->
    <script>
        (function () {
            function getPreferredTheme() {
                try {
                    var saved = localStorage.getItem('eduevents-theme');
                    if (saved === 'light' || saved === 'dark') {
                        return saved;
                    }
                    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                        return 'dark';
                    }
                } catch (e) {}
                return 'light';
            }

            function applyTheme(theme) {
                var resolved = theme === 'dark' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-bs-theme', resolved);
                document.documentElement.style.colorScheme = resolved;
                var isDark = resolved === 'dark';
                var label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
                var buttons = document.querySelectorAll('.theme-toggle-btn');
                for (var i = 0; i < buttons.length; i++) {
                    var btn = buttons[i];
                    btn.setAttribute('aria-label', label);
                    btn.setAttribute('title', label);
                    var icon = btn.querySelector('i');
                    if (icon) {
                        icon.classList.remove('bi-moon-stars-fill', 'bi-sun-fill');
                        icon.classList.add(isDark ? 'bi-sun-fill' : 'bi-moon-stars-fill');
                    }
                }
            }

            window.toggleEduTheme = function () {
                var current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
                var next = current === 'dark' ? 'light' : 'dark';
                try {
                    localStorage.setItem('eduevents-theme', next);
                } catch (e) {}
                applyTheme(next);
            };

            applyTheme(getPreferredTheme());

            document.addEventListener('DOMContentLoaded', function () {
                applyTheme(document.documentElement.getAttribute('data-bs-theme') || getPreferredTheme());
            });

            document.addEventListener('click', function (e) {
                var btn = e.target && e.target.closest ? e.target.closest('.theme-toggle-btn') : null;
                if (btn) {
                    e.preventDefault();
                    window.toggleEduTheme();
                }
            });
        })();
    </script>

    <!-- Google Fonts: Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom Application CSS (v3.9 Cache Buster) -->
    <link rel="stylesheet" href="<?php echo url('assets/css/style.css?v=3.9'); ?>">
</head>
<body>

