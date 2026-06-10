<?php
// Test trực tiếp php://input
$raw = file_get_contents('php://input');
header('Content-Type: application/json');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'none',
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? 'none',
    'raw_input' => $raw,
    'raw_length' => strlen($raw),
    'post_data' => $_POST,
]);
?>
