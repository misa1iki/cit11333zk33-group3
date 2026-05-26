This project is for educational purposes only as part of CIT11333Z Final Project.

student-dashboard/
├── admin/
│   ├── auth.php             # Authentication logic
│   ├── footer.php           # Footer component
│   ├── grades.php           # Grades CRUD page
│   ├── header.php           # Header component
│   ├── index.php            # Admin dashboard
│   ├── logout.php           # Logout handler
│   └── subjects.php         # Subjects CRUD page
│
├── classes/
│   ├── BaseModel.php        # Base model class
│   ├── Database.php         # Database connection class
│   ├── Grade.php            # Grade model
│   ├── QueryBuilder.php     # Query builder class
│   ├── Subject.php          # Subject model
│   └── User.php             # User model
│
├── src/
│   ├── assets/images/
│   │   └── hiro-avatar.png  # Avatar image
│   └── style/
│       ├── admin-styles.css # Admin page styles
│       ├── global.css       # Global styles
│       └── login-styles.css # Login page styles
│
├── .gitignore
├── config.php               # Database configuration
├── index.php                # Login page (entry point)
└── schema.sql               # Database schema
