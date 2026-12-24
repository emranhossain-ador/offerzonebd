# COMPLETE-CODEBASE-AUDIT

## Audit Scope and Method

This is a static, read-only security and code quality audit of the Laravel application. It excludes `vendor/`, `node_modules/`, and compiled/build artifacts. The audit reviewed application routes, middleware, controllers, Livewire components, models, migrations, Blade templates, JavaScript, configuration, authentication, and existing tests.

No database commands or live-environment requests were performed. Findings marked as confirmed describe behavior directly visible in source code. Findings marked for manual review require deployment/configuration verification outside the repository.

## Executive Summary

The application contains several confirmed high-severity integrity issues:

- Financial wallet operations are not atomic and are vulnerable to race, partial-update, and repeat-processing conditions.
- Several status/refund actions do not verify the record is still pending before granting refunds or changing state.
- Balance-approval UI allows a submitted amount to be replaced by an editable amount.
- A customer may change passwords using a username from the route instead of the authenticated account ID.
- The public API mass-assigns all request fields and creates an API token for newly registered users.
- Generic Livewire deletion dispatches use a caller-supplied table name and can delete arbitrary database tables.
- No login, registration, API, purchase, or Livewire mutation rate limiting was observed.

Other findings concern weak validation, unsafe package and contact settings, missing ownership checks, upload exposure, and query/performance issues.

## Findings

### CBA-001 — Wallet debits and service creation are not atomic

- **Severity:** Critical
- **File/Location:**
  - `app/Livewire/Frontend/User/RegularPackage.php:109-149`
  - `app/Livewire/Frontend/User/DrivePackage.php:109-166`
  - `app/Livewire/Frontend/User/FreeFirePage.php:91-145`
  - `app/Livewire/Frontend/User/MobileRechargePage.php:85-140`
  - `app/Livewire/Frontend/User/BrilliantRechargePage.php:59-114`
  - `app/Livewire/Frontend/User/BillPaymentPage.php:68-136`
- **Description:** Each financial flow performs balance updates, service/order inserts, transaction inserts, and notification inserts in separate statements without a database transaction or row locking. The code decrements before or around separate service creation.
- **Why it matters:** A database, notification, or request failure can leave the wallet and service ledger inconsistent. Concurrent submissions can also overspend the same balance.
- **Potential impact:** Double spending, negative or incorrect balances, unpaid orders, missing transactions, and unreconciled financial records.
- **Recommended solution:** Implement a dedicated wallet service. Wrap all balance and ledger writes in `DB::transaction`, lock the user row with `lockForUpdate`, resolve package/amount server-side, verify the balance again inside the transaction, and generate an immutable ledger entry. Reconcile failures automatically.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-002 — Status/refund actions are repeatable and not atomically state guarded

- **Severity:** Critical
- **File/Location:**
  - `resources/views/components/admin/⚡order-details.blade.php:38-64`
  - `resources/views/components/admin/⚡mobile-recharge-request-table.blade.php:25-48`
  - `resources/views/components/admin/⚡brilliant-recharge-request-table.blade.php:25-48`
  - `resources/views/components/admin/bill/bill-failed-component.blade.php:21-52`
  - `resources/views/components/admin/⚡add-balance-details.blade.php:21-76`
- **Description:** Rejected mobile recharges, Brilliant recharges, SIM/gaming orders, and bill payments increment balances whenever the method is invoked, without checking that the record is still `pending` or locking the record. Balance approval similarly increments without checking prior status.
- **Why it matters:** Repeated requests or concurrent requests can approve/refund the same record more than once.
- **Potential impact:** Unlimited wallet credit or refund amplification, incorrect transaction history, financial loss.
- **Recommended solution:** Restrict transitions in a transaction: conditionally update `where status=pending` to the terminal status, lock rows, verify affected rows equal one, and add one-time ledger entries. For approval/rejection, derive approved amount from the original request or explicitly require a server-enforced immutable amount.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-003 — Admin balance approval permits changing the requested deposit amount

- **Severity:** Critical
- **File/Location:** `resources/views/components/admin/⚡add-balance-details.blade.php:15-35, 145-159`
- **Description:** The approval action initializes the amount from the submitted request, but exposes an editable `amount` property and credits exactly that value. It is not validated as numeric, positive, or equal to the original request amount.
- **Why it matters:** The admin UI can credit a different amount than the customer supplied and intended to have verified.
- **Potential impact:** Unauthorized or accidental over-crediting of customer wallets and mismatch with transaction proof/payment records.
- **Recommended solution:** Make the original amount immutable in approval. Remove or disable the editable amount field, and require a positive server-side amount match to `add_balance.amount` if admin adjustment is not a formal business feature.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-004 — Generic Livewire deletion allows caller-controlled table names

