<?php
require_once __DIR__ . '/config/functions.php';

$db = db();
$siteUrl = Utils::getSetting('site_url', 'https://localhost');

header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

$articles = $db->fetchAll("
    SELECT slug, published_at, updated_at 
    FROM articles 
    WHERE status = 'published' 
    ORDER BY published_at DESC
");

$categories = $db->fetchAll("
    SELECT slug, updated_at 
    FROM categories 
    WHERE is_active = 1
    ORDER BY name
");

$staticPages = [
    ['url' => '', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['url' => '/category/technology', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['url' => '/category/design', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['url' => '/category/culture', 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['url' => '/category/science', 'priority' => '0.8', 'changefreq' => 'weekly']
];

foreach ($staticPages as $page) {
    echo '<url>';
    echo '<loc>' . htmlspecialchars($siteUrl . $page['url']) . '</loc>';
    echo '<lastmod>' . date('Y-m-d\TH:i:s\Z') . '</lastmod>';
    echo '<changefreq>' . $page['changefreq'] . '</changefreq>';
    echo '<priority>' . $page['priority'] . '</priority>';
    echo '</url>';
}

foreach ($categories as $category) {
    echo '<url>';
    echo '<loc>' . htmlspecialchars($siteUrl . '/category/' . $category['slug']) . '</loc>';
    echo '<lastmod>' . date('Y-m-d\TH:i:s\Z', strtotime($category['updated_at'])) . '</lastmod>';
    echo '<changefreq>weekly</changefreq>';
    echo '<priority>0.7</priority>';
    echo '</url>';
}

foreach ($articles as $article) {
    $lastmod = $article['updated_at'] ?: $article['published_at'];
    echo '<url>';
    echo '<loc>' . htmlspecialchars($siteUrl . '/article/' . $article['slug']) . '</loc>';
    echo '<lastmod>' . date('Y-m-d\TH:i:s\Z', strtotime($lastmod)) . '</lastmod>';
    echo '<changefreq>monthly</changefreq>';
    echo '<priority>0.6</priority>';
    echo '</url>';
}

echo '</urlset>';
?>
