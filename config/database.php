<?php
/**
 * College Event Management System
 * Database Connection using PHP MySQLi (Object-Oriented)
 */

require_once __DIR__ . '/config.php';

// Database Configuration Parameters
$db_host = '127.0.0.1';
$db_port = 3306;
$db_name = 'college_event_management';
$db_user = 'root';
$db_pass = ''; // Default XAMPP MySQL password is empty
$db_charset = 'utf8mb4';

// Enable MySQLi exception throwing for clean error catching
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Initialize MySQLi Object-Oriented Connection
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    $conn->set_charset($db_charset);
} catch (mysqli_sql_exception $e) {
    // If connection fails, display a user-friendly setup guide for XAMPP users
    $errorMessage = $e->getMessage();
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Connection Error - <?php echo SITE_NAME; ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center min-vh-100 py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 col-md-9">
                    <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="card-header bg-danger text-white py-3">
                            <h4 class="card-title mb-0 d-flex align-items-center">
                                <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                                MySQL Database Connection Required
                            </h4>
                        </div>
                        <div class="card-body p-4">
                            <p class="lead text-secondary mb-3">
                                The system could not connect to MySQL database <strong><?php echo htmlspecialchars($db_name); ?></strong> using <strong>MySQLi</strong>.
                            </p>
                            <div class="alert alert-warning py-2 mb-4">
                                <small class="font-monospace"><strong>Details:</strong> <?php echo htmlspecialchars($errorMessage); ?></small>
                            </div>
                            <h6 class="fw-bold mb-3"><i class="bi bi-tools me-1 text-primary"></i> Quick Setup Instructions for XAMPP:</h6>
                            <ol class="list-group list-group-numbered mb-4">
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">Start MySQL in XAMPP</div>
                                        Open <strong>XAMPP Control Panel</strong> and click <strong>Start</strong> next to MySQL and Apache.
                                    </div>
                                    <span class="badge bg-primary rounded-pill">Step 1</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">Open phpMyAdmin</div>
                                        Go to <a href="http://localhost/phpmyadmin" target="_blank" class="fw-semibold">http://localhost/phpmyadmin</a> in your browser.
                                    </div>
                                    <span class="badge bg-primary rounded-pill">Step 2</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">Import database.sql</div>
                                        Click <strong>Import</strong> in phpMyAdmin and choose the <code>database.sql</code> file from this project root.
                                    </div>
                                    <span class="badge bg-primary rounded-pill">Step 3</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">Refresh the Page</div>
                                        After importing, refresh this page or return to the <a href="<?php echo url(); ?>">Home Page</a>.
                                    </div>
                                    <span class="badge bg-success rounded-pill">Done</span>
                                </li>
                            </ol>
                            <div class="text-center">
                                <a href="javascript:location.reload()" class="btn btn-primary px-4 me-2">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Try Again
                                </a>
                                <a href="<?php echo url(); ?>" class="btn btn-outline-secondary px-3">
                                    Return to Home
                                </a>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 text-muted text-center py-3 small">
                            <?php echo SITE_TITLE; ?> &bull; MySQLi Connection &bull; XAMPP Local Development
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
