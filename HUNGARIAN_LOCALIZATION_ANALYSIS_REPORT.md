# Hungarian Localization – Full Analysis Report

**Theme:** Wheelfy  
**Text domain:** `wheelfy`  
**Scope:** Frontend, customer dashboard, partner dashboard, emails, notifications, custom pages  
**Excluded:** WordPress core admin, theme `admin/` folder, `vendor/`  
**Date:** 2025-02-04  

---

## 1. Summary

- **Text domain:** Already set in `style.css` and loaded in `functions.php` via `load_theme_textdomain('wheelfy', get_template_directory() . '/languages')`.
- **Language files:** No `languages/` folder, `.pot`, or `.po`/`.mo` files were found in the theme. These need to be created.
- **Existing Hungarian:** Registration, login, footer, header labels, and many dashboard labels are already translated (e.g. “Bejelentkezés”, “Regisztráció”, “Kérjük, töltsön ki…”). **These must not be changed.**
- **Remaining work:** Wrap all remaining **English-only** user-facing strings in `__()` / `_e()` / `esc_html__()` / `esc_attr__()` and add Hungarian translations to the theme’s language files. Default language is Hungarian.

---

## 2. Exclusions (no changes)

- **WordPress core admin dashboard** – not modified.
- **Theme `admin/` folder** – `admin-dashboard.php`, `admin-users.php`, etc. – excluded from translation as per requirements.
- **`vendor/`** – third-party code, excluded.
- **Existing Hungarian strings** – all current Hungarian text (e.g. in `page-register.php`, `page-login.php`, `footer.php`, header menu labels) must be preserved; only add or fix wrappers if a string is not yet translatable.

---

## 3. Untranslated English Strings by File

### 3.1 404.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 16 | Heading | Page Not Found | Az oldal nem található |
| 19 | Paragraph | Sorry, we couldn't find the page you're looking for. | Nem találtuk a keresett oldalt. |
| 25 | Button | Go Home | Kezdőlap |
| 28 | Button | Browse Services | Szolgáltatások böngészése |

---

### 3.2 template-parts/content-none.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 12 | Heading | Nothing Found | Nincs találat |
| 16 | Echo | Sorry, but nothing matched your search terms. Please try again with different keywords. | A keresési feltételeknek megfelelő találat nincs. Próbáljon más kulcsszavakkal. |
| 18 | Echo | It seems we can't find what you're looking for. Perhaps searching can help. | Nem találjuk, amit keres. A keresés segíthet. |

---

### 3.3 template-parts/services/recent-sales.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 15 | Default | Customer Experiences | Ügyfélélmények |
| 19 | Default | Take a look at our customers' completed deals. | Tekintse meg ügyfeleink lezárt ügyleteit. |
| 66 | Echo | Sold in X days | X nap alatt elkelt |
| 68 | Echo | X offers received | X ajánlat érkezett |

---

### 3.4 template-parts/services/sales-steps.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 15 | Default | How to sell your car | Hogyan adja el autóját |
| 19 | Default | Three simple steps to sell your car at the best price. | Három egyszerű lépés a legjobb árért. |
| 31 | Default | Tell us about your car | Meséljen autójáról |
| 32 | Default | Enter your vehicle details and upload photos to get accurate valuations. | Adja meg jármű adatait és töltsön fel fotókat a pontos értékbecsléshez. |
| 36 | Default | Follow the bidding process | Kövesse az árajánlati folyamatot |
| 37 | Default | Watch as dealerships compete to offer you the best price for your car. | Nézze, ahogy a kereskedések versenyeznek a legjobb ajánlatért. |
| 41 | Default | Choose the best offer | Válassza ki a legjobb ajánlatot |
| 42 | Default | Compare all offers, select the highest bidder, and finalize the sale. | Hasonlítsa össze az ajánlatokat, válassza a legmagasabb ajánlatot, és fejezze be az üzletet. |
| 49 | Default | Get the Best Offers | Szerezze meg a legjobb ajánlatokat |

---

