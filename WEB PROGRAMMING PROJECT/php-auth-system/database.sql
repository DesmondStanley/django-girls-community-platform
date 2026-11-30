-- Run this file in phpMyAdmin (Import tab) or the MySQL console.
-- It creates a fresh database called community_platform.
CREATE DATABASE IF NOT EXISTS community_platform
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE community_platform;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mentorships, posts, threads, resource_progress, resources, event_registrations, events, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Members and administrators
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('member','admin') NOT NULL DEFAULT 'member',
  status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
  bio           TEXT NULL,
  location      VARCHAR(100) NULL,
  skill_level   ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  interests     VARCHAR(255) NOT NULL DEFAULT '',
  is_mentor     TINYINT(1) NOT NULL DEFAULT 0,
  avatar        VARCHAR(255) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login    DATETIME NULL
);

-- Events, workshops and training sessions
CREATE TABLE events (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  type        ENUM('event','workshop','training') NOT NULL DEFAULT 'workshop',
  category    VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,
  location    VARCHAR(150) NOT NULL,
  starts_at   DATETIME NOT NULL,
  ends_at     DATETIME NOT NULL,
  capacity    INT UNSIGNED NOT NULL DEFAULT 30,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Which member signed up for which event, and whether they came
CREATE TABLE event_registrations (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  status        ENUM('registered','attended','missed','cancelled') NOT NULL DEFAULT 'registered',
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_per_member (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- Learning library
CREATE TABLE resources (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  category    VARCHAR(50) NOT NULL,
  type        ENUM('tutorial','article','video','guide','tool') NOT NULL DEFAULT 'tutorial',
  level       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  url         VARCHAR(500) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Training progress: one row per completed resource
CREATE TABLE resource_progress (
  user_id      INT UNSIGNED NOT NULL,
  resource_id  INT UNSIGNED NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, resource_id),
  FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
  FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
);

-- Discussion board
CREATE TABLE threads (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  category   VARCHAR(50) NOT NULL,
  title      VARCHAR(150) NOT NULL,
  body       TEXT NOT NULL,
  pinned     TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE posts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id  INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
);

-- Mentorship requests between a new member (mentee) and an experienced one (mentor)
CREATE TABLE mentorships (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentor_id  INT UNSIGNED NOT NULL,
  mentee_id  INT UNSIGNED NOT NULL,
  message    VARCHAR(500) NOT NULL,
  status     ENUM('pending','active','declined','ended') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------
-- Starter data
-- Administrator login:  admin@djangogirls.sl  /  Admin@1234
-- (change this password after your first login)
-- ---------------------------------------------------------------
INSERT INTO users (full_name, email, password_hash, role, bio, location, skill_level, interests, is_mentor) VALUES
('Site Administrator', 'admin@djangogirls.sl', '$2y$10$iu.uFUte9vbMaAbOqj2Oh.Rn1PkC58PyiQU/HI9n04vf4fdgxkRXy', 'admin',
 'I look after the Django Girls Sierra Leone community platform. Say hello in the forum!',
 'Freetown', 'advanced', 'Web Development,Python,Django,Career Growth', 1);

INSERT INTO events (title, type, category, description, location, starts_at, ends_at, capacity, created_by) VALUES
('Intro to Python Bootcamp', 'training', 'Python',
 'Two relaxed hours covering variables, loops and functions. We finished with a small program that every participant wrote herself.',
 'Freetown Tech Hub, Main Hall', DATE_SUB(NOW(), INTERVAL 21 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 21 DAY), INTERVAL 2 HOUR), 40, 1),
('Women in Tech Meet-up', 'event', 'Career Growth',
 'An evening of short talks and open conversation with women working in software, design and data across Sierra Leone.',
 'Freetown Tech Hub, Main Hall', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 3 HOUR), 80, 1),
('Build Your First Django App', 'workshop', 'Django',
 'Follow the Django Girls tutorial step by step with a mentor beside you. Bring a laptop; we will help you install everything at the start.',
 'Freetown Tech Hub, Main Hall', DATE_ADD(NOW(), INTERVAL 6 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 6 DAY), INTERVAL 5 HOUR), 40, 1),
('HTML and CSS Weekend Training', 'training', 'HTML & CSS',
 'Learn how pages are structured and styled. You will build and publish a simple personal page by the end of the session.',
 'Online (video call link sent after you register)', DATE_ADD(NOW(), INTERVAL 13 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 13 DAY), INTERVAL 3 HOUR), 30, 1),
