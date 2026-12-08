<?php
// Database configuration
// Credentials are NOT stored in git.
// Copy db.local.example.php to db.local.php in this folder and fill in your values,
// or set the DB_HOST / DB_USER / DB_PASS / DB_NAME environment variables.
if (file_exists(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}
defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: '');
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') ?: '');
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: 'skspare_db');

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
    return $conn;
}

// Execute query and return results
function executeQuery($query, $params = []) {
    $conn = getDBConnection();

    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
        } else {
            $result = false;
        }
    } else {
        $result = $conn->query($query);
    }

    $conn->close();
    return $result;
}

// Insert data and return last insert ID
function insertData($query, $params = []) {
    $conn = getDBConnection();
    $stmt = $conn->prepare($query);

    if ($stmt) {
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_double($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $insert_id = $stmt->insert_id;
        $stmt->close();
        $conn->close();
        return $insert_id;
    }

    $conn->close();
    return false;
}

// Update or delete data
function executeUpdate($query, $params = []) {
    $conn = getDBConnection();
    $stmt = $conn->prepare($query);

    if ($stmt) {
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_double($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }
        $result = $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        return $affected_rows;
    }

    $conn->close();
    return false;
}

// Get setting value
function getSetting($key, $default = '') {
    $result = executeQuery("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['setting_value'];
    }
    return $default;
}

// Update setting value
function updateSetting($key, $value) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}
?>
