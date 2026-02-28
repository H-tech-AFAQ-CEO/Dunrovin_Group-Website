<?php
/**
 * Hostinger Installation Script for Luminary Journal
 * This script helps set up the database and configuration for Hostinger hosting
 */

// Prevent direct access except during installation
define('INSTALLATION_MODE', true);

// Error reporting for installation
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luminary Journal - Hostinger Installation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8f9fa; color: #333; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: white; padding: 40px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .step { margin-bottom: 30px; padding: 20px; border-left: 4px solid #667eea; background: #f8f9ff; border-radius: 5px; }
        .step h3 { color: #667eea; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 5px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; }
        .btn { background: #667eea; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: 600; }
        .btn:hover { background: #5a6fd8; }
        .btn:disabled { background: #ccc; cursor: not-allowed; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .progress { width: 100%; height: 20px; background: #e9ecef; border-radius: 10px; overflow: hidden; margin: 20px 0; }
        .progress-bar { height: 100%; background: #667eea; transition: width 0.3s ease; }
        .check-list { list-style: none; padding: 0; }
        .check-list li { padding: 8px 0; border-bottom: 1px solid #eee; }
        .check-list li:before { content: "✓ "; color: #28a745; font-weight: bold; }
        .hidden { display: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Luminary Journal</h1>
            <p>Hostinger Installation Wizard</p>
        </div>
        <div class="content">
            <?php
            $step = isset($_POST['step']) ? (int)$_POST['step'] : 1;
            
            switch($step) {
                case 1:
                    showStep1();
                    break;
                case 2:
                    showStep2();
                    break;
                case 3:
                    showStep3();
                    break;
                case 4:
                    showStep4();
                    break;
                default:
                    showStep1();
            }
            ?>
        </div>
    </div>

    <?php
    function showStep1() {
        ?>
        <div class="step">
            <h3>Step 1: Welcome</h3>
            <p>Welcome to the Luminary Journal installation wizard for Hostinger. This will help you set up your blog/CMS system.</p>
            <div class="check-list">
                <li>PHP 7.4+ or 8.0+ available</li>
                <li>MySQL database available</li>
                <li>File permissions writable</li>
            </div>
        </div>
        
        <form method="post">
            <input type="hidden" name="step" value="2">
            <button type="submit" class="btn">Start Installation</button>
        </form>
        <?php
    }

    function showStep2() {
        ?>
        <div class="step">
            <h3>Step 2: Database Configuration</h3>
            <p>Please enter your Hostinger database credentials. You can find these in your Hostinger control panel.</p>
        </div>
        
        <form method="post">
            <input type="hidden" name="step" value="3">
            
            <div class="form-group">
                <label for="db_host">Database Host:</label>
                <input type="text" id="db_host" name="db_host" value="localhost" required>
            </div>
            
            <div class="form-group">
                <label for="db_name">Database Name:</label>
                <input type="text" id="db_name" name="db_name" required placeholder="your_database_name">
            </div>
            
            <div class="form-group">
                <label for="db_user">Database User:</label>
                <input type="text" id="db_user" name="db_user" required placeholder="your_database_user">
            </div>
            
            <div class="form-group">
                <label for="db_pass">Database Password:</label>
                <input type="password" id="db_pass" name="db_pass" required placeholder="your_database_password">
            </div>
            
            <div class="form-group">
                <label for="site_url">Site URL:</label>
                <input type="url" id="site_url" name="site_url" required placeholder="https://yourdomain.com">
            </div>
            
            <div class="form-group">
                <label for="site_name">Site Name:</label>
                <input type="text" id="site_name" name="site_name" value="Luminary Journal" required>
            </div>
            
            <div class="form-group">
                <label for="admin_email">Admin Email:</label>
                <input type="email" id="admin_email" name="admin_email" required placeholder="admin@yourdomain.com">
            </div>
            
            <button type="submit" class="btn">Test Connection & Continue</button>
        </form>
        <?php
    }

    function showStep3() {
        $db_host = $_POST['db_host'];
        $db_name = $_POST['db_name'];
        $db_user = $_POST['db_user'];
        $db_pass = $_POST['db_pass'];
        $site_url = $_POST['site_url'];
        $site_name = $_POST['site_name'];
        $admin_email = $_POST['admin_email'];
        
        // Test database connection
        try {
            $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
            $pdo = new PDO($dsn, $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Connection successful
            updateEnvFile($db_host, $db_name, $db_user, $db_pass, $site_url, $site_name, $admin_email);
            
            ?>
            <div class="success">
                ✓ Database connection successful!
            </div>
            
            <div class="step">
                <h3>Step 3: Database Setup</h3>
                <p>The installer will now create the necessary database tables.</p>
            </div>
            
            <form method="post">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="db_host" value="<?= htmlspecialchars($db_host) ?>">
                <input type="hidden" name="db_name" value="<?= htmlspecialchars($db_name) ?>">
                <input type="hidden" name="db_user" value="<?= htmlspecialchars($db_user) ?>">
                <input type="hidden" name="db_pass" value="<?= htmlspecialchars($db_pass) ?>">
                
                <button type="submit" class="btn">Create Database Tables</button>
            </form>
            <?php
            
        } catch (PDOException $e) {
            ?>
            <div class="error">
                ✗ Database connection failed: <?= htmlspecialchars($e->getMessage()) ?>
            </div>
            
            <p>Please check your database credentials and try again.</p>
            
            <form method="post">
                <input type="hidden" name="step" value="2">
                <button type="submit" class="btn">Go Back</button>
            </form>
            <?php
        }
    }

    function showStep4() {
        $db_host = $_POST['db_host'];
        $db_name = $_POST['db_name'];
        $db_user = $_POST['db_user'];
        $db_pass = $_POST['db_pass'];
        
        try {
            $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
            $pdo = new PDO($dsn, $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Read and execute database schema
            $schemaFile = __DIR__ . '/database.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                
                // Remove comments and split statements
                $sql = preg_replace('/--.*$/m', '', $sql);
                $statements = array_filter(array_map('trim', explode(';', $sql)));
                
                foreach ($statements as $statement) {
                    if (!empty($statement)) {
                        $pdo->exec($statement);
                    }
                }
                
                // Create admin user
                $admin_pass = password_hash('Admin@2026!StrongPassword', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, 'admin')");
                $stmt->execute(['admin', $_POST['admin_email'] ?? 'admin@luminaryjournal.com', $admin_pass, 'Administrator']);
                
                ?>
                <div class="success">
                    ✓ Installation completed successfully!
                </div>
                
                <div class="step">
                    <h3>Installation Complete!</h3>
                    <p>Your Luminary Journal installation is now ready.</p>
                    
                    <div class="check-list">
                        <li>Database tables created</li>
                        <li>Admin user created</li>
                        <li>Configuration updated</li>
                        <li>Security settings applied</li>
                    </div>
                    
                    <div class="warning">
                        <strong>Important:</strong> Delete this install.php file for security.
                    </div>
                </div>
                
                <h4>Next Steps:</h4>
                <ol>
                    <li>Delete this installation file (install.php)</li>
                    <li>Log in to your admin panel: <a href="<?= htmlspecialchars($_POST['site_url'] ?? '') ?>/admin/login" target="_blank">Admin Login</a></li>
                    <li>Username: <code>admin</code></li>
                    <li>Password: <code>Admin@2026!StrongPassword</code></li>
                    <li>Change your admin password immediately</li>
                </ol>
                
                <form method="post">
                    <input type="hidden" name="step" value="5">
                    <button type="submit" class="btn">Finish Installation</button>
                </form>
                <?php
                
            } else {
                ?>
                <div class="error">
                    ✗ Database schema file not found. Please ensure database.sql exists.
                </div>
                <?php
            }
            
        } catch (PDOException $e) {
            ?>
            <div class="error">
                ✗ Database setup failed: <?= htmlspecialchars($e->getMessage()) ?>
            </div>
            <?php
        }
    }

    function updateEnvFile($db_host, $db_name, $db_user, $db_pass, $site_url, $site_name, $admin_email) {
        $envContent = "# Database Configuration - Hostinger\n";
        $envContent .= "DB_HOST=$db_host\n";
        $envContent .= "DB_NAME=$db_name\n";
        $envContent .= "DB_USER=$db_user\n";
        $envContent .= "DB_PASS=$db_pass\n\n";
        
        $envContent .= "# Admin Credentials\n";
        $envContent .= "ADMIN_USER=admin\n";
        $envContent .= "ADMIN_PASS=Admin@2026!StrongPassword\n";
        $envContent .= "ADMIN_EMAIL=" . ($admin_email ?? 'admin@luminaryjournal.com') . "\n\n";
        
        $envContent .= "# Site Configuration\n";
        $envContent .= "SITE_URL=$site_url\n";
        $envContent .= "SITE_NAME=$site_name\n";
        $envContent .= "SITE_DESCRIPTION=Sharp essays, in-depth features, and cultural commentary on technology, design, society, and the future.\n";
        $envContent .= "SITE_EMAIL=" . ($admin_email ?? 'contact@luminaryjournal.com') . "\n\n";
        
        $envContent .= "# Security Keys\n";
        $envContent .= "JWT_SECRET=JwtSecretKey2026!LuminaryJournalSecure\n";
        $envContent .= "CSRF_SECRET=CsrfSecret2026!LuminaryProtect\n\n";
        
        $envContent .= "# Backup Configuration\n";
        $envContent .= "BACKUP_PATH=__DIR__/backups\n";
        $envContent .= "BACKUP_SCHEDULE=daily\n";
        
        file_put_contents(__DIR__ . '/.env', $envContent);
    }
    ?>
</body>
</html>
