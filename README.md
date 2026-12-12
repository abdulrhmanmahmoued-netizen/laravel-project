# Laravel E-Commerce App — Audited Edition (WEBC3301 Assignment)

مشروع مفتوح المصدر من GitHub ([Basem3sam/laravel-ecommerce-app](https://github.com/Basem3sam/laravel-ecommerce-app)) خضع لدورة تدقيق كاملة باستخدام **5 Agent Skills**: اختيار المشروع، تثبيت الـ Skills، الفحص، التحقق النقدي، الإصلاح والقياس.

| الملف | المحتوى |
|---|---|
| [SECURITY_REPORT.md](SECURITY_REPORT.md) | ثغرات مؤكدة/مرفوضة (False Positives) وإصلاحاتها |
| [PERFORMANCE_REPORT.md](PERFORMANCE_REPORT.md) | قياسات قبل/بعد (استعلامات، زمن، ذاكرة) |
| [DATABASE_REPORT.md](DATABASE_REPORT.md) | المخطط، العلاقات، الـ indexes، EXPLAIN |
| [CODE_REVIEW_REPORT.md](CODE_REVIEW_REPORT.md) | المعمارية وجودة الكود |
| [TESTING_REPORT.md](TESTING_REPORT.md) | 37 اختباراً (25 كانت تفشل قبل الإصلاح) |
| [IMPROVEMENTS.md](IMPROVEMENTS.md) | الملخص والتوصيات |
| [CLAUDE.md](CLAUDE.md) | قواعد العمل مع المشروع |
| `.claude/skills/` + [skills/INSTALLED_SKILLS.md](skills/INSTALLED_SKILLS.md) | الـ Skills الخمس ومصادرها |
| `docs/benchmarks/` + `scripts/` | القياسات الخام وسكربتاتها |

## التشغيل السريع
```bash
composer install && cp .env.example .env && php artisan key:generate
# SQLite محلياً: DB_CONNECTION=sqlite و DB_DATABASE=/absolute/path/database/database.sqlite ثم:
php artisan migrate:fresh --seed     # admin@example.com / password + 1000 منتج
vendor/bin/phpunit                   # 37 tests
```
تاريخ التعديلات: `git log --oneline` (كل إصلاح في commit مستقل، والـ commits الأصلية للمؤلف محفوظة).

---

# Laravel E-Commerce App

This is a Laravel-based e-commerce web application that includes user authentication, admin management, product and category management, and a shopping interface.

## 🚀 Features

- User registration and login
- Admin dashboard for managing products and categories
- Product catalog for browsing
- MVC architecture with Laravel
- RESTful routing
- Authentication and session management

## 🛠 Setup Instructions

### 1. Clone the repository
```bash
git clone https://github.com/basem3sam/laravel-ecommerce-app.git
cd laravel-ecommerce-app
```

### 2. Install dependencies
```bash
composer install
npm install && npm run dev
```

### 3. Configure environment
```bash
cp .env.example .env
php artisan key:generate
```
Update the .env file with your database and mail settings.

### 4. Run migrations
```bash
php artisan migrate
```

### 5. Serve the app
```bash
php artisan serve
```

### 🧪 Testing
```bash
php artisan test
```

📜 License
This project is open-source and available under the [MIT license](LICENSE).
