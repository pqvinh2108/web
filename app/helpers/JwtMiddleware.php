<?php
require_once 'app/helpers/JWTHelper.php';
require_once 'app/config/database.php';

class JwtMiddleware {
    
    // Xử lý xác thực Token
    public static function handleAuth($requiredRole = null) {
        $headers = apache_request_headers();
        $token = null;

        // Lấy token từ header Authorization
        if (isset($headers['Authorization'])) {
            $matches = [];
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                $token = $matches[1];
            }
        } 
        // Hoặc lấy từ cookie (tùy chọn)
        elseif (isset($_COOKIE['jwt_token'])) {
            $token = $_COOKIE['jwt_token'];
        }

        if (!$token) {
            self::sendError(401, 'Unauthorized: Không tìm thấy Token.');
        }

        $decoded = JWTHelper::decodeToken($token);

        if (!$decoded) {
            self::sendError(401, 'Unauthorized: Token sai hoặc đã hết hạn.');
        }

        // Kiểm tra db xem token có bị thu hồi chưa
        try {
            $db = (new Database())->getConnection();
            if ($db && !JWTHelper::isTokenActiveInDatabase($db, $decoded->data->user_id, $token)) {
                self::sendError(401, 'Unauthorized: Token không hợp lệ hoặc đã bị thu hồi.');
            }
        } catch (Exception $e) {
            // Nếu không thể kiểm tra DB, chỉ cần JWT hợp lệ là đủ
        }

        // Kiểm tra quyền (nếu yêu cầu)
        if ($requiredRole && $decoded->data->role !== $requiredRole) {
            self::sendError(403, 'Forbidden: Bạn không có quyền truy cập.');
        }

        return $decoded->data;
    }

    // Gửi lỗi HTTP chuẩn
    private static function sendError($statusCode, $message) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit();
    }
}
?>
