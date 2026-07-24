# AI Agent Rules for Karasuno Project Manager

This file outlines mandatory behaviors and rules for all AI agents working in this repository.

## 1. Task Tracking and Management
* You MUST maintain and update the task checklist in the file [docs/tasks.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/tasks.md).
* Keep track of every single task, sub-task, and progress state.
* **CRITICAL:** Do NOT overwrite, delete, or clean up previous tasks. Always preserve completed tasks (`[x]`) and keep the historical context intact.

## 2. Debugging and Error Logging
* All technical issues, errors, or non-trivial bugs encountered during code execution, building, testing, or database migration must be logged.
* Use [docs/DEBUG_LOG.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/DEBUG_LOG.md) to record each issue one by one using the standard template specified in that file.

## 3. Planning and Implementation
* Before starting any phase, sub-phase, or complex changes, create or update a planning `.md` file in the [docs](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs) folder (e.g., [docs/IMPLEMENTATION_PLAN.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/IMPLEMENTATION_PLAN.md)).
* Record all planned steps, schemas, and details thoroughly without leaving anything out.

## 4. Versioning and Active Plugin Deployment
* After completing any update or change, bump the plugin version (e.g., `karasuno-project-manager.php`, `package.json`).
* Always build the frontend (`npm run build`) and sync the compiled plugin codebase from `kpm-plugin/karasuno-project-manager` to `C:\wamp64\www\sms\wp-content\plugins\karasuno-project-manager`.

## 5. Automatic Git Commit, Push & Release Packaging to GitHub
* **Repository URL:** `https://github.com/abaharloo4/karasuno-project-manager.git`
* After completing any update or version bump, you MUST stage source files, create a git commit, push to GitHub `main` branch, tag the version (e.g. `v2.3.0`), and push release tags.
* **MANDATORY RELEASE PACKAGING:** Whenever creating/pushing a release tag, you MUST automatically build the clean production ZIP package using `scripts/package-release.ps1` (`karasuno-project-manager-vX.Y.Z.zip`) and publish/attach the ZIP file to the official GitHub Release (via `gh release create` or GitHub API / release interface).
* **CRITICAL:** Strictly respect `.gitignore` so no production build artifacts (`assets/dist/`, `vendor/`, `node_modules/`, `*.zip`) are committed to Git source control.

---

# قوانین مربوط به ایجنت‌های هوش مصنوعی (AI Agents)

این فایل شامل قوانین و دستورالعمل‌های اجباری برای تمامی ایجنت‌های هوش مصنوعی است که در این مخزن کد کار می‌کنند.

## ۱. ثبت و مدیریت تسک‌ها
* شما موظف هستید چک‌لیست تسک‌ها را در فایل [docs/tasks.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/tasks.md) بنویسید و به‌روزرسانی کنید.
* هر تسک یا تغییری را با جزئیات کامل ثبت کنید.
* **بسیار مهم:** هرگز تسک‌های قبلی یا تکمیل‌شده را پاک یا بازنویسی نکنید. سوابق تسک‌های انجام شده (`[x]`) باید برای حفظ تاریخچه کار باقی بمانند.

## ۲. ثبت خطاهای دیباگ
* تمام خطاها، باگ‌ها و مشکلات فنی غیربدیهی که در حین اجرا، بیلد، تست یا میگریشن دیتابیس رخ می‌دهند را تک‌به‌تک ثبت کنید.
* خطاها را دونه‌به‌دونه در فایل [docs/DEBUG_LOG.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/DEBUG_LOG.md) و طبق قالب استاندارد مشخص‌شده در آن فایل بنویسید.

## ۳. برنامه‌ریزی و طرح پیاده‌سازی
* قبل از شروع هر فاز یا تغییرات پیچیده، یک فایل برنامه‌ریزی با پسوند `.md` در پوشهٔ [docs](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs) ایجاد یا به‌روزرسانی کنید (مانند [docs/IMPLEMENTATION_PLAN.md](file:///c:/wamp64/www/sms/wp-content/plugins/kpm/docs/IMPLEMENTATION_PLAN.md)).
* تمامی مراحل، طرح‌ها و جزئیات کار را به صورت کامل و بدون جا انداختن جزئیات ثبت کنید.

## ۴. به‌روزرسانی نسخه و انتقال افزونه به پوشه فعال وردپرس
* بعد از هر آپدیت یا ایجاد تغییرات، حتماً شماره نسخه افزونه (در فایل اصلی `karasuno-project-manager.php` و `package.json`) را ارتقا دهید.
* بیلد فرانت‌اند (`npm run build`) را اجرا کرده و تمامی فایل‌های نسخه نهایی افزونه را به مسیر `C:\wamp64\www\sms\wp-content\plugins\karasuno-project-manager` همگام‌سازی/انتقال دهید.

## ۵. کامیت خودکار، Push، ساخت تگ و انتشار رسمی فایل ZIP ریلیز در گیت‌هاب
* **آدرس ریپازیتوری:** `https://github.com/abaharloo4/karasuno-project-manager.git`
* بعد از هر آپدیت، تغییر کد یا ارتقاء نسخه، موظف هستید فایل‌های سورس را کامیت کرده، به شاخه اصلی (main) گیت‌هاب ارسال کنید (Push) و تگ نسخه (مانند `v2.3.0`) را ثبت و پاپلیش نمائید.
* **قانون اجباری انتشار فایل زیپ ریلیز:** هربار که تگ نسخه ایجاد می‌شود، ایجنت موظف است پکیج فایل زیپ پروداکشن افزونه (`karasuno-project-manager-vX.Y.Z.zip`) را با اسکریپت `scripts/package-release.ps1` تولید کرده و ریلیز رسمی گیت‌هاب را به همراه فایل زیپ آپلود/منتشر نماید (از طریق `gh release create` یا GitHub API).
* **بسیار مهم:** طبق قانون عدم ارسال فایل‌های پروداکشن، هیچ‌کدام از فایل‌های بیلد (`assets/dist/`, `vendor/`, `node_modules/`, `*.zip`) نباید در سورس‌کد گیت کامیت شوند.
