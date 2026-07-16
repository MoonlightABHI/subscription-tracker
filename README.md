# Subscription Tracker for Hostinger

A simple PHP + MySQL subscription tracker with login authentication, category filtering, renewal dates, dashboard cards, and monthly-spend estimates.

## Features

- Email/password registration and login
- Password hashing with PHP `password_hash`
- CSRF protection on forms
- User-specific subscriptions
- Categories such as AI Tools, Design Software, Productivity, Hosting / Cloud, Streaming, and Other
- Renewal date tracking with due-soon and overdue labels
- Billing cycles: monthly, quarterly, half-yearly, yearly, custom
- Approximate monthly spend calculation
- Search, category, and status filters
- Clean light UI with blue accents

## Folder structure

```text
subscription-tracker-hostinger/
  assets/css/style.css
  assets/js/app.js
  auth.php
  bootstrap.php
  config.example.php
  config.php
  dashboard.php
  database.sql
  footer.php
  header.php
  index.php
  login.php
  logout.php
  register.php
  subscription_delete.php
  subscription_form.php
```

## Local setup

1. Create a MySQL database named `subscription_tracker`.
2. Import `database.sql` into that database.
3. Copy `config.example.php` to `config.php` if needed.
4. Update `config.php` with your database host, name, user, and password.
5. Run with a local PHP server:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000`.

## Hostinger deployment

1. In Hostinger hPanel, create a MySQL database and database user.
2. Open phpMyAdmin and import `database.sql`.
3. Upload all files in this folder to your domain's `public_html` directory.
4. Edit `config.php` using the database name, username, password, and host from hPanel.
5. Visit your domain and register the first account.

## Suggested first subscriptions to add

- Adobe Creative Cloud — Design Software
- LinkedIn — Professional / Career
- ChatGPT Pro — AI Tools
- Perplexity Pro — AI Tools
- Gemini Pro — AI Tools
- Notion — Productivity
- Framer — Development Tools
- Cloud hosting — Hosting / Cloud

## Security notes

- Keep `config.php` private and do not commit it to a public GitHub repository.
- Use HTTPS on your live domain.
- Use a strong password for the database and for app users.
- The included `.htaccess` blocks direct access to config and SQL files when Apache rules are enabled.
