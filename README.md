# Luminary Journal - Modern Blog/CMS System

A complete, modern blog and content management system built with PHP, MySQL, and featuring a beautiful responsive design.

## Features

### 🎨 Modern Frontend
- Responsive design that works on mobile, tablet, and desktop
- Beautiful typography and layout
- Smooth animations and interactions
- Clean, professional aesthetic

### 📝 Content Management
- Full article management (draft, schedule, publish)
- Category and tag system
- Rich text editor with TinyMCE
- SEO-optimized URLs and meta tags
- Image upload and management

### 🔍 Search & Discovery
- Full-text search functionality
- Category-based browsing
- Related articles suggestions
- Tag-based filtering

### 🛡️ Security & Performance
- CSRF protection
- Input validation and sanitization
- SQL injection prevention
- Security headers
- Gzip compression
- Browser caching

### 📊 Admin Dashboard
- Intuitive admin interface
- Analytics and statistics
- User management
- Backup system
- Settings management

### 🔧 Technical Features
- Clean URLs with .htaccess
- XML sitemap generation
- Responsive design
- SEO optimization
- Database backup system
- Environment configuration

## Setup Instructions

### 1. Server Requirements
- PHP 7.4+ or PHP 8.0+
- MySQL 5.7+ or MariaDB 10.2+
- Apache with mod_rewrite enabled
- SSL certificate (recommended)

### 2. Database Setup

1. Create a new MySQL database:
```sql
CREATE DATABASE luminary_journal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u username -p luminary_journal < database.sql
```

### 3. Configuration

1. Copy and configure environment variables:
```bash
# The .env file is already created with secure defaults
# Update these values with your actual database credentials
```

2. Set file permissions:
```bash
chmod 755 .
chmod 644 .htaccess
chmod 600 .env
mkdir backups
chmod 755 backups
```

### 4. Web Server Configuration

#### Apache
Ensure mod_rewrite is enabled and .htaccess files are allowed.

#### Nginx
Add this to your server block:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
    fastcgi_index index.php;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

## Access Points

### Frontend
- **Homepage**: `/` or `/index.html`
- **Articles**: `/article/article-slug`
- **Categories**: `/category/category-slug`
- **Search**: `/search?q=query`
- **Sitemap**: `/sitemap.xml`

### Admin Panel
- **Login**: `/admin/login.php`
- **Dashboard**: `/admin/`
- **Articles**: `/admin/articles.php`
- **Categories**: `/admin/categories.php`
- **Backup**: `/admin/backup.php`

## Default Credentials

**Admin Login:**
- Username: `admin`
- Password: `Admin@2026!StrongPassword`

**Database:**
- Username: `luminary_admin`
- Password: `Luminary@2026!SecureKey`
- Database: `luminary_journal`

⚠️ **Important**: Change these passwords immediately after setup!

## File Structure

```
├── admin/                  # Admin panel files
│   ├── index.php          # Admin dashboard
│   ├── login.php          # Admin login
│   ├── articles.php       # Article management
│   ├── categories.php     # Category management
│   └── backup.php        # Backup system
├── config/                # Configuration files
│   ├── database.php       # Database connection
│   └── functions.php      # Utility functions
├── .env                   # Environment variables
├── .htaccess              # URL rewriting & security
├── database.sql           # Database schema
├── index.html             # Homepage
├── article.php            # Article pages
├── category.php           # Category pages
├── search.php             # Search functionality
├── sitemap.php            # XML sitemap
├── 404.php               # Error page
└── backups/               # Database backups
```

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Input Validation**: All user inputs are sanitized
- **SQL Injection Prevention**: Using prepared statements
- **XSS Protection**: Content Security Policy headers
- **File Protection**: Sensitive files are blocked
- **Session Security**: Secure session configuration

## SEO Features

- **Clean URLs**: Human-readable URLs
- **Meta Tags**: Dynamic meta tags for all pages
- **XML Sitemap**: Auto-generated sitemap
- **Structured Data**: JSON-LD markup
- **Open Graph**: Social media optimization
- **Twitter Cards**: Twitter optimization

## Performance Optimization

- **Gzip Compression**: Automatic compression
- **Browser Caching**: Static asset caching
- **Image Optimization**: Responsive images
- **Minified Code**: Optimized CSS and JS
- **Database Indexing**: Proper database indexes

## Backup System

The backup system creates:
- **Full Backups**: Complete database export
- **Article Backups**: Articles and tags only
- **Settings Backups**: Categories and settings

Backups are stored in `/backups/` directory with timestamps.

## Customization

### Colors & Typography
Edit the CSS variables in the stylesheet:
```css
:root {
    --gold: #c8974a;
    --ink: #0f0e0d;
    --paper: #faf8f4;
}
```

### Site Settings
Update settings in the admin panel or directly in the database:
- Site name and description
- Social media links
- Email settings
- SEO preferences

## Support

For issues and questions:
1. Check the error logs
2. Verify file permissions
3. Ensure database connectivity
4. Review .htaccess configuration

## License

This project is open source and available under the MIT License.

---

**Luminary Journal** - Ideas Worth Reading
