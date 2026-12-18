# EV Yemen — حزمة التشغيل

تحتوي هذه الحزمة على أحدث مصدر Flutter وLaravel، وملف قاعدة البيانات الاحتياطي الأحدث المتوفر بتاريخ 18-12-2026، وملفات الوسائط المحفوظة في Laravel. لا تحتوي على ملف `.env` أو مفاتيح محلية.

## متطلبات التشغيل

- PHP 8.2+ وComposer
- MySQL أو MariaDB
- Flutter/Dart 3.4+

## 1) استيراد قاعدة البيانات

أنشئ قاعدة `ev_yemen` بترميز `utf8mb4`، ثم استورد `database/ev_yemen_latest_2026-12-18.sql`. مثال: `mysql -u root -p ev_yemen < database/ev_yemen_latest_2026-12-18.sql`.

> ملف SQL يحتوي بيانات قاعدة المشروع. احتفظ به محليًا ولا ترفعه إلى مستودع عام.

## 2) تشغيل Laravel API

من PowerShell داخل `backend`:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

عدّل `.env` محليًا لتطابق إعداد MySQL، ثم نفّذ:

```powershell
php artisan config:clear
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8021
```

لا تشغّل `migrate:fresh` أو `db:wipe` على قاعدة البيانات المستوردة. ملف النسخة يتضمن البيانات والجداول الموجودة عند تاريخ النسخ.

## 3) تشغيل Flutter Web

في نافذة PowerShell ثانية من جذر الحزمة:

```powershell
Set-Location .\UI
flutter pub get
flutter run -d chrome --web-port=8000 --dart-define=API_BASE_URL=http://127.0.0.1:8021/api
```

إذا كان المنفذ 8000 مستخدمًا، اختر منفذًا آخر مثل 8001.

## 4) تشغيل Android Emulator

شغّل Laravel ليستقبل المحاكي، ثم شغّل Flutter مع عنوان المحاكي:

```powershell
# Laravel
php artisan serve --host=0.0.0.0 --port=8021

# من نافذة أخرى داخل UI
flutter pub get
flutter run -d <ANDROID_DEVICE_ID> --dart-define=API_BASE_URL=http://10.0.2.2:8021/api
```

تحتاج الحزم عادةً إلى `composer install` و`flutter pub get` مرة أولى على كل جهاز.