- **Severity:** Critical
- **File/Location:**
  - `resources/views/components/⚡message.blade.php:8-12`
  - `resources/js/admin.js:85-97`
  - `resources/js/frontend.js:29-42`
  - Multiple delete buttons in `resources/views/components/admin/**/*.blade.php`
- **Description:** The `deleteData` Livewire event accepts an arbitrary `$table` parameter and executes `DB::table($table)->where('id', $id)->delete()`. Although the route/admin component context provides middleware protection, the Livewire method does not enforce that the table is in an allowlist or validate ownership/table policy.
- **Why it matters:** Any caller able to invoke this Livewire method can supply a database table name; it becomes especially dangerous for admin and any shared global component context. It can bypass intended delete screens and delete unrelated records.
- **Potential impact:** Arbitrary record deletion, including users, orders, payment requests, and configuration records.
- **Recommended solution:** Replace generic deletion with model-specific methods and explicit authorization. Use an allowlist only for a small set of operations if generic behavior is truly required, and verify expected record ownership/state. Prevent deletion of users with financial history or delete through audited soft-delete workflows.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-005 — Customer password change can target a username other than the authenticated account

- **Severity:** High
- **File/Location:** `app/Livewire/Frontend/User/ChangePassword.php:21-49`
- **Description:** `changePassword()` looks up the user by the route username and verifies/changes that user's password. It does not confirm `_auth()->id` matches the located user or that the route username belongs to the authenticated account.
- **Why it matters:** Livewire public properties can be supplied by requests. Although the route is in the user group, the route username is not checked against the authenticated identity.
- **Potential impact:** Account impersonation or unintended password update if an attacker/session can invoke a route/component for another username.
- **Recommended solution:** Always locate the account using `Auth::id()`. Ignore route username for password operations and apply a current-password check plus validated new password.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-006 — API registration exposes mass assignment and token creation weaknesses

- **Severity:** High
- **File/Location:** `app/Http/Controllers/API/AuthController.php:15-32`
- **Description:** `User::create($request->all())` receives caller-provided fields. The `User` model fillable list includes balance, status, role, images, and Google ID. The API route has no authentication, throttle, or rate limiting.
- **Why it matters:** At minimum, callers can submit model fields outside the validator. Whether a supplied field is persisted depends on fillable fields and field presence. It may allow role/status/balance manipulation or other account data changes during creation.
- **Potential impact:** Privilege and account-state manipulation, unauthorized users, abuse of token issuance, API spam.
- **Recommended solution:** Create only validated fields (`name`, `username`, `email`, `phone`, `password`) explicitly. Force `role=user`, `status=active`, `balance=0`, and ignore privileged fields. Hash the password, implement rate limiting, and add CAPTCHA/verification where appropriate.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-007 — No route or login throttling is configured

- **Severity:** High
- **File/Location:**
  - `routes/web.php:86-125`
  - `routes/api.php:7`
  - `app/Livewire/Auth/LoginPage.php:20-77`
  - `app/Livewire/Auth/RegistrationPage.php:24-47`
  - `bootstrap/app.php:15-19`
- **Description:** No route-level `throttle` middleware or `RateLimiter::for` configuration was found. Login and API registration have no per-IP/account throttling. Livewire mutations also have no explicit throttles.
- **Why it matters:** Repeated login guesses, account creation, OneSignal triggering, wallet requests, and financial mutations can be automated.
- **Potential impact:** Credential stuffing, account spam, service abuse, denial of service, queue/push/API abuse.
- **Recommended solution:** Apply Laravel login rate limiting and route throttle middleware. Rate-limit API registration and Livewire mutation endpoints by IP/account, and add financial-operation re-entry guards/idempotency.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-008 — Customer package and recharge order ownership can be inconsistent with route username

- **Severity:** High
- **File/Location:**
  - `app/Livewire/Frontend/User/RegularPackage.php:109-149`
  - `app/Livewire/Frontend/User/DrivePackage.php:109-166`
  - `app/Livewire/Frontend/User/FreeFirePage.php:91-145`
  - `app/Livewire/Frontend/User/MyOrdersPage.php:24-63`
  - `app/Livewire/Frontend/Profile/ProfilePage.php:21-51`
- **Description:** Customer operations generally use `_auth()->id`, but route usernames are used to load, update, or redirect. `MyOrdersPage` resolves user by username without comparing the route user to `_auth()->id`, although the query then uses the resolved ID.
- **Why it matters:** Route username and authenticated account can differ, especially if public properties/routes are manipulated.
- **Potential impact:** Actions or records can be associated with the wrong account if the username resolution path is mismatched or route state is stale.
- **Recommended solution:** Centralize route matching so route username must equal `_auth()->username`. Prefer authenticated ID for all reads/writes and remove route username as an ownership source.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-009 — Customer order details method does not enforce ownership

