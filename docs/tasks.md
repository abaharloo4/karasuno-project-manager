# Karasuno Project Manager - Tasks Checklist

## Phase 0: Setup & Foundation (فاز ۰ — Setup و زیرساخت پایه)
- [x] Create project directory structure as per ARCHITECTURE.md (`includes/`, `src/`, `frontend/`, `tests/`)
- [x] Configure Composer (PSR-4 autoloading) + `phpcs.xml.dist` + `PHPCompatibilityWP`
- [x] Set up `frontend/` monorepo (pnpm workspaces / Turborepo) with apps: `admin`, `portal` and packages: `ui`, `api-client`, `shared`
- [x] Configure Vite for `admin` and `portal` apps to output `manifest.json`
- [x] Configure Tailwind with custom scope `.karasuno-scope` and base design tokens (colors, Vazirmatn font, RTL support)
- [x] Implement `Plugin.php` (Singleton bootstrap), `Activator.php`, `Deactivator.php`, and `uninstall.php`
- [x] Implement `Migrator.php` + initial migration (basic tables: `boards`, `stages`, `tasks`)
- [x] Set up CI (GitHub Actions) for PHPCS linting, frontend linting/type-checking, and basic tests
- [x] Implement `AssetsLoader.php` to enqueue Vite-built React bundles in `wp-admin`
- [x] Create a placeholder menu page in WP admin mounting `<div id="karasuno-app-root">` and rendering "Hello Karasuno" (smoke test)

## Phase 1: Core MVP (فاز ۱ — هسته‌ی مدیریت بورد، مرحله و تسک)
- [x] Migrate database tables completely: `boards`, `stages`, `tasks`, `labels`, `task_labels`
- [x] Domain Layer implementation: `Board`, `Stage`, `Task` (Models, Repositories, Services)
- [x] REST API Controllers: `BoardsController`, `StagesController`, `TasksController` (CRUD + reordering/moving)
- [x] Initial `PermissionService` (board-level access: Admin/Manager/Member/Viewer)
- [x] Team management: Assign WP users to boards
- [x] Frontend `ui` package: Core components (Button, Modal, Drawer, Dropdown, Avatar, Badge, Input)
- [x] Frontend `api-client` package: React Query hooks for Boards, Stages, Tasks
- [x] Frontend `admin` app: Board listing page, Create/Edit Board interface
- [x] Frontend `portal` app/components: Kanban Board page with drag & drop (dnd-kit), stages CRUD & drag reordering
- [x] Frontend Task Drawer: Title, rich text description (Tiptap), priority, due date, labels, assignees

## Phase 2: Collaboration, Extra Views & Advanced Tasks (فاز ۲ — همکاری، نماهای اضافی و تسک‌های پیشرفته)
- [x] Comments & Mentions: `CommentsController`, `@mention` parsing, activity logging
- [x] Activity Log tracking on task and board levels
- [x] Notification System: `notifications` table, polling/real-time updates, email notifications via `Infrastructure/Mail`
- [ ] Subtasks & Subtask Groups
- [ ] Watchers management (distinct from Assignees)
- [x] Reminder System (WP-Cron integration) & Recurring Tasks
- [x] Table/List View: Custom columns saved in `usermeta`
- [x] Calendar View
- [ ] Task cloning, task/board archiving
- [ ] Advanced combined filters (assignee, priority, label, status, date range)
- [x] Main Dashboard: "My Tasks" page with tabs (Assigned, Mentioned, Today, Overdue)

## Phase 3: Pro Features (فاز ۳ — فیچرهای Pro)
- [x] `LicenseManager`: central feature gating for Pro capabilities
- [x] Custom Fields: `CustomFieldsController`, field types, drag reordering
- [x] Board Folders support
- [x] Time Tracking: live timer, manual logs, reporting, CSV export
- [x] Advanced Reporting & Analytics: Recharts integration (Progress, Workload, Overdue rate)
- [x] Cloud Storage Drivers: `S3`, `R2`, `DigitalOcean`, `Backblaze` drivers implementing `StorageDriverInterface`, config UI
- [x] CSV Import/Export
- [ ] Import from Trello & Asana (file parsing + mapping to database)
- [ ] Task Templates & Stage Templates
- [x] Webhooks: Incoming/Outgoing webhooks with HMAC signatures
- [ ] Public REST API & Automatic OpenAPI documentation

