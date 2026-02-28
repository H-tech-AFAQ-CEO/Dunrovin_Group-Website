<?php
require_once __DIR__ . '/config/functions.php';

$db = db();
$query = Security::sanitizeInput($_GET['q'] ?? '');
$tag = Security::sanitizeInput($_GET['tag'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$results = [];
$pagination = null;

if (!empty($query)) {
    $searchTerm = "%{$query}%";
    $pagination = Utils::paginate("
        SELECT a.*, u.username, u.full_name, c.name as category_name, c.slug as category_slug,
               MATCH(a.title, a.excerpt, a.content) AGAINST(?) as relevance
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.status = 'published' 
        AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)
        ORDER BY relevance DESC, a.published_at DESC
    ", $page, 12, [$query, $searchTerm, $searchTerm, $searchTerm]);
    
    $results = $pagination['items'];
} elseif (!empty($tag)) {
    $pagination = Utils::paginate("
        SELECT a.*, u.username, u.full_name, c.name as category_name, c.slug as category_slug
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN article_tags at ON a.id = at.article_id 
        LEFT JOIN tags t ON at.tag_id = t.id 
        WHERE a.status = 'published' AND t.slug = ?
        ORDER BY a.published_at DESC
    ", $page, 12, [$tag]);
    
    $results = $pagination['items'];
}

$metaTitle = !empty($query) ? "Search Results for \"{$query}\" - Luminary Journal" : 
               (!empty($tag) ? "Articles tagged \"{$tag}\" - Luminary Journal" : "Search - Luminary Journal");
$metaDescription = !empty($query) ? "Search results for \"{$query}\" on Luminary Journal. Find articles, essays, and commentary on technology, design, culture, and science." :
                   (!empty($tag) ? "Browse articles tagged with \"{$tag}\" on Luminary Journal." : "Search Luminary Journal for articles on technology, design, culture, and science.");

$metaTags = Utils::createMetaTags($metaTitle, $metaDescription);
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
        
        .search-header {
            padding: clamp(40px, 8vw, 80px) 0;
            text-align: center;
        }
        
        .search-title {
            font-family: var(--font-display);
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .search-form {
            max-width: 600px;
            margin: 0 auto 2rem;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem 3rem 1rem 1.5rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            font-size: 1.1rem;
            font-family: inherit;
            background: white;
            transition: border-color 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--gold);
        }
        
        .search-button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--gold);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            font-size: 1.2rem;
            transition: background 0.3s;
        }
        
        .search-button:hover {
            background: var(--gold-light);
        }
        
        .search-info {
            color: var(--ink-muted);
            font-size: 0.9rem;
        }
        
        .results-section {
            padding-bottom: clamp(60px, 10vw, 120px);
        }
        
        .results-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }
        
        .results-count {
            font-size: 1.1rem;
            color: var(--ink-soft);
        }
        
        .results-list {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .result-item {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .result-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .result-category {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 1rem;
            background: var(--cream);
            color: var(--ink-soft);
        }
        
        .result-title {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.3;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .result-excerpt {
            color: var(--ink-soft);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        .result-meta {
            display: flex;
            align-items: center;
            gap: 2rem;
            font-size: 0.85rem;
            color: var(--ink-muted);
        }
        
        .result-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .highlight {
            background: rgba(200, 151, 74, 0.2);
            padding: 2px 4px;
            border-radius: 3px;
            font-weight: 600;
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
        
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--ink-muted);
        }
        
        .no-results h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--ink-soft);
        }
        
        .no-results p {
            margin-bottom: 2rem;
        }
        
        .suggestions {
            background: var(--cream);
            padding: 2rem;
            border-radius: 10px;
            margin-top: 2rem;
        }
        
        .suggestions h4 {
            font-family: var(--font-display);
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .suggestion-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .suggestion-link {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid var(--border);
            border-radius: 20px;
            font-size: 0.85rem;
            color: var(--ink-soft);
            transition: all 0.3s;
        }
        
        .suggestion-link:hover {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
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
            .result-meta {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }
            
            .suggestion-links {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header class="search-header">
        <div class="container">
            <a href="index.html" class="back-link">
                <i class="ph ph-arrow-left"></i> Back to Home
            </a>
            
            <h1 class="search-title">Search</h1>
            
            <form method="GET" class="search-form">
                <input 
                    type="text" 
                    name="q" 
                    class="search-input" 
                    placeholder="Search articles, topics, authors..." 
                    value="<?php echo htmlspecialchars($query); ?>"
                    autofocus
                >
                <button type="submit" class="search-button">
                    <i class="ph ph-magnifying-glass"></i>
                </button>
            </form>
            
            <?php if (!empty($query)): ?>
                <p class="search-info">Searching for "<strong><?php echo htmlspecialchars($query); ?></strong>"</p>
            <?php elseif (!empty($tag)): ?>
                <p class="search-info">Articles tagged with "<strong><?php echo htmlspecialchars($tag); ?></strong>"</p>
            <?php endif; ?>
        </div>
    </header>
    
    <section class="results-section">
        <div class="container">
            <?php if (!empty($results) || $pagination): ?>
                <div class="results-header">
                    <p class="results-count">
                        Found <?php echo $pagination['total']; ?> result<?php echo $pagination['total'] !== 1 ? 's' : ''; ?>
                    </p>
                </div>
                
                <div class="results-list">
                    <?php foreach ($results as $result): ?>
                        <article class="result-item">
                            <a href="article.php?slug=<?php echo urlencode($result['slug']); ?>">
                                <?php if ($result['category_name']): ?>
                                    <span class="result-category"><?php echo htmlspecialchars($result['category_name']); ?></span>
                                <?php endif; ?>
                                
                                <h2 class="result-title"><?php echo htmlspecialchars($result['title']); ?></h2>
                                
                                <?php if ($result['excerpt']): ?>
                                    <p class="result-excerpt">
                                        <?php 
                                        $excerpt = htmlspecialchars($result['excerpt']);
                                        if (!empty($query)) {
                                            $excerpt = preg_replace('/(' . preg_quote($query, '/') . ')/i', '<span class="highlight">$1</span>', $excerpt);
                                        }
                                        echo Utils::truncateText($excerpt, 200);
                                        ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="result-meta">
                                    <div class="result-author">
                                        <i class="ph ph-user"></i>
                                        <?php echo htmlspecialchars($result['full_name']); ?>
                                    </div>
                                    <span><i class="ph ph-calendar-blank"></i> <?php echo Utils::formatDate($result['published_at']); ?></span>
                                    <span><i class="ph ph-clock"></i> <?php echo $result['read_time_minutes']; ?> min read</span>
                                    <span><i class="ph ph-eye"></i> <?php echo number_format($result['views']); ?> views</span>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($pagination && $pagination['total_pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['has_prev']): ?>
                            <a href="?q=<?php echo urlencode($query); ?>&tag=<?php echo urlencode($tag); ?>&page=<?php echo $page - 1; ?>">← Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($pagination['total_pages'], $page + 2); $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?q=<?php echo urlencode($query); ?>&tag=<?php echo urlencode($tag); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['has_next']): ?>
                            <a href="?q=<?php echo urlencode($query); ?>&tag=<?php echo urlencode($tag); ?>&page=<?php echo $page + 1; ?>">Next →</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-results">
                    <h3>No results found</h3>
                    <p>
                        <?php if (!empty($query)): ?>
                            We couldn't find any articles matching "<?php echo htmlspecialchars($query); ?>".
                        <?php elseif (!empty($tag)): ?>
                            We couldn't find any articles tagged with "<?php echo htmlspecialchars($tag); ?>".
                        <?php else: ?>
                            Enter a search term to find articles.
                        <?php endif; ?>
                    </p>
                    
                    <div class="suggestions">
                        <h4>Try searching for:</h4>
                        <div class="suggestion-links">
                            <a href="?q=artificial+intelligence" class="suggestion-link">Artificial Intelligence</a>
                            <a href="?q=web+design" class="suggestion-link">Web Design</a>
                            <a href="?q=climate+change" class="suggestion-link">Climate Change</a>
                            <a href="?q=remote+work" class="suggestion-link">Remote Work</a>
                            <a href="?q=innovation" class="suggestion-link">Innovation</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
