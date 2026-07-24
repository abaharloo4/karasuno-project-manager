# ARCHITECTURE.md — Karasuno Project Manager (Rewrite)

**نسخه سند:** 1.0
**پیش‌نیاز:** `PRD.md`
**مخاطب سند:** تیم توسعه بک‌اند (PHP/OOP)، تیم فرانت‌اند (React)، DevOps

---

## ۱. اصول معماری کلی

1. **Decoupled Architecture**: بک‌اند فقط داده و منطق کسب‌وکار را از طریق REST API عرضه می‌کند؛ فرانت‌اند (React) کاملاً مستقل رندر می‌شود. هیچ HTML سمت سرور برای صفحات اصلی افزونه رندر نمی‌شود (به‌جز یک `<div id="karasuno-app-root">` برای mount).
2. **OOP خالص و SOLID**: هر کلاس یک مسئولیت دارد. از الگوهای Repository، Service Layer و Dependency Injection ساده (Container سبک داخلی) استفاده می‌شود.
3. **Namespace اختصاصی**: تمام کلاس‌ها زیر namespace ریشه‌ی `Karasuno\ProjectManager\...` قرار می‌گیرند (جزئیات نام‌گذاری در `GUIDELINES.md`).
4. **PSR-4 Autoloading**: از طریق Composer، بدون autoloader دستی.
5. **Single Source of Truth برای داده**: تمام عملیات نوشتن/خواندن از طریق لایه‌ی `Repository` و `wpdb`/Eloquent-like ORM انجام می‌شود؛ هیچ کوئری خام (raw SQL) در Controller نوشته نمی‌شود.
6. **Extensibility اول**: هر عملیات کلیدی (ایجاد تسک، تغییر مرحله، افزودن کامنت و…) باید `do_action`/`apply_filters` اختصاصی داشته باشد تا توسعه‌دهندگان ثالث بتوانند رفتار را گسترش دهند.
7. **Feature Flag / License Gate**: فیچرهای سطح Pro پشت یک سرویس مرکزی `LicenseManager` قرار می‌گیرند، نه پخش‌شده در کد (بدون `if (defined('...PRO'))` پراکنده در کل کد).

---

## ۲. ساختار پوشه‌بندی (استاندارد OOP)