### 3.5 template-parts/services/maintenance-benefits.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 15 | Default | Why choose our | Miért minket válasszon |
| 19 | Default | maintenance platform? | karbantartási platformunk? |
| 24 | Default | We've partnered with hundreds of verified garages... | Százával partnereztünk ellenőrzött műhelyekkel... |
| 34–39 | Defaults | Compare multiple offers at once / Only verified and rated shops / No hidden fees... / Book appointments instantly / Track your service history / Secure payment options | (each line translated in implementation) |
| 46 | Default | Get a Free Quote | Ingyenes árajánlat kérése |
| 50 | Default | Tell us about your car and the service you need... | Meséljen autójáról és a szükséges szolgáltatásról... |
| 55 | Default | Start Your Request | Indítsa el a kérést |

---

### 3.6 template-parts/home/main-content.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 24 | Default | Car Maintenance | Autókarbantartás |
| 29 | Default | When your car needs care, we help you | Amikor autójának gondozásra van szüksége, mi segítünk |
| 34 | Default | save money | takarítson meg |
| 39 | Default | Save time and money by comparing maintenance prices... | Spóroljon időt és pénzt az árak összehasonlításával... |
| 68 | Default | Compare Prices | Árak összehasonlítása |
| 92–93 | Default | Maintenance Services / Browse our wide range... | Karbantartási szolgáltatások / Böngésszen... |
| 99–104 | Defaults | Why choose our / maintenance platform? / We've partnered... | (same as maintenance-benefits) |
| 117–129 | Defaults | Get a Free Quote / Tell us about your car... / Start Your Request | (same as above) |
| 246–261 | Default benefits list | Compare multiple offers at once / Only verified... / No hidden fees... | (same as maintenance-benefits) |

---

### 3.7 template-parts/home/hero-section.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 12–15 | Defaults | Car Maintenance / When your car needs care... / save money / Save time and money... | (same as main-content) |
| 23 | Alt | Premium automotive service | Prémium autószerviz |

---

### 3.8 template-privacy.php & template-terms.php

- Already use `__()` / `esc_html_e()` for titles and contact block. Only the **default legal content** in `functions.php` (e.g. `wheelfy_get_default_privacy_policy_content()` and `wheelfy_get_default_terms_of_use_content()`) is in English; that is long-form legal text and can be translated in a second phase or left for GTranslate if preferred. Not listed as “UI” in this report.

---

### 3.9 page-previous-service-form.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 28 | H1 | Previous Service Form | Korábbi szerviz űrlap |
| 29 | Paragraph | Enter details about your car's previous service records. | Adja meg autója korábbi szerviz adatait. |
| 32 | Error | Form file not found. Please contact the administrator. | Az űrlapfájl nem található. Kérjük, forduljon az adminisztrátorhoz. |

---

### 3.10 functions.php (frontend / emails / AJAX only)

**Welcome email template (wheelfy_get_welcome_email_template):**

| Approx line | English string | Suggested Hungarian |
|-------------|----------------|---------------------|
| 3264 | Welcome to | Üdvözöljük a |
| 3278 | Welcome, ...! | Üdvözöljük, ...! |
| 3280 | Thank you for creating an account... | Köszönjük, hogy létrehozta fiókját... |
| 3284 | Your Account Details: | Fiók adatai: |
| 3285–3288 | Username: / Email: / Account Type: / Business Name: | Felhasználónév: / E-mail: / Fiók típusa: / Cégnév: |
| 3299 | Your account is currently pending approval... | Fiókja jelenleg jóváhagyás alatt áll... |
| 3304 | Access Your ... (dashboard name) | Nyissa meg az ... (irányítópult neve) |
| 3310 | If you have any questions... | Ha bármilyen kérdése van... |
| 3313 | Best regards, / The ... Team | Üdvözlettel, / A ... csapat |
| 3324 | This email was sent to ... because you created an account... | Ezt az e-mailt azért küldtük, mert regisztrált... |

**AJAX / JSON messages (must be translated so frontend shows Hungarian):**

