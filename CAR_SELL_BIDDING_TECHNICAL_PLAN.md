# Car Sell Request – Bidding & Negotiation Workflow  
## Technical Plan (Approval Required Before Implementation)

**Scope:** Sell Car requests only. No changes to service forms, service request flow, or other request types.  
**Principle:** Reuse existing storage (transients, `customer_service_requests`, commission/invoice/chat). Add only new statuses and validation; no new tables.

---

## 1. Current vs New Behavior (Sell Car Only)

### 1.1 Current Flow (As-Is)

| Step | Current behavior |
|------|------------------|
| 1 | Customer submits sell car form → `request_id` + transient `car_accessories_request_{id}`; `form_data` includes `price` (customer expected price), `request_type` = `sell_car`. |
| 2 | Select partner: only `partner_type === 'car_dealership'` shown; customer selects one or all → for each dealer: transient `car_accessories_request_{id}_partner_{pid}` + `customer_service_requests` entry with `status: pending`. |
| 3 | Dealer opens quotation: can **Accept** with **no price** → status set to `accepted`, `offer_price` = 0. Chat opens. |
| 4 | Customer sees “Confirm Sale”, enters **final_sale_price** in modal → AJAX `wheelfy_customer_confirm_sale` → status set to `complete`, commission/invoice/notifications run. **No dealer confirmation of final price.** |

**Gaps vs desired behavior:**  
- Dealer does not submit a bid; they “accept” without price.  
- Customer does not compare multiple dealer bids.  
- No negotiation phase (chat exists but no structured “bidding” step).  
- Final price is set by customer only; dealer does not explicitly accept/reject it.

### 1.2 New Flow (Sell Car Only)

| Step | New behavior |
|------|----------------|
| 1 | **Unchanged:** Customer submits sell car form; request sent to all (or selected) dealerships; `form_data['price']` = customer expected price. |
| 2 | **Unchanged:** Select partner; transients and `customer_service_requests` per dealer with `status: pending`. |
| 3 | **Bid phase:** Dealer **cannot** “Accept” directly. Dealer must **Submit Bid** (bid price). Validation: `bid_price <= form_data['price']`. One active bid per dealer per request; can **update bid** only while status is `negotiating`. |
| 4 | **Offer review:** Customer dashboard shows **all** dealer bids for that request: dealer info, bid amount, status per dealer. Customer can use existing chat to negotiate (no new system). |
| 5 | **Negotiation:** Status `bid_submitted` or `negotiating`; price discussion only via existing chat linked to request. |
| 6 | **Final price (customer):** Customer selects **one** dealer and submits **Final Agreed Price**. System: sets that dealer’s status to `final_price_sent`; marks **other** dealers for that request as `not_selected` (locked out). |
| 7 | **Dealer confirmation:** Selected dealer sees final price and must **Accept** or **Reject**. If **Accept** → status `dealer_confirmed` then move to completion. If **Reject** → customer can renegotiate (e.g. back to `negotiating` for that dealer) or choose another dealer (new selection + final price). |
| 8 | **Completion:** After dealer accepts, status → `completed`; trigger **existing** invoice, commission, reports, admin logs, notifications (no new triggers). |

---

## 2. Data Model (Reuse Only)

### 2.1 Existing Storage (No Schema Change)

- **Transient (per dealer):** `car_accessories_request_{request_id}_partner_{partner_id}`  
  - Already has: `request_id`, `partner_id`, `status`, `form_data` (includes `price`, `request_type`), `offer_price`, `offer_note`, `updated_at`, `customer_id`, `customer_email`, etc.
- **User meta:** `customer_service_requests` (array of entries; each entry has `request_id`, `partner_id`, `status`, `form_data`, `offer_price`, `final_sale_price`, timestamps).
- **Customer expected price:** Already in `form_data['price']` (sell car form; numeric).
- **Commission/invoice:** Already keyed by `request_id`, `partner_id`, `request_type` = `sell_car`; uses `final_sale_price` (or `offer_price` fallback) for dealership. No change to table or columns.

