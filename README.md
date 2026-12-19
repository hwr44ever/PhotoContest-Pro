# PhotoContest Pro

Laravel 13 / PHP 8.3+ / MySQL 8 / Blade / Tailwind 4 / Alpine / Python FastAPI.
A source release for self-hosted photography contests. No paid service is required. The application uses your SMTP server.

## Local setup
1. Install PHP 8.3+ with GD (WebP), PDO MySQL, mbstring, XML, cURL, OpenSSL, fileinfo and Composer; Node.js 22+ for asset builds.
2. Create an empty MySQL database. Copy .env.example to .env; set database credentials, URL, SMTP values, and a randomly generated moderation secret. For local HTTP set APP_ENV=local, APP_URL=http://127.0.0.1:8000, SESSION_SECURE_COOKIE=false. Use MAIL_MAILER=log for local email testing only.
3. Run `composer install`, `php artisan key:generate`, `php artisan migrate`, `npm ci && npm run build`.
4. Run `php artisan contest:admin you@example.com` and supply a strong password interactively. Optionally `php artisan db:seed` creates a sample DRAFT contest, no fake votes/views.
5. In separate terminals run `php artisan serve`, `php artisan queue:work --timeout=120`, and `php artisan schedule:work`.
6. Sign in at /admin/login. Set branding, create a scheduled contest, and use UTC date/time fields. The public site is /.

## Workflow
- Create a contest with ordered submission, review, voting, and publication dates. Scheduled phases update automatically; current date windows are checked on the server even if the scheduler has not run.
- Verify an email link (the initial GET displays a confirmation button to prevent email scanners consuming it). A verified session can submit and vote.
- Pending/rejected uploads consume slots. Maximum 10 and configurable lower per contest. A batch uses one title and description; submit individually for distinct metadata. Exact-byte duplicate detection is per contest. The upload is private and resized to WebP through the queue.
- Review pending/flagged/failed images manually as administrator; AI results never publish an image. Flagged and failed cases can be approved after human review if processing produced a safe-to-serve WebP.
- Vote once per distinct approved photo. Live totals are administrator-only. Top five membership is intentionally observable in default featured mode; choose random/recent/manual in branding to avoid this.
- Review suspicious votes with a reason before publishing. Equal valid vote totals share a competition rank (1,1,3). Views and shares do not determine winners. Results become immutable on publication.
- Homepage and approved photo detail page views use session-scoped anonymity and suppression of repeat requests within 30 seconds. Known bots, admin sessions, media, prefetch and health requests do not count. New sessions or expired retention may increase estimated unique counts. No fingerprinting; counts are estimates, not people. Private lifetime and daily aggregate statistics stay after anonymous identifiers are purged.
- Results and traffic can be exported by administrators. Raw public vote counts are not present during voting. Photo shares count initiated share/copy actions, not confirmed social posts.

## Deployment
See deploy/DEPLOYMENT.md. Never expose storage/app/private or moderation API. HTTPS and a configured mail server are essential.

## Tests
`vendor/bin/phpunit` uses SQLite memory for feature tests. Use a separate disposable MySQL database for concurrency/production checks. Never run tests against production. See ACCEPTANCE.md for verification scope.

## Model
The suggested MIT-licensed model is OwenElliott/image-safety-classifier-s (https://huggingface.co/OwenElliott/image-safety-classifier-s). The service uses timm/PyTorch CPU inference, validates model label mapping, and fails closed to manual review. Model weights download separately during service initialization. Model classification is not guaranteed, and hate-symbol/copyright violations are manual checks. Review model/dataset suitability for your organization and test with appropriate licensed evaluation data before enabling.

## License
Original project source is provided under MIT; dependencies and model retain their own licenses.