('Portfolio Design Clinic', 'workshop', 'Design',
 'Bring your portfolio draft and get friendly, practical feedback on layout, colour and how you present your projects.',
 'Freetown Tech Hub, Room 2', DATE_ADD(NOW(), INTERVAL 20 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 20 DAY), INTERVAL 2 HOUR), 25, 1),
('Tech Career Night', 'event', 'Career Growth',
 'Hear how mentors landed their first tech jobs and ask anything about CVs, interviews and freelancing.',
 'Freetown Tech Hub, Main Hall', DATE_ADD(NOW(), INTERVAL 27 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 27 DAY), INTERVAL 3 HOUR), 80, 1),
('JavaScript for Beginners', 'training', 'JavaScript',
 'Make your pages interactive. We cover the basics of JavaScript and add a small feature to the page you built earlier.',
 'Online (video call link sent after you register)', DATE_ADD(NOW(), INTERVAL 34 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 34 DAY), INTERVAL 3 HOUR), 30, 1);

INSERT INTO resources (title, description, category, type, level, url) VALUES
('Django Girls Tutorial', 'The classic step-by-step guide that takes you from zero to a live blog built with Django.', 'Django', 'tutorial', 'beginner', 'https://tutorial.djangogirls.org/en/'),
('Official Django Tutorial', 'Build a polls app and learn how models, views and templates fit together.', 'Django', 'tutorial', 'intermediate', 'https://docs.djangoproject.com/en/stable/intro/tutorial01/'),
('The Python Tutorial', 'The official introduction to Python: data types, control flow, functions and modules.', 'Python', 'tutorial', 'beginner', 'https://docs.python.org/3/tutorial/'),
('MDN: Learn Web Development', 'A well-organised learning path covering HTML, CSS and JavaScript from the very start.', 'Web Development', 'guide', 'beginner', 'https://developer.mozilla.org/en-US/docs/Learn'),
('Learn CSS with web.dev', 'A modern course on CSS covering layout, colour, typography and responsive design.', 'HTML & CSS', 'guide', 'beginner', 'https://web.dev/learn/css'),
('The Modern JavaScript Tutorial', 'A clear and detailed guide to JavaScript from the basics to more advanced topics.', 'JavaScript', 'tutorial', 'intermediate', 'https://javascript.info/'),
('freeCodeCamp', 'Free interactive lessons and projects with certifications in web development and data topics.', 'Web Development', 'tool', 'beginner', 'https://www.freecodecamp.org/'),
('Pro Git Book', 'Everything about Git, the tool developers use to save and share their work.', 'Career Growth', 'guide', 'beginner', 'https://git-scm.com/book/en/v2'),
('Learn Responsive Design', 'Make your pages look great on phones, tablets and laptops.', 'Design', 'guide', 'intermediate', 'https://web.dev/learn/design'),
('Kaggle Learn', 'Short, practical lessons in Python, pandas and data visualisation with notebooks you can run in your browser.', 'Data Science', 'tutorial', 'beginner', 'https://www.kaggle.com/learn');

INSERT INTO threads (user_id, category, title, body, pinned) VALUES
(1, 'General', 'Welcome to the community. Introduce yourself here',
 'Hello and welcome! Tell us your name, what you want to learn and one thing you are excited to build. Everyone here started as a beginner, so there are no silly questions.', 1);
