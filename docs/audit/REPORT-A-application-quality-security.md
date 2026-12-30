# Report A: Application Quality and Security Audit

**CONFIDENTIAL.** This report describes security problems that are still open. Do not post it publicly or put it in a public repository.

- System: BaRG shop and facility reservation system, Cavite State University
- Branch: `refactor/architecture`, including the redesign that is not committed yet
- Date: 30 December 2026
- Companion: [Report B, infrastructure and reliability](REPORT-B-infrastructure-reliability.md)

**How to read the results**

| Environment | What it is | Used here |
|---|---|---|
| A | Local site in Laravel Herd (nginx, PHP 8.3, MySQL 8) | Read-only checks |
| B | Isolated copy on the same computer: own MySQL server, copied database, debug off | All attack, race and load tests |
| C | Live production site | **BLOCKED**: no address is known |
| D | Production server | **BLOCKED**: no access |

PASS = executed and met. FAIL = defect verified. WARNING = works, with a risk. NOT TESTED = not executed. BLOCKED = no access.
"Code reading" marks a finding that was read in the code and not executed.

---

## 1. Executive summary

The shop and reservation flows work, access between roles is well separated, and all 84 automated tests pass. **The system should not go live, or stay live, before the two critical issues are fixed.**

| Severity | Count | Main points |
|---|---|---|
| Critical | 2 | A customer document can take over a staff account; known default passwords |
| High | 4 | Customer documents readable without login; stock errors on orders; wrong room capacity after cancelling; outdated packages |
| Medium | 12 | Pick-up slot limit, sign-in limits, security headers, memory use, phone speed |
| Low | 10 | Input errors, narrow header, SEO, indexes, repository clean-up |
| Informational | 2 | Facility pages behind login; seeded unpaid orders |

What works well, with evidence in the sections below:

- Two customers cannot reserve the same hall on the same day (6 simultaneous attempts, 1 accepted).
- The last items in stock cannot be oversold (3 pieces, 3 orders).
- Prices sent by the browser are ignored. A forged total of ₱1 was charged as ₱50,000.
- Customers cannot open another customer's orders or reservations, or any admin page.
- SQL injection, reflected script injection and missing CSRF tokens were all handled correctly.

## 2. Architecture overview

| Item | Value |
|---|---|
| Framework | Laravel 11.44.7, PHP 8.3, Blade, Vite 6 |
| Data | MySQL 8, 49 tables, 60 foreign keys, all InnoDB |
| Size | 263 routes; controllers, form requests and services are separated |
| Roles | Customer (USR), admin (ADM), director (DIR), enforced by middleware |
| Session, cache, queue | All stored in the database |
| Live notifications | Reverb (WebSocket) |
| External services | Google login, Gmail SMTP, jsDelivr and cdnjs |

**Herd compared with production.** Herd provides nginx, PHP, HTTPS and file access with no memory pressure. A shared host may have Apache, few PHP workers, no long-running processes and no WebSocket port. The queue worker, the scheduler and Reverb each need a process that must be arranged on the server. See Report B.

## 3. Functional testing

| Area | Env. | Result | Status |
|---|---|---|---|
| Home, shop, product, search, facilities, about, contact, login, register | B | 200 in Chrome, Edge and Firefox | PASS |
| 69 public links followed | B | None broken | PASS |
| Cart, coupon, checkout, order | B | Order placed through the real screens | PASS |
| All 7 facility booking scenarios | B | Reservations placed through the real screens | PASS |
| Admin approve, complete, cancel, forfeit | B | Worked for one staff member at a time | PASS |
| Same actions by several staff at once, or out of order | B | Wrong stock (A-04) | FAIL |
| Contact form daily limit | B | 5 sent, 3 saved | PASS |
| Google login | – | Needs a real Google account and the right callback address | NOT TESTED |
| Real e-mail delivery | – | Not sent, to avoid contacting customers | NOT TESTED |
| Live notifications (WebSocket) | A | Reverb was not running | NOT TESTED |
| Live site | C | Address unknown | BLOCKED |

