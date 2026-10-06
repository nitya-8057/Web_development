# Online Complaint Management System (ResolveNow)

> **Academic Mini Project**  
> **Technologies Used:** HTML5, CSS3, JavaScript (ES6+), PHP (PDO), MySQL  
> **Application Topic:** Online Complaint Management System  

---

## 📌 Project Overview

**ResolveNow** is an end-to-end web-based **Online Complaint Management System** designed for educational institutions, corporate organizations, and public grievance departments. It enables users to submit complaints, upload supporting proof or documentation, monitor real-time investigation stages, and receive verified administrative redressals.

All student registration modules have been eliminated to ensure 100% focus on grievance redressal and ticket resolution workflows.

---

## 📂 Project Structure

```
online_complaint_management_system/
├── index.php                 # Landing page explaining features & workflow
├── signup.php                # 1. Complainant Sign-up Page
├── login.php                 # 2. Complainant & Admin Login Page
├── forgot-password.php       # 3. Forgot Password Page (Security Q&A challenge)
├── dashboard.php             # 4. Complainant Dashboard & Metrics Overview
├── lodge-complaint.php       # 5. File / Lodge New Complaint (with evidence upload)
├── my-complaints.php         # 6. Track & Manage Complaints (Search, filters, withdraw)
├── complaint-details.php     # 7. Detailed Ticket View, Audit Logs & User Edit
├── edit-profile.php          # 8. Complainant Profile & Password Management
├── admin.php                 # 9. Administrative Grievance Resolution Desk
├── logout.php                # 10. Secure session termination
├── config/
│   └── db.php                # PDO MySQL connection, security helpers, auto-installer
├── includes/
│   ├── header.php            # Shared responsive navigation header
│   └── footer.php            # Shared footer component
├── assets/
│   ├── css/
│   │   └── style.css         # Custom modern, responsive CSS stylesheet
│   └── js/
│       └── main.js           # Client validation, password meter, dropzone script
├── uploads/                  # Storage folder for uploaded grievance evidence
│   └── demo_upi_receipt.png
├── database.sql              # MySQL DDL schema and seed data
└── README.md                 # Complete documentation & setup instructions
```

---

## 🗄️ Backend Architecture & Database Tables

The database `complaint_system_db` contains normalized tables:

### 1. Users Table (`users`)
*Stores user/complainant and administrator authentication details.*

| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT | AUTO_INCREMENT, PRIMARY KEY | Unique user ID |
| `user_code` | VARCHAR(30) | UNIQUE, NOT NULL | Unique member/student/employee identifier |
| `full_name` | VARCHAR(100) | NOT NULL | User's legal name |
| `email` | VARCHAR(100) | UNIQUE, NOT NULL | Registered email address |
| `phone` | VARCHAR(20) | NOT NULL | Contact telephone |
| `password` | VARCHAR(255) | NOT NULL | BCrypt hashed password |
| `security_question` | VARCHAR(255) | NOT NULL | Account recovery question |
| `security_answer` | VARCHAR(255) | NOT NULL | Recovery question answer |
| `role` | ENUM | 'user', 'admin' | User permission level |
| `status` | ENUM | 'active', 'inactive' | Account activity state |
| `last_login` | DATETIME | NULL | Timestamp of last session |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation time |

### 2. Categories Table (`categories`)
*Maintains grievance departments and complaint categories.*

| Column | Type | Constraints | Description |
|---|---|---|---|
| `category_id` | INT | AUTO_INCREMENT, PRIMARY KEY | Unique category index |
| `category_name` | VARCHAR(100) | UNIQUE, NOT NULL | Department name |
| `description` | VARCHAR(255) | NULL | Scope of complaints handled |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Category creation date |

*Pre-seeded Categories:*
1. Infrastructure & Maintenance
2. IT, Internet & Portal Support
3. Academic & Examination Affairs
4. Hostel & Residential Facilities
5. Canteen, Mess & Food Hygiene
6. Finance, Accounts & Fee Receipts
7. Security, Discipline & General Grievance

### 3. Complaints Table (`complaints`)
*The central registry for all lodged grievance tickets.*

