# ROADMAP.md — Karasuno Project Manager (Rewrite)

**نسخه سند:** 1.0
**پیش‌نیاز:** `PRD.md`, `ARCHITECTURE.md`, `GUIDELINES.md`
**مخاطب سند:** تیم توسعه، مدیر پروژه، QA

> هر فاز باید در پایان یک **حالت قابل build و قابل دمو** داشته باشد (Definition of Done مشخص در انتهای هر فاز). فازها ترتیبی هستند؛ ورود به فاز بعد بدون تکمیل چک‌لیست فاز قبل مجاز نیست.

---

## فاز ۰ — Setup و زیرساخت پایه (Foundation)

**هدف:** آماده‌سازی اسکلت پروژه، ابزارها و خط لوله‌ی توسعه، بدون هیچ فیچر کاربری.

### وظایف
- ایجاد ساختار پوشه‌بندی مطابق `ARCHITECTURE.md` (`includes/`, `src/`, `frontend/`, `tests/`)
- راه‌اندازی Composer (PSR-4 autoload) + `phpcs.xml.dist` + PHPCompatibilityWP
- راه‌اندازی مونوریپو `frontend/` (pnpm workspaces یا Turborepo) با دو اپ خالی `admin` و `portal` + پکیج `ui`, `api-client`, `shared`
- پیکربندی Vite برای هر دو اپ + خروجی `manifest.json`
- پیکربندی Tailwind با scope اختصاصی `.karasuno-scope` و Design Tokens پایه (رنگ، فونت فارسی/RTL)
- پیاده‌سازی `Plugin.php` (Singleton bootstrap)، `Activator.php`، `Deactivator.php`، `uninstall.php`
- پیاده‌سازی `Migrator.php` + اولین Migration (جداول پایه: `boards`, `stages`, `tasks`)
- راه‌اندازی CI (GitHub Actions): lint PHP (PHPCS)، lint/type-check فرانت، اجرای تست‌های پایه
- راه‌اندازی `AssetsLoader.php` برای enqueue کردن build خروجی React در `wp-admin`
- ایجاد صفحه‌ی خالی منوی افزونه در وردپرس که فقط `<div id="karasuno-app-root">` را mount می‌کند و پیام "Hello Karasuno" از React نمایش می‌دهد (Smoke Test اتصال بک‌اند↔فرانت)

### Definition of Done
- [ ] افزونه فعال می‌شود بدون خطای PHP/JS در کنسول
- [ ] یک روت REST تست (`GET /karasuno/v1/ping`) پاسخ صحیح JSON می‌دهد
- [ ] پیام تست React در صفحه‌ی ادمین رندر می‌شود
- [ ] CI روی هر PR اجرا و پاس می‌شود

---

## فاز ۱ — هسته‌ی مدیریت بورد، مرحله و تسک (Core MVP)

**هدف:** فلوی اصلی کانبان کاملاً کاربردی (معادل حداقلیِ نسخه‌ی رایگان فعلی).

### وظایف بک‌اند
- Migration کامل جداول: `boards`, `stages`, `tasks`, `labels`, `task_labels`
- Domain layer: `Board`, `Stage`, `Task` (Model + Repository + Service)
- REST Controllers: `BoardsController`, `StagesController`, `TasksController` (CRUD کامل + reorder/move)
- `PermissionService` نسخه‌ی اولیه (دسترسی سطح بورد: Admin/Manager/Member/Viewer)
- سیستم اعضا (Team): افزودن عضو به بورد از کاربران موجود وردپرس

### وظایف فرانت‌اند
- پکیج `ui`: کامپوننت‌های پایه (Button, Modal, Drawer, Dropdown, Avatar, Badge, Input)
- پکیج `api-client`: هوک‌های React Query برای Boards/Stages/Tasks
- اپ `admin`: صفحه‌ی لیست بوردها، ایجاد/ویرایش بورد
- اپ `portal`/کامپوننت مشترک: **صفحه‌ی کانبان** با drag & drop کامل (dnd-kit) بین مراحل، ایجاد/ویرایش/حذف مرحله با درگ ری‌اوردر
- **Task Drawer** (پنل جزئیات تسک): عنوان، توضیحات (Rich Text با Tiptap)، اولویت، تاریخ سررسید، لیبل، تخصیص مسئول

### Definition of Done
- [ ] کاربر می‌تواند بورد بسازد، مرحله اضافه کند، تسک بسازد و بین مراحل درگ کند
- [ ] تغییرات بلافاصله (optimistic UI) در UI منعکس و در دیتابیس persist می‌شود
- [ ] دسترسی سطح بورد به‌درستی اعمال می‌شود (Viewer نمی‌تواند تسک جابه‌جا کند)
- [ ] پوشش تست PHPUnit برای Serviceهای Board/Stage/Task

---

## فاز ۲ — همکاری، نماهای اضافی و تسک‌های پیشرفته

