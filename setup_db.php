<?php
require_once 'config.php';

try {
    // Read the schema file
    $sql = file_get_contents('schema.sql');
    
    // Execute the SQL commands
    $pdo->exec($sql);
    
    echo "Database setup completed successfully.\n";
    
    // Check if admin user exists, if not create default
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE email = 'admin@dinostock.ai'");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO users (id, name, email, role, status, last_login, password_hash) VALUES 
            ('usr_admin', 'Dino Admin', 'admin@dinostock.ai', 'Admin', 'Active', NOW(), 'hashed_password_placeholder')");
        echo "Default admin user created.\n";
    }
    
} catch (PDOException $e) {
    die("DB Setup Failed: " . $e->getMessage());
}
?>
