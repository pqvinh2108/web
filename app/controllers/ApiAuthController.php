<?php
require_once 'app/config/database.php';
require_once 'app/models/AccountModel.php';
require_once 'app/helpers/JWTHelper.php';
require_once 'app/helpers/JwtMiddleware.php';
require_once 'app/helpers/MailHelper.php';

class ApiAuthController {
    private $db;
    private $accountModel;

    public function __construct() {
        // getConnection() tự động gọi initializeDatabase() bên trong
        $this->db = (new Database())->getConnection();
        $this->accountModel = new AccountModel($this->db);
    }

    private function sendResponse($statusCode, $data) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    private function getJsonInput() {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (is_array($data) && !empty($data)) {
            return $data;
        }
        // Fallback to $_POST for form-urlencoded
        if (!empty($_POST)) {
            return $_POST;
        }
        return [];
    }

    public function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        
        $input = $this->getJsonInput();
        $username = trim($input['username'] ?? '');
        $fullname = trim($input['fullname'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if (empty($username) || empty($fullname) || empty($email) || empty($password)) {
            return $this->sendResponse(400, ['error' => 'Missing required fields']);
        }

        if ($this->accountModel->getAccountByUsername($username)) {
            return $this->sendResponse(409, ['error' => 'Username already exists']);
        }
        
        if ($this->accountModel->getAccountByEmail($email)) {
            return $this->sendResponse(409, ['error' => 'Email already exists']);
        }

        $verificationToken = bin2hex(random_bytes(16));
        $result = $this->accountModel->save($username, $fullname, $password, 'user', $email, $verificationToken, 1); // Auto verify for API testing

        if ($result) {
            return $this->sendResponse(201, ['message' => 'User registered successfully']);
        } else {
            return $this->sendResponse(500, ['error' => 'Failed to register user']);
        }
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->sendResponse(405, ['error' => 'Method not allowed']);

        $input = $this->getJsonInput();
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if (empty($username) || empty($password)) {
            return $this->sendResponse(400, ['error' => 'Missing username or password']);
        }

        $account = $this->accountModel->getAccountByUsername($username);

        if (!$account) {
            return $this->sendResponse(401, ['error' => 'Invalid username or password']);
        }

        if (isset($account->is_locked) && $account->is_locked == 1) {
            return $this->sendResponse(403, ['error' => 'Account is locked due to too many failed login attempts']);
        }

        if (password_verify($password, $account->password)) {
            $this->accountModel->resetFailedAttempts($username);
            $token = JWTHelper::generateToken($this->db, $account);
            return $this->sendResponse(200, ['message' => 'Login successful', 'token' => $token, 'role' => $account->role]);
        } else {
            $this->accountModel->incrementFailedAttempts($username);
            $updatedAccount = $this->accountModel->getAccountByUsername($username);
            $remaining = 5 - (int)($updatedAccount->failed_attempts ?? 0);
            return $this->sendResponse(401, ['error' => 'Invalid username or password', 'remaining_attempts' => max(0, $remaining)]);
        }
    }

    public function me() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        $userPayload = JwtMiddleware::handleAuth();
        $account = $this->accountModel->getAccountById($userPayload->user_id);
        if ($account) {
            return $this->sendResponse(200, ['user' => $account]);
        }
        return $this->sendResponse(404, ['error' => 'User not found']);
    }

    public function profile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        $userPayload = JwtMiddleware::handleAuth();
        
        $input = $this->getJsonInput();
        $fullname = trim($input['fullname'] ?? '');
        $email = trim($input['email'] ?? '');

        if (empty($fullname) || empty($email)) {
            return $this->sendResponse(400, ['error' => 'Missing fullname or email']);
        }

        $result = $this->accountModel->updateProfile($userPayload->user_id, $fullname, $email);
        if ($result) {
            return $this->sendResponse(200, ['message' => 'Profile updated successfully']);
        }
        return $this->sendResponse(500, ['error' => 'Failed to update profile']);
    }

    public function change_password() {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        $userPayload = JwtMiddleware::handleAuth();
        
        $input = $this->getJsonInput();
        $oldPassword = $input['old_password'] ?? '';
        $newPassword = $input['new_password'] ?? '';

        if (empty($oldPassword) || empty($newPassword)) {
            return $this->sendResponse(400, ['error' => 'Missing old or new password']);
        }

        $account = $this->accountModel->getAccountByUsername($userPayload->username);
        if (!password_verify($oldPassword, $account->password)) {
            return $this->sendResponse(401, ['error' => 'Incorrect old password']);
        }

        $result = $this->accountModel->updatePassword($userPayload->user_id, $newPassword);
        if ($result) {
            return $this->sendResponse(200, ['message' => 'Password changed successfully']);
        }
        return $this->sendResponse(500, ['error' => 'Failed to change password']);
    }

    public function forgot_password() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        
        $input = $this->getJsonInput();
        $email = trim($input['email'] ?? '');

        if (empty($email)) {
            return $this->sendResponse(400, ['error' => 'Missing email']);
        }

        $account = $this->accountModel->getAccountByEmail($email);
        if ($account) {
            $token = bin2hex(random_bytes(24));
            $this->accountModel->createPasswordReset($account->username, $token);
            
            // Gửi email thực sự
            try {
                $isSent = MailHelper::sendResetPasswordEmail($email, $token);
                if ($isSent) {
                    return $this->sendResponse(200, ['message' => 'Password reset link sent to your email']);
                }
            } catch (Exception $e) {
                return $this->sendResponse(500, ['error' => 'Failed to send reset email. Detail: ' . $e->getMessage()]);
            }
            return $this->sendResponse(500, ['error' => 'Failed to send reset email. Please check SMTP configuration.']);
        }
        return $this->sendResponse(404, ['error' => 'Email not found']);
    }

    public function reset_password() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        
        $input = $this->getJsonInput();
        $token = trim($input['token'] ?? '');
        $newPassword = $input['new_password'] ?? '';

        if (empty($token) || empty($newPassword)) {
            return $this->sendResponse(400, ['error' => 'Missing token or new password']);
        }

        $result = $this->accountModel->resetPasswordByToken($token, $newPassword);
        if ($result) {
            return $this->sendResponse(200, ['message' => 'Password has been reset successfully']);
        }
        return $this->sendResponse(400, ['error' => 'Invalid or expired token']);
    }
}
?>
