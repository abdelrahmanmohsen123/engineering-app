# BuildFlow ERP — Multi-Tenant Engineering Office ERP & CRM

**BuildFlow ERP** is a commercial, Multi-Tenant SaaS ERP & CRM platform designed for engineering offices, contracting companies, interior design studios, finishing firms, and engineering consultancies.

## Monorepo Architecture
- [`backend/`](./backend) — **Laravel 12** REST API, MySQL 8, Laravel Sanctum, Double-Entry Accounting Engine (`DECIMAL(15,2)` + `bcmath`), Multi-Tenant Isolation, 10-Role RBAC, Audit Log, Read-Only AI Assistant, and PHPUnit Feature Tests.
- [`dashboard/`](./dashboard) — **Vue.js 3 + TypeScript + Tailwind CSS v4** Admin Dashboard (Arabic RTL / English LTR, Cairo font, Navy/Slate/Warm White/Teal palette, Project Details cost center, Excel-style Worker Timesheet grid, Reports, AI Chat, CMS).
- [`website/`](./website) — **Nuxt 3** Public Company Website (CMS-driven, Before/After portfolio with zero financial leakage, CRM lead capture) + Authenticated Customer Portal.
- [`mobile/`](./mobile) — **Flutter** Mobile Application (Role-based views, Site Engineer quick actions, Offline Draft Queue with idempotency keys).
- [`docs/`](./docs) — Full system documentation:
  - [SYSTEM_ANALYSIS.md](./docs/SYSTEM_ANALYSIS.md)
  - [DATABASE_ERD.md](./docs/DATABASE_ERD.md)
  - [IMPLEMENTATION_PLAN.md](./docs/IMPLEMENTATION_PLAN.md)
  - [ACCOUNTING_RULES.md](./docs/ACCOUNTING_RULES.md)
  - [API_DOCUMENTATION.md](./docs/API_DOCUMENTATION.md)
  - [TEST_PLAN.md](./docs/TEST_PLAN.md)
  - [DEMO_ACCOUNTS.md](./docs/DEMO_ACCOUNTS.md)
  - [IMPLEMENTATION_STATUS.md](./docs/IMPLEMENTATION_STATUS.md)
- [`deployment/`](./deployment) — `docker-compose.yml` and [VPS_DEPLOYMENT.md](./deployment/VPS_DEPLOYMENT.md).

## Quick Local Startup

### 1. Backend (Laravel 12 + MySQL)
```bash
cd backend
php artisan migrate:fresh --seed
php artisan serve --port=8000
```

### 2. Admin Dashboard (Vue 3 + TypeScript)
```bash
cd dashboard
npm install
npm run dev
# Opens at http://localhost:5173
```

### 3. Public Website & Customer Portal (Nuxt 3)
```bash
cd website
npm install
npm run dev
# Opens at http://localhost:3000 (Website) and http://localhost:3000/portal (Customer Portal)
```

### 4. Mobile App (Flutter)
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

## Demo Login Credentials
See [`docs/DEMO_ACCOUNTS.md`](./docs/DEMO_ACCOUNTS.md) for all 10 role accounts (e.g., `owner@arkan.eg` / `Demo@12345`).
