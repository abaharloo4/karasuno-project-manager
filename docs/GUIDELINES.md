# GUIDELINES.md — Karasuno Project Manager (Rewrite)

**نسخه سند:** 1.0
**پیش‌نیاز:** `PRD.md`, `ARCHITECTURE.md`
**مخاطب سند:** هر توسعه‌دهنده‌ای که روی این کد کار می‌کند (انسانی یا AI Agent)

> این سند **الزام‌آور (Mandatory)** است، نه پیشنهادی. هر Pull Request که این قوانین را نقض کند باید رد شود.

---

## ۱. Prefix اختصاصی پروژه

برای جلوگیری از تداخل namespace با سایر افزونه‌ها/قالب‌ها در فضای گلوبال وردپرس (توابع، هوک‌ها، optionها، جداول):

| نوع | Prefix | مثال |
|---|---|---|
| PHP Namespace ریشه | `Karasuno\ProjectManager` | `Karasuno\ProjectManager\Domain\Task\Services\TaskService` |
| توابع procedural (در صورت نیاز حداقلی، مثلاً template tag) | `kpm_` | `kpm_get_board_url()` |
| ثابت‌ها (Constants) | `KPM_` | `KPM_VERSION`, `KPM_PLUGIN_DIR`, `KPM_DB_VERSION` |
| نام جداول دیتابیس | `{$wpdb->prefix}kpm_` | `wp_kpm_boards`, `wp_kpm_tasks` |
| کلید‌های `wp_options` | `kpm_` | `kpm_db_version`, `kpm_license_key`, `kpm_settings` |
| کلید‌های `usermeta`/`postmeta` (در صورت استفاده) | `_kpm_` | `_kpm_last_viewed_board` |
| Hook actions اختصاصی | `karasuno/` (با اسلش برای خوانایی namespace-like) | `karasuno/task_created`, `karasuno/board_archived` |
| Hook filters اختصاصی | `karasuno/` | `karasuno/task_priorities`, `karasuno/rest_response/task` |
| REST API namespace | `karasuno/v1` | `/wp-json/karasuno/v1/tasks` |
| Shortcode | `karasuno_` | `[karasuno_board]`, `[karasuno_dashboard]` |
| Nonce actions | `kpm_` | `wp_create_nonce('kpm_rest_nonce')` |
| Text Domain (i18n) | `karasuno-project-manager` | `__('Create Task', 'karasuno-project-manager')` |
| اسلاگ صفحه‌ی ادمین | `karasuno-project-manager` | `admin.php?page=karasuno-project-manager` |
| CSS scope کلاس ریشه (Tailwind) | `.karasuno-scope` | جلوگیری از تداخل با استایل قالب/سایر افزونه‌ها |
| کلاس‌های JS/React قابل‌مشاهده در DOM (اختیاری برای دیباگ) | `kpm-` یا `data-kpm-*` | `data-kpm-widget="board"` |

**قانون سخت‌گیرانه:** هیچ تابع procedural، ثابت، یا global variable بدون یکی از این پیشوندها در سطح global namespace وردپرس تعریف نشود. تمام منطق باید داخل کلاس‌ها و namespace اختصاصی باشد؛ توابع procedural فقط برای مواردی مجازند که وردپرس ذاتاً به تابع نیاز دارد (مثل callback هوک‌هایی که نمی‌توان static method داد — که در PHP مدرن هم این محدودیت عملاً وجود ندارد، پس ترجیحاً حتی این‌ها هم کلاس باشند).

---

## ۲. استانداردهای کدنویسی وردپرس (WPCS)

### ۲.۱ ابزار اجباری
- نصب و اجرای **`WordPress Coding Standards` (WPCS)** از طریق PHP_CodeSniffer (`phpcs.xml.dist` در ریشه‌ی پروژه) با rule-set:
  ```
  WordPress-Core
  WordPress-Docs
  WordPress-Extra
  ```
