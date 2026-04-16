# Web-Based Library Management System (LMS)
**Streamlining Library Operations through Automation**

This repository contains the complete source code for a web-based Library Management System developed using PHP, MySQL, HTML5, CSS3, Bootstrap, and JavaScript.

## Features
- **Admin Portal**: Add/Delete books, Issue books to users, Process returns, Track overdues and calculate fines automatically.
- **User Portal**: Search the comprehensive catalog, view real-time available copies, and review personal borrowing history and due dates.
- **Secure Architecture**: Session-based PHP authentication, responsive mobile-first UI with Bootstrap.

## Project Structure
```text
library_management_system/
├── admin_dashboard.html   # Admin Portal UI
├── user_dashboard.html    # User Portal UI
├── index.html             # Login Page
├── database/
│   └── schema.sql         # MySQL database creation script
├── api/                   # PHP Backend 
│   ├── auth.php           # Handles Login/Logout
│   ├── books.php          # CRUD API for catalog
│   ├── db.php             # Database Connection setup
│   └── transactions.php   # Handles Checkouts, Returns, Fines
├── assets/
│   ├── css/styles.css     # Custom UI styling
│   └── js/app.js          # Dynamic UI and API interaction logic
└── README.md
```

## How to Install and Run Locally (Windows using XAMPP/WAMP)

1. **Install a Local Server Environment:**
   If you don't have one, install [XAMPP](https://www.apachefriends.org/download.html) or [WAMP](http://www.wampserver.com/en/).

2. **Move the Code:**
   Copy the `library_management_system` folder into your web server's public directory.
   - For XAMPP: Place it in `C:\xampp\htdocs\library_management_system`
   - For WAMP: Place it in `C:\wamp64\www\library_management_system`

3. **Database Setup:**
   - Open your browser and go to `http://localhost/phpmyadmin`.
   - Create a new database OR simply click the "Import" tab.
   - Select the `database/schema.sql` file provided in this repository and execute it. It will build the `library_management` database, create the tables, and insert a default Admin and sample books.

4. **Verify Database Configuration:**
   - Open `api/db.php`.
   - Ensure the `$username` (usually `root`) and `$password` (usually empty `''` for XAMPP, or root for some WAMP setups) match your local MySQL configuration.

5. **Run the Application:**
   - Open your browser and go to: `http://localhost/library_management_system/index.html`.
   - Note: make sure you use `localhost` otherwise the PHP scripts will not execute correctly if opened as a local `file://`.

## Default Login Credentials
- **Role:** Administrator
- **Email:** `admin@library.local`
- **Password:** `admin123`
*(You can create users via MySQL directly or modify the schema file before importing).*
