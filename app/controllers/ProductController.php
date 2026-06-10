<?php
// Require necessary files
require_once('app/config/database.php');
require_once('app/models/ProductModel.php');
require_once('app/models/CategoryModel.php');
require_once('app/models/AccountModel.php');

class ProductController
{
    private $productModel;
    private $db;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->productModel = new ProductModel($this->db);
    }

    public function index()
    {
        $products = $this->productModel->getProducts();
        $categories = (new CategoryModel($this->db))->getCategories();
        include 'app/views/product/list.php';
    }

    public function show($id)
    {
        $product = $this->productModel->getProductById($id);
        if ($product) {
            include 'app/views/product/show.php';
        } else {
            echo "Không thấy sản phẩm.";
        }
    }

    public function add()
    {
        // Chặn người dùng không phải Admin
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối. Bạn phải là Quản trị viên để thực hiện thao tác này.";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        $categories = (new CategoryModel($this->db))->getCategories();
        include_once 'app/views/product/add.php';
    }

    public function save()
    {
        // Chặn người dùng không phải Admin
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối.";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? '';
            $category_id = $_POST['category_id'] ?? null;
            $image = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && $_FILES['image']['size'] > 0) {
                try {
                    $image = $this->uploadImage($_FILES['image']);
                } catch (Exception $e) {
                    $errors = [$e->getMessage()];
                    $categories = (new CategoryModel($this->db))->getCategories();
                    include 'app/views/product/add.php';
                    return;
                }
            } else {
                $image = $_POST['image_url'] ?? '';
            }
            $result = $this->productModel->addProduct($name, $description, $price, $category_id, $image);

            if (is_array($result)) {
                $errors = $result;
                $categories = (new CategoryModel($this->db))->getCategories();
                include 'app/views/product/add.php';
            } else {
                header('Location: ' . BASE_URL . '/Product');
                exit();
            }
        }
    }

    public function edit($id)
    {
        // Chặn người dùng không phải Admin
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối. Bạn phải là Quản trị viên để thực hiện thao tác này.";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        $product = $this->productModel->getProductById($id);
        $categories = (new CategoryModel($this->db))->getCategories();
        if ($product) {
            include 'app/views/product/edit.php';
        } else {
            echo "Không thấy sản phẩm.";
        }
    }

    public function update()
    {
        // Chặn người dùng không phải Admin
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối.";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? '';
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? '';
            $category_id = $_POST['category_id'] ?? null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                try {
                    $image = $this->uploadImage($_FILES['image']);
                } catch (Exception $e) {
                    $product = $this->productModel->getProductById($id);
                    $categories = (new CategoryModel($this->db))->getCategories();
                    $errors = [$e->getMessage()];
                    include 'app/views/product/edit.php';
                    return;
                }
            } else {
                $image = (!empty($_POST['image_url'])) ? $_POST['image_url'] : ($_POST['existing_image'] ?? '');
            }
            $edit = $this->productModel->updateProduct($id, $name, $description, $price, $category_id, $image);
            if ($edit === true) {
                header('Location: ' . BASE_URL . '/Product');
                exit();
            } elseif (is_array($edit)) {
                // Validation errors — hiển thị lại form sửa với lỗi
                $errors = $edit;
                $product = $this->productModel->getProductById($id);
                // Ghi đè dữ liệu product với giá trị người dùng vừa nhập để giữ lại input
                if ($product) {
                    $product->name = $name;
                    $product->description = $description;
                    $product->price = $price;
                    $product->category_id = $category_id;
                }
                $categories = (new CategoryModel($this->db))->getCategories();
                include 'app/views/product/edit.php';
            } else {
                $product = $this->productModel->getProductById($id);
                $categories = (new CategoryModel($this->db))->getCategories();
                $errors = ["Đã xảy ra lỗi khi lưu sản phẩm vào cơ sở dữ liệu. Vui lòng thử lại."];
                include 'app/views/product/edit.php';
            }
        }
    }

    public function delete($id)
    {
        // Chặn người dùng không phải Admin
        if (!AccountModel::isAdmin()) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['auth_error'] = "Quyền truy cập bị từ chối. Bạn phải là Quản trị viên để thực hiện thao tác này.";
            header('Location: ' . BASE_URL . '/Product');
            exit();
        }

        if ($this->productModel->deleteProduct($id)) {
            header('Location: ' . BASE_URL . '/Product');
        } else {
            echo "Đã xảy ra lỗi khi xóa sản phẩm.";
        }
    }

    private function uploadImage($file)
    {
        // Kiểm tra file có thực sự được chọn không
        if (!isset($file['tmp_name']) || $file['size'] <= 0) {
            throw new Exception("Không có file nào được chọn để tải lên.");
        }

        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Kiểm tra dung lượng tối đa 10MB
        if ($file["size"] > 10 * 1024 * 1024) {
            throw new Exception("Hình ảnh có kích thước quá lớn (tối đa 10MB).");
        }

        // Lấy MIME type thực của file (an toàn hơn chỉ dùng extension)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file["tmp_name"]);
        finfo_close($finfo);

        // Danh sách MIME type được phép
        $allowedMimes = [
            'image/jpeg'  => 'jpg',
            'image/jpg'   => 'jpg',
            'image/png'   => 'png',
            'image/gif'   => 'gif',
            'image/webp'  => 'webp',
            'image/bmp'   => 'bmp',
            'image/x-bmp' => 'bmp',
        ];

        if (!array_key_exists($mimeType, $allowedMimes)) {
            throw new Exception("Định dạng ảnh không được hỗ trợ. Chỉ chấp nhận: JPG, PNG, GIF, WebP, BMP.");
        }

        // Tạo tên file mới duy nhất dựa vào thời gian để tránh trùng tên
        $ext = $allowedMimes[$mimeType];
        $newFileName = 'product_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $target_file = $target_dir . $newFileName;

        if (!move_uploaded_file($file["tmp_name"], $target_file)) {
            throw new Exception("Có lỗi xảy ra khi lưu hình ảnh lên máy chủ.");
        }

        return $target_file;
    }

    // Chức năng Tìm kiếm sản phẩm
    public function search()
    {
        $keyword = $_GET['keyword'] ?? '';
        $products = $this->productModel->searchProducts($keyword);
        $categories = (new CategoryModel($this->db))->getCategories();
        include 'app/views/product/list.php';
    }

    // Chức năng Lọc sản phẩm theo danh mục
    public function category($categoryId)
    {
        $products = $this->productModel->getProductsByCategory($categoryId);
        $categories = (new CategoryModel($this->db))->getCategories();

        $activeCategory = null;
        foreach ($categories as $cat) {
            if ($cat->id == $categoryId) {
                $activeCategory = $cat;
                break;
            }
        }
        include 'app/views/product/list.php';
    }

    public function addToCart($id)
    {
        $product = $this->productModel->getProductById($id);
        if (!$product) {
            echo "Không tìm thấy sản phẩm.";
            return;
        }
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $color = isset($_GET['color']) && $_GET['color'] !== '' ? $_GET['color'] : 'Đen Nhám';
        $storage = isset($_GET['storage']) && $_GET['storage'] !== '' ? $_GET['storage'] : '128 GB';

        $cartKey = $id . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $color . '_' . $storage);

        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['quantity']++;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'id' => $id,
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => 1,
                'image' => $product->image,
                'color' => $color,
                'storage' => $storage
            ];
        }
        header('Location: ' . BASE_URL . '/Product/cart');
    }

    public function cart()
    {
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        include 'app/views/product/cart.php';
    }

    public function checkout()
    {
        include 'app/views/product/checkout.php';
    }

    public function processCheckout()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name = $_POST['name'];
            $phone = $_POST['phone'];
            $address = $_POST['address'];
            if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
                echo "Giỏ hàng trống.";
                return;
            }

            $this->db->beginTransaction();
            try {
                // Lấy user_id dựa trên tài khoản đang đăng nhập trong session (bảng account)
                $userId = null;
                if (isset($_SESSION['username'])) {
                    $queryAccount = "SELECT id FROM account WHERE username = :username";
                    $stmtAccount = $this->db->prepare($queryAccount);
                    $stmtAccount->execute([':username' => $_SESSION['username']]);
                    $account = $stmtAccount->fetch(PDO::FETCH_OBJ);
                    if ($account) {
                        $userId = $account->id;
                    }
                }
                
                $query = "INSERT INTO orders (user_id, name, phone, address, status) VALUES (:user_id, :name, :phone, :address, 'Đang xử lý')";

                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':user_id', $userId);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->execute();
                $order_id = $this->db->lastInsertId();

                $cart = $_SESSION['cart'];
                $invalidItems = [];

                foreach ($cart as $cartKey => $item) {
                    // Lấy product_id an toàn từ item['id']
                    $product_id = isset($item['id']) ? (int)$item['id'] : 0;

                    // Kiểm tra sản phẩm có tồn tại trong DB không
                    if ($product_id > 0) {
                        $checkStmt = $this->db->prepare("SELECT id FROM product WHERE id = :id");
                        $checkStmt->execute([':id' => $product_id]);
                        if (!$checkStmt->fetch()) {
                            $product_id = 0; // Sản phẩm đã bị xóa
                        }
                    }

                    if ($product_id <= 0) {
                        // Sản phẩm không hợp lệ — ghi lại tên để thông báo, bỏ qua
                        $invalidItems[] = $item['name'] ?? 'Sản phẩm không xác định';
                        continue;
                    }

                    $query = "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)";

                    $stmt = $this->db->prepare($query);
                    $stmt->bindParam(':order_id', $order_id);
                    $stmt->bindParam(':product_id', $product_id);
                    $stmt->bindParam(':quantity', $item['quantity']);
                    $stmt->bindParam(':price', $item['price']);
                    $stmt->execute();
                }

                unset($_SESSION['cart']);
                $this->db->commit();

                // Lưu thông báo sản phẩm lỗi (nếu có) vào session để hiển thị ở trang xác nhận
                if (!empty($invalidItems)) {
                    $_SESSION['order_skipped_items'] = $invalidItems;
                }

                header('Location: ' . BASE_URL . '/Product/orderConfirmation');
                exit();
            } catch (Exception $e) {
                $this->db->rollBack();
                include 'app/views/product/checkout.php';
                echo '<div class="container mt-3"><div class="alert alert-danger"><strong>Đã xảy ra lỗi khi xử lý đơn hàng.</strong> Vui lòng thử lại sau hoặc liên hệ hỗ trợ.</div></div>';
            }
        }
    }

    public function orderConfirmation()
    {
        include 'app/views/product/orderConfirmation.php';
    }
}
?>