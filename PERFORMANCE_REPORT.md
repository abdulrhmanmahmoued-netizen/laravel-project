# تقرير الأداء — PERFORMANCE_REPORT

**المشروع:** Basem3sam/laravel-ecommerce-app (Laravel 10، PHP 8.3، SQLite محلياً)
**الـ Skills:** `laravel-database-optimization` و`laravel-best-practices` (قواعد `db-performance` و`caching`) — راجع `skills/INSTALLED_SKILLS.md`
**أرقام الأسطر:** للكود الأصلي (commit `c7804d9`).

## 1. منهجية القياس
- **البيانات:** `php artisan migrate:fresh --seed` ينتج 20 تصنيفاً و1000 منتج ومستخدم admin (seeder ثابت `seed(42)`).
- **القياس:** `scripts/benchmark.php <label>` يشغّل الطلبات داخل الـ HTTP kernel (بدون شبكة) 20 مرة بعد 2 warm-up، ويسجّل **عدد استعلامات DB** و**الوسيط بالـ ms** و**ذروة الذاكرة**. النتائج الخام: `docs/benchmarks/before.json` و`after.json`.
- **قياسان إضافيان:** `scripts/scalability.php` (تأثير حجم الصفحة) و`scripts/upload_memory.php` (ذاكرة الرفع).
- **تنبيه صريح:** صفحات المشروع تعرض 3–5 منتجات فقط، لذلك فروق الزمن في الأطلب الفعلية صغيرة (ضمن ضوضاء القياس). الفرق الحقيقي في **عدد الاستعلامات** وفي **سلوك النمو** (قسم 4).

## 2. نتائج الـ Agent الخام (Task 3)
| # | Issue | File & Line | Severity (Agent) | Suggested Solution |
|---|---|---|---|---|
| P1 | N+1: تحميل `category` لكل منتج داخل الـ View | `ShopController.php:15-17,26` `HomeController.php:19-29` `ProductController.php:17` | High | Eager Loading `with('category')` |
| P2 | قائمة التصنيفات تُقرأ في كل طلب ولا تُخزَّن | `ShopController.php:21` | Medium | `Cache::remember` |
| P3 | `Category::all()` بدون pagination | `CategoryController.php:12` | Medium | paginate |
| P4 | `paginate()` ينفّذ `COUNT(*)` في كل صفحة | `ShopController.php:16` | Low | `simplePaginate` |
| P5 | لا index على `products.category_id` | `create_products_table.php:17-18` | High | إضافة index |
| P6 | `LIKE '%x%'` لا يستفيد من index | `HomeController.php:19` | Medium | Full-text |
| P7 | `file_get_contents()` يقرأ الصورة كاملة في الذاكرة قبل التخزين | `ProductController.php:47,105` `CategoryController.php:34,77` | Medium | `putFile` (streaming) |
| P8 | `Product::find($id)` مكرر ثلاث مرات في `update` | `ProductController.php:93,99` | Low | استعلام واحد |
| P9 | روابط الـ pagination تفقد معامل `search` | `HomeController.php:19` | Low | `withQueryString()` |
| P10 | لا حماية من N+1 مستقبلاً | `AppServiceProvider.php:21` | Low | `Model::preventLazyLoading()` |

