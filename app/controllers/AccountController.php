<?php
require_once('app/config/database.php');
require_once('app/models/AccountModel.php');
require_once('app/models/ProductModel.php');
require_once('app/models/CategoryModel.php');

class AccountController {
    private $accountModel;
    private $db;

    public function __construct() {
        $this->db = (new Database())->getConnection();
        $this->accountModel = new AccountModel($this->db);
    }

    // Hiển thị Form đăng ký
    public function register() {
        if (AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }
        include_once 'app/views/account/register.php';
    }

    // Hiển thị Form đăng nhập
    public function login() {
        if (AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }
        include_once 'app/views/account/login.php';
    }

    // Xử lý lưu đăng ký tài khoản mới
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $username = trim($_POST['username'] ?? '');
            $fullName = trim($_POST['fullname'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirmpassword'] ?? '';
            $role = $_POST['role'] ?? 'user';
            
            $errors = [];
            if (empty($username)) $errors['username'] = "Vui lòng nhập tên đăng nhập!";
            if (empty($fullName)) $errors['fullname'] = "Vui lòng nhập họ và tên!";
            if (empty($email)) $errors['email'] = "Vui lòng nhập email!";
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Định dạng email chưa hợp lệ!";
            elseif ($this->accountModel->getAccountByEmail($email)) {
                $errors['email'] = "Email này đã được sử dụng!";
            }
            if (empty($password)) $errors['password'] = "Vui lòng nhập mật khẩu!";
            if ($password != $confirmPassword) $errors['confirmPass'] = "Mật khẩu và xác nhận chưa khớp!";
            
            if (!in_array($role, ['admin', 'user'])) $role = 'user';
            if ($this->accountModel->getAccountByUsername($username)) {
                $errors['account'] = "Tài khoản này đã tồn tại trong hệ thống!";
            }
            
            if (count($errors) > 0) {
                include_once 'app/views/account/register.php';
            } else {
                // Tạo mã xác thực email và lưu tài khoản chưa được kích hoạt (is_verified = 0)
                $verificationToken = bin2hex(random_bytes(16));
                $result = $this->accountModel->save($username, $fullName, $password, $role, $email, $verificationToken, 0);
                if ($result) {
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    // Lưu đường dẫn giả lập vào session để người dùng có thể nhấp vào liên kết trực tiếp trên trang web
                    $_SESSION['verification_mock_url'] = BASE_URL . "/Account/verify?token=" . $verificationToken;
                    $_SESSION['verification_mock_email'] = $email;
                    
                    $_SESSION['register_success'] = "Đăng ký tài khoản thành công! Email xác thực đã được gửi giả lập tới " . htmlspecialchars($email) . ". Hãy nhấp vào liên kết xác thực trên banner phía trên trang web để kích hoạt.";
                    header('Location: ' . BASE_URL . '/Account/login');
                    exit;
                } else {
                    $errors['system'] = "Đã xảy ra lỗi hệ thống khi lưu tài khoản.";
                    include_once 'app/views/account/register.php';
                }
            }
        }
    }

    // Xử lý Đăng xuất
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Xóa remember token trong DB
        if (isset($_SESSION['username'])) {
            $account = $this->accountModel->getAccountByUsername($_SESSION['username']);
            if ($account) {
                $this->accountModel->setRememberToken($account->id, null);
            }
        }
        
        unset($_SESSION['username']);
        unset($_SESSION['role']);
        unset($_SESSION['fullname']);
        unset($_SESSION['user_id']);
        unset($_SESSION['avatar']);
        session_destroy();
        
