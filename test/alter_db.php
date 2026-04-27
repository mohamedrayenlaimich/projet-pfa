<?php
require_once 'includes/config.php';
try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("ALTER TABLE exercice ADD COLUMN videoUrl VARCHAR(255) DEFAULT NULL;");
    echo "Column added successfully.";
} catch(PDOException $e) {
    if ($e->getCode() == '42S21') { // Duplicate column
        echo "Column already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