```
karasuno-project-manager/
├── karasuno-project-manager.php        ← Bootstrap file (فقط تعریف ثابت‌ها + require autoload + init پلاگین)
├── uninstall.php                       ← پاکسازی کامل هنگام حذف افزونه (طبق استاندارد وردپرس)
├── composer.json                       ← وابستگی‌های PHP + PSR-4 autoload config
├── package.json                        ← اسکریپت‌های build مونوریپو فرانت (workspaces)
│
├── includes/                           ← هسته‌ی بوت‌استرپ افزونه (غیر‌بیزینسی)
│   ├── Plugin.php                      ← کلاس اصلی Singleton، رجیستر هوک‌ها، بوت‌استرپ سرویس‌ها
│   ├── Activator.php                   ← منطق activation (اجرای migrations، ست‌کردن optionهای پیش‌فرض)
│   ├── Deactivator.php                 ← منطق deactivation
│   └── Container.php                   ← DI Container سبک (bind/resolve سرویس‌ها)
│
├── src/                                ← کد اصلی بیزینسی (PSR-4: Karasuno\ProjectManager\)
│   ├── Domain/                         ← لایه‌ی دامنه (مستقل از وردپرس تا حد امکان)
│   │   ├── Board/
│   │   │   ├── Models/Board.php
│   │   │   ├── Repositories/BoardRepositoryInterface.php
│   │   │   └── Services/BoardService.php
│   │   ├── Stage/
│   │   ├── Task/
│   │   │   ├── Models/Task.php
│   │   │   ├── Models/Subtask.php
│   │   │   ├── Repositories/TaskRepositoryInterface.php
│   │   │   └── Services/TaskService.php
│   │   ├── Label/
│   │   ├── Comment/
│   │   ├── Attachment/
│   │   ├── Activity/
│   │   ├── Notification/
│   │   ├── CustomField/               ← فیچر Pro
│   │   ├── TimeTracking/              ← فیچر Pro
│   │   ├── Folder/                    ← فیچر Pro
│   │   ├── Webhook/                   ← فیچر Pro
│   │   └── Team/                      ← اعضا، نقش‌ها، دسترسی بورد
│   │
│   ├── Infrastructure/                 ← پیاده‌سازی‌های وابسته به وردپرس/خارج
│   │   ├── Database/
│   │   │   ├── Migrations/            ← کلاس‌های migration نسخه‌بندی‌شده (Migration_2025_01_01_CreateBoardsTable.php)
│   │   │   ├── Migrator.php           ← اجرای migrationها بر اساس نسخه‌ی نصب‌شده در wp_options
│   │   │   ├── Seeder.php             ← داده‌ی نمونه برای اولین نصب (اختیاری)
│   │   │   └── QueryBuilder.php       ← لایه‌ی نازک روی $wpdb یا ORM داخلی
│   │   ├── Repositories/              ← پیاده‌سازی concrete اینترفیس‌های Domain (WpdbBoardRepository ...)
│   │   ├── Storage/                   ← درایورهای ذخیره‌سازی فایل
│   │   │   ├── StorageDriverInterface.php
│   │   │   ├── LocalStorageDriver.php
│   │   │   ├── S3StorageDriver.php
│   │   │   ├── R2StorageDriver.php
│   │   │   ├── DigitalOceanStorageDriver.php
│   │   │   └── BackblazeStorageDriver.php
│   │   ├── Mail/                      ← ارسال ایمیل (WP_Mail wrapper + قالب‌های ایمیل)
│   │   ├── License/LicenseManager.php ← بررسی وضعیت لایسنس، فعال‌سازی فیچر Pro
│   │   └── Integrations/
│   │       ├── FluentCRM/
│   │       ├── FluentForms/
│   │       ├── Elementor/             ← ویجت‌های Elementor (بخش ۵)
│   │       └── Webhooks/
│   │
│   ├── Http/                           ← لایه‌ی REST API (تنها نقطه‌ی ورودی فرانت به بک‌اند)
│   │   ├── Rest/
│   │   │   ├── AbstractRestController.php   ← منطق مشترک (permission_callback، پاسخ استاندارد JSON)
│   │   │   ├── BoardsController.php
│   │   │   ├── StagesController.php
│   │   │   ├── TasksController.php
│   │   │   ├── CommentsController.php
│   │   │   ├── LabelsController.php
│   │   │   ├── CustomFieldsController.php
│   │   │   ├── TimeTrackingController.php
│   │   │   ├── TeamController.php
│   │   │   ├── WebhooksController.php
│   │   │   ├── SettingsController.php
│   │   │   └── RestRouteRegistrar.php       ← ثبت متمرکز همه‌ی روت‌ها روی rest_api_init
│   │   ├── Requests/                   ← کلاس‌های Validation ورودی (شبیه Form Request در لاراول)
│   │   └── Resources/                  ← Transformerها برای شکل‌دهی خروجی JSON (BoardResource, TaskResource ...)
│   │
│   ├── Admin/                          ← فقط رجیستر صفحه/منو در wp-admin (بدون منطق UI؛ UI را React می‌سازد)
│   │   ├── AdminMenu.php
│   │   ├── AssetsLoader.php            ← enqueue اسکریپت/استایل React build شده
│   │   └── SettingsPage.php
│   │
│   ├── Frontend/                       ← Shortcode و لودر اسکریپت پرتال
│   │   ├── ShortcodeHandler.php
│   │   └── PortalAssetsLoader.php
│   │
│   └── Support/                        ← Helperها، Constants، Enums، Traits مشترک
│       ├── Constants.php
│       ├── Enums/TaskPriority.php
│       └── Helpers.php
│
├── frontend/                            ← مونوریپو React (طبق سند قبلی پرامپت جامع)
│   ├── packages/{ui,api-client,shared}/
│   └── apps/{admin,portal}/
│
├── assets/dist/                         ← خروجی build شده (توسط Vite)، enqueue شده از AssetsLoader
├── languages/                            ← فایل‌های .pot/.po/.mo
└── tests/
    ├── php/ (PHPUnit + WP_UnitTestCase)
    └── e2e/ (Playwright)
```

