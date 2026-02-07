# Phase 1: Full Theme Scan Summary

**Role:** Senior WordPress Architect & Code Reviewer  
**Date:** January 2025  
**Purpose:** Mandatory understanding before any implementation or change.  
**Companion:** Use with `PHASE1_PHASE2_THEME_ARCHITECTURE_AND_BUSINESS_LOGIC.md` for full architecture and business-logic validation.

---

## 1. Scan Scope Completed

The following areas were scanned across the theme codebase:

| Area | Location(s) | Status |
|------|-------------|--------|
| **functions.php** | Theme root (~17k+ lines) | Scanned (structure, hooks, key handlers) |
| **Custom post types** | functions.php ~8108–8152 | **Commented out** – `service`, `partner` not registered |
| **Custom taxonomies** | Theme-wide | **None** registered |
| **AJAX handlers** | functions.php, includes/, admin/ | Mapped (see §2) |
| **REST API endpoints** | Theme-wide | **None** in theme |
| **Shortcodes** | header.php | **External only** – `do_shortcode($header_languages)` (e.g. GTranslate) |
| **Theme options / settings** | CMB2 (cmb2-init, cmb2-fields, cmb2-helpers), payment-gateway options | Mapped |
| **Cron jobs** | subscription-management.php, payment-gateway.php | Mapped (see §3) |
| **Payment & subscription logic** | payment-gateway.php, subscription-management.php | Mapped |
| **Third-party integrations** | Stripe, PayPal, email, GTranslate | Mapped |

---

## 2. AJAX Handlers Map

**Source of truth:** `add_action('wp_ajax_*', …)` and `add_action('wp_ajax_nopriv_*', …)`.