| Approx line | English string | Suggested Hungarian |
|-------------|----------------|---------------------|
| 4845 | Request status updated successfully. | A kérés állapota frissítve. |
| 4859 | An error occurred: ... | Hiba történt: ... |
| 4868 | A system error occurred. Please try again. | Rendszerhiba történt. Próbálja újra. |
| 4904 | Security check failed. | A biztonsági ellenőrzés sikertelen. |
| 4909 | You must be logged in. | Be kell jelentkeznie. |
| 4914 | Unauthorized. | Nincs jogosultsága. |
| 6060, 6065, 6070 | Security check failed. / You must be logged in. / Unauthorized. Only customers... | (same as above / Csak ügyfelek törölhetik...) |
| 6076 | Missing required parameters. | Hiányzó kötelező adatok. |
| 6083 | Request not found. | A kérés nem található. |
| 6103 | Only pending requests can be cancelled. | Csak függőben lévő kéréseket lehet törölni. |
| 6110 | Request not found or already processed. | A kérés nem található vagy már feldolgozás alatt áll. |
| 6139 | Request cancelled successfully. | A kérés törölve. |
| 6158 | User not logged in | A felhasználó nincs bejelentkezve |
| 6852 | Security check failed. Please refresh the page and try again. | Biztonsági ellenőrzés sikertelen. Frissítse az oldalt. |
| 6857 | You must be logged in to upload images. | Be kell jelentkeznie a feltöltéshez. |
| 6864 | No file was uploaded or there was an upload error. | Nem lett fájl feltöltve, vagy feltöltési hiba történt. |
| 6873 | Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image. | Érvénytelen fájltípus. JPEG, PNG, GIF vagy WebP feltöltése lehetséges. |
| 6879 | File is too large. Maximum size is 5MB. | A fájl túl nagy. Maximum 5 MB. |
| 6906 | Failed to create attachment. | A melléklet létrehozása sikertelen. |
| 6929 | Profile image uploaded successfully. | A profilképet sikeresen feltöltötte. |
| 6940, 6945 | (same security / login messages) | (above) |
| 6963 | Invalid email address. | Érvénytelen e-mail cím. |
| 6970 | This email is already registered to another account. | Ez az e-mail már másik fiókhoz tartozik. |
| 7022 | Profile information updated successfully. | A profil adatai frissítve. |
| 7130, 7134, 7141 | Security check failed. / Google Maps API key... / Reverse geocoding failed. | (above) |
| 7182, 7187, 7196 | (same) | (above) |
| 7314, 7319, 7331 | (same) | (above) |
| 7343, 7348, 7366 | (same) | (above) |
| 7381, 7386, 7394, 7405, 7435 | (same) | (above) |
| 11907, 11912 | Security check failed. / You must be logged in. | (above) |

**Required-plugins notices (shown on frontend if plugins missing):**

| Line | English string | Suggested Hungarian |
|------|----------------|---------------------|
| 926 | CMB2 is required for theme settings... | A CMB2 szükséges a téma beállításaihoz... |
| 933 | GTranslate is required for multilingual support. | A GTranslate szükséges a többnyelvűséghez. |
| 940 | WP Mail SMTP is required for email functionality. | A WP Mail SMTP szükséges az e-mail küldéshez. |

---

### 3.11 page-dashboard-customer.php