**هدف:** تکمیل تجربه‌ی تیمی و نماهای چندگانه (باقی‌مانده‌ی فیچرهای رایگان + شروع Pro سبک).

### وظایف
- **کامنت و منشن**: `CommentsController`، پارس `@mention`، ذخیره در `Activity`
- **Activity Log** کامل روی تسک/بورد
- **نوتیفیکیشن**: جدول `notifications` + polling/real-time (تصمیم فنی: Server-Sent Events یا polling هوشمند هر ۱۵–۳۰ ثانیه در فاز اول، ارتقا به WebSocket در فازهای بعد در صورت نیاز) + ایمیل با `Infrastructure/Mail`
- **ساب‌تسک و گروه‌بندی ساب‌تسک**
- **Watchers** جدا از Assignees
- **Reminder** (زمان‌بندی با WP-Cron) و **Recurring Tasks**
- **نمای جدول (Table View)** با ستون قابل تنظیم (ذخیره‌ی ترجیحات کاربر در `usermeta`)
- **نمای تقویم (Calendar View)**
- کلون تسک، آرشیو تسک/بورد
- فیلتر ترکیبی پیشرفته (مسئول/اولویت/برچسب/وضعیت/بازه‌ی تاریخ)
- داشبورد اصلی: «تسک‌های من» با تب‌های Assigned/Mentioned/Today/Overdue

### Definition of Done
- [ ] کامنت، منشن و نوتیفیکیشن مربوطه end-to-end کار می‌کند
- [ ] هر سه نمای Kanban/Table/Calendar روی یک دیتاست یکسان به‌درستی سینک‌اند
- [ ] Reminder با WP-Cron در زمان صحیح ایمیل/نوتیف ارسال می‌کند (تست‌شده با cron trigger دستی)

---

## فاز ۳ — فیچرهای Pro (زمان‌بندی، کاستوم فیلد، فولدر، ذخیره‌سازی ابری)

**هدف:** پیاده‌سازی کامل قابلیت‌های سطح Pro، پشت `LicenseManager`.

### وظایف
- `LicenseManager`: فعال‌سازی/غیرفعال‌سازی لایسنس، feature-gating مرکزی (نه پخش‌شده در کد)
- **Custom Fields**: `CustomFieldsController` + انواع فیلد + drag reorder
- **Board Folders**
- **Time Tracking**: تایمر زنده + ثبت دستی + گزارش تفصیلی (`TimeTrackingController`) + خروجی CSV گزارش
- **Advanced Reporting & Analytics**: نمودارهای Recharts (پیشرفت، Workload، Overdue rate)
- **ذخیره‌سازی ابری**: پیاده‌سازی `S3StorageDriver`, `R2StorageDriver`, `DigitalOceanStorageDriver`, `BackblazeStorageDriver` پشت `StorageDriverInterface` + UI انتخاب/تنظیم provider
- **Import/Export CSV**
- **Import از Trello و Asana** (پارسر فرمت export هرکدام + mapping به مدل داخلی)
- **Task Templates** و **Stage Templates**
- **Webhook ورودی/خروجی** + امضای HMAC (طبق `GUIDELINES.md`)
- **REST API عمومی + مستندسازی خودکار (OpenAPI)**

### Definition of Done
- [ ] بدون لایسنس فعال، تمام موارد بالا به‌صورت graceful غیرفعال/مخفی هستند (نه کرش یا خطا)
- [ ] Time Tracking و گزارش‌ها روی دیتای واقعی تست‌شده صحیح‌اند
- [ ] حداقل یک اتصال واقعی به S3 (یا سرویس سازگار مثل MinIO در تست) با آپلود/دانلود موفق تست شده
- [ ] Import نمونه فایل واقعی Trello/Asana بدون از‌دست‌رفتن داده انجام می‌شود

---

## فاز ۴ — پرتال فرانت، Elementor و اتوماسیون/یکپارچگی

**هدف:** خروج افزونه از `wp-admin` و اتصال به دنیای بیرون (سایت، CRM، فرم‌ساز).

### وظایف
- `ShortcodeHandler`: `[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`
- `PortalAssetsLoader`: enqueue شرطی فقط در صفحاتی که shortcode/ویجت وجود دارد
- **یکپارچگی Elementor** طبق بخش ۵ `ARCHITECTURE.md`: ویجت‌های Board/Dashboard/MyTasks، تست در Elementor Theme Builder
- نقش **Client** برای پرتال فرانت (دسترسی محدود به یک بورد)
- یکپارچگی **FluentCRM**: تریگرهای اتوماسیون (بورد جدید، تسک جدید، تغییر مرحله) + اکشن "ایجاد تسک"
- یکپارچگی **Fluent Forms**: ایجاد تسک از فرم + mapping پیوست

