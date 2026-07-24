# پرامپت جامع بازنویسی افزونه «Karasuno Project Manager» (نسخه کامل: رایگان + پرو)

> این سند یک بریف/پرامپت مهندسی کامل است که می‌توانی مستقیماً به یک دستیار کدنویسی (Claude Code، Cursor و…) بدهی تا پروژه را از صفر با معماری جدید پیاده‌سازی کند. هدف: بازنویسی کامل تجربه‌ی کاربری (فرانت‌اند کاربران + پنل ادمین) با **React + Tailwind CSS**، در حالی که هسته همچنان یک **افزونه‌ی وردپرس** باقی می‌ماند.

---

## ۱. خلاصه‌ی پروژه

افزونه‌ی فعلی «Karasuno Project Manager» (به‌همراه ادان «Pro») یک ابزار مدیریت پروژه/تسک شبیه Trello/ClickUp است که به‌صورت افزونه‌ی وردپرس ساخته شده (بک‌اند PHP روی فریم‌ورک داخلی WPFluent، فرانت قدیمی با Vue/jQuery). هدف پروژه‌ی جدید:

- **حفظ پلتفرم وردپرس** به‌عنوان بک‌اند (دیتابیس، احراز هویت، هوک‌ها، REST API، لایسنس، اینتگریشن با FluentCRM/Fluent Forms).
- **بازنویسی کامل رابط کاربری** (هم پنل ادمین وردپرس و هم پرتال/داشبورد کاربران/تیم) با **React (با TypeScript)** و **Tailwind CSS**.
- ادغام تمام قابلیت‌های نسخه‌ی **رایگان + Pro** در یک محصول واحد و یکپارچه (بدون جداسازی افزونه‌ی جدا برای Pro؛ می‌تواند به‌صورت feature flag/لایسنس مدیریت شود).
- مدل سازمانی: **تک‌سازمانی (Single-tenant)** — دقیقاً مانند نسخه‌ی فعلی؛ یک نصب وردپرس = یک تیم/شرکت با چند کاربر و نقش‌های مختلف. نیازی به معماری چندمستأجری (Multi-tenant SaaS) نیست.

نام محصول نهایی: **Karasuno Project Manager** (یکپارچه، بدون پسوند Pro جدا؛ فیچرهای پرو داخل همان محصول با کنترل لایسنس/فلگ).

---

## ۲. استک فنی پیشنهادی

### بک‌اند (حفظ می‌شود، ولی باید ریفکتور/تمیز شود)
- PHP 7.4+ / 8.x سازگار، پلاگین بوت‌استرپ‌شده روی فریم‌ورک داخلی موجود (WPFluent) یا در صورت تمایل، ساده‌سازی و حذف وابستگی‌های اضافی فریم‌ورک.
- دیتابیس: جداول اختصاصی وردپرس (`wp_kpm_*`) دقیقاً مطابق ساختار فعلی (boards, stages, tasks, labels, comments, attachments, activities, notifications, custom_fields, folders, time_tracks, webhooks, teams, task_meta, board_terms و…).
- REST API: یک namespace اختصاصی مثل `karasuno/v1` که تمام عملیات CRUD را با `WP_REST_Controller` یا معادل، ارائه دهد (JSON، احراز هویت با نانس/کوکی وردپرس + پشتیبانی از Application Passwords برای دسترسی خارجی/موبایل).
- WebSocket/Realtime (اختیاری ولی توصیه‌شده): برای نوتیفیکیشن آنی و آپدیت لحظه‌ای کانبان (مثلاً از طریق Pusher/Ably یا polling هوشمند اگر امکان WebSocket روی هاست نیست).

### فرانت‌اند (بازنویسی کامل)
- **React 18+ با TypeScript**
- **Tailwind CSS 3+** برای تمام استایل‌ها (بدون CSS جداگانه/SCSS legacy)، همراه با یک **Design System** ثابت (رنگ‌ها، تایپوگرافی، spacing، دارک‌مود) به‌صورت توکن‌های Tailwind config
- Build tool: **Vite** (خروجی به‌صورت اسکریپت/استایل کامپایل‌شده و enqueue شده در وردپرس)
- State/Data fetching: **TanStack Query (React Query)** برای کش و همگام‌سازی با REST API + **Zustand** یا Redux Toolkit برای state سبک UI (فیلترها، مودال‌ها، تنظیمات نما)
- Drag & Drop: **dnd-kit** برای کانبان، ری‌اوردر مرحله‌ها، ساب‌تسک‌ها
- فرم‌ها: **React Hook Form + Zod** برای اعتبارسنجی
- ادیتور متن غنی (توضیحات تسک/کامنت): **Tiptap** یا مشابه
- تقویم/Calendar view: **FullCalendar React** یا کامپوننت سفارشی
- نمودار/گزارش‌ها: **Recharts**
- i18n: **react-i18next**، پشتیبانی کامل از فارسی (RTL) و انگلیسی از ابتدا
- دو اپ مجزای React در یک مونوریپو:
  1. `admin-app/` → داخل پنل مدیریت وردپرس (صفحه‌ی افزونه در `wp-admin`)
  2. `portal-app/` → پرتال فرانت‌اند کاربران/تیم (همان چیزی که با شورت‌کد در صفحات سایت نمایش داده می‌شود و داشبورد اصلی کاربران است)
  - کامپوننت‌های مشترک (Kanban, TaskDrawer, Sidebar, Design System) در یک پکیج مشترک `packages/ui` به اشتراک گذاشته شوند (ساختار مونوریپو با pnpm workspaces یا Turborepo).

