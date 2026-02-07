# পুরো থিমে Currency ব্যবহার – Full Report

**HUF ছাড়া site-এ আর কোন কোন currency ব্যবহার হচ্ছে এবং কোথায় কোথায় – সম্পূর্ণ তালিকা।**

---

## ১. HUF (Hungarian Forint) – কোথায় ব্যবহার

| জায়গা | ফাইল | বর্ণনা |
|--------|------|--------|
| **সাইট ডিফল্ট** | বিভিন্ন | `get_option('wheelfy_currency', 'HUF')` – ডিফল্ট HUF |
| **সাবস্ক্রিপশন প্যানেল KPI** | admin-subscriptions.php | Monthly Recurring Revenue, Total Revenue – জোর করে HUF |
| **সাবস্ক্রিপশন টেবিল/প্ল্যান** | subscription-management.php | টেবিল ডিফল্ট: `currency varchar(10) NOT NULL DEFAULT 'HUF'` |
| **ডিফল্ট প্ল্যান** | subscription-management.php | Basic/Premium/Exclusive সব plan-এ `'currency' => 'HUF'` |
| **price ফরম্যাট** | subscription-management.php | `wheelfy_format_subscription_price()` – HUF হলে `"X Ft"` |
| **পার্টনার ড্যাশবোর্ড টোটাল রেভিনিউ** | page-dashboard-partner.php | `get_option('wheelfy_currency', 'HUF')`, ফলব্যাক `'Ft'` |
| **চেকআউট পেজ** | page-subscription-checkout.php | `$currency = get_option('wheelfy_currency', 'HUF')`, সিম্বল Ft |
| **অ্যাডমিন পেমেন্টস** | admin-payments.php | `get_option('wheelfy_currency', 'HUF')`, `wheelfy_currency_symbol` → Ft |
| **পেমেন্ট গেটওয়ে** | payment-gateway.php | `get_option('wheelfy_currency_symbol', 'Ft')` |
| **প্ল্যান কার্ড (HUF হলে)** | admin-subscriptions.php, page-dashboard-partner.php, page-pricing.php | HUF → সিম্বল `Ft` |
| **সার্ভিস প্রাইস (HUF)** | page-dashboard-partner.php, page-partner-profile.php, functions.php | `service_currency === 'HUF'` হলে `Ft` |

---

## ২. USD ($) – কোথায় ব্যবহার

| জায়গা | ফাইল | লাইন/কন্টেক্সট | বর্ণনা |
|--------|------|------------------|--------|
| **পার্টনার প্রাইস কারেন্সি ডিফল্ট** | functions.php | ~5527, 5675, 5940 | `partner_price_currency` না থাকলে: `get_user_meta(..., 'partner_price_currency', true) ?: 'USD'` |
| **পার্টনার ড্যাশবোর্ড কারেন্সি সিলেক্ট** | page-dashboard-partner.php | 5384, 5400, 5404 | পার্টনার প্রাইস কারেন্সি ড্রপডাউন – ডিফল্ট/অপশন `USD`, `get_option('wheelfy_currency', 'USD')` |
| **সিম্বল ম্যাপ** | functions.php, page-dashboard-partner.php, page-dashboard-customer.php, page-select-partner.php | বিভিন্ন | `$currency_symbols = array('USD' => '$', 'HUF' => 'Ft')` – অফার/প্রাইস দেখানোর সময় |
| **প্রোফাইল কারেন্সি সেভ** | functions.php | ~6684, 6693, 6695 | `$_POST['currency']` ডিফল্ট `'USD'`, allowed `['USD','HUF']`, invalid হলে `'USD'` |
| **সার্ভিস সেভ ডিফল্ট** | page-dashboard-partner.php | 7804, 8048, 10823, 10850 | JS: `priceCurrency ? priceCurrency.value : 'USD'`, সার্ভিস করেন্সি ফলব্যাক `'EUR'`/`'USD'` |
| **অ্যাডমিন সাবস্ক্রিপশন – প্ল্যান এডিট** | admin-subscriptions.php | 494, 496, 1863 | প্ল্যান কারেন্সি ড্রপডাউন: `EUR (€)`, `USD ($)` অপশন; JS ডিফল্ট `'EUR'` |
| **price ফরম্যাট** | subscription-management.php | 1822–1823 | `wheelfy_format_subscription_price()` – USD হলে `'$' . number_format(...)` |

**সংক্ষেপে:** পার্টনার প্রাইস কারেন্সি, প্রোফাইল সেভ, অফার/রিকোয়েস্ট প্রাইস দেখানোর সময় এবং অ্যাডমিন প্ল্যান এডিটে USD এবং $ ব্যবহার হয়; অনেক জায়গায় ডিফল্ট/ফলব্যাক হিসেবে `USD`।

---

## ৩. EUR (€) – কোথায় ব্যবহার