| Line / context | Type | English string | Suggested Hungarian |
|----------------|------|----------------|----------------------|
| 90–94, 4953, 4958 | Placeholder / fallback | Not added | Nincs megadva |
| 4865–4869 | missing_fields labels | Full Name / Phone / Location / Biography | Teljes név / Telefon / Helyszín / Bemutatkozás |
| 4646 | title | Edit Profile Image | Profilkép szerkesztése |
| 4655, 4661 | Button | (Save / Cancel – if still English) | Mentés / Mégse |
| 4976, 4982–4983 | Headings / placeholder | Messages / Conversations / Search conversations... | Üzenetek / Beszélgetések / Beszélgetések keresése... |
| 4987 | Paragraph | Loading conversations... | Beszélgetések betöltése... |
| 4995–4996 | Empty state | No Conversations / Start a conversation with a partner... | Nincs beszélgetés / Kezdjen beszélgetést egy partnerrel... |
| 5012, 5020, 5037 | aria-label | Chat messages / Reply preview / Send a message | Chat üzenetek / Válasz előnézet / Üzenet küldése |
| 5045, 5047, 5050 | aria-label / title | Attach file / File input / Type a message / Press Enter... | Fájl csatolása / Fájl / Írja meg üzenetét / Enter küldés... |
| 5080 | Modal title | Partner Details | Partner adatai |
| 5218, 5304, 5500 | (already __() Nincs kijelölve – no change) | - | - |
| 5614–5615 | Empty state | No Requests Yet / You haven't submitted any service requests yet. | Még nincs kérés / Még nem nyújtott be szolgáltatási kérést. |
| 5715, 5757 | (already __() Nincs beállítva – no change) | - | - |
| 5778, 5780 | Badge | Premium / Exclusive | Prémium / Exkluzív |
| 5854, 5865 | Status text | Waiting for dealer to accept... / Process completing... | Várakozás a kereskedő elfogadására... / Folyamat folyamatban... |
| 5819, 5840, 5878, 5906, 5933 | title | Approve Offer / Select Dealer & Confirm Price / Confirm Sale / Confirm Completion / Cancel Request | Ajánlat elfogadása / Kereskedő kiválasztása és ár jóváhagyása / Értékesítés jóváhagyása / Befejezés jóváhagyása / Kérés törlése |
| 5966 | Modal title | Partner Details | Partner adatai |
| 5983 | Duplicate Messages heading | Messages | Üzenetek |
| 5990, 6019, 6027, 6035 | (duplicate conversation UI) | Search conversations... / Chat messages / Reply preview / Attach File | (same as above) |
| 6054–6055 | placeholder / title | Type your message... / Send | Írja meg üzenetét... / Küldés |

---

### 3.12 page-dashboard-partner.php

| Line / context | Type | English string | Suggested Hungarian |
|----------------|------|----------------|----------------------|
| 206–212, 7730–7736, 8079–8188, 8402 | Fallback / placeholder | Not added / Not provided | Nincs megadva |
| 6784–6789 | JS missingFields | Name / Business Name / Email / Phone / Location / Biography | Név / Cégnév / E-mail / Telefon / Helyszín / Bemutatkozás |
| 7268 | aria-label | Search conversations by customer name or email | Beszélgetések keresése ügyfél neve vagy e-mailje alapján |
| 7875 | JS string (Location permission) | Enable to: Address bar... Location → Allow | (Hungarian instruction for engedélyezés) |
| 5135 | Plan name fallback | Premium | Prémium |

(Other partner dashboard UI that is already in Hungarian should be left as is.)

---

### 3.13 page-partner-quotation.php

| Line | Type | English string | Suggested Hungarian |
|------|------|----------------|----------------------|
| 331, 333 | Badge | Premium / Exclusive | Prémium / Exkluzív |

---

### 3.14 includes/cmb2-fields.php (frontend defaults only)

These defaults are used when no value is set and can appear on the frontend. Only the default values listed here need to be translatable (e.g. via `__( '...', 'wheelfy' )` in the default):

- Sales steps section: e.g. “How to sell your car”, “Three simple steps...”, “Tell us about your car”, “Get the Best Offers”, step titles/descriptions.
- Recent sales section: “Customer Experiences”, “Take a look at our customers' completed deals.”
- Maintenance benefits / CTA: “Tell us about your car and the service you need...”, etc.

(Exact line numbers can be taken from the grep results; labels/descriptions in CMB2 are admin-only and excluded.)

---

### 3.15 functions.php – create_pages (page titles)

Page titles created on theme activation (e.g. “Previous Service Form”) are stored in the database. They can be translated either by (a) wrapping the default in `__('Previous Service Form', 'wheelfy')` so the first creation uses the current locale, or (b) leaving as-is and translating only the visible template title in `page-previous-service-form.php`. Recommendation: wrap in `__()` so new installs get the correct language; existing pages keep existing title unless edited.

---

### 3.16 JavaScript (js/main.js)

