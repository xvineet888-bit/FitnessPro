# FitnessPro

FitnessPro is a full-stack fitness management application designed to help users track workouts, monitor nutrition, manage fitness goals, and connect with a fitness community.

## Live Demo

🌐 [Visit FitnessPro](https://fitness-pro-app.infinityfreeapp.com/)

## Features

### Fitness & Workout Management
- Workout Journal
- Exercise Library
- Workout Analytics
- Personal Records
- One-Rep Max Calculator
- Fitness Achievements
- Activity Calendar

### Nutrition & Health
- Nutrition Tracker
- Calorie Calculator
- BMI Calculator
- Weight Tracker
- Water Intake Tracker
- Supplement Tracker
- Sleep Tracker
- Recovery Tracker
- Weight Loss, Weight Gain and Muscle Gain Plans

### Community
- Member Directory
- Community Discussions
- Private Messaging
- Leaderboard
- Progress Photos

### Account Management
- User Registration and Authentication
- Profile Management
- Account Settings
- Admin Dashboard
- User Moderation

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Frontend structure |
| CSS3 | Styling and layout |
| JavaScript | Client-side interactions |
| PHP | Backend development |
| MySQL | Database management |
| Apache | Web server |
| XAMPP | Local development |
| InfinityFree | Production hosting |
| Gemini API | AI nutrition estimation |

## Security Features

- Password hashing
- Prepared SQL statements in hardened components
- CSRF protection
- Role-based access control
- Session security
- Login attempt throttling
- Protected configuration files
- Restricted access to private media
- File upload validation
- Environment-specific database configuration

Security improvements have been implemented, but the application has not undergone a comprehensive independent penetration test.

## Project Structure

```text
FitnessPro/
├── htdocs/
│   ├── images/
│   ├── uploads/
│   ├── index.php
│   ├── config.php
│   ├── dashboard.php
│   ├── admin.php
│   └── style.css
├── fitnesspro-secrets.example.php
├── .gitignore
├── .htaccess
└── README.md
```

## Local Installation

1. Install XAMPP with PHP and MySQL.
2. Clone the repository:

```bash
git clone https://github.com/xvineet888-bit/FitnessPro.git
```

3. Place the project inside the XAMPP `htdocs` directory.
4. Start Apache and MySQL.
5. Create a MySQL database.
6. Copy `fitnesspro-secrets.example.php` to `fitnesspro-secrets.php`.
7. Configure your database credentials.
8. Configure Apache to prevent direct access to private configuration files.
9. Open the application in your browser.

A complete database schema is not currently included in the public repository. A compatible database is required to run all features.

## AI Integration

Gemini-powered nutrition estimation is implemented but currently disabled in production pending API troubleshooting. Manual nutrition tracking remains available.

## Future Improvements

- Restore AI-powered nutrition estimation
- Persistent login rate limiting
- Automated security and integration testing
- Database migration scripts
- Additional performance improvements

## Repository

[FitnessPro on GitHub](https://github.com/xvineet888-bit/FitnessPro)

---

Built with PHP, MySQL, JavaScript and a passion for fitness.