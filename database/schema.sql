-- Marcenaria Rápida Database Schema

CREATE DATABASE IF NOT EXISTS marcenaria_rapida;
USE marcenaria_rapida;

-- Roles Table
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO roles (name) VALUES ('Master'), ('Vendedor'), ('Marceneiro'), ('Montador');

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Projects Table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    client_name VARCHAR(200),
    description TEXT,
    dimensions TEXT, -- JSON or text representation of measures
    scene_json JSON, -- 3D scene representation for Three.js
    status ENUM('budget', '3d_project', 'cutting_plan', 'production', 'edge_banding', 'assembly', 'completed') DEFAULT 'budget',
    seller_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- Components Table (The pieces for cutting plan and assembly)
CREATE TABLE IF NOT EXISTS components (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT,
    name VARCHAR(100),
    material VARCHAR(100),
    width DECIMAL(10,2),
    height DECIMAL(10,2),
    thickness DECIMAL(10,2),
    qr_code_id VARCHAR(100) UNIQUE,
    status ENUM('waiting', 'cutting', 'edge_banding', 'completed') DEFAULT 'waiting',
    FOREIGN KEY (project_id) REFERENCES projects(id)
);

-- Production Logs (For Kanban tracking history)
CREATE TABLE IF NOT EXISTS production_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT,
    old_status VARCHAR(50),
    new_status VARCHAR(50),
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- Conversations (AI Chat state machine sessions)
CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL UNIQUE,
    stage ENUM('chat','image_analysis','validation','project','viewer','production','assembly') DEFAULT 'chat',
    collected_data JSON,
    messages JSON,
    project_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id)
);
