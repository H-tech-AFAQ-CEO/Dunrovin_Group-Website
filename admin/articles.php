<?php
require_once __DIR__ . '/../config/functions.php';

Auth::requireAuth();

$db = db();
$message = '';
$messageType = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $articleId = (int)$_GET['id'];
    $action = $_GET['action'];
    $csrfToken = $_GET['csrf_token'] ?? '';
    
    if (Security::validateCSRFToken($csrfToken)) {
        switch ($action) {
            case 'delete':
                $db->query("DELETE FROM articles WHERE id = ?", [$articleId]);
                $message = 'Article deleted successfully.';
                $messageType = 'success';
                break;
            case 'publish':
                $db->query("UPDATE articles SET status = 'published', published_at = NOW() WHERE id = ?", [$articleId]);
                $message = 'Article published successfully.';
                $messageType = 'success';
                break;
            case 'unpublish':
                $db->query("UPDATE articles SET status = 'draft' WHERE id = ?", [$articleId]);
                $message = 'Article unpublished successfully.';
                $messageType = 'success';
                break;
        }
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$search = Security::sanitizeInput($_GET['search'] ?? '');
$status = Security::sanitizeInput($_GET['status'] ?? '');
$category = (int)($_GET['category'] ?? 0);

$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(a.title LIKE ? OR a.excerpt LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status)) {
    $whereConditions[] = "a.status = ?";
    $params[] = $status;
}

if ($category > 0) {
    $whereConditions[] = "a.category_id = ?";
    $params[] = $category;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$pagination = Utils::paginate("
    SELECT a.*, u.username, c.name as category_name 
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    {$whereClause}
    ORDER BY a.created_at DESC
", $page, 15, $params);

$categories = $db->fetchAll("SELECT * FROM categories ORDER BY name");
$csrfToken = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Articles - Luminary Journal Admin</title>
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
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
        
        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: end;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #4a5568;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            font-size: 0.9rem;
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
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table th {
            background: #f7fafc;
            font-weight: 600;
            color: #4a5568;
        }
        
        .article-title {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.25rem;
        }
        
        .article-meta {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-published {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-draft {
            background: #fed7d7;
            color: #c53030;
        }
        
        .status-scheduled {
            background: #feebc8;
            color: #c05621;
        }
        
        .actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.5rem 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            text-decoration: none;
            color: #4a5568;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination .current {
            background: #667eea;
            color: white;
            border-color: #667eea;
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
        
        @media (max-width: 768px) {
            .filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .form-group {
                min-width: auto;
            }
            
            .table {
                font-size: 0.8rem;
            }
            
            .actions {
                flex-direction: column;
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
                <a href="articles.php" class="nav-link active">Articles</a>
            </li>
            <li class="nav-item">
                <a href="categories.php" class="nav-link">Categories</a>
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
        
        <div class="filters">
            <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search articles...">
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="scheduled" <?php echo $status === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category === $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="articles.php" class="btn btn-secondary">Clear</a>
                </div>
            </form>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Articles (<?php echo $pagination['total']; ?>)</h3>
                <a href="edit-article.php" class="btn btn-primary">New Article</a>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Views</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagination['items'] as $article): ?>
                            <tr>
                                <td>
                                    <div class="article-title"><?php echo htmlspecialchars($article['title']); ?></div>
                                    <div class="article-meta"><?php echo Utils::truncateText($article['excerpt'], 100); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($article['username']); ?></td>
                                <td><?php echo htmlspecialchars($article['category_name'] ?: 'Uncategorized'); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $article['status']; ?>">
                                        <?php echo ucfirst($article['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($article['views']); ?></td>
                                <td><?php echo Utils::formatDate($article['created_at'], 'M j, Y'); ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="edit-article.php?id=<?php echo $article['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                        
                                        <?php if ($article['status'] === 'draft'): ?>
                                            <a href="articles.php?action=publish&id=<?php echo $article['id']; ?>&csrf_token=<?php echo $csrfToken; ?>" class="btn btn-primary btn-sm">Publish</a>
                                        <?php elseif ($article['status'] === 'published'): ?>
                                            <a href="articles.php?action=unpublish&id=<?php echo $article['id']; ?>&csrf_token=<?php echo $csrfToken; ?>" class="btn btn-secondary btn-sm">Unpublish</a>
                                        <?php endif; ?>
                                        
                                        <a href="articles.php?action=delete&id=<?php echo $article['id']; ?>&csrf_token=<?php echo $csrfToken; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo $category; ?>">← Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($pagination['total_pages'], $page + 2); $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo $category; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&category=<?php echo $category; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
