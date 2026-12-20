# Community Trust Website

Public website and admin panel for a community (parivar) trust. It is built on a modular Laravel 13 CMS.

The site will offer:
- a member directory with admin-approved profiles and family details
- donations by UPI (one QR for any UPI app, and the UPI ID) or bank transfer, with a payment-screenshot upload, admin verification, emailed PDF receipts and donor stories (photo and a short note) on the home page
- management and committee pages
- Gujarati knowledge pages with PDF downloads
- a photo gallery
- contact and suggestion forms
- advertisement, student corner and donor sections on the home page
- an installable app (PWA) with an offline page (agreed with the client as an addition to the quotation)

> **Status (2026-12-20):** plans revised for quotation v2 and the client's answers to the sign-off questions. Design Option B is final. The existing CMS modules work. The trust-specific modules (Website, Management, Member, Gallery, Donation) are planned, not yet built, and the disabled LaravelPWA module is planned to be fixed and enabled. See [.claude/plans/00-overview.md](.claude/plans/00-overview.md).

## Scope

The source of truth is [docs/Quotation_Community_Trust_Website_v2.pdf](docs/Quotation_Community_Trust_Website_v2.pdf) (v1 is kept for reference). The approved design is **Design Option B**, taken from the "Option B – Modern" page of the design canvas (see [.claude/plans/03-frontend.md](.claude/plans/03-frontend.md)); the PDFs in [docs/](docs/) are the older reference. The PWA is not in the quotation; the client has agreed to add it.