**نکته‌ی کلیدی:** لایه‌ی `Domain` طوری نوشته می‌شود که در حد امکان به توابع سراسری وردپرس (`get_current_user_id()`, `wp_mail()` و…) مستقیم وابسته نباشد؛ این‌ها از طریق اینترفیس‌های `Infrastructure` تزریق می‌شوند تا تست‌پذیری بالا برود.

---

## ۳. نحوه‌ی ارتباط با دیتابیس

### ۳.۱ استراتژی جداول
- تمام جداول اختصاصی با پیشوند `{$wpdb->prefix}kpm_` ساخته می‌شوند (مثال: `wp_kpm_boards`, `wp_kpm_tasks`).
- **بدون استفاده از Custom Post Type** برای موجودیت‌های اصلی (Board/Task) — به‌دلیل نیاز به کوئری‌های رابطه‌ای پیچیده و پرفورمنس بهتر با جداول اختصاصی (سازگار با تصمیم فعلی محصول).
- روابط بین جداول با Foreign Key منطقی (نه لزوماً FK واقعی InnoDB برای سازگاری با هاست‌های اشتراکی، ولی ایندکس‌گذاری صحیح الزامی است).

### ۳.۲ لایه‌ی دسترسی به داده
- استفاده از `$wpdb` به‌عنوان لایه‌ی زیرین، اما هرگز مستقیم در Controller/Service.
- یک `QueryBuilder` سبک داخلی (یا در صورت تصمیم تیم، استفاده از یک ORM سبک مبتنی بر Active Record مشابه ساختار فعلی WPFluent) که متدهای زیر را فراهم می‌کند: `select()`, `where()`, `with()` (eager loading روابط), `paginate()`.
- هر Entity یک `Repository Interface` در لایه‌ی Domain و یک پیاده‌سازی Concrete در `Infrastructure/Repositories` دارد → امکان جایگزینی لایه‌ی دیتابیس در آینده بدون تغییر منطق بیزینسی.

### ۳.۳ Migrations
- هر تغییر ساختار جدول یک کلاس Migration مجزا با timestamp در نام فایل دارد.
- نسخه‌ی فعلی schema در `wp_options` (کلید `kpm_db_version`) نگه‌داری می‌شود؛ در هر `plugins_loaded`، `Migrator` بررسی می‌کند که آیا migration جدیدی باید اجرا شود (مهم برای بروزرسانی خودکار افزونه بدون نیاز به غیرفعال/فعال‌سازی مجدد).
- استفاده از `dbDelta()` وردپرس برای ایجاد/تغییر جداول (استاندارد رسمی وردپرس).

### ۳.۴ کش
- استفاده از **WordPress Object Cache** (`wp_cache_get/set`) برای کوئری‌های پرتکرار (مثلاً لیست بوردهای کاربر، تعداد نوتیفیکیشن خوانده‌نشده).
- Cache invalidation صریح در Service Layer پس از هر عملیات نوشتن (نه TTL کور).

---

## ۴. استفاده از REST API وردپرس

### ۴.۱ اصول کلی
- namespace اختصاصی: `karasuno/v1` (نسخه‌بندی شده از ابتدا برای سازگاری آینده: `karasuno/v2` در صورت breaking change).
- تمام Controllerها از `WP_REST_Controller` ارث‌بری می‌کنند و متدهای استاندارد (`register_routes`, `get_items`, `get_item`, `create_item`, `update_item`, `delete_item`) را پیاده می‌کنند.
- ثبت متمرکز روت‌ها در `RestRouteRegistrar` روی هوک `rest_api_init`.

