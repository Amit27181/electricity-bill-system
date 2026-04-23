# ⚡ State Electricity Board — Bill Management System

A **Government-style Electricity Billing Web Application** built using **PHP, MySQL, Bootstrap, and Composer**.

![PHP](https://img.shields.io/badge/PHP-8.0-blue)
![MySQL](https://img.shields.io/badge/MySQL-Database-orange)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-purple)
![License](https://img.shields.io/badge/License-MIT-green)

---

## ✨ Features

- Secure **Admin Login System**
- Add / Edit / Delete Customers
- Enter Monthly Meter Readings
- Automatic Electricity Bill Calculation
- Generate Printable Bill
- Download Bill as **PDF**
- Send Bill to Customer via **Email**
- Resend Email Feature
- Government-style clean UI
- Secure Database Queries (PDO)

---

## 📋 Requirements

- XAMPP (Apache + MySQL + PHP 8.0+)
- Composer (for PHPMailer + Dompdf)
- Gmail account (for email functionality)

---

## 🚀 Installation Guide

### Step 1: Place Project Folder

Copy the project folder to:

C:\xampp\htdocs\electricity-billing

---

### Step 2: Start Server

Open **XAMPP Control Panel** and start:

- Apache
- MySQL

---

### Step 3: Create Database

Open browser:

http://localhost/phpmyadmin

1. Click **New**
2. Create database:  
   `electricity_billing_demo`
3. Select database
4. Click **Import**
5. Upload `database.sql`
6. Click **Go**

Database setup completed.

---

### Step 4: Install Composer Dependencies

Install Composer from:  
https://getcomposer.org/

Then run:

cd C:\xampp\htdocs\electricity-billing  
composer install

This installs:
- phpmailer/phpmailer → Email sending
- dompdf/dompdf → PDF generation

---

### Step 5: Configure Email

Edit `config.php`:

define('SMTP_USERNAME','your_email@gmail.com');  
define('SMTP_PASSWORD','your_app_password');  
define('SMTP_FROM_EMAIL','your_email@gmail.com');

⚠️ Use **Gmail App Password (not your normal password)**

---

### Step 6: Run Application

Open browser:

http://localhost/electricity-billing/login.php

---

## 🔑 Default Login

Username: `admin`  
Password: `admin123`

---
## 📸 Screenshots

### 🔐 Login Page
![Login](screenshots/login.png)

### 📊 Dashboard
![Dashboard](screenshots/dashboard.png)

### ⚡ Meter Reading
![Meter](screenshots/meter.jpeg)

### 🧾 Bill Generation
![Bill](screenshots/bill.jpeg)

### 📄 PDF Bill
![PDF](screenshots/pdf.jpeg)

### 📧 Email Sent
![Email](screenshots/email.jpeg)


## 📁 Project Structure
electricity-billing/
│
├── login.php
├── logout.php
├── dashboard.php
├── add_customer.php
├── edit_customer.php
├── view_customers.php
├── meter_reading.php
├── generate_bill.php
├── view_bills.php
├── print_bill.php
├── download_bill.php
├── resend_email.php
├── send_email.php
├── db_connect.php
├── config.php
├── composer.json
├── database.sql
│
├── includes/
│ ├── header.php
│ └── footer.php
│
├── assets/
│ ├── css/style.css
│ └── js/main.js
│
└── vendor/

---

## 🔐 Security Features

- Password encryption using `password_hash()`
- Session-based authentication
- SQL Injection protection using PDO
- Input validation and sanitization
- Secure login authentication
- Safe database queries

---

## 💡 Electricity Bill Calculation

| Slab         | Units     | Rate     |
|--------------|----------|----------|
| Slab 1       | 0 – 100   | ₹3       |
| Slab 2       | 101 – 300 | ₹5       |
| Slab 3       | Above 300 | ₹7       |
| Fixed Charge | Monthly   | ₹150     |
| GST          | 5%        | On total |

### Example

For 250 Units:

100 × 3 = ₹300  
150 × 5 = ₹750  

Energy Total = ₹1050  
Fixed Charge = ₹150  

Subtotal = ₹1200  
GST (5%) = ₹60  

Final Bill = **₹1260**

---

## 📧 Email Bill Feature

When a bill is generated:

1. PDF bill is created automatically  
2. Email is sent to the customer  
3. Bill is attached as PDF  
4. Email subject format:

`Your Electricity Bill — BILL-YYYYMM-XXXXXX`

---

## 🔄 Change Admin Password

Run this SQL query in phpMyAdmin:

UPDATE admin SET password='HASH' WHERE username='admin';

To generate password hash:

echo password_hash('new_password', PASSWORD_DEFAULT);

---

## ❗ Troubleshooting

### Database Error

Make sure:
- MySQL is running in XAMPP  
- Database credentials are correct in `db_connect.php`  

### Email Not Sending

Check:
- Gmail App Password  
- 2-Step Verification enabled  
- Composer installed  
- PHPMailer installed  

### PDF Not Working

Run:

composer install

---

## 👨‍💻 Author

**Amit Pandey**  
B.Tech CSE-AI Student  

---

## 📞 Support

Electricity Helpline: 1912 (India)

---

## ⭐ If you like this project

Give it a **star on GitHub** ⭐