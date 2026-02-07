# Wheelfy Theme – Phase 1 & 2: Architecture & Business Logic

**Role:** Senior WordPress Architect & Code Reviewer  
**Date:** January 2025  
**Theme Version:** 1.0.2  
**Purpose:** Mandatory understanding document before any implementation or change.

---

## Phase 1: Full Theme Understanding

### 1.1 Entry Points & Load Order

| File | Purpose |
|------|---------|
| `functions.php` | Main bootstrap: roles, pages, forms, AJAX, helpers. **Very large** (~16k+ lines). Loads: `includes/cmb2-init.php`, `cmb2-fields.php`, `cmb2-helpers.php`, `subscription-management.php`, `chat-security.php`, `payment-gateway.php`, optional TGM. |
| `includes/cmb2-init.php` | CMB2 framework init |
| `includes/cmb2-fields.php` | Theme options & custom meta box definitions |
| `includes/subscription-management.php` | Plans, partner subscriptions, offer limits, commission, audit, payouts |
| `includes/chat-security.php` | Contact-info blocking, message validation |
| `includes/payment-gateway.php` | Stripe/PayPal, transactions table, checkout AJAX, webhooks |
| `admin/admin-*.php` | Admin dashboard pages; several use `admin-functions.php` for AJAX/helpers |

### 1.2 Custom Post Types & Taxonomies

- **Custom post types:** `service` and `partner` are **commented out** in `functions.php` (around 7687–7731). They are **not** registered.
- **Proposals/requests (maintenance):** Stored as **standard WordPress posts** (`post_type => 'post'`) with post meta. They are **mixed with blog content** in `wp_posts`.
- **Taxonomies:** None registered in the theme.

### 1.3 Data Storage Map

#### WordPress core

- **Users:** `wp_users` + `wp_usermeta`  
  - Roles: `customer`, `partner`, `administrator` (custom roles in `wheelfy_create_custom_roles()`).  
  - User meta examples: `user_type`, `user_status`, `business_name`, `phone_number`, `partner_type`, `subscription_plan`, `wheelfy_subscription_plan_id`, `wheelfy_custom_offer_limit`, etc.
- **Proposals (maintenance):** `wp_posts` (post_type `post`) + `wp_postmeta`  
  - Meta keys: `_proposal_request_type`, `_proposal_status`, `_proposal_car_*`, `_proposal_email`, `partner_id`, `_proposal_offer_price`, `_proposal_offer_note`, `_proposal_workflow_version`, etc.

#### Custom tables

| Table | Purpose |
|-------|---------|
| `{prefix}wheelfy_subscription_plans` | Plan definitions: slug, price, commission_rate, bidding_restriction, etc. |
| `{prefix}wheelfy_partner_subscriptions` | Partner ↔ plan link, status, dates |
| `{prefix}wheelfy_subscription_payments` | Subscription payment records |
| `{prefix}wheelfy_audit_logs` | Audit trail (e.g. offer_limit_exceeded, commission_applied) |
| `{prefix}wheelfy_partner_payouts` | Created on-demand in subscription-management (payout records) |
| `{prefix}wheelfy_payment_transactions` | Payment gateway transactions (payment-gateway.php) |
| Chat/messaging | Custom table in `includes/chat-security.php` |

#### Transients

- **Request/offer flow (select-partner path):** `car_accessories_request_{request_id}` and `car_accessories_request_{request_id}_partner_{partner_id}`.  
  - Used for: sell-your-car (after redirect), car accessories, service book, previous service.  
  - Form data + status live here; TTL up to 30 days for partner-specific transients.

#### Options

- CMB2 theme options (e.g. `wheelfy-header-options`, `wheelfy-footer-options`).  
- `wheelfy_subscription_db_version`, `wheelfy_payment_tables_version`, `wheelfy_encryption_key`, etc.

### 1.4 Forms, Handlers & Actions

