CREATE DATABASE IF NOT EXISTS camprent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE camprent;
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS equipment (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  category VARCHAR(30) NOT NULL,
  capacity VARCHAR(60) NOT NULL DEFAULT '',
  stock INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rentals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  pickup_date DATE NOT NULL,
  return_date DATE NOT NULL,
  status ENUM('dipesan','diambil','kembali','batal') NOT NULL DEFAULT 'dipesan',
  actual_return DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rental_dates (status,pickup_date,return_date),
  INDEX idx_phone (phone)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS rental_items (
  rental_id INT UNSIGNED NOT NULL,
  equipment_id INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  PRIMARY KEY (rental_id,equipment_id),
  FOREIGN KEY (rental_id) REFERENCES rentals(id),
  FOREIGN KEY (equipment_id) REFERENCES equipment(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS booking_mutex (id INT PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO booking_mutex VALUES (1);
INSERT IGNORE INTO equipment (id,name,category,capacity,stock) VALUES
(1,'Tenda Dome 4 Orang','Tenda','4 orang',5),
(2,'Tenda Dome 2 Orang','Tenda','2 orang',3),
(3,'Tas Carrier 60 L','Tas','60 liter',6),
(4,'Tas Carrier 40 L','Tas','40 liter',4),
(5,'Kompor Portable','Kompor','',5),
(6,'Sleeping Bag','Lainnya','',12),
(7,'Matras Camping','Lainnya','',10),
(8,'Lampu Tenda','Lainnya','',8),
(9,'Flysheet','Lainnya','',4);
INSERT IGNORE INTO users (username,password_hash) VALUES ('petugas','$2y$12$AfPwoYJz/.oDNrzwH1ofLOL450FxnQw6s449y7m4gj98yFhPjH5EO');