- **Severity:** High
- **File/Location:** `app/Livewire/Frontend/User/MyOrdersPage.php:55-63`
- **Description:** `orderDetailShow(int $id)` calls `OrderList::findOrFail($id)` and returns the order regardless of whether it belongs to `_auth()->id`. The list itself is filtered by ID, but the detail mutation is not.
- **Why it matters:** A valid order ID from another account can be supplied to the Livewire method.
- **Potential impact:** IDOR/data disclosure of name, email, phone/number, package, player ID, game name, price, and status.
- **Recommended solution:** Query `OrderList::whereKey($id)->where('user_id', Auth::id())->firstOrFail()` and use Livewire authorization/locked properties.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-010 — Package purchase does not re-resolve and lock server-side package state

- **Severity:** High
- **File/Location:**
  - `app/Livewire/Frontend/User/RegularPackage.php:64-68,109-134`
  - `app/Livewire/Frontend/User/DrivePackage.php:63-67,109-134`
  - `app/Livewire/Frontend/User/FreeFirePage.php:45-49,91-113`
- **Description:** The public Livewire `selectedpackage` property/model is loaded when a package is selected and later trusted during purchase. Price and package fields are used from that state instead of loading a locked, active package by ID inside the purchase transaction.
- **Why it matters:** Package state may change or stale client/component state may be used. The purchase order can retain different data than the current package state.
- **Potential impact:** Users charged a stale price or package fields, unauthorized purchase of inactive/deactivated packages, price manipulation risk.
- **Recommended solution:** Store only a package ID. Inside a transaction, re-query `where active and id`, lock the package row, validate package category/type, and use canonical current price/title/value for all writes and balance debit.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-011 — Mobile recharge can be double-decremented by concurrent submissions

- **Severity:** High
- **File/Location:** `app/Livewire/Frontend/User/MobileRechargePage.php:87-112`
- **Description:** Validation compares against `_auth()->balance`, then performs `decrement()` separately. No user lock or atomic compare-and-decrement is present.
- **Why it matters:** Two Livewire requests for an amount can pass the same balance check and decrement concurrently.
- **Potential impact:** Negative balance or two recharge requests funded from one balance, depending on database behavior.
- **Recommended solution:** Lock the user row and perform a single conditional decrement with `DB::raw`/conditional update, or perform wallet debit through a service-level `where balance >= amount` update.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-012 — Bill payment validation is incomplete and numeric fields are weakly typed

- **Severity:** Medium
- **File/Location:** `app/Livewire/Frontend/User/BillPaymentPage.php:68-95`
- **Description:** `bill_number`, `mobile_number`, and `month` have only `required` rules. `bill_amount` is only `required`, while operator ID is required but not verified active/existent server-side.
- **Why it matters:** Arbitrary text and values can be stored, and disabled operators or nonnumeric amounts can reach the database.
- **Potential impact:** Invalid requests, malformed downstream data, negative/zero/huge debits, storage abuse.
- **Recommended solution:** Validate `selectedOperatorId` with `exists:bill_operators,id,status,active`, amount as integer/decimal bounded by a minimum and current balance, mobile number against Bangladesh patterns, bill number by a bounded alphanumeric format, and month against an allowed format/list.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-013 — Brilliant recharge fields are weakly validated

- **Severity:** Medium
- **File/Location:** `app/Livewire/Frontend/User/BrilliantRechargePage.php:59-74`
- **Description:** Brilliant account number is `required` with no string length or format. Amount validation includes balance but is tied to stale `_auth()->balance`.
- **Why it matters:** The field can contain arbitrary length/content and concurrent balance can change.
- **Potential impact:** Invalid operational requests and resource abuse.
- **Recommended solution:** Define the actual Brilliant account format; validate alpha/digits, length, and integer range. Revalidate amount against the locked current balance in a transaction.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-014 — Registration validation is weak and not consistent across web/API

- **Severity:** Medium
- **File/Location:**
  - `app/Livewire/Auth/RegistrationPage.php:27-41`
  - `app/Http/Controllers/API/AuthController.php:15-32`
  - `app/Livewire/Auth/LoginPage.php:23-32`
- **Description:** Web username is only required/unique, with no format or length. Name and username lack strong length/regex constraints. Password minimum is 6. Phone is captured by web registration but excluded from validation and stored unchecked. API registration similarly lacks string/length/phone rules and uses a separate validation implementation.
- **Why it matters:** Malformed usernames can create broken routes, poor uniqueness behavior, and account data inconsistencies. Weak passwords increase credential risk.
- **Potential impact:** Authentication/route issues, spam accounts, weak credentials, inconsistent API/web behavior.
- **Recommended solution:** Use a shared `FormRequest` or action rules: name 2-255, username 3-30 with lowercase alphanumeric/dot/underscore convention, email RFC-style, phone validated for supported format, password 10+ characters with Laravel password rules, and confirm password. Normalize and reject reserved username values.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-015 — Profile update validation is incomplete