### 2.2 New Status Values (Sell Car Only)

Add to the **existing** status flow for **sell_car** only:

| Status | Meaning (Sell Car) |
|--------|---------------------|
| `pending` | Dealer has not submitted a bid (unchanged). |
| `bid_submitted` | Dealer has submitted a bid (bid price stored in `offer_price`). |
| `negotiating` | Bid submitted; customer and dealer can negotiate (e.g. dealer can update bid). |
| `final_price_sent` | Customer chose this dealer and submitted final agreed price; waiting for dealer to accept/reject. |
| `not_selected` | Customer chose another dealer for this request; this dealer’s line is locked. |
| `dealer_confirmed` | Dealer accepted the final price; next step is completion. |
| `completed` / `complete` | Sale completed (existing; triggers invoice, commission, etc.). |

**Service requests:** Keep existing statuses only: `pending`, `waiting_customer_approval`, `accepted`, `rejected`, `deleted`, `in_progress`, `pending_completion`, `complete`/`completed`. No use of `bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed` for non–sell_car.

### 2.3 Fields Used (No New Tables)

- **Bid price:** Reuse `offer_price` (dealer’s bid for sell_car).
- **Final agreed price:** Reuse `final_sale_price` (set when customer submits “Final Agreed Price” for the selected dealer).
- **Customer expected price:** Reuse `form_data['price']` for validation (bid ≤ expected price).
- Optional: store `bid_submitted_at` / `final_price_sent_at` in the same transient/meta array if needed for UI (can use existing `updated_at` or add keys to existing structure).

---

## 3. Status Transition Map (Sell Car)

```
                    [pending]
                         │
                         │ Dealer submits bid (offer_price ≤ form_data['price'])
                         ▼
                 [bid_submitted]
                         │
         ┌───────────────┼───────────────┐
         │               │               │
         │ Customer      │ Customer      │ Customer selects
         │ starts chat   │ selects       │ another dealer
         │ / negotiation │ this dealer   │ (this dealer)
         ▼               │ + final price ▼
   [negotiating]         │           [not_selected]
         │               │               (terminal for this dealer)
         │ Dealer can     │
         │ update bid    │
         │ (same valid.) │
         │               │
         └───────┬───────┘
                 │ Customer submits final agreed price (this dealer)
                 ▼
         [final_price_sent]
                 │
         ┌───────┴───────┐
         │               │
         │ Dealer        │ Dealer
         │ Accept        │ Reject
         ▼               ▼
  [dealer_confirmed]  [negotiating]  (or allow customer to choose another dealer)
         │
         │ System moves to completion (existing logic)
         ▼
  [completed] / [complete]
         │
         → Invoice, commission, notifications (unchanged)
```

**Allowed transitions (enforced in code):**

- `pending` → `bid_submitted` (dealer submit bid).
- `bid_submitted` → `negotiating` (customer/dealer start negotiation; or auto when first message sent if you want).
- `negotiating` → `bid_submitted` (dealer updates bid; validation: new bid ≤ expected price).
- `bid_submitted` | `negotiating` → `final_price_sent` (customer selects this dealer and submits final price); **all other dealers for same request_id** → `not_selected`.
- `final_price_sent` → `dealer_confirmed` (dealer accepts).
- `final_price_sent` → `negotiating` (dealer rejects; customer can renegotiate or pick another).
- `dealer_confirmed` → `completed` (existing completion path).

**Service requests:** No use of `bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`; existing transitions remain as today.

---

## 4. Validation Rules (Sell Car)

