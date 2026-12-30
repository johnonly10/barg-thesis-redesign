# Report B: Production Infrastructure and Reliability Audit

**CONFIDENTIAL.** Read together with [Report A](REPORT-A-application-quality-security.md), which defines the environments (A local Herd, B isolated copy, C live site, D server), the statuses and the issue numbers.

- System: BaRG shop and facility reservation system, Cavite State University
- Date: 30 December 2026

**The live server was not inspected.** Its address is not in the project and no access was given. Every number below comes from the development computer. It shows how the application behaves, **not** what the live server can handle.

---

## 1. Hosting environment

| Item | Local (A) | Production (C, D) |
|---|---|---|
| Web server | nginx 1.30.7 (Herd) | BLOCKED |
| PHP | 8.3.38 | BLOCKED |
| Database | MySQL 8.0.43 | BLOCKED |
| Hosting type and provider | Development computer | BLOCKED |
| Deployment files (pipeline, scripts, Docker) | None in the project | – |

The project has no `.env.example`, so a new server cannot be set up from the repository alone (B-03).

## 2. PHP configuration

Local values from command-line PHP. The web version of PHP can differ, and the live server certainly can.

| Setting | Local | Recommended for production |
|---|---|---|
| `memory_limit` | 128 MB | 256 MB until A-12 is fixed |
| `upload_max_filesize` | 2 MB | 10 MB, or lower the limits in the forms (A-17) |
| `post_max_size` | 8 MB | Larger than all photos of one form together |
| `max_input_vars` | 1000 | Check with large product and add-on forms |
| `expose_php` | On | Off |
| OPcache | On | On; restart PHP after each release |
| Extensions gd, intl, exif, zip | Present | All required |

## 3. Server resources

| Resource | Test computer | Production |
|---|---|---|
| Processor | Intel i7-1195G7, 8 threads | BLOCKED |
| Memory | 23.8 GB | BLOCKED |
| Free disk | 639 GB of 930 GB | BLOCKED |

## 4. CPU and RAM analysis

- The processor is the limit. It reached 96 to 98 % during stress, and the test program used part of it.
- The 8 PHP workers used 451 MB together, about 56 MB each.
- Memory use rises with the amount of data on three pages, until they fail (A-12).

## 5. Disk and storage

| Item | Size |
|---|---|
| Product photos | 64 MB |
| Uploaded documents and facility photos | 20 MB |
| Built styles and scripts | 1.6 MB |
| `laravel.log` | 58 MB in one file that is never rotated (B-05) |

Customer documents are on the public disk (A-03).

## 6. PHP worker capacity

Measured with 8 workers and a mix of public pages: **about 75 to 85 requests per second** at most, or about 10 per worker.

Estimate, not a measurement: workers allowed = memory for PHP ÷ 60 MB. A server with 1 GB for PHP can hold about 16 workers, but needs enough processor cores to use them.

## 7. Database connection capacity

| Item | Value |
|---|---|
| Maximum connections (A) | 151 |
| Highest number seen in a sample at 500 users (B) | 4 |
| Connections per request | 1 |

Shared hosts often allow far fewer connections. Web workers and the queue worker together must stay below that limit.

## 8. Cache infrastructure

Sessions, cache and queue all use the database. That is acceptable at this size and works on shared hosting. Redis is only worth adding if the database becomes the limit; in these tests it was not.

## 9. Queue and scheduler

| Item | Finding | Status |
|---|---|---|
| Queue | Order and reservation e-mails need a running queue worker | WARNING |
| Waiting and failed jobs (A) | 0 and 0 | PASS |
| Scheduler | 3 tasks; needs a cron entry every minute | WARNING |
| Unpaid reservations | Runs every minute without overlap protection, and only matches exactly 14 days (A-24) | WARNING |
| Automatic order cancelling | Switched off by setting | Informational |
| Worker and cron on the live server | – | BLOCKED |

Without a worker, customers get no e-mail and the site shows no error.

## 10. Network and CDN

| Item | Finding | Status |
|---|---|---|
| HTTPS certificate, redirect, DNS of the live site | – | BLOCKED |
| Compression (A) | On for styles and scripts | PASS |
| Browser cache for built files (A) | No cache header is sent | WARNING (B-06) |
| Outside servers | 6 requests per public page | WARNING (A-14) |
| Gmail sending limit | The log shows "daily sending limit exceeded" 724 times in November 2025 | WARNING (B-04) |
| WebSocket failures | 534 failed connections in the log. An order still completed in about 0.1 s with Reverb off | PASS (orders are not affected) |