- **Severity:** Medium
- **File/Location:**
  - `app/Livewire/Frontend/Profile/ProfilePage.php:34-48`
  - `resources/views/components/admin/⚡profile-form.blade.php:40-61`
- **Description:** Customer profile phone validation accepts only exact length 11 but does not enforce digits or Bangladesh prefix. Name validation in profile is good in the customer component, but admin profile name/username/email are only required/unique with no format or length. Phone is not validated in admin profile.
- **Why it matters:** Invalid account identifiers can be persisted and inconsistent account data can result.
- **Potential impact:** Delivery/contact failures, malformed notifications, customer support issues.
- **Recommended solution:** Use a shared profile validation class: name 2-255, username reserved-safe format, email, phone regex/length, image constraints and size.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-016 — Add-balance request validation does not validate amount or active method

- **Severity:** High
- **File/Location:** `app/Livewire/Frontend/User/AddBalancePage.php:67-111`
- **Description:** `nextStep` and `paymentMethod` accept Livewire arguments and set amount/payment method ID. `addbalance()` validates only `trx_id`. It does not validate amount, payment-method ID, payment number, or active status.
- **Why it matters:** An arbitrary amount or inactive/nonexistent method may be submitted through Livewire state. Admin approval and UI then operate on untrusted amount values.
- **Potential impact:** Invalid deposits, financial disputes, and attempts to manipulate wallet credits.
- **Recommended solution:** Define server-side allowed amount values or positive min/max rules. Re-query the active payment method in the transaction and store the server-resolved name/number. Validate trx ID format/length and uniqueness if the provider format is known.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-017 — Add-balance transaction ID lacks uniqueness and format validation

- **Severity:** Medium
- **File/Location:**
  - `app/Livewire/Frontend/User/AddBalancePage.php:89-111`
  - `database/migrations/2026_07_20_111727_create_add_balance_table.php:17-23`
- **Description:** `trx_id` is only required, has a short UI length hint, and is not unique in the database or validation.
- **Why it matters:** The same proof ID can be submitted multiple times.
- **Potential impact:** Duplicate wallet-credit requests and manual verification burden.
- **Recommended solution:** Add a canonical per-provider format, normalize input, add a database unique constraint after a data cleanup migration, and enforce idempotency per user/provider/trx ID.
- **Code change required:** Yes plus database migration/manual data review.
- **Classification:** Confirmed.

### CBA-018 — Package admin validation is too permissive

- **Severity:** Medium
- **File/Location:**
  - `resources/views/components/admin/⚡sim-package-form.blade.php:39-59`
  - `resources/views/components/admin/⚡gaming-package-form.blade.php:24-34`
- **Description:** SIM fields validate presence only and do not enforce enum values, positive price, positive integer validity, title length, or numeric type. Gaming title has no length and price uses numeric, not minimum/bounded decimal rules.
- **Why it matters:** Admin mutation may introduce negative, zero, malformed, or extreme package values.
- **Potential impact:** Invalid pricing, checkout behavior, and business/reporting corruption.
- **Recommended solution:** Use `Rule::in` enums, `decimal:0,2|min:0.01`, title max 255, validity integer 1-3650, and package category validation. Also re-query active state and canonicalize price on purchase.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-019 — Contact settings validation is almost absent

- **Severity:** Low
- **File/Location:** `resources/views/components/admin/⚡contact-form.blade.php:28-53`
- **Description:** Facebook, WhatsApp, Telegram, phone, and email use nullable/presence-only validation. The view stores arbitrary URLs/text and renders external links directly.
- **Why it matters:** Malformed values can create broken links or direct customers to unintended destinations.
- **Potential impact:** Phishing/redirection confusion and incorrect contact data.
- **Recommended solution:** Validate Facebook/Telegram URLs with `url` and allowlists, WhatsApp/phone formats, and `email:rfc`. Normalize and display values safely.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-020 — Public external contact links may be manipulated by admin settings

- **Severity:** Medium
- **File/Location:**
  - `resources/views/livewire/frontend/user/contact.blade.php:238`
  - `resources/views/livewire/frontend/inc/footer.blade.php:88`
- **Description:** Stored Facebook URL is used as an anchor and Telegram/WhatsApp values are composed into external links. Laravel Blade escaping does not prevent a valid `javascript:` URL in href from becoming an active scheme in older or unusual contexts, and no scheme allowlist is applied.
- **Why it matters:** Since contact values are admin-controlled, malformed or malicious scheme values could direct customers off-domain or to unsafe links.
- **Potential impact:** Phishing, trust damage, customer redirection.
- **Recommended solution:** Store typed fields instead of arbitrary URL strings, validate only `https://` URLs and allowed hosts, and explicitly generate links with `https://wa.me`, `https://t.me`, and `mailto:` schemes.
- **Code change required:** Yes.
- **Classification:** Confirmed from code behavior; external exploit impact depends on admin trust and browser handling.

