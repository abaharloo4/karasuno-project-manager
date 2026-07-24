# Karasuno Project Manager (KPM) 🚀

[![Plugin Version](https://img.shields.io/badge/version-2.3.0-blue.svg)](https://github.com/)
[![WordPress Version](https://img.shields.io/badge/wordpress->=6.0-117ac9.svg)](https://wordpress.org/)
[![PHP Version](https://img.shields.io/badge/php->=7.4-777bb4.svg)](https://php.net/)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**Karasuno Project Manager** is a modern, self-hosted, full-featured project and task management plugin for WordPress. Built with a decoupled architecture featuring a robust PHP OOP backend and an ultra-fast React + TypeScript frontend monorepo.

[English Documentation](#english-documentation) | [راهنمای فارسی](#راهنمای-فارسی-persian)

---

## English Documentation

### Key Features 🌟

- **Kanban Board & List Views**: High-performance drag-and-drop Kanban boards using `@dnd-kit` with custom stage reordering, task cards, and list views.
- **Dedicated Frontend Shortcode Portal**: Embed boards, dashboards, and task lists directly into any WordPress page or post using custom shortcodes:
  - `[karasuno_board id="1"]`: Display a full-screen interactive Kanban board.
  - `[karasuno_dashboard]`: Main project overview and activity metrics.
  - `[karasuno_my_tasks]`: Personalized task center with tabs for Assigned, Mentioned, Today, and Overdue tasks.
- **Full WordPress Auth & Security Integration**: Native WordPress user roles and permission control. Users log in directly via WP auth or built-in REST authentication.
- **Elementor Integration**: Dedicated custom Elementor widgets for Board, Dashboard, and My Tasks views.
- **Cloud Storage Drivers**: Support for local storage as well as cloud object storage providers:
  - AWS S3
  - Cloudflare R2
  - DigitalOcean Spaces
  - Backblaze B2
- **Shamsi Jalali Date Support**: Native Persian Shamsi calendar support alongside standard Gregorian dates.
- **Time Tracking**: Built-in live ticking timer, manual time logging, and CSV reporting.
- **Custom Fields**: Dynamic custom fields (Text, Number, Date, Dropdown, Checkbox) for tailored workflows.
- **Integrations**: Direct automation triggers and form mappings for **FluentCRM** and **FluentForms**.
- **Dark & Light Mode**: Native class-based dark mode support with localStorage persistence.
- **Deep Linking**: URL hash deep-linking (`#board=X`, `#task=Y`) for sharing direct links to specific tasks and boards.

---

### Tech Stack 🛠️

- **Backend**: PHP 7.4+ / 8.x, PSR-4 Autoloading, Repository Pattern, REST API, WordPress Plugin APIs.
- **Frontend**: React 18, TypeScript, TailwindCSS (scoped under `.karasuno-scope`), `@tanstack/react-query`, Tiptap (Rich Text), `@dnd-kit`.
- **Build Tools**: Vite, Composer, pnpm/npm workspaces.

---

### Directory Architecture 📂

```
kpm/
├── .github/                     # GitHub Actions CI/CD workflows
├── docs/                        # Architecture, PRD, Roadmap, & Debug logs
├── kpm-plugin/
│   └── karasuno-project-manager/# Main plugin directory
│       ├── includes/            # Bootstrap, Activator, Container
│       ├── src/                 # Domain, Infrastructure, Http REST Controllers
│       ├── frontend/            # React monorepo (admin & portal apps, packages)
│       ├── languages/           # Translation (.pot, .po, .mo) files
│       ├── composer.json        # PHP dependencies
│       └── package.json         # JS monorepo scripts
├── README.md                    # Repository documentation
├── LICENSE                      # GPL-2.0 License
├── CHANGELOG.md                 # Version release history
└── CONTRIBUTING.md              # Open-source contribution guidelines
```

---

### Quick Installation & Usage 📦

1. Download the latest compiled plugin zip from GitHub Releases.
2. Upload and activate the plugin via **WP Admin > Plugins > Add New > Upload Plugin**.
3. Navigate to **Karasuno PM** in your WordPress dashboard menu.
4. Create your first Board, add Stages, and invite team members!

---

### Developer Setup & Build Instructions 💻

1. **Clone Repository**:
   ```bash
   git clone https://github.com/your-org/karasuno-project-manager.git
   cd karasuno-project-manager/kpm-plugin/karasuno-project-manager
   ```

2. **Install PHP Dependencies**:
   ```bash
   composer install
   ```

3. **Install JS Dependencies & Build Frontend**:
   ```bash
   npm install
   npm run build
   ```

---

## راهنمای فارسی (Persian)

### معرف افزونه Karasuno Project Manager 📌

افزونه **Karasuno Project Manager** یک سیستم مدیریت پروژه و تسک حرفه‌ای، مدرن و کاملاً سلف-هاستد (Self-Hosted) برای وردپرس است. این افزونه با استفاده از معماری نوین decoupled (بک‌اند کاملاً شیءگرا با PHP و فرانت‌اند فوق‌العاده سریع با React و TailwindCSS) طراحی شده است.

---

### ویژگی‌های کلیدی ⚡

- **کانبان بورد اختصاصی**: سیستم جابه‌جایی تسک‌ها و ستون‌ها با Drag & Drop پیشرفته و سرعت بالا.
- **پرتال فرانت‌اند با شورت‌کدها**: امکان قرار دادن بورد و تسک‌ها در صفحات دلخواه سایت با شورت‌کدهای اختصاصی:
  - `[karasuno_board id="1"]`: نمایش بورد کانبان کامل در فرانت‌اند.
  - `[karasuno_dashboard]`: داشبورد اصلی مدیریت پروژه‌ها.
  - `[karasuno_my_tasks]`: مرکز تسک‌های من (تسک‌های ارجاع‌شده، ذکر شده، امروز و معوقه).
- **پشتیبانی کامل از تاریخ شمسی**: تقویم و نمایش تاریخ ۱۰۰٪ شمسی جلالی در تمامی بخش‌های مدیریت و پرتال.
- **ویجت‌های اختصاصی المنتور (Elementor)**: سازگاری کامل با المنتور برای طراحی صفحات پرتال.
- **اتصال به ذخیره‌سازی ابری**: پشتیبانی از درایورهای S3، Cloudflare R2، DigitalOcean Spaces و Backblaze B2.
- **ثبت زمان و تایمر زنده (Time Tracking)**: تایمر زنده به همراه امکان ثبت دستی کارکرد و خروجی CSV.
- **فیلدهای اختصاصی (Custom Fields)**: افزودن فیلدهای دلخواه به تسک‌ها (متن، عدد، تاریخ، منوی کشویی و چک‌باکس).
- **اتصال به FluentCRM و FluentForms**: ساخت خودکار تسک از فرم‌ها و اتوماسیون با مشتریان.
- **حالت شب و روز (Dark & Light Mode)**: پشتیبانی کامل از دمی لایت و دارک.

---

### لایسنس و مجوز انتشار ⚖️

این پروژه تحت لایسنس **GNU General Public License v2.0 (GPLv2)** منتشر شده است و استفاده، توسعه و مشارکت در آن آزاد می‌باشد.

---

### پشتیبانی و ارتباط 💬

در صورت مشاهده هرگونه باگ یا پیشنهاد جهت بهبود افزونه، می‌توانید از بخش **Issues** در گیت‌هاب استفاده کنید.
