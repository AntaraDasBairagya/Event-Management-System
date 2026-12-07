# College Event Management System (EduEvents)

A comprehensive, responsive, and secure full-stack web application designed for colleges and universities to manage campus events, student registrations, participants, and session timetables.

Built with **PHP (MySQLi)**, **MySQL**, **HTML5**, **CSS3**, **Bootstrap 5**, and **JavaScript** for local development on **XAMPP (Apache + MySQL)**.

---

## 🌟 Key Features

### 1. Dual Authentication & Role-Based Access Control (RBAC)
- **Separate Portals**: Independent registration, login, and dashboard environments for Administrators and Students.
- **Admin Registration Security**: Server-side secret verification code (`CAMPUS_ADMIN_2026`) prevents unauthorized admin registrations.
- **Student Registration**: Validates Full Name, unique Student ID / Roll Number, unique Email, Department, and Semester.
- **Security**: Passwords securely hashed using PHP `password_hash()` (BCrypt) and verified with `password_verify()`. Protection against session fixation with `session_regenerate_id()`.

### 2. Admin Event Management (Full CRUD)
- **Add / Edit / Delete Events**: Manage title, category, description, date, start/end time, venue, capacity, and deadlines.
- **Database Image Storage (LONGBLOB)**:
  - Event banner images are stored **directly inside the MySQL database** as binary data (`banner LONGBLOB` and `banner_type VARCHAR(100)`).
  - **No local uploads folder is used**.
  - Binary image streaming is served securely via `get-event-image.php?id=EVENT_ID` using MySQLi prepared statements.
  - When editing events, previous images are automatically retained if no new file is uploaded.

### 3. Student Registration & Event Booking
- **Capacity Control & Race-Condition Protection**: Database transactions (`$conn->begin_transaction()`, `$conn->commit()`, `$conn->rollback()`) with row locking (`FOR UPDATE`) ensure real-time seat availability and prevent overbooking.
- **Validation**: Enforces deadlines, checks event completion dates, prevents duplicate student registrations, and handles cancelled events.
- **My Registrations**: Students can track bookings and cancel registrations (which immediately releases seats back to the pool).

### 4. Event Itinerary & Schedule Timetable
- **Admin**: Create, edit, and delete activity sessions, keynotes, labs, and ceremonies for any event.
- **Students**: View visual schedules and timetables in a clean timeline layout.

### 5. Participant Management & CSV Export
- View all registered attendees across events using SQL `JOIN` queries.
- Filter by event or search by student name, roll number, or department.
- **One-Click Export to CSV** for attendance sheets and evaluation reports.

---

## 💻 Technology Stack

| Layer | Technologies |
|---|---|
| **Frontend** | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, JavaScript (ES6) |
| **Backend** | Core PHP 8.x, PHP Sessions |
| **Database** | MySQL (with InnoDB engine, foreign keys, cascade rules) |
| **Database Driver** | **PHP MySQLi (Object-Oriented)** with prepared statements & transactions |
| **Local Server** | XAMPP (Apache + MySQL + phpMyAdmin) |

---

## 📂 Project Directory Structure

```text
Event-Management-System/
│
├── admin/                     # Administrator Module
│   ├── dashboard.php          # Admin stats, recent events, recent registrations
│   ├── events.php             # Event list, search, category/status filters
│   ├── add-event.php          # Event creation form with direct LONGBLOB upload via MySQLi
│   ├── edit-event.php         # Event edit form with image replacement/retention
│   ├── delete-event.php       # Secure CSRF event deletion
│   ├── participants.php       # Participant roster & CSV export
│   └── schedules.php          # Event session timetable management
│
├── student/                   # Student Module
│   ├── dashboard.php          # Student dashboard, quick stats & featured events
│   ├── events.php             # Browse & search all upcoming college events
│   ├── event-details.php      # Full event details, schedule timeline & register modal
│   ├── register-event.php     # Transactional registration processor with MySQLi row lock
│   ├── my-registrations.php   # Student's active bookings & cancellation
│   ├── schedule.php           # Event timetable viewer for students
│   └── profile.php            # Student profile update & password change
│
├── auth/                      # Authentication Module
│   ├── admin-register.php     # Admin registration with secret code check
│   ├── student-register.php   # Student registration form
│   ├── admin-login.php        # Admin sign-in (rejects students)
│   ├── student-login.php      # Student sign-in (rejects admins)
│   └── logout.php             # Secure session destruction & logout
│
├── config/                    # Configuration Files
│   ├── config.php             # Global settings, CSRF, flash messages & helpers
│   └── database.php           # MySQLi connection ($conn) with diagnostic handler
│
├── includes/                  # Reusable Components
│   ├── header.php             # HTML head, Bootstrap 5 CSS & meta tags
│   ├── footer.php             # Page footer & Bootstrap 5 JavaScript bundle
│   ├── navbar.php             # Top navigation bar with role detection
│   ├── admin-sidebar.php      # Responsive sidebar for Admin dashboard
│   ├── student-sidebar.php    # Responsive sidebar for Student dashboard
│   └── auth-check.php         # RBAC access control middleware
│
├── assets/                    # Static Assets
│   ├── css/
│   │   └── style.css          # Custom responsive application styling
│   ├── js/
│   │   └── script.js          # Sidebar toggle, image preview & confirmation dialogs
│   └── images/                # Application graphic assets
│
├── get-event-image.php        # Streams BLOB binary image from MySQL with MIME header
├── database.sql               # Complete MySQL schema & initial seed data
├── index.php                  # Public landing homepage
└── README.md                  # Installation and documentation guide
```

