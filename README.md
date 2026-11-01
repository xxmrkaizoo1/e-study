<div align="center">
  <img src="docs/logo.svg" width="96" alt="E-Belajar logo" />

# eStudy · E-Belajar

**Learn together, grow faster.**
A study platform where students and lecturers share course feeds, chat in real time, keep notes and store files.

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

<img src="docs/screenshots/01-landing.jpg" alt="Landing page" width="900" />
</div>

---

## Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Tech stack](#-tech-stack)
- [Getting started](#-getting-started)
- [Demo accounts](#-demo-accounts)
- [Project structure](#-project-structure)
- [Security notes](#-security-notes)

---

## ✨ Features

| | |
|---|---|
| 🔐 **Accounts & email OTP** | Sign up with email verification (6-digit code), sign in, forgot / reset password by code. Codes are hashed, expire after 10 minutes, allow 5 attempts and have a 60-second resend cooldown. |
| 🎓 **Courses** | Community group classes (Computer, Welding, Electrical, …) with Join / Leave, member lists and "Coming soon" courses. Admins create and edit courses. |
| 📰 **Class board** | Each course has its own feed: posts with up to 10 photos/videos shown as a collage, a full-screen media viewer, likes, comments, share links and a masonry **Media** wall. |
| 💬 **Public chat zone** | Four live chat rooms with who's-online, emoji picker, message history and delete. |
| 📝 **Notes** | Private, colour-coded study notes with live search. |
| 📁 **Files** | Personal file storage with drag & drop and upload progress; downloads are owner-only. |
| ⚙️ **Settings** | Change name and password, see activity stats, pick Light / Dark / System theme. |
| 🌗 **Dark mode** | Whole app, follows the system by default, with a circular reveal animation when switching. |
| 🛡️ **Admin** | Lecturer accounts moderate posts and comments and manage courses. |
| 📱 **Responsive** | Works on phones, tablets and desktops, with smooth page transitions and scroll animations. |

---

## 📸 Screenshots

### Dashboard
<img src="docs/screenshots/04-dashboard.jpg" alt="Dashboard" width="100%" />

### Courses and the class board
| Courses | Course page |
|---|---|
| <img src="docs/screenshots/05-courses.jpg" alt="Courses page" /> | <img src="docs/screenshots/06-course.jpg" alt="Course page with class board" /> |

| Media wall | Media viewer |
|---|---|
| <img src="docs/screenshots/07-media.jpg" alt="Media wall" /> | <img src="docs/screenshots/08-viewer.jpg" alt="Full-screen media viewer" /> |

### Chat and notes
| Public chat zone | My notes |
|---|---|
| <img src="docs/screenshots/09-chat.jpg" alt="Chat room" /> | <img src="docs/screenshots/10-notes.jpg" alt="Notes" /> |

### Sign in and email verification
| Sign in | Email OTP |
|---|---|
| <img src="docs/screenshots/02-signin.jpg" alt="Sign in" /> | <img src="docs/screenshots/03-verify.jpg" alt="Email verification code" /> |

### Dark mode
| Dashboard | Settings |
|---|---|
| <img src="docs/screenshots/11-dark.jpg" alt="Dashboard in dark mode" /> | <img src="docs/screenshots/12-settings.jpg" alt="Settings with theme picker" /> |

### On mobile
<p>
  <img src="docs/screenshots/13-mobile-feed.jpg" alt="Course feed on mobile" width="260" />
  &nbsp;
  <img src="docs/screenshots/14-mobile-chat.jpg" alt="Chat on mobile in dark mode" width="260" />
</p>

---

## 🧰 Tech stack

- **Backend:** plain PHP 8 (no framework), MySQLi with prepared statements, sessions
- **Database:** MySQL 8
- **Frontend:** Tailwind CSS (CDN), vanilla JavaScript, Plus Jakarta Sans
- **Email:** [PHPMailer](https://github.com/PHPMailer/PHPMailer) over SMTP (e.g. Gmail)

---

## 🚀 Getting started

### Requirements
- PHP **8.1+** with the `mysqli`, `fileinfo`, `gd` and `openssl` extensions
- MySQL **8.0.19+**
- [Composer](https://getcomposer.org/)
- A local server such as [Laragon](https://laragon.org/) or XAMPP

### 1. Get the code
```bash
cd C:\laragon\www          # or your server's web root
git clone https://github.com/xxmrkaizoo/estudy.git
cd estudy
composer install
```

### 2. Create the database
```bash
mysql -u root < study.sql   # tables, chat rooms, courses, default admin
mysql -u root < seed.sql    # optional: sample students, posts, chat messages, photos
```
You can also import both files with HeidiSQL or phpMyAdmin. Both are safe to run more than once.

### 3. Check the database login
Edit `config.php` if your MySQL user or password is not `root` with an empty password.

### 4. (Optional) Send real emails
```bash
copy mail_config.example.php mail_config.php
```
Fill in an SMTP account. For Gmail, turn on 2-Step Verification and create an [App Password](https://myaccount.google.com/apppasswords).
Without this, the app runs in **dev mode** and writes every code to `storage/mail.log`.

### 5. Open it
Go to **http://localhost/estudy**

---

## 👤 Demo accounts

After running `seed.sql`:

| Role | Email | Password |
|---|---|---|
| Admin (lecturer) | `admin@estudy.com` | `admin123` |
| Student | `aisyah@estudy.com` | `password123` |
| Student | `hafiz@estudy.com`, `meiling@estudy.com`, `arjun@estudy.com`, `nurul@estudy.com`, `daniel@estudy.com` | `password123` |

> Change the admin password from **Settings** after your first login.

---

## 🗂 Project structure

```text
index.php                 Landing page
signin.php / signup.php   Student auth (+ signinAction.php, signupAction.php)
verify.php                Email OTP verification
forgot.php / reset.php    Password reset by email code
admin.php                 Admin (lecturer) sign in
config.php                Database connection
study.sql                 Database schema
seed.sql                  Sample data
mail_config.example.php   SMTP settings template

content/
  home.php                Dashboard
  courses.php             Course list (+ course_action.php, course_lib.php)
  chat.php                Public chat zone (+ chat_api.php, chat_lib.php)
  notes.php               Personal notes
  files.php               Personal files (+ download.php)
  settings.php            Profile, password, theme
  profile.php             Student profile photo
  messages/
    course.php            Course page and class board
    post_card.php         Post, comment and media rendering
    platform_post.php     Create a post (photos/videos)
    like.php, comment.php, delete_post.php

admin/                    Admin profile
resource/
  ui.php                  Shared layout: theme, dark mode, navbar, icons
  auth.php                Current account and flash messages
  otp.php, mailer.php     Email codes and sending
  feed.js                 Class board interactions
uploads/                  Profile pictures, post media, private files
docs/                     README logo and screenshots
```

---

## 🔒 Security notes

- Passwords are hashed with `password_hash()`. Old plain-text admin passwords are upgraded automatically on login.
- All SQL uses prepared statements, and all output is escaped against XSS.
- Uploads are checked by their real file type (not the extension), limited in size and saved with random names.
- Private files in `uploads/files/` and `storage/` are not reachable from the web (`.htaccess`).
- Sign-up and password reset use one-time email codes with expiry, attempt limits and rate limiting.

---

<div align="center">
Made as a student project for learning PHP, MySQL and web development.
</div>
