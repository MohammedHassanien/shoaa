
<?php

require_once __DIR__ . '/backend/config/database.php';

try {
    $stmt = $pdo->query("SELECT current_database()");
    $db = $stmt->fetchColumn();

    echo "CONNECTED SUCCESSFULLY";
    echo "<br>Database: " . htmlspecialchars($db);

} catch (PDOException $e) {
    echo "DATABASE ERROR";
    error_log($e->getMessage());
}
?>