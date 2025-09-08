-- ERP Management System Database Setup
CREATE DATABASE IF NOT EXISTS erp_management;
USE erp_management;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'manager', 'operator') DEFAULT 'operator',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Items table
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_code VARCHAR(50) UNIQUE NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    part_name VARCHAR(100) NOT NULL,
    unit_weight DECIMAL(10,3) NOT NULL COMMENT 'Weight per 5 pieces',
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Stock table for all areas
CREATE TABLE IF NOT EXISTS stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    area ENUM('inward', 'checking', 'assembly', 'packing') NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    total_weight DECIMAL(10,3) NOT NULL DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_item_area (item_id, area)
);

-- Transfer transactions table
CREATE TABLE IF NOT EXISTS transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    from_area ENUM('inward', 'checking', 'assembly', 'packing') NOT NULL,
    to_area ENUM('inward', 'checking', 'assembly', 'packing') NOT NULL,
    quantity INT NOT NULL,
    weight DECIMAL(10,3) NOT NULL,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transferred_by INT NOT NULL,
    notes TEXT,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (transferred_by) REFERENCES users(id)
);

-- BOM (Bill of Materials) table for assembly
CREATE TABLE IF NOT EXISTS bom (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assembly_item_id INT NOT NULL,
    component_item_id INT NOT NULL,
    quantity_required INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assembly_item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (component_item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Assembly operations table
CREATE TABLE IF NOT EXISTS assembly_operations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assembly_item_id INT NOT NULL,
    quantity_assembled INT NOT NULL,
    total_weight DECIMAL(10,3) NOT NULL,
    assembled_by INT NOT NULL,
    assembly_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (assembly_item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (assembled_by) REFERENCES users(id)
);

-- Packing slips table
CREATE TABLE IF NOT EXISTS packing_slips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slip_number VARCHAR(50) UNIQUE NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    weight DECIMAL(10,3) NOT NULL,
    po_number VARCHAR(50) NULL,
    customer_name VARCHAR(100),
    customer_address TEXT,
    dispatch_date DATE,
    status ENUM('pending', 'dispatched') DEFAULT 'pending',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Insert default admin user
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@erp.com', 'admin');

-- Insert sample items
INSERT INTO items (item_code, item_name, part_name, unit_weight, description) VALUES
('ITEM001', 'Motor Assembly', 'Motor Body', 2.5, 'Main motor body component'),
('ITEM002', 'Motor Assembly', 'Motor Shaft', 1.2, 'Motor shaft component'),
('ITEM003', 'Motor Assembly', 'Motor Coil', 0.8, 'Motor coil component'),
('ITEM004', 'Motor Assembly', 'Motor Housing', 3.2, 'Motor housing component'),
('ITEM005', 'Complete Motor', 'Assembled Motor', 7.7, 'Complete assembled motor');

-- Insert sample BOM
INSERT INTO bom (assembly_item_id, component_item_id, quantity_required) VALUES
(5, 1, 1), -- Complete Motor needs 1 Motor Body
(5, 2, 1), -- Complete Motor needs 1 Motor Shaft
(5, 3, 1), -- Complete Motor needs 1 Motor Coil
(5, 4, 1); -- Complete Motor needs 1 Motor Housing

-- Insert initial stock
INSERT INTO stock (item_id, area, quantity, total_weight) VALUES
(1, 'inward', 100, 250.0), -- 100 Motor Bodies in inward
(2, 'inward', 100, 120.0), -- 100 Motor Shafts in inward
(3, 'inward', 100, 80.0),  -- 100 Motor Coils in inward
(4, 'inward', 100, 320.0); -- 100 Motor Housings in inward
