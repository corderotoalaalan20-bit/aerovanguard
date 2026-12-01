-- Script opcional por si prefieres usar MySQL en XAMPP (phpMyAdmin)
-- Por defecto el proyecto usa SQLite automático en XAMPP y PostgreSQL automático en Heroku.

CREATE DATABASE IF NOT EXISTS aerovanguard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aerovanguard;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    specialty VARCHAR(120) DEFAULT 'Entusiasta de la Aviación',
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at VARCHAR(40) NOT NULL
);

CREATE TABLE IF NOT EXISTS site_content (
    content_key VARCHAR(100) PRIMARY KEY,
    section_group VARCHAR(60) NOT NULL,
    label VARCHAR(160) NOT NULL,
    content_type VARCHAR(20) NOT NULL DEFAULT 'text',
    content_value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS carousel_slides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    badge VARCHAR(80) NOT NULL,
    title VARCHAR(200) NOT NULL,
    subtitle TEXT NOT NULL,
    image_url TEXT NOT NULL,
    cta_text VARCHAR(80) DEFAULT 'Explorar',
    cta_link VARCHAR(160) DEFAULT '#anatomia-exterior',
    sort_order INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(80) NOT NULL,
    href VARCHAR(160) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_visible INT NOT NULL DEFAULT 1
);
