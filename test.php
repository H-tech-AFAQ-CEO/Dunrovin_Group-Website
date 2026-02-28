<?php
// Simple PHP test
echo "PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br>";

// Test database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=luminary_journal", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Database connection: SUCCESS<br>";
    
    // Test if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . implode(", ", $tables) . "<br>";
    
} catch (PDOException $e) {
    echo "Database connection: FAILED - " . $e->getMessage() . "<br>";
}

// Check if .env file exists
if (file_exists('.env')) {
    echo ".env file: FOUND<br>";
} else {
    echo ".env file: NOT FOUND<br>";
}

// Check if config files exist
if (file_exists('config/database.php')) {
    echo "config/database.php: FOUND<br>";
} else {
    echo "config/database.php: NOT FOUND<br>";
}
?>
