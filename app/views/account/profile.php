<?php include 'app/views/shares/header.php'; ?>

<?php
$activeTab = $_GET['tab'] ?? 'info';
$avatarPath = !empty($account->avatar) ? $account->avatar : 'uploads/avatars/default.png';
if (!file_exists($avatarPath) && strpos($avatarPath, 'http') !== 0) {
    $avatarPath = 'https://via.placeholder.com/150?text=No+Avatar';
} else if (strpos($avatarPath, 'http') !== 0) {
    $avatarPath = BASE_URL . '/' . $avatarPath;
}
?>

<div class="row justify-content-center mb-5">
    <div class="col-lg-10">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h1 class="font-weight-bold mb-1" style="color: var(--text-main); letter-spacing: -1px;">Hồ Sơ Cá Nhân</h1>
                <p class="text-muted mb-0">Quản lý thông tin tài khoản, ảnh đại diện và mật khẩu bảo mật của bạn</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/Product/" class="btn btn-outline-premium mt-2" style="border-radius: var(--radius-md);">
                <i class="fa-solid fa-store mr-2"></i> Quay lại cửa hàng
            </a>
        </div>

        <!-- Alerts -->
        <?php if (isset($_SESSION['profile_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4 animate-fade-in" role="alert" style="border-radius: var(--radius-md); font-weight: 500; font-size: 14px;">
                <i class="fa-solid fa-circle-check mr-1"></i> <?php echo $_SESSION['profile_success']; unset($_SESSION['profile_success']); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['profile_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4 animate-fade-in" role="alert" style="border-radius: var(--radius-md); font-weight: 500; font-size: 14px;">
                <i class="fa-solid fa-circle-exclamation mr-1"></i> <?php echo $_SESSION['profile_error']; unset($_SESSION['profile_error']); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Left Side: Avatar Card & Tab Links -->
            <div class="col-md-4 mb-4">
                <div class="premium-card p-4 text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <img src="<?php echo $avatarPath; ?>" alt="Avatar" class="rounded-circle img-thumbnail shadow-sm" style="width: 140px; height: 140px; object-fit: cover; border: 3px solid var(--border-color);">
                        <?php if (isset($account->role) && $account->role === 'admin'): ?>
                            <span class="badge badge-danger position-absolute px-2 py-1 font-weight-bold" style="bottom: 5px; right: 5px; font-size: 10px; border-radius: 4px; border: 2px solid var(--card-bg);">ADMIN</span>
                        <?php else: ?>
                            <span class="badge badge-secondary position-absolute px-2 py-1 font-weight-bold" style="bottom: 5px; right: 5px; font-size: 10px; border-radius: 4px; border: 2px solid var(--card-bg);">USER</span>
                        <?php endif; ?>
                    </div>
                    
                    <h5 class="font-weight-bold mb-1" style="color: var(--text-main);"><?php echo htmlspecialchars($account->fullname); ?></h5>
                    <p class="text-muted small mb-4">@<?php echo htmlspecialchars($account->username); ?></p>
                    
                    <hr class="my-3" style="border-color: var(--border-color);">
                    
                    <!-- Vertical Tab Links -->
                    <div class="nav flex-column nav-pills text-left" id="profileTabs" style="gap: 6px;">
                        <a class="nav-link py-3 px-3 font-weight-bold <?php echo $activeTab === 'info' ? 'active' : ''; ?>" href="?tab=info" style="border-radius: var(--radius-sm); transition: var(--transition);">
                            <i class="fa-regular fa-id-card mr-2"></i> Thông tin cá nhân
                        </a>
                        <a class="nav-link py-3 px-3 font-weight-bold <?php echo $activeTab === 'avatar' ? 'active' : ''; ?>" href="?tab=avatar" style="border-radius: var(--radius-sm); transition: var(--transition);">
                            <i class="fa-regular fa-image mr-2"></i> Thay đổi ảnh đại diện
                        </a>
                        <a class="nav-link py-3 px-3 font-weight-bold <?php echo $activeTab === 'password' ? 'active' : ''; ?>" href="?tab=password" style="border-radius: var(--radius-sm); transition: var(--transition);">
                            <i class="fa-solid fa-key mr-2"></i> Đổi mật khẩu
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Side: Tab Contents -->
            <div class="col-md-8 mb-4">
                <div class="premium-card p-4 text-left">
                    <div class="tab-content">
                        
                        <!-- TAB 1: INFO -->
                        <div class="tab-pane fade show <?php echo $activeTab === 'info' ? 'active' : ''; ?>">
                            <h4 class="font-weight-bold mb-4" style="color: var(--text-main); font-size: 18px;"><i class="fa-regular fa-id-card mr-2 text-primary"></i>Cập Nhật Thông Tin Cá Nhân</h4>
                            <form action="<?php echo BASE_URL; ?>/Account/updateProfileInfo" method="POST">
                                <div class="form-group mb-3">
                                    <label class="small font-weight-bold text-muted mb-2">TÊN ĐĂNG NHẬP (KHÔNG THỂ THAY ĐỔI)</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($account->username); ?>" readonly style="border-radius: var(--radius-sm); border-color: var(--border-color); background-color: var(--light); color: var(--text-muted); font-weight: 500; height: 44px;">
                                </div>
                                <div class="form-group mb-3">
                                    <label for="fullname" class="small font-weight-bold text-muted mb-2">HỌ VÀ TÊN</label>
                                    <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo htmlspecialchars($account->fullname); ?>" required style="border-radius: var(--radius-sm); border-color: var(--border-color); background: transparent; color: var(--text-main); font-weight: 500; height: 44px;">
                                </div>
                                <div class="form-group mb-4">
                                    <label for="email" class="small font-weight-bold text-muted mb-2">EMAIL LIÊN HỆ</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($account->email ?? ''); ?>" required style="border-radius: var(--radius-sm); border-color: var(--border-color); background: transparent; color: var(--text-main); font-weight: 500; height: 44px;">
                                    <?php if (isset($account->is_verified) && $account->is_verified == 1): ?>
                                        <small class="text-success font-weight-bold d-block mt-2"><i class="fa-solid fa-circle-check mr-1"></i>Email đã được xác thực</small>
                                    <?php else: ?>
                                        <small class="text-danger font-weight-bold d-block mt-2"><i class="fa-solid fa-circle-exclamation mr-1"></i>Email chưa xác thực</small>
                                    <?php endif; ?>
                                </div>
                                <button type="submit" class="btn btn-premium px-4 py-2 font-weight-bold" style="border-radius: var(--radius-md);">
                                    Lưu thay đổi
                                </button>
                            </form>
                        </div>

                        <!-- TAB 2: AVATAR -->
                        <div class="tab-pane fade show <?php echo $activeTab === 'avatar' ? 'active' : ''; ?>">
                            <h4 class="font-weight-bold mb-4" style="color: var(--text-main); font-size: 18px;"><i class="fa-regular fa-image mr-2 text-primary"></i>Thay Đổi Ảnh Đại Diện</h4>
                            <form action="<?php echo BASE_URL; ?>/Account/updateProfileAvatar" method="POST" enctype="multipart/form-data">
                                <div class="p-4 mb-4 rounded border text-center" style="background-color: var(--light); border-color: var(--border-color); border-style: dashed !important;">
                                    <i class="fa-solid fa-cloud-arrow-up fa-3x text-muted mb-3"></i>
                                    <h6 class="font-weight-bold mb-1">Chọn ảnh đại diện mới của bạn</h6>
                                    <p class="text-muted small mb-3">Hỗ trợ các định dạng tệp ảnh: JPG, PNG, GIF, WEBP</p>
                                    <input type="file" name="avatar" id="avatarInput" class="d-none" accept="image/*" required onchange="updateFileName(this)">
                                    <button type="button" class="btn btn-sm btn-light border font-weight-bold px-3 py-2" onclick="document.getElementById('avatarInput').click();">Chọn tệp ảnh</button>
                                    <div id="fileNameDisplay" class="small text-primary font-weight-bold mt-2"></div>
                                </div>
                                <button type="submit" class="btn btn-premium px-4 py-2 font-weight-bold" style="border-radius: var(--radius-md);">
                                    Tải ảnh lên
                                </button>
                            </form>
                        </div>

                        <!-- TAB 3: PASSWORD -->
                        <div class="tab-pane fade show <?php echo $activeTab === 'password' ? 'active' : ''; ?>">
                            <h4 class="font-weight-bold mb-4" style="color: var(--text-main); font-size: 18px;"><i class="fa-solid fa-key mr-2 text-primary"></i>Đổi Mật Khẩu Bảo Mật</h4>
                            <form action="<?php echo BASE_URL; ?>/Account/changePassword" method="POST">
                                <div class="form-group mb-3">
                                    <label for="current_password" class="small font-weight-bold text-muted mb-2">MẬT KHẨU HIỆN TẠI</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Nhập mật khẩu hiện tại" required style="border-radius: var(--radius-sm); border-color: var(--border-color); background: transparent; color: var(--text-main); font-weight: 500; height: 44px;">
                                </div>
                                <div class="form-group mb-3">
                                    <label for="new_password" class="small font-weight-bold text-muted mb-2">MẬT KHẨU MỚI</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Nhập mật khẩu mới" required style="border-radius: var(--radius-sm); border-color: var(--border-color); background: transparent; color: var(--text-main); font-weight: 500; height: 44px;">
                                </div>
                                <div class="form-group mb-4">
                                    <label for="confirm_password" class="small font-weight-bold text-muted mb-2">XÁC NHẬN MẬT KHẨU MỚI</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu mới" required style="border-radius: var(--radius-sm); border-color: var(--border-color); background: transparent; color: var(--text-main); font-weight: 500; height: 44px;">
                                </div>
                                <button type="submit" class="btn btn-premium px-4 py-2 font-weight-bold" style="border-radius: var(--radius-md);">
                                    Cập nhật mật khẩu
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    /* Styling vertical pills */
    .nav-pills .nav-link {
        color: var(--text-muted);
        background-color: transparent;
    }
    
    .nav-pills .nav-link:hover {
        color: var(--primary);
        background-color: var(--primary-light);
    }
    
    body.dark-theme .nav-pills .nav-link:hover {
        background-color: rgba(225, 29, 72, 0.15);
    }
    
    .nav-pills .nav-link.active {
        color: white !important;
        background: linear-gradient(135deg, var(--primary), var(--secondary)) !important;
        box-shadow: 0 4px 12px rgba(225, 29, 72, 0.25) !important;
    }
</style>

<script>
function updateFileName(input) {
    const display = document.getElementById('fileNameDisplay');
    if (input.files && input.files.length > 0) {
        display.innerHTML = `<i class="fa-solid fa-file-image mr-1"></i> Tệp đã chọn: <strong>${input.files[0].name}</strong>`;
    } else {
        display.innerHTML = "";
    }
}
</script>

<?php include 'app/views/shares/footer.php'; ?>
