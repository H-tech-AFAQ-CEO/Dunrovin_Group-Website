<?php
require_once __DIR__ . '/config/functions.php';

$db = db();
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('HTTP/1.0 404 Not Found');
    include '404.php';
    exit;
}

$article = $db->fetch("
    SELECT a.*, u.username, u.full_name, u.bio as author_bio, u.avatar_url as author_avatar,
           c.name as category_name, c.slug as category_slug, c.color as category_color
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.slug = ? AND a.status = 'published'
", [$slug]);

if (!$article) {
    header('HTTP/1.0 404 Not Found');
    include '404.php';
    exit;
}

$db->query("UPDATE articles SET views = views + 1 WHERE id = ?", [$article['id']]);

$tags = $db->fetchAll("
    SELECT t.name, t.slug 
    FROM tags t 
    JOIN article_tags at ON t.id = at.tag_id 
    WHERE at.article_id = ?
", [$article['id']]);

$relatedArticles = $db->fetchAll("
    SELECT a.*, u.username, c.name as category_name 
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.id != ? AND a.status = 'published' 
    AND (a.category_id = ? OR a.id IN (
        SELECT at2.article_id 
        FROM article_tags at1 
        JOIN article_tags at2 ON at1.tag_id = at2.tag_id 
        WHERE at1.article_id = ? AND at2.article_id != ?
    ))
    ORDER BY a.published_at DESC 
    LIMIT 4
", [$article['id'], $article['category_id'], $article['id'], $article['id']]);

$metaTitle = $article['meta_title'] ?: $article['title'];
$metaDescription = $article['meta_description'] ?: $article['excerpt'];
$metaKeywords = $article['meta_keywords'] ?: '';
$ogImage = $article['featured_image_url'] ?: Utils::getSetting('site_url') . '/images/default-og.jpg';
$currentUrl = Utils::getSetting('site_url') . '/article/' . $article['slug'];

$metaTags = Utils::createMetaTags($metaTitle, $metaDescription, $currentUrl, $ogImage);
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
            --max-w: 800px;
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
        
        .article-header {
            padding: clamp(40px, 8vw, 80px) 0;
            text-align: center;
        }
        
        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 1.5rem;
            color: white;
        }
        
        .article-title {
            font-family: var(--font-display);
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            color: var(--ink);
        }
        
        .article-meta {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            color: var(--ink-muted);
            font-size: 0.9rem;
            margin-bottom: 2rem;
        }
        
        .author-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--gold);
        }
        
        .featured-image {
            margin: 0 auto clamp(40px, 8vw, 80px);
            max-width: 1000px;
        }
        
        .featured-image img {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
        
        .article-content {
            max-width: var(--max-w);
            margin: 0 auto;
            padding: 0 clamp(20px, 5vw, 64px) clamp(60px, 10vw, 120px);
            font-family: var(--font-serif);
            font-size: clamp(1.05rem, 2vw, 1.25rem);
            line-height: 1.8;
            color: var(--ink-soft);
        }
        
        .article-content h2 {
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 3vw, 2rem);
            font-weight: 700;
            margin: 2.5rem 0 1rem;
            color: var(--ink);
        }
        
        .article-content h3 {
            font-family: var(--font-display);
            font-size: clamp(1.25rem, 2.5vw, 1.5rem);
            font-weight: 600;
            margin: 2rem 0 1rem;
            color: var(--ink);
        }
        
        .article-content p {
            margin-bottom: 1.5rem;
        }
        
        .article-content blockquote {
            border-left: 4px solid var(--gold);
            padding-left: 1.5rem;
            margin: 2rem 0;
            font-style: italic;
            color: var(--ink);
        }
        
        .article-content ul, .article-content ol {
            margin: 1.5rem 0;
            padding-left: 2rem;
        }
        
        .article-content li {
            margin-bottom: 0.5rem;
        }
        
        .article-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }
        
        .tag {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            background: var(--cream);
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--ink-soft);
            border: 1px solid var(--border);
            transition: all 0.2s;
        }
        
        .tag:hover {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
        }
        
        .author-bio {
            background: var(--cream);
            padding: 2rem;
            border-radius: 8px;
            margin: 3rem auto;
            max-width: var(--max-w);
            display: flex;
            gap: 1.5rem;
            align-items: start;
        }
        
        .author-bio-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid var(--gold);
            flex-shrink: 0;
        }
        
        .author-bio-content h3 {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--ink);
        }
        
        .author-bio-content p {
            color: var(--ink-soft);
            line-height: 1.6;
        }
        
        .related-articles {
            margin: 4rem auto;
            max-width: 1200px;
            padding: 0 clamp(20px, 5vw, 64px);
        }
        
        .related-articles h2 {
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 3vw, 2rem);
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            color: var(--ink);
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .related-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .related-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .related-card-img {
            height: 150px;
            overflow: hidden;
        }
        
        .related-card-body {
            padding: 1.5rem;
        }
        
        .related-card-title {
            font-family: var(--font-display);
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 0.75rem;
            color: var(--ink);
        }
        
        .related-card-meta {
            font-size: 0.85rem;
            color: var(--ink-muted);
        }
        
        .back-to-top {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--gold);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            background: var(--gold-light);
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .article-meta {
                flex-direction: column;
                gap: 1rem;
            }
            
            .author-bio {
                flex-direction: column;
                text-align: center;
            }
            
            .related-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="article-header">
        <div class="container">
            <?php if ($article['category_name']): ?>
                <div class="category-badge" style="background-color: <?php echo htmlspecialchars($article['category_color']); ?>">
                    <?php if ($article['category_color']): ?>
                        <span><?php echo htmlspecialchars($article['category_name']); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>
            
            <div class="article-meta">
                <div class="author-info">
                    <div class="author-avatar">
                        <img src="<?php echo htmlspecialchars($article['author_avatar'] ?: 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=80&q=80'); ?>" alt="<?php echo htmlspecialchars($article['full_name']); ?>">
                    </div>
                    <span><?php echo htmlspecialchars($article['full_name']); ?></span>
                </div>
                
                <span><i class="ph ph-calendar-blank"></i> <?php echo Utils::formatDate($article['published_at']); ?></span>
                
                <span><i class="ph ph-clock"></i> <?php echo $article['read_time_minutes']; ?> min read</span>
                
                <span><i class="ph ph-eye"></i> <?php echo number_format($article['views']); ?> views</span>
            </div>
        </div>
    </header>
    
    <?php if ($article['featured_image_url']): ?>
        <div class="featured-image">
            <img src="<?php echo htmlspecialchars($article['featured_image_url']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
        </div>
    <?php endif; ?>
    
    <main class="article-content">
        <?php echo $article['content']; ?>
        
        <?php if (!empty($tags)): ?>
            <div class="article-tags">
                <?php foreach ($tags as $tag): ?>
                    <a href="search.php?tag=<?php echo urlencode($tag['slug']); ?>" class="tag">
                        <?php echo htmlspecialchars($tag['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <?php if ($article['author_bio']): ?>
        <section class="author-bio">
            <div class="author-bio-avatar">
                <img src="<?php echo htmlspecialchars($article['author_avatar'] ?: 'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=80&q=80'); ?>" alt="<?php echo htmlspecialchars($article['full_name']); ?>">
            </div>
            <div class="author-bio-content">
                <h3>About <?php echo htmlspecialchars($article['full_name']); ?></h3>
                <p><?php echo nl2br(htmlspecialchars($article['author_bio'])); ?></p>
            </div>
        </section>
    <?php endif; ?>
    
    <?php if (!empty($relatedArticles)): ?>
        <section class="related-articles">
            <h2>Related Articles</h2>
            <div class="related-grid">
                <?php foreach ($relatedArticles as $related): ?>
                    <a href="article.php?slug=<?php echo urlencode($related['slug']); ?>" class="related-card">
                        <div class="related-card-img">
                            <img src="<?php echo htmlspecialchars($related['featured_image_url'] ?: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400&q=80'); ?>" alt="<?php echo htmlspecialchars($related['title']); ?>">
                        </div>
                        <div class="related-card-body">
                            <h3 class="related-card-title"><?php echo htmlspecialchars($related['title']); ?></h3>
                            <div class="related-card-meta">
                                <?php echo htmlspecialchars($related['category_name'] ?: 'Uncategorized'); ?> • 
                                <?php echo Utils::formatDate($related['published_at'], 'M j, Y'); ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    
    <div class="back-to-top" id="backToTop">
        <i class="ph ph-arrow-up" style="font-size: 1.5rem;"></i>
    </div>
    
    <script>
        const backToTop = document.getElementById('backToTop');
        
        window.addEventListener('scroll', () => {
            if (window.scrollY > 500) {
                backToTop.classList.add('visible');
            } else {
                backToTop.classList.remove('visible');
            }
        });
        
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>
</body>
</html>
