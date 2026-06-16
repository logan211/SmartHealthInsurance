# Smart Health Insurance Claim Processing & Fraud Detection System
## BS Software Engineering Final Year Project

---

## 📋 PROJECT OVERVIEW

A fully functional web-based Smart Health Insurance Claim Processing and Fraud Detection System built with:

- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript, Chart.js
- **Backend:** PHP 8
- **Database:** MySQL / MariaDB
- **Server:** XAMPP (Apache + MySQL)

---

## 👥 USER ROLES & DEMO ACCOUNTS

All accounts use password: `Password@123`

| Role           | Username     | Email                      |
|----------------|--------------|----------------------------|
| Administrator  | admin        | admin@smarthealth.com      |
| Hospital User  | city_hosp    | cityhosp@hospital.com      |
| Hospital User  | gen_hosp     | genhosp@hospital.com       |
| Officer        | officer1     | officer1@insurance.com     |
| Officer        | officer2     | officer2@insurance.com     |
| Policyholder   | john_doe     | john@policyholder.com      |
| Policyholder   | jane_smith   | jane@policyholder.com      |
| Policyholder   | ali_hassan   | ali@policyholder.com       |

---

## 🚀 INSTALLATION (XAMPP)

### Step 1 — Install XAMPP
Download from https://www.apachefriends.org and install.

### Step 2 — Copy Project
Copy the `SmartHealthInsurance` folder to:
```
C:\xampp\htdocs\SmartHealthInsurance
```

### Step 3 — Start XAMPP
Open XAMPP Control Panel → Start **Apache** and **MySQL**.

### Step 4 — Create Database
1. Open browser → go to `http://localhost/phpmyadmin`
2. Click **New** → create database named: `smart_health_insurance`
3. Select that database → click **Import** tab
4. Choose file: `SmartHealthInsurance/database/database.sql`
5. Click **Go**

### Step 5 — Reset Passwords (Important!)
Open browser → go to:
```
http://localhost/SmartHealthInsurance/database/reset_passwords.php
```
Then **delete** that file for security.

### Step 6 — Open the App
Go to: `http://localhost/SmartHealthInsurance`

---

## 🚀 INSTALLATION (VS Code + PHP Built-in Server)

If you want to run without XAMPP using VS Code:

### Requirements
- PHP 8.0+ installed (https://www.php.net/downloads)
- MySQL installed separately OR use XAMPP just for MySQL
- VS Code with PHP extension (optional)

### Step 1 — Setup Database
Use XAMPP MySQL or install MySQL separately.
Create database and import `database/database.sql` via phpMyAdmin or MySQL CLI:
```bash
mysql -u root -p
CREATE DATABASE smart_health_insurance;
USE smart_health_insurance;
SOURCE /path/to/SmartHealthInsurance/database/database.sql;
```

### Step 2 — Configure DB Connection
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'smart_health_insurance');
```

Also update APP_URL:
```php
define('APP_URL', 'http://localhost:8000');
```

### Step 3 — Start PHP Server
Open terminal in the project folder and run:
```bash
php -S localhost:8000
```

### Step 4 — Open in Browser
Go to: `http://localhost:8000`

### Step 5 — Reset Passwords
Go to: `http://localhost:8000/database/reset_passwords.php`
Then delete that file.

---

## 📁 PROJECT STRUCTURE

