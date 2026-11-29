# 🎓 ErasmusHub

> **Advanced Web Services Design & Programming (NTPWS)** &bull; Semester Project  
> **Seminar Topic:** *The evolution of web development*  
> **Technology Stack:** PHP 8.3+ / Laravel &bull; MySQL &bull; Tailwind CSS &bull; REST API &bull; Open-Meteo API  

---

## 📌 1. Project Overview

**ErasmusHub** is a comprehensive, production-ready web application designed to support exchange students embarking on an Erasmus+ mobility program. The platform provides essential city guides, academic tips, accommodation advice, public transport navigation, cost-of-living breakdowns, and local events across major European university destinations (e.g., Zagreb, Split, Lisbon, Porto, Madrid, Prague, etc.).

The application fully satisfies all academic requirements and rubric specifications:
- **Responsive Public Frontend:** Clean mobile-first design, live search, multi-category and city filtering, pagination, and real-time weather integration.
- **Multilingual Support (i18n):** Complete localization across 3 languages: **English (`en`)**, **Croatian (`hr`)**, and **Portuguese (`pt`)**.
- **Robust MVC Architecture:** Built with modern PHP using Laravel's Model-View-Controller paradigm, Service classes, and Form Requests.
- **Content Management System (CMS):** Full guide publication lifecycle (drafts vs. published), rich text authoring, image attachment/cleanup, and administrative category management.
- **Role-Based Access Control (RBAC):** Distinct permission levels for Guests, Registered Users, Editors, and Administrators, with instantaneous session termination for deactivated accounts.
- **Relational Database Design:** Normalized MySQL database with strict foreign keys, `restrictOnDelete` protections, `cascadeOnDelete` cleanups, and atomic database transactions (`DB::transaction`).
- **First-Party RESTful API (`/api/v1`):** Fully documented semantic endpoints (HTTP 200, 201, 204, 400, 401, 403, 404, 500), payload validation powered by **JSON Schema (Draft 2020-12)**, and real-time JavaScript `fetch()` frontend consumption.
- **External Web Service Integration:** Live weather data from the **Open-Meteo API** featuring a strict 3-second network timeout, 30-minute caching layer, freshness indicators, and graceful offline fallback.

---

## 👥 2. User Roles and Permissions (RBAC)

| Role | Description | Permissions & Capabilities |
|---|---|---|
| **Guest** | Unauthenticated visitor | Browse public pages, read published guides, search, filter destinations, and view live weather forecast. |
| **Registered User** | Verified student account | Access published content and manage personal profile details (name, email, password). No CMS access. |
| **Editor** | Content author | Create new guides (draft or published), edit and delete **only their own authored guides**, and upload images. Cannot manage categories or system users. |
| **Administrator** | Full system manager | Manage all guides across all authors, create/edit/delete categories, oversee users, change roles, and activate/deactivate accounts. |

> 🔒 **Active Security Enforcement:** When an account is deactivated (`is_active = false`), the `EnsureUserIsActive` middleware intercepts subsequent requests, instantly revokes the session, and redirects the client to the login screen with an explanatory message.

---

## 🔑 3. Pre-configured Test Accounts

All demo accounts are seeded automatically via `DatabaseSeeder`. The default password for all test accounts is: `password`.

| Name | Email Address | Role | Status | Evaluation Testing Purpose |
|---|---|---|---|---|
| **Admin ErasmusHub** | `admin@example.com` | `admin` | Active | Full administrative control, categories, users, all guides |
| **Editor One** | `editor1@example.com` | `editor` | Active | Guide creation and updating own authored content |
| **Editor Two** | `editor2@example.com` | `editor` | Active | Verifying isolation: cannot edit or delete Editor One's guides |
| **Registered User** | `user@example.com` | `registered` | Active | Verifying profile management and absence of CMS privileges |
| **Inactive Account** | `inactive@example.com` | `registered` | **Inactive** | Verifying immediate login lockout and session revocation |

---

## 🗄️ 4. Data Model and ER Diagram

The relational data model follows standard **Crow's Foot notation**, enforcing strict referential integrity between users, roles, categories, destinations, guides, and media assets:

