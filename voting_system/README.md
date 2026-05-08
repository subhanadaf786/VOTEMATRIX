# VoteSecure - Online Voting System
**PHP + MySQL Project**

---

## Features
- Voter login & secure ballot submission
- Admin panel: manage elections, candidates, voters
- Live results with vote percentage bars
- Duplicate vote prevention
- Voter audit trail (who voted, when)
- Responsive design

---

## Setup Instructions

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx (XAMPP, WAMP, or LAMP recommended)

### Step 1: Import the Database
1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Click **Import** tab
3. Choose the file `database.sql`
4. Click **Go**

### Step 2: Configure Database Connection
Edit `includes/db.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // your MySQL username
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'voting_system');
```

### Step 3: Copy to Web Server
- Copy the entire `voting_system/` folder to:
  - XAMPP: `C:/xampp/htdocs/voting_system/`
  - WAMP:  `C:/wamp/www/voting_system/`
  - LAMP:  `/var/www/html/voting_system/`

### Step 4: Open in Browser
- **Voter Login:** http://localhost/voting_system/
- **Admin Login:** http://localhost/voting_system/admin/login.php

---

## Default Login Credentials

### Admin
- Username: `admin`
- Password: `admin123`

### Sample Voters
| Voter ID | Password   |
|----------|------------|
| V001     | voter123   |
| V002     | voter123   |
| V003     | voter123   |
| V004     | voter123   |
| V005     | voter123   |

---

## Project Structure
```
voting_system/
├── index.php           → Voter login
├── vote.php            → Ballot page
├── results.php         → Public results
├── thank_you.php       → After voting
├── logout.php
├── database.sql        → Database setup
├── includes/
│   └── db.php          → Database config
├── assets/
│   └── css/
│       └── style.css
└── admin/
    ├── login.php       → Admin login
    ├── dashboard.php   → Overview + stats
    ├── elections.php   → Manage elections
    ├── candidates.php  → Manage candidates
    ├── voters.php      → Manage voters
    ├── results.php     → Detailed results
    └── logout.php
```

---

## How It Works
1. Admin creates an election and adds candidates
2. Admin registers voters (gives them Voter ID + password)
3. Voters log in and cast their vote
4. Each voter can vote only once
5. Admin monitors results in real-time
6. Results are also publicly visible (no login needed)