---

## ۳. معماری کلی

```
karasuno-project-manager/               ← ریشه‌ی افزونه‌ی وردپرس
├── karasuno-project-manager.php        ← فایل اصلی افزونه
├── app/                                ← بک‌اند PHP (Controllers, Models, Services, REST routes)
├── database/                           ← Migrations, Seeders
├── config/
├── frontend/                           ← مونوریپو React
│   ├── packages/
│   │   ├── ui/                         ← کامپوننت‌های مشترک Tailwind (Button, Modal, Kanban, TaskCard, ...)
│   │   ├── api-client/                 ← لایه‌ی تایپ‌شده برای تماس با REST API (typed fetch hooks)
│   │   └── shared/                     ← types, utils, hooks مشترک
│   ├── apps/
│   │   ├── admin/                      ← اپ ادمین پنل (وردپرس wp-admin)
│   │   └── portal/                     ← اپ پرتال کاربران/فرانت
│   └── vite.config.ts (per app)
└── dist/                                ← خروجی build شده، enqueue شده توسط PHP
```

- ارتباط فرانت و بک‌اند فقط از طریق REST API (کاملاً decoupled)؛ هیچ رندر سمت سرور برای UI انجام نشود (به‌جز mount کردن یک `<div id="karasuno-root">`).
- احراز هویت: استفاده از session کوکی فعلی وردپرس + REST nonce برای درخواست‌های داخل wp-admin/پرتال؛ برای دسترسی API عمومی/webhook از API Key اختصاصی افزونه استفاده شود (مطابق فیچر فعلی REST API Pro).

---

## ۴. مدل داده (بر اساس ساختار فعلی که باید حفظ/ریفکتور شود)

| موجودیت | فیلدهای کلیدی |
|---|---|
| **Board** (پروژه/بورد) | title, description, type(`to-do`/`roadmap`), currency, background, settings(JSON), folder_id, created_by, archived_at, pinned |
| **Folder** | title, order, boards[] |
| **Stage** (ستون/مرحله) | board_id, title, color, position, is_default, wip_limit |
| **Task** | title, slug, board_id, stage_id, parent_id(برای ساب‌تسک), type, priority(low/medium/high), status, due_at, started_at, reminder_type, remind_at, position, description, crm_contact_id, source, settings(JSON), watchers[], assignees[], labels[], custom_fields[] |
| **SubtaskGroup** | task_id, title, position |
| **Label** | board_id, title, color |
| **Comment** | task_id, user_id, content, is_public, parent_id(reply), mentions[] |
| **Attachment** | task_id/comment_id, file_url, storage_provider(local/S3/R2/DO/Backblaze), size, mime |
| **Activity** | task_id/board_id, user_id, action_type, meta(JSON) — تاریخچه‌ی کامل تغییرات |
| **Notification** | user_id, type, is_read, payload |
| **CustomField (Pro)** | board_id, label, type(text/number/select/multiselect/date/checkbox/url), options[], order |
| **TimeTrack (Pro)** | task_id, user_id, started_at, ended_at, duration, note |
| **Webhook (Pro)** | type(incoming/outgoing), url, secret, events[] |
| **Team/User** | wp_user_id, role(admin/manager/member/viewer/client), boards_access[] |

> این جدول باید مبنای migrationهای دیتابیس (`database/Migrations`) قرار گیرد و کاملاً با نسخه‌ی فعلی سازگار باشد تا امکان مهاجرت داده‌ی کاربران فعلی بدون از‌دست‌رفتن اطلاعات وجود داشته باشد.

---

## ۵. فهرست کامل فیچرها (رایگان + Pro، یکپارچه)

### ۵.۱ مدیریت پروژه و بورد
- ساخت/ویرایش/آرشیو/حذف تعداد نامحدود بورد (پروژه)
- **فولدربندی بوردها** برای سازمان‌دهی بهتر (Pro)
- سفارشی‌سازی پس‌زمینه‌ی بورد (تصویر/رنگ سفارشی)
- **پین کردن بوردهای مهم** برای دسترسی سریع
- نمای لیست بوردها + جستجوی سریع بورد