        // Xóa cookie remember_me
        setcookie('remember_me', '', time() - 3600, '/');
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        header('Location: ' . BASE_URL . '/Product');
        exit;
    }

    // Xử lý Đăng nhập
    public function checkLogin() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $rememberMe = isset($_POST['remember_me']);
            
            $account = $this->accountModel->getAccountByUsername($username);
            if ($account && password_verify($password, $account->password)) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }

                // Kiểm tra tài khoản bị khóa
                if (isset($account->is_locked) && $account->is_locked == 1) {
                    $error = "Tài khoản của bạn đã bị khóa bởi Quản trị viên!";
                    include_once 'app/views/account/login.php';
                    exit;
                }

                // Kiểm tra tài khoản chưa xác thực email
                if (isset($account->is_verified) && $account->is_verified == 0) {
                    $_SESSION['verification_mock_url'] = BASE_URL . "/Account/verify?token=" . $account->verification_token;
                    $_SESSION['verification_mock_email'] = $account->email;
                    $error = "Tài khoản của bạn chưa được xác thực email. Vui lòng nhấp vào liên kết xác thực giả lập ở banner phía trên!";
                    include_once 'app/views/account/login.php';
                    exit;
                }

                $_SESSION['username'] = $account->username;
                $_SESSION['role'] = $account->role;
                $_SESSION['fullname'] = $account->fullname;
                $_SESSION['user_id'] = $account->id;
                $_SESSION['avatar'] = $account->avatar ?? 'uploads/avatars/default.png';
                
                if ($rememberMe) {
                    $remToken = bin2hex(random_bytes(24));
                    $this->accountModel->setRememberToken($account->id, $remToken);
                    setcookie('remember_me', $remToken, time() + 3600 * 24 * 30, '/');
                } else {
                    $this->accountModel->setRememberToken($account->id, null);
                    setcookie('remember_me', '', time() - 3600, '/');
                }

                // Generate JWT Token and save to database
                require_once 'app/helpers/JWTHelper.php';
                $jwtToken = JWTHelper::generateToken($this->db, $account);
                // Set JWT token in cookie for future API requests
                setcookie('jwt_token', $jwtToken, time() + 3600, '/');

                // Return JSON response if requested via AJAX/API, else redirect
                if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'token' => $jwtToken, 'role' => $account->role]);
                    exit;
                }

                if ($account->role === 'admin') {
                    header('Location: ' . BASE_URL . '/Account/admin');
                } else {
                    header('Location: ' . BASE_URL . '/Product');
                }
                exit;
            } else {
                $error = $account ? "Mật khẩu nhập chưa chính xác!" : "Tên đăng nhập không tồn tại trên hệ thống!";
                include_once 'app/views/account/login.php';
                exit;
            }
        }
    }

    // --- CÁC PHƯƠNG THỨC MỚI QUẢN TRỊ ADMIN DASHBOARD ---

    // Trang chủ quản trị Admin Dashboard
    public function admin() {
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối. Bạn phải đăng nhập bằng tài khoản Quản trị viên!";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        $productModel = new ProductModel($this->db);
        $categoryModel = new CategoryModel($this->db);

        // Lấy sản phẩm, danh mục, và các tài khoản từ AccountModel
        $products = $productModel->getProducts();
        $categories = $categoryModel->getCategories();
        $users = $this->accountModel->getAccounts();

        // Lấy danh sách các đơn hàng và tổng tiền
        $queryOrders = "SELECT o.id, o.name, o.phone, o.address, o.created_at, o.status, a.username as account_name,
                               COALESCE((SELECT SUM(od.quantity * od.price) FROM order_details od WHERE od.order_id = o.id), 0) as total_amount
                        FROM orders o
                        LEFT JOIN account a ON o.user_id = a.id
                        ORDER BY o.created_at DESC";
        $stmtOrders = $this->db->prepare($queryOrders);
        $stmtOrders->execute();
        $orders = $stmtOrders->fetchAll(PDO::FETCH_OBJ);

        // Lấy chi tiết đơn đặt hàng phục vụ xem nhanh
        $orderDetails = [];
        foreach ($orders as $order) {
            $queryItems = "SELECT od.*, p.name as product_name, p.image as product_image
                           FROM order_details od
                           LEFT JOIN product p ON od.product_id = p.id
                           WHERE od.order_id = :order_id";
            $stmtItems = $this->db->prepare($queryItems);
            $stmtItems->execute([':order_id' => $order->id]);
            $orderDetails[$order->id] = $stmtItems->fetchAll(PDO::FETCH_OBJ);
        }

        include 'app/views/account/admin.php';
    }

    // Admin cập nhật vai trò của người dùng
    public function updateUserRole() {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $_POST['user_id'] ?? '';
            $role = $_POST['role'] ?? '';

            if (!empty($userId) && !empty($role)) {
                $this->accountModel->updateAccountRole($userId, $role);
            }
        }
        header('Location: ' . BASE_URL . '/Account/admin?tab=users');
        exit();
    }

    // Admin tạo tài khoản quản trị/thành viên mới
    public function createAdminByAdmin() {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $fullName = $_POST['fullname'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'admin';

            if (empty($username) || empty($fullName) || empty($password)) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['admin_user_error'] = "Vui lòng điền đầy đủ thông tin!";
                header('Location: ' . BASE_URL . '/Account/admin?tab=users');
                exit();
            }

            if (!in_array($role, ['admin', 'user'])) {
                $role = 'user';
            }

            if ($this->accountModel->getAccountByUsername($username)) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['admin_user_error'] = "Tên đăng nhập đã tồn tại!";
                header('Location: ' . BASE_URL . '/Account/admin?tab=users');
                exit();
            }

            $result = $this->accountModel->save($username, $fullName, $password, $role);
            if ($result) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['admin_user_success'] = "Tạo tài khoản mới thành công!";
            } else {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['admin_user_error'] = "Lỗi hệ thống khi lưu tài khoản.";
            }
        }
        header('Location: ' . BASE_URL . '/Account/admin?tab=users');
        exit();
    }

    // Admin xóa tài khoản thành viên
    public function deleteUser($id) {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $currentUsername = $_SESSION['username'] ?? '';
        $userToDelete = $this->accountModel->getAccountById($id);
        
        if ($userToDelete && $userToDelete->username !== $currentUsername) {
            $this->accountModel->deleteAccount($id);
        }

        header('Location: ' . BASE_URL . '/Account/admin?tab=users');
        exit();
    }

    // Admin cập nhật trạng thái đơn hàng
    public function updateOrderStatus() {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $orderId = $_POST['order_id'] ?? '';
            $status = $_POST['status'] ?? '';

            if (!empty($orderId) && !empty($status)) {
                $query = "UPDATE orders SET status = :status WHERE id = :id";
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $orderId);
                $stmt->execute();
            }
        }
        header('Location: ' . BASE_URL . '/Account/admin?tab=orders');
        exit();
    }

    // Admin thêm danh mục sản phẩm mới
    public function addCategory() {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';

            if (!empty($name)) {
                $query = "INSERT INTO category (name, description) VALUES (:name, :description)";
                $stmt = $this->db->prepare($query);
                $name = htmlspecialchars(strip_tags($name));
                $description = htmlspecialchars(strip_tags($description));
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->execute();
            }
        }
        header('Location: ' . BASE_URL . '/Account/admin?tab=categories');
        exit();
    }

    // --- CÁC PHƯƠNG THỨC MỚI CHO TRANG HỒ SƠ, QUÊN MẬT KHẨU, XÁC THỰC EMAIL, KHÓA TÀI KHOẢN ---

    // Hiển thị Trang Hồ Sơ Cá Nhân
    public function profile() {
        if (!AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Account/login');
            exit();
        }
        $account = $this->accountModel->getAccountByUsername($_SESSION['username']);
        include_once 'app/views/account/profile.php';
    }

    // Cập nhật thông tin Fullname và Email
    public function updateProfileInfo() {
        if (!AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Account/login');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullName = $_POST['fullname'] ?? '';
            $email = $_POST['email'] ?? '';
            $account = $this->accountModel->getAccountByUsername($_SESSION['username']);

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (empty($fullName) || empty($email)) {
                $_SESSION['profile_error'] = "Vui lòng nhập đầy đủ họ tên và email!";
            } else {
                // Kiểm tra trùng email
                $emailCheck = $this->accountModel->getAccountByEmail($email);
                if ($emailCheck && $emailCheck->id != $account->id) {
                    $_SESSION['profile_error'] = "Email này đã được sử dụng bởi tài khoản khác!";
                } else {
                    $result = $this->accountModel->updateProfile($account->id, $fullName, $email);
                    if ($result) {
                        $_SESSION['fullname'] = $fullName; // Cập nhật session
                        $_SESSION['profile_success'] = "Cập nhật thông tin cá nhân thành công!";
                    } else {
                        $_SESSION['profile_error'] = "Lỗi hệ thống khi cập nhật thông tin.";
                    }
                }
            }
        }
        header('Location: ' . BASE_URL . '/Account/profile?tab=info');
        exit();
    }

    // Cập nhật ảnh đại diện
    public function updateProfileAvatar() {
        if (!AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Account/login');
            exit();
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
            $file = $_FILES['avatar'];
            $account = $this->accountModel->getAccountByUsername($_SESSION['username']);

            // Validate file upload
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['profile_error'] = "Lỗi tải tệp lên hoặc kích thước quá giới hạn cho phép!";
            } elseif (!in_array($file['type'], $allowedTypes)) {
                $_SESSION['profile_error'] = "Định dạng tệp ảnh không hợp lệ (chỉ hỗ trợ JPG, PNG, GIF, WEBP)!";
            } else {
                $targetDir = 'uploads/avatars';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }

                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFileName = 'avatar_' . $account->id . '_' . time() . '.' . $extension;
                $targetFile = $targetDir . '/' . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $result = $this->accountModel->updateAvatar($account->id, $targetFile);
                    if ($result) {
                        $_SESSION['avatar'] = $targetFile; // Cập nhật session
                        $_SESSION['profile_success'] = "Cập nhật ảnh đại diện thành công!";
                    } else {
                        $_SESSION['profile_error'] = "Lỗi lưu thông tin ảnh đại diện.";
                    }
                } else {
                    $_SESSION['profile_error'] = "Lỗi khi lưu tệp ảnh lên máy chủ.";
                }
            }
        }
        header('Location: ' . BASE_URL . '/Account/profile?tab=avatar');
        exit();
    }

    // Thay đổi mật khẩu người dùng đang đăng nhập
    public function changePassword() {
        if (!AccountModel::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/Account/login');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $account = $this->accountModel->getAccountByUsername($_SESSION['username']);

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $_SESSION['profile_error'] = "Vui lòng nhập đầy đủ tất cả các trường mật khẩu!";
            } elseif (!password_verify($currentPassword, $account->password)) {
                $_SESSION['profile_error'] = "Mật khẩu hiện tại chưa chính xác!";
            } elseif ($newPassword !== $confirmPassword) {
                $_SESSION['profile_error'] = "Mật khẩu mới và xác nhận mật khẩu không khớp!";
            } else {
                $result = $this->accountModel->updatePassword($account->id, $newPassword);
                if ($result) {
                    $_SESSION['profile_success'] = "Thay đổi mật khẩu thành công!";
                } else {
                    $_SESSION['profile_error'] = "Lỗi hệ thống khi cập nhật mật khẩu mới.";
                }
            }
        }
        header('Location: ' . BASE_URL . '/Account/profile?tab=password');
        exit();
    }

    // Xác thực tài khoản bằng Email Token
    public function verify() {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            die('Mã xác thực không hợp lệ');
        }

        $result = $this->accountModel->verifyEmail($token);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($result) {
            unset($_SESSION['verification_mock_url']);
            unset($_SESSION['verification_mock_email']);
            $_SESSION['register_success'] = "Xác thực email thành công! Tài khoản của bạn đã được kích hoạt. Hãy đăng nhập.";
        } else {
            $_SESSION['auth_error'] = "Liên kết xác thực đã hết hạn hoặc không tồn tại.";
        }
        header('Location: ' . BASE_URL . '/Account/login');
        exit();
    }

    // Hiển thị Form Quên mật khẩu
    public function forgotPassword() {
        include_once 'app/views/account/forgot_password.php';
    }

    // Xử lý gửi đường dẫn đặt lại mật khẩu giả lập
    public function sendResetLink() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $emailOrUser = trim($_POST['email_or_user'] ?? '');
            $account = $this->accountModel->getAccountByUsername($emailOrUser);
            if (!$account) {
                $account = $this->accountModel->getAccountByEmail($emailOrUser);
            }

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if ($account) {
                if (empty($account->email)) {
                    $_SESSION['forgot_error'] = "Tài khoản này chưa đăng ký email để khôi phục mật khẩu!";
                    header('Location: ' . BASE_URL . '/Account/forgotPassword');
                    exit();
                }

                $token = bin2hex(random_bytes(24));
                $this->accountModel->createPasswordReset($account->username, $token);

                $_SESSION['reset_mock_url'] = BASE_URL . "/Account/resetPassword?token=" . $token;
                $_SESSION['reset_mock_email'] = $account->email;
                $_SESSION['forgot_success'] = "Yêu cầu khôi phục thành công! Một email giả lập đã được gửi tới " . htmlspecialchars($account->email) . ". Vui lòng nhấp vào liên kết ở banner trên cùng.";
            } else {
                $_SESSION['forgot_error'] = "Không tìm thấy tên tài khoản hoặc email tương ứng!";
            }
        }
        header('Location: ' . BASE_URL . '/Account/forgotPassword');
        exit();
    }

    // Hiển thị Form Đặt lại mật khẩu
    public function resetPassword() {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            die('Mã đặt lại mật khẩu không hợp lệ');
        }

        $resetInfo = $this->accountModel->verifyPasswordResetToken($token);
        if (!$resetInfo) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['forgot_error'] = "Mã đặt lại mật khẩu đã hết hạn hoặc không tồn tại.";
            header('Location: ' . BASE_URL . '/Account/forgotPassword');
            exit();
        }

        include_once 'app/views/account/reset_password.php';
    }

    // Lưu mật khẩu mới đã đặt lại
    public function saveResetPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['token'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            if (empty($newPassword) || empty($confirmPassword) || empty($token)) {
                $_SESSION['reset_error'] = "Vui lòng điền đầy đủ các thông tin!";
                header('Location: ' . BASE_URL . '/Account/resetPassword?token=' . urlencode($token));
                exit();
            }

            if ($newPassword !== $confirmPassword) {
                $_SESSION['reset_error'] = "Xác nhận mật khẩu mới không khớp!";
                header('Location: ' . BASE_URL . '/Account/resetPassword?token=' . urlencode($token));
                exit();
            }

            $result = $this->accountModel->resetPasswordByToken($token, $newPassword);
            if ($result) {
                unset($_SESSION['reset_mock_url']);
                unset($_SESSION['reset_mock_email']);
                $_SESSION['register_success'] = "Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.";
                header('Location: ' . BASE_URL . '/Account/login');
            } else {
                $_SESSION['forgot_error'] = "Mã đặt lại mật khẩu đã hết hạn hoặc xảy ra lỗi. Vui lòng thử lại!";
                header('Location: ' . BASE_URL . '/Account/forgotPassword');
            }
            exit();
        }
    }

    // Admin Khóa / Mở khóa tài khoản thành viên
    public function toggleLockUser() {
        if (!AccountModel::isAdmin()) {
            die('Truy cập bị từ chối');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = $_POST['user_id'] ?? '';
            $isLocked = $_POST['is_locked'] ?? 0;

            if (!empty($userId)) {
                $this->accountModel->toggleUserLock($userId, $isLocked);
            }
        }
        header('Location: ' . BASE_URL . '/Account/admin?tab=users');
        exit();
    }
}
?>