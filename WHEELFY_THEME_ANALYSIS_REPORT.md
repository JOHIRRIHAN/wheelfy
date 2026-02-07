# Wheelfy WordPress Theme – Full Analysis Report

**Purpose:** Analysis only. No code changes.  
**Date:** February 2025  
**Scope:** Complete theme structure, data flow, workflows, security, and recommendations.

---

## 1. Theme Structure Overview

### 1.1 Directory Layout

| Path | Purpose |
|------|---------|
| **Root** | `functions.php` (main bootstrap, ~18,770 lines), `style.css`, `front-page.php`, `index.php`, `header.php`, `footer.php`, `404.php`, `archive.php`, `page.php`, `single.php`, `search.php` |
| **page-*.php** | Page templates: dashboard (customer/partner), login, register, pricing, select-partner, partner-quotation, partner-profile, request-proposal, sell-your-car, subscription-checkout, FAQ, how-it-works, car-maintenance, car-sales, partners, forms (all-services, car-accessories, previous-service, sell-car, service-book) |
| **form/** | Reusable form markup: `all-services-form.php`, `car-accessories-form.php`, `previous-service-form.php`, `sell-car-form.php`, `service-book-form.php` |
| **admin/** | Admin UI and logic: `admin-dashboard.php`, `admin-functions.php`, `admin-users.php`, `admin-request.php`, `admin-payments.php`, `admin-offers.php`, `admin-subscriptions.php`, `admin-leads.php`, `admin-reviews.php`, `admin-reviews-functions.php`, `admin-chat.php`, `admin-reports.php`, `admin-reports-functions.php`, `admin-activities.php` |
| **includes/** | `subscription-management.php`, `payment-gateway.php`, `chat-security.php`, `cmb2-init.php`, `cmb2-fields.php`, `cmb2-helpers.php`, `tgm-config.php` |
| **template-parts/** | Home sections (hero, features, services, how-it-works, testimonials, CTA), how-it-works blocks, services (maintenance/sales) |
| **template-privacy.php / template-terms.php** | Legal page templates with CMB2 + custom meta boxes |
| **js/** | `main.js` (frontend) |
| **assets/** | Images, admin CSS |
| **vendor/** | Composer deps (e.g. dompdf, sabberworm CSS parser) |

### 1.2 Load Order (Bootstrap)

1. **functions.php** (no code changed)
   - Defines partner plan/badge helpers, GTranslate cookie sync, output buffering for forms.
   - Requires: `includes/cmb2-init.php`, `includes/cmb2-fields.php`.
   - Then: `includes/subscription-management.php`, `includes/chat-security.php`, `includes/payment-gateway.php`.
   - Registers: roles, pages, template redirect, form handlers (init priority 0), enqueue scripts, admin menu and callbacks.
   - Admin callbacks `require_once` each admin page when that menu item is opened (e.g. `admin-dashboard.php`, `admin-functions.php`, etc.).
2. **init (priority 1):** `wheelfy_load_admin_functions`, `wheelfy_load_reviews_functions`, `wheelfy_load_reports_functions` so AJAX handlers from admin are registered.
3. **template_redirect (priority 1):** `wheelfy_template_redirect` maps slugs (e.g. `customer-dashboard`, `partner-dashboard`, `select-partner`) to page templates and serves them without requiring WP pages to exist.

### 1.3 PHP Template Files (Key Ones)

- **Dashboards:** `page-dashboard-customer.php`, `page-dashboard-partner.php` (role-check, then full dashboard UI and inline logic).
- **Auth:** `page-login.php`, `page-register.php` (forms + handlers in functions.php).
- **Flows:** `page-select-partner.php`, `page-partner-quotation.php`, `page-request-proposal.php`, `page-sell-your-car.php`, `page-subscription-checkout.php`, `page-pricing.php`.
- **Static/marketing:** `front-page.php`, `page-how-it-works.php`, `page-car-maintenance.php`, `page-car-sales.php`, `page-partners.php`, `page-faq.php`, `page-partner-profile.php`.

---

## 2. functions.php – High-Level Sections

- **~1–700:** Partner plan/badge, GTranslate sync, CMB2 legal metaboxes, policy save, roles, page creation, template redirect, widgets, plugin checks.
- **~1200–2900:** Enqueue scripts/styles, theme options, registration handler (`wheelfy_handle_registration`).
- **~3387–4380:** Form handlers: car accessories, sell car, service book, previous service, all services, partner selection, direct service request. All use transients and/or user meta; partner selection also writes `customer_service_requests`.
- **~4410–4850:** `wheelfy_update_request_status` (AJAX): status + offer price/note; updates transients, user meta, or post meta depending on request type.
- **~4876+:** AJAX: get partner requests, cancel customer request, get customer requests, profile upload/update, reverse geocode, nearby partners, bio/social/professional info, subscription plan CRUD, notifications, ratings, reviews, conversations, chat (threads, messages, send, delete, upload), accept/delete/complete request, mark in progress, confirm completion, customer approve offer/confirm sale/confirm completion, submit review, partner services CRUD, invoice download/email/mark paid.
- **~5280–5600:** Partner revenue (posts + `customer_service_requests`), total purchase value (dealership), commission calculation, **commission invoices table** creation and `wheelfy_record_commission_invoice`.
- **~7860–8040:** Admin menu (Customer/Partner Dashboard redirects, Admin Dashboard, Users, Request, Subscriptions, Payments, Offers, Reviews, Reports, Activities, Maps Settings).
- **~9020–9135:** Template redirect slug → template map.
- **~9640+:** Theme Settings menu (Header, Footer, Contact, Colors, Business, etc.) and CMB2 options.
- **~11253–11380:** `wheelfy_handle_proposal_submission`: maintenance → `wp_insert_post` (post_type `post`) + `_proposal_*` meta; sell → transient + redirect to select-partner.
- **~11659+:** Notifications (user meta `wheelfy_notifications`), chat helpers (threads in options, messages in options, user meta `wheelfy_chat_threads`), reviews, eligibility, completions, invoices.

---

## 3. Custom Hooks, Filters, and Actions

- **Actions:** ~176 `add_action` / `do_action` references in theme (excluding vendor). Main groups:
  - **init:** Form handlers (0), GTranslate sync (0), load admin/reviews/reports (1), enqueue (wp_enqueue_scripts), template_redirect.
  - **after_setup_theme / after_switch_theme:** Roles, pages, subscription tables, commission table, payment tables, theme activation.
  - **admin_init:** Create tables if missing, prevent WPForms install, optional subscription table check.
  - **admin_menu:** All admin and theme settings pages.
  - **wp_ajax_*:** All AJAX handlers (see Section 6).
- **Filters:** e.g. `wp_mail_smtp_admin_get_plugins`, `tgmpa_plugins` (plugin suggestions), CMB2 field defaults.
- **Custom do_action:** e.g. `wheelfy_message_sent`, `wheelfy_payment_completed` (payment-gateway → subscription/commission logic).

---

## 4. User Meta, Options, Transients, and Database

### 4.1 User Meta (wp_usermeta)

| Meta Key | Used By | Purpose |
|----------|---------|---------|
| `user_type` | Registration, dashboards | `customer` / `partner` |
| `user_status` | Admin, registration | e.g. `pending`, `active` (partner approval) |
| `customer_service_requests` | Request/offer flow | Serialized array of requests: `request_id`, `partner_id`, `status`, `form_data`, `offer_price`, `final_sale_price`, etc. |
| `subscription_plan` | Legacy fallback | Plan slug (e.g. basic, premium, exclusive) |
| `wheelfy_subscription_plan_id` | Legacy fallback | Plan ID from options (legacy) |
| `wheelfy_custom_offer_limit` | Admin override | Override partner offer limit |
| `business_name`, `company_tax_id`, `partner_type`, `phone_number` | Partner profile | Company and type (repair_shop / car_dealership) |
| `profile_image_id`, `user_bio`, `phone_number`, `user_location` | Profile | Avatar, bio, phone, location |
| `user_facebook`, `user_twitter`, `user_instagram`, `user_linkedin` | Profile | Social links |
| `partner_profession`, `partner_price`, `partner_experience`, `partner_verified` | Partner | Professional info and verification |
| `wheelfy_notifications` | Notifications | Array of notification items (read/unread) |
| `wheelfy_chat_threads` | Chat | Map of thread_id => thread data for listing conversations |
| `wheelfy_deleted_conversations`, `wheelfy_deleted_conversations_timestamps` | Chat | Soft-delete / hide conversations |
| `message_notifications`, `review_notifications`, `email_notifications` | Settings | Notification preferences |

### 4.2 Options (wp_options)

- **CMB2 theme options:** e.g. header, footer, contact, colors, business (keys vary in `cmb2-fields.php`).
- **Request/chat:**  
  - `wheelfy_thread_{thread_id}` – thread data (customer_id, partner_id, request_id, created, last_message_at, etc.).  
  - `wheelfy_messages_{thread_id}` – array of messages (sender_id, text, attachments, read, deleted, etc.).
- **Pending requests (guest):** `wheelfy_pending_requests_{md5(email)}` – array of request entries before account linking.
- **Theme/plugin:** `wheelfy_pages_created`, `wheelfy_subscription_db_version`, `wheelfy_payment_tables_version`, `wheelfy_encryption_key`, `wheelfy_currency`, `wheelfy_theme_options`, etc.

### 4.3 Transients

- `car_accessories_request_{request_id}` – initial form data (short TTL, e.g. 1 hour) before partner selection.
- `car_accessories_request_{request_id}_partner_{partner_id}` – per-partner request data (up to 30 days); status, offer_price, form_data, etc.
- Various caches for partner ratings, reports, etc. (deleted on relevant updates).

### 4.4 Custom Database Tables

| Table | Purpose |
|-------|---------|
| `{prefix}wheelfy_subscription_plans` | Plan definitions (slug, price, commission_rate, bidding_restriction, features, stripe ids, etc.) |
| `{prefix}wheelfy_partner_subscriptions` | Partner subscriptions (user_id, plan_id, status, start/end/next_payment_date, stripe_subscription_id, etc.) |
| `{prefix}wheelfy_subscription_payments` | Subscription payment records (subscription_id, amount, status, transaction_id, etc.) |
| `{prefix}wheelfy_audit_logs` | Audit trail (user_id, action, object_type, object_id, details, ip, etc.) |
| `{prefix}wheelfy_payment_transactions` | Payment gateway transactions (transaction_id, user_id, plan_id, gateway, amount, status, etc.) |
| `{prefix}wheelfy_commission_invoices` | Commission records per completed request (partner_id, customer_id, request_id, request_type, gross_amount, commission_amount, status, invoice_number, completed_at, paid_at, etc.) |
| `{prefix}wheelfy_blocked_messages` | Chat security – logged blocked messages (user_id, thread_id, message_text, detected_pattern, etc.) |

### 4.5 WordPress Core Storage

- **Posts:** Maintenance “proposals” stored as `post_type = 'post'` with meta: `_proposal_request_type`, `_proposal_status`, `_proposal_car_*`, `_proposal_email`, `_proposal_offer_price`, `_proposal_offer_note`, `partner_id`, etc. This mixes proposals with blog posts in `wp_posts`.
- **Users:** Standard `wp_users` + roles `customer`, `partner`, `administrator`.

---

## 5. AJAX Handlers and “API” Flow

### 5.1 No REST API

- No `register_rest_route` or WP_REST usage in the theme. All dynamic operations use **wp_ajax_** (and one nopriv for notifications count and two for reverse geocode / nearby partners).

### 5.2 AJAX Handlers (Grouped)

**functions.php**

- Request/offer: `update_request_status`, `wheelfly_check_offer_limit`, `get_partner_requests`, `cancel_customer_request`, `get_customer_requests`, `wheelfy_accept_request`, `wheelfy_delete_request`, `wheelfy_complete_request`, `wheelfy_mark_in_progress`, `wheelfy_confirm_completion`, `wheelfy_customer_approve_offer`, `wheelfy_customer_confirm_sale`, `wheelfy_customer_confirm_completion`.
- Profile/map: `upload_profile_image`, `update_profile_info`, `wheelfy_reverse_geocode` (nopriv), `wheelfy_get_nearby_partners` (nopriv), `update_bio`, `update_social_links`, `update_professional_info`.
- Subscription (theme): `wheelfy_get_subscription_plan`, `wheelfy_save_subscription_plan`, `wheelfy_delete_subscription_plan`.
- Notifications: `get_notifications`, `get_notification_count` (nopriv), `mark_notification_read`, `mark_all_notifications_read`.
- Reviews/ratings: `wheelfy_get_partner_rating` (nopriv), `get_eligible_partners`, `create_review`, `cancel_review`, `get_customer_reviews`, `wheelfy_submit_review`.
- Chat: `get_conversations`, `search_conversations`, `search_partner_conversations`, `get_or_create_thread`, `update_message_notifications`, `update_review_notifications`, `update_email_notifications`, `get_thread_messages`, `wheelfy_refresh_nonce`, `send_message`, `delete_message`, `delete_conversation`, `upload_attachment`, `wheelfy_get_attachment_url`.
- Partner services: `save_partner_service`, `delete_partner_service`.
- Invoices: `wheelfy_download_invoice`, `wheelfy_email_invoice`, `wheelfy_mark_invoice_paid`.

**includes/subscription-management.php**

- `wheelfy_get_plan_db`, `wheelfy_save_plan_db`, `wheelfy_delete_plan_db`, `wheelfy_partner_subscribe`, `wheelfy_get_subscription_stats`, `wheelfy_get_subscriptions_list`, `wheelfy_admin_cancel_subscription`.

**includes/payment-gateway.php**

- `wheelfy_process_checkout`, `wheelfy_verify_paypal_payment`, `wheelfy_get_checkout_data`, `wheelfy_admin_complete_bank_transfer`.

**includes/chat-security.php**

- `wheelfy_validate_message` (pre-send validation).

**admin/admin-functions.php**

- `wheelfy_get_user_profile`, `wheelfy_update_user_status`, `wheelfy_get_subscription_plan`, `wheelfy_save_subscription_plan`, `wheelfy_delete_subscription_plan` (admin-side plan CRUD).

**admin/admin-reviews-functions.php**

- `wheelfy_approve_review`, `wheelfy_reject_review`, `wheelfy_delete_review`, `wheelfy_recalculate_partner_ratings`.

**admin/admin-reports-functions.php**

- `wheelfy_view_system_report`, `wheelfy_filter_reports`, `wheelfy_delete_report`.

All AJAX endpoints expect nonce (usually `wheelfy_nonce`) and role/capability checks where relevant; many return JSON via `wp_send_json_success` / `wp_send_json_error`.

---

## 6. Dashboard Logic (Admin, Partner, Customer)

### 6.1 Access Rules

- **Customer dashboard** (`page-dashboard-customer.php`): Logged in, role `customer`. Administrators are redirected to wp-admin; partners to partner dashboard. Non-customers can be forced to `customer` role.
- **Partner dashboard** (`page-dashboard-partner.php`): Logged in, role `partner`, OR administrator with `user_id` query param viewing that partner (then `viewing_user_id` = that partner). Customers redirected to customer dashboard.
- **Admin dashboard:** WP admin menu; capability `manage_options`. All sub-pages (Users, Request, Subscriptions, Payments, Offers, Reviews, Reports, Activities, Maps) require `manage_options`. Customer/Partner Dashboard menu items redirect to frontend `/customer-dashboard` and `/partner-dashboard`.

### 6.2 Data Shown

- **Customer:** Requests from `customer_service_requests` (+ transients), notifications, reviews given, messages received count, profile completion, recent activities. Request actions: cancel, approve offer, confirm sale, confirm completion, submit review; chat and invoices.
- **Partner:** Requests from transients + user meta (via `wheelfy_get_partner_requests_data` and partner request list), stats (active requests, completed jobs, revenue, reviews, messages), profile, services, commission invoices. Actions: accept, delete, update status/offer, mark in progress, complete, send message.
- **Admin:** Overview, user management (customers/partners, status, plan), request list, subscriptions, payments, offers, reviews (approve/reject/delete, recalculate ratings), reports (view/filter/delete), activities, maps settings. Leads page exists but uses **dummy data** (no live DB).

---

## 7. Request, Subscription, Payment, and Chat Systems

### 7.1 Request Flow (Dual Path)

**Path A – Transient + user meta (main flow for forms)**

1. Form submit (car accessories, sell car, service book, previous service, all services, or proposal with “sell”) → handler generates `request_id` (e.g. `uniqid('req_', true)`), saves form to `car_accessories_request_{request_id}` transient, redirects to `/select-partner?request_id=...`.
2. Partner selection → `wheelfy_handle_partner_selection`: for each selected partner, creates/updates `car_accessories_request_{request_id}_partner_{partner_id}` transient and appends to user meta `customer_service_requests` (if logged in), or to `wheelfy_pending_requests_{md5(email)}` for guests. Notifications and emails to partners.
3. Partner quotation page loads request from transient (or from user meta if transient missing). Partner submits offer/status via AJAX `update_request_status` → updates transient and same entry in `customer_service_requests` (status, `offer_price`, `offer_note`).
4. Status progression: `pending` → `waiting_customer_approval` → `accepted` → `in_progress` / `pending_completion` → `complete`/`completed`. Cancel and delete are supported.
5. Customer actions (AJAX): approve offer, confirm sale (sell_car with `final_sale_price`), confirm completion; then review and invoice (commission recorded in `wheelfy_commission_invoices`).

**Path B – Post-based (maintenance proposal only)**

1. Request for proposal form (maintenance) → `wheelfy_handle_proposal_submission` → `wp_insert_post` (post_type `post`) + `_proposal_*` meta. No transient.
2. Partner sees post in “requests”; accept/offer/status updates go through same or similar status logic and post meta (`_proposal_status`, `_proposal_offer_price`, etc.). Revenue and completion logic consider both posts and `customer_service_requests`.

### 7.2 Subscription System

- **Plans:** Stored in `wheelfy_subscription_plans` (basic, premium, exclusive; price, commission_rate, bidding_restriction, etc.). Optional legacy fallback: user meta `subscription_plan`, `wheelfy_subscription_plan_id`.
- **Partner subscription:** `wheelfy_partner_subscriptions` (user_id, plan_id, status, dates, stripe_subscription_id). Current plan resolved by `wheelfy_get_partner_current_plan` (in subscription-management.php); theme uses `wheelfy_get_partner_plan_slug` which prefers this then falls back to user meta.
- **Offer limits:** Basic = 3 active offers (by plan or `wheelfy_custom_offer_limit`); premium/exclusive = unlimited. Active count from transients (status in waiting_customer_approval, accepted, in_progress, pending_completion). Post-based proposals are not counted by the same transient-based counter (documented in PHASE1_PHASE2).
- **Payments:** `wheelfy_subscription_payments` records; checkout and webhooks in payment-gateway.php; `wheelfy_payment_completed` triggers commission/payout logic.

### 7.3 Payment

- **Gateways:** Stripe, PayPal, bank transfer, cash (payment-gateway.php). Transactions in `wheelfy_payment_transactions`. Webhooks: `template_redirect` for `wheelfy-payment/webhook/stripe` and `.../paypal`.
- **Commission:** On completion, `wheelfy_record_commission_invoice` inserts into `wheelfy_commission_invoices`. Plan rate from subscription; exclusive can have waiver status. Admin can mark invoice paid, download/email invoice.

### 7.4 Chat

- **Storage:** No dedicated chat table. Threads: option `wheelfy_thread_{thread_id}`. Messages: option `wheelfy_messages_{thread_id}`. User’s list: `wheelfy_chat_threads` (user meta). Blocked message log: table `wheelfy_blocked_messages` (chat-security.php).
- **Thread creation:** `wheelfy_get_or_create_thread(customer_id, partner_id, request_id)`; thread_id derived from sorted user ids + request_id. Linked to request; can become read-only when request is completed.
- **Flow:** Send message → `wheelfy_validate_chat_message` (contact-info blocking) → append to `wheelfy_messages_{thread_id}`, update thread last_message_at, notify recipient. Conversations list and search use options + user meta. Delete message/conversation soft-deletes or updates user’s deleted list.

---

## 8. Data Flow Summary

- **Creation:** Forms → handlers → transients and/or user meta (and for maintenance proposal → posts). Partner selection and status updates → same transients + `customer_service_requests`. Subscriptions and payments → custom tables. Chat → options + user meta. Notifications → user meta.
- **Validation:** Nonces on forms and AJAX; sanitization (e.g. `sanitize_text_field`, `sanitize_email`); capability/role checks on dashboards and admin. Chat: regex-based contact-info validation before save.
- **Retrieval:** Dashboards and AJAX read from user meta, transients, options, custom tables, and (for revenue/completion) posts with `_proposal_*` meta. Many lists scan all customers’ `customer_service_requests` or all transients (no indexing by request_id in DB).
- **Display:** Customer dashboard shows requests from `customer_service_requests` (and transient when needed); partner dashboard gets requests via `wheelfy_get_partner_requests_data` (transient-first). Admin request/reports use user meta and transients. Chat UI uses options for thread/messages.
- **Status changes:** `wheelfy_update_request_status` and several dedicated AJAX handlers (accept, complete, mark in progress, confirm completion, customer approve/confirm) update transient + user meta or post meta and send notifications/emails.
- **Permissions:** Customer only own requests; partner only requests where they are the assigned partner; admin `manage_options` for all. Chat: only participants of a thread can read/send; read-only when request completed.

---

## 9. Main Business Workflows

1. **Request creation** – Customer fills form (any of the 5 form types or proposal sell/maintenance) → request_id + transient (+ post for maintenance) → redirect to select-partner or thank you.
2. **Bidding/offers** – Partner sees request (transient or post), submits offer/price via update_request_status or accept; offer limit enforced for transient path (basic plan). Customer sees offer, can approve.
3. **Payments** – Subscription checkout (Stripe/PayPal/bank) → `wheelfy_payment_transactions`; payment completed → commission and payout logic. One-off commission per completed job in `wheelfy_commission_invoices`.
4. **Subscriptions** – Plan CRUD (admin), partner subscribe (AJAX), status and dates in `wheelfy_partner_subscriptions`; optional Stripe subscription id.
5. **Chat** – Create thread when request accepted (or on first message); send message (with validation); list/search conversations; soft-delete; read-only when request completed.
6. **Completion** – Partner marks in progress → pending completion → complete; customer confirms completion (and for sell_car, confirms sale with final price). Commission recorded; review allowed; invoice generated.

---

## 10. Dependencies Between Modules

- **functions.php** is the hub: loads includes, registers all form and AJAX handlers, and calls into subscription, payment, and chat helpers. Subscription and payment are required for plan and commission; chat-security is required for message validation.
- **Subscription:** Plan slug/limit used in request flow (offer limit, commission rate). Partner plan from `wheelfy_partner_subscriptions` or user meta.
- **Payment:** Checkout and webhooks create transactions and trigger `wheelfy_payment_completed`; subscription-management and functions.php use it for commission and payouts.
- **Chat:** Depends on request/partner/customer identity and request_id for thread creation and read-only state. Uses options + user meta; no direct dependency on subscription/payment tables.
- **Admin:** Admin-functions, admin-reviews-functions, admin-reports-functions are loaded on init for AJAX; admin pages are required when menu item is opened. Admin-offers/admin-request/admin-payments/admin-subscriptions depend on same request and payment data as frontend.

---

## 11. Technical Debt, Risks, and Weak Points

- **Monolithic functions.php (~18.7k lines):** Hard to maintain and test; one syntax error can break the whole theme. Refactor into includes by domain (e.g. requests, chat, profile, notifications, commission).
- **Dual request storage (transient+user meta vs post):** Two code paths; post-based flow mixes proposals with blog posts and is not counted for offer limits. Risk of inconsistent behavior and reporting.
- **Transient-based request listing:** Partner/customer request lists rely on transients (and fallback to user meta). Transients can expire; code does fallback but scanning all users’ `customer_service_requests` or all transients is not scalable and no DB index on request_id.
- **Chat in options:** `wheelfy_thread_*` and `wheelfy_messages_*` in wp_options can grow large and slow autoload if many threads/messages. No dedicated table with indexes.
- **Admin Leads page:** Uses dummy data only; not wired to real requests/offers. Misleading if used as “live” view.
- **Typo:** `wheelfly_` vs `wheelfy_` in some function names (e.g. `wheelfly_check_offer_limit`, `wheelfly_can_partner_send_offer`) – can cause confusion and copy-paste errors.
- **Security:** Nonces and sanitization are used throughout; capability checks on admin. Remaining risks: any raw SQL should use `$wpdb->prepare`; file upload (profile/chat) should validate types and size (partially done); rate limiting on login/AJAX not evident.
- **Performance:** Many `get_option`/`get_user_meta` calls per request; no object cache or batch loading for header/footer options. Large functions.php loaded every request.

---

## 12. Security and Performance (Summary)

- **Security:** Role separation (customer/partner/admin), nonces on forms and AJAX, sanitization and escaping in many places, contact-info blocking in chat. Gaps: ensure every custom query uses prepared statements; restrict upload mime types and size; consider rate limiting for sensitive actions.
- **Performance:** Big single file; options-based chat; listing requests by scanning meta/transients. Recommendations: split functions.php, move chat to a table with indexes, consider caching or indexing for request listing and theme options.

---

## 13. Internal Map (Quick Reference)

### Features → Main Files

| Feature | Main files |
|--------|------------|
| Request creation (forms) | functions.php (handlers), form/*.php, page-select-partner.php, page-partner-quotation.php |
| Request/offer status | functions.php (update_request_status, accept, complete, confirm, cancel) |
| Customer dashboard | page-dashboard-customer.php, functions.php (get_customer_requests, activities, reviews, chat) |
| Partner dashboard | page-dashboard-partner.php, functions.php (get_partner_requests, revenue, invoices, chat) |
| Subscriptions | includes/subscription-management.php, admin/admin-subscriptions.php |
| Payments | includes/payment-gateway.php, admin/admin-payments.php |
| Chat | functions.php (thread/message helpers + AJAX), includes/chat-security.php |
| Reviews | functions.php, admin/admin-reviews.php, admin/admin-reviews-functions.php |
| Notifications | functions.php (wheelfy_notifications user meta + AJAX) |
| Commission/invoices | functions.php (table + record + download/email/mark paid) |
| Admin (users, request, reports, activities) | admin/admin-*.php, admin-functions.php |

### Database / Meta (Key)

- **User meta:** `customer_service_requests`, `wheelfy_notifications`, `wheelfy_chat_threads`, `subscription_plan`, `wheelfy_subscription_plan_id`, `user_status`, `partner_type`, profile fields.
- **Options:** `wheelfy_thread_*`, `wheelfy_messages_*`, `wheelfy_pending_requests_*`, CMB2 options, version/encryption keys.
- **Transients:** `car_accessories_request_*`, rating/report caches.
- **Tables:** `wheelfy_subscription_plans`, `wheelfy_partner_subscriptions`, `wheelfy_subscription_payments`, `wheelfy_audit_logs`, `wheelfy_payment_transactions`, `wheelfy_commission_invoices`, `wheelfy_blocked_messages`.
- **Posts:** Proposals as `post` with `_proposal_*` meta.

### API / AJAX Flow

- All “API” is AJAX: action in POST, nonce, handler in functions.php or includes/admin. No REST. Webhooks for payment: custom rewrite → template_redirect.

### Role-Based Access

- **Customer:** Own dashboard; own requests; cancel, approve, confirm, review; own chat threads; no admin.
- **Partner:** Own dashboard; requests where partner is assigned; accept, offer, complete; own chat; no admin; offer limit by plan.
- **Administrator:** Full admin menu; can view partner dashboard with `?user_id=`; manage users, requests, subscriptions, payments, offers, reviews, reports, activities, theme settings.

---

## 14. Recommendations (No Implementation Here)

1. **Split functions.php** into logical includes (e.g. theme-setup, roles-pages, form-handlers, request-offer, chat, notifications, reviews, commission-invoices, profile, admin-registration) and require them from functions.php.
2. **Unify request storage** in one model (e.g. custom post type or custom table) with a single status/offer flow and consistent offer-limit and reporting.
3. **Move chat to a custom table** (threads + messages) with indexes on thread_id, user_id, created_at to avoid large option values and improve queries.
4. **Wire Admin Leads** to real `customer_service_requests` and transients (or to the unified model once introduced) or remove/rename so it’s clear it’s not live.
5. **Fix naming:** Align `wheelfly_*` to `wheelfy_*` (or document the inconsistency) and avoid duplicate handler names (e.g. accept request).
6. **Harden security:** Audit all `$wpdb` usage for prepared statements; tighten upload validation; consider rate limiting for login and critical AJAX.
7. **Performance:** Cache theme options (e.g. header/footer) in a single get; consider caching or indexing for “list my requests” and “list requests for partner” queries.
8. **Cron:** If subscription renewals or expiry are intended to be automatic, add cron and document; currently no theme cron found.

---

**End of report. No code was modified.**
