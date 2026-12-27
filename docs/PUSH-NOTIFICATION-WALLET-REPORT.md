# PUSH-NOTIFICATION-WALLET-REPORT

## Scope

This report documents the Phase 5 push notification and wallet balance enhancement work. It covers the existing OneSignal integration, professional notification messages, insufficient-balance handling, and wallet transaction locking. No real customers were notified, no real payments were processed, no production database was accessed, and no migration was executed.

## 1. Existing Push Notification Provider

### Provider

- Provider: OneSignal Web Push
- Package/integration: OneSignal Web SDK v16 and OneSignal REST API
- Browser SDK: `https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js`
- Service worker: `public/OneSignalSDKWorker.js`
- Laravel integration: Direct HTTP REST call from `app/Http/Controllers/SendNotification.php`
- No separate Laravel OneSignal package is declared in `composer.json`.
- The alert library used for in-app alerts is SweetAlert2 11.26.25.

### Configuration

- OneSignal App ID: `ONESIGNAL_APP_ID`
- OneSignal REST API key: `ONESIGNAL_REST_API_KEY`
- Configuration location: `config/services.php`
- REST endpoint: `https://onesignal.com/api/v1/notifications`
- Admin targeting: OneSignal tag `role=admin`

## 2. Existing Notification Architecture

### Browser integration

- Customer layout initializes OneSignal and removes the `role` tag.
- Admin layout initializes OneSignal and adds `role=admin`.
- Public layout OneSignal initialization is currently not active.
- Laravel triggers REST notifications from Livewire customer actions.
- Browser notifications do not store device/subscription records in the Laravel database.
- OneSignal itself manages browser subscription identifiers and tokens.

### Server integration

- `SendNotification` sends notifications synchronously through Laravel HTTP.
- Notifications target subscribers with the admin role tag.
- Triggered events include:
  - Add-balance request
  - Regular/drive SIM package order
  - Gaming package order
  - Mobile recharge request
  - Brilliant recharge request
  - Bill payment request

### In-app notification system

- Laravel `notifications` database records are also created for admin/customer state changes.
- Notifications are separate from browser push delivery and do not represent provider delivery guarantees.

## 3. Notification Issues Discovered

- Customer layout requested browser permission automatically, which can be intrusive and browser-policy dependent.
- REST notification calls had no bounded connection/read timeout.
- OneSignal failures were logged inconsistently and one provider response exposed response details unnecessarily.
- Some push messages used Bengali-only wording, inconsistent formatting, or symbols that obscured meaning.
- Regular package purchases did not trigger a OneSignal push even though drive/gaming purchases did.
- Provider response logging could expose unnecessary provider data.
- Browser OneSignal subscriptions/tokens are not modeled in Laravel, so Laravel cannot validate individual player/subscription IDs.
- No provider delivery queue or retry job exists.
- Notification delivery success is provider acceptance, not guaranteed device delivery.

## 4. Notification Fixes Implemented

### Delivery handling

- Added HTTP connection timeout of 4 seconds and response timeout of 8 seconds.
- Added safe URL validation for notification redirect URLs.
- Added provider response validation and concise success/error responses.
- Provider logs now contain notification ID and recipient count rather than full response payloads.
- REST credentials remain server-side and are not exposed in browser/log responses.

### Permission handling

- Removed automatic permission prompts from public, customer, and admin layouts.
- Disabled OneSignal's default floating `notifyButton` bell icon.
- Added explicit Enable Notifications buttons that call the OneSignal permission prompt only after a user click.
- Added default OneSignal sound fields for supported platforms in the REST payload.
- Permission should now be requested from an explicit notification-permission user action when the UI provides one.
- Existing OneSignal role tagging behavior is preserved as fallback.
- Admin browser sessions now set OneSignal external alias `external_id` to the Laravel admin user ID.
- Server notifications prefer `include_external_user_ids` for active admins and fall back to `role=admin` tag targeting.

### Trigger consistency

- Added OneSignal push to regular package purchase flow.
- Preserved existing drive/gaming package triggers.
- Preserved add-balance, mobile recharge, Brilliant recharge, and bill payment triggers.

### Professional push messages

- Add-balance: “New wallet balance request” with amount and review action.
- Mobile recharge: “New mobile recharge request” with amount.
- Brilliant recharge: “New Brilliant recharge request” with amount.
- Bill payment: “New bill payment request” with amount.
- Regular SIM: package name and order value.
- Drive SIM: package name and order value.
- Gaming: package name and order value.

### In-app notification wording

- Improved mobile and Brilliant recharge status titles/descriptions.
- Improved order delivered/rejected titles and refund wording.
- Improved wallet balance approval/rejection titles.
- Improved bill success/failure titles and amount formatting.
- Improved customer success flashes for add-balance, recharge, bill, package, and profile actions.

## 5. Wallet Architecture Analysis

The existing wallet is stored in `users.balance` as a decimal balance.

Existing models/flows:

- `App\Models\User`
- `App\Models\Transactions`
- `App\Models\OrderList`
- `App\Models\AddBalance`
- `App\Livewire\Frontend\User\AddBalancePage`
- Regular, drive, and gaming package Livewire purchase components
- Mobile recharge, Brilliant recharge, and bill payment Livewire components

Existing behavior:

- Add-balance requests remain pending until admin approval.
- Admin approval increments wallet balance.
- Package/recharge/bill submissions debit wallet balance before service request creation.
- Rejection or failure flows may increment wallet balance back.

## 6. Insufficient Balance Implementation

### Customer package, recharge, and bill handling

