-- bank_db schema and seed data
-- Import this in phpMyAdmin to create database and tables

DROP DATABASE IF EXISTS bank_db;
CREATE DATABASE bank_db;
USE bank_db;

-- Users table
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Accounts table
CREATE TABLE accounts (
  acc_no INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT fk_accounts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Transactions table
CREATE TABLE transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  acc_no INT NOT NULL,
  type ENUM('deposit','withdraw') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_txn_account FOREIGN KEY (acc_no) REFERENCES accounts(acc_no) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed admin user (email: admin@bank.com, password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@bank.com', 'admin123', 'admin');

-- Optionally seed a demo user
INSERT INTO users (name, email, password, role) VALUES
('John Doe', 'john@example.com', 'password', 'user');

-- Create an account for the demo user with initial balance 1000.00
INSERT INTO accounts (user_id, balance)
SELECT id, 1000.00 FROM users WHERE email = 'john@example.com';