## 3. التحقق (Task 4)
| # | الحكم | الدليل |
|---|---|---|
| P1 | **مؤكد — Medium** | `QueryBudgetTest` (4 اختبارات) فشلت: `/shops`=5 استعلامات لصفحة من 3 منتجات (2 أساسية + 3 للتصنيفات). الشدة Medium لا High لأن الصفحة 3–5 عناصر؛ تصبح High إذا كبر حجم الصفحة (قسم 4) |
| P2 | **مؤكد — Low** | استعلام واحد صغير لكنه متكرر؛ `test_category_list_is_cached` فشل |
| P3 | **Hardening** | عدد التصنيفات صغير بطبيعته (20)، صفحة إدارة |
| P4 | **False Positive** | `simplePaginate` يحذف أرقام الصفحات من الواجهة (تغيير سلوك)، والـ COUNT على 1000 صف ~ مجاني |
| P5 | **False Positive على MySQL** | المشروع يستهدف MySQL (`.env.example`) وفيه `foreign('category_id')` وInnoDB **ينشئ index تلقائياً للمفتاح الأجنبي**. على SQLite (بيئتي) قست: `SCAN` → `SEARCH`، لكن الزمن 0.0197 → 0.0165 ms لكل استعلام فقط (`docs/benchmarks/explain-query-plans.txt`). لم أضفه |
| P6 | **Needs validation** | لا يستفيد B-Tree من `%x%`؛ يلزم Full-text فقط إذا تجاوز الجدول مئات آلاف الصفوف. لا دليل على الحاجة عند 1000 |
| P7 | **مؤكد — Medium** | القياس: ذاكرة ذروة = حجم الملف تماماً (2→2.01MB، 32→32.01MB) |
| P8 | **مؤكد — Low** | حُلّ ضمناً بـ Route Model Binding |
| P9 | **مؤكد (وظيفي)** | `test_search_pagination_links_keep_the_search_term` فشل: الصفحة 2 تعرض كل المنتجات بدل نتائج البحث |
| P10 | **وقائي** | لا يغيّر شيئاً اليوم؛ يمنع تراجعاً لاحقاً |

## 4. القياسات قبل/بعد (حقيقية، من `docs/benchmarks/`)

### 4.1 عدد استعلامات DB والزمن (وسيط 20 تشغيلة)
| Endpoint | Queries قبل | Queries بعد | Median قبل | Median بعد |
|---|---|---|---|---|
| `/shops` | 5 | **3** | 2.26 ms | 2.03 ms |
| `/shops?page=7` | 5 | **3** | 2.55 ms | 2.03 ms |
| `/Search?search=a` | 7 | **3** | 3.03 ms | 2.35 ms |
| `/Categories/1/products` | 8 | **3** | 3.01 ms | 2.21 ms |
| `/products` (admin) | 5 | **3** | 2.61 ms | 2.11 ms |
| `/Categories` | 1 | **0** (cache) | 1.91 ms | 1.72 ms |
| `/shops/1` | 2 | 2 | 1.57 ms | 1.56 ms |
| `/products/create`، `/dashboard/categories` | 1 | 1 | — | — |

ذروة الذاكرة لكل طلب 0.15–0.16MB قبل وبعد (لا فرق جوهري).

### 4.2 التوسّع مع حجم الصفحة (`scripts/scalability.php`)
| حجم الصفحة | قبل (lazy) | بعد (eager) |
|---|---|---|
| 3 | 4 استعلامات — 0.39 ms | 2 — 0.22 ms |
| 25 | 26 — 2.55 ms | 2 — 0.41 ms |
| 100 | 101 — 9.65 ms | 2 — 1.03 ms |
| 500 | 501 — 47.43 ms | 2 — 4.36 ms |
| 1000 | **1001 — 102.29 ms** | **2 — 13.10 ms** |

عدد الاستعلامات كان **خطياً** مع حجم الصفحة (N+1)، وأصبح **ثابتاً = 2**.

### 4.3 ذاكرة الرفع (`scripts/upload_memory.php`)
| حجم الملف | قبل | بعد |
|---|---|---|
| 2 MB | +2.01 MB | +0.01 MB |
| 8 MB | +8.01 MB | +0.01 MB |
| 32 MB | +32.01 MB | +0.01 MB |

## 5. الإصلاحات
| المشكلة | الإصلاح | Commit |
|---|---|---|
| P1، P8 | `with('category')` في الـ 4 صفحات؛ في صفحة التصنيف إعادة استعمال الـ Category المحمّل (`setRelation`)؛ Route Model Binding | `556c0a6` |
| P2 | `Category::allCached()` + إبطال الـ cache تلقائياً عند الحفظ/الحذف (Model events) | `99b1b97` |
| P7 | `ImageStorage` يستعمل `putFileAs` (streaming) | `3fff3ff` |
| P9 | `paginate()->withQueryString()` | `556c0a6` |
| P10 | `Model::preventLazyLoading(! production)` | `8bc9e5b` |

## 6. التحقق بعد الإصلاح
`QueryBudgetTest` (6 اختبارات) ناجحة، و**37/37** في الحزمة كاملة.
