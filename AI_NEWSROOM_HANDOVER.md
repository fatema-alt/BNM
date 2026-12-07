# AI Newsroom — Handover & Production Guide

## 1. Architecture Summary
The **AI Newsroom** module is integrated directly inside `D:\office-projects\bangladesh-news-media` (Laravel `12.75.0`, PHP `8.2.12`, Filament `v3.3.61`), reusing existing `Article`, `Category`, `Tag`, `User`, `storage/app/public`, sitemaps, and `NewsArticle` JSON-LD templates.

### Pipeline Flow
1. **Scheduler (`routes/console.php`)** runs `ai-newsroom:scan-sources` every minute (`withoutOverlapping()`).
2. **`SourceMonitorService` & `ScanNewsSourceJob`** acquire an atomic `Cache::lock`, validate URLs via `UrlSecurityValidator` (SSRF protection), parse RSS/Atom/JSON via `FeedParserService`, and deduplicate via `DuplicateDetectionService` (`AiNewsEvent` grouping).
3. **`ProcessSourceArticleJob` & `AutonomousPipelineService`** run:
   - Content Rights Policy check (`authorized | licensed | creative_commons | public_domain`)
   - AI Fact Extraction & Verification (with `<untrusted_source_data>` prompt-injection delimiters)
   - Exception Gate (holds contradictory, unverified, insufficient-rights, or low-reliability high-impact items in `ai_news_exception_queue`)
   - Original AI Article Writing (`OpenAiTextProvider`, `GeminiTextProvider`, or `MockTextProvider`)
   - AI Editorial Illustration (`OpenAiImageProvider` or `MockImageProvider`, with retries & fallback)
   - Category Mapping (`CategoryMapperService` keyword rules + AI suggestion + defaults)
   - SEO Metadata (`SeoGeneratorService` + `Article` fields + `Tag` sync)
   - Auto-Publish (`full_auto`) or Review Hold (`review_required`) + Admin Database Notifications

---

## 2. Database Migrations
* `2026_12_07_000003_add_seo_and_ai_fields_to_articles_table.php` — adds `seo_title`, `meta_description`, `focus_keywords`, `canonical_url`, `image_alt`, `source_attribution`, `source_url`, `is_ai_generated`, `ai_image_metadata` to `articles`.
* `2026_12_07_000004_create_ai_newsroom_tables.php` — creates `notifications`, `ai_news_provider_configs`, `ai_news_sources`, `ai_news_source_scans`, `ai_news_events`, `ai_news_source_articles`, `ai_news_processing_jobs`, `ai_news_fact_checks`, `ai_news_generation_logs`, `ai_news_image_generations`, `ai_news_automation_rules`, `ai_news_exception_queue`, `ai_news_api_usage`, and `ai_news_audit_logs`.

---

## 3. Configuration Guides

### AI Provider Setup (`/admin/ai-news-provider-configs`)
1. Open **AI Newsroom → AI Providers** and click **New ai news provider config**.
2. Create one **Text Generation** config (`openai` with `gpt-4o-mini` / `gpt-4o`, or `gemini` with `gemini-2.5-flash`) and paste your API key (stored encrypted via Laravel's `encrypted` cast).
3. Create one **Image Generation** config (`openai` with `dall-e-3`, or `mock` for offline/SVG editorial illustrations).
4. Mark each as **Is default** and **Is active**, and set **Monthly budget usd**.

### RSS / API Source Setup (`/admin/ai-news-sources`)
1. Open **AI Newsroom → News Sources** and click **New ai news source**.
2. Enter **Website URL** and **Feed URL** (or **API Endpoint** + **API Key** for licensed APIs).
3. Set **Permission Status**: only `Authorized`, `Licensed`, `Creative Commons`, or `Public Domain` sources are permitted for AI rewriting; `Unknown` / `Restricted` / `Metadata Only` sources retain metadata/links only.
4. Choose **Target Language** (`bn` or `en`), **Publishing Mode** (`Full Auto Publish`, `Review Required`, or `Disabled`), **Scan Interval** (`5`–`60` min), and **Writing Style**.

---

## 4. Queue Worker & Scheduler Setup (VPS / Production)
Run Laravel's scheduler via cron every minute:
```cron
* * * * * cd /var/www/bnm && php artisan schedule:run >> /dev/null 2>&1
```
Run a dedicated Supervisor worker for the `ai-newsroom` and `default` queues:
```ini
[program:bnm-ai-worker]
command=php /var/www/bnm/artisan queue:work --queue=ai-newsroom,default --sleep=3 --tries=3 --timeout=120
autostart=true
autorestart=true
numprocs=2
user=www-data
```
*(Locally on Windows, run `php artisan queue:work --queue=ai-newsroom,default` or `php artisan ai-newsroom:scan-sources --sync`.)*

---

## 5. Security Controls Implemented
* **Encrypted Credentials:** `api_key` on both `ai_news_sources` and `ai_news_provider_configs` uses Laravel's `encrypted` Eloquent cast and `$hidden`.
* **SSRF Protection:** `UrlSecurityValidator` blocks non-HTTP(S) schemes, `localhost`, `.local`/`.internal` hosts, private/reserved IPv4 & IPv6 ranges, DNS-resolved private IPs, and validates redirect `Location` headers.
* **Prompt Injection Defense:** Untrusted source text is HTML-stripped and wrapped inside `<untrusted_source_data>` delimiters with explicit system-level ignore-directives rules.
* **Secret Redaction:** API keys are never written to `ai_news_generation_logs` or `ai_news_audit_logs`.

---

## 6. Known Limitations
* **Mock Providers by Default:** Until you add a live OpenAI or Gemini API key in **AI Providers**, `AiProviderFactory` falls back to `MockTextProvider` and `MockImageProvider`.
* **GD/Imagick Extension:** Local Windows XAMPP PHP 8.2 did not have `gd` enabled; `MockImageProvider` outputs SVG, while `OpenAiImageProvider` saves PNG binary directly via `Storage::disk('public')` (no GD required).

---

## 7. Production Deployment Checklist
- [ ] Run `php artisan migrate --force` and `php artisan storage:link`
- [ ] Add live OpenAI/Gemini API keys in **AI Newsroom → AI Providers**
- [ ] Configure Supervisor queue worker (`--queue=ai-newsroom,default`) and cron `* * * * * php artisan schedule:run`
- [ ] Verify `APP_URL` and `QUEUE_CONNECTION` (`database` or `redis`) in `.env`
- [ ] Test one authorized feed using **Scan Now** and verify `/news-sitemap.xml`
