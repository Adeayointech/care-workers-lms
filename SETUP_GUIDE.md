# 🚀 Care Workers LMS - Complete Setup Guide

## Quick Start (5 Steps)

### Step 1: Upload Files to cPanel
1. Log into your cPanel hosting account
2. Open **File Manager**
3. Navigate to `public_html` (or `public_html/lms` for subdirectory)
4. Upload all files maintaining the folder structure

### Step 2: Create MySQL Database
1. In cPanel, go to **MySQL Databases**
2. Create a new database (e.g., `your_username_lms`)
3. Create a database user
4. Add the user to the database with **ALL PRIVILEGES**
5. **Write down:**
   - Database name
   - Database username
   - Database password
   - Host (usually `localhost`)

### Step 3: Import Database Schema
1. In cPanel, open **phpMyAdmin**
2. Select your newly created database
3. Click the **Import** tab
4. Choose `database/schema.sql` and click **Go**
5. Import `database/sample_data.sql` (optional, for testing)

### Step 4: Configure Database Connection
1. Edit `config/database.php`
2. Update these lines with your details:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_username_lms');        // Your database name
define('DB_USER', 'your_username_dbuser');     // Your database user
define('DB_PASS', 'your_secure_password');     // Your database password
```
3. Save the file

### Step 5: Test & Login
1. Visit your website: `https://yourdomain.com/lms/`
2. You'll be redirected to the login page

**Test Accounts:**
- **Learner:** learner@example.com / password123
- **Assessor:** assessor@example.com / password123

**IMPORTANT:** Change these passwords immediately after first login!

---

## Detailed Configuration

### Application Settings (config/config.php)

Update these settings in `config/config.php`:

```php
// Your actual website URL
define('APP_URL', 'https://yourdomain.com/lms/');

// Session timeout (in seconds)
define('SESSION_LIFETIME', 3600); // 1 hour

// File upload settings
define('UPLOAD_MAX_SIZE', 10485760); // 10MB

// For production, disable error display:
ini_set('display_errors', '0');
```

### Security Checklist

✅ **Before Going Live:**

1. **Change all default passwords** in the database
2. **Enable HTTPS** (SSL certificate) - usually free with cPanel
3. **Set proper file permissions:**
   - Files: `644`
   - Folders: `755`
   - `uploads/` folder: `755` (writable)
4. **Disable error display** in production:
   ```php
   ini_set('display_errors', '0');
   ```
5. **Create regular database backups** (cPanel Backup Wizard)

### File Permissions

Set these permissions in cPanel File Manager:

| Path | Permission | Reason |
|------|-----------|--------|
| `uploads/` | 755 | Allow file uploads |
| `config/database.php` | 644 | Protect database credentials |
| All `.php` files | 644 | Secure PHP files |
| All folders | 755 | Standard folder access |

---

## Creating Your First Admin User

After importing `sample_data.sql`, you have test accounts. To create a real admin:

### Option 1: Using phpMyAdmin

1. Go to phpMyAdmin
2. Select your database
3. Click on the `users` table
4. Click **Insert** tab
5. Fill in:
   - `email`: your email
   - `password_hash`: Use this PHP code to generate:
   ```php
   <?php echo password_hash('YourSecurePassword123', PASSWORD_DEFAULT); ?>
   ```
   - `first_name`: Your first name
   - `last_name`: Your last name
   - `role`: `admin`
   - `is_active`: `1`
6. Click **Go**

### Option 2: Change existing test account

1. Go to phpMyAdmin
2. Find `users` table
3. Edit the row with email `admin@example.com`
4. Change the email to yours
5. Generate a new password hash (see above)
6. Update `password_hash` field

---

## Adding Real Course Content

### Creating Units

1. Go to phpMyAdmin
2. Open `units` table
3. Insert new rows:
```sql
INSERT INTO units (course_id, unit_number, title, description, sort_order)
VALUES (1, 1, 'Introduction to Care', 'Understanding your role', 1);
```

### Creating Lessons

```sql
INSERT INTO lessons (unit_id, lesson_number, title, content_type, content, sort_order)
VALUES (
    1, 
    '1.1', 
    'Your Role and Responsibilities', 
    'text', 
    '<h2>Lesson Content</h2><p>Your lesson content here...</p>', 
    1
);
```

### Lesson Content Types

- **text**: HTML content for reading
- **video**: Embed YouTube/Vimeo videos
- **quiz**: JSON format for multiple-choice questions
- **assignment**: Instructions for learner submissions
- **download**: Links to downloadable resources

---

## Enrolling Learners

### Step 1: Create User Account

```sql
INSERT INTO users (email, password_hash, first_name, last_name, role, is_active)
VALUES (
    'learner@email.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'John',
    'Doe',
    'learner',
    1
);
```

### Step 2: Enroll in Course

```sql
INSERT INTO enrollments (user_id, course_id, assessor_id, status)
VALUES (
    [learner_user_id],
    1,
    [assessor_user_id],
    'active'
);
```

---

## Troubleshooting

### "Database connection error"
- Check `config/database.php` credentials
- Verify database exists in phpMyAdmin
- Check database user has privileges

### "Access denied"
- Check user role in database
- Verify session is active
- Clear browser cookies and try again

### "Page not found" / 404 errors
- Check `.htaccess` if using custom URLs
- Verify file paths in `config/config.php`
- Check file permissions

### Can't upload files
- Check `uploads/` folder exists
- Verify folder permissions (755)
- Check PHP upload limits in cPanel PHP Settings

### Session timeout too short
- Adjust `SESSION_LIFETIME` in `config/config.php`
- Check PHP session settings in cPanel

---

## PHP Requirements

**Minimum Requirements:**
- PHP 8.0 or higher
- MySQL 5.7 or MariaDB 10.2+
- PDO extension (usually enabled)
- JSON extension (usually enabled)
- File upload enabled

**Check your PHP version** in cPanel > MultiPHP Manager

---

## Backup Strategy

### Automated Backups (Recommended)

1. Go to cPanel > **Backup Wizard**
2. Set up automatic backups
3. Choose backup frequency (daily/weekly)
4. Save backups to remote location

### Manual Backup

**Database:**
1. phpMyAdmin → Export → Go
2. Save `.sql` file

**Files:**
1. File Manager → Compress folder
2. Download `.zip` file

**Schedule:** Backup before major changes and weekly

---

## Support & Next Steps

### Customization Ideas
- Add more courses
- Create custom reports
- Integrate email notifications
- Add certificate generation
- Implement advanced analytics

### Need Help?
- Check the README.md
- Review database schema in `database/schema.sql`
- Examine sample data in `database/sample_data.sql`

---

## Production Checklist

Before launching to real users:

- [ ] SSL certificate installed (HTTPS)
- [ ] Database credentials secured
- [ ] Default passwords changed
- [ ] Error display disabled
- [ ] File permissions set correctly
- [ ] Backups scheduled
- [ ] Test all user roles (learner, assessor)
- [ ] Test lesson navigation
- [ ] Test quiz submission
- [ ] Test assignment upload
- [ ] Mobile responsiveness checked
- [ ] Browser compatibility tested

---

**Your LMS is ready! 🎉**

Start by logging in as an assessor to review the structure, then create your real course content.