### ۵.۲ مدیریت تسک
- ایجاد تسک با عنوان، توضیحات (ادیتور غنی)، اولویت (کم/متوسط/زیاد)، تاریخ سررسید، برچسب‌ها
- **ساب‌تسک‌ها و گروه‌بندی ساب‌تسک (Subtask Groups)**
- یادداشت‌های ساده روی ساب‌تسک‌ها
- **Watchers** (ناظرین تسک) جدا از Assignees
- **یادآور (Reminder)** برای تسک و ساب‌تسک
- **تسک‌های تکرارشونده (Recurring Tasks)**
- کلون کردن تسک با قابلیت سفارشی‌سازی
- ایجاد مستقیم تسک از drop/paste تصویر
- اتصال تسک به مخاطب CRM (FluentCRM Contact)
- **کاستوم فیلدها** با انواع مختلف (متن، عدد، select، multiselect، تاریخ، چک‌باکس، URL) قابل ری‌اوردر با درگ
- پیوست فایل/لینک به تسک و کامنت
- **Task Templates** و **Stage Templates**

### ۵.۳ نماهای مختلف کار (Views)
- **کانبان بورد** پویا با درگ‌ودراپ مرحله‌ها و تسک‌ها
- **نمای جدول (Table/List View)** با تنظیمات ستون قابل شخصی‌سازی
- **نمای تقویم (Calendar View)**
- **Roadmap View** (نوع بورد roadmap با idea voting)
- فیلتر تسک‌ها بر اساس مسئول، مهلت، اولویت، برچسب، وضعیت، watcher، مخاطب CRM

### ۵.۴ همکاری تیمی و ارتباطات
- کامنت‌گذاری با ریپلای، منشن کاربران (@mention)
- کامنت public/private (به‌ویژه در Roadmap)
- تاریخچه‌ی فعالیت کامل (Activity Log) روی هر تسک/بورد
- نوتیفیکیشن داخل‌برنامه‌ای (Real-time) + ایمیل
- تب‌های «Assigned» و «Mentioned» در بخش «My Tasks»
- سایدبار نوتیفیکیشن با فیلتر Mentioned/Assigned

### ۵.۵ زمان‌بندی و گزارش‌گیری (Pro)
- **Time Tracking** پیشرفته (شروع/توقف تایمر، ثبت دستی، انتخاب بازه‌ی تاریخ)
- گزارش‌های تفصیلی زمان صرف‌شده به تفکیک کاربر/بورد/تسک
- **Advanced Reporting & Analytics**: نمودار پیشرفت، بار کاری اعضا، تسک‌های سررسیدگذشته، عملکرد تیم

### ۵.۶ اتوماسیون و یکپارچه‌سازی
- **Webhookهای ورودی/خروجی** با قالب داده و کلید پیام قابل تنظیم
- **REST API عمومی مستندسازی‌شده** برای اتصال ابزارهای بیرونی
- یکپارچگی با **FluentCRM** (تریگر برای بورد/تسک جدید، تغییر مرحله)
- یکپارچگی با **Fluent Forms** (ساخت خودکار تسک از ثبت فرم، با mapping پیوست‌ها)
- **Import از Trello و Asana**
- **Import/Export با CSV**

### ۵.۷ ذخیره‌سازی فایل (Pro)
- اتصال به فضای ابری خارجی: **Amazon S3، Cloudflare R2، DigitalOcean Spaces، Backblaze B2**
- مدیریت پیوست‌ها با انتخاب provider در تنظیمات

### ۵.۸ پرتال فرانت‌اند (Frontend Portal)
- نمایش بورد/داشبورد در فرانت سایت با **شورت‌کد** (تک‌بورد یا داشبورد کامل)
- امکان ایجاد تسک از پرتال فرانت (نمای لیست/کانبان محدودشده برای مشتریان/کاربران خارجی)

### ۵.۹ مدیریت اعضا، نقش‌ها و امنیت
- افزودن عضو، دعوت با ایمیل، مدیریت نقش (Admin/Manager/Member/Viewer/Client)
- کنترل دسترسی در سطح بورد (Board-level permission)
- امنیت دعوت اعضا (رفع مشکلات امنیتی نسخه‌ی قبلی)

### ۵.۱۰ داشبورد اصلی
- نمای کلی روی همه‌ی بوردها، جستجوی سراسری با نتایج بیشتر (Load More)
- بخش «تسک‌های من»: امروز، سررسیدگذشته، اولویت بالا، تب‌های سفارشی‌شده
- دسترسی سریع به بوردهای اخیر/پین‌شده

---

## ۶. الزامات UI/UX