| Action | Callback | File | Auth |
|--------|----------|------|------|
| `update_request_status` | `wheelfy_update_request_status` | functions.php | wp_ajax only |
| **`wheelfly_check_offer_limit`** | `wheelfly_ajax_check_offer_limit` | functions.php | wp_ajax only **(typo: wheelfl*y*)** |
| `get_partner_requests` | `wheelfy_get_partner_requests` | functions.php | wp_ajax only |
| `cancel_customer_request` | `wheelfy_cancel_customer_request` | functions.php | wp_ajax only |
| `get_customer_requests` | `wheelfy_ajax_get_customer_requests` | functions.php | wp_ajax only |
| `upload_profile_image` | `wheelfy_upload_profile_image` | functions.php | wp_ajax only |
| `update_profile_info` | `wheelfy_update_profile_info` | functions.php | wp_ajax only |
| `wheelfy_reverse_geocode` | `wheelfy_ajax_reverse_geocode` | functions.php | **nopriv** |
| `wheelfy_get_nearby_partners` | `wheelfy_ajax_get_nearby_partners` | functions.php | **nopriv** |
| `update_bio`, `update_social_links`, `update_professional_info` | respective | functions.php | wp_ajax only |
| `wheelfy_get_subscription_plan`, `wheelfy_save_subscription_plan`, `wheelfy_delete_subscription_plan` | respective | functions.php | wp_ajax only |
| **`wheelfy_accept_request`** | **`wheelfy_ajax_accept_request`** (early) **then `wheelfy_accept_request`** (later) | functions.php | **Duplicate registration – second overwrites first** |
| `wheelfy_delete_request` | registered twice (ajax + main) | functions.php | Duplicate pattern |
| `get_notifications`, `get_notification_count`, `mark_notification_read`, `mark_all_notifications_read` | respective | functions.php | get_notification_count has nopriv |
| `wheelfy_get_partner_rating` | `wheelfy_get_partner_rating_ajax` | functions.php | nopriv |
| `get_eligible_partners`, `create_review`, `cancel_review`, `get_customer_reviews` | respective | functions.php | wp_ajax only |
| `get_conversations`, `search_conversations`, `search_partner_conversations`, `get_or_create_thread` | respective | functions.php | wp_ajax only |
| `update_message_notifications`, `update_review_notifications`, `update_email_notifications` | respective | functions.php | wp_ajax only |
| `get_thread_messages`, `wheelfy_refresh_nonce`, `send_message`, `delete_message`, `delete_conversation` | respective | functions.php | wp_ajax only |
| `upload_attachment`, `wheelfy_get_attachment_url` | respective | functions.php | wp_ajax only |
| **`wheelfy_accept_request`** | **`wheelfy_accept_request`** | functions.php | **Overwrites `wheelfy_ajax_accept_request`** |
| `wheelfy_complete_request`, `wheelfy_mark_in_progress`, `wheelfy_confirm_completion` | respective | functions.php | wp_ajax only |
| `wheelfy_customer_approve_offer`, `wheelfy_customer_confirm_sale`, `wheelfy_customer_confirm_completion` | respective | functions.php | wp_ajax only |
| `wheelfy_submit_review` | `wheelfy_ajax_submit_review` | functions.php | wp_ajax only |
| `save_partner_service`, `delete_partner_service` | respective | functions.php | wp_ajax only |
| **Subscription-management.php** | | | |
| `wheelfy_get_plan_db`, `wheelfy_save_plan_db`, `wheelfy_delete_plan_db` | respective | subscription-management.php | wp_ajax only |
| `wheelfy_partner_subscribe`, `wheelfy_get_subscription_stats`, `wheelfy_get_subscriptions_list` | respective | subscription-management.php | wp_ajax only |
| `wheelfy_admin_cancel_subscription` | `wheelfy_ajax_admin_cancel_subscription` | subscription-management.php | wp_ajax only |
| **Payment-gateway.php** | | | |
| `wheelfy_process_checkout`, `wheelfy_verify_paypal_payment`, `wheelfy_get_checkout_data` | respective | payment-gateway.php | wp_ajax only |
| `wheelfy_admin_complete_bank_transfer` | `wheelfy_ajax_admin_complete_bank_transfer` | payment-gateway.php | wp_ajax only |
| **Chat-security.php** | | | |
| `wheelfy_validate_message` | `wheelfy_ajax_validate_message` | chat-security.php | wp_ajax only |
| **Admin** | | | |
| `wheelfy_get_user_profile`, `wheelfy_update_user_status` | admin-functions.php | wp_ajax only |
| `wheelfy_get_subscription_plan`, `wheelfy_save_subscription_plan`, `wheelfy_delete_subscription_plan` | admin-functions.php | wp_ajax only (admin) |
| `wheelfy_approve_review`, `wheelfy_reject_review`, `wheelfy_delete_review`, `wheelfy_recalculate_partner_ratings` | admin-reviews-functions.php | wp_ajax only |
| `wheelfy_view_system_report`, `wheelfy_filter_reports`, `wheelfy_delete_report` | admin-reports-functions.php | wp_ajax only |

---

## 3. Cron Jobs

| Hook | Callback | File | Schedule | Purpose |
|------|----------|------|----------|---------|
| `wheelfy_daily_subscription_check` | `wheelfy_check_expired_subscriptions` | subscription-management.php | Daily | Expire subscriptions, optional downgrade to basic |
| `wheelfy_retry_payment` | (single event) | payment-gateway.php | Single, scheduled on failure | Retry Stripe payment |

No other theme-registered cron hooks were found.

---

## 4. Payment & Payout Flow (Verified)

1. **Checkout:** AJAX `wheelfy_process_checkout` (and related) → `includes/payment-gateway.php` → Stripe/PayPal/bank transfer.
2. **Storage:** `{prefix}wheelfy_payment_transactions` – status updated to `completed` on success.
3. **On success:** `Wheelfy_Payment_Gateway::complete_transaction()` calls  
   `do_action('wheelfy_payment_completed', $transaction_id, $transaction)`.
4. **Commission:** `wheelfly_apply_commission_on_payment_completion()` is hooked to `wheelfy_payment_completed` (subscription-management.php). It uses `wheelfly_calculate_commission()`, `wheelfly_record_commission_deduction()`, `wheelfly_create_partner_payout()`.

Commission/payout logic uses the `wheelfly_*` (typo) helpers; plan source is partner subscription / user meta as documented in `PHASE1_PHASE2_THEME_ARCHITECTURE_AND_BUSINESS_LOGIC.md`.

