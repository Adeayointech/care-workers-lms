# Care Workers LMS - Project Structure

## 📁 Directory Overview

```
care-workers-lms/
│
├── 📄 index.php                 # Landing page (redirects to login/dashboard)
├── 📄 login.php                 # Login page
├── 📄 logout.php                # Logout handler
├── 📄 README.md                 # Project overview
├── 📄 SETUP_GUIDE.md            # Detailed setup instructions
│
├── 📁 config/                   # Configuration files
│   ├── database.php             # Database credentials (UPDATE THIS)
│   └── config.php               # Application settings
│
├── 📁 database/                 # Database schema and sample data
│   ├── schema.sql               # Database structure (IMPORT FIRST)
│   └── sample_data.sql          # Test data (optional)
│
├── 📁 includes/                 # Core PHP functions
│   ├── db.php                   # Database connection class
│   ├── auth.php                 # Authentication functions
│   └── functions.php            # Helper functions
│
├── 📁 assets/                   # Frontend resources
│   ├── css/
│   │   ├── style.css            # Main stylesheet
│   │   └── login.css            # Login page styles
│   ├── js/
│   │   └── main.js              # JavaScript functionality
│   └── images/                  # Images (logo, icons, etc.)
│
├── 📁 learner/                  # Learner-facing pages
│   ├── dashboard.php            # Learner dashboard with navigation
│   ├── course.php               # Course overview (future)
│   └── lesson.php               # Individual lesson view (future)
│
├── 📁 assessor/                 # Assessor-facing pages
│   ├── dashboard.php            # Assessor dashboard
│   ├── learners.php             # Learner management (future)
│   ├── submissions.php          # Review submissions (future)
│   └── feedback.php             # Provide feedback (future)
│
├── 📁 api/                      # AJAX API endpoints
│   ├── get_lesson.php           # Fetch lesson content
│   ├── update_progress.php      # Update learner progress
│   ├── submit_quiz.php          # Submit quiz answers
│   └── submit_assignment.php    # Submit assignment
│
└── 📁 uploads/                  # User file uploads
    └── .htaccess                # Security (deny direct access)
```

## 🗄️ Database Structure

### Main Tables

**users**
- User accounts (learners, assessors, admins)
- Authentication credentials
- Role-based access control

**courses**
- Course information
- Course title and description

**units**
- 10 units per course
- Unit titles and descriptions
- Sorting order

**lessons**
- Lesson content (text, video, quiz, assignment)
- Belongs to a unit
- Content type and content

**enrollments**
- Links learners to courses
- Assigns assessors to learners
- Enrollment status tracking

**progress**
- Tracks lesson completion
- Status: not_started, in_progress, completed
- Timestamps for tracking

**submissions**
- Quiz and assignment submissions
- File uploads
- Scoring and status

**feedback**
- Assessor feedback on submissions
- Links to submissions

**audit_log**
- Activity tracking
- Compliance and troubleshooting

## 🎨 Design System

### Color Palette

- **Primary:** `#5B8C85` (Calm teal-green)
- **Success:** `#6EAA78` (Gentle green)
- **Warning:** `#E8A566` (Soft orange)
- **Danger:** `#D17B7B` (Muted red)
- **Info:** `#6B9BD1` (Soft blue)

### Layout

- **Left Sidebar:** 280px fixed width
- **Main Content:** Flexible remaining space
- **Header:** 64px height
- **Border Radius:** 8px for cards/buttons

### Typography

- **Font Family:** System fonts (native look & feel)
- **Base Size:** 16px
- **Line Height:** 1.6

## 🔐 Security Features

- Password hashing (bcrypt)
- CSRF protection tokens
- Role-based access control
- SQL injection prevention (prepared statements)
- XSS prevention (input sanitization)
- Secure file upload validation
- Session timeout
- Audit logging

## 🚀 Key Features Implemented

### For Learners:
✅ Dashboard with course overview
✅ Expandable unit navigation (left panel)
✅ Lesson content viewing (right panel)
✅ Progress tracking
✅ Quiz submission
✅ Assignment submission with file upload
✅ Progress indicators

### For Assessors:
✅ Dashboard with learner overview
✅ Pending submission notifications
✅ Learner progress monitoring
✅ Activity tracking
✅ Statistics overview

### Technical:
✅ AJAX-based lesson loading (no page refresh)
✅ Responsive design
✅ Clean separation of concerns
✅ cPanel-compatible
✅ No external dependencies
✅ RESTful API structure

## 📝 Next Steps for Enhancement

### Phase 2 (Future):
- Email notifications
- Certificate generation
- Advanced reporting
- Content management UI (admin panel)
- Bulk user import
- Export reports to PDF
- Discussion forums
- Calendar/deadlines

### Phase 3 (Future):
- Multi-course support
- Custom branding per organization
- API for third-party integrations
- Mobile app (optional)

## 🛠️ Maintenance

### Regular Tasks:
- Database backups (weekly)
- Update user passwords
- Review audit logs
- Monitor disk space (uploads)
- Check PHP/MySQL versions

### Updating Content:
- Edit lessons in database
- Add new units/lessons
- Update quiz questions
- Modify course structure

## 📞 Support

For setup help, see `SETUP_GUIDE.md`
For project overview, see `README.md`

---

**Built with:** PHP 8+, MySQL, HTML5, CSS3, Vanilla JavaScript  
**Hosting:** cPanel-compatible  
**Status:** Production-ready MVP