## 11. Load testing

Environment B. 8 workers, visitors pausing 3 seconds on average between pages, 12 to 14 seconds per level. Mix: home, shop, products, facilities, search, cart, login. Times in milliseconds and include waiting for a free worker. Photos and scripts were not loaded.

| Visitors | Requests/s | Average | Median | P90 | P95 | P99 | Errors | CPU |
|---|---|---|---|---|---|---|---|---|
| 10 | 2.8 | 75 | 71 | 118 | 132 | 150 | 0 % | 25 % |
| 25 | 7.5 | 65 | 65 | 91 | 99 | 127 | 0 % | 9 % |
| 50 | 15.2 | 65 | 61 | 96 | 102 | 128 | 0 % | 17 % |
| 100 | 28.7 | 70 | 68 | 104 | 116 | 136 | 0 % | 25 % |
| 250 | 71.8 | 94 | 86 | 149 | 173 | 225 | 0 % | 69 % |
| 500 | 73.5 | 2,573 | 2,803 | 4,751 | 4,850 | 4,934 | 0 % | 97 % |

**Result:** comfortable up to 250 active visitors on this computer. At 500 the workers are full and pages take 3 to 5 seconds. A small shared server will reach this point much earlier.

## 12. Stress testing

No pause between requests, 8 seconds each.

| Visitors | Requests/s | Median | P95 | P99 | Errors | CPU |
|---|---|---|---|---|---|---|
| 8 | 85.5 | 87 | 163 | 193 | 0 % | 96 % |
| 16 | 82.8 | 181 | 279 | 340 | 0 % | 96 % |
| 64 | 74.8 | 807 | 1,198 | 1,313 | 0 % | 98 % |

Under overload the site becomes slow but does not fail. The breaking point was not reached. Bottleneck: processor.

## 13. Spike testing

| Phase | Visitors | Median | P95 | Errors |
|---|---|---|---|---|
| Before | 10 | 70 | 125 | 0 % |
| Spike (1 s pause) | 250 | 2,064 | 2,588 | 0 % |
| After | 10 | 69 | 162 | 0 % |

The site was back to normal in the first measurement after the spike. **PASS (B).**

## 14. Soak testing

50 visitors for 10 minutes.

| Minutes | Requests | Requests/s | Median | P95 | P99 | Slowest | Errors |
|---|---|---|---|---|---|---|---|
| 0 to 2 | 1,921 | 16.0 | 64 | 103 | 131 | 3,500 | 0 % |
| 2 to 4 | 1,938 | 16.1 | 66 | 110 | 127 | 150 | 0 % |
| 4 to 6 | 1,932 | 16.1 | 67 | 113 | 129 | 167 | 0 % |
| 6 to 8 | 1,938 | 16.1 | 64 | 106 | 132 | 268 | 0 % |
| 8 to 10 | 1,922 | 16.0 | 65 | 113 | 173 | 343 | 0 % |

9,651 requests without an error, and no slowdown over time. PHP memory went from 458 to 465 MB. The single 3.5-second request happened while other checks ran on the same computer. **PASS (B)**, for 10 minutes only.

## 15. Backup and recovery

| Item | Finding | Status |
|---|---|---|
| Restore test (B) | Backup 0.5 s, restore 2.3 s, 49 of 49 tables identical | PASS |
| Automatic backup in the project | None | WARNING (B-01) |
| Backup of the live site | – | BLOCKED |
| Uploaded files | A database backup does not contain them | WARNING |

Proposed targets, for the office to decide: lose at most 24 hours of data (RPO), and be back within 4 hours (RTO). Back up every night, keep 14 days, store one copy away from the server, encrypt it because it holds personal data, and test a restore every three months.

## 16. Deployment reliability

There is no written or automated release process (B-02). Proposed process, to be used only with your approval for each release:

1. Back up database and uploaded files.
2. Run all tests and build styles and scripts.
3. Switch on maintenance mode.
4. Copy the release without `.env`, `public/hot` and development folders. A stray `public/hot` breaks all styles.
5. `composer install --no-dev --optimize-autoloader`
6. `php artisan migrate --force`, only after reading what it will change.
7. `php artisan config:cache`, `route:cache`, `event:cache`, `view:cache`
8. Restart PHP, the queue worker and Reverb.
9. Check home, sign-in, a product, a facility and the admin panel; end maintenance mode.

**Going back:** keep the previous release folder and switch to it. Restore the database only if the release changed it, because orders placed since then would be lost.

