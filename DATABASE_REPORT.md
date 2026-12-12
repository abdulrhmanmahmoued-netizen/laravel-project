# تقرير قاعدة البيانات — DATABASE_REPORT

**الـ Skill:** `laravel-database-optimization` (قواعد: eager loading، indexes، caching، naming، data) — المشروع: 3 جداول (`users`, `categories`, `products`) وعلاقة `Category hasMany Product`.
**مصدر البيانات:** `database/migrations/*` في commit `c7804d9`، و`EXPLAIN QUERY PLAN` على بيانات الـ seeder (1000 منتج).

## 1. المخطط (Schema)
| الجدول | أعمدة مهمة | ملاحظات |
|---|---|---|
| `users` | `email` unique، `role` string default `'user'` | لا يوجد `remember_token` |
| `categories` | `category_name`, `category_image` | — |
| `products` | `category_id` FK → `categories.id` **ON DELETE CASCADE**، `price decimal(8,2)` | بدون index على الاسم |

العلاقات في Eloquent صحيحة: `Category::products(): HasMany` و`Product::category(): BelongsTo`، و`$fillable` معرّف في كل Model.

## 2. نتائج الـ Agent الخام (Task 3)
| # | Issue | File & Line | Severity (Agent) | Suggested Solution |
|---|---|---|---|---|
| D1 | N+1 على علاقة `category` | `ShopController.php:15-17` ... | High | `with()` |
| D2 | FK بلا index | `create_products_table.php:17-18` | High | index |
| D3 | `LIKE '%x%'` بلا index | `HomeController.php:19` | Medium | Full-text |
| D4 | عمود `remember_token` مفقود في `users` | `create_users_table.php` | Medium | إضافة العمود |
| D5 | `onDelete('cascade')` يحذف المنتجات بصمت | `create_products_table.php:18` | Medium | `restrictOnDelete`/Soft deletes |
| D6 | `role` نص حر بدون قيد | `create_users_table.php:20` | Low | enum / check |
| D7 | `Category::all()` بلا حدود | `CategoryController.php:12` | Low | paginate |
| D8 | `price decimal(8,2)` وأقصى 999,999.99 بينما لا يوجد تحقق | `create_products_table.php:16` | Medium | قيود في الـ Validation |
| D9 | عدم وجود Seeders/Factories | `database/` | Low | إضافتها |

## 3. التحقق
| # | الحكم | الدليل |
|---|---|---|
| D1 | **مؤكد** | انظر `PERFORMANCE_REPORT.md` (5→3 استعلامات، ثم 1001→2 عند 1000 عنصر) |
| D2 | **False Positive على MySQL** | InnoDB ينشئ index للـ FK تلقائياً. على SQLite: `SCAN products` ثم بعد الـ index `SEARCH ... USING INDEX`، لكن الفرق 0.0197 ms → 0.0165 ms لكل استعلام (1000 صف) = لا يُذكر. لم أضفه |
| D3 | **Needs validation** | `EXPLAIN` يؤكد `SCAN products` لكن على 1000 صف لا أثر |
| D4 | **مؤكد (Low)** | `UserFactory` (الافتراضية من Laravel) انهارت: `table users has no column named remember_token` (أول ما أخفق في تشغيل الـ Seeder). تسجيل الدخول العادي يعمل لأن "Remember me" غير مستخدم |
| D5 | **Needs validation** | سلوك تجاري: حذف تصنيف يحذف كل منتجاته (والصور تبقى يتيمة). لم أغيّره دون قرار من صاحب المنتج |
| D6 | **Hardening** | القيمة تُضبط من الكود فقط (غير `fillable`) |
| D7 | **Hardening** | 20 تصنيفاً؛ تُخزَّن الآن في cache |
| D8 | **مؤكد** | اختبار `test_product_price_must_be_positive_and_fit_the_column` فشل (سعر −5 ومليون قُبلا) |
| D9 | **مؤكد (Low)** | غياب Factories للـ Category/Product منع كتابة اختبارات |

## 4. الإصلاحات
| المشكلة | الإصلاح | Commit |
|---|---|---|
| D1 | Eager loading + cache للتصنيفات | `556c0a6`, `99b1b97` |
| D8 | `price`: `min:0\|max:99999.99`، `category_id`: `exists:categories,id` | `3fff3ff` |
| D4، D9 | `CategoryFactory` و`ProductFactory` و`DatabaseSeeder` (1000 منتج)، وإصلاح `UserFactory` وحالة `admin()` | `8cd03f6`, `fd07535`, `3bfbe3b` |

**غير منفّذ عمداً:** D2 (لا حاجة على MySQL)، D3، D5 (قرار تجاري)، D6، D7، وإضافة migration لـ `remember_token` (D4 على مستوى المخطط — موصى به في `IMPROVEMENTS.md`).

## 5. قياسات
`docs/benchmarks/explain-query-plans.txt`:
```
select * from products where category_id = 3 limit 5   => SCAN products
  with index                                           => SEARCH products USING INDEX (category_id=?)
no index 0.0197 ms/query  |  with index 0.0165 ms/query
```
