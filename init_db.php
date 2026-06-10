<?php
require_once 'vendor/autoload.php';
require_once 'app/config/database.php';

$database = new Database();
$db = $database->getConnection();

if ($db) {
    // Tạo bảng user_tokens nếu chưa có
    $sql = "CREATE TABLE IF NOT EXISTS user_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token TEXT NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES account(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $db->exec($sql);

    // Kiểm tra số rows trong user_tokens
    $count = $db->query("SELECT COUNT(*) FROM user_tokens")->fetchColumn();
    echo json_encode(['status' => 'OK', 'user_tokens_count' => $count]);
} else {
    echo json_encode(['status' => 'DB Connection Failed']);
}
?>
