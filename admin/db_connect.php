<?php
/**
 * Database Connection for Aiven Cloud MySQL & Localhost
 * Fully compatible with PHP 8.x, SSL Encryption & Cloud Custom Ports
 * Auto-creates & seeds required schema tables on first connection.
 */

// Disable mysqli strict exceptions for graceful handling in PHP 8.1+
if (defined('MYSQLI_REPORT_OFF')) {
    @mysqli_report(MYSQLI_REPORT_OFF);
}

// 1. Read Environment Variables with fallbacks
$db_server = getenv('DB_SERVER') ?: (getenv('DB_HOST') ?: (getenv('MYSQL_HOST') ?: (getenv('MYSQLHOST') ?: 'localhost')));
$db_port = getenv('DB_PORT') ?: (getenv('MYSQL_PORT') ?: (getenv('MYSQLPORT') ?: 3306));
$db_username = getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: (getenv('MYSQL_USER') ?: (getenv('MYSQLUSER') ?: 'root')));
$db_password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQL_PASSWORD') !== false ? getenv('MYSQL_PASSWORD') : ''));
$db_name = getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: (getenv('MYSQL_DATABASE') ?: (getenv('MYSQLDATABASE') ?: 'doctors_appointment_db')));
$db_ssl = getenv('DB_SSL');
$db_ssl_ca = getenv('DB_SSL_CA') ?: (getenv('DB_CA_CERT') ?: null);
$base_url = getenv('BASE_URL') ?: '';

// Support full URI in DATABASE_URL or MYSQL_URL if provided
$database_url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
if (!empty($database_url)) {
    $parsed = parse_url($database_url);
    if ($parsed) {
        if (!empty($parsed['host'])) $db_server = $parsed['host'];
        if (!empty($parsed['port'])) $db_port = (int)$parsed['port'];
        if (!empty($parsed['user'])) $db_username = $parsed['user'];
        if (isset($parsed['pass'])) $db_password = $parsed['pass'];
        if (!empty($parsed['path'])) $db_name = ltrim($parsed['path'], '/');
        $db_ssl = 'true';
    }
}

$db_port = (int)$db_port;

// 2. Determine SSL mode (Aiven Cloud requires SSL / require_secure_transport=ON)
$use_ssl = false;
if ($db_ssl !== false && $db_ssl !== null && $db_ssl !== '') {
    $use_ssl = filter_var($db_ssl, FILTER_VALIDATE_BOOLEAN);
} else {
    // Auto-detect Aiven Cloud or remote host on custom high port
    if (strpos($db_server, 'aivencloud.com') !== false || ($db_port !== 3306 && $db_server !== 'localhost' && $db_server !== '127.0.0.1')) {
        $use_ssl = true;
    }
}

// 3. Initialize mysqli connection with SSL support
$conn = mysqli_init();
if (!$conn) {
    die("mysqli_init failed: Unable to allocate mysqli connection resource.");
}

// Connect timeout in seconds
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);

$client_flags = 0;
if ($use_ssl) {
    if (!empty($db_ssl_ca) && file_exists($db_ssl_ca)) {
        $conn->ssl_set(NULL, NULL, $db_ssl_ca, NULL, NULL);
    } else {
        // Enable SSL client flag for cloud connection (e.g. Aiven Cloud MySQL)
        if (defined('MYSQLI_CLIENT_SSL')) {
            $client_flags |= MYSQLI_CLIENT_SSL;
        }
    }
}

// 4. Connect to database
$connected = @$conn->real_connect($db_server, $db_username, $db_password, $db_name, $db_port, NULL, $client_flags);

