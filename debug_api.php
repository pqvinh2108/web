<?php
// Debug file - xoa sau khi test xong
$raw = file_get_contents('php://input');
$post = $_POST;
$method = $_SERVER['REQUEST_METHOD'];
$contentType = $_SERVER['CONTENT_TYPE'] ?? 'none';

header('Content-Type: application/json');
echo json_encode([
    'method' => $method,
    'content_type' => $contentType,
    'raw_input' => $raw,
    'post_data' => $post,
    'raw_length' => strlen($raw)
]);
?>