### Definition of Done
- [ ] بورد از طریق shortcode در یک صفحه‌ی عادی وردپرس درست رندر و تعاملی است
- [ ] ویجت Elementor در صفحه‌ساز و Theme Builder بدون خطای کنسول/تداخل استایل کار می‌کند
- [ ] کاربر Client فقط به بورد تخصیص‌یافته دسترسی دارد (تست امنیتی صریح)
- [ ] یک اتوماسیون FluentCRM و یک mapping Fluent Forms end-to-end تست شده

---

## فاز ۵ — پنل تنظیمات یکپارچه (Settings Panel)

**هدف:** تمرکز تمام تنظیمات پراکنده‌ی فازهای قبل در یک پنل واحد و منسجم در Admin App.

### وظایف
- صفحه‌ی «تنظیمات عمومی»: زبان پیش‌فرض، فرمت تاریخ، منطقه‌ی زمانی نمایش
- صفحه‌ی «لایسنس و فیچرها»: وضعیت لایسنس، فعال/غیرفعال کردن نمایشی فیچرهای Pro
- صفحه‌ی «ایمیل»: قالب‌های ایمیل نوتیفیکیشن (قابل ویرایش)، تنظیم SMTP در صورت نیاز
- صفحه‌ی «ذخیره‌سازی»: انتخاب/تنظیم provider ابری، تست اتصال
- صفحه‌ی «Webhook و API»: مدیریت Webhookهای ورودی/خروجی، تولید/ابطال API Key، مشاهده‌ی مستندات REST
- صفحه‌ی «اعضا و نقش‌ها»: مدیریت سراسری اعضا (نه فقط سطح بورد)
- صفحه‌ی «مهاجرت داده» (اگر کاربر از نسخه‌ی قبلی افزونه آپدیت می‌کند): اجرای اسکریپت migration داده‌ی قدیمی با نوار پیشرفت

### Definition of Done
- [ ] تمام تنظیمات پراکنده‌ی فازهای ۰ تا ۴ اکنون از یک پنل واحد قابل مدیریت‌اند
- [ ] تغییر هر تنظیم بلافاصله در رفتار افزونه منعکس می‌شود (بدون نیاز به cache clear دستی)
- [ ] مهاجرت داده روی یک نصب نمونه‌ی نسخه‌ی قدیمی با موفقیت اجرا و اعتبارسنجی شده

---

## فاز ۶ — پالیش، تست نهایی و خروجی کامل (Release Candidate)

**هدف:** آماده‌سازی نسخه‌ی قابل انتشار.

### وظایف
- **دارک‌مود** کامل در هر دو اپ (Admin + Portal)
- **i18n نهایی**: استخراج کامل رشته‌ها (`.pot`)، تکمیل ترجمه‌ی فارسی/انگلیسی، بازبینی RTL در تمام کامپوننت‌ها
- **Performance pass**: virtualization لیست‌های بزرگ، code-splitting روت‌ها، بررسی حجم باندل نهایی
- **Accessibility pass**: کنتراست رنگ، فوکوس کیبورد، ARIA روی مودال/منو
- **Security audit نهایی**: اجرای WPScan / بازبینی چک‌لیست کامل `GUIDELINES.md` بخش ۳
- **تست E2E** (Playwright) برای فلوهای حیاتی: ایجاد بورد → تسک → درگ کانبان → کامنت → نوتیفیکیشن → Time Track → گزارش
- مستندسازی نهایی: راهنمای نصب، راهنمای کاربر، مستندات REST API عمومی
- آماده‌سازی بسته‌ی نصب نهایی (readme.txt استاندارد وردپرس، changelog، screenshotها)

### Definition of Done
- [ ] تمام معیارهای پذیرش بخش ۷ `PRD.md` برآورده شده
- [ ] هیچ خطای Critical/High در ابزار امنیتی یافت نشد
- [ ] بسته‌ی نهایی روی یک نصب تازه‌ی وردپرس (Clean Install) و یک نصب آپدیت‌شده از نسخه‌ی قبلی، هر دو با موفقیت تست شده

---

## خلاصه‌ی نمای کلی فازها

| فاز | عنوان | خروجی کلیدی |
|---|---|---|
| ۰ | Setup و زیرساخت | اسکلت پروژه، CI، اتصال بک‌اند↔فرانت |
| ۱ | هسته‌ی MVP | بورد/مرحله/تسک + کانبان کامل |
| ۲ | همکاری و نماهای اضافی | کامنت، نوتیف، ساب‌تسک، Table/Calendar View |
| ۳ | فیچرهای Pro | Time Tracking، کاستوم فیلد، فولدر، ذخیره‌سازی ابری، ایمپورت |
| ۴ | پرتال، Elementor، اتوماسیون | Shortcode، ویجت Elementor، FluentCRM/Forms |
| ۵ | پنل تنظیمات یکپارچه | یک صفحه‌ی مرکزی برای همه‌ی کانفیگ‌ها |
| ۶ | پالیش و خروجی نهایی | نسخه‌ی Release-ready |

---

*ادامه در `DEBUG_LOG.md`.*
