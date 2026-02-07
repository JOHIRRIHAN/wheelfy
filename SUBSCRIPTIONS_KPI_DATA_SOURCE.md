# Subscriptions Panel – দুটি Revenue বক্সের ডেটা সোর্স (Functional Data Source)

Admin Dashboard → Subscriptions প্যানেলের উপরের **Monthly Recurring Revenue** এবং **Total Revenue** বক্স দুটি **functional** – অর্থাৎ ডেটাবেস থেকে লাইভ ডেটা নিয়ে দেখায়।

---

## ১. Monthly Recurring Revenue (MRR) – "0 Ft" / "X Ft"

### কেমন ডেটা জমা হয়

- **টেবিল:** `{prefix}wheelfy_partner_subscriptions`
- **কোয়েরি:**  
  `SUM(payment_amount)` যেখানে  
  - `status = 'active'`  
  - `auto_renew = 1`

### মানে কী

- শুধু **একটিভ** সাবস্ক্রিপশন যেগুলো **অটো রিনিউ অন** আছে, তাদের **মাসিক পে­মেন্ট অ্যামাউন্ট** (`payment_amount`) যোগ করা হয়।
- প্রতিটি পার্টনারের সাবস্ক্রিপশন রেকর্ডে যে পরিমাণ মাসিক দেয় (প্রতি বিলিং সাইকেল), সেটাই এখানে ধরা হয়।
- **"0 Ft"** মানে এই মুহূর্তে এমন কোনো অ্যাক্টিভ + অটো‑রিনিউ সাবস্ক্রিপশন নেই যার থেকে MRR আসবে, অথবা সবের `payment_amount` ০।

### কোড কোথায়

- স্ট্যাটস: `wheelfy_get_subscription_statistics()` – `includes/subscription-management.php`
- MRR লাইন:  
  `SELECT SUM(payment_amount) FROM {prefix}wheelfy_partner_subscriptions WHERE status = 'active' AND auto_renew = 1`
- Admin পেজ: `admin/admin-subscriptions.php` – `$monthly_recurring_revenue` দিয়ে এই বক্সে প্রিন্ট হয়।

---

## ২. Total Revenue – "673 500 Ft" / "X Ft"

### কেমন ডেটা জমা হয়

- **টেবিল:** `{prefix}wheelfy_payment_transactions`
- **কোয়েরি:**  
  `SUM(amount)` যেখানে  
  - `status = 'completed'` **অথবা** `status = 'success'`

### মানে কী

- **সব সময়ের** (শুরু থেকে এখন পর্যন্ত) যে payment ট্রানজ্যাকশনগুলো **কমপ্লিটেড/সাক্সেস** স্ট্যাটাসে সেভ আছে, শুধু তাদের **amount** যোগ করা হয়।
- সাবস্ক্রিপশন চেকআউট (Stripe/PayPal/বাকি পেমেন্ট), ওয়ান‑টাইম পেমেন্ট – সব সফল ট্রানজ্যাকশন এখানে ধরা হয়।
- **"673 500 Ft"** মানে এখন পর্যন্ত মোট এ পরিমাণ টাকা সফল ট্রানজ্যাকশন হিসেবে ডেটাবেসে রেকর্ড হয়েছে।

### কোড কোথায়

- স্ট্যাটস: `wheelfy_get_subscription_statistics()` – `includes/subscription-management.php`
- টোটাল রেভেন্যু লাইন:  
  `SELECT SUM(amount) FROM {prefix}wheelfy_payment_transactions WHERE status = 'completed' OR status = 'success'`
- Admin পেজ: `admin/admin-subscriptions.php` – `$total_revenue` দিয়ে এই বক্সে প্রিন্ট হয়।

---

## সংক্ষেপে

| বক্স                    | টেবিল                            | যোগ করার ফিল্ড   | শর্ত |
|-------------------------|-----------------------------------|-------------------|------|
| **Monthly Recurring Revenue** | `wheelfy_partner_subscriptions`   | `payment_amount`  | `status = 'active'` এবং `auto_renew = 1` |
| **Total Revenue**       | `wheelfy_payment_transactions`    | `amount`          | `status = 'completed'` বা `'success'` |

দুটো বক্সই পেজ লোডের সময় `wheelfy_get_subscription_statistics()` কল করে ডেটাবেস থেকে fresh ডেটা নিয়ে দেখায়; তাই এগুলো **functional** এবং ডেটা পরিবর্তন হলে সংখ্যাও বদলে যাবে।
