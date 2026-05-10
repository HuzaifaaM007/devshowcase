-- DevShowcase Database Schema
CREATE DATABASE IF NOT EXISTS devshowcase CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE devshowcase;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar_url VARCHAR(500) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    github_url VARCHAR(255) DEFAULT NULL,
    website_url VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tech Stack Tags
CREATE TABLE IF NOT EXISTS tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    color VARCHAR(7) DEFAULT '#6366f1'
);

-- Projects Table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    long_description TEXT DEFAULT NULL,
    thumbnail_url VARCHAR(500) DEFAULT NULL,
    live_url VARCHAR(500) DEFAULT NULL,
    github_url VARCHAR(500) DEFAULT NULL,
    status ENUM('draft', 'published') DEFAULT 'published',
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

-- Project Tags (many-to-many)
CREATE TABLE IF NOT EXISTS project_tags (
    project_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (project_id, tag_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

-- Votes / Upvotes
CREATE TABLE IF NOT EXISTS votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Comments
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Seed Tags
INSERT IGNORE INTO tags (name, color) VALUES
('React', '#61dafb'),
('Vue', '#42b883'),
('Angular', '#dd0031'),
('Next.js', '#000000'),
('Node.js', '#68a063'),
('PHP', '#8892be'),
('Python', '#3572a5'),
('Laravel', '#ff2d20'),
('Django', '#0c4b33'),
('MySQL', '#4479a1'),
('PostgreSQL', '#336791'),
('MongoDB', '#4ea94b'),
('TypeScript', '#3178c6'),
('JavaScript', '#f7df1e'),
('Docker', '#2496ed'),
('AWS', '#ff9900'),
('Firebase', '#ffca28'),
('GraphQL', '#e10098'),
('REST API', '#009688'),
('Machine Learning', '#ff6f00'),
('Tailwind CSS', '#06b6d4'),
('Flutter', '#54c5f8');

-- Seed demo user (password: demo1234)
INSERT IGNORE INTO users (username, email, password_hash, bio, github_url) VALUES
('devuser', 'dev@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TsG5DtN7EzJD8P.3dkVpKfE/kKmO', 'Full-stack developer passionate about open source.', 'https://github.com/devuser');

-- Seed sample projects
INSERT IGNORE INTO projects (user_id, title, slug, description, long_description, live_url, github_url) VALUES
(1, 'CodeCollab', 'codecollab', 'Real-time collaborative code editor with syntax highlighting and live cursor tracking.', 'CodeCollab lets multiple developers work on the same file simultaneously. Built with WebSockets for real-time sync, Monaco Editor for VS Code-like experience, and Redis for session management.', 'https://codecollab.example.com', 'https://github.com/devuser/codecollab'),
(1, 'NeuralSketch', 'neuralsketch', 'AI-powered drawing assistant that autocompletes your sketches using a trained neural network.', 'NeuralSketch uses a CNN trained on 50M drawings from the QuickDraw dataset. Draw a rough shape and the AI smooths, completes, and suggests what you might be drawing in real time.', 'https://neuralsketch.example.com', 'https://github.com/devuser/neuralsketch'),
(1, 'GitPulse', 'gitpulse', 'GitHub activity dashboard with beautiful charts, streak tracking, and contribution heatmaps.', 'GitPulse fetches your GitHub activity via the API and visualizes it with D3.js charts. Track your coding streaks, most active days, top languages, and get weekly email digests.', 'https://gitpulse.example.com', 'https://github.com/devuser/gitpulse');

-- Link project tags
INSERT IGNORE INTO project_tags (project_id, tag_id) SELECT 1, id FROM tags WHERE name IN ('React','Node.js','TypeScript','WebSocket');
INSERT IGNORE INTO project_tags (project_id, tag_id) SELECT 2, id FROM tags WHERE name IN ('Python','Machine Learning','React');
INSERT IGNORE INTO project_tags (project_id, tag_id) SELECT 3, id FROM tags WHERE name IN ('React','Next.js','GraphQL','TypeScript');

-- Seed votes
INSERT IGNORE INTO votes (project_id, user_id) VALUES (1,1),(2,1),(3,1);
