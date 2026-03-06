-- DebateHub Database Schema
CREATE DATABASE IF NOT EXISTS debatehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE debatehub;

CREATE TABLE IF NOT EXISTS roles (id TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, name VARCHAR(20) NOT NULL UNIQUE);
INSERT IGNORE INTO roles (name) VALUES ('admin'), ('moderator'), ('user');

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id TINYINT UNSIGNED NOT NULL DEFAULT 3,
    bio TEXT, avatar_color VARCHAR(7) DEFAULT '#ff4d6d',
    points INT UNSIGNED DEFAULT 0, wins INT UNSIGNED DEFAULT 0, losses INT UNSIGNED DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE IF NOT EXISTS categories (id SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, name VARCHAR(60) NOT NULL UNIQUE, icon VARCHAR(10) DEFAULT '💬');
INSERT IGNORE INTO categories (name, icon) VALUES ('Politics','🏛'),('Technology','💻'),('Science','🔬'),('Society','🌍'),('Economics','📈'),('Philosophy','🧠'),('Sports','⚽'),('Environment','🌱');

CREATE TABLE IF NOT EXISTS debates (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL, description TEXT,
    category_id SMALLINT UNSIGNED NOT NULL, creator_id INT UNSIGNED NOT NULL,
    pro_user_id INT UNSIGNED, con_user_id INT UNSIGNED,
    status ENUM('pending','scheduled','live','completed','cancelled') DEFAULT 'pending',
    start_time DATETIME, duration_min SMALLINT UNSIGNED DEFAULT 45, round TINYINT UNSIGNED DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (creator_id) REFERENCES users(id),
    FOREIGN KEY (pro_user_id) REFERENCES users(id),
    FOREIGN KEY (con_user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS arguments (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, debate_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL, side ENUM('pro','con') NOT NULL,
    round_num TINYINT UNSIGNED NOT NULL DEFAULT 1, content TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (debate_id) REFERENCES debates(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS votes (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, debate_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL, side ENUM('pro','con') NOT NULL,
    voted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (debate_id, user_id),
    FOREIGN KEY (debate_id) REFERENCES debates(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, debate_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL, content VARCHAR(500) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (debate_id) REFERENCES debates(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL,
    message VARCHAR(300) NOT NULL, link VARCHAR(200), is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS followers (
    follower_id INT UNSIGNED NOT NULL, following_id INT UNSIGNED NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follower_id, following_id),
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, reporter_id INT UNSIGNED NOT NULL,
    debate_id INT UNSIGNED, user_id INT UNSIGNED, reason VARCHAR(300),
    status ENUM('open','resolved') DEFAULT 'open',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id)
);

INSERT IGNORE INTO users (username, email, password_hash, role_id, points, wins, losses, bio, avatar_color) VALUES
('admin','admin@debatehub.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,9999,50,5,'Platform administrator.','#ff4d6d'),
('marcus_reid','marcus@example.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',3,3120,48,14,'Logic-first debater.','#4d79ff'),
('alex_chen','alex@example.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',3,2840,31,11,'Software engineer.','#22c55e'),
('sofia_patel','sofia@example.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',3,2610,29,9,'Policy researcher.','#f59e0b'),
('moderator1','mod@debatehub.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',2,500,0,0,'Platform moderator.','#8b5cf6');

INSERT IGNORE INTO debates (title,description,category_id,creator_id,pro_user_id,con_user_id,status,start_time,duration_min) VALUES
('Should AI be regulated by governments?','An examination of AI governance policy and its implications for innovation and safety.',2,2,2,3,'live',NOW(),45),
('Universal Basic Income: Solution or Trap?','Exploring UBI as a response to automation and economic inequality.',5,3,3,4,'scheduled',DATE_ADD(NOW(),INTERVAL 2 HOUR),60),
('Nuclear energy is the path to net zero','Comparing nuclear vs renewables for achieving carbon neutrality by 2050.',3,4,4,2,'completed',DATE_SUB(NOW(),INTERVAL 2 HOUR),45),
('Social media does more harm than good','Weighing mental health impacts against free speech.',4,2,3,4,'live',NOW(),30),
('Democracy is in decline globally','Analyzing trends in democratic backsliding.',1,3,2,3,'scheduled',DATE_ADD(NOW(),INTERVAL 1 DAY),60);

INSERT IGNORE INTO votes (debate_id,user_id,side) VALUES (1,2,'pro'),(1,3,'con'),(1,4,'pro'),(3,2,'pro'),(3,3,'pro'),(3,4,'con');

INSERT IGNORE INTO arguments (debate_id,user_id,side,round_num,content) VALUES
(1,2,'pro',1,'Governments have a responsibility to ensure AI systems are safe, transparent, and accountable. Unregulated AI poses existential risks from algorithmic bias in criminal justice to autonomous weapons. We need robust frameworks now.'),
(1,3,'con',1,'Heavy regulation stifles innovation and hands competitive advantage to less-regulated nations. History shows technology self-regulates better through market incentives. Government bodies lack technical expertise.');

INSERT IGNORE INTO comments (debate_id,user_id,content) VALUES
(1,4,'Great opening argument on algorithmic bias!'),(1,2,'The international coordination point is crucial.'),(1,3,'Regulation needs to be adaptive, not static.');