```
SmartHealthInsurance/
│
├── admin/                    # Admin module
│   ├── dashboard.php         # Admin dashboard with charts
│   ├── users.php             # User management
│   ├── hospitals.php         # Hospital management
│   ├── policyholders.php     # Policyholder management
│   ├── claims.php            # All claims view
│   ├── claim_detail.php      # Single claim detail
│   ├── fraud_stats.php       # Fraud statistics & charts
│   ├── reports.php           # Reports with charts
│   ├── notifications.php     # Notifications
│   └── profile.php           # Admin profile
│
├── hospital/                 # Hospital module
│   ├── dashboard.php         # Hospital dashboard
│   ├── submit_claim.php      # Submit new claim + policy validation
│   ├── claims.php            # View all submitted claims
│   ├── view_claim.php        # View single claim detail
│   ├── upload_docs.php       # Upload documents
│   ├── notifications.php     # Notifications
│   └── profile.php           # Hospital user profile
│
├── officer/                  # Insurance Officer module
│   ├── dashboard.php         # Officer dashboard
│   ├── claims.php            # All claims with filters
│   ├── review_claim.php      # Review + approve/reject claim
│   ├── fraud.php             # Fraud analysis table
│   ├── approved.php          # Approved claims list
│   ├── rejected.php          # Rejected claims list
│   ├── notifications.php     # Notifications
│   └── profile.php           # Officer profile
│
├── policyholder/             # Policyholder module
│   ├── dashboard.php         # Dashboard with policy card
│   ├── claims.php            # My claims list
│   ├── history.php           # Claim history
│   ├── view_claim.php        # View claim + decision
│   ├── notifications.php     # Notifications
│   └── profile.php           # Profile management
│
├── assets/
│   ├── css/style.css         # Main healthcare theme CSS
│   └── js/app.js             # JavaScript utilities
│
├── database/
│   ├── database.sql          # Full schema + sample data
│   └── reset_passwords.php   # One-time password reset tool
│
├── includes/
│   ├── config.php            # App configuration
│   ├── db.php                # PDO database connection
│   ├── auth.php              # Authentication helpers
│   ├── fraud.php             # Fraud detection engine
│   ├── header.php            # Shared HTML header + navbar
│   ├── sidebar.php           # Role-based sidebar
│   └── footer.php            # Shared footer
│
├── uploads/                  # Document uploads (auto-created)
│   └── .htaccess             # Security: block direct PHP execution
│
├── index.php                 # Entry point (redirects by role)
├── login.php                 # Unified login page
├── logout.php                # Logout handler
├── .htaccess                 # Apache security rules
└── README.md                 # This file
```

---

## 🛡️ FRAUD DETECTION ENGINE

Automatic rule-based scoring on every claim submission:

| Rule                          | Points |
|-------------------------------|--------|
| Claim amount > PKR 200,000    | +30    |
| Multiple claims within 30 days| +25    |
| No documents uploaded         | +20    |
| Duplicate diagnosis code      | +25    |

**Risk Levels:**
- **0–30** → 🟢 Low Risk
- **31–60** → 🟡 Medium Risk  
- **61–100** → 🔴 High Risk

---

## 🔒 SECURITY FEATURES

- Password hashing with `password_hash()` (bcrypt)
- PDO prepared statements (SQL injection prevention)
- Session-based authentication with role enforcement
- File upload validation (type + size)
- Direct PHP execution blocked in uploads/
- `.htaccess` blocks access to SQL and config files
- Input sanitization with `htmlspecialchars()`

---

## 📊 MODULES SUMMARY

| Module        | Features |
|---------------|----------|
| Auth          | Login, logout, role-based access, session management |
| Admin         | User/hospital/policyholder CRUD, fraud stats, reports, charts |
| Hospital      | Submit claims, policy validation, document upload, track status |
| Officer       | Review claims, approve/reject/request info, fraud scoring |
| Policyholder  | Track claims, view decisions, policy card, notifications |
| Fraud Engine  | 4-rule scoring, risk classification, auto-notification |

---

## ⚙️ CONFIGURATION

Edit `includes/config.php` to change:
- Database credentials
- App URL
- Upload path
- High claim threshold (default: PKR 200,000)
- Max file size (default: 5MB)

---

## 📝 ACADEMIC REPORT

### Abstract
The Smart Health Insurance Claim Processing and Fraud Detection System is a web-based application that automates insurance claim workflows and identifies potentially fraudulent claims using rule-based algorithms. The system serves four user roles—Administrator, Hospital, Insurance Officer, and Policyholder—each with dedicated dashboards and functionalities.

### Problem Statement
Manual health insurance claim processing is slow, error-prone, and vulnerable to fraud. Insurance companies lose significant revenue to fraudulent claims while legitimate claimants face long processing delays. This system addresses both problems by automating claim workflows and flagging suspicious claims before approval.

### Scope
- Web-based system accessible via any modern browser
- Supports multi-role access with strict RBAC
- Automated fraud scoring on every claim
- Document management and policy validation
- Real-time dashboards and reporting

### Functional Requirements
1. Users can register and login based on their role
2. Hospitals can submit claims with supporting documents
3. System validates policy number, status, and coverage before acceptance
4. Fraud engine scores each claim on 4 rule-based criteria
5. Officers can review, approve, reject, or request more information
6. Policyholders can track claim status and view decisions
7. Admin can manage all users, hospitals, and policyholders
8. Dashboards show real-time statistics and charts
9. Notification system alerts users on status changes

### Non-Functional Requirements
- Response time under 2 seconds for all operations
- Secure password storage using bcrypt
- Mobile-responsive UI (Bootstrap 5)
- Role isolation: users cannot access other role pages
- Upload files limited to PDF/JPG/PNG, max 5MB

---
