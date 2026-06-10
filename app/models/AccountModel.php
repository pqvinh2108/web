<?php
class AccountModel {
    private $conn;
    private $table_name = "account";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAccountByUsername($username) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = :username LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function save($username, $fullName, $password, $role = 'user', $email = '', $verificationToken = null, $isVerified = 0) {
        if ($this->getAccountByUsername($username)) {
            return false;
        }
        $query = "INSERT INTO " . $this->table_name . " SET username=:username, fullname=:fullname, password=:password, role=:role, email=:email, verification_token=:verification_token, is_verified=:is_verified";
        $stmt = $this->conn->prepare($query);
        $username = htmlspecialchars(strip_tags($username));
        $fullName = htmlspecialchars(strip_tags($fullName));
        $password = password_hash($password, PASSWORD_BCRYPT);
        $role = htmlspecialchars(strip_tags($role));
        $email = htmlspecialchars(strip_tags($email));
        
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":fullname", $fullName);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":role", $role);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":verification_token", $verificationToken);
        $stmt->bindParam(":is_verified", $isVerified);
        return $stmt->execute();
    }

    public function getAccountByEmail($email) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE email = :email LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    // Cập nhật thông tin hồ sơ
    public function updateProfile($id, $fullName, $email) {
        $query = "UPDATE " . $this->table_name . " SET fullname = :fullname, email = :email WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $fullName = htmlspecialchars(strip_tags($fullName));
        $email = htmlspecialchars(strip_tags($email));
        $stmt->bindParam(':fullname', $fullName);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Cập nhật ảnh đại diện
    public function updateAvatar($id, $avatarPath) {
        $query = "UPDATE " . $this->table_name . " SET avatar = :avatar WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $avatarPath = htmlspecialchars(strip_tags($avatarPath));
        $stmt->bindParam(':avatar', $avatarPath);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Cập nhật mật khẩu người dùng
    public function updatePassword($id, $newPassword) {
        $query = "UPDATE " . $this->table_name . " SET password = :password WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $hashedPass = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt->bindParam(':password', $hashedPass);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Khóa / Mở khóa tài khoản người dùng
    public function toggleUserLock($id, $isLocked) {
        $query = "UPDATE " . $this->table_name . " SET is_locked = :is_locked WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $isLocked = (int)$isLocked;
        $stmt->bindParam(':is_locked', $isLocked);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Tăng số lần đăng nhập sai
    public function incrementFailedAttempts($username) {
        $query = "UPDATE " . $this->table_name . " SET failed_attempts = failed_attempts + 1, last_failed_login = NOW() WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $account = $this->getAccountByUsername($username);
        if ($account && isset($account->failed_attempts) && $account->failed_attempts >= 5) {
            $this->toggleUserLock($account->id, 1);
        }
    }

    // Reset số lần đăng nhập sai
    public function resetFailedAttempts($username) {
        $query = "UPDATE " . $this->table_name . " SET failed_attempts = 0, last_failed_login = NULL WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        return $stmt->execute();
    }

    // Xác thực tài khoản bằng Email Token
    public function verifyEmail($token) {
        $query = "UPDATE " . $this->table_name . " SET is_verified = 1, verification_token = NULL WHERE verification_token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    // Lưu Remember Token
    public function setRememberToken($id, $token) {
        $query = "UPDATE " . $this->table_name . " SET remember_token = :token WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Tạo mã đặt lại mật khẩu quên
    public function createPasswordReset($username, $token) {
        $stmtDel = $this->conn->prepare("DELETE FROM password_resets WHERE username = :username");
        $stmtDel->execute([':username' => $username]);

        $query = "INSERT INTO password_resets SET username = :username, token = :token, expires_at = DATE_ADD(NOW(), INTERVAL 30 MINUTE)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':token', $token);
        return $stmt->execute();
    }

    // Xác thực mã khôi phục mật khẩu
    public function verifyPasswordResetToken($token) {
        $query = "SELECT * FROM password_resets WHERE token = :token AND expires_at > NOW() LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    // Đặt lại mật khẩu bằng mã khôi phục
    public function resetPasswordByToken($token, $newPassword) {
        $resetInfo = $this->verifyPasswordResetToken($token);
        if (!$resetInfo) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            $hashedPass = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmtUser = $this->conn->prepare("UPDATE " . $this->table_name . " SET password = :password WHERE username = :username");
            $stmtUser->execute([
                ':password' => $hashedPass,
                ':username' => $resetInfo->username
            ]);

            $stmtDel = $this->conn->prepare("DELETE FROM password_resets WHERE token = :token");
            $stmtDel->execute([':token' => $token]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    // --- CÁC PHƯƠNG THỨC MỚI ĐỂ PHỤC VỤ QUẢN TRỊ ---

    // Lấy thông tin tài khoản theo ID
    public function getAccountById($id) {
        $query = "SELECT id, username, fullname, role FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    // Lấy danh sách tất cả tài khoản
    public function getAccounts() {
        $query = "SELECT id, username, fullname, email, avatar, role, is_verified, is_locked, verification_token FROM " . $this->table_name . " ORDER BY role ASC, username ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Cập nhật quyền người dùng
    public function updateAccountRole($id, $role) {
        if ($role !== 'admin' && $role !== 'user') {
            return false;
        }
        $query = "UPDATE " . $this->table_name . " SET role = :role WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Xóa tài khoản người dùng
    public function deleteAccount($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Kiểm tra đăng nhập tĩnh
    public static function isLoggedIn() {
        return isset($_SESSION['username']);
    }

    // Kiểm tra quyền Admin tĩnh
    public static function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}
?>