- `main.js` did not show user-visible English strings in the scanned portion (mobile menu, dropdowns). Any alerts or messages that are built in PHP and passed via `wp_localize_script` should be translated in the PHP that outputs them (already covered in functions.php / dashboard templates).

---

### 3.17 search.php & template-parts/content-search.php

- `search.php`: “Search Results for: %s”, “Previous”, “Next” are already in `esc_html__()` / `__()`. Only Hungarian entries in `.po` are needed.
- `content-search.php`: “Read More” is already `esc_html_e('Read More', 'wheelfy')`. Same: add Hungarian in `.po`.

---

## 4. Summary Counts (approximate)

| Category | Count (new strings to wrap + translate) |
|----------|----------------------------------------|
| 404 + content-none | 7 |
| Template-parts (home, services) | 45+ |
| page-previous-service-form | 3 |
| Welcome email (functions.php) | 15+ |
| AJAX/JSON messages (functions.php) | 45+ |
| page-dashboard-customer | 35+ |
| page-dashboard-partner | 15+ |
| page-partner-quotation | 2 |
| CMB2 frontend defaults (includes/cmb2-fields.php) | 10+ |
| Plugin requirement notices | 3 |
| **Total (estimate)** | **~190+** |

(Exact number will be confirmed when each string is wrapped and added to the .pot/.po.)

---

## 5. Language Files to Add

1. **languages/**  
   Create in theme root (path already used in `load_theme_textdomain`).

2. **wheelfy.pot**  
   - Generate from theme PHP (e.g. `wp i18n make-pot . languages/wheelfy.pot` or similar tool).  
   - Or create manually with all `wheelfy` strings.

3. **wheelfy-hu_HU.po**  
   - Copy from .pot, set `Language: hu_HU` and `Plural-Forms` for Hungarian.  
   - Add Hungarian translation for every msgid (including existing ones that are already in code with __() but may not yet be in .po).

4. **wheelfy-hu_HU.mo**  
   - Compile from .po (e.g. `msgfmt -o wheelfy-hu_HU.mo wheelfy-hu_HU.po` or Poedit/plugin).

5. **Default locale**  
   - In WordPress: Settings → General → Site Language = Magyar (or set `WPLANG` to `hu_HU` in `wp-config.php`) so the theme loads `wheelfy-hu_HU.mo`.

---

## 6. Verification Checklist (after implementation)

- [ ] No raw English in 404, content-none, search, archive (except inside `__()`/`_e()` with Hungarian in .po).
- [ ] All dashboard UI (customer + partner): labels, buttons, placeholders, empty states, modal titles in Hungarian (or translatable and translated).
- [ ] All AJAX/JSON messages from theme (functions.php, includes) use `__()` and appear in Hungarian when locale is hu_HU.
- [ ] Welcome email: all user-facing lines translatable and translated.
- [ ] Template defaults (main-content, hero-section, maintenance-benefits, sales-steps, recent-sales) use `__()` and .po has Hungarian.
- [ ] CMB2 frontend defaults that appear on site use `__()` and .po has Hungarian.
- [ ] Theme admin (`admin/`) and WordPress core admin unchanged.
- [ ] Text domain `wheelfy` and `load_theme_textdomain` unchanged; `languages/` contains .pot, .po, .mo for hu_HU.

---

## 7. Next Step

**Implementation will:**

1. Wrap every string listed above in the appropriate i18n function (`__()`, `_e()`, `esc_html__()`, `esc_attr__()`, etc.) with text domain `wheelfy`.
2. Add no new logic; only string wrapping and, where needed, splitting of concatenations so full sentences are translatable.
3. Create `languages/wheelfy.pot` and `languages/wheelfy-hu_HU.po` with Hungarian translations for all strings (including those already wrapped but not yet in .po).
4. Compile `wheelfy-hu_HU.mo`.
5. Leave all existing Hungarian source strings in PHP unchanged (only ensure they are in .po with matching Hungarian).

**Please confirm that you approve this analysis and scope so implementation can start.** If you want to exclude any area (e.g. welcome email or CMB2 defaults), say so and the plan can be adjusted.