| Flow | Form / Trigger | Handler | Hook / Action | Storage |
|------|----------------|---------|----------------|---------|
| Request for proposal (maintenance) | `proposal_nonce` / `submit_proposal_nonce` | `wheelfy_handle_proposal_submission()` | `admin_post_submit_proposal`, `admin_post_nopriv_submit_proposal` | Post + postmeta |
| Request for proposal (sell) | Same form, `request_type === 'sell'` | Same handler | Same | **Transient** only, then redirect to select-partner |
| Car accessories | `car_accessories_nonce` | `wheelfy_handle_car_accessories_form()` | `init` (priority 0) | Transient → select-partner |
| Sell car (standalone form) | Can use `wheelfy_handle_sell_car_form()` or proposal handler | See PHASE1_FORM_ANALYSIS_REPORT | `init` vs `admin-post` | Transient |
| Partner selection | `select_partner_nonce` | `wheelfy_handle_partner_selection()` | `init` (0) | Transient `_partner_{id}`, user meta `customer_service_requests` |
| Offer/status update (transient flow) | AJAX | `wheelfy_update_request_status()` | `wp_ajax_update_request_status` | Transient + user meta |
| Accept request (post-based) | AJAX | `wheelfy_accept_request()` **and** `wheelfy_ajax_accept_request()` | **Both** use `wp_ajax_wheelfy_accept_request` (duplicate, see issues) | Post meta |
| Check offer limit | AJAX | `wheelfly_ajax_check_offer_limit()` | `wp_ajax_wheelfly_check_offer_limit` (typo: wheelf**l**y) | Read-only from transients / plan |
| Partner requests list | AJAX | `wheelfy_get_partner_requests()` | `wp_ajax_get_partner_requests` | Uses `wheelfy_get_partner_requests_data()` → **transients only** |
| Subscription checkout | AJAX | In payment-gateway.php | `wp_ajax_wheelfy_process_checkout`, etc. | Custom transactions table |
| Chat / messaging | AJAX | In functions.php + chat-security | `wp_ajax_send_message`, `wp_ajax_wheelfy_validate_message`, etc. | Custom table |

### 1.5 AJAX Handlers (Non-Exhaustive)

- **functions.php:** `update_request_status`, `wheelfly_check_offer_limit`, `get_partner_requests`, `cancel_customer_request`, `get_customer_requests`, `upload_profile_image`, `update_profile_info`, `wheelfy_reverse_geocode`, `wheelfy_get_nearby_partners`, `update_bio`, `update_social_links`, `update_professional_info`, subscription plan CRUD, `wheelfy_accept_request` (×2 – see issues), `wheelfy_delete_request`, notifications, ratings, reviews, conversations, messages, completions, offer approval, etc.
- **includes/subscription-management.php:** Plan DB CRUD, partner subscribe, stats, admin cancel subscription.
- **includes/payment-gateway.php:** Process checkout, verify PayPal, get checkout data, admin complete bank transfer.
- **includes/chat-security.php:** `wheelfy_validate_message`.
- **admin/admin-functions.php:** User profile, update user status, subscription plan get/save/delete (admin).
- **admin/admin-reviews-functions.php:** Approve/reject/delete review, recalculate ratings.
- **admin/admin-reports-functions.php:** View/filter/delete report.

No REST API routes or shortcodes were found that define core business logic.

### 1.6 Theme Options / Settings

- CMB2 options pages for header, footer, contact/social, homepage sections (hero, features, services, how-it-works, testimonials, CTA).  
- Payment gateway settings (Stripe, PayPal, bank transfer, etc.) in payment-gateway.php and admin.  
- Subscription plans and bidding/commission live in DB tables and admin-subscriptions UI.

### 1.7 Cron Jobs

- No theme-registered `wp_schedule_*` or custom cron hooks were identified in the theme.  
- Subscription/payment lifecycle may depend on external gateways (webhooks) or manual/admin actions.

### 1.8 Third-Party Integrations