## 4. Unit testing

The project has one unit test, a placeholder. **PASS (1 test)**, but business rules are only covered by feature tests. Status: WARNING.

## 5. Integration testing

PHPUnit 11 on an in-memory SQLite database: **84 tests, 1,470 assertions, all passed.**

| Suite | Tests | Suite | Tests |
|---|---|---|---|
| RoleAccess | 23 | Inventory | 7 |
| Reservation | 15 | Order | 7 |
| Promotion | 10 | ReportCenter | 5 |
| Storefront | 5 | PhotoCopy | 4 |
| Course | 3 | Archive | 2 |
| RouteIntegrity | 2 | Unit | 1 |

SQLite ignores row locks, so these tests cannot find the race problems in A-04, A-05 and A-07.

Code style (Pint, check only): 175 files differ from the default style. This has no effect on users and no change is recommended now.

## 6. System testing

Complete journeys were run in a real browser on environment B: sign in, cart, coupon, pick-up date, order; and reserve, upload document, staff approval, completion. **PASS.** Report pages were opened 136 times earlier in this project; the slowest was the stock history export at 8.3 s.

## 7. Regression testing

After the redesign, 124 pages were opened at 390, 820 and 1440 px with no script errors and no overflow. Five pages returned 404 because the test copy had no matching record. **PASS.** The 320 and 360 px widths were first checked in this audit and fail slightly (A-20).

## 8. Database testing

Read-only on environment A; growth test on B.

| Check | Result | Status |
|---|---|---|
| Orphaned records over 60 foreign keys | 0 | PASS |
| Negative product or variant stock | 0 | PASS |
| Duplicate e-mail addresses | 0 | PASS |
| Orders without items or without a transaction | 0 | PASS |
| Order total differs from its items | 0 | PASS |
| Picked-up orders without a payment | 123 | WARNING (A-29) |
| Repeated queries (N+1) on 94 pages | Worst: 12 on `/admin/orders`, one page of results | PASS |
| Pages with 128 times more data | Three pages stop with "out of memory" | FAIL (A-12) |
| Backup and restore | 49 of 49 tables identical | PASS (B only) |

The growth test used about 36,000 orders, 30,000 reservations, 73,000 order items and 5,000 users.

`orders.reservation_date`, `orders.status` and `payments.status` have no index, so the database reads the whole table (A-22). At the current size (284 orders) this is not noticeable.

## 9. Cache testing

| Check | Result | Status |
|---|---|---|
| What is cached | Only the lists of available months and weeks | PASS |
| Prices, stock, bookings or private data in the cache | None | PASS |
| Config, route and event cache on Herd | Not used | WARNING |
| Effect of those caches (B, median of 40) | `/up` 17 → 8 ms, home 93 → 86 ms, shop 64 → 51 ms | Measured |
| Cache prefix | Empty; a shared cache would mix with other apps | WARNING |

No extra application cache is needed at this size.

## 10. Performance testing

Lab measurements in Chrome on environment B, with compression like nginx. The phone profile is a slow 4G connection (1.6 Mbps, 150 ms) and a 4× slower processor. These are **not** field data from real visitors. INP is the slowest of a few scripted actions.

Targets: LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1.

**Phone**