## Phase 4: Frontend Portal, Elementor & Integrations (فاز ۴ — پرتال فرانت، Elementor و اتوماسیون)
- [x] `ShortcodeHandler`: `[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`
- [x] `PortalAssetsLoader`: conditional enqueueing of assets where shortcodes/widgets exist
- [x] Elementor Integration: custom widgets for Board, Dashboard, My Tasks, styling options, Theme Builder compatibility
- [x] Client role: restricted access to a single assigned board in the portal
- [x] FluentCRM Integration: automation triggers and funnel actions
- [x] Fluent Forms Integration: automatic task creation and attachment mapping

## Phase 5: Settings Panel & Migration (فاز ۵ — پنل تنظیمات یکپارچه)
- [x] General Settings: default language, date format, timezone
- [x] ~~License & Features Page~~: **حذف شده** — افزونه بدون لایسنس و به صورت پرمیوم کامل کار می‌کند
- [x] Email Settings: customizable email templates, SMTP configuration
- [x] Storage Settings: cloud provider selection and connection testing
- [x] Webhooks & API Page: API key management, webhook list, REST docs link
- [x] Members & Roles Page: global member management (از کاربران وردپرس)
- [x] ~~Data Migration Page~~: **حذف شده** — بخش Migration از تنظیمات حذف شد
- [x] Shortcode Guide Tab: راهنمای شورت‌کدهای افزونه و ادغام المنتور
- [x] Settings Submenu: تنظیمات به عنوان زیر منوی افزونه در پیشخوان وردپرس

## Phase 6: Polish & Release (فاز ۶ — پالیش، تست نهایی و خروجی کامل)
- [x] Dark Mode support in Admin and Portal (class-based Tailwind dark mode + localStorage persistence)
- [x] Final i18n & RTL translation check (generate `.pot` file, complete English & Persian translations)
- [x] Performance pass: list virtualization (react-virtual), code splitting, bundle size check
- [x] Accessibility pass: color contrast, keyboard focus, ARIA attributes
- [x] Security audit: run WPScan, review GUIDELINES checklist
- [x] E2E Testing: Playwright flows for main board operations
- [x] Documentation: user manuals, developer setup guide, REST API reference
- [x] Release package: readme.txt, changelog, screenshots, plugin zip

## Shortcode Layout, WP Auth & User Access Improvements (بهینه‌سازی لایاوت تمام‌صفحه شورت‌کد، احراز هویت وردپرس و دسترسی کاربران)
- [x] Full screen fixed overlay layout for shortcode portal output (`[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`)
- [x] WordPress Users Integration: ensure all plugin users are directly derived from WP users
- [x] Unified WordPress Login Guard: block unauthenticated users from viewing tasks & present WP login prompt card
- [x] Granular User Access Control: add user access checkbox toggle in plugin settings (Users page) & enforce backend permission checks

## Dedicated Login System, Full User Fetching, Admin Font & Dark/Light Polish (سیستم ورود اختصاصی، دریافت کامل کاربران، فونت پنل و استایل‌های شب/روز)
- [x] Dedicated In-App WP-Integrated Login System: REST endpoints `/auth/login` and `/auth/logout` + embedded portal login form with username/password/remember-me and instant auth
- [x] Complete WP User Query: update `getUsers()` and `getPortalUsers()` with `'number' => 0` to fetch ALL users and admins with WP role badges
- [x] Enforce Vazirmatn & Inter Font in Admin Settings panel (`.karasuno-scope *`)
- [x] Polish Dark/Light mode styles: fix `.dark` class nesting on `.karasuno-scope` and improve input/select contrast

## Fix REST Login 404 & WP Users Response Envelope (رفع خطای 404 لاگین و نمایش کاربران وردپرس)
- [x] Wrap all `SettingsController` responses with `$this->respondSuccess()` envelope for standard `{ success: true, data: [...] }` JSON structure
- [x] Add `data-rest-url` and `data-nonce` attributes to shortcode HTML container in `ShortcodeHandler.php`
- [x] Update `@kpm/api-client` `client.ts` to support plain permalinks (`?rest_route=`) and fallback root data attributes
- [x] Update `portal/src/App.tsx` login/logout handlers to use smart `getRestEndpoint()`

## Complete TaskDrawer Array Hardening (برطرف‌سازی کامل خطای c.map در کشو جزئیات تسک)
- [x] Replace optional chaining `?.map` with explicit `safeCustomFields`, `safeTimeLogs`, and `safeComments` array guards in `TaskDrawer.tsx`
- [x] Bump plugin version to `2.2.6` and sync to active WP plugins directory