$db_error = null;
if (!$connected) {
    // If connection with DB name failed, try connecting without DB name to auto-create it
    $connected = @$conn->real_connect($db_server, $db_username, $db_password, NULL, $db_port, NULL, $client_flags);
    if ($connected) {
        @$conn->query("CREATE DATABASE IF NOT EXISTS `{$db_name}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db_selected = @$conn->select_db($db_name);
        if (!$db_selected) {
            $db_error = "Connected to server, but database '{$db_name}' could not be selected.";
        }
    } else {
        $db_error = mysqli_connect_error();
    }
}

if ($conn && @$conn->ping()) {
    $conn->set_charset("utf8mb4");

    // Auto-create & seed required schema tables if not present
    $chk_table = @$conn->query("SHOW TABLES LIKE 'system_settings'");
    if (!$chk_table || $chk_table->num_rows == 0) {
        ensure_database_schema($conn);
    }
}

/**
 * Ensures all 7 tables and initial seeds exist in the active MySQL database.
 */
function ensure_database_schema($c) {
    if (!$c || !($c instanceof mysqli) || !@$c->ping()) return false;

    // 1. Table Definitions
    $tables = [
        "CREATE TABLE IF NOT EXISTS `users` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `doctor_id` int(30) NOT NULL DEFAULT 0,
          `name` varchar(200) NOT NULL DEFAULT 'Administrator',
          `address` text NOT NULL,
          `contact` text NOT NULL,
          `username` varchar(100) NOT NULL,
          `password` varchar(200) NOT NULL,
          `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=admin , 2 = doctor,3=patient',
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `system_settings` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `name` text NOT NULL,
          `email` varchar(200) NOT NULL,
          `contact` varchar(20) NOT NULL,
          `cover_img` text NOT NULL,
          `about_content` text NOT NULL,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `medical_specialty` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `name` text NOT NULL,
          `img_path` text NOT NULL,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `doctors_list` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `name` text NOT NULL,
          `name_pref` varchar(100) NOT NULL,
          `clinic_address` text NOT NULL,
          `contact` text NOT NULL,
          `email` text NOT NULL,
          `specialty_ids` text NOT NULL,
          `img_path` text NOT NULL,
          `date_created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `doctors_schedule` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `doctor_id` int(30) NOT NULL,
          `day` varchar(20) NOT NULL,
          `time_from` time NOT NULL,
          `time_to` time NOT NULL,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `patient_list` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `name` text NOT NULL,
          `address` text NOT NULL,
          `contact_no` varchar(30) NOT NULL,
          `date_created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `appointment_list` (
          `id` int(30) NOT NULL AUTO_INCREMENT,
          `doctor_id` int(30) NOT NULL,
          `patient_id` int(30) NOT NULL,
          `schedule` datetime NOT NULL,
          `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0= for verification, 1=confirmed,2= reschedule,3=done',
          `date_created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    foreach ($tables as $sql) {
        @$c->query($sql);
    }

    // 2. Ensure Admin User
    $admin = @$c->query("SELECT * FROM users WHERE username = 'admin'");
    if (!$admin || $admin->num_rows == 0) {
        @$c->query("INSERT INTO users (id, doctor_id, name, address, contact, username, password, type) 
                   VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
                   ON DUPLICATE KEY UPDATE password = 'admin123'");
    }

    // 3. Ensure System Settings
    $settings = @$c->query("SELECT * FROM system_settings LIMIT 1");
    if (!$settings || $settings->num_rows == 0) {
        @$c->query("INSERT INTO system_settings (id, name, email, contact, cover_img, about_content) 
                   VALUES (1, 'Doctor’s Appointment System', 'info@sample.com', '+1456 554 55623', '1600918800_medical-appointment-cover.jpg', 'Welcome to Doctor Appointment System')
                   ON DUPLICATE KEY UPDATE name = 'Doctor’s Appointment System'");
    }

    // 4. Ensure Medical Specialties
    $spec = @$c->query("SELECT COUNT(*) as cnt FROM medical_specialty");
    $spec_cnt = ($spec && $r = $spec->fetch_assoc()) ? (int)$r['cnt'] : 0;
    if ($spec_cnt == 0) {
        @$c->query("INSERT INTO `medical_specialty` (`id`, `name`, `img_path`) VALUES
        (1, 'Pediatrics', '1600909800_estetoscópio-dos-instrumentos-médicos-à-disposição-do-bebê-recém-nascido-57898568.jpg'),
        (3, 'Cardiology', '1600910100_human-heart-illustration-png-clip-art.png'),
        (4, 'Orthopaedics', '1600910640_human-anatomy-orthopedic-vector-16867686.jpg'),
        (5, 'Obstetrician/gynecologists', '1600910880_127-1272273_doctors-logo-black-and-white-vector-png-download.png'),
        (6, 'Neurologists', '1600910940_127-1272273_doctors-logo-black-and-white-vector-png-download.png')");
    }

    // 5. Ensure Doctors List
    $docs = @$c->query("SELECT COUNT(*) as cnt FROM doctors_list");
    $docs_cnt = ($docs && $r = $docs->fetch_assoc()) ? (int)$r['cnt'] : 0;
    if ($docs_cnt == 0) {
        @$c->query("INSERT INTO `doctors_list` (`id`, `name`, `name_pref`, `clinic_address`, `contact`, `email`, `specialty_ids`, `img_path`) VALUES
        (2, 'James Smith', 'M.D.', 'Sample Clinic Address', '+1456 554 55623', 'jsmith@sample.com', '[6,5]', '1600920480_d1.jpg'),
        (3, 'Claire Blake', 'M.D.', 'Sample Only', '+5465 555 623', 'cblake@sample.com', '[4,1]', '1600937100_1600924020_images.jpg')");
    }

    // 6. Ensure Doctors Schedule
    $sched = @$c->query("SELECT COUNT(*) as cnt FROM doctors_schedule");
    $sched_cnt = ($sched && $r = $sched->fetch_assoc()) ? (int)$r['cnt'] : 0;
    if ($sched_cnt == 0) {
        @$c->query("INSERT INTO `doctors_schedule` (`id`, `doctor_id`, `day`, `time_from`, `time_to`) VALUES
        (3, 2, 'Monday', '10:00:00', '17:00:00'),
        (4, 2, 'Wednesday', '10:00:00', '17:00:00'),
        (5, 3, 'Monday', '10:00:00', '15:00:00'),
        (6, 3, 'Tuesday', '10:00:00', '15:00:00'),
        (7, 3, 'Wednesday', '10:00:00', '15:00:00'),
        (8, 3, 'Thursday', '10:00:00', '15:00:00'),
        (9, 3, 'Friday', '10:00:00', '15:00:00')");
    }

    return true;
}

// Export config variables for installer or health checks
$GLOBALS['db_config'] = [
    'server' => $db_server,
    'port' => $db_port,
    'username' => $db_username,
    'database' => $db_name,
    'ssl' => $use_ssl,
    'connected' => ($connected && empty($db_error)),
    'error' => $db_error,
    'base_url' => $base_url
];