### CBA-021 — Bill completion success route does not guard pending state or prevent repeats

- **Severity:** High
- **File/Location:** `app/Http/Controllers/Admin/BillPayController.php:48-103`
- **Description:** `billPayComplete` always updates the target record to success and uploads a proof, but does not check it is pending or prevent repeated success callbacks.
- **Why it matters:** A repeated success submission can replace the document and recreate a customer notification.
- **Potential impact:** Audit inconsistency, duplicate notifications, and overwritten evidence.
- **Recommended solution:** Require the record to be pending, lock the row, update only if current status pending, store immutable proof, and mark the related transaction once.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-022 — Bill failure amount is refunded from the component's user_id, not ownership-verified record

- **Severity:** High
- **File/Location:** `resources/views/components/admin/bill/bill-failed-component.blade.php:13-33`
- **Description:** Mount accepts `data`, sets a public `user_id`, and failure logic increments that supplied public user ID while the bill record is looked up separately.
- **Why it matters:** Public Livewire properties may be manipulated. The code does not verify the bill record's `user_id` equals the public property.
- **Potential impact:** Refund can be credited to the wrong account if tampered request state differs from the record.
- **Recommended solution:** Derive `user_id` only from the locked bill record, verify it against the record, and never accept user IDs as public editable inputs.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-023 — Order rejection increments wallet using snapshotted price

- **Severity:** Medium
- **File/Location:** `app/Livewire/Frontend/User/RegularPackage.php:118-135` and `resources/views/components/admin/⚡order-details.blade.php:38-49`
- **Description:** Rejection refunds `order->price`, which is a snapshot that may not match the original or ledger debit for each service/order. There is no transaction record for package purchases in observed code.
- **Why it matters:** The refund amount is trusted from order snapshot rather than reconciled against a financial ledger entry.
- **Potential impact:** Incorrect or duplicate refunds and inability to prove exact debit/refund amount.
- **Recommended solution:** Create a `debit` transaction for package purchase, make rejection refund tied to that transaction, lock both rows, and update status/ledger atomically exactly once.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-024 — Purchase flows lack duplicate-request idempotency

- **Severity:** High
- **File/Location:**
  - `app/Livewire/Frontend/User/RegularPackage.php:109-149`
  - `app/Livewire/Frontend/User/DrivePackage.php:109-166`
  - `app/Livewire/Frontend/User/FreeFirePage.php:91-145`
  - `app/Livewire/Frontend/User/AddBalancePage.php:98-147`
- **Description:** Repeat submissions can create duplicate order/deposit records and repeatedly manipulate wallet state. No idempotency key or pending submission lock is observed.
- **Why it matters:** Livewire retries, double clicks, and network retries can re-enter mutation methods.
- **Potential impact:** Duplicate purchases/deposit requests and inconsistent balance.
- **Recommended solution:** Generate submission keys/server-side order tokens, enforce unique constraints, and store processing status. Disable controls during processing and accept only a one-time mutation.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-025 — Google callback auto-accepts existing email account and lacks account-verification guard state

- **Severity:** Medium
- **File/Location:** `app/Http/Controllers/Auth/SocialiteController.php:32-71`
- **Description:** A Google account with an email matching an existing local account automatically links its Google ID and logs in. Existing inactive users are not checked in the callback before login.
- **Why it matters:** Social-provider linking to a matching email generally depends on provider email verification. The code marks an existing email verified once linking occurs and can log in users without rechecking `status=active`.
- **Potential impact:** Account takeover risk if provider verification/ownership assumptions differ, or reactivation of deactivated users by Google login.
- **Recommended solution:** Require Google `email_verified=true`/ownership data, require an explicit link confirmation for existing local accounts, and always check `status=active` plus role consistency before login.
- **Code change required:** Yes.
- **Classification:** Confirmed based on implementation; provider account verification behavior is a manual/deployment check.

### CBA-026 — Google login creates accounts with a hardcoded password fallback

- **Severity:** Medium
- **File/Location:** `app/Http/Controllers/Auth/SocialiteController.php:58-66`
- **Description:** New Google users receive `Hash::make('123456')` as a password.
- **Why it matters:** If a local login path accepts email/username plus password, a well-known fallback password could be dangerous if username/email is known and Google linkage/password login is not blocked.
- **Potential impact:** Known-password account takeover until users change their password.
- **Recommended solution:** Generate a cryptographically random unusable password or mark social-only accounts. Do not assign a static/default password.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-027 — Admin customer password reset uses a known static password