## Deep Linking, Shortcode Header & Version Footer (لینک اختصاصی، هدر شورت‌کد و فوتر نمایش نسخه)
- [x] Implement URL Hash Deep-Linking for tasks, boards, my tasks, and settings (`#board=X`, `#task=Y`, `#my-tasks`, `#settings`)
- [x] Add "Copy Task Link" button in `TaskDrawer.tsx`
- [x] Build unified `PortalHeader` top bar in frontend shortcode portal (`portal/src/App.tsx`) with brand logo, nav buttons, user badge & logout
- [x] Inject `KPM_VERSION` into `window.KarasunoConfig.version` and display version footer (`PortalFooter`) in frontend and admin
- [x] Bump version to `2.2.7`, compile frontend (`npm run build`), and sync files to active plugin directory

## 100% Full Width & Universal Header Controls (لایاوت تمام‌عرض ۱۰۰٪ و هدر جامع ریسپانسیو)
- [x] Remove max-width layout limits (`max-w-6xl`, `max-w-5xl`) across all portal and admin views
- [x] Move all action buttons (+ Board, + Folder, + Stage, + Member, CSV Export/Import, View Toggles) into top Header bar
- [x] Make Header bar fully responsive for mobile and desktop screens
- [x] Bump version to `2.2.8`, build frontend, and sync to active WP plugins directory

## 7 Core Fixes (ارتفاع کامل، پاپ‌آپ تسک، تایمر زنده، تاریخچه، تاریخ شمسی، ویرایش بورد و رفع 404 عضو)
- [x] Implement full screen height fit (`flex-1 h-full min-h-0 overflow-y-auto`)
- [x] Task detail popup modal auto-open from deep-link URL hash
- [x] Real-time live ticking timer in `TaskDrawer.tsx`
- [x] Fix task activity history logging & Persian action descriptions
- [x] Enforce 100% Shamsi Jalali dates everywhere using `Intl.DateTimeFormat('fa-IR-u-ca-persian')`
- [x] Add Edit Board modal for changing board title & description
- [x] Fix REST 404 user error on `/boards/{id}/members` and add WP User Selector dropdown
- [x] Bump version to `2.2.9`, build frontend, and sync to active WP plugins directory

## 8 Security Authorization & Portal React Hook Fix (v2.3.0)
- [x] Fix security flaw in `PermissionService.php` & `WpdbBoardRepository.php` where non-member users could access private boards/tasks
- [x] Enforce strict board membership/creator check for every board request
- [x] Fix React Error #310 in Portal app by ensuring `<Drawer>` component structure is 100% unconditional
- [x] Log security vulnerability fix & React error fix in `docs/DEBUG_LOG.md`
- [x] Bump version to `2.3.0`, build frontend (`npm run build`), and sync compiled plugin to `C:\wamp64\www\sms\wp-content\plugins\karasuno-project-manager`

## GitHub Open Source Release Preparation (آماده‌سازی کامل برای انتشار در گیت‌هاب)
- [x] Create root `.gitignore` & sub-package `.gitignore` to strictly exclude all production build files (`assets/dist/`, `dist/`, `build/`), dependencies (`node_modules/`, `vendor/`), `.DS_Store`, and temporary zip archives from GitHub repository
- [x] Create root `LICENSE` file under GNU General Public License v2.0 (GPLv2)
- [x] Create root `CHANGELOG.md` documenting versions from v1.0.0 up to v2.3.0
- [x] Create root `CONTRIBUTING.md` with guidelines for community setup, coding standards (PHPCS/React), and pull request workflows
- [x] Create comprehensive dual-language (English/Persian) root `README.md` showcasing features, architecture, shortcodes (`[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`), Elementor integration, developer build guide, and badges
- [x] Create standard WordPress plugin `readme.txt` in `kpm-plugin/karasuno-project-manager/readme.txt`
- [x] Run full production build (`npm run build`) for React monorepo assets (`@kpm/admin` and `@kpm/portal`)
- [x] Sync compiled plugin codebase from `kpm-plugin/karasuno-project-manager` to `C:\wamp64\www\sms\wp-content\plugins\karasuno-project-manager`
- [x] Add Mandatory Rule 5 to `.agents/AGENTS.md`: Automatic git commit, push, tag release, production ZIP packaging (`scripts/package-release.ps1`), and official GitHub release publishing to `https://github.com/abaharloo4/karasuno-project-manager.git` after every version update