- **Stripe & PayPal:** Handled in `includes/payment-gateway.php` (checkout, webhooks, transaction storage).  
- **Email:** Uses WordPress mail and custom helpers (e.g. `wheelfy_send_new_request_email_to_partner`, `wheelfy_send_partner_offer_email_to_customer`).  
- **GTranslate:** Language/cookie sync in `functions.php` (`wheelfy_sync_gtranslate_language_cookies`).  
- **TGM / recommended plugins:** CMB2, GTranslate; WPForms Lite is explicitly deactivated.

---

## 2. Data Flows (High Level)

### 2.1 User → Form → Validation → DB

- **Maintenance proposal:** POST → `wheelfy_handle_proposal_submission()` → nonce check, sanitization, required-field checks → `wp_insert_post()` + `update_post_meta()` for `_proposal_*` and contact data.  
- **Sell proposal:** Same handler; if `request_type === 'sell'` → save to transient, redirect to select-partner; **no** post created at that step.  
- **Car accessories / service book / previous service:** Each has (or should have) its own handler saving to transient with a unique `request_type`, then redirect to select-partner.  
- **Partner selection:** POST → `wheelfy_handle_partner_selection()` → nonce, load transient, for each selected partner create `car_accessories_request_{id}_partner_{partner_id}` transient and update user meta.

### 2.2 Partner → Offer → Pricing → Commission

- **Transient-based offers:** Partner updates status (and optionally price/note) via `wheelfy_update_request_status()`. Offer limit is enforced by `wheelfly_can_partner_send_offer()` / `wheelfly_count_partner_active_offers()` which use **only transients** (see issues).  
- **Post-based offers:** Partner accepts/offers via `wheelfy_accept_request()` (and possibly legacy `wheelfy_ajax_accept_request()`). Offer limit for **post-based** proposals is **not** enforced by the same counter (see issues).  
- **Pricing:** Stored in post meta (`_proposal_offer_price`) or in transient/user-meta (`offer_price`).  
- **Commission:** Plan’s `commission_rate` (and `has_commission`) live in `wheelfy_subscription_plans`.  
  - `wheelfly_calculate_commission($partner_id, $amount)` uses plan rate (default 6.9%).  
  - `wheelfly_apply_commission_on_payment_completion()` runs on `wheelfy_payment_completed` (triggered from payment-gateway.php when a transaction completes).  
  - Commission is written via `wheelfly_record_commission_deduction()` and payouts via `wheelfly_create_partner_payout()`.

### 2.3 Subscription → Plan → Limits → Permissions

- **Plans:** basic (0 HUF, top3, 6.9%), premium (24_900 HUF, no top3, 6.9%), exclusive (99_900 HUF, no commission).  
- **Limits:** `wheelfly_get_partner_offer_limit($partner_id)` returns 3 for basic, `false` (unlimited) for premium/exclusive. Admin override: `wheelfly_custom_offer_limit` user meta.  
- **Count:** `wheelfly_count_partner_active_offers()` → `wheelfy_get_partner_active_offers_count_from_transients()` → **only** transients `car_accessories_request_*_partner_{id}` with status in `waiting_customer_approval`, `accepted`, `in_progress`, `pending_completion`.  
- **Bidding restriction:** `bidding_restriction` / `bidding_restriction_label` (e.g. “Top 3 lowest bidders only”) are stored and displayed; enforcement in offer-submission logic must be checked where “top 3” is applied.

### 2.4 Status Changes (Pending → Accepted → Completed)

- **Transient flow:** Status in transient/user meta: e.g. `pending` → `waiting_customer_approval` → `accepted` → `in_progress` / `pending_completion` → `complete` / `completed`.  
- **Post flow:** `_proposal_status`: `pending` → `accepted` → `in_progress` / `pending_completion` → `complete`.  
  - Updated in `wheelfy_update_request_status()` (when request_id is `post_*`), `wheelfy_accept_request()`, `wheelfy_ajax_complete_request()`, `wheelfy_ajax_mark_in_progress()`, `wheelfy_ajax_confirm_completion()`, customer approve/confirm handlers, etc.

### 2.5 Payment & Payout Flow

