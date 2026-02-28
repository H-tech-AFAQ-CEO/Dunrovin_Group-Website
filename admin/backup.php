<?php
require_once __DIR__ . '/../config/functions.php';

Auth::requireAuth();
Auth::requireRole('admin');

$db = db();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $backupType = $_POST['backup_type'] ?? 'full';
    
    if (!Security::validateCSRFToken($csrfToken)) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'error';
    } else {
        try {
            $backupPath = Utils::getSetting('backup_path', __DIR__ . '/../backups');
            
            if (!is_dir($backupPath)) {
                mkdir($backupPath, 0755, true);
            }
            
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "backup_{$backupType}_{$timestamp}.sql";
            $filepath = $backupPath . '/' . $filename;
            
            switch ($backupType) {
                case 'articles':
                    $sql = generateArticlesBackup();
                    break;
                case 'settings':
                    $sql = generateSettingsBackup();
                    break;
                default:
                    $sql = generateFullBackup();
                    break;
            }
            
            if (file_put_contents($filepath, $sql)) {
                $filesize = filesize($filepath);
                
                $db->insert('backup_logs', [
                    'filename' => $filename,
                    'file_size' => $filesize,
                    'backup_type' => $backupType,
                    'status' => 'success'
                ]);
                
                $message = "Backup created successfully: {$filename} (" . formatBytes($filesize) . ")";
                $messageType = 'success';
                
                if (isset($_POST['download']) && $_POST['download'] === '1') {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    header('Content-Length: ' . $filesize);
                    readfile($filepath);
                    exit;
                }
            } else {
                throw new Exception('Failed to write backup file');
            }
            
        } catch (Exception $e) {
            $message = 'Backup failed: ' . $e->getMessage();
            $messageType = 'error';
            
            $db->insert('backup_logs', [
                'filename' => $filename ?? 'unknown',
                'file_size' => 0,
                'backup_type' => $backupType,
                'status' => 'failed'
            ]);
        }
    }
}

$backupLogs = $db->fetchAll("
    SELECT * FROM backup_logs 
    ORDER BY created_at DESC 
    LIMIT 20
");

$csrfToken = Security::generateCSRFToken();

function generateFullBackup() {
    global $db;
    
    $tables = ['users', 'categories', 'articles', 'tags', 'article_tags', 'subscribers', 'settings', 'analytics', 'backup_logs'];
    $sql = "-- Luminary Journal Full Database Backup\n";
    $sql .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "-- Database: luminary_journal\n\n";
    
    foreach ($tables as $table) {
        $sql .= "-- Table: {$table}\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n\n";
        
        $createTable = $db->fetch("SHOW CREATE TABLE `{$table}`");
        $sql .= $createTable['Create Table'] . ";\n\n";
        
        $rows = $db->fetchAll("SELECT * FROM `{$table}`");
        if (!empty($rows)) {
            $columns = array_keys($rows[0]);
            $sql .= "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $escapedValues = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $escapedValues[] = 'NULL';
                    } else {
                        $escapedValues[] = "'" . addslashes($value) . "'";
                    }
                }
                $values[] = "(" . implode(', ', $escapedValues) . ")";
            }
            
            $sql .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    return $sql;
}

function generateArticlesBackup() {
    global $db;
    
    $sql = "-- Luminary Journal Articles Backup\n";
    $sql .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    
    $tables = ['articles', 'article_tags'];
    
    foreach ($tables as $table) {
        $sql .= "-- Table: {$table}\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n\n";
        
        $createTable = $db->fetch("SHOW CREATE TABLE `{$table}`");
        $sql .= $createTable['Create Table'] . ";\n\n";
        
        $rows = $db->fetchAll("SELECT * FROM `{$table}`");
        if (!empty($rows)) {
            $columns = array_keys($rows[0]);
            $sql .= "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $escapedValues = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $escapedValues[] = 'NULL';
                    } else {
                        $escapedValues[] = "'" . addslashes($value) . "'";
                    }
                }
                $values[] = "(" . implode(', ', $escapedValues) . ")";
            }
            
            $sql .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    return $sql;
}

function generateSettingsBackup() {
    global $db;
    
    $sql = "-- Luminary Journal Settings Backup\n";
    $sql .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    
    $tables = ['categories', 'settings'];
    
    foreach ($tables as $table) {
        $sql .= "-- Table: {$table}\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n\n";
        
        $createTable = $db->fetch("SHOW CREATE TABLE `{$table}`");
        $sql .= $createTable['Create Table'] . ";\n\n";
        
        $rows = $db->fetchAll("SELECT * FROM `{$table}`");
        if (!empty($rows)) {
            $columns = array_keys($rows[0]);
            $sql .= "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $escapedValues = [];
                foreach ($row as $value) {
                    if ($value === null) {
                        $escapedValues[] = 'NULL';
                    } else {
                        $escapedValues[] = "'" . addslashes($value) . "'";
                    }
                }
                $values[] = "(" . implode(', ', $escapedValues) . ")";
            }
            
            $sql .= implode(",\n", $values) . ";\n\n";
        }
    }
    
    return $sql;
}

function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup - Luminary Journal Admin</title>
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
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2d3748;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .backup-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .backup-option {
            padding: 1.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .backup-option:hover {
            border-color: #667eea;
            background: #f7fafc;
        }
        
        .backup-option.selected {
            border-color: #667eea;
            background: #ebf4ff;
        }
        
        .backup-option input[type="radio"] {
            display: none;
        }
        
        .backup-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #667eea;
        }
        
        .backup-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .backup-description {
            font-size: 0.875rem;
            color: #718096;
        }
        
        .backup-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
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
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-success {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-failed {
            background: #fed7d7;
            color: #c53030;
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
            .backup-options {
                grid-template-columns: 1fr;
            }
            
            .backup-actions {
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
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Create Backup</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="backup-options">
                        <label class="backup-option">
                            <input type="radio" name="backup_type" value="full" checked>
                            <div class="backup-icon">💾</div>
                            <div class="backup-title">Full Backup</div>
                            <div class="backup-description">Complete database with all tables and data</div>
                        </label>
                        
                        <label class="backup-option">
                            <input type="radio" name="backup_type" value="articles">
                            <div class="backup-icon">📄</div>
                            <div class="backup-title">Articles Only</div>
                            <div class="backup-description">Articles and tags only</div>
                        </label>
                        
                        <label class="backup-option">
                            <input type="radio" name="backup_type" value="settings">
                            <div class="backup-icon">⚙️</div>
                            <div class="backup-title">Settings Only</div>
                            <div class="backup-description">Categories and settings</div>
                        </label>
                    </div>
                    
                    <div class="backup-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="ph ph-download-simple"></i> Create Backup
                        </button>
                        <button type="submit" name="download" value="1" class="btn btn-secondary">
                            <i class="ph ph-arrow-down"></i> Create & Download
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Backup History</h2>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Filename</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backupLogs as $log): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($log['filename']); ?></td>
                                <td><?php echo ucfirst($log['backup_type']); ?></td>
                                <td><?php echo formatBytes($log['file_size']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $log['status']; ?>">
                                        <?php echo ucfirst($log['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo Utils::formatDate($log['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        document.querySelectorAll('.backup-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.backup-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>
</body>
</html>
