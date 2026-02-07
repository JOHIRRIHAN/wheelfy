# Car Sell Bidding – Backend Implementation Preview

**Status:** Backend complete. UI rollout pending your approval of this preview.

---

## 1. What Was Implemented

### 1.1 Status & Validation (functions.php)

- **New statuses (sell_car only):** `bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`. Existing `complete`/`completed` unchanged.
- **update_request_status:**
  - For **sell_car**, partners can no longer set status to `accepted` without a price. They must send status **`bid_submitted`** or **`negotiating`** with **`offer_price`**.
  - **Bid validation:** `offer_price` must be &gt; 0 and **≤** `form_data['price']` (customer expected price). Server-side only; prevents price manipulation.
  - **One bid per request per dealer:** First submission creates the bid; only **update** is allowed when current status is `bid_submitted` or `negotiating` (via `wheelfly_partner_can_update_bid`).
  - Notifications: customer gets “New Bid Received” or “Bid Updated” when dealer submits/updates bid; chat thread is created so they can negotiate.

### 1.2 Subscription / Offer Logic (includes/subscription-management.php)

- **wheelfly_partner_already_sent_offer:** For sell_car, “already sent” includes `bid_submitted`, `negotiating`, `final_price_sent`, `dealer_confirmed`, so a dealer cannot submit a second bid for the same request.
- **wheelfly_partner_can_update_bid:** New helper. Returns true only when request is sell_car and current status is `bid_submitted` or `negotiating` (allows bid update only in that phase).
- **Active offer count:** In functions.php, `wheelfy_get_partner_active_offers_count_from_transients` now includes the new sell_car statuses so “active” bids are counted correctly (dealerships remain unlimited).

### 1.3 New AJAX Handlers (functions.php)

| Action | Handler | Purpose |
|--------|---------|--------|
| **Customer: submit final price & select dealer** | `wheelfy_customer_submit_final_price_sell_car` | Customer selects one dealer (in `bid_submitted` or `negotiating`), sends `final_sale_price`. Selected dealer → `final_price_sent`, others → `not_selected`. Final price stored only from this action (no dealer input). |
| **Dealer: accept or reject final price** | `wheelfy_dealer_confirm_final_price` | Dealer sends `confirm_action`: `accept` or `reject`. If accept: status → `dealer_confirmed`, then shared completion runs (status → complete, commission, invoice, notifications). If reject: status → `negotiating`, customer notified. |
| **Admin: override sell_car status** | `wheelfy_admin_override_sell_car_status` | `manage_options` only. Params: `request_id`, `partner_id`, `new_status` (e.g. `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`, `completed`). If setting to `completed`, `final_sale_price` is required; completion (commission, etc.) is run. |

### 1.4 Shared Completion (functions.php)

- **wheelfy_finalize_sell_car_completion($customer_id, $partner_id, $request_id, $final_sale_price):** Updates customer meta, transient, and post meta to `complete`, sends notifications to dealer and admin, records commission. Used by:
  - **Legacy:** `wheelfy_ajax_customer_confirm_sale` (when status is already `accepted`).
  - **New flow:** `wheelfy_ajax_dealer_confirm_final_price` (when dealer accepts).
  - **Admin override:** when admin sets status to `completed`.

### 1.5 Backward Compatibility

- **Existing sell_car in `accepted` or `completed`:** Unchanged. Customer can still use “Confirm Sale” (wheelfy_customer_confirm_sale) for requests already in `accepted`; completion uses the same `wheelfy_finalize_sell_car_completion`.
- **Service requests:** No new statuses; flow (pending → waiting_customer_approval → accepted → in_progress → pending_completion → complete) unchanged.

### 1.6 Price Manipulation Prevention