### ۴.۲ نمونه‌ی نقشه‌ی روت‌ها (خلاصه)
```
GET    /karasuno/v1/boards
POST   /karasuno/v1/boards
GET    /karasuno/v1/boards/{id}
PUT    /karasuno/v1/boards/{id}
DELETE /karasuno/v1/boards/{id}

GET    /karasuno/v1/boards/{id}/stages
POST   /karasuno/v1/boards/{id}/stages
PATCH  /karasuno/v1/stages/{id}/reorder

GET    /karasuno/v1/boards/{id}/tasks
POST   /karasuno/v1/tasks
PATCH  /karasuno/v1/tasks/{id}
PATCH  /karasuno/v1/tasks/{id}/move        ← انتقال بین مراحل/ری‌اوردر
POST   /karasuno/v1/tasks/{id}/comments
POST   /karasuno/v1/tasks/{id}/attachments
POST   /karasuno/v1/tasks/{id}/time-tracks

GET    /karasuno/v1/me/notifications
GET    /karasuno/v1/me/tasks

POST   /karasuno/v1/webhooks/incoming/{token}   ← بدون نیاز به auth کوکی، با توکن مخفی
```

### ۴.۳ احراز هویت و مجوز
- درخواست‌های داخل `wp-admin`/پرتال لاگین‌شده: کوکی وردپرس + هدر `X-WP-Nonce` (تولیدشده با `wp_create_nonce('wp_rest')` و پاس‌دادن به فرانت از طریق `wp_localize_script`/`wp_add_inline_script`).
- دسترسی خارجی (Webhook خروجی، اتصال از سرویس ثالث): **Application Passwords** وردپرس یا API Key اختصاصی افزونه ذخیره‌شده هش‌شده در دیتابیس.
- هر Controller یک `permission_callback` اختصاصی دارد که علاوه بر لاگین‌بودن، **دسترسی سطح بورد** کاربر را نیز چک می‌کند (نه فقط `current_user_can`).

### ۴.۴ فرمت پاسخ استاندارد
```json
{
  "success": true,
  "data": { ... },
  "meta": { "pagination": { "page": 1, "per_page": 20, "total": 134 } }
}
```
خطاها همیشه از طریق `WP_Error` با کد HTTP صحیح (400/401/403/404/422/500) و ساختار یکسان بازگردانده می‌شوند.

### ۴.۵ مستندسازی
- تولید خودکار مستندات از طریق schema تعریف‌شده در هر Controller (`get_item_schema()`) + ابزار تبدیل به OpenAPI/Swagger برای مصرف توسعه‌دهندگان ثالث (فیچر Pro فعلی: "REST API Documentation").

---

## ۵. یکپارچگی با Elementor

### ۵.۱ رویکرد کلی
- افزونه یک **Elementor Extension** داخلی ثبت می‌کند که فقط در صورت فعال‌بودن Elementor بارگذاری می‌شود (`did_action('elementor/loaded')`).
- کلاس‌های ویجت در `src/Infrastructure/Integrations/Elementor/Widgets/`:
  - `KarasunoBoardWidget.php` → رندر یک بورد مشخص
  - `KarasunoDashboardWidget.php` → رندر داشبورد کامل کاربر
  - `KarasunoMyTasksWidget.php` → ویجت کوچک «تسک‌های من» برای صفحات پروفایل/داشبورد اختصاصی

### ۵.۲ مکانیزم رندر
- هر ویجت Elementor **فقط یک container خالی با data-attributes** رندر می‌کند (مثل `<div class="karasuno-embed" data-board-id="12" data-view="kanban">`)؛ منطق واقعی رندر توسط همان اپ React پرتال (`portal-app`) انجام می‌شود که از طریق `PortalAssetsLoader` روی صفحاتی که این ویجت را دارند enqueue می‌شود.
- این یعنی **کد React مشترک است** بین حالت شورت‌کد و حالت ویجت Elementor؛ فقط نقطه‌ی mount و پارامترهای ورودی فرق دارد.

