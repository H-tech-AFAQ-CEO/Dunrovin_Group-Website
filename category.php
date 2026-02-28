<?php
require_once __DIR__ . '/config/functions.php';

$db = db();
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('HTTP/1.0 404 Not Found');
    include '404.php';
    exit;
}

$category = $db->fetch("SELECT * FROM categories WHERE slug = ? AND is_active = 1", [$slug]);

if (!$category) {
    header('HTTP/1.0 404 Not Found');
    include '404.php';
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$pagination = Utils::paginate("
    SELECT a.*, u.username, u.full_name 
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    WHERE a.category_id = ? AND a.status = 'published'
    ORDER BY a.published_at DESC
", $page, 12, [$category['id']]);

$metaTitle = $category['meta_title'] ?: $category['name'] . ' - Luminary Journal';
$metaDescription = $category['meta_description'] ?: $category['description'] ?: 'Read the latest articles in ' . $category['name'] . ' on Luminary Journal.';
$currentUrl = Utils::getSetting('site_url') . '/category/' . $category['slug'];

$metaTags = Utils::createMetaTags($metaTitle, $metaDescription, $currentUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo $metaTags; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;0,900;1,400;1,600&family=DM+Sans:wght@300;400;500;600&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --ink: #0f0e0d;
            --ink-soft: #3a3835;
            --ink-muted: #7a776f;
            --paper: #faf8f4;
            --cream: #f2ede4;
            --gold: #c8974a;
            --gold-light: #e8b86d;
            --rust: #b84a2e;
            --sage: #4a7c6f;
            --border: #e2ddd5;
            --font-display: 'Playfair Display', Georgia, serif;
            --font-serif: 'DM Serif Display', Georgia, serif;
            --font-sans: 'DM Sans', system-ui, sans-serif;
            --max-w: 1280px;
            --section-pad: clamp(60px, 8vw, 120px);
        }
        
        body {
            background: var(--paper);
            color: var(--ink);
            font-family: var(--font-sans);
            font-weight: 400;
            line-height: 1.7;
        }
        
        a {
            color: inherit;
            text-decoration: none;
        }
        
        img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .container {
            max-width: var(--max-w);
            margin: 0 auto;
            padding: 0 clamp(20px, 5vw, 64px);
        }
        
        .category-hero {
            background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
            color: white;
            padding: var(--section-pad) 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .category-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }
        
        .category-content {
            position: relative;
            z-index: 1;
        }
        
        .category-icon {
            width: 80px;
            height: 80px;
            background: var(--gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 2rem;
            color: white;
        }
        
        .category-title {
            font-family: var(--font-display);
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 900;
            margin-bottom: 1rem;
            line-height: 1.1;
        }
        
        .category-description {
            font-size: clamp(1rem, 2vw, 1.25rem);
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.9;
        }
        
        .category-stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-top: 3rem;
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .articles-section {
            padding: var(--section-pad) 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 3vw, 2.5rem);
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            color: var(--ink-muted);
        }
        
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .article-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .article-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .article-card-img {
            height: 200px;
            overflow: hidden;
        }
        
        .article-card-img img {
            transition: transform 0.6s ease;
        }
        
        .article-card:hover .article-card-img img {
            transform: scale(1.05);
        }
        
        .article-card-body {
            padding: 1.5rem;
        }
        
        .article-card-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: var(--ink-muted);
        }
        
        .article-card-title {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 0.75rem;
            color: var(--ink);
        }
        
        .article-card-excerpt {
            color: var(--ink-soft);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .article-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
            font-size: 0.85rem;
            color: var(--ink-muted);
        }
        
        .article-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 5px;
            text-decoration: none;
            color: var(--ink-soft);
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
        }
        
        .pagination .current {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
        }
        
        .no-articles {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--ink-muted);
        }
        
        .no-articles h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--ink-soft);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: var(--ink-muted);
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .back-link:hover {
            color: var(--gold);
        }
        
        @media (max-width: 768px) {
            .articles-grid {
                grid-template-columns: 1fr;
            }
            
            .category-stats {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <section class="category-hero">
        <div class="container">
            <div class="category-content">
                <div class="category-icon" style="background-color: <?php echo htmlspecialchars($category['color']); ?>">
                    <?php echo htmlspecialchars($category['icon'] ?: '📁'); ?>
                </div>
                <h1 class="category-title"><?php echo htmlspecialchars($category['name']); ?></h1>
                <?php if ($category['description']): ?>
                    <p class="category-description"><?php echo htmlspecialchars($category['description']); ?></p>
                <?php endif; ?>
                <div class="category-stats">
                    <span><i class="ph ph-article"></i> <?php echo $pagination['total']; ?> Articles</span>
                    <span><i class="ph ph-eye"></i> <?php echo number_format($db->fetch("SELECT SUM(views) as total FROM articles WHERE category_id = ? AND status = 'published'", [$category['id']])['total'] ?? 0); ?> Total Views</span>
                </div>
            </div>
        </div>
    </section>
    
    <section class="articles-section">
        <div class="container">
            <a href="index.html" class="back-link">
                <i class="ph ph-arrow-left"></i> Back to Home
            </a>
            
            <div class="section-header">
                <h2 class="section-title">Latest Articles</h2>
                <p class="section-subtitle">Discover the most recent stories in <?php echo htmlspecialchars($category['name']); ?></p>
            </div>
            
            <?php if (!empty($pagination['items'])): ?>
                <div class="articles-grid">
                    <?php foreach ($pagination['items'] as $article): ?>
                        <article class="article-card">
                            <a href="article.php?slug=<?php echo urlencode($article['slug']); ?>">
                                <div class="article-card-img">
                                    <img src="<?php echo htmlspecialchars($article['featured_image_url'] ?: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&q=80'); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                                </div>
                            </a>
                            <div class="article-card-body">
                                <div class="article-card-meta">
                                    <span><i class="ph ph-calendar-blank"></i> <?php echo Utils::formatDate($article['published_at'], 'M j, Y'); ?></span>
                                    <span><i class="ph ph-clock"></i> <?php echo $article['read_time_minutes']; ?> min</span>
                                </div>
                                <h3 class="article-card-title">
                                    <a href="article.php?slug=<?php echo urlencode($article['slug']); ?>">
                                        <?php echo htmlspecialchars($article['title']); ?>
                                    </a>
                                </h3>
                                <?php if ($article['excerpt']): ?>
                                    <p class="article-card-excerpt"><?php echo Utils::truncateText($article['excerpt'], 120); ?></p>
                                <?php endif; ?>
                                <div class="article-card-footer">
                                    <div class="article-author">
                                        <i class="ph ph-user"></i>
                                        <?php echo htmlspecialchars($article['full_name']); ?>
                                    </div>
                                    <span><i class="ph ph-eye"></i> <?php echo number_format($article['views']); ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?page=<?php echo $page - 1; ?>">← Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($pagination['total_pages'], $page + 2); $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?page=<?php echo $page + 1; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-articles">
                    <h3>No articles found</h3>
                    <p>There are no published articles in this category yet. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
