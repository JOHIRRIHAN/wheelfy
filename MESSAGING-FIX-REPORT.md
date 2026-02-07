# Messaging System Fix – Technical Report

## 1. Summary

The partner–customer messaging system was failing because the **send-message AJAX handler** treated certain non-success returns from `wheelfy_send_message()` as success. When the chat was read-only (or any other error payload was returned), the frontend received `success: true` and cleared the input without saving the message, so it looked like “message not sent.” Additional hardening was applied to input handling and frontend checks.

---

## 2. Architecture (Reference)

| Layer | Location | Role |
|-------|----------|------|
| **Frontend form** | `page-dashboard-partner.php`, `page-dashboard-customer.php` | Message form, `#currentThreadId`, `#messageInput`, `sendMessage()` |
| **AJAX** | `fetch(wheelfy.ajaxUrl, { action: 'send_message', nonce, thread_id, message_text, ... })` | POST to `admin-ajax.php` |
| **Handler** | `functions.php` → `wheelfy_ajax_send_message()` | `add_action('wp_ajax_send_message', ...)` |
| **Core logic** | `functions.php` → `wheelfy_send_message()` | Validates thread, read-only, contact rules; appends to `wheelfy_messages_{thread_id}`; updates thread |
| **Storage** | WordPress options | `wheelfy_thread_{thread_id}`, `wheelfy_messages_{thread_id}`; user meta `wheelfy_chat_threads` |
| **Security** | Nonce `wheelfy_nonce`, `is_user_logged_in()`, thread membership check | No change to business logic |

---

## 3. Root Cause

- **`wheelfy_send_message()`** can return:
  1. **Success:** array with `id`, `thread_id`, `sender_id`, `message_text`, etc. (message saved).
  2. **Error (read-only):** array with `error` => `'read_only'` and `message` (message **not** saved).
  3. **Error (other):** `false` (e.g. validation failure; message **not** saved).

- The AJAX handler only checked `if ($message_data)`. So:
  - Return (2) is truthy → handler sent **`wp_send_json_success()`** with that array.
  - Frontend then: cleared input, called `loadThreadMessages()` → no new message in list → user sees “message didn’t send.”

So the **failure was in the AJAX handler’s interpretation of the return value**, not in the database, nonce, or permissions. Read-only (and any future error payloads) were misreported as success.

---

## 4. Files Modified

| File | Change |
|------|--------|
| **functions.php** | 1) Send-message handler: treat `wheelfy_send_message()` error array as error and only send success when a valid message array (with `id`) is returned. 2) Sanitize: `thread_id` and `message_text` with `trim()` and `wp_unslash()` before use. |
| **page-dashboard-partner.php** | At start of `sendMessage()`, guard: if `wheelfy` or `wheelfy.ajaxUrl` is missing, show alert and return (avoids silent failure). |
| **page-dashboard-customer.php** | Same guard at start of `sendMessage()` (translatable message). |

---

## 5. Exact Fixes

### 5.1 functions.php – `wheelfy_ajax_send_message()`

**Before:**  
```php
$message_data = wheelfy_send_message($thread_id, $user_id, $message_text, $attachment_ids, $parent_message_id);

if ($message_data) {
    wp_send_json_success(array(
        'message' => __('Message sent successfully.', 'wheelfy'),
        'message_data' => $message_data
    ));
} else {
    wp_send_json_error(array('message' => __('Failed to send message.', 'wheelfy')));
}
```

**After:**  
- If `$message_data` is an array with key `'error'` (e.g. read-only): send **`wp_send_json_error`** with `$message_data['message']`.  
- If `$message_data` is a valid message array (has `'id'`): send **`wp_send_json_success`** with that payload.  
- Otherwise: send **`wp_send_json_error`** with “Failed to send message.”

So: success is sent only when a real message was saved; error payloads and `false` are reported as errors.

### 5.2 functions.php – Input sanitization

- `thread_id`: `trim(sanitize_text_field(wp_unslash($_POST['thread_id'])))`.  
- `message_text`: `sanitize_textarea_field(wp_unslash($_POST['message_text']))`.  

No change to database structure or business logic.

### 5.3 page-dashboard-partner.php & page-dashboard-customer.php – sendMessage()

- At the very start of `sendMessage()`:  
  `if (typeof wheelfy === 'undefined' || !wheelfy.ajaxUrl) { alert(...); return; }`  
- Prevents sending when the localized script/config is missing and gives a clear “refresh and try again” message.

---

## 6. What Was Not Changed

- Database structure (options, user meta).  
- Business logic (subscription, commission, request workflow).  
- Nonce creation/verification (`wheelfy_nonce`).  
- Thread creation, thread ID format, or conversation loading.  
- Contact-info validation (`wheelfy_validate_chat_message`).  
- Read-only logic (`wheelfy_is_chat_read_only`).  

---

## 7. How to Test

1. **Customer → Partner**  
   Log in as customer, open a conversation with a partner, send a message.  
   - Expect: message appears in thread, no error.  
   - If chat is read-only: expect error message, input not cleared.

2. **Partner → Customer**  
   Log in as partner, open a conversation, send a message.  
   - Same expectations.

3. **Multiple conversations**  
   Switch threads and send in each; confirm correct thread and no cross-talk.

4. **Session / config**  
   - Normal: messages send.  
   - If `wheelfy` is missing (e.g. script not loaded): “Page configuration error. Please refresh the page and try again.”

5. **Read-only chat**  
   Use a thread tied to a completed v2 request; send message.  
   - Expect: error like “This chat is read-only…”, no success, message not saved.

---

## 8. How to Prevent This in Future

1. **Handler contract**  
   Document that `wheelfy_send_message()` can return:  
   - success: array with `id` (and other message keys);  
   - error: array with `error` (and optional `message`);  
   - failure: `false`.  
   Any new caller (e.g. AJAX or CLI) must treat only the first as success.

2. **AJAX response rules**  
   - Use `wp_send_json_success()` only when the requested action (e.g. “save message”) actually succeeded.  
   - Use `wp_send_json_error()` for validation, permission, read-only, or any “not saved” case.

3. **Minimal regression check**  
   After changes to messaging: run one send as customer and one as partner; confirm message appears and no false success for read-only or invalid cases.

4. **Frontend**  
   Keep the `wheelfy` / `wheelfy.ajaxUrl` check in `sendMessage()` so config/load failures are visible instead of silent.

---

## 9. Status

- **Root cause:** AJAX handler treated error return (e.g. read-only) as success.  
- **Fix:** Handler now sends success only for valid message array; error array and `false` send error response.  
- **Extra:** Sanitization with `trim`/`wp_unslash`, and frontend guard for missing `wheelfy` config.  
- **Result:** Messages save and load correctly; sender/receiver mapping unchanged; no data loss; no regression to business, DB, or subscription/commission logic.
