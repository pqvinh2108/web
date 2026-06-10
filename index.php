<?php
require_once 'vendor/autoload.php';
if (!defined('BASE_URL')) {
    define('BASE_URL', str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']));
}

// Kiểm tra có phải API request không (để skip session và bảo toàn php://input)
$requestUrl = $_GET['url'] ?? '';
$isApiRequest = (strpos($requestUrl, 'api/') === 0 || strtolower(explode('/', $requestUrl)[0]) === 'api');

if (!$isApiRequest) {
    session_start();
    // Remember Me Auto-Login
    if (!isset($_SESSION['username']) && isset($_COOKIE['remember_me'])) {
        require_once 'app/config/database.php';
        try {
            $db = (new Database())->getConnection();
            if ($db) {
                $token = $_COOKIE['remember_me'];
                $stmt = $db->prepare("SELECT * FROM account WHERE remember_token = :token AND is_locked = 0 LIMIT 1");
                $stmt->execute([':token' => $token]);
                $user = $stmt->fetch(PDO::FETCH_OBJ);
                if ($user) {
                    $_SESSION['username'] = $user->username;
                    $_SESSION['role'] = $user->role;
                    $_SESSION['fullname'] = $user->fullname;
                    $_SESSION['user_id'] = $user->id;
                    $_SESSION['avatar'] = $user->avatar ?? 'uploads/avatars/default.png';
                }
            }
        } catch (Exception $e) {}
    }
}
require_once 'app/models/ProductModel.php';
require_once 'app/helpers/SessionHelper.php';
// Product/add
$url = $_GET['url'] ?? '';
$url = rtrim($url, '/');
$url = filter_var($url, FILTER_SANITIZE_URL);
$url = explode('/', $url);
// Xử lý API routing
if (isset($url[0]) && strtolower($url[0]) === 'api') {
    array_shift($url); // Loại bỏ 'api'
    $controllerName = isset($url[0]) && $url[0] != '' ? 'Api' . ucfirst($url[0]) . 'Controller' : 'ApiAuthController';
    
    // RESTful routing logic:
    $method = $_SERVER['REQUEST_METHOD'];
    $id = null;
    $action = 'index'; // Default
    
    if (isset($url[1]) && $url[1] != '') {
        if (is_numeric($url[1])) {
            // Trường hợp có ID (e.g. /api/categories/1)
            $id = $url[1];
            switch ($method) {
                case 'GET': $action = 'show'; break;
                case 'PUT': $action = 'update'; break;
                case 'DELETE': $action = 'destroy'; break;
            }
            // Đẩy id xuống làm tham số cho hàm
            $url[2] = $id; 
        } else {
            // Trường hợp Action (e.g. /api/auth/login)
            $action = str_replace('-', '_', $url[1]);
        }
    } else {
        // Không có $url[1] (e.g. /api/categories)
        if ($method === 'POST') {
            $action = 'create';
        } else if ($method === 'GET') {
            $action = 'index';
        }
    }
} else {
    // Kiểm tra phần đầu tiên của URL để xác định controller
    $controllerName = isset($url[0]) && $url[0] != '' ? ucfirst($url[0]) . 'Controller' : 'ProductController';
    // Kiểm tra phần thứ hai của URL để xác định action
    $action = isset($url[1]) && $url[1] != '' ? $url[1] : 'index';
}

// die ("controller=$controllerName - action=$action");

// Kiểm tra xem controller và action có tồn tại không
if (!file_exists('app/controllers/' . $controllerName . '.php')) {
// Xử lý không tìm thấy controller
die('Controller not found');
}
require_once 'app/controllers/' . $controllerName . '.php';
$controller = new $controllerName();
if (!method_exists($controller, $action)) {
// Xử lý không tìm thấy action
die('Action not found');
}
// Gọi action với các tham số còn lại (nếu có)
call_user_func_array([$controller, $action], array_slice($url, 2));