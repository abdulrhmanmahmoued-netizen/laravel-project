# تقرير الأمان — SECURITY_REPORT

**المشروع:** [Basem3sam/laravel-ecommerce-app](https://github.com/Basem3sam/laravel-ecommerce-app) — متجر إلكتروني بـ Laravel 10 (مستنسخ من GitHub بتاريخه الكامل، commit الأساس `c7804d9`).
**الـ Skills المستخدمة في هذا التقرير:** `security-audit` ([hexters/laravel-security-audit](https://github.com/hexters/laravel-security-audit)) و`laravel-owasp-security` ([asyrafhussin/agent-skills](https://github.com/asyrafhussin/agent-skills)) — التفاصيل في `skills/INSTALLED_SKILLS.md`.
**ملاحظة:** أرقام الأسطر في الجداول تشير إلى الكود الأصلي (commit `c7804d9`)، قبل أي تعديل.

---

## 1. المنهجية

| المرحلة | ماذا فعلت |
|---|---|
| **Task 3 — الفحص (قراءة فقط)** | شغّلت مراحل `security-audit` (فحص `composer.lock`، البحث عن Webshells وأنماط خطيرة، فحص `.htaccess` والإعدادات والرفع) ثم وضع **Audit** في `laravel-owasp-security`: رسم حدود الثقة من `route:list` ثم المرور على قائمة OWASP Top 10:2025. لم أعدّل أي كود في هذه المرحلة. |
| **Task 4 — التحقق** | حسب قاعدة الـ Skill `audit-prove-with-tests` لا تُقبل نتيجة دون إثبات. كتبت اختباراً لكل ادعاء. **النتيجة على الكود الأصلي: 25 اختباراً فاشلاً من 37** (commit `3bfbe3b`). كل ما نجح على الكود الأصلي رفضته أو خفّضته. |
| **Task 5 — الإصلاح** | كل إصلاح في commit مستقل، ثم أعدت الفحص: **37/37 ناجح**. |

قيود البيئة التي أثّرت على الفحص (للأمانة): أداة `composer audit` الرسمية محجوبة في بيئتي، فطابقت `composer.lock` مع قاعدة بيانات الثغرات المفتوحة [FriendsOfPHP/security-advisories](https://github.com/FriendsOfPHP/security-advisories) المنسوخة من GitHub (مطابقة بالإصدارات فقط، وليست فحصاً لاستعمال الشيفرة الضعيفة فعلاً).

---

## 2. نتائج الـ Agent الخام (Task 3) — قبل التحقق

| # | Issue | File & Line | Severity (Agent) | Suggested Solution |
|---|---|---|---|---|
| S1 | Missing Authorization: CRUD المنتجات بلا أي middleware | `routes/web.php:42` | Critical | `auth` + Policy/Middleware |
| S2 | `isAdmin` يرجع 401 للمسجّل غير الإداري و`redirect()->back()` للزائر | `Middleware/isAdmin.php:23-29` | Medium | 403 / redirect للـ login |
| S3 | لا Rate Limiting على تسجيل الدخول | `routes/web.php:26` | Medium | `throttle` |
| S4 | التسجيل لا يتحقق من تفرّد البريد | `AuthController.php:47` | Medium | `unique:users` |
| S5 | قاعدة `mimes:jpg, jpeg, png, webp` فيها مسافات | `ProductController.php:41,90` `CategoryController.php:28,62` | Medium | إزالة المسافات + `image` |
| S6 | لا حدّ لحجم الصور المرفوعة | نفس المواضع | Medium | `max:2048` |
| S7 | أسماء ملفات `time().ext` (تصادم/تنبؤ) | `ProductController.php:46,97` `CategoryController.php:33,71` | Low | UUID |
| S8 | حذف الصورة الافتراضية المشتركة (`'default_image.jpg'` بحرف صغير) | `ProductController.php:101` `CategoryController.php:73` | Medium | مقارنة غير حساسة لحالة الأحرف |
| S9 | `category_id` / السعر بلا تحقق | `ProductController.php:36-42,57` | Medium | `exists` + `min/max` |
| S10 | `Product::find()` بلا فحص null → 500 | `ProductController.php:77,93,99,124` `ShopController.php:26,51` `CategoryController.php:21,48,65` | Low | Route Model Binding |
| S11 | `LIKE "%$search%"` — إدخال المستخدم داخل نمط LIKE | `HomeController.php:19` | **High (SQL Injection)** | Bindings |
| S12 | `{!! !!}` / XSS في Blade | `resources/views` | High | `{{ }}` |
| S13 | Mass Assignment | Models | High | `$fillable` |
| S14 | CSRF مفقود في نماذج | `admin/dashboard.blade.php:20` `user/home.blade.php:25` | Medium | `@csrf` |
| S15 | `APP_DEBUG=true` | `.env.example:4` | High | `false` |
| S16 | Security Headers ناقصة | `public/.htaccess` | Medium | إضافة Headers |
| S17 | لا `.htaccess` يمنع PHP في `storage/app/public` | `storage/app/public` | Medium | إنشاء الملف |
| S18 | حزم Composer ضعيفة/قديمة: `laravel/framework v10.48.20` + 63 ثغرة معروفة في الـ lock | `composer.lock` | Critical | `composer update` / ترقية |
| S19 | `$request->input('search')` يعيد القيمة في الواجهة | `HomeController.php:16` | Low | — |

---

## 3. التحقق والتفكير النقدي (Task 4)

### 3.1 نتائج مؤكدة (Confirmed) — السبب الفعلي والأثر

| # | الإثبات (اختبار فشل على الكود الأصلي) | السبب الفعلي | الأثر الفعلي على المشروع | الخطورة بعد التحقق |
|---|---|---|---|---|
| **S1** | `ProductAuthorizationTest`: الزائر أنشأ منتجاً (`assertDatabaseCount(0)` فشل)، وعدّل سعراً من 100 إلى 1، وحذف منتجاً؛ و`GET /products` عرض لوحة الإدارة بأزرار Edit/Delete لأي زائر | `Route::resource('products', ...)` مسجّل خارج أي `middleware('isAdmin')` بينما `categories` محمية. ملاحظة: الـ CSRF لا يمنع المهاجم لأنه يجلب التوكن من جلسته هو | أي شخص على الإنترنت يغيّر الأسعار أو يحذف كتالوج المتجر | **Critical** (أخطر ما في المشروع: لا يحتاج حساباً) |
| **S2** | `test_regular_user_gets_403...` أرجع **401**؛ والزائر لـ `/dashboard` أُعيد لـ `back()` بدل الـ login | `abort(401)` خاطئ دلالياً (401 = غير مصادَق) | لا تسريب، لكن سلوك مضلِّل | **Low** |
| **S3** | 6 محاولات خاطئة متتالية كلها 302 ولا 429 | لا `throttle` على `POST /login` | Brute-force على كلمات المرور (الحد الأدنى 8 فقط) | **Medium** |
| **S4** | التسجيل ببريد موجود: لا خطأ validation (سيرمي `QueryException` 500 على MySQL) | لا قاعدة `unique` | 500 + تسريب غير مباشر لوجود الحساب عبر رسالة الخطأ في وضع debug | **Medium** (Low بدون debug) |
| **S5** | رفع `png/jpeg/webp` رُفض؛ المقبول `.jpg` فقط | المسافات في `mimes:jpg, jpeg, png, webp` تجعل Laravel يقارن `" png"` | **ليست ثغرة بل عيب وظيفي**: الأدمن لا يستطيع رفع PNG/WebP رغم أن القاعدة تقصد السماح. (رفض ملف `.php` تحقق منه: يُرفض ✔) | **Medium** (Functional) |
| **S6** | صورة 9000KB قُبلت | لا `max` | استهلاك تخزين / DoS بطيء (حدّ PHP الافتراضي 2MB–8MB يخفّف) | **Low** |
| **S7** | رفعان في نفس الثانية أنتجا ملفاً واحداً | `time()` كاسم | ملف يستبدل آخر → صورة منتج خاطئة | **Low** |
| **S8** | `test_updating_a_product_image_does_not_delete_the_shared_default_image` فشل: الملف `Default_image.jpg` حُذف | `'Default_image.jpg' !== 'default_image.jpg'` دائماً true | تحديث صورة منتج واحد يكسر صورة **كل** المنتجات/التصنيفات التي تستعمل الافتراضية | **Medium** (فقدان بيانات) |
| **S9** | `category_id=9999` قُبل (بلا خطأ validation)، وسعر `-5` و`1,000,000` قُبلا | لا `exists` ولا `min/max` | على MySQL: 500 بخطأ FK أو overflow `decimal(8,2)`؛ أسعار سالبة | **Medium** |
| **S10** | `GET /shops/9999` و`/products/9999/edit` و`DELETE /products/9999` أعادت **500** بدل 404 | `find()` يعيد null ثم استدعاء على null | صفحات خطأ 500 ومسارات استكشاف مزعجة، وتسريب stack trace عند `APP_DEBUG=true` | **Low** |
| **S11'** | حذف منتج لا يحذف ملف صورته (`test_deleting_a_product_removes_its_image_file` فشل) | `$product->image` غير موجودة؛ العمود `product_image` | تراكم ملفات يتيمة على القرص | **Low** |
| **S18** | مطابقة `composer.lock` مع قاعدة الثغرات: **63 ثغرة** (33 في `laravel/framework`، 7 `symfony/http-foundation`، 5 `symfony/routing`...) | الـ lock مثبّت على `v10.48.20`، وLaravel 10 **انتهى دعمه** (فبراير 2025) | انظر 3.3: كثير منها غير قابل للاستغلال في هذا التطبيق، لكن الإطار نفسه خارج الدعم | **High** (Needs fix لكن بترقية الإطار) |

### 3.2 نتائج مرفوضة أو مبالَغ فيها (False Positives)

| # | ادعاء الـ Agent | ما وجدته بعد التحقق | الحكم |
|---|---|---|---|
| **S11 (SQL Injection)** | High: `LIKE "%$search%"` تبدو حقناً | `Product::where('name','like', "%$search%")` تمرّر القيمة كـ **binding** (PDO) وليس بالدمج داخل SQL. اختبار `search=zzz' OR 1=1 --` لم يُرجع شيئاً **حتى على الكود الأصلي** ✔. المشكلة الحقيقية فقط أن `%` و`_` تُعامل كـ wildcards (سلوك بحث خاطئ وليس ثغرة) | **False Positive** كـ SQLi → **Low** (wildcards) |
| **S12 (XSS)** | High | لا يوجد أي `{!! !!}` في الـ Views؛ كل المخرجات بـ `{{ }}` (escaped). اختبار `<script>` في اسم المنتج يعرض `&lt;script&gt;` على الكود الأصلي | **False Positive** |
| **S13 (Mass Assignment)** | High | `User::$fillable = [name,email,password]` — `role` غير موجود فيه، وتخزين التسجيل يمرّر 3 حقول صراحةً. اختبار إرسال `role=admin` عند التسجيل أنتج مستخدماً عادياً على الكود الأصلي | **False Positive** |
| **S14 (CSRF)** | Medium | النماذج الحقيقية كلها فيها `@csrf`؛ النموذجان المذكوران `action="#"` شكليان (Contact) ولا يرسلان شيئاً | **False Positive** |
| **S15 (`APP_DEBUG=true`)** | High | الملف `.env.example` (قالب) و`.env` الحقيقي في `.gitignore`. قيمة الإنتاج لا تُعرف من المستودع | **Needs validation**: فحص `.env` على الخادم |
| **S16 (Headers)** | Medium | غياب Headers ليس ثغرة قابلة للوصول بحد ذاته؛ والـ Skill توصي بـ `X-XSS-Protection` وهو **مُلغى** (Deprecated) في المتصفحات الحديثة (OWASP توصي بـ CSP) | **Hardening** (بلا خطورة) |
| **S17 (`storage/.htaccess`)** | Medium | الرفع يمرّ بـ `mimes`/`image` ويحفظ باسم يولّده التطبيق؛ وملف `.php` يُرفض (اختبار ✔). ولا يوجد Apache في طريقة تشغيل المشروع الموثّقة | **Hardening** |
| **S19** | Low | الإخراج مُهرَّب بـ Blade | **False Positive** |
| **جزء من S18** | 33 ثغرة في `laravel/framework` | غير قابلة للاستغلال هنا: *PostgreSQL SQL injection* (المشروع MySQL/SQLite)، *Token-based API guard* (لا يستعمل `auth:token`)، *TrustProxies/X-Forwarded-Prefix* (لا proxies موثوقة مضبوطة)، *Blade dynamic components* (لا يستعملها)، *distinct/Rule::exists* (غير مستعملة) | **مبالغ فيها** (قابلية الاستغلال منخفضة، المخاطرة الحقيقية = إطار EOL) |

### 3.3 تحقق ناقص (Needs validation)

- **الحزم:** لم أستطع تشغيل `composer audit` الرسمي، وطابقت يدوياً. أعد الفحص على جهاز متصل: `composer audit`.
- **`APP_DEBUG` في الإنتاج** (S15).
- **حذف التصنيف يحذف منتجاته بالـ CASCADE** (`foreign('category_id')->onDelete('cascade')`) وملفات صورها تبقى يتيمة. هل هذا السلوك مقصود تجارياً؟ لم أغيّره.

---

## 4. الأولوية

1. **S1** — أي زائر يدير المنتجات (Critical، بلا مصادقة)
2. **S18** — إطار Laravel 10 خارج الدعم (High، ويحتاج قراراً بالترقية)
3. **S8 / S9** — فقدان بيانات وتجاوز التحقق (Medium)
4. **S3 / S4** — Brute-force وخطأ 500 عند التسجيل (Medium)
5. **S5 / S6 / S7** — منظومة الرفع (Medium/Low)
6. **S2 / S10 / S11'** — جودة الاستجابات (Low)

---

## 5. الإصلاحات المنفّذة (Task 5)

| المشكلة | الإصلاح | Commit |
|---|---|---|
| S1 + S2 | `->middleware('isAdmin')` على `products`؛ `isAdmin`: الزائر → `/login`، غير الإداري → **403** | `401970b` |
| S3 | `throttle:5,1` على الدخول و`throttle:10,1` على التسجيل | `6fe4a72` |
| S4 | `unique:users,email` + `max` على التسجيل | `a95581c` |
| S5–S9، S11' | خدمة `ImageStorage` (UUID، لا حذف للصورة الافتراضية بمقارنة `strcasecmp`، حذف الصورة عند حذف المنتج) + `ProductRequest` (`image|mimes:jpg,jpeg,png,webp|max:2048`، `exists:categories,id`، `min:0|max:99999.99`) | `3fff3ff` |
| S6–S9 للتصنيفات | `CategoryRequest` + `ImageStorage` + Route Model Binding | `99b1b97` |
| S10 + wildcards | Route Model Binding (404)، تهريب `% _` في البحث بـ `ESCAPE` | `556c0a6` |

## 6. إعادة الفحص بعد الإصلاح

| المؤشر | قبل | بعد |
|---|---|---|
| اختبارات فاشلة | 25 من 37 | **0 من 37** (108 assertion) |
| مسارات كتابة بلا حماية (غير login/register/logout) | 3 (`products` POST/PUT/DELETE) | **0** |
| ثغرات مؤكدة | 1 Critical + عدة Medium/Low (جدول 3.1) | **0 مفتوحة في الكود** |
| ثغرات حزم (مطابقة الـ lock) | 63 | 30 بعد `composer update` ضمن `^10` — **كلها `laravel/framework` 10.x**، لا تُغلق إلا بترقية الإطار |

### ما لم أُصلحه عمداً (ولماذا)
- **ترقية Laravel 10 → 12**: تغيير كبير خارج نطاق "إصلاح المشاكل المكتشفة" وشرط الواجب يمنع تعديلات غير مرتبطة. الأمر الموصى به: `composer update` ثم التخطيط للترقية.
- **`composer.lock` لم يُحدَّث في المستودع**: لا أستطيع توليد lock حقيقي دون Packagist. التحديث الفعلي يتم بتشغيل `composer update` على جهازك (خطوة موثّقة في `IMPROVEMENTS.md`). تحققت من أثره على بيئتي المحلية فقط (63 → 30).
- Hardening: `X-Frame-Options`/CSP، `.htaccess` للتخزين، `APP_DEBUG` في القالب.
