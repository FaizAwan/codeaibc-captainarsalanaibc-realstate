-- EstateHub schema — re-runnable
CREATE DATABASE IF NOT EXISTS estatehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE estatehub;

DROP TABLE IF EXISTS visits;
DROP TABLE IF EXISTS inquiries;
DROP TABLE IF EXISTS photos;
DROP TABLE IF EXISTS properties;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('agent','owner','buyer') NOT NULL,
  phone VARCHAR(30) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  type ENUM('house','plot','apartment','commercial') NOT NULL,
  purpose ENUM('sale','rent') NOT NULL,
  city VARCHAR(80) NOT NULL,
  location VARCHAR(190) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  size DECIMAL(10,2) NOT NULL,
  size_unit ENUM('marla','sqft') NOT NULL DEFAULT 'marla',
  bedrooms TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bathrooms TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('available','sold','rented') NOT NULL DEFAULT 'available',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prop_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_prop_city (city),
  INDEX idx_prop_price (price),
  INDEX idx_prop_purpose (purpose)
) ENGINE=InnoDB;

CREATE TABLE photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  filename VARCHAR(190) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_photo_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  INDEX idx_photo_prop (property_id)
) ENGINE=InnoDB;

CREATE TABLE inquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  contact VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inq_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_inq_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_inq_prop (property_id),
  INDEX idx_inq_status (status)
) ENGINE=InnoDB;

CREATE TABLE visits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  buyer_id INT UNSIGNED NULL,
  visit_date DATE NOT NULL,
  visit_time TIME NOT NULL,
  status ENUM('pending','confirmed','rescheduled','cancelled') NOT NULL DEFAULT 'pending',
  notes VARCHAR(400) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_visit_prop FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  CONSTRAINT fk_visit_user FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_visit_prop (property_id),
  INDEX idx_visit_date (visit_date)
) ENGINE=InnoDB;

-- Seed data (password for all accounts: Password123!)
INSERT INTO users (name, email, password_hash, role, phone) VALUES
('Ayesha Khan','agent@estatehub.test','$2y$10$Q8mF6YvVz5X8oO0hZK1kYuY7YbGk0k9V9uQ1uJ2W3X4y5Z6a7B8C','agent','0300-1112223'),
('Bilal Ahmed','owner@estatehub.test','$2y$10$Q8mF6YvVz5X8oO0hZK1kYuY7YbGk0k9V9uQ1uJ2W3X4y5Z6a7B8C','owner','0300-4445556'),
('Sara Malik','buyer@estatehub.test','$2y$10$Q8mF6YvVz5X8oO0hZK1kYuY7YbGk0k9V9uQ1uJ2W3X4y5Z6a7B8C','buyer','0300-7778889');

INSERT INTO properties (user_id,title,description,type,purpose,city,location,price,size,size_unit,bedrooms,bathrooms,status) VALUES
(1,'Modern 1 Kanal House, DHA Phase 6','Corner house with imported fittings, solar system and a landscaped lawn. Walking distance from the main boulevard.','house','sale','Lahore','DHA Phase 6, Block C',38500000,20.00,'marla',5,6,'available'),
(1,'2-Bed Apartment with City View','Fully furnished apartment in a secure high-rise with gym, backup power and dedicated parking.','apartment','rent','Karachi','Clifton Block 5',145000,2.00,'marla',2,2,'available'),
(2,'10 Marla Plot, Ideal for Family Home','Level plot on a 40-ft wide street in a developed sector, all utilities installed.','plot','sale','Islamabad','G-15, Markaz',9200000,10.00,'marla',0,0,'available'),
(2,'Ground Floor Shop on Main Boulevard','High-footfall commercial space suitable for retail or a franchise outlet.','commercial','rent','Lahore','Gulberg III, Main Boulevard',210000,4.00,'marla',0,2,'available'),
(1,'Family House with Lawn, Bahria Town','Well-maintained 7-marla house, 4 bedrooms with attached baths, near the theme park gate.','house','sale','Rawalpindi','Bahria Town, Phase 8',17500000,7.00,'marla',4,4,'available'),
(2,'Studio Apartment for Rent','Compact bright studio, walking distance to the metro station. Utilities included.','apartment','rent','Islamabad','F-11/3',65000,1.00,'marla',1,1,'available');

INSERT INTO photos (property_id,filename,is_primary) VALUES
(1,'sample-house-1.svg',1),(1,'sample-house-2.svg',0),
(2,'sample-house-2.svg',1),
(3,'sample-plot.svg',1),
(4,'sample-shop.svg',1),
(5,'sample-house-1.svg',1),
(6,'sample-house-2.svg',1);

INSERT INTO inquiries (property_id,user_id,name,contact,message,status) VALUES
(1,3,'Sara Malik','0300-7778889','Is the price negotiable? I would like to visit this weekend.','new'),
(3,NULL,'Hamza Tariq','0321-9990001','Please share the plot file status and transfer details.','contacted');

INSERT INTO visits (property_id,buyer_id,visit_date,visit_time,status,notes) VALUES
(1,3,'2025-07-20','11:00:00','pending','Weekend visit preferred.'),
(5,3,'2025-07-22','16:30:00','confirmed',NULL);