- اجرای PHPCS باید بخشی از CI (GitHub Actions) باشد؛ هیچ PR با خطای PHPCS مرج نمی‌شود.
- استفاده از `PHP_CodeSniffer` + `PHPCompatibilityWP` برای اطمینان از سازگاری با PHP 7.4 تا 8.x.

### ۲.۲ قواعد سبک کد (Style)
- Indentation: **Tab** (نه space) — مطابق استاندارد رسمی وردپرس PHP.
- نام متغیر و تابع: `snake_case` (نه camelCase) در لایه‌های نزدیک به وردپرس (Hooks, procedural glue)؛ اما در کلاس‌های OOP داخل namespace پروژه، از **PSR-12** پیروی می‌شود (`camelCase` برای متد، `PascalCase` برای کلاس) — این دو‌گانگی آگاهانه است چون این پروژه یک هسته‌ی OOP مدرن روی وردپرس است (مشابه رویکرد فریم‌ورک‌های حرفه‌ای وردپرسی).
  - نام کلاس‌ها: `PascalCase` → `TaskService`, `BoardRepository`
  - نام متدها: `camelCase` → `createTask()`, `moveToStage()`
  - نام property های private/protected: `camelCase` با پیشوند بدون `_` → `protected $taskRepository;`
  - نام فایل کلاس‌ها: دقیقاً برابر نام کلاس (`TaskService.php`) — سازگار با PSR-4 autoload
- استفاده‌ی الزامی از `declare(strict_types=1);` در ابتدای تمام فایل‌های PHP لایه‌ی `src/`.
- Type hinting کامل برای پارامترها و return typeها (PHP 7.4+ نوع‌دهی اسکالر و nullable).
- ممنوعیت `@` error suppression؛ استفاده از `try/catch` صریح.
- حداکثر طول خط: ۱۲۰ کاراکتر (نه محدودیت سخت‌گیرانه‌ی ۸۰ کاراکتر قدیمی PHPCS، ولی مستند و ثابت در `phpcs.xml.dist`).
- DocBlock اجباری (`@param`, `@return`, `@throws`) برای تمام متدهای public.

### ۲.۳ فرانت‌اند (React/TypeScript)
- **ESLint** (`eslint-config-airbnb-typescript` یا معادل) + **Prettier** با پیکربندی مشترک در ریشه‌ی `frontend/`.
- **strict mode** فعال در `tsconfig.json` (`"strict": true`).
- ممنوعیت `any` بدون توجیه صریح (`// eslint-disable-next-line` با کامنت دلیل).
- نام‌گذاری کامپوننت: `PascalCase` (`TaskCard.tsx`)، هوک‌های سفارشی: `useCamelCase` (`useTaskDrag.ts`).
- تمام کلاس‌های Tailwind باید مرتب‌شده باشند (`prettier-plugin-tailwindcss`) — بدون ترتیب دستی و ناهماهنگ.

---

## ۳. قوانین سخت‌گیرانه امنیت

> این بخش **مهم‌ترین بخش سند** است. نقض هرکدام از قوانین زیر = رد فوری کد، بدون استثنا.