| Page | TTFB | FCP | LCP | CLS | INP | Requests | Size | Status |
|---|---|---|---|---|---|---|---|---|
| Home | 317 ms | 3.4 s | **3.9 s** | 0.001 | 72 ms | 39 | 2.3 MB | FAIL |
| Shop | 419 ms | 3.4 s | **4.5 s** | 0.001 | 40 ms | 37 | 2.1 MB | FAIL |
| Product | 245 ms | 2.9 s | **2.9 s** | 0.000 | 56 ms | 32 | 2.0 MB | FAIL |
| Facilities | 155 ms | 3.2 s | **16.1 s** | 0.001 | 48 ms | 33 | 3.2 MB | FAIL |
| Facility detail | 157 ms | 3.2 s | **11.0 s** | 0.000 | 48 ms | 44 | 4.0 MB | FAIL |
| Login | 153 ms | 2.6 s | **9.6 s** | 0.001 | 40 ms | 29 | 2.2 MB | FAIL |
| Cart | 158 ms | 2.5 s | 2.5 s | 0.002 | 24 ms | 31 | 2.1 MB | PASS (at the limit) |
| Admin dashboard | 152 ms | 2.0 s | 2.0 s | 0.001 | 48 ms | 37 | 1.6 MB | PASS |

**Desktop (no slowdown)**

| Page | TTFB | LCP | CLS | INP | Size | Status |
|---|---|---|---|---|---|---|
| Home | 122 ms | 0.42 s | 0.001 | 56 ms | 2.6 MB | PASS |
| Shop | 98 ms | 0.44 s | 0.002 | 40 ms | 2.2 MB | PASS |
| Facilities | 93 ms | 0.39 s | 0.002 | 64 ms | 4.5 MB | PASS |
| Login | 63 ms | 0.35 s | 0.001 | 40 ms | 2.2 MB | PASS |

**What makes phones slow (A-13)**

| File | Size | Loaded on |
|---|---|---|
| Icon fonts (Font Awesome, 3 files) | about 810 KB | Nearly every page |
| `cvsu-logo.png` | 578 KB | Every page |
| Font Awesome style sheet | 377 KB before compression | Every page |
| Facility photos as PNG | up to 800 KB each | Facility pages |
| Campus photo on sign-in | 301 KB | Login |

The facility "thumbnails" are the same size as the originals, so they save nothing.

## 11. Security testing

Authorised tests on environment B with test accounts. Nothing was attacked outside this computer.

| Test | Result | Status |
|---|---|---|
| Guest opens 7 protected pages | Sent to login | PASS |
| Customer opens admin pages | Refused | PASS |
| Customer opens or rebooks another customer's order or reservation | Refused | PASS |
| Customer becomes admin through register or profile fields | Ignored | PASS |
| Customer joins the admin notification channel | 403 | PASS |
| POST without CSRF token | 419 | PASS |
| SQL injection in shop filters and search | No effect | PASS |
| Reflected script injection in search and login | Escaped | PASS |
| New session ID at sign-in | Changes | PASS |
| Password guessing on one account | Blocked after 5 tries | PASS |
| Password guessing across 30 accounts from one address | Never blocked | FAIL (A-08) |
| 20 registrations in a row | Never blocked | FAIL (A-08) |
| Password reset reveals whether an e-mail exists | Different answers | FAIL (A-09) |
| Password "password" accepted | Yes | FAIL (A-10) |
| Upload PHP, or HTML disguised as an image | Refused | PASS |
| Upload a document that is stored as a web page | **Accepted, and it ran with admin rights** | FAIL (A-01) |
| Open a customer's document without login (A) | **200, file delivered** | FAIL (A-03) |
| Staff accounts with a default password (A) | **6 of 6** | FAIL (A-02) |
| Security headers | All 6 missing | FAIL (A-11) |
| Session cookie flags on HTTPS (A) | Secure, HttpOnly, SameSite=Lax | PASS |
| `.env` and folder listings (A) | 404 | PASS |
| Error page details with debug off | None shown | PASS |
| Secrets in tracked files (pattern search) | None found | PASS |
| CSV export formula protection | Present (code reading) | PASS |
| PHP packages, production only | 182 advisories in 24 packages | FAIL (A-06) |
| Build tools (npm) | 12 vulnerable packages | WARNING (A-25) |

## 12. API testing

There is no public API. Internal JSON addresses (search, slots, cart, notifications) use the session and CSRF protection. The slots address answers 500 when the date is sent as a list (A-19). Status: WARNING.

## 13. Frontend testing