| Rule | Where | How |
|------|--------|-----|
| Bid price ≤ customer expected price | Dealer submit/update bid | `offer_price <= (float) form_data['price']`; reject AJAX with clear message if not. |
| One bid per dealer per request | Dealer submit bid | Existing `wheelfly_partner_already_sent_offer()`-style check: for sell_car, consider “already sent” if status in `['bid_submitted','negotiating','final_price_sent','dealer_confirmed','complete','completed']`. Allow only **update** when status is `bid_submitted` or `negotiating`. |
| Dealer can only update own bid | Partner quotation / AJAX | Already enforced by transient key `_partner_{partner_id}` and current_user check. |
| Only customer can submit final price and select dealer | Customer dashboard / AJAX | Check `current_user` is customer; request belongs to customer (customer_service_requests); status for selected dealer is `bid_submitted` or `negotiating`. |
| Only selected dealer can accept/reject final price | Partner dashboard / AJAX | Status must be `final_price_sent` for that partner; `partner_id` = current user. |
| No duplicate final price submission | Customer | When customer submits final price, set selected dealer to `final_price_sent` and others to `not_selected` in one go; idempotent by request_id (e.g. if already final_price_sent, return success). |
| Prevent bypass of bid step | Dealer | For sell_car, do **not** allow status transition to `accepted` without going through `bid_submitted` (remove current “accept without price” path for sell_car). |

---

## 5. Data Flow Diagram (Sell Car Only)

```
┌─────────────────┐     ┌──────────────────┐     ┌─────────────────────┐
│ Customer        │     │ Transient +       │     │ Dealership           │
│ (sell car form) │────▶│ customer_         │────▶│ (one per request)    │
│ form_data.price │     │ service_requests  │     │ status: pending     │
└─────────────────┘     └──────────────────┘     └──────────┬──────────┘
                                                              │
                        ┌─────────────────────────────────────┘
                        │ Submit bid (offer_price ≤ price)
                        ▼
              ┌─────────────────────┐
              │ status:             │
              │ bid_submitted       │
              │ offer_price set      │
              └──────────┬──────────┘
                         │ optional: update bid (negotiating)
                         ▼
              ┌─────────────────────┐     ┌─────────────────────┐
              │ Customer dashboard  │────▶│ Compare bids; chat   │
              │ lists all bids      │     │ (existing)           │
              └──────────┬──────────┘     └─────────────────────┘
                         │
                         │ Customer: select 1 dealer + final agreed price
                         ▼
              ┌─────────────────────┐
              │ Selected dealer:    │     Other dealers:
              │ final_price_sent    │     not_selected
              │ final_sale_price set │
              └──────────┬──────────┘
                         │
              ┌──────────┴──────────┐
              │ Dealer: Accept      │  Reject → negotiating
              ▼                     │
       dealer_confirmed             │
              │                     │
              ▼                     │
       completed ──────────────────┴──▶ Invoice, commission, notifications (existing)
```

---

## 6. Backend / AJAX Changes (Minimal)

### 6.1 functions.php

- **`wheelfy_update_request_status` (and any caller that sets status for sell_car):**
  - For `request_type === 'sell_car'`:
    - **Remove:** Transition to `accepted` without a price (current “accept without price” branch).
    - **Add:** New status `bid_submitted` when dealer sends a **bid** (required: `offer_price` present, `offer_price <= (float) form_data['price']`). Optionally allow transition to `negotiating` (e.g. when dealer submits bid, or when first message sent; can keep as single step `bid_submitted` and treat “negotiating” as same with chat allowed).
  - Enforce: for sell_car, valid statuses include `bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed` in addition to existing where applicable.
  - **Update bid:** Allow status change only from `bid_submitted` or `negotiating` with same validation (new `offer_price` ≤ expected price).
  - **Duplicate bid:** Consider “already sent” for sell_car when status is one of `bid_submitted`, `negotiating`, `final_price_sent`, `dealer_confirmed`, `complete`, `completed` (reuse/extend `wheelfly_partner_already_sent_offer` or equivalent so one bid per request per dealer; update allowed only in `bid_submitted`/`negotiating`).