**Public site**
- Responsive custom design with breadcrumbs and a quick-links sidebar.
- Header with contact details, logo and My Account / Log In links. Main menu with Management → Committee → each committee.
- Home page: image slider, important dates, News Bulletin / Circulars (PDF), suggestion form, and separate **Advertisement**, **Student Corner** (students who achieved something, were outstanding, or won a prize at an event, with photo; shown only with a guardian's consent) and **Donors** (donor photo and a few lines about the donation) sections.
- Footer: guide links, knowledge links, office address, social links, live "visitors online" counter.
- Management: past chairmen and board of trustees (photo, name, designation, mobile), any number of committees (each with its own page and menu entry).
- Members: register, verify email, forgot/reset password. **A new member can log in only after an admin approves the registration.** My Account with profile and My Family. **Every change (profile, address, family) shows publicly only after admin approval.** Directory with A–Z / Z–A sort, pagination and profile tabs.
- Donations: the page shows the Trust's UPI QR code (any UPI app, including Google Pay and Paytm, can scan it), UPI ID and bank details. The donor pays in their own app, then submits the amount (admin-set minimum, ₹500 default), the payment date and a screenshot showing the transaction ID. The admin types the UTR from the bank statement when verifying. Every donation is stored; an admin verifies it against the bank statement, and the PDF receipt is emailed after verification. Donors who agree are shown with their photo and story on the home page; an admin can also add a story for a donation received offline. The payment details are pinned in `.env`: if anyone changes them in the admin, the page stops showing them and the admins get an email (also checked every 10 minutes by cron). No payment gateway.
- Knowledge pages (Our History, Naivadya, Mataji Ni Aarti, Dada Ni Aarti) in Gujarati, with a "Download File" PDF. Admins can add more.
- Photo gallery: albums, photo grid, full-screen lightbox.
- Contact Us: form, Google Map, addresses, phone numbers and emails, travel directions, distance table.
- HTTPS, captcha, secure passwords, SEO meta and share images, image compression and caching, daily DB backups.
- PWA: installable on Android and iOS, offline page, fast repeat visits; member and admin pages are never cached on the device.

**Admin panel** (this CMS's own role-based backend)
- Dashboard: approvals, donations, enquiries, registrations.
- Home page content, including advertisements (with start/end dates) and student corner items.
- Management.
- Members: approve, edit, deactivate, family, export to Excel/CSV, import.
- Donations: verification queue (screenshot, duplicate warnings, UTR entered at verification), verify or reject (the admin checks the screenshot against the bank statement offline), donor stories (from website donations or added for offline ones), filters, export, receipt re-send, payment-details integrity status. Payment details (QR images, UPI ID, bank) are edited in Settings.
- Pages (rich text and PDF).
- Gallery: bulk upload, cover, reorder.
- Enquiries.
- Site settings.
- Admin users and roles (Admin, Committee Editor).

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4, [nwidart/laravel-modules](https://github.com/nWidart/laravel-modules) (all code in `Modules/`) |
| Database | MySQL 8 (`utf8mb4`) |
| Public frontend | Blade, Tailwind CSS v4, Alpine.js, built with Vite (planned; see `.claude/plans/03-frontend.md`) |
| Admin panel | The CMS's existing backend theme (Bootstrap/jQuery), with role-based permissions (`Modules/Role`, `Modules/User`) |
| Payments | UPI QR (any UPI app) and bank transfer, verified manually by an admin (no gateway) |
| PWA | Web app manifest and a hand-written service worker (`Modules/LaravelPWA`, planned) |
| Receipts | dompdf (`barryvdh/laravel-dompdf`, installed) |
| Email | SMTP (Amazon SES works through its SMTP interface) |
| Images / Excel | Intervention Image v4, Maatwebsite Excel |
| Tests / style | Pest 4, Laravel Pint |

## Requirements

- PHP 8.4 with `pdo_mysql`, `mbstring`, `gd` or `imagick`, `intl`, `zip`, `fileinfo`, `openssl`, `bcmath`
- MySQL 8
- Composer 2
- A current Node.js LTS release (for Vite)

## Getting started

```bash
composer run setup            # composer install, copy .env, key:generate, migrate, npm install + build
# edit .env: DB_* (MySQL), APP_URL, MAIL_* — then:
php artisan migrate
php artisan module:seed <Module>   # seed a module (see Modules/<Module>/database/seeders)
php artisan storage:link
composer run dev              # php artisan serve + queue:listen + vite
```

The admin panel is at `/backend/login`.

## Common commands

```bash
php artisan test --compact                       # full suite
php artisan test --compact --testsuite=Modules   # module tests only
vendor/bin/pint --dirty --format agent           # required after editing PHP
php artisan module:list
php artisan module:enable <Name> / module:disable <Name>
php artisan module:migrate <Name>
php artisan module:publish <Name>                # module assets -> public/modules/<name>
php artisan route:list --except-vendor
```

## Project layout

```
Modules/            all application code, one folder per module (see table below)
docs/               quotations (v1, v2) and design options (A, B; B approved)
.claude/plans/      implementation plans: overview, foundation, admin, frontend, security/launch; modules/ = one plan per module
.claude/specs/      per-module architecture specs (start at spec-INDEX.md)
resources/          root Vite entries (the planned public frontend's CSS and JS)
CLAUDE.md           architecture and conventions guide for contributors and AI agents
```

## Modules

| Module | State | Purpose in this project |
|---|---|---|
| Core | enabled | Base repositories, cache decorators, backend controller, helpers, code generators |
| Theme | enabled | Admin and frontend layouts |
| User, Role | enabled | Admin users, roles and permissions |
| Customer | enabled | Member login identity (register, verify, reset) |
| Pages | enabled | Home route, knowledge, policy and content pages |
| Banner | enabled | Home slider |
| Block | enabled | Reusable content blocks (welcome message) |
| Contact | enabled | Contact messages and suggestions |
| Mail | enabled | Email templates and mail log |
| Settings | enabled | Admin-editable site settings |
| Dashboard | enabled | Admin landing page |
| Menu, Column | enabled | Admin sidebar and grid column picker |
| Cron | enabled | DB-driven scheduler (backups, queue, housekeeping) |
| Directory | enabled | Country and state lists |
| Language, Attribute, Passport | enabled | Infrastructure (unchanged) |
| ImportReport | enabled | Unrelated to this project; planned to be disabled |
| Blog | disabled | Not used |
| LaravelPWA | disabled | Planned to be fixed and enabled for the PWA ([.claude/plans/modules/laravelpwa.md](.claude/plans/modules/laravelpwa.md)) |
| Website | planned | Site settings, menus, important dates, bulletins, advertisements and student corner, visitors online, SEO |
| Management | planned | Past chairmen, trustees, committees |
| Member | planned | Profiles, family, approvals, directory, My Account |
| Gallery | planned | Albums and photos |
| Donation | planned | UPI/bank donation submissions, admin verification, PDF receipts, donor stories, payment-details integrity check |

## Documentation

- **Plans:** [00-overview](.claude/plans/00-overview.md) (decisions, requirement traceability, phases, open questions) · [01-foundation](.claude/plans/01-foundation.md) · [02-admin](.claude/plans/02-admin.md) · [03-frontend](.claude/plans/03-frontend.md) · [04-security-performance-launch](.claude/plans/04-security-performance-launch.md) · [per-module plans](.claude/plans/modules/00-INDEX.md) (DB, admin, frontend, coding steps and tests for each module)
- **Architecture:** [CLAUDE.md](CLAUDE.md), [.claude/specs/spec-INDEX.md](.claude/specs/spec-INDEX.md)

## Deployment

Private GitHub repository, deployed to **cPanel** hosting (quotation v2). The scheduler is a cPanel cron entry, and queued mail runs through a cron-driven queue worker. The full procedure (CI, deploy steps, scheduler and queue, AutoSSL, email DNS, donation and PWA go-live, backups, rollback) is in [.claude/plans/04-security-performance-launch.md](.claude/plans/04-security-performance-launch.md).

## Ownership

Proprietary. The source code, database and admin access pass to the Trust on final payment. Laravel and third-party packages keep their own licenses.
