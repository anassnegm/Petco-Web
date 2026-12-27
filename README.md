# Petco Web: Multi-Role Pet Care & Clinic Management Platform

Full-stack, role-segregated server-rendered web application built with **PHP 8.2**, **MySQL / MariaDB**, **Bootstrap 5.3**, and **jQuery 3.7** connecting **Pet Owners**, **Clinic Staff**, and **Administrators** across pet profiles, service/product catalogs, appointment scheduling, and verified post-visit reviews.

## Screenshots

| Public Storefront & Services Catalog | Pet Owner Portal Dashboard |
| :---: | :---: |
| ![Petco Web public storefront and services catalog](screenshots/01-public-storefront-catalog.jpg) | ![Petco Web owner portal dashboard](screenshots/02-owner-portal-dashboard.jpg) |
| *Public landing page featuring clinic services, transparent pricing, and quick booking entry.* | *Role-protected Pet Owner dashboard with upcoming appointments and quick actions.* |

| Interactive Pet Profile Cards | Clinic Admin Management Dashboard |
| :---: | :---: |
| ![Petco Web owner pet profiles grid](screenshots/03-owner-pet-profiles.jpg) | ![Petco Web admin clinic dashboard](screenshots/04-admin-clinic-dashboard.jpg) |
| *Pet profile cards with uploaded photos, breed/age metadata, and CRUD management.* | *Administrator overview for managing users, staff assignments, services, products, and appointments.* |

## Tech Stack
- **Backend:** Procedural PHP 8.2 (`mysqli` prepared statements, PHP sessions/cookies, `bcrypt` password hashing via `password_hash` / `password_verify`)
- **Database:** MySQL / MariaDB (`petco_db`, 7-table relational schema: `roles`, `users`, `pets`, `services`, `products`, `appointments`, `reviews`)
- **Frontend:** HTML5, CSS3, Bootstrap 5.3.3, jQuery 3.7.1
- **Local Runtime:** XAMPP (Apache + MariaDB/MySQL)

## Architecture & Key Features
- **3-Tier Role-Based Access Control (RBAC):** Modular `public/`, `owner/`, `staff/`, and `admin/` portals backed by a shared database connector (`config/db.php`) and session role guards (`role_id`: 1 = Admin, 2 = Owner, 3 = Staff).
- **Public Storefront & Owner Portal:** Landing page showcasing active services, featured products, and customer reviews with pet photos; owner registration/login; avatar uploads; interactive 3D flip-card pet CRUD; appointment booking/cancellation; and post-visit 1–5 star reviews.
- **Admin & Staff Dashboards:** Admin analytics, service/product/user CRUD, staff assignment, appointment approval/rescheduling, and an **admin-to-owner appointment change confirmation workflow** (`ADMIN_CHANGE:` notes with owner confirm/decline actions); dedicated staff schedule and visit completion portal.
- **Security Hardening:** Parameterized `mysqli` prepared statements against SQL injection, `bcrypt` password hashing, HTML output escaping, and environment-based database configuration (`config/db.php`).

## Local Setup (XAMPP)
1. Clone this repository into your XAMPP `htdocs/` directory (e.g., `htdocs/petco`).
2. Import [`database/petco_db.sql`](database/petco_db.sql) into MySQL / MariaDB via phpMyAdmin or CLI to create and seed `petco_db`.
3. Configure database credentials via environment variables (see `.env.example`, defaults to local XAMPP `root` with empty password).
4. Start Apache and MySQL in XAMPP and open `http://localhost/petco/public/index.php`.

---
**Author:** Anas Omar Negm, B.Sc. Software Engineering, AASTMT (Expected 2028) · [Portfolio](https://anas-negm.vercel.app)
