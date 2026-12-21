CREATE DATABASE IF NOT EXISTS pogrebne_storitve CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pogrebne_storitve;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user'
);

CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  service_id INT,
  location_id INT,
  date DATE,
  status VARCHAR(50) DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (location_id) REFERENCES locations(id)
);

CREATE TABLE IF NOT EXISTS price_lists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  item VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL
);

INSERT IGNORE INTO users(name,email,password,role) VALUES
('Administrator','admin@example.si','$2y$12$DegL89L0ms1kZ/S/h0YAMuxkVKXRKijmotNzKxDTHkvZus8Ndy6EC','admin'),
('Testni uporabnik','user@example.si','$2y$12$QX1RfDLRDgiGoHnwWJxS5.wFfkQnD4mHKh/QDKZiukJxo2J8rzEUG','user');

INSERT INTO services(name,description,price)
SELECT 'Prevoz pokojnika','Organiziran prevoz',350.00
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Prevoz pokojnika');
INSERT INTO services(name,description,price)
SELECT 'Organizacija pogreba','Celovita organizacija',1200.00
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Organizacija pogreba');

INSERT INTO locations(name,address,city)
SELECT 'Centralno pokopališče','Navje 5','Ljubljana'
WHERE NOT EXISTS (SELECT 1 FROM locations WHERE name = 'Centralno pokopališče');

INSERT INTO price_lists(name,item,price)
SELECT 'Osnovni cenik','Krsta',800.00
WHERE NOT EXISTS (SELECT 1 FROM price_lists WHERE name = 'Osnovni cenik' AND item = 'Krsta');