No script errors on 19 pages in Chrome, Edge and Firefox. **PASS.** Bootstrap, jQuery and other libraries come from outside servers without an integrity check, and two of them without a fixed version (A-14).

## 14. Responsive testing

19 pages at 11 widths in Chrome, 209 checks.

| Width | Result |
|---|---|
| 320 px | FAIL: header 2 px too wide for guests, 46 px for signed-in customers |
| 360 px | FAIL: header 6 px too wide for signed-in customers |
| 375, 390, 414, 480, 768, 1024, 1280, 1440, 1920 px | PASS |

The admin panel passes at all widths. Real phones were NOT TESTED.

## 15. Cross-browser testing

| Browser | Checks | Status |
|---|---|---|
| Chrome 159 | 209 | PASS from 375 px |
| Edge 159 | 38 | PASS |
| Firefox 152 | 57 | PASS. One dashboard overflow appeared only during a fast resize, and not on a fresh page |
| Safari | – | NOT TESTED (needs an Apple device) |

## 16. Accessibility testing

Automated WCAG 2.2 A and AA rules (axe-core) on 19 pages found two types of problem (A-21):

- 24 buttons or links whose spoken name does not include their visible text
- one link in a dashboard notice that only colour separates from its text

Automated tools find only part of all problems. A screen reader and a full keyboard run were NOT TESTED. Status: WARNING.

## 17. SEO testing

| Check | Result | Status |
|---|---|---|
| Titles, one main heading, language, image descriptions | Present on all checked pages | PASS |
| Page descriptions | Missing on contact, login, register and cart | WARNING |
| Canonical address, Open Graph, structured data | Missing everywhere | FAIL (A-23) |
| Sitemap | Missing | FAIL (A-23) |
| robots.txt | Allows everything, no sitemap line | WARNING |
| Facility detail pages | Need a login, so search engines cannot read them | A-28 |

## 18. Business logic testing

| Rule | Test (B) | Result | Status |
|---|---|---|---|
| No double booking of a hall | 6 customers at once, same day | 1 accepted | PASS |
| No overselling | 7 buyers at once, 3 pieces | 3 orders, stock 0 | PASS |
| Double click on "place order" | 4 at once, one session | 1 order | PASS |
| At most 50 orders per pick-up slot | 1 place left, 8 buyers, 3 rounds | 55, 53 and 55 orders | FAIL (A-07) |
| Cancelling returns stock once | 4 staff at once, 5 pieces | **+20 instead of +5** | FAIL (A-04) |
| A cancelled order is final | Set back to reserved, cancelled again | Accepted, +5 pieces that never left | FAIL (A-04) |
| A cancelled order cannot be paid | Payment completed | Accepted, now "picked up" | FAIL (A-04) |
| A paid order cannot simply be cancelled | Cancelled | Accepted, stock +5, payment still "paid" | FAIL (A-04) |
| Cancelling frees exactly the booked place | First of 3 bookings cancelled | Place stays taken | FAIL (A-05) |
| Same | Last of 3 bookings cancelled (shared room) | **Whole room freed: 5 bookings for 3 places** | FAIL (A-05) |
| Dormitory places counted correctly | 8 customers at once | One place counted twice | FAIL (A-05) |
| Prices come from the server | Total forged as ₱1 | Charged ₱50,000 | PASS |

## 19. Identified issues

"Retest" gives the check to repeat after a fix. Issues that are not in this table are **Open**.

**Status after step 1** (30 December 2026, this computer only; the live site is unchanged)

| ID | Status | Retest result |
|---|---|---|
| A-01 | Fixed in the code | PASS (B): the same upload is stored as a PDF under a random name, and no script ran when the admin opened it |
| A-02 | Fixed for new accounts. **Existing staff passwords are not changed** | PASS (B): a new admin has a random password and gets a link. Real e-mail delivery NOT TESTED |
| A-03 | Fixed; 2 local files moved, copies checked | PASS (A): old address 404, guest is sent to login. PASS (B): other customer 403, owner and staff 200 |
| A-15 | Fixed in the code | PASS (automated test). Real Google login NOT TESTED |
| A-18 | Fixed in the code | Covered by code reading |

