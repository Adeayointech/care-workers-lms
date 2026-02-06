# 🚀 Quick Reference Card

## Login URLs
- **Main Site:** `https://yourdomain.com/lms/`
- **Login Page:** `https://yourdomain.com/lms/login.php`
- **Logout:** `https://yourdomain.com/lms/logout.php`

## Default Test Accounts
```
Learner:  learner@example.com  / password123
Assessor: assessor@example.com / password123
Admin:    admin@example.com    / password123
```

## Database Configuration
File: `config/database.php`
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_pass');
```

## File Permissions
```
Files:    644
Folders:  755
uploads/  755 (writable)
```

## PHP Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.2+
- PDO Extension
- JSON Extension

## Quick Commands (phpMyAdmin)

### Create Admin User
```sql
INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
VALUES ('admin@yourdomain.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', 'admin', 1);
```

### Create Learner
```sql
INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
VALUES ('learner@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'First', 'Last', 'learner', 1);
```

### Enroll Learner in Course
```sql
INSERT INTO enrollments (user_id, course_id, assessor_id, status)
VALUES ([learner_id], 1, [assessor_id], 'active');
```

### Add Text Lesson
```sql
INSERT INTO lessons (unit_id, lesson_number, title, content_type, content, sort_order)
VALUES (1, '1.1', 'Lesson Title', 'text', '<h2>Content</h2><p>Text here</p>', 1);
```

### Add Video Lesson
```sql
INSERT INTO lessons (unit_id, lesson_number, title, content_type, content, video_url, sort_order)
VALUES (1, '1.2', 'Video Title', 'video', '<p>Description</p>', 'https://youtube.com/embed/VIDEO_ID', 2);
```

## Troubleshooting

### Database Connection Error
✓ Check `config/database.php` credentials
✓ Verify database exists in cPanel
✓ Test database user permissions

### Can't Login
✓ Clear browser cache/cookies
✓ Check user exists in database
✓ Verify `is_active = 1`
✓ Check session in `config/config.php`

### Page Not Found
✓ Verify file uploaded correctly
✓ Check file permissions (644)
✓ Check path in browser

### Can't Upload Files
✓ Check `uploads/` folder exists
✓ Set permissions to 755
✓ Check PHP upload_max_filesize

### Session Expires Too Fast
Edit `config/config.php`:
```php
define('SESSION_LIFETIME', 7200); // 2 hours
```

## Security Checklist
- [ ] SSL/HTTPS enabled
- [ ] Default passwords changed
- [ ] Database credentials updated
- [ ] Error display disabled (production)
- [ ] File permissions set correctly
- [ ] Backups scheduled

## Key Files to Edit

### Add Course Content
- Via phpMyAdmin → `units` and `lessons` tables

### Change Settings
- `config/config.php` - App settings
- `config/database.php` - DB credentials

### Customize Styling
- `assets/css/style.css` - Main design
- `assets/css/content.css` - Content styles

### Modify Functionality
- `includes/functions.php` - Helper functions
- `includes/auth.php` - Authentication
- `api/*.php` - API endpoints

## Backup Commands

### Database (phpMyAdmin)
1. Select database
2. Export → Go
3. Save .sql file

### Files (cPanel)
1. File Manager
2. Compress folder
3. Download .zip

## Support Files
- `README.md` - Overview
- `SETUP_GUIDE.md` - Detailed setup
- `PROJECT_STRUCTURE.md` - Technical docs
- `DEPLOYMENT_CHECKLIST.md` - Deployment guide

---

**Keep this file handy for quick reference!** 📌
