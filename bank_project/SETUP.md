# Bank Management System - Setup Guide

Follow these steps to run the project on XAMPP with phpMyAdmin.

## Prerequisites
- XAMPP installed (Apache + MySQL)
- VS Code (or any editor)

## 1) Start services
- Open XAMPP Control Panel
- Start Apache and MySQL

## 2) Create database
- Open phpMyAdmin (http://localhost/phpmyadmin)
- Go to Import
- Choose `bank_db.sql` from the `bank_project` folder
- Click Import. This will create `bank_db` and tables and seed an admin user

Admin credentials: `admin@bank.com` / `admin123`

## 3) Place project in htdocs
- Copy the entire `bank_project` folder to your XAMPP `htdocs` directory, e.g.
  - Windows: `C:\xampp\htdocs\bank_project`
  - macOS: `/Applications/XAMPP/htdocs/bank_project`
  - Linux: `/opt/lampp/htdocs/bank_project` (or your XAMPP path)

## 4) Open in browser
- Navigate to `http://localhost/bank_project/login.php`
- You can register a new user via `Register`
- Or login as admin with the credentials above

## Notes
- Database connection in `config.php` assumes MySQL user `root` with blank password (XAMPP default). Update if your environment differs.
- Passwords are stored in plain text as per the requirement (no hashing). Do not use this in production.
- The project uses Bootstrap 5 via CDN; ensure internet connectivity.
