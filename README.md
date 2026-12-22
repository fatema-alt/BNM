# Bangladesh News Media (BNM)
### AI-Powered Digital News & Media Publishing Platform

<p align="center">
  <strong>Independent Journalism. Intelligent Publishing. Digital Innovation.</strong>
</p>

<p align="center">
  <a href="https://bangladeshnewsmedia.net">Live Website</a> •
  <a href="https://github.com/fatema-alt/BNM">GitHub Repository</a>
</p>

---

## About Bangladesh News Media

**Bangladesh News Media (BNM)** is a modern digital news publishing platform designed to deliver news, information, and journalism through an intelligent and scalable publishing ecosystem.

Built with Laravel, PHP, and Filament, BNM combines traditional digital journalism with modern automation technologies to simplify newsroom operations, improve editorial workflows, and streamline content distribution.

The platform provides a comprehensive environment for managing news articles, categories, breaking news, live blogs, multimedia content, editorial teams, and audience engagement.

Beyond conventional news publishing, BNM incorporates an AI-powered newsroom that supports automated news discovery, source monitoring, content generation, fact verification workflows, SEO optimization, and editorial review.

The platform also integrates social media distribution, newsletter automation, audience analytics, and advanced administrative controls.

**Our mission:** To build a smarter, more efficient, and technology-driven digital media ecosystem for Bangladesh.

## Core Features

### 1. Digital News Publishing System

A comprehensive content management system designed for modern digital journalism.

- Dynamic news article publishing.
- Bangla and English editions.
- Category and topic management.
- Article tagging and organization.
- Breaking news ticker management.
- Scheduled article publishing.
- Article revisions and editorial history.
- Featured and homepage news placement.
- Multimedia content management.
- Article comments and audience engagement.
- Searchable news archive.
- Dynamic article pages.
- SEO-friendly URL structures.

### 2. AI-Powered Autonomous Newsroom

BNM includes an integrated AI Newsroom designed to automate and assist different stages of news production.

**Automated News Discovery**
- RSS and Atom feed monitoring.
- External news source management.
- Automated source scanning.
- JSON feed and API source support.
- Duplicate news detection.
- News event grouping.
- Automated content processing queues.

**AI Content Generation**
- AI-assisted news writing.
- Original article generation.
- Bangla and English content generation.
- AI fact extraction and verification workflows.
- Automated category mapping.
- SEO title generation.
- Meta description generation.
- Focus keyword generation.
- Editorial illustration generation.

**Editorial Governance**
- Automated publishing workflows.
- Editorial review and approval modes.
- Exception queue for problematic content.
- Source reliability checks.
- Content rights verification.
- Fact-checking records.
- AI generation logs.
- API usage and budget monitoring.
- Administrative notifications.

**Supported AI Providers**
- OpenAI text generation.
- Google Gemini text generation.
- OpenAI image generation.
- Mock providers for development and testing.

The system supports configurable AI providers, allowing administrators to manage provider credentials, activation status, and monthly budgets.

### 3. Intelligent News Source Monitoring

The platform provides centralized management of external news sources.

- Add and manage news sources.
- Configure RSS and Atom feeds.
- Configure API-based sources.
- Schedule automatic source scanning.
- Set scanning intervals.
- Configure publication language.
- Set source permissions.
- Manage publishing modes.
- Monitor source scanning history.
- Track source processing status.

Content rights are considered during automated processing. Sources without appropriate reuse permissions can be restricted to metadata and linking rather than automatic rewriting.

### 4. Advanced Editorial Management

BNM provides an administrative environment for managing newsroom operations.

- Article creation and editing.
- Editorial revision history.
- Content review and moderation.
- Category management.
- Tag management.
- Topic management.
- User and staff management.
- Role-based permissions.
- Audit logs.
- Article scheduling.
- Media library management.

### 5. Live News & Breaking News

Designed to support timely news coverage and ongoing developments.

- Live blog management.
- Live blog entries.
- Breaking news ticker.
- Homepage news slots.
- Featured news management.
- Topic-based news organization.
- Latest news feed.
- Dynamic news updates.

### 6. Social Media Distribution Automation

BNM includes a social distribution system for sharing published news content.

- Automated social post creation.
- Scheduled social media publishing.
- Social post management.
- Distribution queue processing.
- Platform-specific captions.
- AI-assisted social captions.
- Facebook distribution integration.
- OneSignal notification integration.
- Social distribution settings.
- Publishing status management.

The system is designed to reduce repetitive manual publishing tasks and improve content distribution workflows.

### 7. Newsletter & Email Automation

An integrated newsletter management system designed to support audience retention.

**Subscriber Management**
- Newsletter subscriptions.
- Email verification.
- Subscriber management.
- Subscription preferences.
- Unsubscribe management.
- Subscriber backfill functionality.