- طراحی مدرن، مینیمال و «Clean SaaS-style» با Tailwind (نه ظاهر پیش‌فرض وردپرس)
- **پشتیبانی کامل RTL و فارسی** به‌عنوان زبان پیش‌فرض (فونت فارسی مناسب مثل Vazirmatn) + انگلیسی
- **دارک‌مود** کامل در هر دو اپ (ادمین و پرتال)
- طراحی کاملاً **ریسپانسیو** (دسکتاپ/تبلت/موبایل)، به‌ویژه کانبان با اسکرول افقی روان در موبایل
- Design tokens یکپارچه بین دو اپ (رنگ برند، حالت‌های hover/focus/disabled، انیمیشن‌های ریز برای drag&drop)
- Accessibility پایه (کنتراست رنگ، فوکوس کیبورد، ARIA روی مودال‌ها و منوها)
- Skeleton loading / optimistic UI هنگام تعامل با کانبان (درگ تسک باید فوری در UI منعکس شود، حتی قبل از پاسخ سرور)

---

## ۷. الزامات غیرعملکردی

- **عملکرد**: بارگذاری تنبل (lazy load) ماژول‌ها/روت‌ها؛ پاژینیشن/virtualization برای لیست‌های بزرگ تسک (react-virtual)
- **امنیت**: sanitize کامل ورودی‌ها در بک‌اند، nonce/CSRF روی همه‌ی درخواست‌های تغییر داده، rate-limit روی REST API عمومی و webhook
- **سازگاری**: WordPress 5.0+، PHP 7.4+‎ ، مرورگرهای مدرن
- **تست**: تست واحد برای هوک‌ها/کامپوننت‌های حیاتی (Vitest + React Testing Library)، تست E2E حداقلی برای فلوی اصلی کانبان (Playwright)
- **مستندسازی**: مستندات REST API (مثل نسخه‌ی فعلی)، README برای توسعه‌دهندگان مونوریپو

---

## ۸. فازبندی پیشنهادی پروژه

1. **فاز ۰ – آماده‌سازی**: راه‌اندازی مونوریپو React+Tailwind، لایه‌ی api-client تایپ‌شده، Design System پایه، ریفکتور/تمیزکاری REST API فعلی وردپرس
2. **فاز ۱ – هسته‌ی رایگان**: بوردها، مراحل (stages)، تسک‌ها، کانبان drag&drop، کامنت، لیبل، اعضا و نقش‌ها، داشبورد اصلی، نوتیفیکیشن ایمیلی
3. **فاز ۲ – نماهای اضافی و همکاری**: نمای جدول، نمای تقویم، Activity log، منشن، watcher، ساب‌تسک/گروه‌بندی، ریمایندر، تسک تکرارشونده
4. **فاز ۳ – فیچرهای Pro**: کاستوم فیلد، فولدر بورد، Time Tracking + گزارش‌ها، Import/Export CSV، Import از Trello/Asana، ذخیره‌سازی ابری، Webhook و REST API عمومی
5. **فاز ۴ – پرتال فرانت + اتوماسیون**: شورت‌کد پرتال، یکپارچگی FluentCRM/Fluent Forms، تمپلیت‌های تسک/مرحله
6. **فاز ۵ – پالیش**: دارک‌مود، i18n کامل، تست‌ها، بهینه‌سازی عملکرد، مستندسازی نهایی، مهاجرت داده از نسخه‌ی قدیم

---

## ۹. خروجی مورد انتظار از دستیار کدنویسی

هنگام اجرای این پرامپت، دستیار باید:
1. ساختار مونوریپو `frontend/` را مطابق بخش ۳ ایجاد کند.
2. Design System پایه (رنگ، تایپوگرافی، کامپوننت‌های اصلی Button/Input/Modal/Drawer/Dropdown) را با Tailwind بسازد.
3. لایه‌ی api-client را بر اساس اندپوینت‌های REST فعلی (یا اندپوینت‌های جدید طبق بخش ۴) پیاده‌سازی کند.
4. صفحه‌ی کانبان (مهم‌ترین صفحه‌ی پروژه) را با drag&drop کامل و تعامل بلادرنگ با API بسازد.
5. برای هر فیچر، ابتدا نوع‌ها (TypeScript types) بر اساس مدل داده‌ی بخش ۴ تعریف شود، سپس UI.
6. به فازبندی بخش ۸ پایبند باشد و در هر فاز، قابل build/تست بودن پروژه را حفظ کند.

---

### یادداشت
این سند بر اساس بررسی کد افزونه‌ی فعلی (نسخه‌ی رایگان v1.86 و پرو v1.86) تهیه شده تا هیچ فیچری در بازنویسی جا نماند. در صورت نیاز می‌توان این فایل را به بخش‌های جداگانه (هر فاز یک فایل) تقسیم کرد تا مصرف توکن در هر session کدنویسی کنترل‌شده‌تر باشد.