### ۳.۱ Sanitization (پاک‌سازی ورودی)
- **قانون طلایی:** هیچ داده‌ی خامی از `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, یا REST request body مستقیم به دیتابیس یا خروجی نمی‌رود.
- هر ورودی REST API باید از طریق کلاس اختصاصی در `src/Http/Requests/` عبور کند که:
  - از `sanitize_text_field()`, `sanitize_textarea_field()`, `sanitize_email()`, `absint()`, `sanitize_hex_color()` و توابع مشابه بر اساس نوع داده استفاده می‌کند.
  - برای محتوای HTML/Rich Text (مثل توضیحات تسک): استفاده از `wp_kses_post()` یا یک allow-list سخت‌گیرانه‌تر با `wp_kses()` (نه اجازه دادن HTML آزاد).
  - آرایه‌ها (مثل لیست `assignee_ids`) باید تک‌تک عناصر sanitize و type-cast شوند (`array_map('absint', $ids)`).
- تعریف schema اعتبارسنجی صریح در `register_rest_route()` (`args` با `sanitize_callback` و `validate_callback` برای هر پارامتر) — طبق استاندارد رسمی REST API وردپرس؛ این‌ها هرگز خالی گذاشته نمی‌شوند.
- فایل‌های آپلودی: بررسی MIME type واقعی (نه فقط پسوند) با `wp_check_filetype_and_ext()` + محدودیت حجم + استفاده از `wp_handle_upload()`.

### ۳.۲ Escaping (خروجی امن)
- **قانون طلایی:** هیچ داده‌ای بدون escape مناسب چاپ نمی‌شود — حتی داده‌ای که «مطمئنیم» از دیتابیس امن آمده.
- از آنجا که رندر UI عمدتاً در React انجام می‌شود (که به‌طور پیش‌فرض در برابر XSS محافظت می‌کند مگر با `dangerouslySetInnerHTML`)، این قانون تمرکز اصلی‌اش روی:
  - هر خروجی PHP که مستقیم در HTML چاپ می‌شود (مثلاً در صفحه‌ی bootstrap ادمین یا shortcode fallback): استفاده‌ی اجباری از `esc_html()`, `esc_attr()`, `esc_url()`, `esc_js()` متناسب با context.
  - داده‌هایی که با `wp_add_inline_script`/`wp_localize_script` به React پاس داده می‌شوند: باید `wp_json_encode()` شوند (که خودش escape امن JSON برای اسکریپت انجام می‌دهد).
  - در React: استفاده از `dangerouslySetInnerHTML` **ممنوع** است مگر برای رندر توضیحات Rich Text تسک که در بک‌اند از قبل با `wp_kses_post()` پاک‌سازی شده؛ حتی در آن صورت باید دوباره با یک کتابخانه‌ی سمت کلاینت (مثل `DOMPurify`) قبل از رندر پاک‌سازی شود (Defense in Depth).
- خروجی REST API همیشه JSON است (`wp_send_json_success/error` یا `WP_REST_Response`) → به‌طور طبیعی از XSS در پاسخ HTML مصون است، اما باز هم داده‌های متنی (مثل عنوان تسک) نباید حاوی اسکریپت اجراشونده در سمت React (بدون sanitize مناسب هنگام رندر خام HTML) باشند.

### ۳.۳ Nonce و CSRF Protection
- تمام درخواست‌های REST که **تغییر داده** ایجاد می‌کنند (`POST`, `PUT`, `PATCH`, `DELETE`) باید هدر `X-WP-Nonce` معتبر داشته باشند؛ بررسی با `wp_verify_nonce()` در `permission_callback` هر Controller (یا سراسری از طریق middleware مشترک در `AbstractRestController`).
- Nonce با اکشن اختصاصی تولید می‌شود: `wp_create_nonce('kpm_rest_nonce')` (نه nonce عمومی بدون context).
- در فرم‌های admin سنتی (مثل صفحه‌ی فعال‌سازی لایسنس در صورت عدم استفاده از REST) → استفاده از `wp_nonce_field()` + `check_admin_referer()`.
- برای Webhookهای ورودی (که کاربر لاگین‌شده ندارند): به‌جای nonce از یک **HMAC signature** با secret اختصاصی هر Webhook استفاده می‌شود (چون nonce وردپرس برای درخواست بدون session معنا ندارد)؛ امضا در هدر (`X-Karasuno-Signature`) بررسی می‌شود.
- درخواست‌های GET (فقط خواندنی) نیازی به nonce ندارند اما همچنان باید از `permission_callback` مبتنی بر دسترسی کاربر/بورد عبور کنند.

### ۳.۴ کنترل دسترسی (Authorization) — فراتر از Authentication
- هرگز فرض نشود «کاربر لاگین است پس مجاز است». هر Controller باید صراحتاً بررسی کند:
  1. آیا کاربر به این **بورد خاص** دسترسی دارد؟ (نه فقط این‌که ادمین سایت است)
  2. آیا نقش کاربر (`Viewer`) اجازه‌ی این عملیات نوشتن را دارد؟
- منطق بررسی دسترسی متمرکز در یک سرویس `PermissionService` (نه پخش‌شده و تکراری در هر Controller).
- استفاده از `current_user_can()` وردپرس فقط برای عملیات سطح سایت (مثل دسترسی به تنظیمات کلی افزونه که مختص `manage_options` است)، نه برای منطق دسترسی سطح بورد که مختص این افزونه است.

### ۳.۵ SQL Injection
- ممنوعیت absolute هر نوع string concatenation مستقیم در کوئری SQL.
- تمام کوئری‌های خام (در صورت نیاز نادر خارج از QueryBuilder) باید از `$wpdb->prepare()` با placeholder (`%s`, `%d`, `%f`) استفاده کنند.
- نام جدول/ستون هرگز از ورودی کاربر ساخته نمی‌شود؛ در صورت نیاز به sort/filter پویا، از یک **allow-list ثابت** از نام ستون‌های مجاز استفاده شود (نه پاس‌دادن مستقیم پارامتر کاربر به عنوان نام ستون).

### ۳.۶ سایر موارد امنیتی
- **File direct access protection**: تمام فایل‌های PHP باید در ابتدا `if ( ! defined( 'ABSPATH' ) ) { exit; }` داشته باشند.
- **Capability escalation**: هیچ نقطه‌ای در کد نباید نقش کاربر را بدون بررسی دقیق دسترسی فعلی کاربر ارتقا دهد (مثلاً از طریق پارامتر ورودی `role` در ثبت‌نام عضو).
- **Rate limiting**: روی endpoint های حساس (Webhook ورودی، لاگین/دعوت) محدودیت نرخ درخواست اعمال شود (جلوگیری از brute-force/abuse).
- **حفظ حریم خصوصی داده**: هنگام حذف کامل افزونه (`uninstall.php`)، تصمیم صریح و مستند درباره‌ی حذف/نگه‌داشتن داده‌ی کاربران (با یک تنظیم قابل‌انتخاب توسط ادمین) گرفته شود.
- **وابستگی‌های خارجی (Composer/npm)**: بررسی دوره‌ای آسیب‌پذیری‌ها با `composer audit` و `npm audit` در CI؛ هیچ پکیج با آسیب‌پذیری Critical در نسخه‌ی release نهایی مجاز نیست.
- **لایسنس/کلید API**: کلیدهای حساس (S3 secret، API key سرویس‌های ابری، Webhook secret) هرگز plain-text در دیتابیس ذخیره نشوند؛ رمزنگاری با `openssl_encrypt` با کلید مشتق‌شده از `AUTH_KEY`/`SECURE_AUTH_KEY` وردپرس.

---

## ۴. Checklist اجباری پیش از هر Pull Request

- [ ] `composer phpcs` بدون خطا اجرا می‌شود
- [ ] `npm run lint` و `npm run type-check` در `frontend/` بدون خطا اجرا می‌شوند
- [ ] هر endpoint جدید REST دارای `args` schema کامل با `sanitize_callback`/`validate_callback` است
- [ ] هر endpoint تغییر‌دهنده‌ی داده، nonce/permission check دارد
- [ ] هیچ کوئری SQL خام بدون `$wpdb->prepare()` وجود ندارد
- [ ] هیچ خروجی HTML بدون escape مناسب چاپ نمی‌شود
- [ ] تست واحد مرتبط (در صورت وجود منطق بیزینسی جدید) نوشته/بروزرسانی شده
- [ ] رشته‌های قابل‌مشاهده برای کاربر با `__()`/`_e()` و text domain صحیح wrap شده‌اند (i18n)

---

*ادامه در `ROADMAP.md`.*
