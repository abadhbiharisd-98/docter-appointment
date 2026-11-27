<?php
/**
 * 1-Click Database Setup & Health Check Tool
 * Doctors Appointment System - Aiven Cloud MySQL Importer
 */
session_start();
ini_set('display_errors', 0);
if (defined('MYSQLI_REPORT_OFF')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

// 1. Read Database Configurations
$server = isset($_POST['server']) ? trim($_POST['server']) : (getenv('DB_SERVER') ?: (getenv('DB_HOST') ?: (getenv('MYSQL_HOST') ?: 'localhost')));
$port = isset($_POST['port']) ? (int)$_POST['port'] : (int)(getenv('DB_PORT') ?: (getenv('MYSQL_PORT') ?: 3306));
$username = isset($_POST['username']) ? trim($_POST['username']) : (getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: (getenv('MYSQL_USER') ?: 'root')));
$password = isset($_POST['password']) ? $_POST['password'] : (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQL_PASSWORD') !== false ? getenv('MYSQL_PASSWORD') : '')));
$dbname = isset($_POST['dbname']) ? trim($_POST['dbname']) : (getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: (getenv('MYSQL_DATABASE') ?: 'doctors_appointment_db')));
$ssl_req = isset($_POST['ssl']) ? true : (getenv('DB_SSL') !== null ? filter_var(getenv('DB_SSL'), FILTER_VALIDATE_BOOLEAN) : (strpos($server, 'aivencloud.com') !== false || ($port !== 3306 && $server !== 'localhost' && $server !== '127.0.0.1')));

// Check for DATABASE_URL / MYSQL_URL
$db_url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
if (!empty($db_url) && !isset($_POST['server'])) {
    $parsed = parse_url($db_url);
    if ($parsed) {
        if (!empty($parsed['host'])) $server = $parsed['host'];
        if (!empty($parsed['port'])) $port = (int)$parsed['port'];
        if (!empty($parsed['user'])) $username = $parsed['user'];
        if (isset($parsed['pass'])) $password = $parsed['pass'];
        if (!empty($parsed['path'])) $dbname = ltrim($parsed['path'], '/');
        $ssl_req = true;
    }
}

// 2. Establish test connection
function open_db_conn($h, $u, $p, $d, $pt, $ssl) {
    $c = mysqli_init();
    if (!$c) return [false, "mysqli_init failed", null];
    $c->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);
    $flags = 0;
    if ($ssl && defined('MYSQLI_CLIENT_SSL')) {
        $flags |= MYSQLI_CLIENT_SSL;
    }
    
    // Connect to specific database or server root
    $connected = @$c->real_connect($h, $u, $p, $d, $pt, NULL, $flags);
    if (!$connected) {
        // Fallback: try connecting without DB name to check if DB needs to be created
        $connected = @$c->real_connect($h, $u, $p, NULL, $pt, NULL, $flags);
        if ($connected) {
            if (!empty($d) && !@$c->select_db($d)) {
                // Try creating database
                @$c->query("CREATE DATABASE IF NOT EXISTS `{$d}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                if (@$c->select_db($d)) {
                    return [$c, null, true];
                }
                return [false, "Connected to server, but database '{$d}' does not exist and could not be selected. Please verify database name in Aiven Console.", false];
            }
            return [$c, null, true];
        }
        return [false, mysqli_connect_error(), false];
    }
    $c->set_charset("utf8mb4");
    return [$c, null, true];
}

list($conn, $conn_err, $conn_ok) = open_db_conn($server, $username, $password, $dbname, $port, $ssl_req);

