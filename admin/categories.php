<?php
require_once __DIR__ . '/../config/functions.php';

Auth::requireAuth();

$db = db();
$message = '';
$messageType = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $categoryId = (int)$_GET['id'];
    $action = $_GET['action'];
    $csrfToken = $_GET['csrf_token'] ?? '';
    
    if (Security::validateCSRFToken($csrfToken)) {
        switch ($action) {
            case 'delete':
                $articleCount = $db->fetch("SELECT COUNT(*) as count FROM articles WHERE category_id = ?", [$categoryId])['count'];
                if ($articleCount > 0) {
                    $message = 'Cannot delete category with existing articles. Please move or delete articles first.';
                    $messageType = 'error';
                } else {
                    $db->query("DELETE FROM categories WHERE id = ?", [$categoryId]);
                    $message = 'Category deleted successfully.';
                    $messageType = 'success';
                }
                break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrfToken)) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';
    } else {
        $name = Security::sanitizeInput($_POST['name'] ?? '');
        $slug = Security::generateSlug($_POST['slug'] ?? $name);
        $description = Security::sanitizeInput($_POST['description'] ?? '');
        $color = Security::sanitizeInput($_POST['color'] ?? '#c8974a');
        $icon = Security::sanitizeInput($_POST['icon'] ?? '');
        $metaTitle = Security::sanitizeInput($_POST['meta_title'] ?? '');
        $metaDescription = Security::sanitizeInput($_POST['meta_description'] ?? '');
        
        if (empty($name)) {
            $message = 'Category name is required.';
            $messageType = 'error';
        } else {
            try {
                if (isset($_POST['id'])) {
                    $categoryId = (int)$_POST['id'];
                    $slug = Security::generateUniqueSlug($slug, 'categories', 'slug', $categoryId);
                    
                    $db->update('categories', [
                        'name' => $name,
                        'slug' => $slug,
                        'description' => $description,
                        'color' => $color,
                        'icon' => $icon,
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDescription
                    ], 'id = ?', [$categoryId]);
                    
                    $message = 'Category updated successfully!';
                    $messageType = 'success';
                } else {
                    $slug = Security::generateUniqueSlug($slug, 'categories');
                    
                    $db->insert('categories', [
                        'name' => $name,
                        'slug' => $slug,
                        'description' => $description,
                        'color' => $color,
                        'icon' => $icon,
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDescription
                    ]);
                    
                    $message = 'Category created successfully!';
                    $messageType = 'success';
                }
            } catch (Exception $e) {
                $message = 'Error saving category: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$categories = $db->fetchAll("
    SELECT c.*, COUNT(a.id) as article_count 
    FROM categories c 
    LEFT JOIN articles a ON c.id = a.category_id 
    GROUP BY c.id 
    ORDER BY c.sort_order, c.name
");

$csrfToken = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Luminary Journal Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f7fafc;
            color: #2d3748;
        }
        
        .header {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }
        
        .btn-danger {
            background: #f56565;
            color: white;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #4a5568;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .category-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .category-item {
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .category-info {
            flex: 1;
        }
        
        .category-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .category-color {
            width: 20px;
            height: 20px;
            border-radius: 3px;
            border: 1px solid #e2e8f0;
        }
        
        .category-meta {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .category-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #feb2b2;
        }
        
        .nav {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 0 2rem;
        }
        
        .nav-list {
            display: flex;
            list-style: none;
        }
        
        .nav-item {
            margin-right: 2rem;
        }
        
        .nav-link {
            display: block;
            padding: 1rem 0;
            color: #718096;
            text-decoration: none;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .icon-preview {
            font-size: 1.2rem;
            color: #4a5568;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">Luminary Journal</div>
        <div class="user-info">
            <a href="index.php" class="btn btn-secondary">← Dashboard</a>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </header>
    
    <nav class="nav">
        <ul class="nav-list">
            <li class="nav-item">
                <a href="index.php" class="nav-link">Dashboard</a>
            </li>
            <li class="nav-item">
                <a href="articles.php" class="nav-link">Articles</a>
            </li>
            <li class="nav-item">
                <a href="categories.php" class="nav-link active">Categories</a>
            </li>
            <li class="nav-item">
                <a href="subscribers.php" class="nav-link">Subscribers</a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link">Settings</a>
            </li>
        </ul>
    </nav>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Categories</h3>
                    <span><?php echo count($categories); ?> total</span>
                </div>
                <div class="card-body">
                    <div class="category-list">
                        <?php foreach ($categories as $category): ?>
                            <div class="category-item">
                                <div class="category-info">
                                    <div class="category-name">
                                        <div class="category-color" style="background-color: <?php echo htmlspecialchars($category['color']); ?>"></div>
                                        <?php if ($category['icon']): ?>
                                            <span class="icon-preview"><?php echo htmlspecialchars($category['icon']); ?></span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </div>
                                    <div class="category-meta">
                                        <?php echo $category['article_count']; ?> articles • 
                                        Slug: <?php echo htmlspecialchars($category['slug']); ?>
                                    </div>
                                </div>
                                <div class="category-actions">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="editCategory(<?php echo $category['id']; ?>)">Edit</button>
                                    <?php if ($category['article_count'] == 0): ?>
                                        <a href="categories.php?action=delete&id=<?php echo $category['id']; ?>&csrf_token=<?php echo $csrfToken; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" id="formTitle">New Category</h3>
                </div>
                <div class="card-body">
                    <form method="POST" id="categoryForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="id" id="categoryId">
                        
                        <div class="form-group">
                            <label for="name">Category Name *</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="slug">URL Slug</label>
                            <input type="text" id="slug" name="slug">
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="color">Color</label>
                            <input type="color" id="color" name="color" value="#c8974a">
                        </div>
                        
                        <div class="form-group">
                            <label for="icon">Icon (HTML entity or emoji)</label>
                            <input type="text" id="icon" name="icon" placeholder="📁 or ph-cpu">
                        </div>
                        
                        <div class="form-group">
                            <label for="meta_title">Meta Title</label>
                            <input type="text" id="meta_title" name="meta_title">
                        </div>
                        
                        <div class="form-group">
                            <label for="meta_description">Meta Description</label>
                            <textarea id="meta_description" name="meta_description" rows="2"></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" class="btn btn-primary">Save Category</button>
                            <button type="button" class="btn btn-secondary" onclick="resetForm()">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const categories = <?php echo json_encode($categories); ?>;
        
        function editCategory(id) {
            const category = categories.find(c => c.id === id);
            if (category) {
                document.getElementById('formTitle').textContent = 'Edit Category';
                document.getElementById('categoryId').value = category.id;
                document.getElementById('name').value = category.name;
                document.getElementById('slug').value = category.slug;
                document.getElementById('description').value = category.description || '';
                document.getElementById('color').value = category.color;
                document.getElementById('icon').value = category.icon || '';
                document.getElementById('meta_title').value = category.meta_title || '';
                document.getElementById('meta_description').value = category.meta_description || '';
                
                document.getElementById('name').focus();
            }
        }
        
        function resetForm() {
            document.getElementById('formTitle').textContent = 'New Category';
            document.getElementById('categoryForm').reset();
            document.getElementById('categoryId').value = '';
        }
        
        document.getElementById('name').addEventListener('input', function() {
            if (!document.getElementById('categoryId').value) {
                document.getElementById('slug').value = this.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }
        });
    </script>
</body>
</html>
