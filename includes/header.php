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

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom Application CSS (v2.3 Cache Buster) -->
    <link rel="stylesheet" href="<?php echo url('assets/css/style.css?v=2.3'); ?>">
</head>
<body class="bg-light">

