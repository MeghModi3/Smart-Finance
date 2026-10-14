# Smart Personal Finance System

A full-stack web application for managing personal finances, tracking income and expenses, monitoring financial accounts, and analyzing financial activity through a centralized dashboard. The system also provides an administrative portal for user management, access control, and platform-wide statistics.

**Built with PHP, MySQL, HTML5, CSS3, Bootstrap 5, and JavaScript.**

## Features

### Financial Management
- **Transaction Management:** Record, categorize, and track income and expenses.
- **Account Management:** Manage multiple financial accounts and monitor account balances.
- **Financial Dashboard:** View financial summaries, transaction activity, and key financial metrics.
- **Cash Flow Analysis:** Monitor income, expenses, and overall financial activity.

### Authentication & Security
- **Session-Based Authentication:** Manage authenticated sessions using native PHP.
- **Role-Based Access Control:** Separate standard user and administrator permissions.
- **Password Hashing:** Secure password storage using PHP's `password_hash()` and verification through `password_verify()`.
- **Protected Access:** Restrict sensitive pages and administrative operations to authorized users.
- **SQL Injection Prevention:** Use PDO prepared statements and parameter binding.
- **XSS Mitigation:** Escape rendered output using `htmlspecialchars()`.

### Administration Portal
- **Global Statistics:** Monitor registered users, linked accounts, transaction counts, and transaction volumes.
- **User Management:** View user details, roles, account statuses, and registration dates.
- **Account Administration:** Register users, update profile credentials, and reset passwords.
- **Access Management:** Suspend or restore user access.
- **Deletion Verification:** Require a randomized confirmation challenge before sensitive deletion operations.

## Technology Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, Bootstrap 5 |
| Client-Side Scripting | JavaScript, AJAX, DOM Manipulation |
| Backend | PHP 8.0+, Object-Oriented PHP |
| Database | MySQL / MariaDB |
| Database Connectivity | PDO |
| Database Administration | phpMyAdmin |
| Web Server | Apache |
| Development Environment | XAMPP |
| Code Editor | Visual Studio Code |

## Installation & Setup

### Prerequisites

- [XAMPP](https://www.apachefriends.org/) or an equivalent PHP and MySQL environment
- PHP 8.0 or later
- MySQL or MariaDB
- A modern web browser

### 1. Clone the Repository

Navigate to your XAMPP `htdocs` directory and clone the repository.

```bash
cd C:\xampp\htdocs
git clone https://github.com/your-username/smart-finance.git
```

Replace the repository URL with your actual GitHub repository URL.

### 2. Start the Server

Open the XAMPP Control Panel and start the following services:

- Apache
- MySQL

### 3. Configure the Database

1. Open [phpMyAdmin](http://localhost/phpmyadmin/).
2. Create a database named `smart_finance`.
3. Select the database and open the **Import** tab.
4. Import the SQL database file provided with the project.

### 4. Configure Database Credentials

Open `config/database.php` and verify the database connection settings.

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_finance');
```

Update the credentials according to your local MySQL configuration.

> **Note:** The credentials shown above are typical default XAMPP settings. Use appropriately restricted database credentials in production.

### 5. Run the Application

Open your browser and navigate to:

```text
http://localhost/smart-finance/
```

Ensure the URL matches the actual project folder name inside `htdocs`.

## Project Structure

```text
smart-finance/
├── admin/              # Administrative functionality
├── assets/             # CSS, JavaScript, and images
├── auth/               # Authentication functionality
├── config/             # Database configuration
├── includes/           # Shared application components
├── dashboard.php       # Financial dashboard
├── transactions.php    # Transaction management
├── accounts.php        # Account management
├── index.php           # Application entry point
├── database.sql        # Database schema and initial data
└── README.md           # Project documentation
```

*The structure above is illustrative. Update it to reflect the actual files and directories in your repository.*

## Security Considerations

The application uses several security mechanisms to protect user information and administrative functionality:

- Password hashing and verification.
- PDO prepared statements for database operations.
- Output escaping to mitigate cross-site scripting.
- Server-side authentication and authorization checks.
- Verification challenges for sensitive administrative actions.

Additional production safeguards should include CSRF protection, secure session-cookie settings, server-side input validation, and appropriate database privileges.

## Future Enhancements

- Budget planning and expense limits.
- Savings goals and progress tracking.
- Financial reports with PDF and CSV exports.
- Interactive charts and spending analytics.
- Recurring transaction management.
- Password recovery and two-factor authentication.
- Audit logging and enhanced security controls.

## Author

**Megh Modi**

Full-stack web development project focused on personal finance management, database integration, authentication, and administrative access control.

---

**License:** No license has been specified. Add a `LICENSE` file if you intend to define permissions for using, modifying, or distributing this project.
