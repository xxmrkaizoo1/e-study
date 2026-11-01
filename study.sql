CREATE DATABASE IF NOT EXISTS estudy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE estudy;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  profile_pic VARCHAR(255) DEFAULT 'default.png',
  role VARCHAR(20) DEFAULT 'user',
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  profile_pic VARCHAR(255) DEFAULT 'default.png'
);

-- Community group classes (each course has its own feed and members)
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  tagline VARCHAR(150),
  about TEXT,
  learn TEXT,
  announcement TEXT,
  icon VARCHAR(30) DEFAULT 'book',
  color VARCHAR(20) DEFAULT 'brand',
  status ENUM('active', 'soon') NOT NULL DEFAULT 'active',
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS course_members (
  course_id INT NOT NULL,
  account_id INT NOT NULL,
  account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (course_id, account_id, account_type),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

INSERT IGNORE INTO courses (slug, name, tagline, about, learn, announcement, icon, color, status, sort_order) VALUES
  ('computer', 'Computer', 'Programming, databases & more',
   'In today''s world, technology and computers play a big role in every industry. This course covers computer systems, programming with PHP and databases with MySQL.',
   'Build web applications, design databases with ERDs and normalization, and write SQL queries confidently.',
   'Midterm covers chapters 1 to 4. Assignment 2 (ERD + SQL) is due next Friday.',
   'monitor', 'brand', 'active', 1),
  ('welding', 'Welding', 'Techniques, safety & practice',
   'Hands-on welding training covering SMAW, MIG and TIG processes, joint preparation and workshop safety.',
   'Read welding symbols, set up equipment safely, produce clean fillet and butt joints, and inspect your welds.',
   'Workshop safety briefing is compulsory before your first practical session. Bring your own gloves.',
   'flame', 'accent', 'active', 2),
  ('electrical', 'Electrical', 'Wiring, circuits & installation',
   'Learn domestic and industrial wiring, circuit theory and electrical installation following safety regulations.',
   'Read wiring diagrams, install single-phase circuits, use a multimeter and test installations.',
   'Practical test on single-phase wiring next week. Revise the colour codes!',
   'zap', 'sky', 'active', 3),
  ('automotive', 'Automotive', 'Engines, servicing & diagnostics',
   'Understand how modern vehicles work, from the engine and transmission to electrical systems and diagnostics.',
   'Perform routine servicing, diagnose common faults with OBD scanners and understand engine systems.',
   'Registration for the automotive workshop opens soon.',
   'wrench', 'rose', 'soon', 4);

CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NULL,
  poster_id INT NOT NULL,
  poster_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  content TEXT,
  media VARCHAR(255),
  media_type VARCHAR(10),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (course_id),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Likes and comments can come from students or admins, so they store an
-- (id, type) pair like posts do instead of a foreign key to users.
CREATE TABLE IF NOT EXISTS likes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  account_id INT NOT NULL,
  account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_like (post_id, account_id, account_type),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  account_id INT NOT NULL,
  account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  comment TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- Photos and videos attached to a post (up to 10, shown as a carousel)
CREATE TABLE IF NOT EXISTS post_media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  type ENUM('image', 'video') NOT NULL,
  width INT NULL,
  height INT NULL,
  sort_order TINYINT NOT NULL DEFAULT 0,
  INDEX (post_id, sort_order),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- One-time passwords sent by email (signup verification / password reset)
CREATE TABLE IF NOT EXISTS otp_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL,
  purpose ENUM('verify', 'reset') NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, purpose)
);

CREATE TABLE IF NOT EXISTS notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  owner_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  title VARCHAR(150) NOT NULL,
  body TEXT,
  color VARCHAR(20) DEFAULT 'brand',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (owner_id, owner_type)
);

CREATE TABLE IF NOT EXISTS files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  owner_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  size INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (owner_id, owner_type)
);

-- Public chat zone
CREATE TABLE IF NOT EXISTS chat_rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255),
  icon VARCHAR(30) DEFAULT 'message',
  color VARCHAR(20) DEFAULT 'brand',
  sort_order INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  account_id INT NOT NULL,
  account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  message TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (room_id, id),
  FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE
);

-- Who has a room open right now (refreshed by the chat page every few seconds)
CREATE TABLE IF NOT EXISTS chat_presence (
  room_id INT NOT NULL,
  account_id INT NOT NULL,
  account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  last_seen DATETIME NOT NULL,
  PRIMARY KEY (room_id, account_id, account_type),
  FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE
);

INSERT IGNORE INTO chat_rooms (slug, name, description, icon, color, sort_order) VALUES
  ('innovation', 'Innovation Discuss', 'Share new ideas, tech trends and inventions', 'lightbulb', 'accent', 1),
  ('curriculum', 'Curriculum Discuss', 'Talk about the syllabus, subjects and exams', 'book', 'brand', 2),
  ('projects', 'Projects & Ideas', 'Show what you built and find teammates', 'rocket', 'emerald', 3),
  ('general', 'General Talk', 'Anything goes. Say hi to everyone!', 'users', 'rose', 4);

-- Default admin account. The plain-text password is hashed on first login.
INSERT IGNORE INTO admin (username, email, password, profile_pic)
VALUES ('admin', 'admin@estudy.com', 'admin123', 'default.png');