**Production settings:** `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `LOG_STACK=daily`, `SESSION_SECURE_COOKIE=true`, a `CACHE_PREFIX`, and the live address in `APP_URL` and `GOOGLE_REDIRECT_URI`. The local file has debug on and a Google address that points to `127.0.0.1:8000`. Both are wrong for a live site.

## 17. Monitoring

Nothing is configured apart from the log file and the `/up` address.

| Watch | Alert when | Simple way |
|---|---|---|
| Site | `/up` fails twice | Any uptime service |
| Errors | More than 5 per hour | Laravel log channel to e-mail or chat |
| Queue | A job waits over 10 minutes, or any job fails | `queue:monitor`, `queue:failed` |
| Scheduler | No run for 5 minutes | Heartbeat service |
| Disk | Over 80 % full | Hosting panel |
| Slow queries | Over 1 second | MySQL slow query log |
| Certificate | Under 14 days left | Uptime service |
| Backup | None in the last 26 hours | Backup script message |

Check `/up` against the database as well: by default it only shows that Laravel starts.

## 18. Limitations

- No live site, server, hosting panel, DNS or backup was inspected.
- PHP's built-in server with 8 workers was used in place of PHP-FPM.
- The test program ran on the same computer and took processor time.
- Load levels were short. The soak lasted 10 minutes, not hours, and other checks ran during part of it.
- Only public pages were load-tested; signed-in and staff pages were not.
- The data is mostly seeded, so real use may differ.
- Speed was measured in a lab, not with real visitors. Safari and real phones were not available.
- Security testing was a review with targeted tests, not a full penetration test.

## 19. Scalability recommendations

In this order, and only when a measurement shows the need:

1. Fix the three pages that load all records (A-12).
2. Use Laravel's production caches and OPcache.
3. Reduce images and icon fonts (A-13). This also saves server bandwidth.
4. Add the missing indexes when there are several thousand orders (A-22).
5. Match the number of PHP workers to memory and processor cores.
6. Move sessions and cache to Redis if the database becomes the limit.
7. Use a mail service with a higher limit than Gmail (B-04).

## 20. Production readiness assessment

| # | Area | Status | Evidence |
|---|---|---|---|
| 1 | Main functions | PASS (B) | Order and all booking journeys completed |
| 2 | Automated tests | PASS (A) | 84 of 84 |
| 3 | Access control | PASS (B) | Guest, customer and ownership tests |
| 4 | Application security | **FAIL** | A-01, A-02, A-03 |
| 5 | Packages | WARNING after step 4: 39 advisories left, none critical; live unchanged | A-06 |
| 6 | Order and stock rules | PASS (B) after step 2; live unchanged | A-04, A-07 |
| 7 | Booking rules | PASS (B) after step 2; live unchanged | A-05 |
| 8 | Database integrity | PASS (A) | No orphans or negative stock |
| 9 | Growth of data | **FAIL** | A-12 |
| 10 | Load | PASS (B only) | 250 visitors, P95 173 ms; live server BLOCKED |
| 11 | Speed on desktop | PASS (B) | LCP under 0.5 s |
| 12 | Speed on phones | **FAIL** | LCP up to 16.1 s |
| 13 | Screen sizes and browsers | WARNING | 320 and 360 px; Safari not tested |
| 14 | Accessibility and SEO | WARNING | A-21, A-23 |
| 15 | Queue, scheduler, e-mail | WARNING | Live setup unknown; Gmail limit reached |
| 16 | Backup and recovery | WARNING | Restore works on B; live backup unknown |
| 17 | Deployment and monitoring | **FAIL** | Neither exists in the project |

**Conclusion: not ready for production.** Steps 1 and 2 of the plan in Report A, a working backup and basic monitoring are the minimum before going live.

### Infrastructure issues

All are **Open** and have no retest yet.

| ID | Severity | Issue | Solution |
|---|---|---|---|
| B-01 | High | No backup is defined in the project; the live state is unknown | Section 15 |
| B-02 | Medium | No release or rollback process | Section 16 |
| B-03 | Medium | No `.env.example`; local settings are unsafe if copied to a server | Add an example file without secrets |
| B-04 | Medium | The Gmail daily limit was exceeded | Use the university mail server or a mail service |
| B-05 | Low | One log file grows without limit and can contain e-mail addresses | Daily files, kept 14 days |
| B-06 | Low | No browser cache for built files | Cache `/build/assets` for one year; the names change with every build |

### What is needed to finish this audit

1. The address of the live site, and permission for read-only checks of pages, headers and certificate.
2. The hosting provider and plan, or screenshots of its limits.
3. Whether backups, a queue worker and a cron job exist there.
