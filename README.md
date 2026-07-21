# Smart Personal Finance System

A full-stack web application built for comprehensive personal financial tracking, automated asset management, and secure administrative identity control. This project is developed using native PHP, MySQL, HTML5, CSS3, and JavaScript, strictly adhering to core web development standards without reliance on external backend frameworks.

---

## Key Features

### 1. User Authentication & Role-Based Access Control
* **Secure Sessions:** Implements native PHP session handling to secure routes and manage authenticated states.
* **Role-Based Permissions:** Distinguishes between standard users and system administrators, restricting administrative endpoints effectively.
* **Cryptographic Hashing:** User passwords are encrypted using PHP's native `password_hash()` function with secure modern algorithms.

### 2. Financial Management Module
* **Transaction Tracking:** Log, categorize, and monitor income and expense transactions.
* **Account Multi-Management:** Track balances across various financial accounts and payment methods.
* **Dynamic Dashboards:** Real-time data visualization of financial metrics, cash flows, and overall totals.

### 3. Enterprise Administration Portal
* **Global Statistics Overview:** Aggregates system metrics, total registered users, linked accounts, transaction counts, and global transaction volume.
* **Identity Management:** Comprehensive user table displaying role designations, active statuses, and account creation dates.
* **Administrative Controls:** 
  * Manual user registration with role assignment.
  * Profile credential updates.
  * Force password resets utilizing secure cryptographic hashing.
  * Status toggling (suspend/restore user access).
  * Secure deletion protocols featuring randomized verification challenge confirmations to prevent accidental data loss.

---

## Technology Stack

* **Frontend:** HTML5, CSS3, Bootstrap Framework, Vanilla JavaScript (AJAX, DOM manipulation).
* **Backend:** PHP (Object-Oriented Programming, PDO database abstraction layer).
* **Database:** MySQL / MariaDB (managed via phpMyAdmin).
* **Server Environment:** Apache (via XAMPP local server stack).

---

## Installation and Local Setup

To run this project locally on your machine, follow these steps:

### Prerequisites
* Install [XAMPP](https://www.apachefriends.org/) or any local server environment supporting PHP 8.0+ and MySQL.

### Step 1: Clone or Download the Repository
Download or clone this repository into your local server's root directory (e.g., `htdocs` folder in XAMPP):
```bash
git clone [https://github.com/your-username/smart-finance.git](https://github.com/your-username/smart-finance.git)

Step 2: Set Up the Database
    -Open your local server control panel and start Apache and MySQL.

    -Navigate to http://localhost/phpmyadmin/.

    -Create a new database named smart_finance.

    -Import your database structure SQL file into the smart_finance database.

Step 3: Configure Database Connection
    -Open the project folder in your code editor (such as VS Code).

    -Locate the configuration file at config/database.php.

    -Verify your database credentials:
        define('DB_HOST', 'localhost');
        define('DB_USER', 'root');
        define('DB_PASS', ''); 
        define('DB_NAME', 'smart_finance');

Step 4: Launch the Application
    Open your web browser and navigate to your project folder URL:

    http://localhost/smart_finance/

    Security Implementation
    -SQL Injection Prevention: All database queries utilize PDO prepared statements with explicit parameter binding.

    -Cross-Site Scripting (XSS) Mitigation: Output data is sanitized and escaped using htmlspecialchars() with proper flag configurations.

    -Administrative Safeguards: Destructive database operations incorporate randomized multi-factor verification prompts to ensure explicit authorization before execution.