| জায়গা | ফাইল | লাইন/কন্টেক্সট | বর্ণনা |
|--------|------|------------------|--------|
| **প্ল্যান প্রাইস ডিফল্ট** | admin-subscriptions.php | 172 | প্ল্যান কার্ড: `$currency = $plan->currency ?: 'EUR'` – প্ল্যানে করেন্সি না থাকলে EUR |
| **প্ল্যান কারেন্সি অপশন** | admin-subscriptions.php | 494, 1863 | ড্রপডাউনে `EUR (€)`; JS-এ `$('#plan_currency').val() \|\| 'EUR'` |
| **প্ল্যান সেভ** | functions.php | 10812 | `'currency' => isset($_POST['plan_currency']) ? ... : 'EUR'` |
| **সার্ভিস প্রাইস কারেন্সি ডিফল্ট** | functions.php | 4166, 15035, 17188 | সার্ভিস সেভ: `'service_price_currency' => ... : 'EUR'`, ইমেইল/নোটিফে `'EUR'` |
| **থিম ডিফল্ট করেন্সি** | functions.php | 16066 | `get_option('wheelfy_default_currency', 'EUR')` – “Get default currency from theme options or use EUR” |
| **পার্টনার ড্যাশবোর্ড সার্ভিস** | page-dashboard-partner.php | 5489, 5605, 6691, 6755, 8048, 10823, 10850 | সার্ভিস কারেন্সি ড্রপডাউন/এডিট – ডিফল্ট বা ফর্ম ডেটা না থাকলে `'EUR'` |
| **পার্টনার প্রোফাইল** | page-partner-profile.php | 1215 | সার্ভিস প্রাইস: `$service_currency = isset($service['price_currency']) ? ... : 'EUR'` |
| **সিম্বল ম্যাপ** | admin-subscriptions.php, page-dashboard-partner.php, functions.php | বিভিন্ন | `(currency === 'HUF') ? 'Ft' : '€'` – অর্থাৎ HUF ছাড়া প্রায় জায়গায় EUR ধরেই € |
| **অ্যাডমিন ড্যাশবোর্ড** | admin-dashboard.php | 129, 171, 516 | Total Revenue: `'€' . number_format($stats['total_revenue'], 2)`; চার্ট লেবেল “Monthly revenue in EUR”, “Revenue (€)” |
| **অ্যাডমিন লিডস** | admin-leads.php | 134, 268, 330, 346, 377, 393, 411 | টোটাল রেভিনিউ ও অফার অ্যামাউন্ট সব জায়গায় `€` দিয়ে দেখানো (হার্ডকোড) |
| **price ফরম্যাট** | subscription-management.php | 1820–1821 | `wheelfy_format_subscription_price()` – EUR হলে `'€' . number_format(...)` |

**সংক্ষেপে:** প্ল্যান করেন্সি ডিফল্ট/এডিট, সার্ভিস প্রাইস ডিফল্ট, থিম ডিফল্ট করেন্সি এবং অ্যাডমিন ড্যাশবোর্ড/লিডস-এর রেভিনিউ/অফার দেখানোর সময় EUR এবং € ব্যবহার হয়।

---

## ৪. সারাংশ – কোন Currency কোথায়

| Currency | প্রধান ব্যবহার |
|----------|------------------|
| **HUF** | সাইট/সাবস্ক্রিপশন ডিফল্ট, প্ল্যান ডাটা, সাবস্ক্রিপশন KPI, চেকআউট, পেমেন্ট, ওয়েবসাইট-ওয়াইড “মূল” করেন্সি |
| **USD** | পার্টনার প্রাইস কারেন্সি ডিফল্ট, প্রোফাইল করেন্সি সেভ, অফার/রিকোয়েস্ট প্রাইস দেখানোর সিম্বল ম্যাপ, অ্যাডমিন প্ল্যান এডিটে অপশন |
| **EUR** | প্ল্যান করেন্সি ডিফল্ট (প্ল্যানে না থাকলে), সার্ভিস প্রাইস ডিফল্ট, থিম “ডিফল্ট করেন্সি” অপশন, অ্যাডমিন ড্যাশবোর্ড/লিডস-এ রেভিনিউ ও অফার (হার্ডকোড €) |

---

## ৫. Options / Settings দিয়ে যা নিয়ন্ত্রণ হয়

- **`wheelfy_currency`** – সাইটের মূল করেন্সি কোড (ডিফল্ট HUF)। অ্যাডমিন পেমেন্টস সেটিংস থেকে পরিবর্তন হয়।
- **`wheelfy_currency_symbol`** – করেন্সি সিম্বল (ডিফল্ট `Ft`)।
- **`wheelfy_default_currency`** – “থিম ডিফল্ট” করেন্সি (functions.php-এ ডিফল্ট EUR) – CMB2/অপশন থেকে আসতে পারে।
- **`partner_price_currency`** (user meta) – পার্টনার নিজের প্রাইস/অফার কোন করেন্সিতে দেখাবে (অনেক জায়গায় ফলব্যাক USD)।

---

## ৬. আপনার site-এ শুধু HUF চাইলে যা দেখবেন

1. **অ্যাডমিন ড্যাশবোর্ড** – Total Revenue ও চার্টে এখনো `€` / “EUR” হার্ডকোড আছে।
2. **অ্যাডমিন লিডস** – সব amount এবং টেক্সটে `€` ব্যবহার।
3. **পার্টনার প্রাইস কারেন্সি** – ডিফল্ট/ফলব্যাক অনেক জায়গায় `USD`।
4. **সার্ভিস/প্ল্যান ডিফল্ট** – অনেক জায়গায় `EUR` বা `USD` ডিফল্ট।
5. **`wheelfy_default_currency`** – ডিফল্ট `EUR` থাকলে যে ফাংশনগুলো এটা ব্যবহার করে সেখানে EUR থেকেই যাবে।

এই রিপোর্ট অনুযায়ী যেসব ফাইল/লাইনে USD বা EUR ব্যবহার আছে, সেগুলো ডিফল্ট/অপশন বদলে বা শর্ত দিয়ে HUF-এ ঠেকিয়ে দিলেই সাইট জুড়ে এক করেন্সি (HUF) রাখা যাবে।