| Column | Type | Constraints | Description |
|---|---|---|---|
| `complaint_id` | INT | AUTO_INCREMENT, PRIMARY KEY | Unique ticket index |
| `ticket_no` | VARCHAR(30) | UNIQUE, NOT NULL | Formatted ticket identifier (`TKT-2026-0001`) |
| `user_id` | INT | NOT NULL, FOREIGN KEY | References `users(id)` |
| `category_id` | INT | NOT NULL, FOREIGN KEY | References `categories(category_id)` |
| `subject` | VARCHAR(200) | NOT NULL | Concise issue summary |
| `description` | TEXT | NOT NULL | Detailed grievance explanation |
| `priority` | ENUM | 'Low', 'Medium', 'High', 'Urgent' | Ticket severity |
| `status` | ENUM | 'Pending', 'In Progress', 'Resolved', 'Closed' | Resolution stage |
| `admin_remark` | TEXT | NULL | Official response from administrator |
| `resolved_by` | VARCHAR(100) | NULL | Name of officer resolving ticket |
| `resolved_at` | DATETIME | NULL | Timestamp when resolution occurred |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Submission timestamp |
| `updated_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE | Last update timestamp |

### 4. Complaint Documents / Proof Table (`complaint_documents`)
*Stores metadata and paths for attached evidence (bills, screenshots, photos).*

| Column | Type | Constraints | Description |
|---|---|---|---|
| `doc_id` | INT | AUTO_INCREMENT, PRIMARY KEY | Document index |
| `complaint_id` | INT | NOT NULL, FOREIGN KEY | References `complaints(complaint_id)` |
| `file_name` | VARCHAR(255) | NOT NULL | Original client filename |
| `stored_file_name` | VARCHAR(255) | NOT NULL | Unique server filename |
| `file_path` | VARCHAR(255) | NOT NULL | Relative disk path in `uploads/` |
| `file_size` | INT | NOT NULL | File size in bytes |
| `file_type` | VARCHAR(50) | NOT NULL | MIME type |
| `uploaded_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Upload timestamp |

### 5. Complaint Audit Logs Table (`complaint_logs`)
*Audit trail tracking all status transitions and actions.*

| Column | Type | Constraints | Description |
|---|---|---|---|
| `log_id` | INT | AUTO_INCREMENT, PRIMARY KEY | Audit log index |
| `complaint_id` | INT | NOT NULL, FOREIGN KEY | References `complaints(complaint_id)` |
| `action_by` | VARCHAR(100) | NOT NULL | Actor (User or Admin name) |
| `action_type` | VARCHAR(50) | NOT NULL | 'Created', 'Updated', 'Status Changed', 'Resolved' |
| `notes` | TEXT | NULL | Description of change |
| `logged_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Action timestamp |

---

## 🔄 CRUD Operations Matrix

| Operation | Entity | Page File | Action & Implementation Details |
|---|---|---|---|
| **CREATE** | User Account | `signup.php` | Inserts credentials and security Q&A into `users` table |
| **CREATE** | Grievance Ticket | `lodge-complaint.php` | Inserts new complaint with priority into `complaints` |
| **CREATE** | Evidence File | `lodge-complaint.php` | Moves file to `uploads/` and inserts into `complaint_documents` |
| **CREATE** | Audit Log | `lodge-complaint.php` / `admin.php` | Inserts audit entries into `complaint_logs` |
| **READ** | Authentication | `login.php` | Validates credentials against `users` using `password_verify()` |
| **READ** | Dashboard Metrics | `dashboard.php` | Computes counts of Pending, In Progress, and Resolved tickets |
| **READ** | My Complaints List | `my-complaints.php` | Fetches tickets with status filters & keyword search |
| **READ** | Ticket Details | `complaint-details.php` | Retrieves ticket data, attachments, and timeline history |
| **READ** | Admin Tickets | `admin.php` | Administrator views all tickets grouped by department |
| **UPDATE** | Pending Ticket | `complaint-details.php` | User edits subject, description, or priority while status is `Pending` |
| **UPDATE** | User Profile | `edit-profile.php` | User updates full name, email, phone, and password in `users` |
| **UPDATE** | Ticket Resolution | `admin.php` | Admin updates status and writes resolution remark in `complaints` |
| **DELETE** | Pending Ticket | `my-complaints.php` / `complaint-details.php` | User withdraws/deletes pending ticket (cascades file removal) |

---

## 🚀 How to Set Up & Run

### Running on XAMPP / WAMP:
1. Copy `online_complaint_management_system` into your web directory:
   - **XAMPP:** `C:\xampp\htdocs\online_complaint_management_system`
   - **WAMP:** `C:\wamp64\www\online_complaint_management_system`
2. Start **Apache** and **MySQL** in your XAMPP / WAMP Control Panel.
3. Open `http://localhost/phpmyadmin/` and import `database.sql` *(Note: The application in `config/db.php` will also automatically create the database and tables if not already present)*.
4. Open your browser and navigate to:
   ```
   http://localhost/online_complaint_management_system/
   ```

### Running with PHP Built-in Server:
```bash
cd online_complaint_management_system
php -S localhost:8000
```
Then open `http://localhost:8000` in your web browser.

---

## 🔑 Demo Test Accounts

| Role | User ID / Login | Password | Capabilities |
|---|---|---|---|
| **Complainant (User)** | `USER101` | `User@123` | File complaints, upload evidence, track tickets, edit profile, withdraw pending tickets |
| **Administrator (Admin)** | `ADMIN01` | `Admin@123` | Full access to all department tickets, update status (In Progress, Resolved, Closed), write official remarks |
