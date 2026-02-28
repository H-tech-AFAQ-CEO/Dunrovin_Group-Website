<?php
require_once __DIR__ . '/../config/functions.php';

Auth::requireAuth();

$db = db();

$stats = [
    'total_articles' => $db->fetch("SELECT COUNT(*) as count FROM articles")['count'],
    'published_articles' => $db->fetch("SELECT COUNT(*) as count FROM articles WHERE status = 'published'")['count'],
    'draft_articles' => $db->fetch("SELECT COUNT(*) as count FROM articles WHERE status = 'draft'")['count'],
    'total_views' => $db->fetch("SELECT SUM(views) as total FROM articles")['total'] ?? 0,
    'total_subscribers' => $db->fetch("SELECT COUNT(*) as count FROM subscribers WHERE status = 'active'")['count'],
    'total_categories' => $db->fetch("SELECT COUNT(*) as count FROM categories")['count']
];

$recent_articles = $db->fetchAll("
    SELECT a.*, u.username, c.name as category_name 
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    ORDER BY a.created_at DESC 
    LIMIT 5
");

$popular_articles = $db->fetchAll("
    SELECT a.*, u.username, c.name as category_name 
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.status = 'published' 
    ORDER BY a.views DESC 
    LIMIT 5
");

$user = Auth::getCurrentUser();
$csrfToken = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Luminary Journal Admin</title>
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
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .stat-label {
            color: #718096;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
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
        
        .article-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .article-item {
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .article-info h4 {
            margin-bottom: 0.25rem;
            color: #2d3748;
        }
        
        .article-meta {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .article-actions {
            display: flex;
            gap: 0.5rem;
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
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                padding: 1rem;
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
            <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?></span>
            <a href="profile.php" class="btn btn-secondary">Profile</a>
            <form method="POST" action="logout.php" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <button type="submit" class="btn btn-danger">Logout</button>
            </form>
        </div>
    </header>
    
    <nav class="nav">
        <ul class="nav-list">
            <li class="nav-item">
                <a href="index.php" class="nav-link active">Dashboard</a>
            </li>
            <li class="nav-item">
                <a href="articles.php" class="nav-link">Articles</a>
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
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Articles</div>
                <div class="stat-value"><?php echo number_format($stats['total_articles']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Published</div>
                <div class="stat-value"><?php echo number_format($stats['published_articles']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Drafts</div>
                <div class="stat-value"><?php echo number_format($stats['draft_articles']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Views</div>
                <div class="stat-value"><?php echo number_format($stats['total_views']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Subscribers</div>
                <div class="stat-value"><?php echo number_format($stats['total_subscribers']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Categories</div>
                <div class="stat-value"><?php echo number_format($stats['total_categories']); ?></div>
            </div>
        </div>
        
        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Articles</h3>
                    <a href="articles.php" class="btn btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="article-list">
                        <?php foreach ($recent_articles as $article): ?>
                            <div class="article-item">
                                <div class="article-info">
                                    <h4><?php echo htmlspecialchars($article['title']); ?></h4>
                                    <div class="article-meta">
                                        <?php echo htmlspecialchars($article['username']); ?> • 
                                        <?php echo Utils::formatDate($article['created_at']); ?>
                                    </div>
                                </div>
                                <div class="article-actions">
                                    <span class="status-badge status-<?php echo $article['status']; ?>">
                                        <?php echo ucfirst($article['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Popular Articles</h3>
                    <a href="analytics.php" class="btn btn-secondary">Analytics</a>
                </div>
                <div class="card-body">
                    <div class="article-list">
                        <?php foreach ($popular_articles as $article): ?>
                            <div class="article-item">
                                <div class="article-info">
                                    <h4><?php echo htmlspecialchars($article['title']); ?></h4>
                                    <div class="article-meta">
                                        <?php echo number_format($article['views']); ?> views • 
                                        <?php echo htmlspecialchars($article['category_name'] ?: 'Uncategorized'); ?>
                                    </div>
                                </div>
                                <div class="article-actions">
                                    <a href="edit-article.php?id=<?php echo $article['id']; ?>" class="btn btn-secondary">Edit</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
