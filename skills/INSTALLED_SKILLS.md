# Skills المستخدمة

النسخ الفعلية في `.claude/skills/` (المسار الذي يقرأ منه Claude Code). كلها منسوخة دون تعديل من مستودعات GitHub العامة، وقرأت كل `SKILL.md` قبل الاستعمال؛ هي ملفات Markdown فقط بلا سكربتات تنفيذية.

| # | Skill | الفئة في الواجب | المصدر | ماذا أنتج |
|---|---|---|---|---|
| 1 | `security-audit` | Security Audit | [hexters/laravel-security-audit](https://github.com/hexters/laravel-security-audit) (commit `bb050cd`) | فحص الحزم، أنماط الكود الخطيرة، الرفع، `.htaccess`، الإعدادات → `SECURITY_REPORT.md` |
| 2 | `laravel-owasp-security` | Security Audit (OWASP) | [asyrafhussin/agent-skills](https://github.com/asyrafhussin/agent-skills) (`6c9bfb8`) | خريطة حدود الثقة، قائمة OWASP، قاعدة "أثبت بالاختبار" → `SECURITY_REPORT.md` |
| 3 | `laravel-database-optimization` | Database Optimization + Performance | نفس المستودع | N+1، indexes، caching → `DATABASE_REPORT.md`, `PERFORMANCE_REPORT.md` |
| 4 | `laravel-best-practices` | Code Review & Architecture | [laravel/boost](https://github.com/laravel/boost) (`1caa4f2`) | `CODE_REVIEW_REPORT.md` |
| 5 | `laravel-testing` | Testing & QA | [asyrafhussin/agent-skills](https://github.com/asyrafhussin/agent-skills) | `TESTING_REPORT.md` |

المصادر الأصلية المقترحة في الواجب: Skills.sh وLaravel Official Agent Skills وغيرها (جدول القسم 3 في صفحة الواجب).

## تقييم نقدي للـ Skills
- ممتازة في **إنتاج قوائم فحص**، لكن عدة نتائج مباشرة منها كانت **False Positives** (SQLi، XSS، Mass Assignment، APP_DEBUG، index على FK لـ MySQL، `X-XSS-Protection` المُلغى).
- Skill `laravel-owasp-security` نفسها تنص على "الفشل في بند القائمة = *lead* لا *finding*"، وهذا ما طبّقته.
- لم تكتشف الـ Skills أخطاء المنطق الخاصة بالمشروع (حذف الصورة الافتراضية، خطأ `mimes` بالمسافات) — ظهرت بكتابة الاختبارات.