### ۵.۳ کنترل‌های پنل استایل/محتوای Elementor
- تب Content: انتخاب بورد (Select2 پویا از طریق AJAX)، انتخاب نمای پیش‌فرض (Kanban/List/Calendar)، نمایش/عدم‌نمایش هدر بورد.
- تب Style: ارتفاع کانتینر، border-radius، سایه — این‌ها به‌صورت CSS variable به کانتینر پاس داده می‌شوند که Tailwind (داخل React) از همان CSS variableها برای رنگ/فاصله استفاده می‌کند (هماهنگی بین کنترل بصری Elementor و طراحی Tailwind بدون شکستن Design System).
- سازگاری با Elementor Theme Builder: ویجت باید بدون خطا داخل Template/Popup/Header-Footer قابل استفاده باشد (تست جداگانه در فاز QA).

### ۵.۴ ملاحظات فنی خاص Elementor
- عدم تداخل CSS: خروجی Tailwind با یک **prefix/scope اختصاصی** (`.karasuno-scope`) کامپایل می‌شود تا با استایل‌های Elementor/قالب تداخل نکند (Tailwind `important` selector محدود به این scope).
- Lazy loading اسکریپت React فقط زمانی enqueue شود که حداقل یک ویجت Karasuno در صفحه (چه با Elementor چه با شورت‌کد) شناسایی شود (`AssetsLoader::should_enqueue()`), برای جلوگیری از سنگین‌شدن صفحاتی که از این ویجت استفاده نمی‌کنند.

---

## ۶. Assets Pipeline (اتصال React build به وردپرس)

1. `frontend/apps/admin` و `frontend/apps/portal` هرکدام با Vite build می‌شوند → خروجی در `assets/dist/admin/` و `assets/dist/portal/` (فایل‌های hash‌دار برای cache-busting).
2. یک فایل `manifest.json` تولیدشده توسط Vite توسط `AssetsLoader.php`/`PortalAssetsLoader.php` خوانده می‌شود تا مسیر دقیق فایل‌های JS/CSS نسخه‌ی فعلی enqueue شوند (بدون هاردکد کردن نام فایل).
3. داده‌های اولیه (کاربر جاری، نقش، nonce، آدرس REST API، ترجمه‌ها) از طریق `wp_add_inline_script` به‌صورت یک آبجکت گلوبال (`window.KarasunoConfig`) به React پاس داده می‌شود.

---

## ۷. جریان داده‌ی نمونه (End-to-End) — جابه‌جایی تسک در کانبان

1. کاربر تسک را در React (Portal یا Admin) درگ می‌کند → UI بلافاصله به‌صورت optimistic آپدیت می‌شود.
2. درخواست `PATCH /karasuno/v1/tasks/{id}/move` با `stage_id` و `position` جدید ارسال می‌شود.
3. `TasksController::move_item()` → اعتبارسنجی ورودی (`Requests/MoveTaskRequest`) → فراخوانی `TaskService::moveToStage()`.
4. `TaskService` از طریق `TaskRepository` رکورد را آپدیت می‌کند، یک رکورد `Activity` ثبت می‌کند، و `do_action('karasuno/task_moved', $task, $fromStage, $toStage)` را فایر می‌کند (برای مصرف Webhook/FluentCRM/Notification listeners).
5. `NotificationService` (listener روی همان اکشن) نوتیفیکیشن برای assigneeها/watcherها می‌سازد و در صورت نیاز ایمیل صف می‌شود (`Infrastructure/Mail`).
6. پاسخ استاندارد JSON برگردانده می‌شود؛ در صورت خطا، UI به state قبل rollback می‌کند.

---

*ادامه در `GUIDELINES.md`.*
