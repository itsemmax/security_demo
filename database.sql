-- Données fictives pour un laboratoire local uniquement.
CREATE DATABASE IF NOT EXISTS security_demo
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE security_demo;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content TEXT NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Mots de passe en clair intentionnels pour le formulaire de démonstration.
-- Un nouvel import laisse les comptes et les commentaires existants intacts.
INSERT INTO users (email, password)
SELECT 'admin@example.test', 'demo1234'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@example.test');

INSERT INTO users (email, password)
SELECT 'alice@example.test', 'alice1234'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'alice@example.test');