- **Severity:** High
- **File/Location:** `resources/views/components/admin/customer-list-table.blade.php:32-39`
- **Description:** Admin forget-password action sets any selected account password to `123456`.
- **Why it matters:** The resulting password is predictable and is reported as successful immediately.
- **Potential impact:** Immediate account takeover by anyone who knows the email/username and reset operation timing.
- **Recommended solution:** Generate a cryptographically random password, require forced first-login password change, or implement a signed, expiring reset link sent through the verified email.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-028 — Upload validation lacks maximum size and secure filename handling in profile and bill flows

- **Severity:** Medium
- **File/Location:**
  - `resources/views/components/admin/⚡profile-form.blade.php:46,56-58`
  - `app/Http\Controllers/Admin/BillPayController.php:50-74`
- **Description:** Profile photo validation has image/MIME rules but no size limit; bill upload uses image, MIME, and 5MB size. Livewire storage creates hashed filenames for profile; bill uses a server-generated name and `storeAs` in public storage.
- **Why it matters:** Profile upload can be large and public storage exposure may be unnecessary for sensitive proof documents. SVG is allowed for admin profile, and MIME/extension validation only is not enough to guarantee safe image content.
- **Potential impact:** Storage exhaustion, public disclosure of sensitive proof, and potential unsafe content handling.
- **Recommended solution:** Remove SVG from profile uploads, set max dimensions/size, inspect media type, sanitize/re-encode, and store bill proof privately with authenticated download authorization. Add deletion and malware scanning policies where applicable.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-029 — Bill proof and transaction documents are publicly stored/linkable

- **Severity:** Medium
- **File/Location:**
  - `app/Http/Controllers/Admin/BillPayController.php:61-74`
  - `resources/views/backend/bill-pay/bill-payment-details.blade.php:270-276`
  - `resources/views/livewire/frontend/user/transaction-page.blade.php:533`
- **Description:** Bill proof is stored on the `public` disk and returned by `Storage::url()`. The transaction page links to it without an authenticated/private download route.
- **Why it matters:** Public disk URLs can be directly accessed if URL remains known, and proof documents contain bill/account/payment data.
- **Potential impact:** Sensitive customer data exposure and document scraping.
- **Recommended solution:** Store proof on a private disk and add owner/admin authorization middleware for downloads. Hide direct public URLs and use signed, short-lived URLs if necessary.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-030 — N+1 and repeated queries in customer/admin listings

- **Severity:** Medium
- **File/Location:**
  - `resources/views/components/admin/customer-list-table.blade.php:63-66`
  - `resources/views/components/admin/⚡notifications-dropdown-menu.blade.php`
  - `resources/views/livewire/frontend/user/user-home.blade.php`
  - `resources/views/livewire/frontend/user/transaction-page.blade.php`
- **Description:** Customer list runs `OrderList::where(...)->count()` inside every customer row. Notification dropdown and transaction/order views use several separate relation queries. Pagination methods are also invoked repeatedly in Blade.
- **Why it matters:** Query count grows linearly with customers/results and repeated rendering can perform duplicate queries.
- **Potential impact:** Slow pages and database load during production growth.
- **Recommended solution:** Add `withCount('OrderList')` or an alias relationship and eager-load relevant relations. Refactor notification lookups into one query or categorized query. Cache computed dashboard/admin counts with invalidation.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-031 — Order dashboard and best-selling report need indexes and efficient grouping

- **Severity:** Medium
- **File/Location:**
  - `app/Http/Controllers/Admin/DashboardController.php:21-27`
  - `database/migrations/2026_07_25_110643_create_order_lists_table.php:18-54`
- **Description:** Best-selling query groups `order_lists` by `sim_package_id` and counts; dashboard fetches all orders for a total count and recent-order relations are eager-loaded. The migration has indexes mainly on foreign keys and order ID.
- **Why it matters:** `OrderList::all()` loads all order records to count one value, and grouping may scan increasing table size. Foreign key indexes exist, but `status`, `created_at`, and grouped package ID filters benefit from composite/index support.
- **Potential impact:** Memory and CPU growth as order volume increases.
- **Recommended solution:** Use `count()`, not `all()`, for totals. Add indexes for `(status, created_at)`, `(sim_package_id, id/status)`, `(user_id, created_at)`, and `package_type/order_type/status` based on query plans.
- **Code change required:** Yes plus migration and query-plan review.
- **Classification:** Confirmed and performance optimization recommendation.

### CBA-032 — Package queries cast price in SQL and sort under an index-unfriendly expression

- **Severity:** Low
- **File/Location:**
  - `app/Livewire/Frontend/User/DrivePackage.php:46`
  - `app/Livewire/Frontend/User/FreeFirePage.php:40`
- **Description:** Public package sorting uses `orderByRaw('CAST(price AS DECIMAL(10,2)) ASC')`. Price is stored as string/nullable text in gaming/SIM migrations and relationship data.
- **Why it matters:** Database casting prevents normal index use and makes sorting expensive across many products.
- **Potential impact:** Slower catalog pages as package count grows.
- **Recommended solution:** Store price as `decimal(10,2)` and use `orderBy('price')`. Run a migration to alter existing package price columns after validation.
- **Code change required:** Yes plus migration/manual data review.
- **Classification:** Confirmed.

