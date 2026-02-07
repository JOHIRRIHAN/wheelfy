<?php
/**
 * Template Name: Login
 * 
 * @package Wheelfy
 */

get_header();

$login_type = isset($_GET['type']) && $_GET['type'] === 'partner' ? 'partner' : 'customer';
$login_error = isset($_GET['login']) && $_GET['login'] === 'failed';
$redirect_to = isset($_GET['redirect_to']) ? esc_url(urldecode($_GET['redirect_to'])) : '';
?>

<div class="container mx-auto px-4 lg:px-8 py-24">
    <div class="max-w-md mx-auto">
        <div class="bg-card rounded-3xl p-8 border border-border">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-foreground mb-2 hero-title" style="font-size: 45px !important;">
                    <?php _e('Bejelentkezés', 'wheelfy'); ?>
                </h1>
                <p class="text-muted-foreground">
                    <?php _e('Jelentkezzen be fiókjába a folytatáshoz', 'wheelfy'); ?>
                </p>
            </div>

            <!-- Customer / Partner tab switcher (UI only – updates hidden login_type) -->
            <div class="wheelfy-role-tabs mb-6" role="tablist" aria-label="<?php esc_attr_e('Fiók típusa', 'wheelfy'); ?>">
                <button type="button" role="tab" class="wheelfy-role-tab <?php echo $login_type === 'customer' ? 'wheelfy-role-tab--active' : ''; ?>" data-role="customer" aria-selected="<?php echo $login_type === 'customer' ? 'true' : 'false'; ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span><?php _e('Ügyfél', 'wheelfy'); ?></span>
                </button>
                <button type="button" role="tab" class="wheelfy-role-tab <?php echo $login_type === 'partner' ? 'wheelfy-role-tab--active' : ''; ?>" data-role="partner" aria-selected="<?php echo $login_type === 'partner' ? 'true' : 'false'; ?>">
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
                        <span><?php _e('Kérjük, jelentkezzen be az űrlap folytatásához.', 'wheelfy'); ?></span>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($login_error) : ?>
                <div class="mb-6 p-4 bg-destructive/10 border border-destructive/20 rounded-lg">
                    <p class="text-destructive text-sm"><?php _e('Érvénytelen felhasználónév vagy jelszó. Kérjük, próbálja újra.', 'wheelfy'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="" id="loginform" style="display: flex; flex-direction: column; gap: 2rem;">
                <?php wp_nonce_field('wheelfy_login', 'wheelfy_login_nonce'); ?>
                <div>
                    <label for="user_login" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Email vagy Felhasználónév', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="text" 
                        id="user_login" 
                        name="log" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Adja meg email címét vagy felhasználónevét', 'wheelfy'); ?>"
                        autocomplete="username"
                    >
                </div>

                <div>
                    <label for="user_pass" class="block text-sm font-medium text-foreground mb-2">
                        <?php _e('Jelszó', 'wheelfy'); ?>
                    </label>
                    <input 
                        type="password" 
                        id="user_pass" 
                        name="pwd" 
                        required 
                        class="w-full px-4 py-3 rounded-lg bg-secondary border border-border text-foreground focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                        placeholder="<?php esc_attr_e('Adja meg jelszavát', 'wheelfy'); ?>"
                        autocomplete="current-password"
                    >
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="rememberme" value="forever" class="w-4 h-4 rounded border-border bg-secondary text-primary focus:ring-primary">
                        <span class="text-sm text-muted-foreground"><?php _e('Emlékezz rám', 'wheelfy'); ?></span>
                    </label>
                    <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="text-sm text-primary hover:underline">
                        <?php _e('Elfelejtette a jelszavát?', 'wheelfy'); ?>
                    </a>
                </div>

                <button type="submit" class="button button-hero w-full" id="login-submit-btn">
                    <span class="btn-text"><?php _e('Bejelentkezés', 'wheelfy'); ?></span>
                    <span class="btn-loading hidden"><?php _e('Bejelentkezés...', 'wheelfy'); ?></span>
                </button>

                <input type="hidden" name="login_type" id="login_type_input" value="<?php echo esc_attr($login_type); ?>">
                <?php if ($redirect_to) : ?>
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url($redirect_to); ?>">
                <?php else : ?>
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url($login_type === 'partner' ? home_url('/partner-dashboard') : home_url('/customer-dashboard')); ?>">
                <?php endif; ?>
            </form>

            <div class="mt-6 pt-6 border-t border-border text-center">
                <p class="text-sm text-muted-foreground">
                    <?php _e('Nincs még fiókja?', 'wheelfy'); ?> 
                    <a href="<?php echo esc_url($redirect_to ? add_query_arg('redirect_to', urlencode($redirect_to), home_url('/register')) : home_url('/register')); ?>" class="text-primary hover:underline font-medium">
                        <?php _e('Regisztráljon itt', 'wheelfy'); ?>
                    </a>
                </p>
            </div>

            <p class="mt-4 text-center text-sm text-muted-foreground">
                <?php if ($login_type === 'customer') : ?>
                    <a href="<?php echo esc_url(home_url('/login?type=partner')); ?>" class="text-primary hover:underline"><?php _e('Ön partner? Jelentkezzen be itt', 'wheelfy'); ?></a>
                <?php else : ?>
                    <a href="<?php echo esc_url(home_url('/login')); ?>" class="text-primary hover:underline"><?php _e('Ügyfél bejelentkezés', 'wheelfy'); ?></a>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('loginform');
    const submitBtn = document.getElementById('login-submit-btn');
    var loginTypeInput = document.getElementById('login_type_input');
    var roleTabs = document.querySelectorAll('.wheelfy-role-tab');

    if (roleTabs.length && loginTypeInput) {
        roleTabs.forEach(function(tab) {
            tab.addEventListener('click', function() {
                var role = tab.getAttribute('data-role');
                if (!role) return;
                loginTypeInput.value = role;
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
        
        // Handle form submit event
        form.addEventListener('submit', function(e) {
            // Prevent double submission
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            
            // Basic validation
            const username = document.getElementById('user_login').value.trim();
            const password = document.getElementById('user_pass').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('<?php echo esc_js(__('Kérjük, töltsön ki minden kötelező mezőt.', 'wheelfy')); ?>');
                return false;
            }
            
            // Show loading state
            isSubmitting = true;
            if (btnText && btnLoading) {
                submitBtn.disabled = true;
                btnText.classList.add('hidden');
                btnLoading.classList.remove('hidden');
            }
            
            // Allow form to submit - DO NOT prevent default
            return true;
        });
    }
});
</script>

<?php
get_footer();

