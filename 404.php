<?php
require_once __DIR__ . '/config/functions.php';

$metaTags = Utils::createMetaTags('Page Not Found - Luminary Journal', 'The page you are looking for could not be found. Explore our latest articles on technology, design, culture, and science.');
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
        }
        
        body {
            background: var(--paper);
            color: var(--ink);
            font-family: var(--font-sans);
            font-weight: 400;
            line-height: 1.7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        a {
            color: inherit;
            text-decoration: none;
        }
        
        .error-container {
            text-align: center;
            max-width: 600px;
            padding: 2rem;
        }
        
        .error-code {
            font-family: var(--font-display);
            font-size: clamp(4rem, 10vw, 8rem);
            font-weight: 900;
            color: var(--gold);
            line-height: 1;
            margin-bottom: 1rem;
        }
        
        .error-title {
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 4vw, 2.5rem);
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .error-description {
            font-size: 1.1rem;
            color: var(--ink-soft);
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--gold);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--gold-light);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--cream);
            color: var(--ink);
            border: 1px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: var(--border);
        }
        
        .suggestions {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }
        
        .suggestions-title {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--ink);
        }
        
        .suggestion-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
        }
        
        .suggestion-link {
            padding: 0.5rem 1rem;
            background: var(--cream);
            border: 1px solid var(--border);
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--ink-soft);
            transition: all 0.3s;
        }
        
        .suggestion-link:hover {
            background: var(--gold);
            color: white;
            border-color: var(--gold);
        }
        
        @media (max-width: 768px) {
            .error-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">404</div>
        <h1 class="error-title">Page Not Found</h1>
        <p class="error-description">
            The page you're looking for seems to have vanished into the digital ether. 
            It might have been moved, deleted, or never existed in the first place.
        </p>
        
        <div class="error-actions">
            <a href="index.html" class="btn btn-primary">
                <i class="ph ph-house"></i> Go Home
            </a>
            <a href="search.php" class="btn btn-secondary">
                <i class="ph ph-magnifying-glass"></i> Search Articles
            </a>
        </div>
        
        <div class="suggestions">
            <h3 class="suggestions-title">Popular Topics</h3>
            <div class="suggestion-links">
                <a href="category/technology" class="suggestion-link">Technology</a>
                <a href="category/design" class="suggestion-link">Design</a>
                <a href="category/culture" class="suggestion-link">Culture</a>
                <a href="category/science" class="suggestion-link">Science</a>
                <a href="search.php?q=artificial+intelligence" class="suggestion-link">Artificial Intelligence</a>
                <a href="search.php?q=remote+work" class="suggestion-link">Remote Work</a>
            </div>
        </div>
    </div>
</body>
</html>
