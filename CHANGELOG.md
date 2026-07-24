# Changelog

All notable changes to **Karasuno Project Manager** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.3.0] - 2026-07-24

### Added
- **Full Screen Height Fit**: Added responsive full-viewport height calculation across all views (`flex-1 h-full min-h-0 overflow-y-auto`).
- **URL Hash Deep-Linking**: Support for `#board={id}`, `#task={id}`, `#my-tasks`, and `#settings` with instant task drawer auto-open.
- **Copy Task Link**: Added one-click deep link copying inside the task detail drawer.
- **Shamsi Jalali Dates**: Enforced 100% Persian Shamsi Jalali date formatting via native `Intl.DateTimeFormat('fa-IR-u-ca-persian')`.
- **Live Time Tracking Ticker**: Real-time timer inside task drawer with manual log management.
- **Edit Board Modal**: Ability to modify board titles and descriptions directly from the header.
- **WP User Selector Dropdown**: Rest API fix and UI selector for inviting WordPress users to boards (`/boards/{id}/members`).
- **Unified Portal Header & Version Footer**: Standardized top bar for shortcodes with user profile, auth badge, and `KPM_VERSION` indicator.

### Security & Fixes
- **Strict Authorization Check**: Fixed security flaw in `PermissionService.php` and `WpdbBoardRepository.php` enforcing board membership checks for private board and task endpoints.
- **React Hook Fix**: Fixed React Error #310 in Portal app by ensuring `<Drawer>` component structure is 100% unconditional.

---

## [2.2.8] - 2026-07-24

### Added
- **100% Full Width Layout**: Removed artificial max-width constraints (`max-w-6xl`) across admin and shortcode views.
- **Header Controls Migration**: Consolidated action triggers (`+ Board`, `+ Stage`, `CSV Export`, filters) into the top navigation bar.

---

## [2.2.7] - 2026-07-23

### Added
- **In-App WordPress Authentication**: Dedicated REST endpoints (`/auth/login`, `/auth/logout`) with embedded login prompt card for unauthenticated frontend users.

---

## [2.2.0] - 2026-07-15

### Added
- **Cloud Storage Integration**: Drivers for AWS S3, Cloudflare R2, DigitalOcean Spaces, and Backblaze B2.
- **FluentCRM & FluentForms Integrations**: Automate task creation and contact mapping.
- **Elementor Widgets**: Custom Elementor widgets for Board, Dashboard, and My Tasks views.

---

## [2.0.0] - 2026-06-01

### Added
- **Complete Decoupled OOP Rewrite**: Redesigned backend architecture with PSR-4 autoloading, Repository Pattern, and REST API.
- **Monorepo React Frontend**: Built with React, TailwindCSS, `@dnd-kit`, React Query, and TypeScript.