---

## 5. Data Created, Stored, and Moved

### 5.1 Where data is stored

- **Users:** `wp_users` + `wp_usermeta` (roles: customer, partner, administrator; meta: user_type, subscription_plan, wheelfy_subscription_plan_id, wheelfly_custom_offer_limit, etc.).
- **Maintenance proposals (post-based):** `wp_posts` (`post_type => 'post'`) + `wp_postmeta` (`_proposal_*`). **Mixed with blog content.**
- **Transient-based requests:** `wp_options` (transients `car_accessories_request_*`, `car_accessories_request_*_partner_*`). TTL up to 30 days for partner-specific.
- **Plans / subscriptions / payments / audit / payouts:** Custom tables (see PHASE1_PHASE2 doc §1.3).
- **Payment transactions:** `{prefix}wheelfy_payment_transactions` (payment-gateway.php).
- **Chat/messaging:** Custom table(s) used by chat-security and conversation logic in functions.php.

### 5.2 How data moves

- **User → form → validation → DB:**  
  - **Maintenance:** `admin_post_submit_proposal` → `wheelfy_handle_proposal_submission()` → nonce, sanitize, validate → `wp_insert_post()` + `_proposal_*` meta.  
  - **Sell (via proposal form):** Same handler; if `request_type === 'sell'` → transient only → redirect to select-partner; **no** post.  
  - **Car accessories / service book / previous service / all services:** Handlers on `init` (priority 0) → transient → redirect to select-partner.  
  - **Partner selection:** `wheelfy_handle_partner_selection()` on `init` → nonce, load transient → per-partner transients + user meta `customer_service_requests`.

- **Partner → offer → pricing → commission:**  
  - **Transient flow:** `wheelfy_update_request_status()` (AJAX) → offer limit enforced via `wheelfly_validate_partner_can_send_offer()` → transients + user meta.  
  - **Post flow:** `wheelfy_accept_request()` (AJAX; overwrites `wheelfy_ajax_accept_request`) → **offer limit not enforced** (only transient count is used for limits).  
  - **Commission:** On `wheelfy_payment_completed` → `wheelfly_apply_commission_on_payment_completion()` → plan rate (with fallbacks) → audit + payout records.

- **Subscription → plan → limits:**  
  - Plans in `wheelfy_subscription_plans`; partner link in `wheelfy_partner_subscriptions`.  
  - Offer limit: `wheelfly_get_partner_offer_limit()` (basic = 3, premium/exclusive = unlimited); admin override via `wheelfly_custom_offer_limit` user meta.  
  - Active-offer count: `wheelfly_count_partner_active_offers()` → `wheelfy_get_partner_active_offers_count_from_transients()` → **transients only**; post-based proposals are **not** counted.

- **Status progression:**  
  - Transient: e.g. `pending` → `waiting_customer_approval` → `accepted` → `in_progress` / `pending_completion` → `complete` / `completed`.  
  - Post: `_proposal_status` updated by `wheelfy_update_request_status()` (when request_id is post_*), `wheelfy_accept_request()`, and completion/mark-in-progress/confirm-completion AJAX handlers.

---

## 6. Bidding Restriction (“Top 3”)

- **Stored:** `bidding_restriction`, `bidding_restriction_label` on plans (e.g. `top3`, “Top 3 lowest bidders only”).
- **Displayed:** Partner dashboard, pricing, admin subscription plan UI.
- **Enforcement:** No code path was found that prevents a partner from submitting an offer when they are **not** in the top 3 by price. Enforcement of “partner can bid only if in top 3” is **missing** in the current codebase.

---

## 7. Critical Findings (Phase 2 Alignment)

These match or extend the issues in `PHASE1_PHASE2_THEME_ARCHITECTURE_AND_BUSINESS_LOGIC.md`:

1. **Duplicate AJAX callback for `wheelfy_accept_request`**  
   - Both `wheelfy_ajax_accept_request` and `wheelfy_accept_request` are registered on `wp_ajax_wheelfy_accept_request`.  
   - The later registration wins. Behaviour of `wheelfy_ajax_accept_request` is never used. **Decide:** one canonical handler and one callback name.

