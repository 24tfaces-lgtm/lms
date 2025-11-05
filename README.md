# LMS PHP Prototype (Role-based Routing)

Minimal working prototype for an LMS with roles (Operator, HR, Trainer, Admin),
a login screen, and protected sections. No database; sessions only.

## Requirements
- PHP 8.1+
- Any web server (Apache/Nginx) or PHP built-in server

## Quick start (built-in server)
```bash
php -S localhost:8080 -t public
```
Then open http://localhost:8080/login

## Roles & default landing
- Operator → /courses
- HR → /vacations
- Trainer → /courses
- Admin → /admin

## Credentials (Demo)
Use any email. Pick a role in the dropdown. Password is ignored.

## Structure
- public/index.php — single-file router + views
- public/assets/style.css — basic styles
- public/assets/app.js — demo data & client interactivity
- public/.htaccess — optional rewrite to index.php (for Apache)
