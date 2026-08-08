-- BlogSphere CMS Database Schema & Seed Data
-- Database Engine: MySQL / MariaDB


-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT 'default-avatar.png',
  `bio` TEXT DEFAULT NULL,
  `role` ENUM('admin', 'editor', 'author', 'normal') NOT NULL DEFAULT 'normal',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `slug` VARCHAR(60) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT 'default-category.jpg',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: posts
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `posts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `short_description` VARCHAR(500) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `featured_image` VARCHAR(255) DEFAULT 'default-post.jpg',
  `status` ENUM('draft', 'published') NOT NULL DEFAULT 'published',
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_editors_pick` TINYINT(1) DEFAULT 0,
  `scheduled_at` DATETIME DEFAULT NULL,
  `views` INT UNSIGNED DEFAULT 0,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` VARCHAR(255) DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: comments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `comment` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'spam') NOT NULL DEFAULT 'approved',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`parent_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: tags
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tags` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `slug` VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: post_tags
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_tags` (
  `post_id` INT UNSIGNED NOT NULL,
  `tag_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `tag_id`),
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: post_likes
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_likes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `post_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_post_ip` (`post_id`, `ip_address`),
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: bookmarks
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_bookmark` (`user_id`, `post_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: newsletter
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `newsletter` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `status` ENUM('active', 'unsubscribed') NOT NULL DEFAULT 'active',
  `subscribed_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(50) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: contact_messages
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: password_resets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================
-- SEED DATA INSERTION
-- ========================================================

-- Insert Initial Users (Password for all seeded accounts is 'Admin@123456' hashed with PASSWORD_BCRYPT)
-- Hash generated for 'Admin@123456': '$2y$10$7R4d.1wKzS8B2/7sA6HhO.7Q6aLzX5yU4W0dOqVzC5K7V6H0z6a6O'
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `avatar`, `bio`, `role`, `status`) VALUES
(1, 'admin', 'admin@blogsphere.com', '$2y$10$rHlaJZFpyBm11jUF/vNPJuUcohuXwBJ8TynjMQ94hmC1CDzIpk9oO', 'Alex Tech Admin', 'avatar-admin.jpg', 'Senior Full-Stack Architect & Tech Lead at BlogSphere CMS. Passionate about web performance and PHP architecture.', 'admin', 'active'),
(2, 'sarah_code', 'sarah.dev@blogsphere.com', '$2y$10$rHlaJZFpyBm11jUF/vNPJuUcohuXwBJ8TynjMQ94hmC1CDzIpk9oO', 'Sarah Jenkins', 'avatar-sarah.jpg', 'Software Engineer & AI Researcher specializing in modern web techniques and PHP 8+ features.', 'author', 'active'),
(3, 'david_security', 'david.sec@blogsphere.com', '$2y$10$rHlaJZFpyBm11jUF/vNPJuUcohuXwBJ8TynjMQ94hmC1CDzIpk9oO', 'David Miller', 'avatar-david.jpg', 'Cyber Security Consultant writing about secure coding, XSS prevention, and cloud safety.', 'editor', 'active'),
(4, 'jane_doe', 'jane@example.com', '$2y$10$rHlaJZFpyBm11jUF/vNPJuUcohuXwBJ8TynjMQ94hmC1CDzIpk9oO', 'Jane Doe', 'avatar-jane.jpg', 'Avid tech reader and open source contributor.', 'normal', 'active');

-- Insert Initial Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`) VALUES
(1, 'Technology', 'technology', 'Latest news, innovations, and deep dives into cutting-edge hardware and cloud technology.', 'cat-tech.jpg'),
(2, 'Programming', 'programming', 'Tutorials, best practices, and code snippets for modern software development.', 'cat-programming.jpg'),
(3, 'PHP', 'php', 'Deep-dive articles into PHP 8+, OOP, design patterns, and native backend architectures.', 'cat-php.jpg'),
(4, 'JavaScript', 'javascript', 'Vanilla JS tips, asynchronous programming, modern ES6+ paradigms, and DOM manipulation.', 'cat-js.jpg'),
(5, 'HTML', 'html', 'Semantic HTML5 structure, SEO standards, accessibility (a11y), and web markup techniques.', 'cat-html.jpg'),
(6, 'CSS', 'css', 'Modern layout techniques using Flexbox, CSS Grid, animations, and custom CSS design systems.', 'cat-css.jpg'),
(7, 'Bootstrap', 'bootstrap', 'Building responsive layouts fast using Bootstrap 5, components, and custom SCSS variables.', 'cat-bootstrap.jpg'),
(8, 'Artificial Intelligence', 'artificial-intelligence', 'Machine learning algorithms, generative AI models, LLMs, and prompt engineering.', 'cat-ai.jpg'),
(9, 'Cyber Security', 'cyber-security', 'Ethical hacking, web security, SQL injection defense, CSRF tokens, and application hardening.', 'cat-security.jpg'),
(10, 'Career', 'career', 'Developer career guidance, interview prep, resume writing, and remote work strategies.', 'cat-career.jpg');

-- Insert Initial Tags
INSERT INTO `tags` (`id`, `name`, `slug`) VALUES
(1, 'PHP8', 'php8'),
(2, 'MySQL', 'mysql'),
(3, 'Security', 'security'),
(4, 'Frontend', 'frontend'),
(5, 'Backend', 'backend'),
(6, 'AI', 'ai'),
(7, 'Bootstrap5', 'bootstrap5'),
(8, 'CleanCode', 'cleancode'),
(9, 'WebDev', 'webdev'),
(10, 'OOP', 'oop');

-- Insert Initial Posts
INSERT INTO `posts` (`id`, `user_id`, `category_id`, `title`, `slug`, `short_description`, `content`, `featured_image`, `status`, `is_featured`, `is_editors_pick`, `views`, `meta_title`, `meta_description`, `meta_keywords`) VALUES
(1, 1, 3, 'Mastering PHP 8.3: Ultimate Features & Performance Upgrades', 'mastering-php-83-ultimate-features-performance', 'Explore the game-changing features of PHP 8.3 including typed class constants, json_validate(), and dynamic class constant fetch.', '<h2>Introduction to PHP 8.3</h2><p>PHP 8.3 continues the trend of making PHP faster, safer, and cleaner to write. In this article, we dive deep into the essential features that every backend developer must leverage in modern web development.</p><h3>1. Typed Class Constants</h3><p>Prior to PHP 8.3, class constants could not specify a type hint. Now you can enforce strict scalar types directly on constants:</p><pre><code>class AppConfig {\n    public const string APP_NAME = "BlogSphere CMS";\n    public const int MAX_RETRIES = 5;\n}</code></pre><h3>2. The json_validate() Function</h3><p>Validating JSON string formats used to require calling <code>json_decode()</code> and checking for memory allocation or syntax errors. The new <code>json_validate()</code> function checks syntax efficiently without consuming extra memory.</p><h3>3. Dynamic Class Constant Fetch</h3><p>You can now fetch constants dynamically using variable expressions, making metaprogramming much more readable!</p><h2>Conclusion</h2><p>Upgrading to PHP 8.3 delivers measurable performance gains and cleaner codebases. Ensure your PDO operations and strict types are enabled for optimum security.</p>', 'post-php83.jpg', 'published', 1, 1, 1240, 'Mastering PHP 8.3 Features & Performance Guide', 'Complete guide to PHP 8.3 features including typed class constants, json_validate, and performance optimization tips.', 'PHP 8.3, PHP Tutorial, Backend Development, Web Development'),

(2, 2, 8, 'The Future of Web Development with Generative AI Models', 'future-of-web-development-with-generative-ai', 'Discover how AI assistants, automated code generators, and intelligent APIs are revolutionizing modern software engineering.', '<h2>AI-Driven Developer Workflows</h2><p>Artificial Intelligence is no longer just a buzzword; it is an indispensable coding companion. From auto-completing complex regular expressions to generating user interface components, AI is elevating developer productivity to unprecedented heights.</p><h3>Empowering Developers, Not Replacing Them</h3><p>Modern developers who embrace AI tools complete tasks significantly faster. However, core engineering skills like system design, data structure optimization, and security audits remain paramount.</p><h2>Building Intelligent Web Interfaces</h2><p>Integrating machine learning models into web applications allows for hyper-personalized content recommendations, real-time translations, and smart automated search indexing.</p>', 'post-ai.jpg', 'published', 1, 0, 850, 'The Future of Web Development with AI', 'Explore how artificial intelligence is transforming front-end and back-end web software development.', 'AI, Artificial Intelligence, Machine Learning, Web Development'),

(3, 3, 9, 'Essential Web Application Security: Protecting PHP Apps Against OWASP Top 10', 'essential-web-application-security-php-owasp', 'Learn key security strategies to safeguard your custom PHP websites against SQL Injection, XSS, CSRF, and Session Hijacking.', '<h2>Why Application Hardening Matters</h2><p>Web application security should never be an afterthought. Millions of websites are compromised daily due to improper input sanitization and unescaped database queries.</p><h3>1. PDO Prepared Statements for SQL Injection Prevention</h3><p>Never concatenate raw user input into SQL queries. Always use PDO prepared statements with bound parameters:</p><pre><code>$stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");\n$stmt->execute([":email" => $user_input]);</code></pre><h3>2. Cross-Site Scripting (XSS) Protection</h3><p>Always sanitize dynamic values rendered in HTML views using <code>htmlspecialchars($str, ENT_QUOTES, \'UTF-8\')</code>.</p><h3>3. Anti-CSRF Tokens</h3><p>Include cryptographically secure random tokens in every POST form submit to verify legitimate user sessions.</p>', 'post-security.jpg', 'published', 0, 1, 980, 'Essential PHP Web Application Security Guide', 'Learn how to secure PHP applications against SQL injection, XSS, CSRF, and top vulnerabilities.', 'Security, PHP Security, OWASP, Prepared Statements, XSS Defense'),

(4, 1, 4, 'Building Modern Interactive Dashboards with Vanilla JavaScript & ES6+', 'building-modern-interactive-dashboards-vanilla-javascript', 'Learn how to write lightweight, framework-free interactive JavaScript dashboards using modern DOM techniques.', '<h2>Why Choose Vanilla JavaScript?</h2><p>While heavy JavaScript frameworks have their place, modern Vanilla JavaScript (ES6+) provides blazing fast performance, zero dependencies, and instant browser execution.</p><h3>Key ES6+ Techniques</h3><ul><li>Async / Await for clean fetch requests</li><li>Event Delegation for dynamic DOM elements</li><li>CSS Variable manipulation via JavaScript</li><li>LocalStorage state management</li></ul><p>By mastering these native APIs, your web applications load instantly and run efficiently across all devices.</p>', 'post-js.jpg', 'published', 0, 0, 620, 'Building Dashboards with Vanilla JavaScript', 'Guide to building fast, clean, framework-free web dashboards using Vanilla JavaScript.', 'JavaScript, ES6, Vanilla JS, Web Performance'),

(5, 2, 7, 'Responsive UI Design System with Bootstrap 5 and Glassmorphic Cards', 'responsive-ui-design-system-bootstrap-5-glassmorphism', 'Create eye-catching, modern websites using Bootstrap 5 utility classes paired with custom CSS glassmorphism styling.', '<h2>Elevating Modern Web Design</h2><p>Modern users expect sleek, fluid, visual experiences. Combining Bootstrap 5\'s responsive grid with custom CSS glassmorphism creates a futuristic glass-like aesthetic.</p><h3>Creating the Backdrop Blur Effect</h3><pre><code>.glass-card {\n    background: rgba(255, 255, 255, 0.75);\n    backdrop-filter: blur(16px);\n    -webkit-backdrop-filter: blur(16px);\n    border: 1px solid rgba(255, 255, 255, 0.3);\n    border-radius: 16px;\n}</code></pre><p>This design style delivers incredible visual contrast in both Light and Dark mode themes.</p>', 'post-bootstrap.jpg', 'published', 0, 1, 740, 'Responsive Bootstrap 5 UI & Glassmorphism Design', 'Learn how to blend Bootstrap 5 responsiveness with premium CSS glassmorphism cards.', 'Bootstrap 5, CSS3, UI Design, Glassmorphic, Web Design'),

(6, 1, 10, '10 Essential Soft & Hard Skills for Senior Full-Stack Developers in 2026', '10-essential-skills-for-senior-full-stack-developers', 'A detailed roadmap of technologies, architecture patterns, and soft skills needed to thrive as a senior full-stack lead.', '<h2>The Evolving Role of Full-Stack Engineers</h2><p>Being a full-stack engineer in 2026 requires more than just writing code. It demands a holistic understanding of database architecture, cloud infrastructure, UX clarity, and team communication.</p><h2>Top Technical Pillars</h2><ol><li>Deep understanding of database indexes & query optimization</li><li>Native PHP 8+ and modern back-end principles</li><li>Modern API design (REST / GraphQL)</li><li>Security-first development mindset</li></ol>', 'post-career.jpg', 'published', 0, 0, 510, 'Senior Full Stack Developer Skills & Roadmap 2026', 'Roadmap and career guide for software engineers aiming for senior full stack positions.', 'Career, Full Stack, Software Engineering, Developer Tips');

-- Insert Post Tag relationships
INSERT INTO `post_tags` (`post_id`, `tag_id`) VALUES
(1, 1), (1, 2), (1, 5), (1, 8), (1, 10),
(2, 6), (2, 4), (2, 9),
(3, 3), (3, 1), (3, 2), (3, 5), (3, 8),
(4, 4), (4, 9),
(5, 7), (5, 4), (5, 9),
(6, 9), (6, 5), (6, 10);

-- Insert Sample Comments
INSERT INTO `comments` (`id`, `post_id`, `user_id`, `parent_id`, `name`, `email`, `comment`, `status`, `created_at`) VALUES
(1, 1, 2, NULL, 'Sarah Jenkins', 'sarah.dev@blogsphere.com', 'Fantastic write-up on PHP 8.3! The json_validate() function has saved us so many try-catch blocks in our API responses.', 'approved', NOW() - INTERVAL 2 DAY),
(2, 1, 4, 1, 'Jane Doe', 'jane@example.com', 'Agreed Sarah! And the typed class constants make domain configuration so clean.', 'approved', NOW() - INTERVAL 1 DAY),
(3, 3, 4, NULL, 'Jane Doe', 'jane@example.com', 'Crucial advice on PDO prepared statements. I see so many beginners still concatenating strings into raw SQL queries.', 'approved', NOW() - INTERVAL 3 DAY),
(4, 5, 2, NULL, 'Sarah Jenkins', 'sarah.dev@blogsphere.com', 'The glassmorphism card style looks incredibly smooth! Definitely trying this in my next UI project.', 'approved', NOW() - INTERVAL 4 HOUR);

-- Insert Initial Website Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'BlogSphere CMS'),
('site_tagline', 'Insights, Tutorials & Modern Web Engineering'),
('site_description', 'BlogSphere CMS is a premier dynamic blogging platform dedicated to modern web development, PHP, AI, software security, and full-stack engineering.'),
('site_keywords', 'PHP, MySQL, Web Development, Bootstrap 5, AI, Cyber Security, Full Stack, Programming'),
('contact_email', 'contact@blogsphere.com'),
('contact_phone', '+1 (800) 555-0199'),
('contact_address', '100 Tech Blvd, Silicon Valley, CA 94025, United States'),
('facebook_url', 'https://facebook.com/blogsphere'),
('twitter_url', 'https://twitter.com/blogsphere'),
('github_url', 'https://github.com/blogsphere'),
('linkedin_url', 'https://linkedin.com/company/blogsphere'),
('comments_auto_approve', '1'),
('posts_per_page', '6'),
('dark_mode_default', '0');

-- Insert Initial Newsletter Subscribers
INSERT INTO `newsletter` (`email`, `status`, `subscribed_at`) VALUES
('subscriber1@example.com', 'active', NOW() - INTERVAL 10 DAY),
('subscriber2@example.com', 'active', NOW() - INTERVAL 5 DAY),
('subscriber3@example.com', 'active', NOW() - INTERVAL 1 DAY);
