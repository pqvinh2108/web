<?php
if (!defined('BASE_URL')) {
    define('BASE_URL', str_replace('/index.php', '', $_SERVER['SCRIPT_NAME']));
}
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhoneStore - Thế Giới Điện Thoại Chính Hãng</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 4 & FontAwesome -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #cb1c22; /* Đỏ FPT */
            --primary-hover: #a5171c;
            --primary-light: #fce8e9;
            --secondary: #212529; /* Đen FPT */
            --accent: #f59e0b;
            --accent-light: #fef3c7;
            --success: #10b981;
            --danger: #cb1c22;
            --warning: #f59e0b;
            
            --light: #f3f4f6; /* Nền xám nhạt */
            --dark: #212529;
            --card-bg: #ffffff;
            --text-main: #333333;
            --text-muted: #6c757d;
            --border-color: #e5e7eb;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow: 0 2px 10px rgba(0,0,0,0.05);
            --shadow-lg: 0 8px 16px rgba(0,0,0,0.08);
            
            --radius-sm: 4px; /* Bo góc vuông vắn hơn */
            --radius-md: 4px; 
            --radius-lg: 8px;
            --transition: all 0.2s ease-in-out;
        }

        body.dark-theme {
            --light: #121212;
            --dark: #f8fafc;
            --card-bg: #1e1e1e;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border-color: #333333;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.4);
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.6);
            background-color: var(--light);
        }

        body {
            background-color: var(--light);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: var(--transition);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Solid Navigation */
        .navbar-custom {
            background: var(--secondary);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1030;
            transition: var(--transition);
        }
        
        body.dark-theme .navbar-custom {
            background: #000;
        }

        .navbar-custom .navbar-brand {
            font-weight: 800;
            font-size: 24px;
            color: #ffffff !important;
            letter-spacing: -0.5px;
        }

        .navbar-custom .nav-link {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 16px !important;
            border-radius: var(--radius-sm);
            transition: var(--transition);
            margin: 0 2px;
            text-transform: uppercase;
        }

        .navbar-custom .nav-link:hover, 
        .navbar-custom .nav-item.active .nav-link {
            color: #ffffff !important;
            background-color: var(--primary);
        }

        body.dark-theme .navbar-custom .nav-link:hover,
        body.dark-theme .navbar-custom .nav-item.active .nav-link {
            color: #ffffff !important;
            background-color: var(--primary);
        }

        /* Search Bar */
        .search-container {
            position: relative;
            width: 320px;
        }

        .search-container input {
            background-color: #ffffff;
            border: none;
            border-radius: var(--radius-sm);
            padding: 10px 16px;
            padding-right: 45px;
            color: var(--text-main);
            font-size: 14px;
            width: 100%;
            transition: var(--transition);
        }

        .search-container input:focus {
            box-shadow: 0 0 0 2px var(--primary);
            outline: none;
        }

        .search-container button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: var(--secondary);
            color: #ffffff;
            border-radius: 4px;
            padding: 5px 12px;
            transition: var(--transition);
        }

        .search-container button:hover {
            background: var(--primary);
        }

        /* Cart Icon */
        .cart-icon-btn {
            position: relative;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.1);
            color: #ffffff;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            text-decoration: none !important;
        }

        .cart-icon-btn:hover {
            background: var(--primary);
            color: #ffffff;
        }
        
        body.dark-theme .cart-icon-btn:hover {
            background: var(--primary);
        }

        .cart-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background-color: var(--warning);
            color: #000;
            font-size: 11px;
            font-weight: 700;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--secondary);
            box-shadow: var(--shadow-sm);
        }

        /* Dark Mode Toggle */
        .theme-toggle-btn {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.1);
            color: #ffffff;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            margin-right: 10px;
        }

        .theme-toggle-btn:hover {
            background: rgba(255,255,255,0.25);
        }

        /* Buttons & Forms Premium styling */
        .btn-premium {
            background: var(--primary);
            color: white !important;
            border: 1px solid var(--primary);
            border-radius: var(--radius-sm);
            padding: 10px 24px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            transition: var(--transition);
        }

        .btn-premium:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        .btn-premium:active {
            transform: translateY(0);
        }

        .btn-outline-premium {
            background: rgba(255,255,255,0.1);
            color: #ffffff !important;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: var(--radius-sm);
            padding: 8px 16px;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-outline-premium:hover {
            background: rgba(255,255,255,0.2);
            color: #ffffff !important;
        }

        /* Card custom styling */
        .premium-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            overflow: hidden;
        }

        .premium-card:hover {
            border-color: #d1d5db;
            box-shadow: var(--shadow);
        }

        .main-content {
            flex: 1;
        }

        /* Dark mode dropdown custom styles */
        body.dark-theme .dropdown-menu {
            background-color: var(--card-bg) !important;
            border-color: var(--border-color) !important;
        }
        body.dark-theme .dropdown-item {
            color: var(--text-main) !important;
        }
        body.dark-theme .dropdown-item:hover {
            background-color: rgba(79, 70, 229, 0.15) !important;
            color: var(--primary) !important;
        }
        body.dark-theme .dropdown-divider {
            border-color: var(--border-color) !important;
        }
        /* Override Bootstrap elements */
        .text-primary {
            color: var(--primary) !important;
        }
        .btn-primary {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
            background-color: var(--primary-hover) !important;
            border-color: var(--primary-hover) !important;
        }
        .bg-primary {
            background-color: var(--primary) !important;
        }
        .badge-primary {
            background-color: var(--primary) !important;
            color: white !important;
        }
        .alert-primary {
            background-color: var(--primary-light) !important;
            border-color: var(--border-color) !important;
            color: var(--primary) !important;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container">
        <a class="navbar-brand" href="<?php echo BASE_URL; ?>/Product/">
            <i class="fa-solid fa-mobile-screen-button mr-2"></i>PhoneStore
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon" style="color: var(--text-main); display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-bars"></i></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/Account/admin') === false && strpos($_SERVER['REQUEST_URI'], '/Product/add') === false && strpos($_SERVER['REQUEST_URI'], '/Product/cart') === false) ? 'active' : ''; ?>">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/Product/">
                        <i class="fa-solid fa-store mr-1"></i> Cửa hàng
                    </a>
                </li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li class="nav-item <?php echo strpos($_SERVER['REQUEST_URI'], '/Account/admin') !== false ? 'active' : ''; ?>">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/Account/admin">
                            <i class="fa-solid fa-toolbox mr-1"></i> Quản lý
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center">
                <!-- Search -->
                <form class="search-container mr-3 d-none d-md-block" action="<?php echo BASE_URL; ?>/Product/search" method="GET">
                    <input type="search" name="keyword" placeholder="Tìm kiếm điện thoại, phụ kiện..." required value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>

                <!-- Theme Toggle -->
                <button class="theme-toggle-btn mr-2" id="themeToggle" title="Đổi giao diện Sáng/Tối">
                    <i class="fa-solid fa-moon" id="themeIcon"></i>
                </button>

                <!-- Cart Button -->
                <a class="cart-icon-btn mr-2" href="<?php echo BASE_URL; ?>/Product/cart" title="Giỏ hàng của bạn">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?php echo $cartCount; ?></span>
                    <?php endif; ?>
                </a>

                <!-- User/Auth Section -->
                <?php if (isset($_SESSION['username'])): ?>
                    <?php 
                    $hdrAvatar = !empty($_SESSION['avatar']) ? $_SESSION['avatar'] : 'uploads/avatars/default.png';
                    if (!file_exists($hdrAvatar) && strpos($hdrAvatar, 'http') !== 0) {
                        $hdrAvatar = 'https://via.placeholder.com/32?text=U';
                    } else if (strpos($hdrAvatar, 'http') !== 0) {
                        $hdrAvatar = BASE_URL . '/' . $hdrAvatar;
                    }
                    ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-premium dropdown-toggle d-flex align-items-center py-2 px-3" type="button" id="userMenuBtn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="height: 40px;">
                            <img src="<?php echo $hdrAvatar; ?>" alt="Avatar" class="rounded-circle mr-2" style="width: 24px; height: 24px; object-fit: cover;">
                            <span class="d-none d-lg-inline">Hi, <?php echo htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']); ?></span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right p-2 shadow-lg" aria-labelledby="userMenuBtn" style="border-radius: var(--radius-md); border: 1px solid var(--border-color); background-color: var(--card-bg); min-width: 200px;">
                            <div class="px-3 py-2 border-bottom mb-2 small text-muted">
                                Quyền: <strong><?php echo $_SESSION['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng'; ?></strong>
                            </div>
                            <a class="dropdown-item py-2 small font-weight-bold" href="<?php echo BASE_URL; ?>/Account/profile" style="border-radius: 4px; color: var(--text-main);"><i class="fa-regular fa-id-card mr-2 text-info"></i>Hồ sơ cá nhân</a>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a class="dropdown-item py-2 small font-weight-bold" href="<?php echo BASE_URL; ?>/Account/admin" style="border-radius: 4px; color: var(--text-main);"><i class="fa-solid fa-toolbox mr-2 text-primary"></i>Bảng điều khiển</a>
                                <a class="dropdown-item py-2 small font-weight-bold" href="<?php echo BASE_URL; ?>/Product/add" style="border-radius: 4px; color: var(--text-main);"><i class="fa-solid fa-plus mr-2 text-success"></i>Thêm sản phẩm</a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item py-2 small text-danger font-weight-bold" href="<?php echo BASE_URL; ?>/Account/logout" style="border-radius: 4px;"><i class="fa-solid fa-arrow-right-from-bracket mr-2"></i>Đăng xuất</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/Account/login" class="btn btn-outline-premium py-2 px-3 d-flex align-items-center justify-content-center" style="border-radius: var(--radius-md); font-size: 14px; height: 42px;">
                        <i class="fa-solid fa-arrow-right-to-bracket mr-1"></i> <span class="d-none d-lg-inline">Đăng nhập</span>
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<div class="container mt-5 main-content">

    <!-- GIẢ LẬP HỘP THƯ EMAIL (CHO HỌC TẬP VÀ CHẤM ĐIỂM DỄ DÀNG) -->
    <?php if (isset($_SESSION['verification_mock_url'])): ?>
        <div class="alert alert-info alert-dismissible fade show mb-4 border-0 shadow-sm animate-fade-in" role="alert" style="border-radius: var(--radius-md); font-weight: 500; font-size: 14px; background-color: #fef3c7; color: #d97706; border-left: 5px solid #d97706 !important;">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-envelope-open-text mr-3" style="font-size: 24px;"></i>
                <div class="text-left">
                    <strong>[GIẢ LẬP EMAIL]</strong> Hệ thống vừa gửi link xác thực tài khoản đến <u><?php echo htmlspecialchars($_SESSION['verification_mock_email']); ?></u>.<br>
                    Nhấp vào đây để kích hoạt tài khoản: 
                    <a href="<?php echo $_SESSION['verification_mock_url']; ?>" class="font-weight-bold text-underline text-danger" style="text-decoration: underline;"><?php echo $_SESSION['verification_mock_url']; ?></a>
                </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['reset_mock_url'])): ?>
        <div class="alert alert-info alert-dismissible fade show mb-4 border-0 shadow-sm animate-fade-in" role="alert" style="border-radius: var(--radius-md); font-weight: 500; font-size: 14px; background-color: #fef3c7; color: #d97706; border-left: 5px solid #d97706 !important;">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-envelope-open-text mr-3" style="font-size: 24px;"></i>
                <div class="text-left">
                    <strong>[GIẢ LẬP EMAIL]</strong> Hệ thống vừa gửi link khôi phục mật khẩu đến <u><?php echo htmlspecialchars($_SESSION['reset_mock_email']); ?></u>.<br>
                    Nhấp vào đây để đặt lại mật khẩu: 
                    <a href="<?php echo $_SESSION['reset_mock_url']; ?>" class="font-weight-bold text-underline text-danger" style="text-decoration: underline;"><?php echo $_SESSION['reset_mock_url']; ?></a>
                </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Thông báo lỗi phân quyền dùng chung -->
    <?php if (isset($_SESSION['auth_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--radius-md); font-weight: 500; font-size: 14px;">
            <i class="fa-solid fa-circle-exclamation mr-1"></i> <?php echo $_SESSION['auth_error']; unset($_SESSION['auth_error']); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>