2. **Proposals as `post_type => 'post'`**  
   - Maintenance proposals are stored as normal posts and can appear in blog loops. **Recommendation:** dedicated CPT and/or exclusion in queries until migrated.

3. **Offer limit ignores post-based proposals**  
   - `wheelfly_count_partner_active_offers()` uses only transients.  
   - Post-based maintenance offers are not counted; a Basic partner can exceed the intended limit via post-based accepts. **Recommendation:** either include post-based proposals in the count or clearly document that limits apply only to transient flows.

4. **Naming typo `wheelfly_*` vs `wheelfy_*`**  
   - AJAX action `wp_ajax_wheelfly_check_offer_limit` and helpers (e.g. `wheelfly_get_partner_offer_limit`, `wheelfly_can_partner_send_offer`, `wheelfly_count_partner_active_offers`, `wheelfly_calculate_commission`, `wheelfly_log_audit`) use “wheelfly”.  
   - Frontend must use the same typo when calling the check-offer-limit AJAX. **Recommendation:** standardise on `wheelfy_*` and update frontend/JS.

5. **Offer limit not enforced on post-based accept/offer**  
   - When a partner accepts or submits an offer on a **post-based** proposal, there is no call to `wheelfly_validate_partner_can_send_offer()` (or equivalent). Plan limits do not apply there.

6. **Commission vs plan source**  
   - Commission logic uses user meta and plan helpers; subscription state also lives in `wheelfy_partner_subscriptions`. Inconsistency can lead to wrong rate/fallback. **Recommendation:** single source of “current plan” (e.g. subscription table first, then legacy meta).

7. **“Top 3” bidding restriction not enforced**  
   - Stored and displayed only; no enforcement in offer-submission or accept flow.

8. **Partner request list vs post-based proposals**  
   - `wheelfy_get_partner_requests_data()` uses **only** transients.  
   - Post-based maintenance proposals are not in that list. The partner dashboard may elsewhere merge or show posts; the canonical “partner requests” API (used by AJAX) is transient-only. **Recommendation:** define one canonical source for “partner request list” and either merge post-based items or document the two channels.

---

## 8. Pause-and-Ask Checklist (Before Implementation)

Before implementing or changing anything, confirm:

- [ ] **Accept request:** Which handler is canonical – `wheelfy_accept_request` or `wheelfy_ajax_accept_request`? Should offer-limit and nonce checks differ between them?
- [ ] **Offer limits:** Should post-based proposals be included in “active offers” for plan limits? If yes, where should that count be implemented?
- [ ] **Bidding “top 3”:** Is “only top 3 lowest bidders can bid” required? If yes, where should it be enforced (e.g. in `wheelfy_update_request_status` and/or accept handler)?
- [ ] **Partner request list:** Should the partner requests list (AJAX + UI) include post-based maintenance proposals? If yes, clarify merge strategy and ordering.
- [ ] **Sell flow:** When (if ever) should a sell request create a post (e.g. at deal confirmation) for reporting/commission? How does that align with `wheelfy_payment_completed` and commission triggers?
- [ ] **Prefix:** Confirm renaming/aliasing plan for `wheelfly_*` → `wheelfy_*` (including JS/nonce action names).
- [ ] **CPT migration:** If moving proposals to a dedicated CPT, what is the migration and backward-compatibility plan for existing `post_type => 'post'` proposals?

---

## 9. References

- **PHASE1_PHASE2_THEME_ARCHITECTURE_AND_BUSINESS_LOGIC.md** – Full architecture, data flows, and Phase 2 issues.
- **PHASE1_FORM_ANALYSIS_REPORT.md** – Form handlers and transient vs proposal behaviour.
- **THEME_ANALYSIS.md** / **THEME_ANALYSIS_DETAILED.md** / **THEME_AUDIT_REPORT.md** – Feature and code-quality context.

---

**Rule:** Do not assume. Do not hardcode logic without validation. Do not implement with partial understanding. If any flow is unclear, pause and ask using §8 and the references above.
