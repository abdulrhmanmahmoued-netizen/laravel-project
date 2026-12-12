# تقرير الاختبارات وضمان الجودة — TESTING_REPORT

**الـ Skill:** `laravel-testing` (هيكلة Feature Tests، Factories، HTTP/DB assertions، fakes للتخزين).
**الإطار:** PHPUnit 10.5 (الموجود في المشروع)، قاعدة SQLite في الذاكرة (`phpunit.xml` بعد تفعيل السطرين المعلَّقين).

## 1. الوضع الأصلي
اختباران افتراضيان فقط (`ExampleTest` ×2) يتحققان أن `/` يعيد 200. لا Factories للـ Category/Product، و`UserFactory` معطوب (`remember_token` غير موجود في الجدول).

## 2. ما أُضيف (35 اختباراً، 5 ملفات)
| الملف | يغطي | عدد |
|---|---|---|
| `Security/ProductAuthorizationTest` | زائر/مستخدم/أدمن على CRUD المنتجات و`/dashboard` | 8 |
| `Security/AuthenticationTest` | rate limit، دخول ناجح، redirect الأدمن، بريد مكرر، تجاهل `role` في التسجيل | 5 |
| `UploadAndDataIntegrityTest` | PNG/JPEG/WebP، رفض غير الصور، الحجم، أسماء فريدة، الصورة الافتراضية، حذف الصورة، `category_id`، السعر، 404 | 11 |
| `SearchAndPaginationTest` | البحث، pagination مع `search`، wildcards، SQLi، XSS | 5 |
| `Performance/QueryBudgetTest` | ميزانية الاستعلامات (بدون N+1) وcache التصنيفات وإبطاله | 6 |

اختبارات **انحدار** تنجح قبل الإصلاح وبعده عمداً (تحمي من أن يسبّب الإصلاح ضرراً): رفض ملف `.php`، حقن SQL، XSS، تجاهل `role=admin`، حذف المنتج لا يمسّ الصورة الافتراضية.

## 3. النتائج
| | قبل الإصلاح (`3bfbe3b`) | بعد الإصلاح |
|---|---|---|
| الاختبارات | 37 | 37 |
| الناجحة | 12 | **37** |
| الفاشلة | **25** | **0** |
| Assertions | 84 | 108 |

الفاشلة قبل الإصلاح محفوظة في `docs/benchmarks/tests-before-fixes.txt`. الأمر: `vendor/bin/phpunit`.

## 4. ما تعلمته من الاختبارات (تفكير نقدي)
- اختبارات أولى كانت **ناجحة لسبب خاطئ**: اختبار "لا تُحذف الصورة الافتراضية" نجح على الكود الأصلي لأن رفع PNG كان يُرفض أصلاً بسبب خطأ `mimes`. اكتشفت ذلك وغيّرت الاختبار ليستعمل `.jpg` فظهر الخطأ الحقيقي. **الاختبار الذي لا يفشل مرة على الأقل لا يثبت شيئاً.**
- ادعاء SQL Injection من الفحص **سقط** باختبار واحد، وكذلك XSS وMass Assignment.

## 5. ما لم يُغطَّ
- لا اختبارات متصفح (Dusk) ولا اختبارات حمل.
- الاختبارات على SQLite؛ سلوك MySQL (مثل قيود FK) غير مختبر هنا.
- لا تغطية (coverage) مُقاسة لعدم توفر Xdebug/PCOV في بيئتي.