- The server re-resolves the current wallet balance and canonical amount inside a database transaction.
- Frontend values are not used as the debit authority.
- Insufficient balance now dispatches `insufficient-balance-alert` through SweetAlert2.
- The alert displays:
  - Current Balance
  - Package/Request Amount
  - Required Additional Balance
  - Add Balance and Cancel actions
- The Add Balance button redirects to the existing `/{username}/add-balance` route.
- No successful order/request is created when the balance check fails.
- No wallet balance is deducted for an insufficient-balance result.

### Package flows updated

- Regular SIM package purchase
- Drive package purchase
- Free Fire/gaming package purchase

### Additional wallet flows updated

- Mobile recharge
- Brilliant recharge
- Bill payment

## 7. Transaction Safety Improvements

### Database locking and transactions

- Regular, drive, and gaming package purchases use database transactions and user row locks.
- Mobile recharge, Brilliant recharge, and bill payment now also use database transactions and user row locks.
- Balance is checked inside the transaction using the locked database record.
- Balance-before and balance-after values are written to `transactions` from canonical server values.
- Service request creation and transaction/notification creation occur in the same transaction.
- Provider HTTP notification happens after local database transaction success, so provider failure cannot roll back local financial writes.

### Duplicate/UI protection

- Package purchase buttons are disabled while Livewire processing.
- Server-side row locks remain the final duplicate/race authority.
- Existing order IDs and status guards remain preserved.

## 8. Modified Files

- `app/Http/Controllers/SendNotification.php`
- `resources/views/layouts/user/user-app.blade.php`
- `resources/views/backend/partials/admin-app.blade.php`
- `resources/js/frontend.js`
- `resources/js/admin.js`
- `app/Livewire/Frontend/User/RegularPackage.php`
- `app/Livewire/Frontend/User/DrivePackage.php`
- `app/Livewire/Frontend/User/FreeFirePage.php`
- `app/Livewire/Frontend/User/MobileRechargePage.php`
- `app/Livewire/Frontend/User/BrilliantRechargePage.php`
- `app/Livewire/Frontend/User/BillPaymentPage.php`
- `app/Livewire/Frontend/User/AddBalancePage.php`
- `resources/views/components/admin/⚡mobile-recharge-request-table.blade.php`
- `resources/views/components/admin/⚡brilliant-recharge-request-table.blade.php`
- `resources/views/components/admin/⚡order-details.blade.php`
- `resources/views/components/admin/⚡add-balance-details.blade.php`
- `resources/views/components/admin/bill/bill-failed-component.blade.php`
- `app/Http/Controllers/Admin/BillPayController.php`
- `resources/views/livewire/frontend/user/regular-package.blade.php`
- `resources/views/livewire/frontend/user/drive-package.blade.php`
- `resources/views/livewire/frontend/user/free-fire-page.blade.php`

## 9. Database Changes

- No database migration was created or executed.
- No wallet, transaction, order, or notification table structure was changed.
- No live or local destructive database operation was performed.

## 10. Testing Results

### Automated checks

- PHP syntax checks passed for modified PHP and Blade/PHP files.
- `php artisan test`: 2 tests passed, 2 assertions.
- `npm run build`: passed; Vite 8.0.16 built the frontend and admin assets successfully in 2.97 seconds.

### Notification tests not performed

- No real OneSignal delivery test was performed.
- No real customer subscription was created or notified.
- Provider credentials and live provider response were not read or tested.
- Browser notification permission and redirect behavior require staging browser testing.

### Wallet tests not performed with real database writes

The implementation was reviewed and syntax/build-tested, but staging database tests should cover:

- Balance 200, package 300: block, alert, no debit, no order.
- Balance 500, package 300: allow, exact debit 300, order/transaction creation.
- Exact equal balance: allow and result in zero balance.
- Balance 0: block and show Add Balance action.
- Simultaneous package requests: no duplicate debit/order.
- Tampered package price: actual database price used.
- Unauthorized wallet modification: rejected.
- Mobile, Brilliant, and bill insufficient-balance variants.

## 11. Remaining Issues

- Individual OneSignal subscriptions are not stored or managed by Laravel.
- Invalid/expired OneSignal subscriptions are managed by OneSignal, but Laravel has no direct rollback/delivery token list.
- No queue/retry worker exists for OneSignal notification delivery.
- Browser permission should be enabled through an explicit consent action rather than automatic initialization.
- Notification delivery to a real admin subscriber requires a staging tag/permission test.
- Transaction protection still requires database-concurrency testing for simultaneous submissions.
- Add-balance approval/rejection state transitions need staging repeat-action testing.
- Private bill proof storage remains a separate security/deployment task.
- No payment gateway callback/webhook exists in the current codebase.

## 12. Production Deployment Requirements

1. Deploy and test in staging first.
2. Verify OneSignal App ID and REST API key are configured without exposing them in source or logs.
3. Test admin tag assignment in a staging browser and remove stale tags from test subscriptions.
4. Test notification permission explicitly and verify click redirects.
5. Test all insufficient-balance alerts with safe staging accounts.
6. Test exact, high, low, zero, and concurrent balance scenarios.
7. Confirm wallet balance and transaction table values after every staging purchase.
8. Do not run live notifications to real customer devices during testing.
9. Do not execute migrations or database changes against production.
10. Build frontend assets and deploy through the existing release process.
11. Monitor notification logs and wallet ledger inconsistencies after deployment.
12. Use provider dashboard delivery reports to validate OneSignal acceptance versus real device delivery.
