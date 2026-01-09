-- DATABASE SETUP
CREATE DATABASE IF NOT EXISTS agriculture_system;
USE agriculture_system;

-- USER ROLES: admin, farmer, expert, buyer
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','farmer','expert','buyer') NOT NULL,
    phone VARCHAR(20) NULL,
    address VARCHAR(200) NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- CROP CATEGORIES
CREATE TABLE IF NOT EXISTS crop_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(120) NOT NULL,
    description TEXT NULL
);

-- FIELDS ADDED BY FARMERS
CREATE TABLE IF NOT EXISTS fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(200) NOT NULL,
    area VARCHAR(80) NULL,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id)
);

-- CROPS ADDED BY FARMERS
CREATE TABLE IF NOT EXISTS crops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    field_id INT NULL,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 0,
    photo VARCHAR(255) NULL,
    status ENUM('available','sold') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id),
    FOREIGN KEY (field_id) REFERENCES fields(id),
    FOREIGN KEY (category_id) REFERENCES crop_categories(id)
);

-- DAILY FARM LOGS PER CROP
CREATE TABLE IF NOT EXISTS daily_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    crop_id INT NOT NULL,
    note TEXT,
    `condition` VARCHAR(80) NOT NULL,
    photo VARCHAR(255) NULL,
    log_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id),
    FOREIGN KEY (crop_id) REFERENCES crops(id)
);

-- ISSUES SENT TO EXPERTS
CREATE TABLE IF NOT EXISTS issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NOT NULL,
    crop_id INT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    photo VARCHAR(255) NULL,
    status ENUM('open','answered','closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users(id),
    FOREIGN KEY (crop_id) REFERENCES crops(id)
);

-- SOLUTIONS FROM EXPERTS
CREATE TABLE IF NOT EXISTS solutions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_id INT NOT NULL,
    expert_id INT NOT NULL,
    solution_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (issue_id) REFERENCES issues(id),
    FOREIGN KEY (expert_id) REFERENCES users(id)
);

-- EXPERT UPLOADED GUIDES
CREATE TABLE IF NOT EXISTS guides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expert_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (expert_id) REFERENCES users(id)
);

-- ORDERS (SIMULATED BUY FLOW)
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT NOT NULL,
    crop_id INT NOT NULL,
    quantity INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending','shipped','delivered') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (crop_id) REFERENCES crops(id)
);

-- NOTIFICATIONS (ADMIN PENDING REQUESTS ETC.)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    message TEXT NOT NULL,
    type ENUM('approval','order','system') DEFAULT 'approval',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ACTIVITY LOGS FOR ADMIN MONITORING
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_name VARCHAR(120) NOT NULL,
    user_role VARCHAR(50) NOT NULL,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- DEMO DATA FOR UNIVERSITY PROJECT
-- Admin Password: admin | Other Users Password: 123
INSERT INTO users (name,email,password,role,phone,address,status) VALUES
('Admin User','admin@agrismart.com','$2y$10$N3DftqEDc.afUZx.xs5vve3dAzqG/X9YjYsZj1vd3i5FCMXUSmrKS', 'admin','+1-234-5001','Administration Office','approved'),
('John Farmer','farmer@agrismart.com','$2y$10$wd6hjfb5wxFZ23RlAuqNpOSJBZedZeVO16bI.AWfGfc/lcTjJztIO', 'farmer','+1-234-5002','Green Valley Farm','approved'),
('Sarah Expert','expert@agrismart.com','$2y$10$wd6hjfb5wxFZ23RlAuqNpOSJBZedZeVO16bI.AWfGfc/lcTjJztIO', 'expert','+1-234-5003','Agricultural Research Center','approved'),
('Mike Buyer','buyer@agrismart.com','$2y$10$wd6hjfb5wxFZ23RlAuqNpOSJBZedZeVO16bI.AWfGfc/lcTjJztIO', 'buyer','+1-234-5004','City Wholesale Market','approved');

INSERT INTO crop_categories (category_name,description) VALUES
('Grains','Rice, wheat, corn, and other cereals'),
('Vegetables','Leafy greens, root vegetables, and other produce'),
('Fruits','Seasonal and tropical fruit crops'),
('Legumes','Beans, peas, lentils, and pulses');

INSERT INTO fields (farmer_id,name,location,area,photo) VALUES
(2,'East Field','Valley Road, Plot A','5 acres',NULL),
(2,'West Field','Valley Road, Plot B','3.5 acres',NULL);

INSERT INTO crops (farmer_id,field_id,category_id,name,description,price,quantity,photo,status) VALUES
(2,1,1,'Premium Rice','High-quality basmati rice for sale',25.00,200,NULL,'available'),
(2,2,2,'Fresh Tomatoes','Organic vine-ripened tomatoes',8.50,150,NULL,'available'),
(2,1,3,'Sweet Mangoes','Seasonal alphonso mangoes',12.00,100,NULL,'available');

INSERT INTO daily_logs (farmer_id,crop_id,note,`condition`,photo,log_date) VALUES
(2,1,'Good growth, irrigation completed','healthy',NULL,CURRENT_DATE - INTERVAL 1 DAY),
(2,2,'Applied organic fertilizer','healthy',NULL,CURRENT_DATE);

INSERT INTO issues (farmer_id,crop_id,title,description,photo,status) VALUES
(2,2,'Pest control advice needed','Small insects appearing on tomato leaves, need expert guidance',NULL,'open');

INSERT INTO solutions (issue_id,expert_id,solution_text) VALUES
(1,3,'Use neem oil spray twice a week. Ensure proper spacing between plants for air circulation.');

INSERT INTO guides (expert_id,title,description,file_path) VALUES
(3,'Organic Farming Practices','Complete guide on sustainable farming methods',NULL),
(3,'Pest Management Guide','Natural pest control techniques for crops',NULL);

INSERT INTO orders (buyer_id,crop_id,quantity,total_price,status) VALUES
(4,1,50,1250.00,'pending'),
(4,2,30,255.00,'shipped');

INSERT INTO notifications (user_id,message,type,is_read) VALUES
(1,'System initialized successfully','system',0),
(2,'Your crop listing was approved','system',1);
