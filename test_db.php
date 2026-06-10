<?php
require_once 'app/config/database.php';
$db = (new Database())->getConnection();
$stmt = $db->query("SELECT * FROM user_tokens");
$tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['tokens' => $tokens]);
?>