On every installation with existing reservations, run `php artisan documents:make-private` once, after a backup.

**Status after step 2** (31 December 2026, this computer only; the live site is unchanged)

Decision by the owner: a paid order is final; refunds are handled at the office.

| ID | Status | Retest result |
|---|---|---|
| A-04 | Fixed in the code | PASS (B): 4 staff cancel one order at once, stock +5 (was +20). A cancelled order cannot be reopened or paid; a paid order cannot be cancelled. Paying and cancelling at the same moment, 5 rounds: one of the two wins and stock always matches |
| A-05 | Fixed in the code | PASS (B): 8 customers for 5 places, 5 accepted. 4 staff cancel one booking at once: 1 place back. 8 bookings during a cancellation: count correct. PASS (automated): first and last booking cancelled, whole place against single places |
| A-07 | Fixed in the code | PASS (B): 1 place left, 8 buyers, 3 rounds: 50 orders each time |

All 97 automated tests pass (A). Free places are now counted from the active bookings, and all records of a day show the same number, so the calendars needed no change.

- **Existing wrong numbers:** `php artisan reservations:recount-places --dry-run` lists them and the same command without `--dry-run` corrects them. Local data: 0 wrong. On the live site run it once, after a backup and after checking the list.
- **Old stays:** some older records link only the first day of a stay to its booking. The other days stay blocked, also after a cancellation, because their booking cannot be identified.
- **Server requirement:** the pick-up limit needs a cache shared by all PHP workers (`CACHE_STORE=database` or `redis`; not `array`).

**Status after step 3** (31 December 2026, this computer only; the live site is unchanged)

| ID | Status | Retest result |
|---|---|---|
| A-08 | Fixed in the code | PASS (B): after 50 failed sign-ins in 10 minutes from one address, over all accounts, the next is refused. PASS (automated): successful sign-ins do not count; registration and password reset are each limited to 60 per hour from one address |
| A-09 | Fixed on the reset pages | PASS (B): same answer and similar time for known and unknown e-mails. The registration form still says when an e-mail is taken; that is normal for a form that creates accounts |
| A-10 | Fixed in the code | PASS (B): "password" is refused. PASS (automated): all four password forms. Existing passwords keep working |
| A-11 | Fixed for pages | PASS (B): frame, type, referrer, permission and basic content headers. HSTS (30 days) is sent only in production over HTTPS. A full content policy for scripts is not added: see A-14 |
| A-19 | Fixed in the code | PASS (B): the three addresses answer 200 |
| A-30 | **Open**, postponed by the owner until e-mail delivery is confirmed | - |

All 103 automated tests pass (A).

- **Server requirement:** if the live site is behind a proxy or service such as Cloudflare, Laravel must be told to trust it. Otherwise all visitors count as one address, and 50 failed sign-ins block everybody for up to 10 minutes.
- **Photos, styles and scripts** are sent by the web server itself, so these headers must be set there as well if wanted.

**Status after step 4** (31 December 2026, this computer only; the live site is unchanged)

| ID | Status | Retest result |
|---|---|---|
| A-06 step 1 | Done | Laravel 11.44.7 to 11.57.2, 106 packages updated. `composer audit`: 39 warnings left (35 Laravel, 4 Reverb), none critical, 4 high. They need step 7 |
| A-25 | Version list updated; the installed copy is not, because the owner's Vite was running | `npm audit`: 0 warnings (was 12). Run `npm ci` after stopping Vite |

PASS (A): 103 of 103 automated tests. PASS (B): order, payment and booking races, sign-in limits, 31 of 31 PDFs, photo resizing, e-mail content, connection to the notification server, 19 pages each in Chrome and Firefox with the new build. NOT TESTED: real Google login, real e-mail delivery.

