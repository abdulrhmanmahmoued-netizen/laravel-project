# CLAUDE.md — دليل العمل مع هذا المشروع

متجر إلكتروني بـ Laravel 10 (PHP 8.3). مستخرج من GitHub: Basem3sam/laravel-ecommerce-app، وخضع لتدقيق (Security/Performance/DB/Code/Testing).

## أوامر
- تثبيت: `composer install && cp .env.example .env && php artisan key:generate`
- قاعدة بيانات: `php artisan migrate:fresh --seed` (SQLite: ضع `DB_CONNECTION=sqlite` و`DB_DATABASE` في `.env`)
- مدير النظام التجريبي: `admin@example.com` / `password`
- اختبارات: `vendor/bin/phpunit` (يجب أن تبقى كلها ناجحة)
- قياس: `php scripts/benchmark.php <label>` و`php scripts/scalability.php`

## قواعد المشروع
1. **كل مسار كتابة** يجب أن يكون خلف `isAdmin` (أو `throttle` لمسارات الدخول). لا تضف `Route::resource` بدون middleware.
2. **لا `$request->all()`** ولا تمرير إدخال المستخدم إلى `create/update`؛ استعمل Form Request و`validated()`.
3. **الصور فقط عبر `App\Services\ImageStorage`** (لا `file_get_contents`، ولا حذف للصورة الافتراضية `Default_image.jpg`).
4. **Eager loading دائماً** للعلاقات المعروضة؛ `Model::preventLazyLoading` يكسر الاختبارات عند N+1.
5. **Route Model Binding** بدل `find($id)` (يعطي 404 تلقائياً).
6. التصنيفات تُقرأ من `Category::allCached()`؛ لا تستعمل `whereId()->update()` لأنه يتجاوز إبطال الـ cache.
7. أي إصلاح يبدأ باختبار يفشل أولاً، وcommit مستقل.

## Skills
في `.claude/skills/` (انظر `skills/INSTALLED_SKILLS.md`).