### CBA-033 — Notification polling every three seconds and no pagination

- **Severity:** Low
- **File/Location:**
  - `resources/views/components/⚡notification-bell.blade.php:20`
  - `app/Livewire/Frontend/User/NotificationPage.php:29-49`
- **Description:** The notification bell uses Livewire polling every 3 seconds and the notification page loads all notifications for the user without pagination.
- **Why it matters:** Persistent users continuously generate server/database work, and high notification volume increases response payloads.
- **Potential impact:** Database load, bandwidth use, and slow notification pages.
- **Recommended solution:** Increase polling interval or replace with Echo/WebSockets/Server-Sent Events. Paginate notifications and index `(user_id, role, is_seen, created_at)`.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-034 — Debug/test maintenance routes expose destructive actions

- **Severity:** Medium
- **File/Location:** `routes/web.php:40-80`
- **Description:** `/emran-test` publicly runs migrate and seed. `/clear-cache` publicly invokes cache/config/route/view clearing Artisan commands and is not protected or restricted.
- **Why it matters:** The route can execute database and cache maintenance operations via any HTTP client.
- **Potential impact:** Unintended migration/seeding, cache disruption, denial of availability. `/emran-test` can rerun seed logic and alter production data depending on seeder behavior.
- **Recommended solution:** Remove both routes from production code. Gate maintenance under environment/CLI/admin secret only if required, and ensure no migration or seeding route is reachable from web/HTTP.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-035 — Livewire route user group does not bind username to authenticated account

- **Severity:** Medium
- **File/Location:** `routes/web.php:95-116`
- **Description:** The route pattern includes `username`, and middleware verifies only that the authenticated role is `user`. It does not enforce that route username equals `_auth()->username`.
- **Why it matters:** Components such as profile/password/order history depend partly on route username and cannot assume route ownership from middleware.
- **Potential impact:** Cross-account actions or disclosure in components that trust the username parameter.
- **Recommended solution:** Add a route-binding or middleware check for username, or remove username from mutation-sensitive routes and derive the ID from authentication.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-036 — Payment-method status can contain values inconsistent with migration enum

- **Severity:** Low
- **File/Location:**
  - `resources/views/components/admin/payment-methods.blade.php:70-74`
  - `database/migrations/2026_06_27_062653_create_payment_methods_table.php`
- **Description:** The toggle UI uses `inactive`, while customer queries require `status='active'`. The migration should be verified for the exact enum/status values.
- **Why it matters:** An unsupported status value may bypass UI behavior or fail database constraints depending on migration compatibility.
- **Potential impact:** Payment method availability inconsistency and database errors.
- **Recommended solution:** Standardize status as `active`/`inactive` in migration and UI. Use `Rule::in` and explicit status constants.
- **Code change required:** Yes plus migration/manual schema review.
- **Classification:** Confirmed by source inconsistency; migration details should be manually verified.

### CBA-037 — Session secure cookie and encryption depend on environment configuration

- **Severity:** Medium
- **File/Location:** `config/session.php:21,35-50,172-202`
- **Description:** Session encryption defaults false, secure cookie defaults environment-unset, and database/file/Redis storage are environment-dependent. These settings are not proven secure for production deployment by repository code.
- **Why it matters:** Without HTTPS and secure cookie configuration, session identifiers may be exposed or environment behavior may be inconsistent.
- **Potential impact:** Session hijacking or downgrade exposure on misconfigured deployments.
- **Recommended solution:** Force `secure=true`, `http_only=true`, `same_site=lax/strict`, and environment-appropriate encryption/server storage on production. Set HSTS and HTTPS redirect at the web server/framework.
- **Code change required:** Manual deployment review plus code configuration if needed.
- **Classification:** Manual review; repository does not include a secret or deployment config override.

### CBA-038 — CSRF protection is enabled in Laravel, but Livewire/API logout and public API need review

- **Severity:** Low
- **File/Location:**
  - `bootstrap/app.php`
  - `routes/web.php:125`
  - `routes/api.php:7`
- **Description:** Web routes rely on Laravel CSRF protection and Livewire supports CSRF. The public API register route is stateless and protected only by validation, while logout is POST and session invalidates credentials.
- **Why it matters:** The public API is not an explicitly authenticated or token-protected endpoint and could be abused; no CSRF weakness was found in normal web mutation routing.
- **Potential impact:** Account spam and API abuse rather than a confirmed CSRF vulnerability.
- **Recommended solution:** Retain web CSRF and session protections, add API throttling, use Sanctum for authenticated API routes, and avoid broad CSRF exception rules.
- **Code change required:** Yes for API controls; no confirmed web CSRF bypass.
- **Classification:** Low/controls gap.