- Checkout AJAX → payment-gateway (Stripe/PayPal/etc.) → transaction stored in `wheelfy_payment_transactions`.  
- On success, `do_action('wheelfy_payment_completed', $transaction_id, $transaction)` → commission calculated and recorded, payout record created.  
- Bank transfer: admin can mark complete via `wheelfy_admin_complete_bank_transfer` (or similar).

---

## Phase 2: Business Logic Validation & Issues

### 3.1 Logical Conflicts & Ambiguities

1. **Duplicate AJAX callback for `wheelfy_accept_request`**  
   - `add_action('wp_ajax_wheelfy_accept_request', 'wheelfy_ajax_accept_request');` (early in functions.php)  
   - `add_action('wp_ajax_wheelfy_accept_request', 'wheelfy_accept_request');` (later)  
   - The second registration overrides the first. Only `wheelfy_accept_request()` runs. If `wheelfy_ajax_accept_request()` was intended for a different flow or nonce/validation, that behavior is lost. **Decision needed:** one canonical handler, and clear use of one action name and one callback.

2. **Proposals stored as `post_type => 'post'`**  
   - Maintenance proposals are normal posts. They appear in blog archives, feeds, and post queries unless explicitly excluded.  
   - Risk of leaking “requests” into theme loops and of confusion between real content and proposals. **Recommendation:** register a dedicated CPT (e.g. `wheelfy_proposal` or `service_request`) and migrate or at least stop creating new proposals as `post`.

3. **Offer limit ignores post-based proposals**  
   - `wheelfly_count_partner_active_offers()` relies only on `wheelfy_get_partner_active_offers_count_from_transients()`.  
   - Post-based proposals (maintenance from request-proposal form) are **not** counted.  
   - A Basic partner can have 3 active transient-based offers and still submit an unbounded number of offers on post-based maintenance requests. **Recommendation:** either extend the “active offer” count to include post-based proposals with equivalent statuses, or document that the limit applies only to transient-based flows and treat post-based as a separate product.

4. **Naming typo: `wheelfly_*` vs `wheelfy_*`**  
   - AJAX action: `wp_ajax_wheelfly_check_offer_limit` and helpers like `wheelfly_get_partner_offer_limit`, `wheelfly_can_partner_send_offer`, `wheelfly_count_partner_active_offers`, `wheelfly_calculate_commission`, `wheelfly_record_commission_deduction`, `wheelfly_log_audit`, etc.  
   - Inconsistent with theme prefix `wheelfy_`. Frontend must use the same typo when calling AJAX. **Recommendation:** alias or rename to `wheelfy_*` and use one consistent prefix.

### 3.2 Missing or Weak Validations

5. **Offer limit not enforced on post-based accept/offer**  
   - When a partner “accepts” or submits an offer on a **post-based** proposal, there is no call to `wheelfly_validate_partner_can_send_offer()` or equivalent in the accept/offer handlers. So plan limits do not apply there.  
   - **Recommendation:** Before creating or saving an offer for a post-based request, call the same “can send offer” / “offer limit” check and reject if over limit.

6. **Commission vs plan source**  
   - `wheelfly_calculate_commission()` uses `get_user_meta($partner_id, 'wheelfy_subscription_plan_id', true)` and `wheelfy_get_subscription_plan_by_id()`.  
   - Subscription system also uses `wheelfy_get_partner_current_plan()` (DB table). If some partners are only in the table and not in that user meta, commission could fall back to 6.9% incorrectly. **Recommendation:** align commission logic with a single “current plan” source (e.g. partner subscription table first, then legacy user meta).

7. **Bidding “top 3” enforcement**  
   - Plans store `bidding_restriction` / `bidding_restriction_label`, but it is not clear where “partner can bid only if in top 3 by price” is enforced in code.  
   - **Recommendation:** locate or add that check where an offer is submitted and ensure Basic partners cannot bypass it.

### 3.3 Security & Consistency

8. **Nonces and capabilities**  
   - Most handlers use nonces and role/capability checks. Keep this pattern for any new or refactored endpoints; ensure both `wp_ajax_` and `wp_ajax_nopriv_` are only used where intended (e.g. reverse geocode / nearby partners intentionally allow nopriv).

