<?php
require_once __DIR__ . '/../config/functions.php';

Auth::requireAuth();

$db = db();
$message = '';
$messageType = '';
$article = null;
$isEditing = false;

if (isset($_GET['id'])) {
    $articleId = (int)$_GET['id'];
    $article = $db->fetch("
        SELECT a.*, GROUP_CONCAT(t.name) as tag_names 
        FROM articles a 
        LEFT JOIN article_tags at ON a.id = at.article_id 
        LEFT JOIN tags t ON at.tag_id = t.id 
        WHERE a.id = ?
        GROUP BY a.id
    ", [$articleId]);
    
    if (!$article) {
        header('Location: articles.php');
        exit;
    }
    
    $isEditing = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!Security::validateCSRFToken($csrfToken)) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';
    } else {
        $title = Security::sanitizeInput($_POST['title'] ?? '');
        $slug = Security::generateSlug($_POST['slug'] ?? $title);
        $excerpt = Security::sanitizeInput($_POST['excerpt'] ?? '');
        $content = $_POST['content'] ?? '';
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $status = Security::sanitizeInput($_POST['status'] ?? 'draft');
        $featured = isset($_POST['featured']) ? 1 : 0;
        $metaTitle = Security::sanitizeInput($_POST['meta_title'] ?? '');
        $metaDescription = Security::sanitizeInput($_POST['meta_description'] ?? '');
        $metaKeywords = Security::sanitizeInput($_POST['meta_keywords'] ?? '');
        $featuredImageUrl = Security::sanitizeInput($_POST['featured_image_url'] ?? '');
        $tags = array_filter(array_map('trim', explode(',', $_POST['tags'] ?? '')));
        
        if (empty($title) || empty($content)) {
            $message = 'Title and content are required.';
            $messageType = 'error';
        } else {
            try {
                $db->beginTransaction();
                
                if ($isEditing) {
                    $slug = Security::generateUniqueSlug($slug, 'articles', 'slug', $article['id']);
                    
                    $db->update('articles', [
                        'title' => $title,
                        'slug' => $slug,
                        'excerpt' => $excerpt,
                        'content' => $content,
                        'category_id' => $categoryId ?: null,
                        'status' => $status,
                        'featured' => $featured,
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDescription,
                        'meta_keywords' => $metaKeywords,
                        'featured_image_url' => $featuredImageUrl,
                        'read_time_minutes' => Utils::calculateReadTime($content),
                        'published_at' => ($status === 'published' && $article['status'] !== 'published') ? date('Y-m-d H:i:s') : $article['published_at'],
                        'scheduled_at' => ($status === 'scheduled') ? date('Y-m-d H:i:s', strtotime($_POST['scheduled_at'] ?? 'now')) : null
                    ], 'id = ?', [$article['id']]);
                    
                    $articleId = $article['id'];
                } else {
                    $slug = Security::generateUniqueSlug($slug, 'articles');
                    
                    $articleId = $db->insert('articles', [
                        'title' => $title,
                        'slug' => $slug,
                        'excerpt' => $excerpt,
                        'content' => $content,
                        'author_id' => Auth::getCurrentUser()['id'],
                        'category_id' => $categoryId ?: null,
                        'status' => $status,
                        'featured' => $featured,
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDescription,
                        'meta_keywords' => $metaKeywords,
                        'featured_image_url' => $featuredImageUrl,
                        'read_time_minutes' => Utils::calculateReadTime($content),
                        'published_at' => ($status === 'published') ? date('Y-m-d H:i:s') : null,
                        'scheduled_at' => ($status === 'scheduled') ? date('Y-m-d H:i:s', strtotime($_POST['scheduled_at'] ?? 'now')) : null
                    ]);
                }
                
                $db->query("DELETE FROM article_tags WHERE article_id = ?", [$articleId]);
                
                foreach ($tags as $tagName) {
                    if (!empty($tagName)) {
                        $tagSlug = Security::generateSlug($tagName);
                        $tag = $db->fetch("SELECT id FROM tags WHERE slug = ?", [$tagSlug]);
                        
                        if (!$tag) {
                            $tagId = $db->insert('tags', [
                                'name' => $tagName,
                                'slug' => $tagSlug
                            ]);
                        } else {
                            $tagId = $tag['id'];
                        }
                        
                        $db->query("INSERT INTO article_tags (article_id, tag_id) VALUES (?, ?)", [$articleId, $tagId]);
                    }
                }
                
                $db->commit();
                
                $message = $isEditing ? 'Article updated successfully!' : 'Article created successfully!';
                $messageType = 'success';
                
                if (!$isEditing) {
                    header('Location: edit-article.php?id=' . $articleId . '&success=1');
                    exit;
                }
                
            } catch (Exception $e) {
                $db->rollback();
                $message = 'Error saving article: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$categories = $db->fetchAll("SELECT * FROM categories ORDER BY name");
$csrfToken = Security::generateCSRFToken();

if (isset($_GET['success'])) {
    $message = 'Article created successfully!';
    $messageType = 'success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEditing ? 'Edit' : 'New'; ?> Article - Luminary Journal Admin</title>
    <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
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
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .form-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .form-title {
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .form-body {
            padding: 2rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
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
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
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
        
        .tabs {
            display: flex;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 1.5rem;
        }
        
        .tab {
            padding: 0.75rem 1rem;
            background: none;
            border: none;
            cursor: pointer;
            color: #718096;
            font-weight: 500;
            border-bottom: 2px solid transparent;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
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
            <a href="articles.php" class="btn btn-secondary">← Articles</a>
            <a href="index.php" class="btn btn-secondary">Dashboard</a>
        </div>
    </header>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <div class="form-header">
                <h2 class="form-title"><?php echo $isEditing ? 'Edit' : 'New'; ?> Article</h2>
                <div>
                    <?php if ($isEditing): ?>
                        <a href="../article.php?slug=<?php echo urlencode($article['slug']); ?>" class="btn btn-secondary" target="_blank">View</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <form method="POST" id="articleForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="form-body">
                    <div class="tabs">
                        <button type="button" class="tab active" onclick="showTab('content')">Content</button>
                        <button type="button" class="tab" onclick="showTab('seo')">SEO</button>
                        <button type="button" class="tab" onclick="showTab('settings')">Settings</button>
                    </div>
                    
                    <div id="content-tab" class="tab-content active">
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="title">Title *</label>
                                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($article['title'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="slug">URL Slug</label>
                                <input type="text" id="slug" name="slug" value="<?php echo htmlspecialchars($article['slug'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="category_id">Category</label>
                                <select id="category_id" name="category_id">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($article['category_id']) && $article['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="excerpt">Excerpt</label>
                                <textarea id="excerpt" name="excerpt" rows="3"><?php echo htmlspecialchars($article['excerpt'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="featured_image_url">Featured Image URL</label>
                                <input type="url" id="featured_image_url" name="featured_image_url" value="<?php echo htmlspecialchars($article['featured_image_url'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="content">Content *</label>
                                <textarea id="content" name="content" rows="20"><?php echo htmlspecialchars($article['content'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="tags">Tags (comma-separated)</label>
                                <input type="text" id="tags" name="tags" value="<?php echo htmlspecialchars($article['tag_names'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div id="seo-tab" class="tab-content">
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="meta_title">Meta Title</label>
                                <input type="text" id="meta_title" name="meta_title" value="<?php echo htmlspecialchars($article['meta_title'] ?? ''); ?>">
                                <small>Leave empty to use article title</small>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="meta_description">Meta Description</label>
                                <textarea id="meta_description" name="meta_description" rows="3"><?php echo htmlspecialchars($article['meta_description'] ?? ''); ?></textarea>
                                <small>Leave empty to use excerpt</small>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="meta_keywords">Meta Keywords</label>
                                <input type="text" id="meta_keywords" name="meta_keywords" value="<?php echo htmlspecialchars($article['meta_keywords'] ?? ''); ?>">
                                <small>Comma-separated keywords</small>
                            </div>
                        </div>
                    </div>
                    
                    <div id="settings-tab" class="tab-content">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="draft" <?php echo (isset($article['status']) && $article['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo (isset($article['status']) && $article['status'] === 'published') ? 'selected' : ''; ?>>Published</option>
                                    <option value="scheduled" <?php echo (isset($article['status']) && $article['status'] === 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="scheduled_at">Schedule For</label>
                                <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="<?php echo htmlspecialchars($article['scheduled_at'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="featured" name="featured" <?php echo (isset($article['featured']) && $article['featured']) ? 'checked' : ''; ?>>
                                    <label for="featured">Featured Article</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="articles.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $isEditing ? 'Update' : 'Create'; ?> Article
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        tinymce.init({
            selector: '#content',
            height: 500,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic backcolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | help',
            content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; font-size: 14px }'
        });
        
        function showTab(tabName) {
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            event.target.classList.add('active');
            document.getElementById(tabName + '-tab').classList.add('active');
        }
        
        document.getElementById('title').addEventListener('input', function() {
            if (!document.getElementById('slug').value) {
                document.getElementById('slug').value = this.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
            }
        });
    </script>
</body>
</html>
