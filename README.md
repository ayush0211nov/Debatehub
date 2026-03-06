# DebateHub — Multi-Page PHP Debate Platform

## Setup Instructions

### 1. Requirements
- PHP 7.4+ or PHP 8+
- MySQL 5.7+ / MariaDB 10.3+
- Web server: Apache/Nginx (or PHP built-in server)

### 2. Database Setup
```bash
mysql -u root -p < install.sql
```

### 3. Configure Database
Edit `includes/config.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'debatehub');
define('BASE_URL', 'http://localhost/debatehub');
```

### 4. Run Locally
```bash
cd debatehub
php -S localhost:8000
```
Then visit: http://localhost:8000

### 5. Demo Credentials
| Role      | Email                   | Password  |
|-----------|-------------------------|-----------|
| Admin     | admin@debatehub.com     | password  |
| User      | marcus@example.com      | password  |
| Moderator | mod@debatehub.com       | password  |

---

## Pages

| File                 | Purpose                                          |
|----------------------|--------------------------------------------------|
| `index.php`          | Home page with hero, stats, featured debates     |
| `login.php`          | Login form with CSRF protection                  |
| `register.php`       | Registration with validation                     |
| `logout.php`         | Session destroy + redirect                       |
| `debates.php`        | Browse all debates with filter/search/pagination |
| `debate.php`         | Single debate: view, vote, comment, argue        |
| `create_debate.php`  | Create new debate (requires login)               |
| `leaderboard.php`    | Rankings by points, wins, activity               |
| `profile.php`        | User profile, debate history, follow/unfollow    |
| `admin.php`          | Admin dashboard: approve, close, manage users    |
| `admin_action.php`   | Admin POST action handler                        |
| `notifications.php`  | User notification inbox                          |
| `search.php`         | Full-text debate search                          |
| `404.php`            | Custom 404 page                                  |

## Security Features
- CSRF tokens on all forms
- Prepared statements (PDO) — no SQL injection
- Password hashing (bcrypt)
- Input sanitization / htmlspecialchars
- Role-based access control
- Duplicate vote prevention