---

## 🚀 Step-by-Step Installation Guide (XAMPP)

### Step 1: Place Project in XAMPP `htdocs`
Ensure this project folder is inside your XAMPP web root directory:
```text
C:\xampp\htdocs\Event-Management-System
```
*(Note: You can also rename the folder to `college-event-management`; the project dynamically detects its path!)*

### Step 2: Start Apache and MySQL
1. Launch **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

### Step 3: Import Database in phpMyAdmin
1. Open your browser and navigate to:
   ```text
   http://localhost/phpmyadmin/
   ```
2. Click **Import** in the top navigation bar.
3. Click **Choose File** and select `database.sql` located in the root of the project.
4. Click **Import** (or **Go**) at the bottom.
5. The database `college_event_management` and all 4 tables (`users`, `events`, `registrations`, `schedules`) with demo data will be created automatically.

### Step 4: Verify Database Connection Credentials
Open `config/database.php` if your local MySQL has a custom root password or port:
```php
$db_host = '127.0.0.1';
$db_port = 3306;
$db_name = 'college_event_management';
$db_user = 'root';
$db_pass = ''; // Default XAMPP MySQL password is empty
```

### Step 5: Launch the Application
Open your browser and visit:
```text
http://localhost/Event-Management-System/
```
*(or `http://localhost/college-event-management/`)*

---

## 🔑 User Accounts & Access Setup

> [!NOTE]
> All pre-existing demo user accounts have been removed from the database so you can register fresh Administrator and Student accounts directly through the registration pages. All 5 demo events and 8 event schedules are completely preserved.

### 1. Creating an Administrator Account
- **Registration Page:** `http://localhost/Event-Management-System/auth/admin-register.php`
- **Admin Registration Secret Code:** `CAMPUS_ADMIN_2026`
- **Login Page:** `http://localhost/Event-Management-System/auth/admin-login.php`

### 2. Creating a Student Account
- **Registration Page:** `http://localhost/Event-Management-System/auth/student-register.php`
- Fill in Full Name, Student Roll Number, College Email, Department, Semester, and Password.
- **Login Page:** `http://localhost/Event-Management-System/auth/student-login.php`

---

## 🔒 Security Implementations

1. **SQL Injection Protection**: 100% MySQLi prepared statements (`$conn->prepare()`, `bind_param()`, `execute()`) throughout the entire application.
2. **Cross-Site Scripting (XSS) Prevention**: All user input rendered via `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')`.
3. **Cross-Site Request Forgery (CSRF)**: CSRF tokens generated per session and validated on sensitive POST requests.
4. **Session Security**: Session ID regenerated on successful login (`session_regenerate_id(true)`) to mitigate session fixation attacks.
5. **Secure File Uploads**: Validates actual MIME content (`finfo_file`), restricts formats strictly to JPG, PNG, WEBP, enforces 5 MB limit, and stores binary data directly into MySQL using MySQLi `send_long_data()`.

---

## 🎓 Academic Viva Questions & Answers

1. **Why use MySQLi with prepared statements?**
   - MySQLi provides an optimized, native interface for MySQL with parameter binding (`bind_param`), which separates SQL structure from user-supplied data, completely neutralizing SQL injection risks.

2. **How does the system prevent race conditions when seats are limited?**
   - `student/register-event.php` executes inside a MySQLi transaction (`$conn->begin_transaction()`) and uses `SELECT ... FOR UPDATE` row locking to evaluate the exact real-time seat count before inserting the registration.

3. **What is the difference between `password_hash()` and `md5()`?**
   - `password_hash()` uses the BCrypt algorithm with automatic salting and configurable computational cost, preventing rainbow table and brute-force attacks, whereas `md5()` is insecure and obsolete.

---

## 📄 License
This academic project is open-source and free to use for educational and learning purposes.
