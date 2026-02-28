<?php
require_once __DIR__ . '/database.php';

class Security {
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    public static function validateCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID);
    }
    
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public static function generateSlug($text) {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-');
    }
    
    public static function generateUniqueSlug($text, $table, $column = 'slug') {
        $slug = self::generateSlug($text);
        $originalSlug = $slug;
        $counter = 1;
        
        $db = db();
        while (true) {
            $result = $db->fetch("SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?", [$slug]);
            if ($result['count'] == 0) {
                return $slug;
            }
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
    }
}

class Utils {
    public static function truncateText($text, $length = 150, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . $suffix;
    }
    
    public static function formatDate($date, $format = 'F j, Y') {
        return date($format, strtotime($date));
    }
    
    public static function timeAgo($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            return floor($diff / 60) . ' minutes ago';
        } elseif ($diff < 86400) {
            return floor($diff / 3600) . ' hours ago';
        } elseif ($diff < 2592000) {
            return floor($diff / 86400) . ' days ago';
        } else {
            return self::formatDate($datetime);
        }
    }
    
    public static function calculateReadTime($content) {
        $wordCount = str_word_count(strip_tags($content));
        $wordsPerMinute = 200;
        return max(1, ceil($wordCount / $wordsPerMinute));
    }
    
    public static function getSetting($key, $default = null) {
        $db = db();
        $result = $db->fetch("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
        
        if ($result) {
            $value = $result['setting_value'];
            
            $typeResult = $db->fetch("SELECT setting_type FROM settings WHERE setting_key = ?", [$key]);
            $type = $typeResult['setting_type'] ?? 'string';
            
            switch ($type) {
                case 'boolean':
                    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
                case 'integer':
                    return (int) $value;
                case 'json':
                    return json_decode($value, true);
                default:
                    return $value;
            }
        }
        
        return $default;
    }
    
    public static function updateSetting($key, $value, $type = 'string') {
        $db = db();
        
        if ($type === 'json') {
            $value = json_encode($value);
        }
        
        $db->query(
            "INSERT INTO settings (setting_key, setting_value, setting_type) 
             VALUES (?, ?, ?) 
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)",
            [$key, $value, $type]
        );
        
        return true;
    }
    
    public static function paginate($query, $page = 1, $perPage = 12, $params = []) {
        $db = db();
        
        $offset = ($page - 1) * $perPage;
        $limitQuery = $query . " LIMIT {$perPage} OFFSET {$offset}";
        
        $items = $db->fetchAll($limitQuery, $params);
        
        $countQuery = "SELECT COUNT(*) as total FROM (" . $query . ") as count_table";
        $totalResult = $db->fetch($countQuery, $params);
        $total = $totalResult['total'];
        
        return [
            'items' => $items,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'total_pages' => ceil($total / $perPage),
            'has_next' => $page < ceil($total / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    public static function createMetaTags($title, $description, $url = null, $image = null) {
        $siteName = self::getSetting('site_name', 'Luminary Journal');
        $siteUrl = self::getSetting('site_url', 'https://localhost');
        $url = $url ?: $siteUrl;
        $image = $image ?: $siteUrl . '/images/default-og.jpg';
        
        $tags = [
            '<title>' . htmlspecialchars($title) . '</title>',
            '<meta name="description" content="' . htmlspecialchars($description) . '">',
            '<meta name="keywords" content="articles, essays, blog, technology, design, culture, society, journalism">',
            '<meta name="author" content="' . $siteName . '">',
            '<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">',
            '<link rel="canonical" href="' . htmlspecialchars($url) . '">',
            '',
            '<meta property="og:type" content="article">',
            '<meta property="og:site_name" content="' . htmlspecialchars($siteName) . '">',
            '<meta property="og:title" content="' . htmlspecialchars($title) . '">',
            '<meta property="og:description" content="' . htmlspecialchars($description) . '">',
            '<meta property="og:url" content="' . htmlspecialchars($url) . '">',
            '<meta property="og:image" content="' . htmlspecialchars($image) . '">',
            '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
            '<meta property="og:locale" content="en_US">',
            '',
            '<meta name="twitter:card" content="summary_large_image">',
            '<meta name="twitter:site" content="@LuminaryJournal">',
            '<meta name="twitter:creator" content="@LuminaryJournal">',
            '<meta name="twitter:title" content="' . htmlspecialchars($title) . '">',
            '<meta name="twitter:description" content="' . htmlspecialchars($description) . '">',
            '<meta name="twitter:image" content="' . htmlspecialchars($image) . '">'
        ];
        
        return implode("\n", $tags);
    }
}

class Auth {
    public static function login($username, $password) {
        $db = db();
        $user = $db->fetch(
            "SELECT * FROM users WHERE username = ? AND is_active = 1",
            [$username]
        );
        
        if ($user && Security::verifyPassword($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            $db->query(
                "UPDATE users SET last_login = NOW() WHERE id = ?",
                [$user['id']]
            );
            
            return true;
        }
        
        return false;
    }
    
    public static function logout() {
        session_destroy();
        unset($_SESSION);
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            header('Location: /admin/login.php');
            exit;
        }
    }
    
    public static function requireRole($role) {
        self::requireAuth();
        
        if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo 'Access denied';
            exit;
        }
    }
    
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        $db = db();
        return $db->fetch(
            "SELECT id, username, email, full_name, role, bio, avatar_url FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
    }
}

session_start();
