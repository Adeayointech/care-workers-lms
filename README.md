# Care Workers Learning Platform (LMS)

A professional, modern learning management system built for care workers with support for learners and assessors.

## Technology Stack

- **Backend:** PHP 8+
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Hosting:** cPanel compatible

## Features

- Role-based access (Learner & Assessor)
- 10 Units with expandable lessons
- Left navigation (25%) + Right workspace (75%)
- Progress tracking
- Quiz & Assignment submission
- Assessor feedback system
- Responsive design
- Healthcare-appropriate UI

## Installation (cPanel)

### 1. Upload Files
- Upload all files to your web hosting root (e.g., `public_html/lms/`)

### 2. Create Database
- In cPanel, create a MySQL database
- Create a database user with all privileges
- Note the database name, username, and password

### 3. Import Database Schema
- In phpMyAdmin, import `database/schema.sql`
- Then import `database/sample_data.sql` (optional, for testing)

### 4. Configure Database Connection
- Edit `config/database.php`
- Update the following:
  ```php
  define('DB_HOST', 'localhost');
  define('DB_NAME', 'your_database_name');
  define('DB_USER', 'your_database_user');
  define('DB_PASS', 'your_database_password');
  ```

### 5. Test Login
- Navigate to: `https://yourdomain.com/lms/`
- **Learner Login:**
  - Email: `learner@example.com`
  - Password: `password123`
- **Assessor Login:**
  - Email: `assessor@example.com`
  - Password: `password123`

### 6. Change Default Passwords
- After first login, change all default passwords immediately

## Folder Structure

```
care-workers-lms/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
│   ├── database.php
│   └── config.php
├── database/
│   ├── schema.sql
│   └── sample_data.sql
├── includes/
│   ├── functions.php
│   ├── auth.php
│   └── db.php
├── learner/
│   ├── dashboard.php
│   ├── course.php
│   └── lesson.php
├── assessor/
│   ├── dashboard.php
│   ├── learners.php
│   └── feedback.php
├── api/
│   ├── get_lesson.php
│   ├── submit_quiz.php
│   └── update_progress.php
├── uploads/
│   └── .htaccess
├── index.php
├── login.php
├── logout.php
└── README.md
```

## Security Notes

- Always use HTTPS in production
- Change default passwords immediately
- Keep PHP and MySQL updated
- Regular database backups
- Restrict file upload types and sizes

## Support & Maintenance

- Built with standard PHP/MySQL for long-term stability
- No external dependencies that might break
- Easy to maintain and extend
- Compatible with standard cPanel hosting

---

**Version:** 1.0.0  
**Date:** January 2026  
**License:** Proprietary