- **Release age:** only versions at least 7 days old were accepted, except five with a security fix from that week: league/commonmark, masterminds/html5, egulias/email-validator, nette/utils and nesbot/carbon.
- **Photo library:** `intervention/image-laravel` had no version limit and would have jumped to a new major version. It is now limited to `^1.5`.
- **Next updates:** Composer 2.11 refuses every Laravel 11 version because of the open warnings, so a plain `composer update` stops with an error. `composer install` works. This ends with step 7.
- **Windows:** `composer install` inside the project failed several times because files were locked while being scanned, probably by VS Code. Close VS Code first.

### Critical

#### A-01 A customer document can take over a staff account
- **Module, URL:** facility reservation, `/user/facilities/place-reservation`, and the staff "View File" link
- **Environment:** B, executed
- **Description:** the upload check looks at the file's content, but the file keeps the name and ending chosen by the customer. A file that looks like a PDF can therefore be saved as a web page. When staff open it, any script inside runs with their rights.
- **Evidence:** a test customer uploaded such a file. When the test admin opened it, the script read `/admin/users` successfully (200).
- **Root cause (confirmed):** `storeAttachment()` uses the original file name in [ReservationPlacementService.php](../../app/Services/User/Reservations/ReservationPlacementService.php#L36).
- **Business impact:** opening documents is part of every approval. One customer could read all customer data, change orders or create an admin.
- **Solution:** save under a random name with the ending that belongs to the checked type, and deliver files as described in A-03.
- **Side effects:** staff see a neutral file name; the original can be shown as text.
- **Retest:** repeat the upload; add an automated test.

#### A-02 Known default passwords
- **Module:** user management, seeders
- **Environment:** A, read-only check; live site BLOCKED
- **Evidence:** all 6 staff accounts in the local database use a default password. New admins get a fixed password that is written in the code and are never asked to change it. New customers added by staff get another fixed one.
- **Root cause (confirmed):** [UserManagementService.php](../../app/Services/Admin/UserManagementService.php#L42), `UserSeeder.php`
- **Business impact:** anyone who has seen the code can sign in as staff if the live data came from the same seeder.
- **Solution:** change all staff passwords; create accounts with a random password and send a "set your password" link.
- **Side effects:** current staff must set a new password; e-mail must work.
- **Retest:** a new admin cannot sign in before setting a password.

### High

#### A-03 Customer documents are readable without login
- **URL:** `/storage/qualifications/…`, `/storage/discount_proofs/…`
- **Evidence (A):** a visitor without an account downloaded a qualification document (200).
- **Root cause (confirmed):** the files are on the public disk. The name contains the time, the user number and the original name, so it is hard to guess but not protected.
- **Business impact:** IDs and certificates are personal data. This is a risk under the Data Privacy Act.
- **Solution:** store on the private disk and deliver through a route that allows only staff and the owner, as a download.
- **Affected files:** `ReservationPlacementService`, `QualificationApproval`, `FacilityReservationController`, the staff reservation page, one new route.
- **Side effects:** existing files must be moved; make a backup first.
- **Retest:** guest and other customer get 403 or a login page; owner and staff get the file.

#### A-04 Order status changes damage stock and payment records
- **URL:** `/admin/order/update-status`, `/admin/order/{id}/complete-payment`
- **Evidence (B):** see section 18: +20 instead of +5 pieces, and three transitions that should be refused.
- **Root cause (confirmed):** [OrderService.php](../../app/Services/Admin/OrderService.php#L73) reads the order before the transaction, does not lock it, and does not check its current status.
- **Business impact:** the system shows stock that does not exist and sells it; sales reports include cancelled orders.
- **Solution:** lock the order inside the transaction, as `OrderCancellationService` already does, and allow only valid steps.
- **Decision:** paid orders are final (31 December 2026).
- **Retest:** repeat the five cases; add automated tests.

#### A-05 Wrong number of free places after cancelling or simultaneous bookings
- **Module:** dormitory, shared rooms, pool
- **Evidence:** cancelling one of 3 bookings left the place blocked; cancelling the last shared one freed the whole room, and 5 bookings for 3 places were accepted (in-memory test database). On MySQL (B), 8 simultaneous dormitory bookings recorded "3 places left" twice.
- **Root cause (confirmed):** every booking stores its own "places left" number and only the newest counts. Cancelling changes an older number, or guesses that the whole place was booked (`AvailabilityRestorationService`, replaced in step 2 by [AvailabilityService.php](../../app/Services/Shared/AvailabilityService.php)). The newest record is found by time in whole seconds ([IndividualBooking.php](../../app/Services/User/Reservations/IndividualBooking.php), [SharedCapacityBooking.php](../../app/Services/User/Reservations/SharedCapacityBooking.php)).
- **Business impact:** guests arrive to a full room, or free beds are never offered.
- **Solution:** count active bookings for the day when a customer books, inside the lock that already exists. No database change is needed. A smaller first step is to sort by record number instead of time.
- **Side effects:** the calendars must use the same calculation.
- **Retest:** cancel first, middle and last booking; simultaneous bookings.

#### A-06 Outdated packages with known vulnerabilities
- **Evidence:** `composer audit` lists 182 advisories in 24 production packages: 3 critical, 39 high, 108 medium, 30 low, 2 unrated.
- **Context:** not every advisory can be reached in this system. The three critical ones concern token guards, Reverb with Redis scaling, and certificate handling; I found none of these in use. The e-mail and upload handling ones are more relevant.
- **Tested on a copy:** updating within Laravel 11 leaves 39 advisories (35 Laravel, 4 Reverb) and none critical. The rest need Laravel 12.77 or later, and `surfsidemedia/shoppingcart` blocks that upgrade.
- **Solution:** step 1, update within Laravel 11 and retest. Step 2, replace or fork the cart package and move to a supported Laravel version.
- **Side effects:** 106 packages change in step 1, so the full test run is needed.
- **Retest:** `composer audit`, 84 tests, order and booking journeys.

### Medium

| ID | Issue | Evidence | Cause and solution | Affected files | Retest |
|---|---|---|---|---|---|
| A-07 | Pick-up slots can exceed 50 orders | B: 55, 53, 55 | The places are counted before the transaction. Count again inside it, under a lock | `OrderPlacementService` | 8 buyers, 1 place |
| A-08 | No limit on sign-in attempts across accounts, or on registration | B: 30 and 20 attempts, no block | Only one account per address is limited. Add a limit per address. Campus users may share one address, so do not set it too low | `routes/web.php` | Same test gives 429 |
| A-09 | Password reset reveals which e-mails exist | B: 422 and 200 | Give the same answer in both cases | `ForgotPasswordController` | Compare answers |
| A-10 | Weak passwords are accepted | B: "password" accepted | Refuse common passwords | `RegisterController`, `SetPasswordRequest` | Register again |
| A-11 | No security headers | B: 6 missing | Add frame, type and referrer headers and HSTS first. Test a content policy in report-only mode, because of the outside libraries | New middleware, `bootstrap/app.php` | Header check |
| A-12 | Three pages run out of memory as data grows | B at 128× data: dormitory booking page, facility statement, sales statement give 500 at 128 MB | They load all records at once. Load only future dates; read reports in parts | `FacilityController`, report services | Repeat growth test |
| A-13 | Slow first view on phones | B: LCP 2.9 to 16.1 s | See section 10. Resize the logo and facility photos, make real thumbnails, load only the icons in use | Images, layout, `PhotoCopyService` | Repeat vitals |
| A-14 | Outside libraries without integrity check; two without fixed version | Code reading | Fix the versions and add integrity codes, or bundle them with Vite | Layouts | Page check |
| A-15 | Google login does not verify that the reply belongs to the same browser | Code reading; `stateless()` | Someone could be signed in to another person's account unnoticed. Remove `stateless()` | `SocialAuthController` | Real Google login |
| A-16 | Dates use UTC, not Philippine time | Code reading | Between midnight and 8:00, "today", daily limits and report days are one day behind. Changing this needs care with stored times | `config/app.php`, reports | Tests at 01:00 |
| A-17 | Upload limits do not match | A (command-line PHP): the server allows 2 MB per file, the forms promise up to 10 MB | Raise the PHP limits on the server or lower the form limits | `php.ini`, form requests | 5 MB upload |
| A-30 | Unverified e-mail addresses can use the reservation pages. Found during step 1 | Test: reservations 200, checkout asks for verification | The user model does not switch on Laravel's verification, so the "verified" check has no effect. Switching it on also affects existing accounts: decide first | `User` | Open reservations unverified |

### Low

| ID | Issue | Evidence | Solution |
|---|---|---|---|
| A-18 | Accounts created by Google login get a guessable internal password | Code reading; made from the current time | Use a random string |
| A-19 | Three addresses answer 500 to unusual input | B: `/shop?search[]=`, `/facilities/compare?ids[]=`, `/api/slots?date[]=` | Accept text only |
| A-20 | Header too wide at 320 to 360 px | B: 2 to 46 px | Reduce spacing on small screens |
| A-21 | Accessibility: button names and one link | B: 24 and 1 | Start the name with the visible text; underline the link |
| A-22 | Missing indexes | B: full table reads | Add when there are several thousand orders. Needs a small migration |
| A-23 | SEO basics missing | Section 17 | Canonical, Open Graph, structured data with real data only, sitemap |
| A-24 | Unpaid reservations are only found exactly 14 days before the start | Code reading | If the scheduler is down that day, the reservation is never cancelled. Check "14 days or less", after your approval |
| A-25 | Vulnerable build tools | `npm audit`: 3 critical, 8 high, 1 moderate | Not delivered to visitors. `npm audit fix` cleared all on a copy |
| A-26 | Repository contains 22,751 library files and `.rnd` | `database/node_modules`, `public/font-awesome-6-pro-main` | Remove what is unused. Font Awesome Pro needs a licence; check this if the repository is public |
| A-27 | Old unused code | `RentalController`, `PosController`, old `CheckoutController`, `views/_unused` have no route | Remove after your approval. One of them would store uploads in a public folder |

### Informational

- **A-28** Facility detail pages need a login. This may be intended, but search engines cannot show them.
- **A-29** 123 picked-up orders in the local data have no payment. The local data comes from the seeder. Please check the live data for the same pattern.

## 20. Remediation plan

Nothing starts without your approval. Each step is made and tested on this computer first; the live site is a separate approval.

| Step | Issues | Why now | Risk of the change |
|---|---|---|---|
| **1. Close the holes (done here, see section 19)** | A-01, A-02, A-03, A-15, A-18 | Personal data and staff accounts | Low. Existing documents must be moved, with a backup |
| **2. Correct stock and bookings (done here, see section 19)** | A-04, A-05, A-07 | Wrong numbers cost money and trust | Medium. Changes staff actions and booking counts; run the recount once on the live site |
| **3. Protect sign-in (done here except A-30, see section 19)** | A-08, A-09, A-10, A-11, A-19, A-30 | Cheap protection | Low |
| **4. Update packages in Laravel 11 (done here, see section 19)** | A-06 step 1, A-25 | Removes 143 of 182 advisories | Medium. Full retest |
| **5. Phones** | A-13, A-20, A-21 | Most visitors use a phone (assumption, not measured) | Low |
| **6. Growth and upkeep** | A-12, A-14, A-16, A-17, A-22 to A-24, A-26, A-27 | Before the data grows | Low to medium |
| **7. Supported Laravel version** | A-06 step 2 | Laravel 11 no longer clears these advisories | High. A project of its own |

If the current version is already live, change the staff passwords and stop public access to the two document folders **today**, before the code is ready.
