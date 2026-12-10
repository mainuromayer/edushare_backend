# EduShare Backend (Laravel API + Governance Admin Panel)

Backend REST API and Super-Admin Governance & CMS panel for **EduShare — Academic Resource Platform**, built with **Laravel 12**, **MySQL**, **JWT Auth**, **Spatie Permissions**, and **Yajra DataTables**.

---

## Key Features

### 1. Student & Faculty REST API (`/api/*`)
- **JWT Authentication & OTP Flows** (`EduShareAuthController`): Login via university email or student registration ID, student/faculty registration with OTP verification, resend OTP, forgot password / OTP reset, `me`, and `logout`.
- **Workspace Bootstrap & Resource CRUD** (`EduShareWorkspaceController`): Hydrates departments, courses, resources, requests, active permissions, favorites, reviews, notifications, and donations. Faculty can upload materials (with multipart file attachments or preview text), toggle `public` vs `restricted` visibility, and delete resources.
- **Access Governance Workflow**: Students request access to protected materials; faculty approve (single or bulk), set expiry dates, decline with instructor feedback, or revoke active permissions.
- **Engagement & Integrity**: Resource view/download tracking, bookmarks/favorites, 5-star reviews, content reporting, in-app notifications, and voluntary academic support donations.
- **Permission-Aware RAG / AI Study Assistant** (`EduShareAiController`, `EduShareAiService`):
  - Strictly enforces resource access permissions (`public`, faculty owner, or unexpired student grant) before retrieving context.
  - Supports cross-resource or single-resource RAG Q&A (`POST /api/ai/ask`), summarization (`POST /api/ai/summarize`), and MCQ practice quiz generation (`POST /api/ai/quiz`) in both **English** and **Bangla (`bn`)**.
  - Uses **Gemini 2.0 Flash** when `GEMINI_API_KEY` is configured in `.env`, and falls back seamlessly to deterministic grounded RAG synthesis when running offline or without an API key.

### 2. Super-Admin Governance & CMS Panel (`/admin/*`)
- **Analytics Overview**: Dynamic platform KPIs, activity trends, resource breakdown, and department metrics.
- **Governance Modules**: Faculty verification queue, user & role management (RBAC), academic materials moderation, department & course catalog CRUD, reported content moderation, and immutable audit logs.
- **Landing Page CMS**: Dynamic Blade + DataTables + Summernote management for Hero section, Carousel slides, How It Works cards, Page Sections/Banner/Footer, and **FAQ** management exposed publicly via `GET /api/landing-page`.

---

## Tech Stack
- **Framework**: Laravel 12 (`php ^8.2`)
- **Database**: MySQL
- **Authentication**: `php-open-source-saver/jwt-auth` (API) & Laravel Session Auth (Admin Panel)
- **Permissions**: `spatie/laravel-permission`
- **Admin UI**: Blade, Bootstrap 5, Yajra DataTables, Summernote, Dropify, Select2, ApexCharts

---

## Local Setup

1. **Install PHP dependencies**
   ```bash
   composer install
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   ```
   Update `.env` with your MySQL credentials (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and optionally set `GEMINI_API_KEY` for generative Gemini RAG answers.

3. **Run database migrations & seeders**
   ```bash
   php artisan migrate --seed
   ```

4. **Start the development server**
   ```bash
   php artisan serve --port=8000
   ```

---

## API Overview

| Group | Method & Endpoint | Auth | Purpose |
| :--- | :--- | :--- | :--- |
| Public CMS | `GET /api/landing-page` | Public | Hero, courses, public resources, features, FAQ |
| Auth | `POST /api/auth/login`, `register`, `verify-otp`, `resend-otp`, `forgot-password`, `reset-password` | Public | Student & Faculty authentication & OTP |
| Auth Session | `GET /api/auth/me`, `POST /api/auth/logout` | JWT | Current user profile & token invalidation |
| Workspace | `GET /api/workspace` | JWT | Full authenticated student/faculty state |
| Resources | `POST /api/resources`, `PUT/DELETE /api/resources/{id}` | JWT | Faculty upload, visibility/edit, delete |
| Interactions | `POST /api/resources/{id}/view`, `download`, `favorite`, `reviews`, `report` | JWT | Counters, bookmarks, reviews, reports |
| Governance | `POST /api/requests`, `requests/{id}/review`, `requests/bulk-approve`, `permissions/revoke` | JWT | Student access request & faculty approval |
| AI / RAG | `POST /api/ai/ask`, `/api/ai/summarize`, `/api/ai/quiz` | JWT | Permission-gated RAG Q&A, summary, quizzes |
| Donations | `POST /api/donations` | JWT | Voluntary academic fund contributions |

---

## Default Seeded Demo Accounts
- **Admin Panel** (`/login`): `admin@admin.com` / `12345678`
- **Faculty Demo**: `tariqul.islam@university.edu` / `password123`
- **Student Demo**: `farhan.2021.cse@university.edu` (ID `2021-1-60-045`) / `password123`

---

## Companion Repository
- Frontend Client (`React + TypeScript + Vite`): [`edushare_frontend`](https://github.com/mainuromayer/edushare_frontend)
