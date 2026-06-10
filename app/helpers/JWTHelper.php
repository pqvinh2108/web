<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {
    private static $secretKey = 'PhoneStore@2026!SuperSecretJWTKey#ChangeInProduction$AaBbCcDd1234567890';
    private static $algorithm = 'HS256';

    // Sinh token và lưu vào database
    public static function generateToken($db, $user) {
        $issuedAt = time();
        $expire = $issuedAt + 3600; // Token hết hạn sau 1 giờ

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => [
                'user_id' => $user->id,
                'username' => $user->username,
                'role' => $user->role
            ]
        ];

        $token = JWT::encode($payload, self::$secretKey, self::$algorithm);

        // Lưu vào database (non-fatal nếu table chưa tồn tại)
        try {
            $query = "INSERT INTO user_tokens (user_id, token, expires_at) VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':user_id' => $user->id,
                ':token'   => $token
            ]);
        } catch (Exception $e) {
            // Bỏ qua lỗi DB, token vẫn được trả về
        }

        return $token;
    }

    // Giải mã token (không kiểm tra db, chỉ kiểm tra hợp lệ và hết hạn của JWT)
    public static function decodeToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(self::$secretKey, self::$algorithm));
            
            /*
            // Kiểm tra db xem token có bị thu hồi chưa (bỏ qua nếu DB lỗi)
            try {
                $db = (new Database())->getConnection();
                if ($db && !JWTHelper::isTokenActiveInDatabase($db, $decoded->data->user_id, $token)) {
                    self::sendError(401, 'Unauthorized: Token không hợp lệ hoặc đã bị thu hồi.');
                }
            } catch (Exception $e) {
                // Nếu không kiểm tra được DB, chỉ cần JWT hợp lệ là đủ
            }
            */
            
            return $decoded;
        } catch (Exception $e) {
            return null; // Token sai hoặc hết hạn
        }
    }

    // Kiểm tra token có hợp lệ trong database không (chưa bị revoke)
    public static function isTokenActiveInDatabase($db, $userId, $token) {
        $query = "SELECT * FROM user_tokens WHERE user_id = :user_id AND token = :token AND expires_at > NOW() LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':user_id' => $userId,
            ':token' => $token
        ]);
        return $stmt->fetch(PDO::FETCH_OBJ) ? true : false;
    }

    // Xóa/Thu hồi token (Đăng xuất)
    public static function revokeToken($db, $token) {
        $query = "DELETE FROM user_tokens WHERE token = :token";
        $stmt = $db->prepare($query);
        return $stmt->execute([':token' => $token]);
    }
}
?>