9. **Sanitization**  
   - Handlers generally use `sanitize_text_field`, `sanitize_email`, `intval`, etc. When adding or changing fields, keep full sanitization and use `$wpdb->prepare` for any raw SQL.

10. **Double submit / race conditions**  
    - `wheelfly_partner_already_sent_offer()` and transient/status checks reduce double offers for the **transient** flow. For **post-based** flow, ensure that accepting or submitting an offer is idempotent or guarded (e.g. “already accepted” / “already has offer”) so that double submissions do not create duplicate or inconsistent state.

### 3.4 Edge Cases & Product Clarity

11. **Sell flow: transient vs post**  
    - Sell from request-proposal form → transient only, redirect to select-partner.  
    - Sell from “sell your car” form may use a different handler (see PHASE1_FORM_ANALYSIS_REPORT).  
    - Clarify whether any sell path should later create a post (e.g. when a deal is confirmed) for reporting and commission, and align commission/payout triggers with that.

12. **Partner request list vs post-based proposals**  
    - `wheelfy_get_partner_requests_data()` only aggregates transient-based requests.  
    - Post-based maintenance proposals are not included. So the main “partner requests” feed does not show maintenance requests created via the request-proposal form, unless another screen (e.g. admin or a separate “proposals” view) loads them.  
    - **Recommendation:** define one canonical “partner request list” and either merge post-based proposals into it or document the two channels (transient vs post) and where each is shown.

13. **Admin override**  
    - `wheelfly_admin_override_offer_limit()` and `wheelfly_custom_offer_limit` support custom limits. Ensure admin UI and any “limit exceeded” messaging account for this override and that audit logs reflect it.

---

## 4. Safe Implementation Rules (Phase 3 Summary)

- Follow WordPress coding standards and use the `wheelfy_` prefix consistently (fix or alias `wheelfly_`).
- Use nonces, sanitization, and capability checks on every form and AJAX endpoint.
- Avoid changing storage shape or clearing data without a migration/backward-compatibility plan.
- Prefer modular, reusable helpers and document complex logic (e.g. status transitions, commission, offer limits) with inline comments.
- For any change that touches requests/offers, consider both transient-based and post-based flows and keep limits/commission in sync with product intent.

---

## 5. Self-Verification Checklist (Phase 4)

Before releasing any change, confirm:

- [ ] **Free / Premium / Exclusive:** Subscription source (DB vs user meta), offer limit, and commission rate behave correctly for each plan.
- [ ] **Multiple offers:** Submitting several offers (transient and, if applicable, post) respects plan limit and does not corrupt counts or transients.
- [ ] **Payment success/failure:** Success path fires `wheelfy_payment_completed` and commission/payout run; failure path does not.
- [ ] **Admin overrides:** Custom offer limit and admin actions (e.g. complete bank transfer, cancel subscription) apply and are logged where required.
- [ ] **No fatals:** Critical paths (form submit, AJAX, cron-like or webhook handlers) do not throw uncaught errors.
- [ ] **No broken flows:** Request → offer → accept → complete (and sell confirm / completion) work for both transient and post-based flows you intend to support.
- [ ] **No data loss:** Migrations or schema changes are reversible or backward-compatible; transients and posts are not cleared inadvertently.
- [ ] **Security:** New/updated endpoints use nonces and capability checks; inputs are sanitized and outputs escaped.

---

## 6. References

- `THEME_ANALYSIS.md` – Feature overview  
- `THEME_ANALYSIS_DETAILED.md` – Code quality and structure  
- `THEME_AUDIT_REPORT.md` – Feature implementation status  
- `PHASE1_FORM_ANALYSIS_REPORT.md` – Form handlers and gaps  
- `includes/subscription-management.php` – Plans, limits, commission, audit  
- `includes/payment-gateway.php` – Transactions and `wheelfy_payment_completed`  
- `functions.php` – Forms, AJAX, and post-based proposal flow  

This document should be updated whenever storage, flows, or business rules change, and used as the single place to validate “intended behaviour” before implementing or modifying features.
