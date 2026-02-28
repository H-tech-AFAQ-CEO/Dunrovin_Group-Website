-- Luminary Journal Database Schema
-- Created for modern blog/CMS system

-- Create database
CREATE DATABASE IF NOT EXISTS luminary_journal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE luminary_journal;

-- Users table for admin authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'editor', 'author') DEFAULT 'author',
    bio TEXT,
    avatar_url VARCHAR(255),
    social_links JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#c8974a',
    icon VARCHAR(50),
    meta_title VARCHAR(255),
    meta_description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Articles table
CREATE TABLE articles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    featured_image_url VARCHAR(255),
    author_id INT NOT NULL,
    category_id INT,
    status ENUM('draft', 'scheduled', 'published', 'archived') DEFAULT 'draft',
    featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    read_time_minutes INT DEFAULT 5,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords VARCHAR(255),
    og_image_url VARCHAR(255),
    published_at TIMESTAMP NULL,
    scheduled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    
    INDEX idx_status (status),
    INDEX idx_published (published_at),
    INDEX idx_category (category_id),
    INDEX idx_author (author_id),
    INDEX idx_featured (featured),
    FULLTEXT idx_search (title, excerpt, content)
);

-- Article tags relationship
CREATE TABLE tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE article_tags (
    article_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (article_id, tag_id),
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

-- Newsletter subscribers
CREATE TABLE subscribers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(100),
    status ENUM('active', 'unsubscribed', 'bounced') DEFAULT 'active',
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL
);

-- Site settings
CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Analytics data
CREATE TABLE analytics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    article_id INT NOT NULL,
    date DATE NOT NULL,
    views INT DEFAULT 0,
    unique_visitors INT DEFAULT 0,
    avg_read_time INT DEFAULT 0,
    bounce_rate DECIMAL(5,2) DEFAULT 0.00,
    
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_article_date (article_id, date),
    INDEX idx_date (date)
);

-- Backup logs
CREATE TABLE backup_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL,
    backup_type ENUM('full', 'articles', 'settings') DEFAULT 'full',
    status ENUM('success', 'failed', 'partial') DEFAULT 'success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: Admin@2026!StrongPassword)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES 
('admin', 'admin@luminaryjournal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Insert default categories
INSERT INTO categories (name, slug, description, color, icon) VALUES 
('Technology', 'technology', 'Latest in tech, AI, software, and digital innovation', '#2a6a8a', 'ph-cpu'),
('Design', 'design', 'UI/UX, graphic design, architecture, and creative arts', '#6b5a9a', 'ph-pen-nib'),
('Culture', 'culture', 'Society, arts, literature, and cultural commentary', '#b84a2e', 'ph-music-notes'),
('Science', 'science', 'Scientific discoveries, research, and breakthroughs', '#4a7c6f', 'ph-planet');

-- Insert default tags
INSERT INTO tags (name, slug) VALUES 
('Artificial Intelligence', 'artificial-intelligence'),
('Web Development', 'web-development'),
('User Experience', 'user-experience'),
('Climate Change', 'climate-change'),
('Space Exploration', 'space-exploration'),
('Future of Work', 'future-of-work'),
('Philosophy', 'philosophy'),
('Economics', 'economics'),
('Health', 'health'),
('Architecture', 'architecture');

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES 
('site_name', 'Luminary Journal', 'string', 'Site name'),
('site_description', 'Sharp essays, in-depth features, and cultural commentary on technology, design, society, and the future.', 'string', 'Site description'),
('site_url', 'https://localhost/Dunrovin%20Group', 'string', 'Base URL of the site'),
('admin_email', 'admin@luminaryjournal.com', 'string', 'Admin contact email'),
('posts_per_page', '12', 'integer', 'Number of posts per page'),
('enable_comments', 'false', 'boolean', 'Enable comments on articles'),
('enable_newsletter', 'true', 'boolean', 'Enable newsletter subscription'),
('social_links', '{"twitter":"https://twitter.com/luminaryjournal","instagram":"https://instagram.com/luminaryjournal","linkedin":"https://linkedin.com/company/luminaryjournal"}', 'json', 'Social media links');

-- Insert sample articles
INSERT INTO articles (title, slug, excerpt, content, author_id, category_id, status, featured, read_time_minutes, published_at) VALUES 
('The Quiet Revolution Reshaping How We Think About Intelligence', 'quiet-revolution-intelligence', 'As large language models move beyond novelty into infrastructure, the deeper question isn\'t what AI can do — it\'s what it means for the humans building alongside it.', '<p>As we stand at the threshold of a new era in artificial intelligence, it\'s becoming increasingly clear that we\'re not just building tools — we\'re shaping the future of human cognition itself.</p><p>The rapid advancement of large language models has transformed from a technical curiosity into fundamental infrastructure. Yet amidst this transformation, we must ask ourselves: What does it mean to be human in an age of thinking machines?</p>', 1, 1, 'published', TRUE, 14, '2026-02-21 10:00:00'),
('Why the Best Engineers Are Learning to Work Less, Not More', 'best-engineers-work-less', 'The cult of the 100-hour week is finally losing its grip on Silicon Valley — and the data on output quality suggests it was never justified to begin with.', '<p>For decades, Silicon Valley has celebrated the cult of overwork. The 100-hour week was worn as a badge of honor, a testament to dedication and passion.</p><p>But something is changing. Recent data from leading tech companies suggests that shorter, more focused work periods actually produce better results.</p>', 1, 1, 'published', FALSE, 9, '2026-02-18 14:30:00'),
('Generative Aesthetics: When Algorithms Become the Artist', 'generative-aesthetics-algorithms-artist', 'A new wave of designers is using neural image models not as crutches but as genuine collaborators — and the results are challenging our definitions of authorship.', '<p>The line between human creativity and machine generation is blurring in ways we never anticipated.</p><p>What happens when the algorithm becomes more than just a tool? When it starts to influence creative decisions in real-time?</p>', 1, 2, 'published', FALSE, 11, '2026-02-17 09:15:00');

-- Insert sample article tags
INSERT INTO article_tags (article_id, tag_id) VALUES 
(1, 1), (1, 7),
(2, 2), (2, 5),
(3, 1), (3, 3), (3, 9);