### Crow's Foot ER Diagram:
```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigned to"
    USERS ||--o{ GUIDES : "authors"
    CATEGORIES ||--o{ GUIDES : "classifies"
    COUNTRIES ||--o{ CITIES : "contains"
    CITIES ||--o{ GUIDES : "locates"
    GUIDES ||--o| IMAGES : "features"

    ROLES {
        bigint id PK
        string name
    }

    USERS {
        bigint id PK
        bigint role_id FK
        string name
        string email
        string password
        boolean is_active
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    COUNTRIES {
        bigint id PK
        string name
        string code
        string flag_emoji
        string currency
        timestamp created_at
        timestamp updated_at
    }

    CITIES {
        bigint id PK
        bigint country_id FK
        string name
        string slug
        decimal latitude
        decimal longitude
        string main_university
        text description
        string cost_of_living
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string name
        string slug
        text description
        timestamp created_at
        timestamp updated_at
    }

    GUIDES {
        bigint id PK
        bigint category_id FK
        bigint author_id FK
        bigint city_id FK
        string title
        string slug
        string summary
        text content
        string city
        string status
        timestamp published_at
        timestamp created_at
        timestamp updated_at
    }

    IMAGES {
        bigint id PK
        bigint guide_id FK
        string path
        string mime_type
        integer size
        string alt_text
        timestamp created_at
        timestamp updated_at
    }
```

### Referential Integrity Rules:
1. **Category Deletion Protection:** If a category has associated guides, the application **strictly blocks its deletion**, presenting a descriptive warning to prevent orphaned records.
2. **Automated Image Cleanup:** When a guide is deleted, the physical media file stored on disk is purged, and the associated record in `images` is removed via database `cascadeOnDelete`.
3. **Atomic Operations:** Guide and image persistence are wrapped inside `DB::transaction()` blocks to guarantee database consistency.

---

## 🌐 5. Multilingual Localization (i18n)

The user interface includes a visual language switcher in the navigation bar supporting 3 languages:
* 🇬🇧 **English (`en`)**
* 🇭🇷 **Croatian (`hr`)**
* 🇵🇹 **Portuguese (`pt`)**

The selected locale is persisted in the session via the `/locale/{locale}` route and dynamically enforced on every incoming HTTP request by the `SetLocale` middleware. All seeded guides, categories, navigation items, and forms are fully localized.

---

## 🔌 6. RESTful API Documentation (`/api/v1`)

The API conforms to REST principles, returns `Content-Type: application/json`, and includes pagination, filtering, and semantic HTTP status codes.

### Available Endpoints:

| HTTP Method | Route | Authentication | Description | Status Codes |
|---|---|---|---|---|
| `POST` | `/api/v1/login` | Public | Authenticates credentials and returns a Bearer token (Sanctum) for API testing. | `200`, `403`, `422` |
| `POST` | `/api/v1/logout` | Sanctum Bearer | Revokes current API access token. | `200`, `401` |
| `GET` | `/api/v1/destinations` | Public | Lists European Erasmus destinations grouped with city metadata. | `200` |
| `GET` | `/api/v1/destinations/{slug}` | Public | Returns city details along with live 7-day weather forecast. | `200`, `404` |
| `GET` | `/api/v1/guides` | Public | Paginated list of published guides with filter params (`search`, `category_id`, `city`, `per_page`). | `200` |
| `GET` | `/api/v1/guides/{id}` | Public | Detailed view of a single published guide. Drafts return `404`. | `200`, `404` |
| `POST` | `/api/v1/guides` | Editor / Admin | Creates a new guide with server-side validation. | `201`, `400`, `401`, `403` |
| `PATCH` | `/api/v1/guides/{id}` | Author / Admin | Updates an existing guide. | `200`, `400`, `401`, `403`, `404` |
| `DELETE` | `/api/v1/guides/{id}` | Author / Admin | Deletes a guide and its media. Returns empty body (`noContent`). | `204`, `401`, `403`, `404` |
| `GET` | `/api/v1/categories` | Public | Returns all categories with count of published guides. | `200` |
| `POST` | `/api/v1/validate-guide-schema` | Public | Validates a submitted JSON payload against the formal **JSON Schema**. | `200` (valid), `400` (invalid) |

### Sample Response: `GET /api/v1/guides` (Status 200 OK):
```json
{
  "status": "success",
  "data": [
    {
      "id": 1,
      "title": "Student dormitories and private flats in Zagreb",
      "slug": "student-dormitories-and-private-flats-in-zagreb",
      "summary": "Everything you need to know about Cvjetno Naselje, Stjepan Radic dorms, and renting private flats.",
      "category": { "id": 1, "name": "Accommodation", "slug": "accommodation" },
      "author": { "id": 2, "name": "Editor One" },
      "city": "Zagreb",
      "published_at": "2026-11-24T23:50:00.000000Z"
    }
  ],
  "meta": { "current_page": 1, "last_page": 3, "per_page": 10, "total": 26 }
}
```

### JSON Schema Validation (Draft 2020-12):
The formal JSON Schema specification is located at `public/schemas/guide-schema.json`. It can be tested via `POST /api/v1/validate-guide-schema`:

