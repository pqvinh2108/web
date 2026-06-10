<?php
require_once 'app/models/CategoryModel.php';
require_once 'app/helpers/JWTHelper.php';
require_once 'app/helpers/JwtMiddleware.php';
require_once 'app/config/database.php';

class ApiCategoriesController {
    private $categoryModel;

    public function __construct() {
        $db = (new Database())->getConnection();
        $this->categoryModel = new CategoryModel($db);
    }

    private function sendResponse($statusCode, $data) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        return;
    }

    private function getJsonInput() {
        $input = file_get_contents('php://input');
        if (empty($input)) {
            return $_POST;
        }
        return json_decode($input, true) ?? [];
    }

    // GET /api/categories
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        $categories = $this->categoryModel->getCategories();
        return $this->sendResponse(200, ['data' => $categories]);
    }

    // GET /api/categories/{id}
    public function show($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        if (!$id) return $this->sendResponse(400, ['error' => 'Category ID is required']);
        
        $category = $this->categoryModel->getCategoryById($id);
        if ($category) {
            return $this->sendResponse(200, ['data' => $category]);
        }
        return $this->sendResponse(404, ['error' => 'Category not found']);
    }

    // POST /api/categories
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        
        // Yêu cầu quyền admin
        JwtMiddleware::handleAuth('admin');

        $input = $this->getJsonInput();
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        if (empty($name)) {
            return $this->sendResponse(400, ['error' => 'Category name is required']);
        }

        $result = $this->categoryModel->addCategory($name, $description);
        if ($result) {
            return $this->sendResponse(201, ['message' => 'Category created successfully']);
        }
        return $this->sendResponse(500, ['error' => 'Failed to create category']);
    }

    // PUT /api/categories/{id}
    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        if (!$id) return $this->sendResponse(400, ['error' => 'Category ID is required']);
        
        // Yêu cầu quyền admin
        JwtMiddleware::handleAuth('admin');

        $category = $this->categoryModel->getCategoryById($id);
        if (!$category) {
            return $this->sendResponse(404, ['error' => 'Category not found']);
        }

        $input = $this->getJsonInput();
        $name = isset($input['name']) ? trim($input['name']) : $category->name;
        $description = isset($input['description']) ? trim($input['description']) : $category->description;

        if (empty($name)) {
            return $this->sendResponse(400, ['error' => 'Category name cannot be empty']);
        }

        $result = $this->categoryModel->updateCategory($id, $name, $description);
        if ($result) {
            return $this->sendResponse(200, ['message' => 'Category updated successfully']);
        }
        return $this->sendResponse(500, ['error' => 'Failed to update category']);
    }

    // DELETE /api/categories/{id}
    public function destroy($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') return $this->sendResponse(405, ['error' => 'Method not allowed']);
        if (!$id) return $this->sendResponse(400, ['error' => 'Category ID is required']);

        // Yêu cầu quyền admin
        JwtMiddleware::handleAuth('admin');

        $category = $this->categoryModel->getCategoryById($id);
        if (!$category) {
            return $this->sendResponse(404, ['error' => 'Category not found']);
        }

        // Ràng buộc: Kiểm tra xem danh mục còn sản phẩm nào không
        if ($this->categoryModel->hasProducts($id)) {
            return $this->sendResponse(400, ['error' => 'Cannot delete category. There are still products in this category.']);
        }

        $result = $this->categoryModel->deleteCategory($id);
        if ($result) {
            return $this->sendResponse(200, ['message' => 'Category deleted successfully']);
        }
        return $this->sendResponse(500, ['error' => 'Failed to delete category']);
    }
}
?>