### CBA-039 — Registration/password reset minimum password is weak

- **Severity:** Medium
- **File/Location:**
  - `app/Livewire/Auth/RegistrationPage.php:31`
  - `app/Http/Controllers/API/AuthController.php:19`
  - `app/Livewire/Frontend/User/ChangePassword.php:29-31`
  - `resources/views/components/admin/⚡profile-form.blade.php:75-80`
- **Description:** Password validation uses only `required|min:6` or current-password rules. Static reset and fallback passwords are also 6-character patterns.
- **Why it matters:** Weak minimums permit common passwords and are inconsistent with modern account security.
- **Potential impact:** Credential stuffing and account takeover.
- **Recommended solution:** Enforce 10-12+ character passwords or Laravel password rules with mixed complexity/compromised-password checks. Require re-authentication for sensitive changes and invalidate sessions as appropriate.
- **Code change required:** Yes.
- **Classification:** Confirmed.

### CBA-040 — No application test coverage for security and financial flows

- **Severity:** Medium
- **File/Location:**
  - `tests/Unit/ExampleTest.php`
  - `tests/Feature/ExampleTest.php`
  - `tests/Pest.php`
- **Description:** Existing tests are the default example tests and do not cover auth, ownership, transactions, wallet balances, status transitions, uploads, or rate limiting.
- **Why it matters:** Regressions in financial, auth, and authorization logic are not detected.
- **Potential impact:** Security and financial bugs may reach production unnoticed.
- **Recommended solution:** Add feature tests for ownership, role middleware, duplicate submissions, atomic wallet operations, terminal status transitions, refund uniqueness, validation, and file authorization. Add database assertions for ledger/balance consistency.
- **Code change required:** Yes.
- **Classification:** Confirmed.

## Validation Summary

### Missing or weak validations

- API registration field and privileged-field validation
- Admin package enums, positive decimals, title/validity bounds
- Add-balance amount, payment method, transaction ID uniqueness/format
- Bill amount/operator/mobile/month/bill number
- Brilliant account number
- Customer and admin profile phone/name/username
- Contact URLs, email, phone, WhatsApp/Telegram values
- Order/detail public properties and package ID state
- Password strength and static password resets

### Recommended shared Laravel rules

- Registration: `string`, `max`, unique, username regex, email, supported phone format, `Password::min(10)->letters()->numbers()->symbols()->uncompromised()`
- Package: `Rule::in`, positive `decimal`, bounded integer validity, title max 255
- Balance: positive bounded decimal/integer, active method `exists`, normalized trx ID, uniqueness
- Recharge: supported account format and positive bounded amount
- Bill: active operator `exists`, positive/bounded amount, Bangladesh mobile regex, allowed month format, bounded bill number
- Profile: unique guarded fields, phone regex, name/username rules
- Admin upload: image MIME/content, dimensions, max size, private storage for sensitive proof

## Performance and Database Recommendations

1. Replace `OrderList::all()` with `count()` and eager-load best-selling relationships.
2. Add `withCount('OrderList')` to customer list.
3. Add indexes for user/order/status/created_at and package grouping queries.
4. Store catalog prices as decimal instead of string and remove SQL casting sorts.
5. Paginate notifications and add composite indexes for unread lookups.
6. Cache or precompute dashboard counters only with explicit invalidation.
7. Avoid repeated paginator calls in Blade render paths.
8. Eager-load `sim_package`, `gaming_package`, `user`, `operator`, and `billPayment` relations where used.
9. Review generated `bootstrap/cache` and production cache settings separately during deployment; no repository evidence of application-level caching was found.

## Manual-Review Items

- Production environment APP_DEBUG, HTTPS, secure cookie, HSTS, and proxy configuration.
- Real `payment_methods` status enum/schema values.
- Google OAuth provider email verification and account-linking policy.
- Whether payment methods have official transaction ID formats.
- Whether bill proof is intended to be publicly downloadable.
- Whether deleting a user should cascade wallet, orders, and transaction history or be blocked/soft-deleted.
- Database provider support for locks and isolation level under concurrent financial operations.
- Existing historical duplicate/trx data before adding unique constraints.
- OneSignal secret and credential rotation if exposed in production history, though values were not read or reported here.

## Severity Summary

- **Critical:** 4
- **High:** 10
- **Medium:** 18
- **Low:** 4

## Key Priority for Fix Approval

Fix before production financial changes:

1. CBA-001: atomic wallet/service transactions.
2. CBA-002: repeat-safe terminal status transitions.
3. CBA-003: immutable balance approval amount.
4. CBA-004: remove generic deletion.
5. CBA-005/CBA-006/CBA-027: account identity and password handling.
6. CBA-009/CBA-035: customer ownership enforcement.
7. CBA-007: authentication and mutation rate limits.