- **New or extended AJAX (sell_car only):**
  - **Customer: “Submit final price & select dealer”**  
    Either extend existing flow or new action, e.g. `wheelfy_customer_submit_final_price_sell_car`:  
    - Input: `request_id`, `partner_id` (selected dealer), `final_sale_price`.  
    - Check: customer owns request; selected dealer’s status is `bid_submitted` or `negotiating`.  
    - Set selected dealer’s status to `final_price_sent`, store `final_sale_price`; set **all other** dealers for same `request_id` to `not_selected`.  
    - Notify selected dealer; optional notification to others (“not selected”).

  - **Dealer: “Accept” or “Reject” final price**  
    New AJAX, e.g. `wheelfy_dealer_confirm_final_price`:  
    - Input: `request_id`, `partner_id`, `action` = `accept` | `reject`.  
    - Check: status is `final_price_sent`; current user is that partner.  
    - If accept: set status to `dealer_confirmed`, then call **existing** completion logic (same as current “sale confirmed” – update to `completed`, run commission/invoice/notifications).  
    - If reject: set status back to `negotiating`; notify customer.

- **Completion path:**  
  When status becomes `dealer_confirmed` for sell_car, trigger the **same** code path that today runs on `wheelfy_customer_confirm_sale` (update to `completed`, `wheelfy_calculate_and_record_commission`, invoice, notifications). Either call that logic from the new “dealer accept” handler or factor into a small shared function so both “customer confirm sale” (if kept for backward compatibility) and “dealer confirm” use it. For the new flow, only “dealer accept” should lead to completion.

- **Revenue / reports:**  
  Ensure `wheelfy_get_partner_total_revenue` and total purchase value (dealership) still use `final_sale_price` (and status completed) for sell_car; no change to DB, only status path to reach `completed`.

### 6.2 includes/subscription-management.php

- **`wheelfly_partner_already_sent_offer`:**  
  For sell_car, extend “offer already sent” statuses to include `bid_submitted`, `negotiating`, `final_price_sent`, `dealer_confirmed` so one bid per request per dealer is enforced; allow **update** only when status is `bid_submitted` or `negotiating` (handled in functions.php when calling this).

- **Active offer count (for non-dealership partners):**  
  Sell_car is only for dealerships; dealerships already have unlimited offers. If any future logic counts “active” sell_car bids, include `bid_submitted`, `negotiating`, `final_price_sent`, `dealer_confirmed` in “active” so limits (if ever applied to dealers) are consistent.

### 6.3 Offer limit

- **Dealerships:** Already unlimited; no change.
- **One bid per request per dealer:** Enforced by updated `wheelfly_partner_already_sent_offer` + only allowing update in `bid_submitted`/`negotiating`.

---

## 7. Dashboard & UI Changes (Sell Car Only)

### 7.1 Partner (Dealer) – Quotation & Dashboard

- **Partner quotation page (`page-partner-quotation.php`):**
  - For sell_car, replace “Accept Quote” with **“Submit Bid”** (and if status is `bid_submitted` or `negotiating`, show **“Update Bid”**).
  - Show customer’s **expected price** from `form_data['price']` (read-only).
  - Input: bid amount (required, must be ≤ expected price); optional note.
  - On submit: call `wheelfy_update_request_status` with status `bid_submitted` (or `negotiating`) and `offer_price`; validate on server as above.
  - When status is `final_price_sent`: show **Final Agreed Price** and two buttons: **Accept** and **Reject** (call new AJAX `wheelfy_dealer_confirm_final_price`).
  - When status is `not_selected`: show “Not selected for this sale” (no actions).
  - When status is `dealer_confirmed` or `completed`: show success / completed state.

- **Partner dashboard (`page-dashboard-partner.php`):**
  - List of requests: for sell_car, show status labels for new statuses (`bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`).
  - From list or detail: link to quotation page or open modal for “Accept/Reject final price” when status is `final_price_sent`.

### 7.2 Customer Dashboard

- **Request list / detail:**
  - For sell_car, **group by request_id** where useful: show one “card” per request with **all** dealer rows (partner name, bid amount, status, “Chat”, “Select & send final price”).
  - Show per-dealer: `offer_price` (bid), status badge (`bid_submitted`, `negotiating`, `final_price_sent`, `not_selected`, `dealer_confirmed`, `completed`).
  - **Replace** current “Confirm Sale” (single dealer, free final price) with:
    - **“Select dealer & submit final price”**: choose one dealer (from those in `bid_submitted` or `negotiating`), enter final agreed price, submit → calls new “customer submit final price” AJAX.
  - After submission: selected dealer shows `final_price_sent`; others show `not_selected`. Show “Waiting for dealer to accept/reject” until dealer responds.
  - When dealer accepts: show completed; when dealer rejects: show “Rejected; you can renegotiate or choose another dealer” and optionally allow selecting another dealer and submitting final price again.

