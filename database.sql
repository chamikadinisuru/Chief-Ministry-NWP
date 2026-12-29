-- NWP Chief Ministry Website Database
-- Create and use database
CREATE DATABASE IF NOT EXISTS cmnwp_db CHARACTER SET utf8 COLLATE utf8_unicode_ci;
USE cmnwp_db;

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(200),
    email VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (password: admin123)
-- Default password is: password
-- Hash generated with: password_hash('password', PASSWORD_DEFAULT)
INSERT INTO admin_users (username, password, full_name, email) VALUES
('admin', '$2y$10$TKh8H1.PfQ1vsGhGDvIkuuTqZEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@cmnwp.lk');

-- Slider Table
CREATE TABLE IF NOT EXISTS sliders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(300),
    subtitle VARCHAR(500),
    image VARCHAR(500) NOT NULL,
    link VARCHAR(500),
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample sliders
INSERT INTO sliders (title, subtitle, image, sort_order, status) VALUES
('වයඹ පළාත් සභාව', 'North Western Provincial Council', 'assets/images/slider1.jpg', 1, 1),
('ශ්‍රේෂ්ඨ සේවාවක්', 'Serving the People of North Western Province', 'assets/images/slider2.jpg', 2, 1),
('සංවර්ධනය සහ ප්‍රගතිය', 'Development & Progress for All', 'assets/images/slider3.jpg', 3, 1);

-- Ministry Officials (Secretary and senior officers shown on the Contact page)
CREATE TABLE IF NOT EXISTS ministry_officials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    name_si VARCHAR(300) DEFAULT NULL,
    designation VARCHAR(250) NOT NULL,
    designation_si VARCHAR(300) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    office_phone VARCHAR(60) DEFAULT NULL,
    mobile VARCHAR(60) DEFAULT NULL,
    fax VARCHAR(60) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    status TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- News & Announcements Table
CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    title_si VARCHAR(500),
    content TEXT,
    content_si TEXT,
    image VARCHAR(500),
    attachment VARCHAR(500),
    attachment_name VARCHAR(255),
    attachment_size INT,
    category ENUM('news','announcement','event') DEFAULT 'news',
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Pages Table
CREATE TABLE IF NOT EXISTS pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_key VARCHAR(100) NOT NULL UNIQUE,
    title VARCHAR(300),
    title_si VARCHAR(300),
    content TEXT,
    content_si TEXT,
    status TINYINT DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default pages
INSERT INTO pages (page_key, title, title_si, content, content_si) VALUES
('about', 'About Chief Ministry', 'ප්‍රධාන අමාත්‍යාංශය පිළිබඳව', 'The Chief Minister of North Western Province is responsible for the governance and development of the province.', 'වයඹ පළාතේ ප්‍රධාන අමාත්‍යවරයා පළාතේ පාලනය සහ සංවර්ධනය සඳහා වගකිව යුතු වේ.'),
('vision', 'Vision & Mission', 'දැක්ම සහ මෙහෙවර', 'Our vision is to build a prosperous and developed North Western Province.', 'අපගේ දැක්ම වන්නේ සමෘද්ධිමත් සහ සංවර්ධිත වයඹ පළාතක් ගොඩනැගීමයි.');

-- Gallery Table
CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(300),
    image VARCHAR(500) NOT NULL,
    album VARCHAR(200) DEFAULT 'General',
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Downloads Table
CREATE TABLE IF NOT EXISTS downloads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    title_si VARCHAR(500),
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    category VARCHAR(200),
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Contact/Site Settings Table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value) VALUES
('site_title', 'North Western Provincial Council'),
('site_title_si', 'වයඹ පළාත් සභාව'),
('site_subtitle', 'Ministry of Finance, Agriculture and Women Affairs'),
('site_subtitle_si', 'මුදල්, කෘෂිකර්ම හා කාන්තා කටයුතු අමාත්‍යාංශය'),
('header_brand_align', 'left'),
('header_office_label', 'Office Hours'),
('header_office_label_si', 'කාර්යාල වේලාවන්'),
('header_office_text', 'Monday to Friday, 8.30 a.m. – 4.30 p.m.'),
('header_office_text_si', 'සඳුදා සිට සිකුරාදා දක්වා, පෙ.ව. 8.30 – ප.ව. 4.30'),
('header_show_office', '1'),
('header_sitemap_label', 'Site Map'),
('header_sitemap_label_si', 'අඩවි සිතියම'),
('header_sitemap_url', 'pages/sitemap.php'),
('header_menu_label', 'Menu'),
('header_menu_label_si', 'මෙනුව'),
('nav_home', 'Home'), ('nav_home_si', 'මුල් පිටුව'),
('nav_about', 'About'), ('nav_about_si', 'අප ගැන'),
('nav_news', 'News'), ('nav_news_si', 'පුවත්'),
('nav_announcements', 'Announcements'), ('nav_announcements_si', 'නිවේදන'),
('nav_gallery', 'Gallery'), ('nav_gallery_si', 'ගැලරිය'),
('nav_downloads', 'Downloads'), ('nav_downloads_si', 'බාගත කිරීම්'),
('nav_contact', 'Contact Us'), ('nav_contact_si', 'අප හා සම්බන්ධ වන්න'),
('chief_minister_name', 'Hon. Chief Minister'),
('chief_minister_name_si', 'ගරු ප්‍රධාන අමාත්‍ය'),
('address', 'Chief Minister\'s Office, Kurunegala, Sri Lanka'),
('phone', '+94 37 222 2222'),
('email', 'info@cmnwp.lk'),
('facebook', '#'),
('twitter', '#'),
('youtube', '#'),
('logo', 'assets/images/logo.png'),
('cm_photo', 'assets/images/cm-photo.jpg'),
('footer_text', '© 2024 North Western Provincial Council. All Rights Reserved.');

-- Quick Links Table
CREATE TABLE IF NOT EXISTS quick_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(300) NOT NULL,
    url VARCHAR(500) NOT NULL,
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
);

INSERT INTO quick_links (title, url, sort_order) VALUES
('Department of Local Government', 'https://dolgnwp.lk', 1),
('North Western Provincial Council', '#', 2),
('Ministry of Finance', '#', 3),
('Ministry of Education', '#', 4),
('Ministry of Health', '#', 5);
