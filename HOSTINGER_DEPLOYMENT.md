# Hostinger Deployment Guide for Luminary Journal

## Quick Start Instructions

### 1. Upload Files to Hostinger
1. Compress all files in the `Dunrovin_Group` folder into a ZIP file
2. Log into your Hostinger control panel
3. Go to File Manager
4. Upload the ZIP file to the `public_html` directory
5. Extract the ZIP file
6. Ensure all files are in the correct directory structure

### 2. Create Database
1. In Hostinger control panel, go to **MySQL Databases**
2. Create a new database:
   - Database name: `luminary_journal` (or your preferred name)
   - Database user: Create a new user
   - Password: Generate a strong password
3. Note down the database credentials

### 3. Run Installation Wizard
1. Open your browser and navigate to: `https://yourdomain.com/install.php`
2. Follow the installation steps:
   - Step 1: Welcome screen
   - Step 2: Enter database credentials
   - Step 3: Test connection
   - Step 4: Create database tables
3. After completion, **delete the install.php file** for security

### 4. Access Your Website
- **Frontend**: `https://yourdomain.com`
- **Admin Panel**: `https://yourdomain.com/admin/login`
- **Default Login**: 
  - Username: `admin`
  - Password: `Admin@2026!StrongPassword`

## Detailed Setup Instructions

### Prerequisites
- Hostinger Shared Hosting or Premium Hosting
- PHP 7.4+ or 8.0+ (usually enabled by default)
- MySQL Database (included with Hostinger hosting)

### File Upload Process

#### Option 1: Using Hostinger File Manager
1. Log in to Hostinger control panel
2. Navigate to **File Manager**
3. Go to `public_html` directory
4. Click **Upload** and select your ZIP file
5. Right-click the ZIP file and select **Extract**
6. Move files if needed to ensure proper directory structure

#### Option 2: Using FTP
1. Use an FTP client (FileZilla, CyberDuck)
2. Connect with your Hostinger FTP credentials
3. Upload all files to `public_html` directory
4. Ensure file permissions are set correctly (755 for directories, 644 for files)

### Database Configuration

#### Creating Database via Hostinger Panel
1. Go to **MySQL Databases** in Hostinger control panel
2. Click **Create Database**
3. Enter database name: `luminary_journal`
4. Click **Create Database User**
5. Enter username and strong password
6. Assign the user to the database with all privileges

#### Database Credentials Example
```
Host: localhost
Database Name: u1234567_luminary
Database User: u1234567_admin
Database Password: YourSecurePassword123!
```

### Installation Wizard Walkthrough

#### Step 1: Welcome
- Review system requirements
- Click "Start Installation"

#### Step 2: Database Configuration
Enter your database details:
- **Database Host**: `localhost`
- **Database Name**: Your database name
- **Database User**: Your database username  
- **Database Password**: Your database password
- **Site URL**: `https://yourdomain.com`
- **Site Name**: Your blog name
- **Admin Email**: Your email address

#### Step 3: Connection Test
- The installer tests database connectivity
- If successful, it updates the `.env` file
- If failed, check your credentials and try again

#### Step 4: Database Setup
- Creates all necessary tables
- Sets up admin user account
- Configures basic settings
- Shows completion message

### Post-Installation Setup

#### Security Tasks
1. **Delete install.php** immediately after installation
2. **Change admin password** on first login
3. **Update .env file** with production values if needed
4. **Set file permissions** correctly:
   - Directories: 755
   - PHP files: 644
   - .env file: 600 (if possible)

#### Admin Panel Configuration
1. Log in at `https://yourdomain.com/admin/login`
2. Navigate to **Settings** to configure:
   - Site information
   - SEO settings
   - Email configuration
3. Create your first categories
4. Write and publish your first article

### Common Issues & Solutions

#### Database Connection Errors
- **Issue**: "Connection failed" message
- **Solution**: Verify database credentials in Hostinger panel
- **Check**: Database name, username, password, and host

#### File Permission Errors
- **Issue**: "Permission denied" errors
- **Solution**: Set correct permissions via FTP or File Manager
- **Directories**: 755, **Files**: 644

#### 404 Errors
- **Issue**: Pages not found
- **Solution**: Ensure `.htaccess` file is uploaded and working
- **Check**: Apache mod_rewrite is enabled (usually on Hostinger)

#### Blank Pages
- **Issue**: White screen of death
- **Solution**: Check PHP error logs in Hostinger panel
- **Common causes**: Syntax errors, memory limits

### URL Structure After Installation

#### Frontend URLs
- Homepage: `https://yourdomain.com/`
- Articles: `https://yourdomain.com/article/article-slug`
- Categories: `https://yourdomain.com/category/category-slug`
- Search: `https://yourdomain.com/search?q=query`
- Sitemap: `https://yourdomain.com/sitemap.xml`

#### Admin URLs
- Dashboard: `https://yourdomain.com/admin/`
- Articles: `https://yourdomain.com/admin/articles.php`
- Categories: `https://yourdomain.com/admin/categories.php`
- Settings: `https://yourdomain.com/admin/settings.php`
- Backup: `https://yourdomain.com/admin/backup.php`

### Performance Optimization

#### Hostinger-Specific Tips
1. **Enable PHP OPcache** (usually enabled by default)
2. **Use Hostinger's built-in caching**
3. **Optimize images** before uploading
4. **Enable Gzip compression** (already in .htaccess)

#### Recommended Settings
- PHP Memory Limit: 256M or higher
- Max Execution Time: 300 seconds
- Upload Max Filesize: 10M
- Post Max Size: 12M

### Backup Strategy

#### Automatic Backups
- Hostinger provides daily backups
- Use admin panel backup feature: `/admin/backup.php`
- Schedule regular exports

#### Manual Backups
1. Export database via Hostinger panel
2. Download all files via FTP
3. Store backups locally

### SSL/HTTPS Setup

#### Free SSL Certificate
1. Hostinger provides free Let's Encrypt SSL
2. Enable SSL in Hostinger panel
3. Uncomment HTTPS redirect in `.htaccess`:
```apache
# Force HTTPS
<IfModule mod_rewrite.c>
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

### Support & Troubleshooting

#### Hostinger Support
- 24/7 Live Chat support
- Knowledge base at hostinger.com
- Community forums

#### Common Debugging Steps
1. Check PHP error logs in Hostinger panel
2. Verify file permissions
3. Test database connection
4. Clear browser cache
5. Disable browser extensions

### Migration from Local XAMPP

If moving from local XAMPP to Hostinger:

1. **Export local database**:
   ```bash
   mysqldump -u root -p luminary_journal > local_backup.sql
   ```

2. **Import to Hostinger**:
   - Use Hostinger's phpMyAdmin
   - Import the SQL file

3. **Update .env file**:
   - Change database credentials
   - Update site URL
   - Update file paths

4. **Test thoroughly**:
   - All pages load correctly
   - Admin panel works
   - Database operations function

---

## Quick Checklist Before Going Live

- [ ] All files uploaded to `public_html`
- [ ] Database created and user assigned
- [ ] Installation wizard completed successfully
- [ ] `install.php` file deleted
- [ ] Admin password changed
- [ ] SSL certificate enabled
- [ ] Site settings configured
- [ ] Test article published
- [ ] All links working correctly
- [ ] Mobile responsiveness checked

Your Luminary Journal is now ready for production on Hostinger!