### 7.3 Admin

- **Request / offers views:** Show new statuses for sell_car so admin can see bid_submitted, negotiating, final_price_sent, not_selected, dealer_confirmed. No new tables; read from same transients/meta.

---

## 8. Integration (Existing Systems)

- **Chat:** No change to chat storage or linking; only status and UI change so that “negotiation” is clearly tied to sell_car request (existing thread per request/partner).
- **Commission / invoice:** Trigger only when status reaches `completed` (after dealer confirms). Reuse `wheelfy_calculate_and_record_commission`, `wheelfy_commission_invoices`, and existing invoice generation; ensure they are called from the “dealer accept” completion path.
- **Notifications:** Reuse existing helpers; add notifications for: (1) dealer received final price (`final_price_sent`), (2) dealer accepted (`dealer_confirmed` → completed), (3) dealer rejected (back to `negotiating`), (4) customer “not selected” (optional).
- **Reports / KPIs:** Any report that counts “completed sell_car” or revenue by dealer should already work; only the path to `completed` changes (via `dealer_confirmed`).

---

## 9. File Touch List (Implementation Phase)

| File | Change |
|------|--------|
| `functions.php` | Sell_car branch in `wheelfy_update_request_status` (bid only; no direct accept); new AJAX `wheelfy_customer_submit_final_price_sell_car` and `wheelfy_dealer_confirm_final_price`; completion path shared with dealer_confirmed → completed. |
| `includes/subscription-management.php` | Extend `wheelfly_partner_already_sent_offer` for sell_car statuses; allow update only in bid_submitted/negotiating. |
| `page-partner-quotation.php` | Sell_car: Submit Bid / Update Bid form and validation message; Accept/Reject final price when status = final_price_sent; show not_selected. |
| `page-dashboard-partner.php` | Sell_car status labels; link/modal for Accept/Reject final price. |
| `page-dashboard-customer.php` | Sell_car: group bids by request; show all bids; “Select dealer & submit final price” flow; remove old single “Confirm Sale” for sell_car (or keep only for backward compatibility with existing accepted requests). |
| `admin/admin-request.php` (and related) | Show new statuses for sell_car in request/offer list. |

---

## 10. Regression & Security Checklist

- **Service requests:** All service flows unchanged (statuses, approve offer, in progress, pending completion, complete). No use of bid_submitted/negotiating/final_price_sent/not_selected/dealer_confirmed.
- **Non–sell_car:** No change to valid_statuses for other request types; no change to “accept” or “confirm completion” for services.
- **Nonces & capability:** All new AJAX use `wp_verify_nonce` and check customer vs partner; dealer can only update own bid and accept/reject own final_price_sent.
- **Price validation:** Server-side enforcement of bid ≤ expected price and final price stored only after customer submit and dealer accept.
- **One bid per request:** Enforced via extended `wheelfly_partner_already_sent_offer` and update-only in `bid_submitted`/`negotiating`.

---

## 11. Summary

- **Data:** Reuse transients and `customer_service_requests`; use `form_data['price']`, `offer_price`, `final_sale_price`; add only **new status values** for sell_car.
- **Flow:** Dealer **bid** (≤ expected price) → customer **compare & negotiate (chat)** → customer **select one dealer + final price** → dealer **accept/reject** → on accept, **completed** → existing invoice/commission/notifications.
- **Scope:** Sell Car only; no new tables; no changes to service workflow.
- **Deliverables:** Status transition map (above), validation rules, two new AJAX handlers (customer final price; dealer accept/reject), and UI updates on quotation and both dashboards.

**End of technical plan. Pending your approval before any implementation.**
