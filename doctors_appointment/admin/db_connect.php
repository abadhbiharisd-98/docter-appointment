<?php
/**
 * Database Connection for Aiven Cloud MySQL & Localhost
 * Fully compatible with PHP 8.x, SSL Encryption & Cloud Custom Ports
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
    // If the database name might not exist yet, try connecting without DB name so db_setup.php can initialize it
    $connected = @$conn->real_connect($db_server, $db_username, $db_password, NULL, $db_port, NULL, $client_flags);
    if ($connected) {
        $db_selected = @$conn->select_db($db_name);
        if (!$db_selected) {
            $db_error = "Connected to server, but database '{$db_name}' not found. Please run db_setup.php.";
        }
    } else {
        $db_error = mysqli_connect_error();
    }
}

if ($conn && @$conn->ping()) {
    $conn->set_charset("utf8mb4");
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