**Campaign Management**
- Newsletter campaign creation.
- Automated news digest generation.
- Scheduled newsletter campaigns.
- Background email delivery.
- Delivery status tracking.
- Webhook-based delivery event processing.
- Newsletter automation controls.

The system supports automated newsletter workflows while maintaining subscriber verification and preference management.

### 8. Audience Engagement

BNM includes interactive features to improve reader participation.

- Article comments.
- Online polls.
- Poll voting.
- Topic subscriptions.
- Newsletter subscriptions.
- Reader notifications.
- Search functionality.
- Business promotion enquiries.

### 9. Advanced SEO & Search Optimization

The platform includes dedicated tools for search visibility and content discovery.

- SEO title management.
- Meta descriptions.
- Focus keywords.
- Canonical URLs.
- Image alternative text.
- Article structured data.
- XML sitemap generation.
- Google News sitemap generation.
- RSS feeds.
- Bangla and English RSS editions.
- Search-friendly article URLs.
- Redirect management.
- 404 error monitoring.
- Custom robots and ads.txt configuration.

### 10. Multimedia & Creative Studio

BNM provides tools for managing digital media and promotional content.

- Centralized media library.
- Image management.
- Video reels.
- Photocard Studio.
- News promotional graphics.
- Media processing.
- Social media creative preparation.
- Promotional landing page settings.

### 11. Business Promotion Platform

BNM also includes a dedicated business promotion and advertising enquiry system.

- Business promotion landing page.
- Promotion registration.
- Business enquiry collection.
- Availability checking.
- Booking slot management.
- Promotional lead management.
- Administrative lead tracking.

### 12. Advanced Analytics & Administration

A centralized administrative environment for monitoring platform operations.

**Analytics**
- News publishing overview.
- Article performance monitoring.
- Audience activity insights.
- Publishing analytics.

**Administration**
- User management.
- Role and permission matrix.
- Two-factor authentication challenge.
- Administrative audit logs.
- AI Newsroom dashboard.
- AI provider configuration.
- Newsletter management.
- Social distribution management.
- Advertisement placement management.
- Website SEO settings.
- Site configuration.
- Database backup management.

---

## Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+ |
| Framework | Laravel 12 |
| Admin Panel | Filament 3.3 |
| Frontend | Laravel Blade |
| CSS Framework | Tailwind CSS 4 |
| JavaScript | JavaScript ES Modules |
| Build Tool | Vite 7 |
| Database | MySQL / SQLite |
| Cache | Redis / Database |
| Queue Processing | Laravel Queue |
| Search | Laravel Scout / Meilisearch configuration |
| AI Integration | OpenAI / Google Gemini |
| Testing | PHPUnit 11 |
| Dependency Management | Composer & npm |
| Web Server | Nginx |
| Deployment | VPS / GitHub Actions |

---

## System Architecture

BNM follows a modular Laravel architecture with dedicated services for news publishing, AI processing, social distribution, newsletter automation, and administrative operations.

```text
BNM/
│
├── app/
│   ├── Console/
│   │   └── Commands/
│   │
│   ├── Filament/
│   │   ├── Pages/
│   │   └── Resources/
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   │
│   ├── Jobs/
│   │
│   ├── Models/
│   │
│   └── Services/
│       ├── AiNewsroom/
│       ├── Distribution/
│       ├── Media/
│       ├── Portal/
│       └── System/
│
├── bootstrap/
├── config/
│
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
│
├── public/
│
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│
├── routes/
│   ├── web.php
│   └── console.php
│
├── scripts/
├── storage/
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── .github/
│   └── workflows/
│
├── .env.example
├── .env.vps.example
├── composer.json
├── package.json
├── vite.config.js
├── AI_NEWSROOM_HANDOVER.md
├── DEPLOY_VPS.md
└── README.md
```

---

## AI Newsroom Processing Workflow

The AI Newsroom uses a multi-stage processing architecture.

```text
External News Sources
        |
        v
RSS / Atom / JSON / API
        |
        v
Automated Source Monitoring
        |
        v
Feed Parsing & Validation
        |
        v
Duplicate Detection
        |
        v
Content Rights Verification
        |
        v
AI Fact Extraction & Verification
        |
        v
Editorial Exception Gate
        |
        v
Original Article Generation
        |
        v
AI Editorial Illustration
        |
        v
Category & SEO Generation
        |
        v
Editorial Review / Auto-Publishing
        |
        v
Published News Article
        |
        v
Social Distribution & Newsletter
```

The workflow supports automated processing and editorial review, depending on the configured publishing mode and source permissions.

---

## Security Architecture

Security is an important part of BNM's infrastructure.

Implemented security mechanisms include:

- Server-side URL validation.
- SSRF protection.
- IPv4 and IPv6 private-address blocking.
- DNS resolution validation.
- Redirect destination revalidation.
- DNS pinning protections.
- API credential encryption.
- Sensitive credential redaction.
- Prompt injection defense for untrusted source content.
- Role-based access control.
- Two-factor authentication challenge.
- Public endpoint rate limiting.
- Newsletter subscription throttling.
- Comment and poll request throttling.
- Protected administrative operations.
- Audit logging.

These mechanisms help protect the application, its users, and its automated content processing infrastructure.

---

## Getting Started

### 1. Prerequisites

Install the following:

- PHP 8.2 or later.
- Composer.
- Node.js and npm.
- MySQL or SQLite.
- Git.
- Required PHP extensions.

### 2. Clone the Repository

```bash
git clone https://github.com/fatema-alt/BNM.git

cd BNM
```

### 3. Install Dependencies

```bash
composer install

npm install
```

### 4. Configure Environment

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 5. Configure Database

For local SQLite development:

```env
DB_CONNECTION=sqlite
```

Create the database file if necessary:

```bash
touch database/database.sqlite
```

For MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bnm_news
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Run Migrations

```bash
php artisan migrate
```

### 7. Build Frontend Assets

```bash
npm run build
```

For frontend development:

```bash
npm run dev
```

### 8. Start the Application

```bash
php artisan serve
```

Visit:

```text
http://127.0.0.1:8000
```

---

## Background Processing

Several BNM features depend on scheduled commands and background jobs.

Start the queue worker:

```bash
php artisan queue:work --queue=ai-newsroom,default
```

Run scheduled tasks:

```bash
php artisan schedule:run
```

For production, configure a cron job to execute Laravel's scheduler every minute.

```cron
* * * * * cd /var/www/bnm && php artisan schedule:run >> /dev/null 2>&1
```

Use Supervisor to keep production queue workers running.

---

## Testing

BNM includes automated feature and unit tests.

Run the complete test suite:

```bash
php artisan test
```

The project includes tests covering important areas such as:

- AI Newsroom workflows.
- News portal functionality.
- SSRF security.
- Public endpoint security.
- Role-based access control.
- Newsletter automation.
- Social media distribution.
- Scheduled article publishing.
- Performance optimization.
- Business promotion workflows.

---

## Production Deployment

BNM includes a dedicated VPS deployment guide:

`DEPLOY_VPS.md`

The recommended production environment includes:

- Ubuntu 24.04 LTS.
- Nginx.
- PHP 8.3-FPM.
- MySQL 8.
- Redis.
- Meilisearch.
- Supervisor.
- Cloudflare.

Production deployment should include:

1. Configure the production environment.
2. Install optimized Composer dependencies.
3. Build frontend assets.
4. Run database migrations.
5. Configure storage permissions.
6. Configure queue workers.
7. Configure scheduled tasks.
8. Configure AI provider credentials.
9. Configure social distribution credentials.
10. Configure newsletter delivery services.
11. Enable HTTPS.
12. Verify public news, sitemap, RSS, and administrative functionality.

Production environment variables and API credentials must never be committed to GitHub.

---

## Project Documentation

Additional technical documentation is available in the repository:

- `AI_NEWSROOM_HANDOVER.md` — AI Newsroom architecture, provider configuration, automation, and production operations.
- `DEPLOY_VPS.md` — VPS deployment instructions and recommended infrastructure.

---

## Future Development

BNM is designed to support continued development and expansion.

Potential future improvements include:

- Advanced AI-assisted investigative journalism tools.
- More social media distribution integrations.
- Real-time breaking news notifications.
- Advanced reader personalization.
- Mobile applications.
- Enhanced newsroom analytics.
- Automated multilingual content workflows.
- Advanced editorial collaboration.
- Audience behavior analytics.
- Expanded media distribution infrastructure.

---

## Contributing

Contributions, suggestions, and improvements are welcome.

1. Fork the repository.
2. Create a feature branch.
3. Implement your changes.
4. Run the test suite.
5. Submit a pull request with a clear description.

---

## License

No explicit repository license file is currently included. Please contact the repository owner regarding permission to reuse, modify, or redistribute this project.

---

## Acknowledgment

Bangladesh News Media represents an effort to combine journalism with modern software engineering and artificial intelligence.

By integrating digital publishing, automated newsroom workflows, audience engagement, and intelligent content distribution, BNM aims to contribute to the next generation of digital media platforms.

<p align="center">
  <strong>Bangladesh News Media</strong>
  <br>
  Independent Journalism. Intelligent Publishing.
  <br>
  <a href="https://bangladeshnewsmedia.net">bangladeshnewsmedia.net</a>
</p>