- **Bid:** Only in `update_request_status`; `offer_price` must be ≤ `form_data['price']` (server-side). Dealer cannot set or change customer expected price.
- **Final price:** Only set when **customer** calls `wheelfy_customer_submit_final_price_sell_car`; validated ≤ expected price. Dealer only **accepts** or **rejects** that value; dealer cannot submit or alter final price.
- **Completion:** `final_sale_price` comes from stored value (set by customer submit or admin override); commission uses that value.

---

## 2. What the UI Must Do (Preview for Full Rollout)

### 2.1 Partner (Dealer) – Quotation Page & Dashboard

- For **sell_car** with status **pending:** Show “Submit Bid” (not “Accept Quote”). Require bid amount ≤ shown expected price (`form_data['price']`). Post to `update_request_status` with `status=bid_submitted` (or `negotiating`) and `offer_price`.
- For **sell_car** with status **bid_submitted** or **negotiating:** Show “Update Bid” (same validation). Post to `update_request_status` with same status and new `offer_price`.
- For **sell_car** with status **final_price_sent:** Show the final agreed price and two buttons: “Accept” and “Reject”. Post to `wheelfy_dealer_confirm_final_price` with `confirm_action=accept` or `confirm_action=reject`.
- For **not_selected:** Show “Not selected for this sale” (no actions).
- For **dealer_confirmed** / **complete:** Show completed state.

### 2.2 Customer Dashboard

- For **sell_car:** Show all dealers for that request with per-dealer status and **bid amount** (`offer_price`). Allow “Select dealer & submit final price” for one dealer in `bid_submitted` or `negotiating`: open modal, enter final agreed price, submit to `wheelfy_customer_submit_final_price_sell_car` with `request_id`, `partner_id`, `final_sale_price`.
- After submit: show “Waiting for dealer to accept or reject” for the selected dealer; others show “Not selected”.
- **Legacy:** If any sell_car row has status **accepted**, keep showing “Confirm Sale” and post to `wheelfy_customer_confirm_sale` as today.

### 2.3 Admin

- Request/Offers views: Show new statuses (`bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`) for sell_car.
- **Override:** Provide a way (e.g. dropdown or button) to set status to one of: `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`, `completed`. When setting to `completed`, require `final_sale_price` and call `wheelfy_admin_override_sell_car_status` with `request_id`, `partner_id`, `new_status`, `final_sale_price`.

---

## 3. AJAX Reference (for UI)

- **Submit bid / Update bid:**  
  `action: update_request_status`  
  `request_id`, `status` (`bid_submitted` or `negotiating`), `offer_price`, `offer_note`, `nonce`.

- **Customer submit final price:**  
  `action: wheelfy_customer_submit_final_price_sell_car`  
  `request_id`, `partner_id`, `final_sale_price`, `nonce`.

- **Dealer accept/reject:**  
  `action: wheelfy_dealer_confirm_final_price`  
  `request_id`, `confirm_action` (`accept` | `reject`), `nonce`.

- **Admin override:**  
  `action: wheelfy_admin_override_sell_car_status`  
  `request_id`, `partner_id`, `new_status`, `final_sale_price` (required if `new_status` is `completed`/`complete`), `nonce`.

---

## 4. Files Touched (Backend Only)

- **functions.php:** Status validation and sell_car bid path in `wheelfy_update_request_status`; new statuses in active-offer count; `wheelfy_finalize_sell_car_completion`; `wheelfy_ajax_customer_submit_final_price_sell_car`; `wheelfy_ajax_dealer_confirm_final_price`; `wheelfy_ajax_admin_override_sell_car_status`; legacy `wheelfy_ajax_customer_confirm_sale` refactored to use shared completion.
- **includes/subscription-management.php:** `wheelfly_partner_already_sent_offer` extended for sell_car; new `wheelfly_partner_can_update_bid`.

No new database tables. No changes to service request flow or to commission/invoice logic beyond reusing the same completion path for the new flow.

---

**Next step:** After you approve this preview, the full UI rollout (partner quotation page, customer dashboard, admin override UI) can proceed.
