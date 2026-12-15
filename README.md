
# AuthDev

### Secure PHP Authentication System

AuthDev is a PHP-based authentication system designed for secure user registration, login, email verification, password recovery, and account management.

## Features

- Secure Registration & Login
- Email Verification
- Password Reset
- Cloudflare Turnstile CAPTCHA
- Password Hashing
- CSRF Protection
- Rate Limiting
- Session Security
- Role Management
- PostgreSQL Database
- SMTP Email Integration

## Requirements

- PHP 8.2+
- PostgreSQL
- Composer
- Git
- PDO
- PDO PostgreSQL
- cURL
- OpenSSL

## Installation

### 1. Install Requirements (Ubuntu / Debian)

    sudo apt update
    sudo apt install git php php-cli php-pgsql php-curl php-mbstring php-xml composer postgresql -y

### 2. Clone Repository

    git clone https://github.com/resurect63/AuthDev.git
    cd AuthDev

### 3. Install Dependencies

    composer install

### 4. Start PostgreSQL

    sudo systemctl start postgresql
    sudo systemctl enable postgresql

### 5. Create Database

    sudo -u postgres createdb authdev

### 6. Import Database Schema

    sudo -u postgres psql -d authdev -f database/schema.sql
    sudo -u postgres psql -d authdev -f database/tokens.sql
    sudo -u postgres psql -d authdev -f database/rate_limits.sql

### 7. Configure Database

Set your database credentials:

    export DB_HOST=127.0.0.1
    export DB_PORT=5432
    export DB_NAME=authdev
    export DB_USER=YOUR_DATABASE_USER
    export DB_PASSWORD=YOUR_DATABASE_PASSWORD

### 8. Configure Cloudflare Turnstile

Create a widget at:

https://dash.cloudflare.com/

Then configure:

    export TURNSTILE_SITE_KEY=YOUR_SITE_KEY
    export TURNSTILE_SECRET_KEY=YOUR_SECRET_KEY

Never share your Secret Key.

### 9. Configure SMTP

Edit:

    config/mail.php

Add your SMTP host, username, password, sender email and sender name.

SMTP is required for verification and password recovery emails.

### 10. Configure Application URL

For local development:

    export APP_URL=http://127.0.0.1:8091

### 11. Run AuthDev

    php -S 127.0.0.1:8091 -t public

Open:

http://127.0.0.1:8091

## Production Deployment

- Use a Linux VPS.
- Configure PostgreSQL and PHP.
- Set secure environment variables.
- Configure SMTP.
- Configure Turnstile for your real domain.
- Point your web server document root to the public/ directory.
- Enable HTTPS.
- Disable PHP error display.
- Never use PHP's built-in server for production.

## Project Structure

    AuthDev/
    ├── api/
    ├── app/
    ├── config/
    ├── database/
    ├── public/
    ├── bootstrap.php
    ├── composer.json
    └── README.md

## Technologies

- PHP
- PostgreSQL
- Composer
- Cloudflare Turnstile
- PHPMailer

## Security

- Never expose secret keys.
- Never commit database passwords.
- Always use HTTPS in production.
- Keep dependencies updated.
- Use strong database credentials.

## License

Check the repository license before using or redistributing this project.

---

**AuthDev — Secure Authentication Made Simple.**