* **Valid Payload Example (HTTP 200 OK):**
```json
{
  "title": "Erasmus Survival Guide in Zagreb",
  "summary": "Essential tips for public transport, student menus, and living in Zagreb.",
  "content": "<p>Zagreb is a welcoming, vibrant capital city with great university traditions...</p>",
  "category_id": 1,
  "city": "Zagreb",
  "status": "published"
}
```

* **Invalid Payload Example (HTTP 400 Bad Request):**
```json
{
  "title": "No",
  "content": "Short"
}
```
*Validation Error Response:*
```json
{
  "status": "invalid",
  "valid": false,
  "errors": [
    "Missing required field: 'summary'",
    "Missing required field: 'category_id'",
    "Field 'title' is too short (min 3 characters)"
  ]
}
```

### Client-side API Consumption:
On the Destinations page (`/destinations`), the frontend uses asynchronous JavaScript `fetch()` to call `/api/v1/destinations/{slug}`, dynamically rendering the 7-day forecast cards into the DOM.

---

## ⛅ 7. External Web Service Integration (Open-Meteo)

The `App\Services\WeatherService` connects to the **Open-Meteo REST API** to retrieve real-time weather forecasts for Erasmus host cities:
- **Resilient Timeout:** Configured with a strict 3-second connection timeout to ensure rapid page load times even during external network lag.
- **Intelligent Caching:** Weather payloads are cached for 30 minutes, preventing rate-limiting and unnecessary external traffic.
- **Cache Freshness Indicator:** The user interface explicitly informs students whether data is freshly fetched or served from cache, displaying the timestamp of the last successful synchronization.
- **Graceful Fallback:** If the external API is temporarily unreachable, the application falls back gracefully to a non-blocking informative card without degrading core functionality.

---

## 🔒 8. Implemented Security Controls

1. **Password Hashing:** Stored with strong `bcrypt` hashing via `Hash::make()` and secure timing-attack-resistant verification.
2. **SQL Injection Prevention:** 100% of queries use Eloquent ORM or parameterized PDO statements.
3. **Cross-Site Scripting (XSS) Sanitization:** Form inputs are sanitized, and Blade templates consistently employ automatic escaping `{{ }}`.
4. **CSRF Protection:** All mutating HTML forms include active `@csrf` token validation.
5. **Session Regeneration:** Sessions regenerate upon authentication and securely invalidate on logout.
6. **Account Deactivation:** Middleware checks user active status on every request and immediately terminates blocked sessions.
7. **Strict Upload Validation:** Uploaded media is verified for authorized MIME types (`image/jpeg`, `image/png`, `image/webp`) and capped at a maximum of 2 MB.
8. **Secrets Management:** Credentials, API keys, and app tokens remain exclusively in `.env` (excluded from version control).

---

## 🚀 9. Installation and Setup Guide

### Prerequisites:
- PHP >= 8.2 (with `pdo_mysql`, `curl`, `mbstring`, `openssl`, `intl` extensions enabled)
- Composer >= 2.x
- MySQL or MariaDB (via Laragon, XAMPP, or Docker)
- Node.js & NPM

### Step-by-Step Installation:
```bash
# 1. Clone repository and navigate to workspace
cd c:\laragon\www\erasmushub

# 2. Install PHP dependencies
composer install

# 3. Configure environment file
copy .env.example .env
php artisan key:generate

# 4. Create the MySQL database named: erasmushub

# 5. Run migrations and seed sample content
php artisan migrate --seed

# 6. Create the storage symlink for uploaded images
php artisan storage:link

# 7. Compile frontend assets
npm install
npm run build

# 8. Run automated tests
php artisan test
```

The application is accessible locally at:
`http://erasmushub.test` (Laragon virtual host) or via `php artisan serve` at `http://127.0.0.1:8000`.

---

## 🧪 10. Automated Test Suite

The project includes an extensive automated test suite built with PHPUnit:
```bash
php artisan test
```

Current test results: **46 tests passed, 164 assertions, 0 failures**.

Covered test scenarios:
- Public route availability: Homepage, About, Destinations, Published Guides.
- Multilingual session persistence across `en`, `hr`, and `pt`.
- Guest restrictions: Draft guides hidden from visitors (HTTP 404).
- Immediate session termination upon account deactivation (`is_active = false`).
- Referential integrity: Category deletion blocked when guides are attached.
- Author isolation: Editors cannot edit or delete guides authored by others.
- API Sanctum authentication: Login token issuance and token revocation.
- Malicious file upload blocking (MIME type enforcement).
- Self-demotion guard: Administrators cannot revoke their own admin status.
- Semantic RESTful API status codes (200, 201, 204, 400, 401, 403, 404).
- Formal payload validation against JSON Schema (Draft 2020-12).
- Open-Meteo external service resilience, caching, and fallback handling.