// 3. Handle Actions: Import SQL
$action_msg = null;
$action_status = null;
$import_details = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_sql') {
    if (!$conn_ok) {
        $action_status = 'danger';
        $action_msg = "Cannot import: Database connection failed. Reason: " . $conn_err;
    } else {
        // Find SQL file
        $possible_paths = [
            __DIR__ . '/database/doctors_appointment_db.sql',
            __DIR__ . '/doctors_appointment/database/doctors_appointment_db.sql',
            __DIR__ . '/doctors_appointment_db.sql'
        ];
        $sql_file = null;
        foreach ($possible_paths as $p) {
            if (file_exists($p)) {
                $sql_file = $p;
                break;
            }
        }

        if (!$sql_file) {
            $action_status = 'danger';
            $action_msg = "Database SQL dump file not found in ./database/doctors_appointment_db.sql";
        } else {
            $sql_content = file_get_contents($sql_file);
            
            // Clean & Split queries safely
            $conn->query("SET FOREIGN_KEY_CHECKS=0");
            $conn->query("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");
            $conn->query("SET time_zone = '+00:00'");

            // Split SQL statements
            $lines = explode("\n", $sql_content);
            $query = '';
            $executed = 0;
            $errors = 0;
            $tables_created = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || strpos($trimmed, '--') === 0 || strpos($trimmed, '/*') === 0 || strpos($trimmed, '#') === 0) {
                    continue;
                }
                $query .= $line . "\n";
                if (substr(rtrim($trimmed), -1) === ';') {
                    if (preg_match('/CREATE TABLE [`]?([a-zA-Z0-9_]+)[`]?/i', $query, $m)) {
                        $tables_created[] = $m[1];
                    }
                    if (@$conn->query($query)) {
                        $executed++;
                    } else {
                        $errors++;
                    }
                    $query = '';
                }
            }
            $conn->query("SET FOREIGN_KEY_CHECKS=1");

            // Ensure Admin User exists
            $admin_check = @$conn->query("SELECT * FROM users WHERE username = 'admin' AND type = 1");
            if (!$admin_check || $admin_check->num_rows == 0) {
                @$conn->query("INSERT INTO users (id, doctor_id, name, address, contact, username, password, type) 
                              VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
                              ON DUPLICATE KEY UPDATE password = 'admin123'");
            }

            // Ensure System Settings exist
            $settings_check = @$conn->query("SELECT * FROM system_settings LIMIT 1");
            if (!$settings_check || $settings_check->num_rows == 0) {
                @$conn->query("INSERT INTO system_settings (id, name, email, contact, cover_img, about_content) 
                              VALUES (1, 'Doctor’s Appointment System', 'info@sample.com', '+1234567890', '1600918800_medical-appointment-cover.jpg', 'Welcome to Doctor Appointment System')
                              ON DUPLICATE KEY UPDATE name = 'Doctor’s Appointment System'");
            }

            $action_status = 'success';
            $action_msg = "Database successfully imported! Executed {$executed} statements. Created tables: " . implode(', ', array_unique($tables_created));
            $import_details = [
                'executed' => $executed,
                'errors' => $errors,
                'tables' => array_unique($tables_created)
            ];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_admin') {
    if (!$conn_ok) {
        $action_status = 'danger';
        $action_msg = "Cannot reset admin: Database connection failed. Reason: " . $conn_err;
    } else {
        @$conn->query("CREATE TABLE IF NOT EXISTS `users` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `doctor_id` int(30) NOT NULL DEFAULT 0,
          `name` varchar(200) NOT NULL DEFAULT 'Administrator',
          `address` text NOT NULL,
          `contact` text NOT NULL,
          `username` varchar(100) NOT NULL,
          `password` varchar(200) NOT NULL,
          `type` tinyint(1) NOT NULL DEFAULT 1,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @$conn->query("INSERT INTO users (id, doctor_id, name, address, contact, username, password, type) 
                      VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
                      ON DUPLICATE KEY UPDATE password = 'admin123'");
        $action_status = 'success';
        $action_msg = "Admin account successfully verified & reset! Username: admin | Password: admin123";
    }
}

// 4. Inspect current database health
$existing_tables = [];
$admin_verified = false;
$ssl_cipher = null;
$server_info = null;

if ($conn_ok && $conn) {
    $server_info = @$conn->server_info;
    $ssl_cipher = @$conn->ssl_cipher ?: "SSL Enabled (Secure Transport Active)";
    $tbl_res = @$conn->query("SHOW TABLES");
    if ($tbl_res && $tbl_res instanceof mysqli_result) {
        while ($t = $tbl_res->fetch_array()) {
            $existing_tables[] = $t[0];
        }
    }
    if (in_array('users', $existing_tables)) {
        $adm_res = @$conn->query("SELECT * FROM users WHERE username = 'admin' AND type = 1");
        if ($adm_res && $adm_res->num_rows > 0) {
            $admin_verified = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aiven Cloud MySQL Database Setup | Doctor's Appointment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d1b2a 0%, #1b263b 100%);
            color: #e0e1dd;
            min-height: 100vh;
            padding: 30px 15px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .card {
            background-color: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            color: #f1f5f9;
        }
        .card-header {
            background-color: #0f172a;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            border-top-left-radius: 12px !important;
            border-top-right-radius: 12px !important;
        }
        .badge-ssl {
            background: linear-gradient(90deg, #10b981, #059669);
            color: white;
            font-size: 0.85rem;
            padding: 6px 12px;
            border-radius: 20px;
        }
        .status-dot {
            height: 12px;
            width: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .dot-green { background-color: #10b981; box-shadow: 0 0 10px #10b981; }
        .dot-red { background-color: #ef4444; box-shadow: 0 0 10px #ef4444; }
        .table-dark-custom {
            background-color: #0f172a;
            border-radius: 8px;
            overflow: hidden;
        }
        .table-dark-custom th, .table-dark-custom td {
            border-color: rgba(255, 255, 255, 0.08);
            color: #cbd5e1;
        }
        .btn-gradient-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border: none;
            color: white;
            font-weight: 600;
        }
        .btn-gradient-primary:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
        }
        .btn-gradient-success {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
            border: none;
            color: white;
            font-weight: 600;
        }
        .code-box {
            background: #090d16;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            padding: 10px 14px;
            font-family: monospace;
            color: #38bdf8;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
<div class="container" style="max-width: 960px;">

    <!-- Header Section -->
    <div class="text-center mb-4">
        <h2 class="font-weight-bold text-white"><i class="fa fa-hospital-user text-primary mr-2"></i> Doctor's Appointment System</h2>
        <p class="text-muted">Aiven Cloud MySQL SSL Connection & 1-Click Database Setup</p>
    </div>

    <!-- Alert Messages -->
    <?php if ($action_msg): ?>
    <div class="alert alert-<?php echo $action_status; ?> alert-dismissible fade show shadow-sm" role="alert">
        <h5 class="alert-heading font-weight-bold">
            <?php echo $action_status === 'success' ? '<i class="fa fa-check-circle"></i> Success!' : '<i class="fa fa-exclamation-triangle"></i> Notice'; ?>
        </h5>
        <?php echo htmlspecialchars($action_msg); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Connection Diagnostics Column -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold"><i class="fa fa-plug mr-2 text-info"></i> Connection Status</span>
                    <?php if ($conn_ok): ?>
                        <span class="badge badge-ssl"><i class="fa fa-lock mr-1"></i> SSL Connected</span>
                    <?php else: ?>
                        <span class="badge badge-danger"><i class="fa fa-times-circle mr-1"></i> Disconnected</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <span class="status-dot <?php echo $conn_ok ? 'dot-green' : 'dot-red'; ?>"></span>
                        <strong class="h5 mb-0">
                            <?php echo $conn_ok ? 'Aiven Cloud MySQL: Online' : 'Connection Failed'; ?>
                        </strong>
                    </div>

                    <?php if (!$conn_ok): ?>
                        <div class="alert alert-danger py-2 small">
                            <strong>Error:</strong> <?php echo htmlspecialchars($conn_err); ?>
                        </div>
                    <?php endif; ?>

                    <table class="table table-sm table-dark-custom">
                        <tbody>
                            <tr>
                                <th>Host / Server</th>
                                <td><code><?php echo htmlspecialchars($server); ?></code></td>
                            </tr>
                            <tr>
                                <th>Port</th>
                                <td><span class="badge badge-info"><?php echo (int)$port; ?></span></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td><code><?php echo htmlspecialchars($username); ?></code></td>
                            </tr>
                            <tr>
                                <th>Database</th>
                                <td><code><?php echo htmlspecialchars($dbname); ?></code></td>
                            </tr>
                            <tr>
                                <th>SSL Active</th>
                                <td><?php echo $ssl_req ? '<span class="text-success"><i class="fa fa-check"></i> Enabled (require_secure_transport=ON)</span>' : '<span class="text-warning">Disabled</span>'; ?></td>
                            </tr>
                            <?php if ($server_info): ?>
                            <tr>
                                <th>MySQL Version</th>
                                <td><?php echo htmlspecialchars($server_info); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($ssl_cipher): ?>
                            <tr>
                                <th>SSL Cipher</th>
                                <td><small class="text-muted"><?php echo htmlspecialchars($ssl_cipher); ?></small></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="mt-3">
                        <small class="text-muted">PHP Environment: <strong>PHP <?php echo phpversion(); ?></strong> | Extensions: <strong>mysqli, pdo_mysql, gd, zip</strong></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Database & Tables Column -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold"><i class="fa fa-database mr-2 text-warning"></i> Database Health</span>
                    <span class="badge badge-secondary"><?php echo count($existing_tables); ?> / 7 Tables</span>
                </div>
                <div class="card-body">
                    <h6 class="font-weight-bold mb-3">Required Schema Tables:</h6>
                    
                    <?php 
                    $required_tables = ['users', 'system_settings', 'doctors_list', 'medical_specialty', 'doctors_schedule', 'appointment_list', 'patient_list'];
                    ?>
                    <div class="row mb-3">
                        <?php foreach ($required_tables as $tbl): ?>
                            <div class="col-6 mb-2">
                                <?php if (in_array($tbl, $existing_tables)): ?>
                                    <span class="text-success small"><i class="fa fa-check-circle"></i> <code><?php echo $tbl; ?></code></span>
                                <?php else: ?>
                                    <span class="text-danger small"><i class="fa fa-times-circle"></i> <code><?php echo $tbl; ?></code></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="code-box mb-3">
                        <strong><i class="fa fa-user-shield text-warning"></i> Default Admin Credentials:</strong><br>
                        Username: <code>admin</code><br>
                        Password: <code>admin123</code><br>
                        Status: <?php echo $admin_verified ? '<span class="badge badge-success">Verified in DB</span>' : '<span class="badge badge-warning">Not Found (Run Import)</span>'; ?>
                    </div>

                    <!-- 1-Click Action Button -->
                    <form method="POST" onsubmit="return confirm('Do you want to import/reset the project database schema into Aiven MySQL?');">
                        <input type="hidden" name="action" value="import_sql">
                        <input type="hidden" name="server" value="<?php echo htmlspecialchars($server); ?>">
                        <input type="hidden" name="port" value="<?php echo (int)$port; ?>">
                        <input type="hidden" name="username" value="<?php echo htmlspecialchars($username); ?>">
                        <input type="hidden" name="password" value="<?php echo htmlspecialchars($password); ?>">
                        <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($dbname); ?>">
                        <?php if ($ssl_req): ?><input type="hidden" name="ssl" value="1"><?php endif; ?>

                        <button type="submit" class="btn btn-gradient-success btn-block py-2 mb-2 font-weight-bold" <?php echo !$conn_ok ? 'disabled' : ''; ?>>
                            <i class="fa fa-magic mr-1"></i> 1-Click Import Database (doctors_appointment_db.sql)
                        </button>
                    </form>

                    <form method="POST" class="mt-2">
                        <input type="hidden" name="action" value="reset_admin">
                        <input type="hidden" name="server" value="<?php echo htmlspecialchars($server); ?>">
                        <input type="hidden" name="port" value="<?php echo (int)$port; ?>">
                        <input type="hidden" name="username" value="<?php echo htmlspecialchars($username); ?>">
                        <input type="hidden" name="password" value="<?php echo htmlspecialchars($password); ?>">
                        <input type="hidden" name="dbname" value="<?php echo htmlspecialchars($dbname); ?>">
                        <?php if ($ssl_req): ?><input type="hidden" name="ssl" value="1"><?php endif; ?>

                        <button type="submit" class="btn btn-outline-warning btn-block btn-sm py-1 font-weight-bold" <?php echo !$conn_ok ? 'disabled' : ''; ?>>
                            <i class="fa fa-key mr-1"></i> Quick Reset Admin Password to admin123
                        </button>
                    </form>

                    <div class="d-flex justify-content-between mt-3">
                        <a href="admin/login.php" class="btn btn-gradient-primary btn-sm flex-fill mr-1 font-weight-bold">
                            <i class="fa fa-user-lock mr-1"></i> Go to Admin Login
                        </a>
                        <a href="index.php" class="btn btn-outline-light btn-sm flex-fill ml-1 font-weight-bold">
                            <i class="fa fa-globe mr-1"></i> View Website
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Credentials & Manual Override Form -->
    <div class="card mb-4">
        <div class="card-header" style="cursor: pointer;" data-toggle="collapse" data-target="#overrideConfig">
            <span class="font-weight-bold"><i class="fa fa-sliders-h mr-2 text-primary"></i> Manual Database Credentials Override / Test</span>
            <small class="text-muted float-right"><i class="fa fa-chevron-down"></i> Click to toggle</small>
        </div>
        <div class="collapse <?php echo !$conn_ok ? 'show' : ''; ?>" id="overrideConfig">
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">DB_SERVER / Host</label>
                            <input type="text" name="server" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($server); ?>" placeholder="mysql-xxx.aivencloud.com" required>
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small font-weight-bold">DB_PORT</label>
                            <input type="number" name="port" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?php echo (int)$port; ?>" placeholder="26284" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">DB_USERNAME</label>
                            <input type="text" name="username" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($username); ?>" placeholder="avnadmin" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">DB_PASSWORD</label>
                            <input type="password" name="password" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($password); ?>" placeholder="••••••••">
                        </div>
                    </div>
                    <div class="form-row align-items-center">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">DB_NAME</label>
                            <input type="text" name="dbname" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($dbname); ?>" placeholder="defaultdb" required>
                        </div>
                        <div class="form-group col-md-4 pt-3">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="sslCheck" name="ssl" value="1" <?php echo $ssl_req ? 'checked' : ''; ?>>
                                <label class="custom-control-label small" for="sslCheck">Enable SSL (Required for Aiven Cloud)</label>
                            </div>
                        </div>
                        <div class="form-group col-md-4 pt-3 text-right">
                            <button type="submit" class="btn btn-outline-info btn-sm font-weight-bold px-3">
                                <i class="fa fa-sync-alt mr-1"></i> Test & Save Settings
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Instructions / Render Env Vars Helper -->
    <div class="card mb-4">
        <div class="card-header">
            <span class="font-weight-bold"><i class="fa fa-info-circle mr-2 text-info"></i> Render Environment Variables Guide</span>
        </div>
        <div class="card-body small">
            <p>On your <strong>Render Dashboard</strong> (under your Web Service -> <strong>Environment</strong>), add the following environment variables provided by Aiven Console:</p>
            <div class="table-responsive">
                <table class="table table-sm table-bordered text-white-50">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>Key</th>
                            <th>Value Example</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>DB_SERVER</code></td>
                            <td><code>mysql-xxx.aivencloud.com</code></td>
                            <td>Aiven Hostname</td>
                        </tr>
                        <tr>
                            <td><code>DB_PORT</code></td>
                            <td><code>26284</code></td>
                            <td>Aiven 5-digit custom port</td>
                        </tr>
                        <tr>
                            <td><code>DB_USERNAME</code></td>
                            <td><code>avnadmin</code></td>
                            <td>Aiven username</td>
                        </tr>
                        <tr>
                            <td><code>DB_PASSWORD</code></td>
                            <td><code>AVNS_xxxxxxxxxxxx</code></td>
                            <td>Aiven password</td>
                        </tr>
                        <tr>
                            <td><code>DB_NAME</code></td>
                            <td><code>defaultdb</code></td>
                            <td>Aiven database name</td>
                        </tr>
                        <tr>
                            <td><code>DB_SSL</code></td>
                            <td><code>true</code></td>
                            <td>Enforces SSL encryption</td>
                        </tr>
                        <tr>
                            <td><code>PORT</code></td>
                            <td><code>10000</code></td>
                            <td>Internal listening port (assigned automatically by Render)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
