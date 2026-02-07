<?php
/**
 * Template Name: Register
 * 
 * @package Wheelfy
 */

$user_type = isset($_GET['type']) && $_GET['type'] === 'partner' ? 'partner' : 'customer';
$error = isset($_GET['error']) ? $_GET['error'] : '';
$redirect_to = isset($_GET['redirect_to']) ? esc_url(urldecode($_GET['redirect_to'])) : '';

// Privacy Policy URL: WordPress setting first, then page with template-privacy.php, else fallback slug.
$privacy_url = get_privacy_policy_url();
if (empty($privacy_url)) {
    $privacy_pages = get_posts(array('post_type' => 'page', 'posts_per_page' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'template-privacy.php', 'post_status' => 'publish'));
    $privacy_url = $privacy_pages ? get_permalink($privacy_pages[0]) : home_url('/privacy-policy');
}
// Terms of Use URL: page with template-terms.php, else fallback slug.
$terms_pages = get_posts(array('post_type' => 'page', 'posts_per_page' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'template-terms.php', 'post_status' => 'publish'));
$terms_url = $terms_pages ? get_permalink($terms_pages[0]) : home_url('/terms-of-use');

get_header();
?>

<div class="container mx-auto px-4 lg:px-8 py-24">
    <div class="max-w-md mx-auto">
        <div class="bg-card rounded-3xl p-8 border border-border">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-foreground mb-2" style="font-size: 45px !important;">
                    <?php _e('Fiók létrehozása', 'wheelfy'); ?>
                </h1>
                <p class="text-muted-foreground">
                    <?php _e('Csatlakozzon platformunkhoz és takarítson meg az autószerviz szolgáltatásokon', 'wheelfy'); ?>
                </p>
            </div>

            <!-- Customer / Partner tab switcher (UI only – syncs with existing user_type radios) -->
            <div class="wheelfy-role-tabs mb-6" role="tablist" aria-label="<?php esc_attr_e('Fiók típusa', 'wheelfy'); ?>">
                <button type="button" role="tab" class="wheelfy-role-tab <?php echo $user_type === 'customer' ? 'wheelfy-role-tab--active' : ''; ?>" data-role="customer" aria-selected="<?php echo $user_type === 'customer' ? 'true' : 'false'; ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span><?php _e('Ügyfél', 'wheelfy'); ?></span>
                </button>
                <button type="button" role="tab" class="wheelfy-role-tab <?php echo $user_type === 'partner' ? 'wheelfy-role-tab--active' : ''; ?>" data-role="partner" aria-selected="<?php echo $user_type === 'partner' ? 'true' : 'false'; ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span><?php _e('Partner', 'wheelfy'); ?></span>
                </button>
            </div>

            <?php if ($redirect_to) : ?>
                <div class="mb-6 p-4 bg-primary/10 border border-primary/20 rounded-lg">
                    <p class="text-primary text-sm flex items-center gap-2">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?php _e('Kérjük, hozzon létre egy fiókot vagy jelentkezzen be az űrlap folytatásához.', 'wheelfy'); ?></span>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($error) : ?>
                <div class="mb-6 p-4 bg-destructive/10 border border-destructive/20 rounded-lg">
                    <p class="text-destructive text-sm">
                        <?php
                        switch ($error) {
                            case 'password_mismatch':
                                echo __('A jelszavak nem egyeznek. Kérjük, próbálja újra.', 'wheelfy');
                                break;
                            case 'weak_password':
                                echo __('A jelszónak legalább 6 karakter hosszúnak kell lennie.', 'wheelfy');
                                break;
                            case 'username_exists':
                            case 'existing_user_login':
                                echo __('Ez a felhasználónév már regisztrálva van.', 'wheelfy');
                                break;
                            case 'email_exists':
                            case 'existing_user_email':
                                echo __('Ez az email cím már regisztrálva van.', 'wheelfy');
                                break;
                            case 'empty_fields':
                                echo __('Kérjük, töltsön ki minden kötelező mezőt.', 'wheelfy');
                                break;
                            case 'invalid_email':
                                echo __('Kérjük, adjon meg egy érvényes email címet.', 'wheelfy');
                                break;
                            case 'business_required':
                                echo __('Kérjük, adja meg cége nevét.', 'wheelfy');
                                break;
                            case 'tax_id_required':
                                echo __('Kérjük, adja meg adószámát / cégjegyzékszámát.', 'wheelfy');
                                break;
                            case 'phone_required':
                                echo __('Kérjük, adja meg telefonszámát.', 'wheelfy');
                                break;
                            case 'partner_type_required':
                                echo __('Kérjük, válassza ki partnertípusát (Javítóműhely vagy Autókereskedés).', 'wheelfy');
                                break;
                            case 'terms_required':
                                echo __('Kérjük, fogadja el a Felhasználási feltételeket és az Adatvédelmi irányelveket.', 'wheelfy');
                                break;
                            default:
                                echo __('A regisztráció sikertelen. Kérjük, próbálja újra.', 'wheelfy');
                        }
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( home_url( '/register' ) ); ?>" style="display: flex; flex-direction: column; gap: 2rem;">
                <?php wp_nonce_field('wheelfy_register', 'wheelfy_register_nonce'); ?>
                <?php if ($redirect_to) : ?>
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url($redirect_to); ?>">
                <?php endif; ?>
                
                <div>
                    <label for="user_email" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Email cím', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="email" 
                        id="user_email" 
                        name="user_email" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Adja meg email címét', 'wheelfy'); ?>"
                    >
                </div>

                <div>
                    <label for="user_login" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Felhasználónév', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="text" 
                        id="user_login" 
                        name="user_login" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Válasszon egy felhasználónevet', 'wheelfy'); ?>"
                    >
                </div>

                <div>
                    <label for="user_location" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Helyszín', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="text" 
                        id="user_location" 
                        name="user_location" 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Város, kerület (pl. Budapest, Magyarország)', 'wheelfy'); ?>"
                    >
                    <input type="hidden" id="user_location_lat" name="user_location_lat" value="">
                    <input type="hidden" id="user_location_lng" name="user_location_lng" value="">
                    <p class="mt-2 text-xs text-muted-foreground">
                        <?php _e('Ez segít a közeli partnerek megjelenítésében a „Közelemben” funkció használatakor.', 'wheelfy'); ?>
                    </p>
                </div>

                <!-- Account type: kept for form submit; UI is the tab switcher above -->
                <div class="wheelfy-role-tabs-radios-hidden" aria-hidden="true">
                    <span class="block text-sm font-medium text-foreground mb-2"><?php _e('Fiók típusa', 'wheelfy'); ?></span>
                    <div class="flex flex-col gap-2">
                        <label class="flex items-center gap-2 text-sm text-foreground">
                            <input type="radio" name="user_type" value="customer" class="w-4 h-4 rounded border-border bg-secondary text-primary focus:ring-primary flex-shrink-0" <?php checked( $user_type, 'customer' ); ?>>
                            <span><?php _e('Ügyfél vagyok', 'wheelfy'); ?></span>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-foreground">
                            <input type="radio" name="user_type" value="partner" class="w-4 h-4 rounded border-border bg-secondary text-primary focus:ring-primary flex-shrink-0" <?php checked( $user_type, 'partner' ); ?>>
                            <span><?php _e('Partner vagyok (garázs, szerviz, kereskedő)', 'wheelfy'); ?></span>
                        </label>
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground"><?php _e('Az ügyfelek összehasonlítják az árakat és szolgáltatásokat foglalnak. A partnerek listázzák szolgáltatásaikat és megkereséseket kapnak.', 'wheelfy'); ?></p>
                </div>

                <div>
                    <label for="user_pass" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Jelszó', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="password" 
                        id="user_pass" 
                        name="user_pass" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Hozzon létre egy jelszót', 'wheelfy'); ?>"
                    >
                </div>

                <div>
                    <label for="confirm_pass" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Jelszó megerősítése', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="password" 
                        id="confirm_pass" 
                        name="confirm_pass" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Erősítse meg jelszavát', 'wheelfy'); ?>"
                    >
                </div>

                <div id="partner-fields" class="<?php echo $user_type === 'partner' ? '' : 'hidden'; ?>">
                    <div class="mt-2">
                        <label class="block text-sm font-medium text-foreground mb-2">
                            <?php _e('Partner típusa', 'wheelfy'); ?> <span class="text-destructive">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 p-4 rounded-lg bg-secondary border border-border cursor-pointer transition-all hover:border-primary/50 hover:bg-secondary/80">
                                <input 
                                    type="radio" 
                                    name="partner_type" 
                                    value="repair_shop" 
                                    class="w-4 h-4 text-primary focus:ring-primary border-border bg-secondary"
                                    required
                                >
                                <span class="text-sm font-medium text-foreground"><?php _e('Javítóműhely', 'wheelfy'); ?></span>
                            </label>
                            <label class="flex items-center gap-3 p-4 rounded-lg bg-secondary border border-border cursor-pointer transition-all hover:border-primary/50 hover:bg-secondary/80">
                                <input 
                                    type="radio" 
                                    name="partner_type" 
                                    value="car_dealership" 
                                    class="w-4 h-4 text-primary focus:ring-primary border-border bg-secondary"
                                    required
                                >
                                <span class="text-sm font-medium text-foreground"><?php _e('Autókereskedés', 'wheelfy'); ?></span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-2">
                        <label for="business_name" class="block text-sm font-medium text-foreground mb-2">
                            <?php _e('Cégnév', 'wheelfy'); ?>
                        </label>
                        <input 
                            type="text" 
                            id="business_name" 
                            name="business_name" 
                            class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                            placeholder="<?php esc_attr_e('Adja meg cége nevét', 'wheelfy'); ?>"
                        >
                    </div>

                    <div class="mt-2">
                        <label for="company_tax_id" class="block text-sm font-medium text-foreground mb-2">
                            <?php _e('Adószám / Cégjegyzékszám', 'wheelfy'); ?>
                        </label>
                        <input 
                            type="text" 
                            id="company_tax_id" 
                            name="company_tax_id" 
                            class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                            placeholder="<?php esc_attr_e('Adja meg adószámát', 'wheelfy'); ?>"
                        >
                    </div>

                    <div class="mt-4">
                        <label for="phone_number" class="block text-sm font-medium text-foreground mb-2">
                            <?php _e('Telefonszám', 'wheelfy'); ?>
                        </label>
                        <input 
                            type="tel" 
                            id="phone_number" 
                            name="phone_number" 
                            class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                            placeholder="<?php esc_attr_e('Adja meg telefonszámát', 'wheelfy'); ?>"
                        >
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="terms_agree" value="1" required class="w-4 h-4 rounded border-border bg-secondary text-primary focus:ring-primary mt-1 flex-shrink-0">
                        <span class="text-sm text-muted-foreground">
                            <?php printf(
                                /* translators: 1: Terms of Service link, 2: Privacy Policy link */
                                __('Elfogadom a %1$s és az %2$s', 'wheelfy'),
                                '<a href="' . esc_url($terms_url) . '" class="text-primary hover:underline" target="_blank" rel="noopener">' . esc_html__('Felhasználási feltételek', 'wheelfy') . '</a>',
                                '<a href="' . esc_url($privacy_url) . '" class="text-primary hover:underline" target="_blank" rel="noopener">' . esc_html__('Adatvédelmi irányelvek', 'wheelfy') . '</a>'
                            ); ?>
                        </span>
                    </label>
                </div>

                <button type="submit" class="button button-hero w-full" id="register-submit-btn">
                    <span class="btn-text"><?php _e('Fiók létrehozása', 'wheelfy'); ?></span>
                    <span class="btn-loading hidden"><?php _e('Fiók létrehozása...', 'wheelfy'); ?></span>
                </button>
            </form>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                console.log('Registration form script loaded');
                const form = document.querySelector('form[method="post"]');
                const submitBtn = document.getElementById('register-submit-btn');
                const locationInput = document.getElementById('user_location');
                const locationLatInput = document.getElementById('user_location_lat');
                const locationLngInput = document.getElementById('user_location_lng');
                
                console.log('Form element:', form);
                console.log('Submit button:', submitBtn);
                const userTypeRadios = document.querySelectorAll('input[name="user_type"]');
                const partnerFields = document.getElementById('partner-fields');

                function getSelectedUserType() {
                    const selected = Array.from(userTypeRadios).find(radio => radio.checked);
                    return selected ? selected.value : 'customer';
                }

                function updateUserTypeUI() {
                    const isPartner = getSelectedUserType() === 'partner';
                    if (partnerFields) {
                        if (isPartner) {
                            partnerFields.classList.remove('hidden');
                            // Make partner fields required when visible
                            const businessInput = document.getElementById('business_name');
                            const phoneInput = document.getElementById('phone_number');
                            const taxInput = document.getElementById('company_tax_id');
                            if (businessInput) businessInput.required = true;
                            if (phoneInput) phoneInput.required = true;
                            if (taxInput) taxInput.required = true;
                        } else {
                            partnerFields.classList.add('hidden');
                            // Remove required when hidden
                            const businessInput = document.getElementById('business_name');
                            const phoneInput = document.getElementById('phone_number');
                            const taxInput = document.getElementById('company_tax_id');
                            if (businessInput) businessInput.required = false;
                            if (phoneInput) phoneInput.required = false;
                            if (taxInput) taxInput.required = false;
                        }
                    }
                }

                // Initialize UI based on default selection
                if (userTypeRadios.length) {
                    userTypeRadios.forEach(radio => {
                        radio.addEventListener('change', updateUserTypeUI);
                    });
                    updateUserTypeUI();
                }

                // Role tabs: sync with radios (UI only; form submission unchanged)
                var roleTabs = document.querySelectorAll('.wheelfy-role-tab');
                var roleTabList = document.querySelector('.wheelfy-role-tabs');
                if (roleTabList && roleTabs.length) {
                    roleTabs.forEach(function(tab) {
                        tab.addEventListener('click', function() {
                            var role = tab.getAttribute('data-role');
                            if (!role) return;
                            var radio = document.querySelector('input[name="user_type"][value="' + role + '"]');
                            if (radio) {
                                radio.checked = true;
                                updateUserTypeUI();
                            }
                            roleTabs.forEach(function(t) {
                                t.classList.remove('wheelfy-role-tab--active');
                                t.setAttribute('aria-selected', 'false');
                            });
                            tab.classList.add('wheelfy-role-tab--active');
                            tab.setAttribute('aria-selected', 'true');
                        });
                    });
                }
                
                if (form && submitBtn) {
                    const btnText = submitBtn.querySelector('.btn-text');
                    const btnLoading = submitBtn.querySelector('.btn-loading');
                    let isSubmitting = false;
                    
                    // Handle button click - do validation and submit manually
                    submitBtn.addEventListener('click', function(e) {
                        e.preventDefault(); // Always prevent default, we'll submit manually
                        console.log('Button clicked!');
                        
                        // Prevent double submission
                        if (isSubmitting) {
                            console.log('Already submitting, preventing duplicate submission');
                            return false;
                        }
                        
                        const email = document.getElementById('user_email').value.trim();
                        const username = document.getElementById('user_login').value.trim();
                        const locText = locationInput ? locationInput.value.trim() : '';
                        const password = document.getElementById('user_pass').value;
                        const confirmPass = document.getElementById('confirm_pass').value;
                        const terms = document.querySelector('input[name="terms_agree"]')?.checked;
                        const userType = getSelectedUserType();
                        const isPartner = userType === 'partner';
                        
                        console.log('Form data:', { email, username, userType, locText, hasPassword: !!password, hasConfirmPass: !!confirmPass, terms });
                        
                        // Client-side validation
                        let hasError = false;
                        let errorMessage = '';
                        
                        if (!email || !username || !password || !confirmPass) {
                            hasError = true;
                            errorMessage = '<?php _e('Kérjük, töltsön ki minden kötelező mezőt.', 'wheelfy'); ?>';
                            console.log('Validation error: Empty fields');
                        } else if (password !== confirmPass) {
                            hasError = true;
                            errorMessage = '<?php _e('A jelszavak nem egyeznek.', 'wheelfy'); ?>';
                            console.log('Validation error: Passwords do not match');
                        } else if (password.length < 6) {
                            hasError = true;
                            errorMessage = '<?php _e('A jelszónak legalább 6 karakter hosszúnak kell lennie.', 'wheelfy'); ?>';
                            console.log('Validation error: Password too short');
                        } else if (!terms) {
                            hasError = true;
                            errorMessage = '<?php _e('Kérjük, fogadja el a Felhasználási feltételeket és az Adatvédelmi irányelveket.', 'wheelfy'); ?>';
                            console.log('Validation error: Terms not agreed');
                        } else if (isPartner) {
                            const businessInput = document.getElementById('business_name');
                            const phoneInput = document.getElementById('phone_number');
                            const business = businessInput ? businessInput.value.trim() : '';
                            const phone = phoneInput ? phoneInput.value.trim() : '';
                            if (!business || !phone) {
                                hasError = true;
                                errorMessage = '<?php _e('Kérjük, adja meg cége nevét és telefonszámát.', 'wheelfy'); ?>';
                                console.log('Validation error: Partner fields missing');
                            }
                        }
                        
                        if (hasError) {
                            console.log('Validation failed:', errorMessage);
                            alert(errorMessage);
                            return false;
                        }
                        
                        console.log('Validation passed! Submitting form...');
                        
                        // Mark as submitting to prevent double submission
                        isSubmitting = true;
                        
                        // Update button to show loading state
                        if (btnText && btnLoading) {
                            btnText.classList.add('hidden');
                            btnLoading.classList.remove('hidden');
                            submitBtn.style.opacity = '0.7';
                            submitBtn.style.cursor = 'not-allowed';
                        }
                        
                        console.log('Form is submitting to:', form.action);
                        console.log('Form method:', form.method);
                        
                        // Manually submit the form
                        form.submit();
                    });
                    
                    // Also handle form submit event (in case form is submitted another way)
                    form.addEventListener('submit', function(e) {
                        console.log('=== FORM SUBMIT EVENT TRIGGERED ===');
                        // Allow form to submit - validation already done in button click
                    });
                    
                    // Make sure form can submit - check if there are any issues
                    console.log('Form submit listener attached successfully');
                } else {
                    console.error('Form or submit button not found!', { form, submitBtn });
                }

                // Lightweight toast + geolocation permission helper (no external libs)
                (function initWheelfyToastOnce() {
                    if (window.wheelfyToast) return;

                    function ensureToastStyles() {
                        if (document.getElementById('wheelfy-toast-styles')) return;
                        const style = document.createElement('style');
                        style.id = 'wheelfy-toast-styles';
                        style.textContent = `
                            #wheelfy-toast-container{position:fixed;top:16px;right:16px;z-index:99999;display:flex;flex-direction:column;gap:10px;max-width:min(420px,calc(100vw - 32px))}
                            .wheelfy-toast{background:#111827;color:#fff;border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:12px 12px;box-shadow:0 14px 35px rgba(0,0,0,.35)}
                            .wheelfy-toast--info{background:#0b2a3a}
                            .wheelfy-toast--warn{background:#3a2a0b}
                            .wheelfy-toast--error{background:#3a0b0b}
                            .wheelfy-toast__row{display:flex;gap:10px;align-items:flex-start}
                            .wheelfy-toast__msg{white-space:pre-line;font-size:13px;line-height:1.35;flex:1}
                            .wheelfy-toast__actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
                            .wheelfy-toast__btn{appearance:none;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#fff;border-radius:10px;padding:7px 10px;font-size:12px;cursor:pointer}
                            .wheelfy-toast__btn:hover{background:rgba(255,255,255,.14)}
                            .wheelfy-toast__close{appearance:none;border:none;background:transparent;color:rgba(255,255,255,.8);font-size:18px;line-height:1;cursor:pointer;margin-left:4px}
                        `;
                        document.head.appendChild(style);
                    }

                    window.wheelfyToast = function wheelfyToast(message, opts = {}) {
                        ensureToastStyles();
                        let container = document.getElementById('wheelfy-toast-container');
                        if (!container) {
                            container = document.createElement('div');
                            container.id = 'wheelfy-toast-container';
                            document.body.appendChild(container);
                        }

                        const type = opts.type || 'info'; // info|warning|error
                        const duration = typeof opts.duration === 'number' ? opts.duration : 6500;
                        const actions = Array.isArray(opts.actions) ? opts.actions : [];

                        const toast = document.createElement('div');
                        toast.className = `wheelfy-toast wheelfy-toast--${type === 'warning' ? 'warn' : type}`;

                        const row = document.createElement('div');
                        row.className = 'wheelfy-toast__row';

                        const msg = document.createElement('div');
                        msg.className = 'wheelfy-toast__msg';
                        msg.textContent = String(message || '');

                        const closeBtn = document.createElement('button');
                        closeBtn.className = 'wheelfy-toast__close';
                        closeBtn.type = 'button';
                        closeBtn.setAttribute('aria-label', 'Close');
                        closeBtn.textContent = '×';
                        closeBtn.addEventListener('click', () => toast.remove());

                        row.appendChild(msg);
                        row.appendChild(closeBtn);
                        toast.appendChild(row);

                        if (actions.length) {
                            const actionsEl = document.createElement('div');
                            actionsEl.className = 'wheelfy-toast__actions';
                            actions.forEach(a => {
                                const b = document.createElement('button');
                                b.className = 'wheelfy-toast__btn';
                                b.type = 'button';
                                b.textContent = a && a.label ? String(a.label) : 'Action';
                                b.addEventListener('click', () => {
                                    try { a && typeof a.onClick === 'function' && a.onClick(); } catch (e) {}
                                });
                                actionsEl.appendChild(b);
                            });
                            toast.appendChild(actionsEl);
                        }

                        container.appendChild(toast);

                        if (duration > 0) {
                            window.setTimeout(() => {
                                if (toast && toast.parentNode) toast.remove();
                            }, duration);
                        }
                    };
                })();

                function wheelfyEnsurePlaceAutocompleteStyles() {
                    if (document.getElementById('wheelfy-place-autocomplete-styles')) return;
                    const style = document.createElement('style');
                    style.id = 'wheelfy-place-autocomplete-styles';
                    style.textContent = `
                        gmp-place-autocomplete{display:block; width:100%}
                        gmp-place-autocomplete::part(prediction-list){z-index:999999 !important}
                    `;
                    document.head.appendChild(style);
                }

                function wheelfyEnsureGooglePlacesLoaded(cb) {
                    // Ensure base Maps JS is loaded, then we can importLibrary('places')
                    if (window.google && google.maps && typeof google.maps.importLibrary === 'function') {
                        wheelfyEnsurePlaceAutocompleteStyles();
                        cb();
                        return;
                    }

                    if (!window.wheelfy || !wheelfy.googleMapsKey) {
                        const msg = '<?php _e('A Google Maps API kulcs nincs konfigurálva. Kérjük, állítsa be az Adminisztráció → Téma beállítások → Google Maps API kulcs menüpontban.', 'wheelfy'); ?>';
                        if (window.wheelfyToast) window.wheelfyToast(msg, { type: 'error', duration: 9000 });
                        else alert(msg);
                        return;
                    }

                    wheelfyEnsurePlaceAutocompleteStyles();

                    const existing = document.getElementById('wheelfy-google-maps-js');
                    if (existing) {
                        existing.addEventListener('load', () => cb());
                        return;
                    }

                    const s = document.createElement('script');
                    s.id = 'wheelfy-google-maps-js';
                    s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(wheelfy.googleMapsKey)}&v=weekly&loading=async`;
                    s.async = true;
                    s.defer = true;
                    s.onload = () => cb();
                    s.onerror = () => {
                        const msg = '<?php _e('Nem sikerült betölteni a Google Mapset. Kérjük, ellenőrizze az API kulcsot, a számlázást és az API korlátozásait.', 'wheelfy'); ?>';
                        if (window.wheelfyToast) window.wheelfyToast(msg, { type: 'error', duration: 10000 });
                        else alert(msg);
                    };
                    document.head.appendChild(s);
                }

                function wheelfyBindLocationAutocomplete(inputEl, latEl, lngEl) {
                    if (!inputEl || inputEl._wheelfyPlacesBound) return;
                    inputEl._wheelfyPlacesBound = true;

                    const init = async () => {
                        if (inputEl._wheelfyPlacesWidget) return;
                        if (!window.google || !google.maps || typeof google.maps.importLibrary !== 'function') return;

                        try {
                            const { PlaceAutocompleteElement } = await google.maps.importLibrary('places');
                            if (!PlaceAutocompleteElement) return;

                            const widget = new PlaceAutocompleteElement({});
                            widget.placeholder = inputEl.placeholder || '<?php _e('Helyszín keresése', 'wheelfy'); ?>';
                            widget.value = inputEl.value || '';

                            // Style widget to roughly match the existing input
                            const cs = window.getComputedStyle(inputEl);
                            widget.style.flex = '1 1 0%';
                            widget.style.backgroundColor = cs.backgroundColor;
                            widget.style.border = cs.border;
                            widget.style.borderRadius = cs.borderRadius;
                            widget.style.color = cs.color;
                            widget.style.fontFamily = cs.fontFamily;
                            widget.style.fontSize = cs.fontSize;
                            widget.style.lineHeight = cs.lineHeight;
                            widget.style.padding = cs.padding;
                            widget.style.boxSizing = 'border-box';

                            // Keep original input for form submit (backend expects it)
                            inputEl.type = 'hidden';
                            inputEl.setAttribute('aria-hidden', 'true');
                            inputEl.parentNode.insertBefore(widget, inputEl);
                            inputEl._wheelfyPlacesWidget = widget;

                            widget.addEventListener('gmp-error', () => {
                                const msg = 'Google Places request was denied. Enable "Places API (New)" and check API key restrictions/billing.';
                                if (window.wheelfyToast) window.wheelfyToast(msg, { type: 'error', duration: 10000 });
                            });

                            // Sync typed value into hidden input
                            widget.addEventListener('input', () => {
                                inputEl.value = widget.value || '';
                            });

                            // On place selection, fetch fields and fill input + lat/lng
                            widget.addEventListener('gmp-select', async ({ placePrediction }) => {
                                try {
                                    const place = placePrediction.toPlace();
                                    await place.fetchFields({ fields: ['displayName', 'formattedAddress', 'location'] });
                                    const text = place.formattedAddress || place.displayName || widget.value;
                                    if (text) {
                                        widget.value = text;
                                        inputEl.value = text;
                                    }
                                    if (place.location) {
                                        if (latEl) latEl.value = String(place.location.lat());
                                        if (lngEl) lngEl.value = String(place.location.lng());
                                    }
                                } catch (e) {}
                            });
                        } catch (e) {
                            const msg = 'Failed to initialize location suggestions. Please make sure "Places API (New)" is enabled for this API key.';
                            if (window.wheelfyToast) window.wheelfyToast(msg, { type: 'error', duration: 10000 });
                        }
                    };

                    inputEl.addEventListener('focus', () => wheelfyEnsureGooglePlacesLoaded(init), { once: true });
                }

                // Location suggestions while typing (Google Places Autocomplete)
                wheelfyBindLocationAutocomplete(locationInput, locationLatInput, locationLngInput);
            });
            </script>

            <div class="mt-6 pt-6 border-t border-border text-center">
                <p class="text-sm text-muted-foreground">
                    <?php _e('Már van fiókja?', 'wheelfy'); ?> 
                    <a href="<?php echo esc_url($redirect_to ? add_query_arg('redirect_to', urlencode($redirect_to), home_url('/login')) : home_url('/login')); ?>" class="text-primary hover:underline font-medium">
                        <?php _e('Jelentkezzen be itt', 'wheelfy'); ?>
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
get_footer();

