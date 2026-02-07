<?php
/**
 * Wheelfy Subscription Management System
 * 
 * Complete database-driven subscription system with:
 * - Custom database tables for plans and subscriptions
 * - CRUD operations for subscription plans
 * - Partner subscription management
 * - Revenue and statistics calculations
 * - AJAX endpoints for admin and partner operations
 * 
 * @package Wheelfy
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ============================================================================
 * SECTION 1: DATABASE SCHEMA & TABLE CREATION
 * ============================================================================
 */

/**
 * Create custom database tables for subscription system
 * Called on theme activation
 */
function wheelfy_create_subscription_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Table 1: Subscription Plans
    $table_plans = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Check if table already exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_plans'") === $table_plans;
    
    if (!$table_exists) {
        $sql_plans = "CREATE TABLE $table_plans (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_slug varchar(100) NOT NULL,
            plan_name varchar(255) NOT NULL,
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            currency varchar(10) NOT NULL DEFAULT 'HUF',
            billing_cycle varchar(20) NOT NULL DEFAULT 'monthly',
            commission_rate decimal(5,2) NOT NULL DEFAULT 0.00,
            has_commission tinyint(1) NOT NULL DEFAULT 1,
            bidding_restriction varchar(50) NOT NULL DEFAULT 'none',
            bidding_restriction_label varchar(255) DEFAULT NULL,
            features longtext DEFAULT NULL,
            features_list longtext DEFAULT NULL,
            is_popular tinyint(1) NOT NULL DEFAULT 0,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            stripe_product_id varchar(100) DEFAULT NULL,
            stripe_price_id varchar(100) DEFAULT NULL,
            display_order int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY plan_slug (plan_slug),
            KEY is_active (is_active),
            KEY display_order (display_order)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_plans);
        
        // If dbDelta fails, try direct query
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_plans'") !== $table_plans) {
            $wpdb->query($sql_plans);
        }
    } else {
        // Table exists, check for new columns
        $row = $wpdb->get_row("SELECT * FROM $table_plans LIMIT 1");
        if (!isset($row->stripe_product_id)) {
            $wpdb->query("ALTER TABLE $table_plans ADD COLUMN stripe_product_id varchar(100) DEFAULT NULL AFTER is_active");
        }
        if (!isset($row->stripe_price_id)) {
            $wpdb->query("ALTER TABLE $table_plans ADD COLUMN stripe_price_id varchar(100) DEFAULT NULL AFTER stripe_product_id");
        }
    }
    
    // Table 2: Partner Subscriptions
    $table_subscriptions = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    $table_subs_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_subscriptions'") === $table_subscriptions;
    
    if (!$table_subs_exists) {
        $sql_subscriptions = "CREATE TABLE $table_subscriptions (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            plan_id bigint(20) UNSIGNED NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            start_date datetime DEFAULT NULL,
            end_date datetime DEFAULT NULL,
            next_payment_date datetime DEFAULT NULL,
            billing_cycle varchar(20) NOT NULL DEFAULT 'monthly',
            payment_amount decimal(10,2) NOT NULL DEFAULT 0.00,
            currency varchar(10) NOT NULL DEFAULT 'HUF',
            auto_renew tinyint(1) NOT NULL DEFAULT 1,
            stripe_subscription_id varchar(100) DEFAULT NULL,
            cancelled_at datetime DEFAULT NULL,
            cancellation_reason text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY plan_id (plan_id),
            KEY status (status),
            KEY start_date (start_date),
            KEY end_date (end_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_subscriptions);
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_subscriptions'") !== $table_subscriptions) {
            $wpdb->query($sql_subscriptions);
        }
    } else {
        // Table exists, check for new columns
        $row = $wpdb->get_row("SELECT * FROM $table_subscriptions LIMIT 1");
        if (!isset($row->stripe_subscription_id)) {
            $wpdb->query("ALTER TABLE $table_subscriptions ADD COLUMN stripe_subscription_id varchar(100) DEFAULT NULL AFTER auto_renew");
        }
    }
    
    // Table 3: Subscription Payments
    $table_payments = $wpdb->prefix . 'wheelfy_subscription_payments';
    $table_pay_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_payments'") === $table_payments;
    
    if (!$table_pay_exists) {
        $sql_payments = "CREATE TABLE $table_payments (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            subscription_id bigint(20) UNSIGNED NOT NULL,
            user_id bigint(20) UNSIGNED NOT NULL,
            plan_id bigint(20) UNSIGNED NOT NULL,
            amount decimal(10,2) NOT NULL,
            currency varchar(10) NOT NULL DEFAULT 'HUF',
            status varchar(20) NOT NULL DEFAULT 'pending',
            payment_method varchar(50) DEFAULT NULL,
            transaction_id varchar(255) DEFAULT NULL,
            invoice_number varchar(100) DEFAULT NULL,
            payment_date datetime DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY subscription_id (subscription_id),
            KEY user_id (user_id),
            KEY plan_id (plan_id),
            KEY status (status),
            KEY payment_date (payment_date),
            KEY transaction_id (transaction_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_payments);
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_payments'") !== $table_payments) {
            $wpdb->query($sql_payments);
        }
    }
    
    // Table 4: Audit Logs (STEP 5)
    $table_audit = $wpdb->prefix . 'wheelfy_audit_logs';
    $table_audit_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_audit'") === $table_audit;
    
    if (!$table_audit_exists) {
        $sql_audit = "CREATE TABLE $table_audit (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL,
            action varchar(100) NOT NULL,
            object_type varchar(50) NOT NULL,
            object_id varchar(100) NOT NULL,
            details longtext DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'success',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY action (action),
            KEY object_type (object_type),
            KEY object_id (object_id),
            KEY created_at (created_at),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_audit);
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_audit'") !== $table_audit) {
            $wpdb->query($sql_audit);
        }
    }
    
    // Store version for future migrations
    update_option('wheelfy_subscription_db_version', '1.0.1');
    
    // Insert default plans if none exist
    wheelfy_insert_default_plans();
}
add_action('after_switch_theme', 'wheelfy_create_subscription_tables');
add_action('admin_init', 'wheelfy_maybe_create_subscription_tables');

/**
 * Check and create tables if needed (for when theme is already active)
 */
function wheelfy_maybe_create_subscription_tables() {
    $db_version = get_option('wheelfy_subscription_db_version', '');
    if (empty($db_version) || version_compare($db_version, '1.0.0', '<')) {
        wheelfy_create_subscription_tables();
    }
}

/**
 * Insert default subscription plans
 */
function wheelfy_insert_default_plans() {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    if (!$table_exists) {
        return; // Table doesn't exist yet
    }
    
    // Check if plans already exist
    $existing = $wpdb->get_var("SELECT COUNT(*) FROM $table");
    if ($existing > 0) {
        return;
    }
    
    // Default plans
    $default_plans = array(
        array(
            'plan_slug' => 'basic',
            'plan_name' => 'Basic Plan',
            'price' => 0.00,
            'currency' => 'HUF',
            'billing_cycle' => 'monthly',
            'commission_rate' => 6.90,
            'has_commission' => 1,
            'bidding_restriction' => 'top3',
            'bidding_restriction_label' => 'First 3 bidders only',
            'features' => json_encode(array(
                'No monthly fee',
                '6.9% commission per completed service',
                'Submit bids only if within first 3 bidders'
            )),
            'features_list' => json_encode(array(
                array('text' => 'No monthly fee', 'icon' => 'check'),
                array('text' => '6.9% commission per completed service', 'icon' => 'check'),
                array('text' => 'Submit bids only if within first 3 bidders', 'icon' => 'check')
            )),
            'is_popular' => 0,
            'is_active' => 1,
            'display_order' => 1
        ),
        array(
            'plan_slug' => 'premium',
            'plan_name' => 'Premium Plan',
            'price' => 24900.00,
            'currency' => 'HUF',
            'billing_cycle' => 'monthly',
            'commission_rate' => 6.90,
            'has_commission' => 1,
            'bidding_restriction' => 'none',
            'bidding_restriction_label' => 'No top 3 restriction',
            'features' => json_encode(array(
                'Monthly fee of 24,900 HUF',
                '6.9% commission per service',
                'Submit bids freely as long as quote status is open',
                'No top 3 restriction'
            )),
            'features_list' => json_encode(array(
                array('text' => 'Monthly fee of 24,900 HUF', 'icon' => 'check'),
                array('text' => '6.9% commission per service', 'icon' => 'check'),
                array('text' => 'Submit bids freely as long as quote status is open', 'icon' => 'check'),
                array('text' => 'No top 3 restriction', 'icon' => 'check')
            )),
            'is_popular' => 1,
            'is_active' => 1,
            'display_order' => 2
        ),
        array(
            'plan_slug' => 'exclusive',
            'plan_name' => 'Exclusive Plan',
            'price' => 99900.00,
            'currency' => 'HUF',
            'billing_cycle' => 'monthly',
            'commission_rate' => 0.00,
            'has_commission' => 0,
            'bidding_restriction' => 'none',
            'bidding_restriction_label' => 'Unlimited offers with no bidding restrictions',
            'features' => json_encode(array(
                'Monthly fee of 99,900 HUF',
                'No per-service commission (6.9% included in subscription)',
                'Unlimited offers with no bidding restrictions',
                'All services included'
            )),
            'features_list' => json_encode(array(
                array('text' => 'Monthly fee of 99,900 HUF', 'icon' => 'check'),
                array('text' => 'No per-service commission (6.9% included in subscription)', 'icon' => 'check'),
                array('text' => 'Unlimited offers with no bidding restrictions', 'icon' => 'check'),
                array('text' => 'All services included', 'icon' => 'check')
            )),
            'is_popular' => 0,
            'is_active' => 1,
            'display_order' => 3
        )
    );
    
    foreach ($default_plans as $plan) {
        $wpdb->insert($table, $plan);
    }
}

/**
 * ============================================================================
 * SECTION 2: SUBSCRIPTION PLAN CRUD OPERATIONS
 * ============================================================================
 */

/**
 * Get all subscription plans
 * 
 * @param bool $active_only Get only active plans
 * @param string $order_by Order by column
 * @param string $order Order direction
 * @return array Array of plan objects
 */
function wheelfy_get_subscription_plans_db($active_only = false, $order_by = 'display_order', $order = 'ASC') {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    $where = '';
    if ($active_only) {
        $where = 'WHERE is_active = 1';
    }
    
    $order_by = sanitize_sql_orderby($order_by . ' ' . $order);
    if (!$order_by) {
        $order_by = 'display_order ASC';
    }
    
    $query = "SELECT * FROM $table $where ORDER BY $order_by";
    $plans = $wpdb->get_results($query);
    
    // Decode JSON fields
    foreach ($plans as &$plan) {
        $plan->features = json_decode($plan->features, true) ?: array();
        $plan->features_list = json_decode($plan->features_list, true) ?: array();
    }
    
    return $plans;
}

/**
 * Get a single subscription plan by ID
 * 
 * @param int $plan_id Plan ID
 * @return object|null Plan object or null
 */
function wheelfy_get_subscription_plan_by_id($plan_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $plan_id));
    
    if ($plan) {
        $plan->features = json_decode($plan->features, true) ?: array();
        $plan->features_list = json_decode($plan->features_list, true) ?: array();
    }
    
    return $plan;
}

/**
 * Get a single subscription plan by slug
 * 
 * @param string $plan_slug Plan slug
 * @return object|null Plan object or null
 */
function wheelfy_get_subscription_plan_by_slug($plan_slug) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    $plan = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE plan_slug = %s", $plan_slug));
    
    if ($plan) {
        $plan->features = json_decode($plan->features, true) ?: array();
        $plan->features_list = json_decode($plan->features_list, true) ?: array();
    }
    
    return $plan;
}

/**
 * Create a new subscription plan
 * 
 * @param array $data Plan data
 * @return int|WP_Error Plan ID on success, WP_Error on failure
 */
function wheelfy_create_subscription_plan($data) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Ensure table exists
    wheelfy_ensure_subscription_tables_exist();
    
    // Generate slug if not provided
    if (empty($data['plan_slug'])) {
        $data['plan_slug'] = sanitize_title($data['plan_name']);
    }
    
    // Ensure unique slug
    $original_slug = $data['plan_slug'];
    $counter = 1;
    while (wheelfy_get_subscription_plan_by_slug($data['plan_slug'])) {
        $data['plan_slug'] = $original_slug . '-' . $counter;
        $counter++;
    }
    
    // Prepare data
    $insert_data = array(
        'plan_slug' => sanitize_text_field($data['plan_slug']),
        'plan_name' => sanitize_text_field($data['plan_name']),
        'price' => floatval($data['price'] ?? 0),
        'currency' => sanitize_text_field($data['currency'] ?? 'HUF'),
        'billing_cycle' => sanitize_text_field($data['billing_cycle'] ?? 'monthly'),
        'commission_rate' => floatval($data['commission_rate'] ?? 0),
        'has_commission' => intval($data['has_commission'] ?? 1),
        'bidding_restriction' => sanitize_text_field($data['bidding_restriction'] ?? 'none'),
        'bidding_restriction_label' => sanitize_text_field($data['bidding_restriction_label'] ?? ''),
        'features' => is_array($data['features'] ?? null) ? json_encode($data['features']) : ($data['features'] ?? '[]'),
        'features_list' => is_array($data['features_list'] ?? null) ? json_encode($data['features_list']) : ($data['features_list'] ?? '[]'),
        'is_popular' => intval($data['is_popular'] ?? 0),
        'is_active' => intval($data['is_active'] ?? 1),
        'display_order' => intval($data['display_order'] ?? 0),
        'stripe_product_id' => sanitize_text_field($data['stripe_product_id'] ?? ''),
        'stripe_price_id' => sanitize_text_field($data['stripe_price_id'] ?? '')
    );
    
    // Define format for each field
    $format = array('%s', '%s', '%f', '%s', '%s', '%f', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s');
    
    $result = $wpdb->insert($table, $insert_data, $format);
    
    if ($result === false) {
        // Log error for debugging
        error_log('Wheelfy Subscription Plan Insert Error: ' . $wpdb->last_error);
        return new WP_Error('db_insert_error', $wpdb->last_error ?: __('Database insert failed.', 'wheelfy'));
    }
    
    if ($wpdb->insert_id) {
        do_action('wheelfy_subscription_plan_created', $wpdb->insert_id, $insert_data);
        return $wpdb->insert_id;
    }
    
    return new WP_Error('unknown_error', __('Failed to create plan - no insert ID returned.', 'wheelfy'));
}

/**
 * Ensure subscription tables exist
 */
function wheelfy_ensure_subscription_tables_exist() {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    
    if (!$table_exists) {
        wheelfy_create_subscription_tables();
    }
}

/**
 * Update a subscription plan
 * 
 * @param int $plan_id Plan ID
 * @param array $data Plan data
 * @return bool Success status
 */
function wheelfy_update_subscription_plan($plan_id, $data) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Get existing plan
    $existing_plan = wheelfy_get_subscription_plan_by_id($plan_id);
    if (!$existing_plan) {
        return false;
    }
    
    // Prepare update data
    $update_data = array();
    $format = array();
    
    if (isset($data['plan_name'])) {
        $update_data['plan_name'] = sanitize_text_field($data['plan_name']);
        $format[] = '%s';
    }
    
    if (isset($data['price'])) {
        $update_data['price'] = floatval($data['price']);
        $format[] = '%f';
    }
    
    if (isset($data['currency'])) {
        $update_data['currency'] = sanitize_text_field($data['currency']);
        $format[] = '%s';
    }
    
    if (isset($data['billing_cycle'])) {
        $update_data['billing_cycle'] = sanitize_text_field($data['billing_cycle']);
        $format[] = '%s';
    }
    
    if (isset($data['commission_rate'])) {
        $update_data['commission_rate'] = floatval($data['commission_rate']);
        $format[] = '%f';
    }
    
    if (isset($data['has_commission'])) {
        $update_data['has_commission'] = intval($data['has_commission']);
        $format[] = '%d';
    }
    
    if (isset($data['bidding_restriction'])) {
        $update_data['bidding_restriction'] = sanitize_text_field($data['bidding_restriction']);
        $format[] = '%s';
    }
    
    if (isset($data['bidding_restriction_label'])) {
        $update_data['bidding_restriction_label'] = sanitize_text_field($data['bidding_restriction_label']);
        $format[] = '%s';
    }
    
    if (isset($data['features'])) {
        $update_data['features'] = is_array($data['features']) ? json_encode($data['features']) : $data['features'];
        $format[] = '%s';
    }
    
    if (isset($data['features_list'])) {
        $update_data['features_list'] = is_array($data['features_list']) ? json_encode($data['features_list']) : $data['features_list'];
        $format[] = '%s';
    }
    
    if (isset($data['is_popular'])) {
        $update_data['is_popular'] = intval($data['is_popular']);
        $format[] = '%d';
    }
    
    if (isset($data['is_active'])) {
        $update_data['is_active'] = intval($data['is_active']);
        $format[] = '%d';
    }
    
    if (isset($data['display_order'])) {
        $update_data['display_order'] = intval($data['display_order']);
        $format[] = '%d';
    }
    
    if (isset($data['stripe_product_id'])) {
        $update_data['stripe_product_id'] = sanitize_text_field($data['stripe_product_id']);
        $format[] = '%s';
    }
    
    if (isset($data['stripe_price_id'])) {
        $update_data['stripe_price_id'] = sanitize_text_field($data['stripe_price_id']);
        $format[] = '%s';
    }
    
    if (empty($update_data)) {
        return true; // Nothing to update
    }
    
    $result = $wpdb->update($table, $update_data, array('id' => $plan_id), $format, array('%d'));
    
    if ($result !== false) {
        do_action('wheelfy_subscription_plan_updated', $plan_id, $update_data);
        return true;
    }
    
    return false;
}

/**
 * Delete a subscription plan
 * 
 * @param int $plan_id Plan ID
 * @return bool Success status
 */
function wheelfy_delete_subscription_plan($plan_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    // Check if any active subscriptions use this plan
    $active_subs = wheelfy_count_subscriptions_by_plan($plan_id, 'active');
    if ($active_subs > 0) {
        return new WP_Error('has_active_subscriptions', __('Cannot delete plan with active subscriptions.', 'wheelfy'));
    }
    
    $result = $wpdb->delete($table, array('id' => $plan_id), array('%d'));
    
    if ($result) {
        do_action('wheelfy_subscription_plan_deleted', $plan_id);
        return true;
    }
    
    return false;
}

/**
 * ============================================================================
 * SECTION 3: PARTNER SUBSCRIPTION MANAGEMENT
 * ============================================================================
 */

/**
 * Get partner's current active subscription.
 * Returns subscription if active, or if cancelled but still within access period (until end_date).
 *
 * @param int $user_id Partner user ID
 * @return object|null Subscription object or null
 */
function wheelfy_get_partner_subscription($user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    $now = current_time('mysql');
    
    // Active, or cancelled with end_date in the future (access until end of next month after cancel)
    $subscription = $wpdb->get_row($wpdb->prepare(
        "SELECT s.*, p.plan_name, p.plan_slug, p.price as plan_price, p.commission_rate, p.bidding_restriction 
         FROM $table s
         LEFT JOIN {$wpdb->prefix}wheelfy_subscription_plans p ON s.plan_id = p.id
         WHERE s.user_id = %d
         AND (s.status = 'active' OR (s.status = 'cancelled' AND s.end_date >= %s))
         ORDER BY s.start_date DESC
         LIMIT 1",
        $user_id,
        $now
    ));
    
    return $subscription;
}

/**
 * Get all subscriptions for a partner
 * 
 * @param int $user_id Partner user ID
 * @return array Array of subscription objects
 */
function wheelfy_get_partner_subscriptions($user_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    return $wpdb->get_results($wpdb->prepare(
        "SELECT s.*, p.plan_name, p.plan_slug, p.price as plan_price
         FROM $table s
         LEFT JOIN {$wpdb->prefix}wheelfy_subscription_plans p ON s.plan_id = p.id
         WHERE s.user_id = %d
         ORDER BY s.created_at DESC",
        $user_id
    ));
}

/**
 * Create a new subscription for partner
 * 
 * @param int $user_id Partner user ID
 * @param int $plan_id Plan ID
 * @param array $data Additional subscription data
 * @return int|false Subscription ID or false
 */
function wheelfy_create_partner_subscription($user_id, $plan_id, $data = array()) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    // Get plan details
    $plan = wheelfy_get_subscription_plan_by_id($plan_id);
    if (!$plan) {
        return false;
    }
    
    // Cancel any existing active subscription
    $existing = wheelfy_get_partner_subscription($user_id);
    if ($existing) {
        wheelfy_cancel_subscription($existing->id, 'Upgraded to new plan');
    }
    
    // Calculate dates
    $start_date = current_time('mysql');
    $billing_cycle = $data['billing_cycle'] ?? $plan->billing_cycle ?? 'monthly';
    $end_date = wheelfy_calculate_subscription_end_date($start_date, $billing_cycle);
    $next_payment_date = $end_date;
    
    $insert_data = array(
        'user_id' => intval($user_id),
        'plan_id' => intval($plan_id),
        'status' => 'active',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'next_payment_date' => $next_payment_date,
        'billing_cycle' => $billing_cycle,
        'payment_amount' => floatval($plan->price),
        'currency' => $plan->currency,
        'auto_renew' => intval($data['auto_renew'] ?? 1)
    );
    
    $result = $wpdb->insert($table, $insert_data);
    
    if ($result) {
        $subscription_id = $wpdb->insert_id;
        
        // Update user meta
        update_user_meta($user_id, 'subscription_plan', $plan->plan_slug);
        update_user_meta($user_id, 'subscription_plan_id', $plan_id);
        update_user_meta($user_id, 'subscription_status', 'active');
        update_user_meta($user_id, 'subscription_id', $subscription_id);
        
        do_action('wheelfy_subscription_created', $subscription_id, $user_id, $plan_id);
        
        return $subscription_id;
    }
    
    return false;
}

/**
 * Cancel a subscription.
 * Subscription remains active until the end of the next calendar month (cancellation policy).
 *
 * @param int $subscription_id Subscription ID
 * @param string $reason Cancellation reason
 * @return bool Success status
 */
function wheelfy_cancel_subscription($subscription_id, $reason = '') {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    $subscription = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $subscription_id));
    if (!$subscription) {
        return false;
    }
    
    // Effective end date: last day of next calendar month (e.g. cancel Feb 5 → active until March 31)
    $effective_end = wheelfy_cancellation_effective_end_date();
    
    $result = $wpdb->update(
        $table,
        array(
            'status' => 'cancelled',
            'cancelled_at' => current_time('mysql'),
            'end_date' => $effective_end,
            'cancellation_reason' => sanitize_text_field($reason),
            'auto_renew' => 0
        ),
        array('id' => $subscription_id),
        array('%s', '%s', '%s', '%s', '%d'),
        array('%d')
    );
    
    if ($result !== false) {
        // Update user meta (partner keeps access until end_date)
        update_user_meta($subscription->user_id, 'subscription_status', 'cancelled');
        
        do_action('wheelfy_subscription_cancelled', $subscription_id, $subscription->user_id);
        
        return true;
    }
    
    return false;
}

/**
 * Get effective end date when subscription is cancelled: last day of next calendar month.
 * E.g. cancel Feb 5 → returns March 31 end of day.
 *
 * @return string MySQL datetime (end of last day of next month)
 */
function wheelfy_cancellation_effective_end_date() {
    $now = new DateTime('now', wp_timezone());
    $now->modify('first day of next month');
    $now->modify('last day of this month');
    $now->setTime(23, 59, 59);
    return $now->format('Y-m-d H:i:s');
}

/**
 * Calculate subscription end date
 * 
 * @param string $start_date Start date
 * @param string $billing_cycle Billing cycle (monthly, yearly)
 * @return string End date
 */
function wheelfy_calculate_subscription_end_date($start_date, $billing_cycle = 'monthly') {
    $date = new DateTime($start_date);
    
    switch ($billing_cycle) {
        case 'yearly':
            $date->add(new DateInterval('P1Y'));
            break;
        case 'quarterly':
            $date->add(new DateInterval('P3M'));
            break;
        case 'monthly':
        default:
            $date->add(new DateInterval('P1M'));
            break;
    }
    
    return $date->format('Y-m-d H:i:s');
}

/**
 * ============================================================================
 * SECTION 4: PAYMENT MANAGEMENT
 * ============================================================================
 */

/**
 * Create a payment record
 * 
 * @param array $data Payment data
 * @return int|false Payment ID or false
 */
function wheelfy_create_subscription_payment($data) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_payments';
    
    $insert_data = array(
        'subscription_id' => intval($data['subscription_id']),
        'user_id' => intval($data['user_id']),
        'plan_id' => intval($data['plan_id']),
        'amount' => floatval($data['amount']),
        'currency' => sanitize_text_field($data['currency'] ?? 'HUF'),
        'status' => sanitize_text_field($data['status'] ?? 'pending'),
        'payment_method' => sanitize_text_field($data['payment_method'] ?? ''),
        'transaction_id' => sanitize_text_field($data['transaction_id'] ?? ''),
        'invoice_number' => wheelfy_generate_invoice_number(),
        'payment_date' => $data['payment_date'] ?? current_time('mysql'),
        'notes' => sanitize_textarea_field($data['notes'] ?? '')
    );
    
    $result = $wpdb->insert($table, $insert_data);
    
    if ($result) {
        do_action('wheelfy_payment_created', $wpdb->insert_id, $insert_data);
        return $wpdb->insert_id;
    }
    
    return false;
}

/**
 * Generate invoice number
 * 
 * @return string Invoice number
 */
function wheelfy_generate_invoice_number() {
    $prefix = 'INV';
    $year = date('Y');
    $month = date('m');
    
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_payments';
    
    $last_invoice = $wpdb->get_var("SELECT invoice_number FROM $table ORDER BY id DESC LIMIT 1");
    
    if ($last_invoice && preg_match('/INV-(\d{4})-(\d+)/', $last_invoice, $matches)) {
        $last_year = $matches[1];
        $last_number = intval($matches[2]);
        
        if ($last_year == $year) {
            $number = $last_number + 1;
        } else {
            $number = 1;
        }
    } else {
        $number = 1;
    }
    
    return sprintf('%s-%s-%04d', $prefix, $year, $number);
}

/**
 * Get all payments for admin view
 * 
 * @param array $args Query arguments
 * @return array Array of payment objects
 */
function wheelfy_get_subscription_payments($args = array()) {
    global $wpdb;
    // Query from actual payment transactions table
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    $plans_table = $wpdb->prefix . 'wheelfy_subscription_plans';
    
    $defaults = array(
        'status' => '',
        'user_id' => 0,
        'plan_id' => 0,
        'date_from' => '',
        'date_to' => '',
        'limit' => 50,
        'offset' => 0,
        'orderby' => 'created_at',
        'order' => 'DESC'
    );
    
    $args = wp_parse_args($args, $defaults);
    
    $where_clauses = array('1=1');
    $values = array();
    
    if (!empty($args['status'])) {
        $where_clauses[] = 'pt.status = %s';
        $values[] = $args['status'];
    }
    
    if ($args['user_id'] > 0) {
        $where_clauses[] = 'pt.user_id = %d';
        $values[] = $args['user_id'];
    }
    
    if ($args['plan_id'] > 0) {
        $where_clauses[] = 'pt.plan_id = %d';
        $values[] = $args['plan_id'];
    }
    
    if (!empty($args['date_from'])) {
        $where_clauses[] = 'pt.created_at >= %s';
        $values[] = $args['date_from'];
    }
    
    if (!empty($args['date_to'])) {
        $where_clauses[] = 'pt.created_at <= %s';
        $values[] = $args['date_to'];
    }
    
    $where_sql = implode(' AND ', $where_clauses);
    $order_sql = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']) ?: 'pt.created_at DESC';
    
    $query = "SELECT pt.*, u.display_name as partner_name, u.user_email as partner_email, pl.plan_name,
                     pt.amount as payment_amount, pt.created_at as payment_date, pt.gateway as payment_method
              FROM $table pt
              LEFT JOIN {$wpdb->users} u ON pt.user_id = u.ID
              LEFT JOIN $plans_table pl ON pt.plan_id = pl.id
              WHERE $where_sql
              ORDER BY $order_sql
              LIMIT %d OFFSET %d";
    
    $values[] = $args['limit'];
    $values[] = $args['offset'];
    
    if (!empty($values)) {
        $query = $wpdb->prepare($query, ...$values);
    }
    
    return $wpdb->get_results($query);
}

/**
 * Get a single payment by ID (for invoice generation / view)
 *
 * @param int $payment_id Payment transaction ID
 * @return object|null Payment object or null
 */
function wheelfy_get_payment_by_id($payment_id) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    $plans_table = $wpdb->prefix . 'wheelfy_subscription_plans';
    $payment_id = absint($payment_id);
    if (!$payment_id) {
        return null;
    }
    $query = "SELECT pt.*, u.display_name as partner_name, u.user_email as partner_email, pl.plan_name,
                     pt.amount as payment_amount, pt.created_at as payment_date, pt.gateway as payment_method
              FROM $table pt
              LEFT JOIN {$wpdb->users} u ON pt.user_id = u.ID
              LEFT JOIN $plans_table pl ON pt.plan_id = pl.id
              WHERE pt.id = %d";
    return $wpdb->get_row($wpdb->prepare($query, $payment_id));
}

/**
 * Generate invoice HTML for a single payment (print-friendly)
 *
 * @param object $payment Payment object from wheelfy_get_payment_by_id
 * @return string HTML content
 */
function wheelfy_generate_invoice_html($payment) {
    if (!$payment || empty($payment->transaction_id)) {
        return '';
    }
    $site_name = get_bloginfo('name');
    $date_formatted = $payment->payment_date ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($payment->payment_date)) : '-';
    $amount_formatted = wheelfy_format_subscription_price($payment->amount, $payment->currency);
    $status = ucfirst($payment->status);
    $method = $payment->payment_method ?: '-';
    $partner_name = $payment->partner_name ?: __('Unknown', 'wheelfy');
    $partner_email = $payment->partner_email ?: '-';
    
    // Get company details from user meta
    $company_name = get_user_meta($payment->user_id, 'business_name', true);
    $company_tax_id = get_user_meta($payment->user_id, 'company_tax_id', true);
    

    
    $plan_name = $payment->plan_name ?: '-';
    $generated = date_i18n(get_option('date_format') . ' ' . get_option('time_format'));

    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice ' . esc_attr($payment->transaction_id) . '</title>
    <style>
        @page { size: A4; margin: 15mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; line-height: 1.5; color: #1d2327; background: #fff; padding: 24px; }
        .invoice-header { border-bottom: 3px solid #2271b1; padding-bottom: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-start; }
        .invoice-title { font-size: 22px; font-weight: 700; color: #1d2327; }
        .invoice-meta { text-align: right; font-size: 11px; color: #646970; }
        .invoice-meta strong { color: #1d2327; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 12px; }
        th, td { padding: 10px 12px; text-align: left; border: 1px solid #ddd; }
        th { background: #f0f6fc; font-weight: 600; color: #1d2327; }
        .amount-row { font-size: 16px; font-weight: 700; color: #2271b1; }
        .invoice-footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid #ddd; font-size: 11px; color: #646970; }
    </style>
</head>
<body>
    <div class="invoice-header">
        <div>
            <div class="invoice-title">' . esc_html($site_name) . '</div>
            <div style="font-size: 14px; color: #646970; margin-top: 4px;">' . esc_html__('Subscription Payment Invoice', 'wheelfy') . '</div>
        </div>
        <div class="invoice-meta">
            <strong>' . esc_html__('Transaction ID', 'wheelfy') . ':</strong> ' . esc_html($payment->transaction_id) . '<br>
            ' . esc_html__('Generated', 'wheelfy') . ': ' . esc_html($generated) . '
        </div>
    </div>
    <table>
        <tr><th>' . esc_html__('Date', 'wheelfy') . '</th><td>' . esc_html($date_formatted) . '</td></tr>
        <tr><th>' . esc_html__('Partner', 'wheelfy') . '</th><td>' . esc_html($partner_name) . '<br><span style="color:#646970;">' . esc_html($partner_email) . '</span></td></tr>
        ' . ($company_name ? '<tr><th>' . esc_html__('Company Name', 'wheelfy') . '</th><td>' . esc_html($company_name) . '</td></tr>' : '') . '
        ' . ($company_tax_id ? '<tr><th>' . esc_html__('Tax ID', 'wheelfy') . '</th><td>' . esc_html($company_tax_id) . '</td></tr>' : '') . '
        <tr><th>' . esc_html__('Plan', 'wheelfy') . '</th><td>' . esc_html($plan_name) . '</td></tr>
        <tr><th>' . esc_html__('Status', 'wheelfy') . '</th><td>' . esc_html($status) . '</td></tr>
        <tr><th>' . esc_html__('Payment Method', 'wheelfy') . '</th><td>' . esc_html($method) . '</td></tr>
        <tr><th>' . esc_html__('Amount', 'wheelfy') . '</th><td class="amount-row">' . esc_html($amount_formatted) . '</td></tr>
    </table>
    <div class="invoice-footer">
        ' . esc_html($site_name) . ' &ndash; ' . esc_html__('This is a computer-generated invoice.', 'wheelfy') . '
    </div>
</body>
</html>';
    return $html;
}

/**
 * Convert invoice HTML to PDF using Dompdf (when available).
 * Requires: composer install in theme directory (dompdf/dompdf).
 *
 * @param string $html Full HTML document
 * @return string|null PDF binary or null if Dompdf unavailable / error
 */
function wheelfy_html_to_pdf($html) {
    $autoload = get_template_directory() . '/vendor/autoload.php';
    if (!is_readable($autoload)) {
        return null;
    }
    try {
        require_once $autoload;
        if (!class_exists('Dompdf\Dompdf')) {
            return null;
        }
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * Output invoice as PDF (preferred) or HTML download.
 *
 * @param string $html Invoice HTML from wheelfy_generate_invoice_html
 * @param string $filename_base Sanitized base e.g. invoice-TXN123
 */
function wheelfy_output_invoice_download($html, $filename_base) {
    $pdf = wheelfy_html_to_pdf($html);
    while (ob_get_level()) {
        ob_end_clean();
    }
    nocache_headers();
    if ($pdf !== null && $pdf !== '') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename_base . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename_base . '.html"');
        header('Content-Length: ' . strlen($html));
        echo $html;
    }
    exit;
}

/**
 * Handle admin download invoice request (admin_init)
 */
function wheelfy_handle_download_invoice() {
    if (!isset($_GET['page']) || $_GET['page'] !== 'wheelfy-subscriptions') {
        return;
    }
    if (!isset($_GET['action']) || $_GET['action'] !== 'download_invoice' || !isset($_GET['payment_id'])) {
        return;
    }
    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'wheelfy_download_invoice')) {
        wp_die(__('Security check failed.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 403));
    }
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have permission to download invoices.', 'wheelfy'), __('Permission Denied', 'wheelfy'), array('response' => 403));
    }
    $payment_id = absint($_GET['payment_id']);
    $payment = wheelfy_get_payment_by_id($payment_id);
    if (!$payment || empty($payment->transaction_id)) {
        wp_die(__('Payment not found.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 404));
    }
    $html = wheelfy_generate_invoice_html($payment);
    if (empty($html)) {
        wp_die(__('Unable to generate invoice.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 500));
    }
    $filename_base = 'invoice-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $payment->transaction_id);
    wheelfy_output_invoice_download($html, $filename_base);
}
add_action('admin_init', 'wheelfy_handle_download_invoice', 1);

/**
 * Handle partner dashboard invoice download (frontend, init)
 * Partner can download invoice only for their own payments.
 */
function wheelfy_handle_partner_download_invoice() {
    if (!isset($_GET['wheelfy_partner_invoice']) || (int) $_GET['wheelfy_partner_invoice'] !== 1) {
        return;
    }
    if (!isset($_GET['payment_id']) || !isset($_GET['nonce'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field($_GET['nonce']), 'wheelfy_partner_download_invoice')) {
        wp_die(__('Security check failed.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 403));
    }
    if (!is_user_logged_in()) {
        wp_die(__('You must be logged in to download invoices.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 403));
    }
    $user_id = get_current_user_id();
    $payment_id = absint($_GET['payment_id']);
    $payment = wheelfy_get_payment_by_id($payment_id);
    if (!$payment || empty($payment->transaction_id)) {
        wp_die(__('Payment not found.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 404));
    }
    $is_admin = current_user_can('manage_options');
    $is_owner = (int) $payment->user_id === $user_id;
    if (!$is_admin && !$is_owner) {
        wp_die(__('You do not have permission to download this invoice.', 'wheelfy'), __('Permission Denied', 'wheelfy'), array('response' => 403));
    }
    $html = wheelfy_generate_invoice_html($payment);
    if (empty($html)) {
        wp_die(__('Unable to generate invoice.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 500));
    }
    $filename_base = 'invoice-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $payment->transaction_id);
    wheelfy_output_invoice_download($html, $filename_base);
}
add_action('init', 'wheelfy_handle_partner_download_invoice', 5);

/**
 * Handle admin export payment history (PDF / print-ready HTML) request (admin_init)
 */
function wheelfy_handle_export_payments() {
    if (!isset($_GET['page']) || $_GET['page'] !== 'wheelfy-subscriptions') {
        return;
    }
    if (!isset($_GET['action']) || $_GET['action'] !== 'export_payments') {
        return;
    }
    if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'wheelfy_export_payments')) {
        wp_die(__('Security check failed.', 'wheelfy'), __('Error', 'wheelfy'), array('response' => 403));
    }
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have permission to export payments.', 'wheelfy'), __('Permission Denied', 'wheelfy'), array('response' => 403));
    }
    $date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
    $date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
    $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
    if ($date_to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
        $date_to = $date_to . ' 23:59:59';
    }
    $args = array(
        'limit' => 50000,
        'offset' => 0,
        'orderby' => 'created_at',
        'order' => 'DESC',
        'date_from' => $date_from,
        'date_to' => $date_to,
        'status' => in_array($status, array('completed', 'failed', 'pending')) ? $status : '',
    );
    $payments = wheelfy_get_subscription_payments($args);
    $headers = array(
        __('Date', 'wheelfy'),
        __('Partner', 'wheelfy'),
        __('Company Name', 'wheelfy'),
        __('Tax ID', 'wheelfy'),
        __('Email', 'wheelfy'),
        __('Plan', 'wheelfy'),
        __('Amount', 'wheelfy'),
        __('Currency', 'wheelfy'),
        __('Status', 'wheelfy'),
        __('Payment Method', 'wheelfy'),
        __('Transaction ID', 'wheelfy'),
    );
    $data = array();
    foreach ($payments as $p) {
        $company_name = get_user_meta($p->user_id, 'business_name', true);
        $company_tax_id = get_user_meta($p->user_id, 'company_tax_id', true);
        
        $data[] = array(
            $headers[0] => $p->payment_date ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($p->payment_date)) : '',
            $headers[1] => $p->partner_name ?: '',
            $headers[2] => $company_name ?: '-',
            $headers[3] => $company_tax_id ?: '-',
            $headers[4] => $p->partner_email ?: '',
            $headers[5] => $p->plan_name ?: '',
            $headers[6] => $p->amount,
            $headers[7] => $p->currency ?: 'HUF',
            $headers[8] => $p->status ?: '',
            $headers[9] => $p->payment_method ?: $p->gateway ?: '',
            $headers[10] => $p->transaction_id ?: '',
        );
    }
    if (function_exists('wheelfy_generate_pdf_content')) {
        $html = wheelfy_generate_pdf_content($data, $headers, __('Payment History', 'wheelfy'), array('include_summary' => true, 'include_charts' => false));
    } else {
        $html = wheelfy_generate_payment_history_pdf_html($headers, $data);
    }
    $filename = 'payment-history-' . date('Y-m-d') . '.html';
    while (ob_get_level()) {
        ob_end_clean();
    }
    nocache_headers();
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($html));
    echo $html;
    exit;
}
add_action('admin_init', 'wheelfy_handle_export_payments', 1);

/**
 * Fallback: generate print-ready HTML for payment history (when reports PDF helper unavailable)
 *
 * @param array $headers Column headers
 * @param array $data Array of associative rows keyed by header
 * @return string HTML content
 */
function wheelfy_generate_payment_history_pdf_html($headers, $data) {
    $report_name = __('Payment History', 'wheelfy');
    $generated_date = date_i18n(get_option('date_format') . ' ' . get_option('time_format'));
    $generated_by = wp_get_current_user();
    $total_rows = count($data);
    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc_html($report_name) . '</title>
    <style>
        @page { size: A4 landscape; margin: 15mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 11px; line-height: 1.4; color: #1d2327; background: #fff; padding: 20px; }
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #2271b1; padding-bottom: 15px; margin-bottom: 20px; }
        .report-title { font-size: 24px; font-weight: 700; color: #1d2327; margin-bottom: 5px; }
        .report-subtitle { font-size: 12px; color: #646970; }
        .report-meta { text-align: right; font-size: 11px; color: #646970; }
        .report-meta strong { color: #1d2327; }
        .summary-section { background: #f6f7f7; border: 1px solid #ddd; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px; display: flex; gap: 30px; }
        .summary-item { text-align: center; }
        .summary-label { font-size: 10px; color: #646970; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary-value { font-size: 24px; font-weight: 700; color: #2271b1; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 10px; }
        thead { background: #2271b1; }
        th { color: #fff; font-weight: 600; padding: 10px 8px; text-align: left; border: 1px solid #1a5a8e; }
        td { padding: 8px; border: 1px solid #ddd; vertical-align: top; }
        tbody tr:nth-child(even) { background: #f9f9f9; }
        .report-footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 10px; color: #646970; display: flex; justify-content: space-between; }
        .print-btn { position: fixed; top: 20px; right: 20px; background: #2271b1; color: #fff; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; box-shadow: 0 2px 8px rgba(0,0,0,0.2); z-index: 1000; }
        .print-btn:hover { background: #135e96; }
        @media print { .print-btn { display: none !important; } body { padding: 0; } thead { display: table-header-group; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">' . esc_html__('Print / Save as PDF', 'wheelfy') . '</button>
    <div class="report-header">
        <div>
            <h1 class="report-title">' . esc_html($report_name) . '</h1>
            <p class="report-subtitle">' . esc_html__('Generated from Wheelfy Admin Dashboard', 'wheelfy') . '</p>
        </div>
        <div class="report-meta">
            <div><strong>' . esc_html__('Generated:', 'wheelfy') . '</strong> ' . esc_html($generated_date) . '</div>
            <div><strong>' . esc_html__('By:', 'wheelfy') . '</strong> ' . esc_html($generated_by->display_name) . '</div>
            <div><strong>' . esc_html__('Total Records:', 'wheelfy') . '</strong> ' . number_format($total_rows) . '</div>
        </div>
    </div>
    <div class="summary-section">
        <div class="summary-item">
            <div class="summary-label">' . esc_html__('Total Records', 'wheelfy') . '</div>
            <div class="summary-value">' . number_format($total_rows) . '</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">' . esc_html__('Columns', 'wheelfy') . '</div>
            <div class="summary-value">' . count($headers) . '</div>
        </div>
    </div>
    <table>
        <thead><tr>';
    foreach ($headers as $h) {
        $html .= '<th>' . esc_html($h) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($headers as $h) {
            $v = isset($row[$h]) ? $row[$h] : '';
            $html .= '<td>' . esc_html($v) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>
    <div class="report-footer">
        <div>© ' . date('Y') . ' ' . esc_html(get_bloginfo('name')) . ' - ' . esc_html__('All Rights Reserved', 'wheelfy') . '</div>
        <div>' . esc_html__('Page 1 of 1 | Confidential Report', 'wheelfy') . '</div>
    </div>
</body>
</html>';
    return $html;
}

/**
 * ============================================================================
 * SECTION 5: STATISTICS & REPORTING
 * ============================================================================
 */

/**
 * Get subscription statistics for admin dashboard
 * 
 * @return array Statistics array
 */
function wheelfy_get_subscription_statistics() {
    global $wpdb;
    $subs_table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    $payments_table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Total subscriptions
    $total_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM $subs_table");
    
    // Active subscriptions
    $active_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM $subs_table WHERE status = 'active'");
    
    // Expired subscriptions
    $expired_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM $subs_table WHERE status = 'expired'");
    
    // Cancelled subscriptions
    $cancelled_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM $subs_table WHERE status = 'cancelled'");
    
    // Monthly Recurring Revenue (MRR) – sum of payment_amount for active subscriptions with auto_renew
    $mrr = $wpdb->get_var("SELECT SUM(payment_amount) FROM $subs_table WHERE status = 'active' AND auto_renew = 1");
    
    // Total Revenue from completed payments
    $total_revenue = $wpdb->get_var("SELECT SUM(amount) FROM $payments_table WHERE status = 'completed' OR status = 'success'");
    
    // This month's revenue
    $first_day = date('Y-m-01 00:00:00');
    $last_day = date('Y-m-t 23:59:59');
    $monthly_revenue = $wpdb->get_var($wpdb->prepare(
        "SELECT SUM(amount) FROM $payments_table WHERE (status = 'completed' OR status = 'success') AND created_at BETWEEN %s AND %s",
        $first_day,
        $last_day
    ));
    
    // Completed payments
    $completed_payments = $wpdb->get_var("SELECT COUNT(*) FROM $payments_table WHERE status = 'completed' OR status = 'success'");
    
    // Failed payments
    $failed_payments = $wpdb->get_var("SELECT COUNT(*) FROM $payments_table WHERE status = 'failed'");
    
    return array(
        'total_subscriptions' => intval($total_subscriptions),
        'active_subscriptions' => intval($active_subscriptions),
        'expired_subscriptions' => intval($expired_subscriptions),
        'cancelled_subscriptions' => intval($cancelled_subscriptions),
        'monthly_recurring_revenue' => floatval($mrr) ?: 0,
        'total_revenue' => floatval($total_revenue) ?: 0,
        'monthly_revenue' => floatval($monthly_revenue) ?: 0,
        'completed_payments' => intval($completed_payments),
        'failed_payments' => intval($failed_payments)
    );
}

/**
 * Count subscriptions by plan
 * 
 * @param int $plan_id Plan ID
 * @param string $status Status filter
 * @return int Count
 */
function wheelfy_count_subscriptions_by_plan($plan_id, $status = '') {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    $where = 'plan_id = %d';
    $values = array($plan_id);
    
    if (!empty($status)) {
        $where .= ' AND status = %s';
        $values[] = $status;
    }
    
    return intval($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE $where", ...$values)));
}

/**
 * Get all subscriptions for admin view
 * 
 * @param array $args Query arguments
 * @return array Array of subscription objects
 */
function wheelfy_get_all_subscriptions($args = array()) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    $defaults = array(
        'status' => '',
        'plan_id' => 0,
        'search' => '',
        'limit' => 50,
        'offset' => 0,
        'orderby' => 'created_at',
        'order' => 'DESC'
    );
    
    $args = wp_parse_args($args, $defaults);
    
    $where_clauses = array('1=1');
    $values = array();
    
    if (!empty($args['status'])) {
        $where_clauses[] = 's.status = %s';
        $values[] = $args['status'];
    }
    
    if ($args['plan_id'] > 0) {
        $where_clauses[] = 's.plan_id = %d';
        $values[] = $args['plan_id'];
    }
    
    if (!empty($args['search'])) {
        $where_clauses[] = '(u.display_name LIKE %s OR u.user_email LIKE %s)';
        $search_term = '%' . $wpdb->esc_like($args['search']) . '%';
        $values[] = $search_term;
        $values[] = $search_term;
    }
    
    $where_sql = implode(' AND ', $where_clauses);
    $order_sql = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']) ?: 's.created_at DESC';
    
    $query = "SELECT s.*, u.display_name as partner_name, u.user_email as partner_email, p.plan_name, p.plan_slug
              FROM $table s
              LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
              LEFT JOIN {$wpdb->prefix}wheelfy_subscription_plans p ON s.plan_id = p.id
              WHERE $where_sql
              ORDER BY $order_sql
              LIMIT %d OFFSET %d";
    
    $values[] = $args['limit'];
    $values[] = $args['offset'];
    
    if (!empty($values)) {
        $query = $wpdb->prepare($query, ...$values);
    }
    
    return $wpdb->get_results($query);
}

/**
 * Get monthly revenue data for charts
 * 
 * @param int $months Number of months
 * @return array Monthly revenue data
 */
function wheelfy_get_monthly_subscription_revenue($months = 12) {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_subscription_payments';
    
    $data = array();
    
    for ($i = $months - 1; $i >= 0; $i--) {
        $date = new DateTime();
        $date->modify("-$i months");
        $year_month = $date->format('Y-m');
        $first_day = $date->format('Y-m-01 00:00:00');
        $last_day = $date->format('Y-m-t 23:59:59');
        
        $revenue = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $table WHERE status = 'completed' AND payment_date BETWEEN %s AND %s",
            $first_day,
            $last_day
        ));
        
        $data[] = floatval($revenue) ?: 0;
    }
    
    return $data;
}

/**
 * ============================================================================
 * SECTION 6: AJAX HANDLERS
 * ============================================================================
 */

/**
 * AJAX: Get subscription plan (for edit modal)
 */
function wheelfy_ajax_get_plan_db() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    if (!$plan_id) {
        wp_send_json_error(array('message' => __('Invalid plan ID.', 'wheelfy')));
    }
    
    $plan = wheelfy_get_subscription_plan_by_id($plan_id);
    if (!$plan) {
        wp_send_json_error(array('message' => __('Plan not found.', 'wheelfy')));
    }
    
    wp_send_json_success(array('plan' => $plan));
}
add_action('wp_ajax_wheelfy_get_plan_db', 'wheelfy_ajax_get_plan_db');

/**
 * AJAX: Save subscription plan
 */
function wheelfy_ajax_save_plan_db() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    $plan_name = isset($_POST['plan_name']) ? sanitize_text_field($_POST['plan_name']) : '';
    
    if (empty($plan_name)) {
        wp_send_json_error(array('message' => __('Plan name is required.', 'wheelfy')));
    }
    
    // Prepare features_list
    $features_list = array();
    if (isset($_POST['plan_features_list_json']) && !empty($_POST['plan_features_list_json'])) {
        $json_data = stripslashes($_POST['plan_features_list_json']);
        $features_list = json_decode($json_data, true) ?: array();
    } elseif (isset($_POST['plan_features_list']) && is_array($_POST['plan_features_list'])) {
        $features_list = $_POST['plan_features_list'];
    }
    
    // Sanitize features_list
    $clean_features_list = array();
    foreach ($features_list as $feature) {
        if (is_array($feature) && isset($feature['text']) && !empty(trim($feature['text']))) {
            $clean_features_list[] = array(
                'text' => sanitize_text_field($feature['text']),
                'icon' => sanitize_text_field($feature['icon'] ?? 'check')
            );
        } elseif (is_string($feature) && !empty(trim($feature))) {
            $clean_features_list[] = array(
                'text' => sanitize_text_field($feature),
                'icon' => 'check'
            );
        }
    }
    
    // Prepare plan data
    $plan_data = array(
        'plan_name' => $plan_name,
        'price' => isset($_POST['plan_price']) ? floatval($_POST['plan_price']) : 0,
        'currency' => isset($_POST['plan_currency']) ? sanitize_text_field($_POST['plan_currency']) : 'HUF',
        'billing_cycle' => isset($_POST['plan_billing_cycle']) ? sanitize_text_field($_POST['plan_billing_cycle']) : 'monthly',
        'commission_rate' => isset($_POST['plan_commission_rate']) ? floatval($_POST['plan_commission_rate']) : 0,
        'has_commission' => isset($_POST['plan_has_commission']) ? intval($_POST['plan_has_commission']) : 1,
        'bidding_restriction' => isset($_POST['plan_bidding_restriction']) ? sanitize_text_field($_POST['plan_bidding_restriction']) : 'none',
        'bidding_restriction_label' => isset($_POST['plan_bidding_restriction_label']) ? sanitize_text_field($_POST['plan_bidding_restriction_label']) : '',
        'features' => $clean_features_list, // Store same as features_list
        'features_list' => $clean_features_list,
        'is_popular' => isset($_POST['plan_popular']) && $_POST['plan_popular'] === '1' ? 1 : 0,
        'is_active' => isset($_POST['plan_active']) ? intval($_POST['plan_active']) : 1,
        'stripe_product_id' => isset($_POST['plan_stripe_product_id']) ? sanitize_text_field($_POST['plan_stripe_product_id']) : '',
        'stripe_price_id' => isset($_POST['plan_stripe_price_id']) ? sanitize_text_field($_POST['plan_stripe_price_id']) : ''
    );
    
    if ($plan_id > 0) {
        // Update existing plan
        $result = wheelfy_update_subscription_plan($plan_id, $plan_data);
        if ($result) {
            $plan = wheelfy_get_subscription_plan_by_id($plan_id);
            wp_send_json_success(array(
                'message' => __('Plan updated successfully.', 'wheelfy'),
                'plan' => $plan
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to update plan.', 'wheelfy')));
        }
    } else {
        // Create new plan
        $new_plan_id = wheelfy_create_subscription_plan($plan_data);
        
        if (is_wp_error($new_plan_id)) {
            wp_send_json_error(array('message' => $new_plan_id->get_error_message()));
        } elseif ($new_plan_id && is_numeric($new_plan_id)) {
            $plan = wheelfy_get_subscription_plan_by_id($new_plan_id);
            wp_send_json_success(array(
                'message' => __('Plan created successfully.', 'wheelfy'),
                'plan' => $plan
            ));
        } else {
            wp_send_json_error(array('message' => __('Failed to create plan. Please check database connection.', 'wheelfy')));
        }
    }
}
add_action('wp_ajax_wheelfy_save_plan_db', 'wheelfy_ajax_save_plan_db');

/**
 * AJAX: Delete subscription plan
 */
function wheelfy_ajax_delete_plan_db() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    if (!$plan_id) {
        wp_send_json_error(array('message' => __('Invalid plan ID.', 'wheelfy')));
    }
    
    $result = wheelfy_delete_subscription_plan($plan_id);
    
    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
    } elseif ($result) {
        wp_send_json_success(array('message' => __('Plan deleted successfully.', 'wheelfy')));
    } else {
        wp_send_json_error(array('message' => __('Failed to delete plan.', 'wheelfy')));
    }
}
add_action('wp_ajax_wheelfy_delete_plan_db', 'wheelfy_ajax_delete_plan_db');

/**
 * AJAX: Partner subscribe to plan
 */
function wheelfy_ajax_partner_subscribe() {
    check_ajax_referer('wheelfy_partner_subscription', 'nonce');
    
    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(array('message' => __('Please login to subscribe.', 'wheelfy')));
    }
    
    // Verify user is a partner
    $user_type = get_user_meta($user_id, 'user_type', true);
    if ($user_type !== 'partner') {
        wp_send_json_error(array('message' => __('Only partners can subscribe to plans.', 'wheelfy')));
    }
    
    $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    if (!$plan_id) {
        wp_send_json_error(array('message' => __('Invalid plan ID.', 'wheelfy')));
    }
    
    $plan = wheelfy_get_subscription_plan_by_id($plan_id);
    if (!$plan || !$plan->is_active) {
        wp_send_json_error(array('message' => __('Plan not available.', 'wheelfy')));
    }
    
    // Check if it's a free plan or paid plan
    if ($plan->price > 0) {
        // For paid plans, we need payment processing
        // For now, we'll create a pending subscription
        $subscription_id = wheelfy_create_partner_subscription($user_id, $plan_id);
        
        if ($subscription_id) {
            // Create a pending payment record
            wheelfy_create_subscription_payment(array(
                'subscription_id' => $subscription_id,
                'user_id' => $user_id,
                'plan_id' => $plan_id,
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'status' => 'pending',
                'payment_method' => 'pending'
            ));
            
            wp_send_json_success(array(
                'message' => __('Subscription created. Please complete payment.', 'wheelfy'),
                'subscription_id' => $subscription_id,
                'requires_payment' => true,
                'amount' => $plan->price,
                'currency' => $plan->currency
            ));
        }
    } else {
        // Free plan - create active subscription immediately
        $subscription_id = wheelfy_create_partner_subscription($user_id, $plan_id);
        
        if ($subscription_id) {
            wp_send_json_success(array(
                'message' => __('You have successfully subscribed to the free plan.', 'wheelfy'),
                'subscription_id' => $subscription_id,
                'requires_payment' => false
            ));
        }
    }
    
    wp_send_json_error(array('message' => __('Failed to create subscription.', 'wheelfy')));
}
add_action('wp_ajax_wheelfy_partner_subscribe', 'wheelfy_ajax_partner_subscribe');

/**
 * AJAX: Get subscription statistics for admin
 */
function wheelfy_ajax_get_subscription_stats() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $stats = wheelfy_get_subscription_statistics();
    wp_send_json_success($stats);
}
add_action('wp_ajax_wheelfy_get_subscription_stats', 'wheelfy_ajax_get_subscription_stats');

/**
 * AJAX: Get all subscriptions for admin table
 */
function wheelfy_ajax_get_subscriptions_list() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $args = array(
        'status' => isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '',
        'plan_id' => isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0,
        'search' => isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '',
        'limit' => isset($_POST['limit']) ? intval($_POST['limit']) : 50,
        'offset' => isset($_POST['offset']) ? intval($_POST['offset']) : 0
    );
    
    $subscriptions = wheelfy_get_all_subscriptions($args);
    wp_send_json_success(array('subscriptions' => $subscriptions));
}
add_action('wp_ajax_wheelfy_get_subscriptions_list', 'wheelfy_ajax_get_subscriptions_list');

/**
 * AJAX: Cancel subscription (admin action)
 */
function wheelfy_ajax_admin_cancel_subscription() {
    check_ajax_referer('wheelfy_subscription_nonce', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Insufficient permissions.', 'wheelfy')));
    }
    
    $subscription_id = isset($_POST['subscription_id']) ? intval($_POST['subscription_id']) : 0;
    $reason = isset($_POST['reason']) ? sanitize_text_field($_POST['reason']) : 'Cancelled by admin';
    
    if (!$subscription_id) {
        wp_send_json_error(array('message' => __('Invalid subscription ID.', 'wheelfy')));
    }
    
    $result = wheelfy_cancel_subscription($subscription_id, $reason);
    
    if ($result) {
        wp_send_json_success(array('message' => __('Subscription cancelled successfully.', 'wheelfy')));
    } else {
        wp_send_json_error(array('message' => __('Failed to cancel subscription.', 'wheelfy')));
    }
}
add_action('wp_ajax_wheelfy_admin_cancel_subscription', 'wheelfy_ajax_admin_cancel_subscription');

/**
 * AJAX: Cancel subscription (partner self-service from dashboard)
 * Partner can cancel their own subscription. Access remains until end of next calendar month.
 */
function wheelfy_ajax_partner_cancel_subscription() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in.', 'wheelfy')));
    }
    
    check_ajax_referer('wheelfy_partner_cancel_subscription', 'nonce');
    
    $user_id = get_current_user_id();
    $subscription_id = isset($_POST['subscription_id']) ? intval($_POST['subscription_id']) : 0;
    
    if (!$subscription_id) {
        wp_send_json_error(array('message' => __('Invalid subscription.', 'wheelfy')));
    }
    
    $subscription = wheelfy_get_partner_subscription($user_id);
    if (!$subscription || (int) $subscription->id !== $subscription_id) {
        wp_send_json_error(array('message' => __('Subscription not found or you do not own this subscription.', 'wheelfy')));
    }
    
    if ($subscription->status === 'cancelled') {
        wp_send_json_error(array('message' => __('This subscription is already cancelled.', 'wheelfy')));
    }
    
    $result = wheelfy_cancel_subscription($subscription_id, __('Cancelled by partner from dashboard', 'wheelfy'));
    
    if ($result) {
        wp_send_json_success(array(
            'message' => __('Subscription cancelled. It will remain active until the end of the next calendar month.', 'wheelfy')
        ));
    }
    
    wp_send_json_error(array('message' => __('Failed to cancel subscription.', 'wheelfy')));
}
add_action('wp_ajax_wheelfy_partner_cancel_subscription', 'wheelfy_ajax_partner_cancel_subscription');

/**
 * ============================================================================
 * SECTION 7: HELPER FUNCTIONS
 * ============================================================================
 */

/**
 * Check if partner has active subscription (or cancelled but still within access period until end_date)
 *
 * @param int $user_id Partner user ID
 * @return bool
 */
function wheelfy_partner_has_active_subscription($user_id) {
    $subscription = wheelfy_get_partner_subscription($user_id);
    if (!$subscription) {
        return false;
    }
    if ($subscription->status === 'active') {
        return true;
    }
    if ($subscription->status === 'cancelled' && !empty($subscription->end_date) && strtotime($subscription->end_date) >= time()) {
        return true;
    }
    return false;
}

/**
 * Get partner's current plan details
 * 
 * @param int $user_id Partner user ID
 * @return object|null Plan object or null
 */
function wheelfy_get_partner_current_plan($user_id) {
    $subscription = wheelfy_get_partner_subscription($user_id);
    if ($subscription && $subscription->plan_id) {
        return wheelfy_get_subscription_plan_by_id($subscription->plan_id);
    }
    
    // Return free/basic plan as default
    return wheelfy_get_subscription_plan_by_slug('basic');
}

/**
 * Check partner's bidding restriction
 * 
 * @param int $user_id Partner user ID
 * @return string Bidding restriction type
 */
function wheelfy_get_partner_bidding_restriction($user_id) {
    // Check if partner is a car dealership (unlimited/no restrictions)
    $partner_type = get_user_meta($user_id, 'partner_type', true);
    if ($partner_type === 'car_dealership') {
        return 'none';
    }

    $plan = wheelfy_get_partner_current_plan($user_id);
    return $plan ? $plan->bidding_restriction : 'top3';
}

/**
 * Get partner's commission rate
 * 
 * @param int $user_id Partner user ID
 * @return float Commission rate
 */
function wheelfy_get_partner_commission_rate($user_id) {
    $plan = wheelfy_get_partner_current_plan($user_id);
    return $plan ? floatval($plan->commission_rate) : 6.9;
}

/**
 * Format price for display
 * 
 * @param float $price Price amount
 * @param string $currency Currency code
 * @return string Formatted price
 */
function wheelfy_format_subscription_price($price, $currency = 'HUF') {
    $price = floatval($price);
    
    switch ($currency) {
        case 'HUF':
            return number_format($price, 0, ',', ' ') . ' Ft';
        case 'EUR':
            return '€' . number_format($price, 2, ',', ' ');
        case 'USD':
            return '$' . number_format($price, 2, '.', ',');
        default:
            return number_format($price, 2) . ' ' . $currency;
    }
}

/**
 * Get subscription status label
 * 
 * @param string $status Status code
 * @return string Status label
 */
function wheelfy_get_subscription_status_label($status) {
    $labels = array(
        'active' => __('Active', 'wheelfy'),
        'pending' => __('Pending', 'wheelfy'),
        'expired' => __('Expired', 'wheelfy'),
        'cancelled' => __('Cancelled', 'wheelfy'),
        'suspended' => __('Suspended', 'wheelfy')
    );
    
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Cron job: Check and expire subscriptions
 */
function wheelfy_check_expired_subscriptions() {
    global $wpdb;
    $table = $wpdb->prefix . 'wheelfy_partner_subscriptions';
    
    $now = current_time('mysql');
    
    // Find subscriptions that should be expired
    $expired = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table WHERE status = 'active' AND end_date < %s",
        $now
    ));
    
    foreach ($expired as $sub) {
        $wpdb->update(
            $table,
            array('status' => 'expired'),
            array('id' => $sub->id),
            array('%s'),
            array('%d')
        );
        
        // Update user meta
        update_user_meta($sub->user_id, 'subscription_status', 'expired');
        
        // Maybe downgrade to free plan
        $free_plan = wheelfy_get_subscription_plan_by_slug('basic');
        if ($free_plan) {
            update_user_meta($sub->user_id, 'subscription_plan', 'basic');
            update_user_meta($sub->user_id, 'subscription_plan_id', $free_plan->id);
        }
        
        do_action('wheelfy_subscription_expired', $sub->id, $sub->user_id);
    }
    
    // Also expire cancelled subscriptions whose access period (end_date) has passed
    $cancelled_expired = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table WHERE status = 'cancelled' AND end_date < %s",
        $now
    ));
    foreach ($cancelled_expired as $sub) {
        $wpdb->update(
            $table,
            array('status' => 'expired'),
            array('id' => $sub->id),
            array('%s'),
            array('%d')
        );
        update_user_meta($sub->user_id, 'subscription_status', 'expired');
        $free_plan = wheelfy_get_subscription_plan_by_slug('basic');
        if ($free_plan) {
            update_user_meta($sub->user_id, 'subscription_plan', 'basic');
            update_user_meta($sub->user_id, 'subscription_plan_id', $free_plan->id);
        }
        do_action('wheelfy_subscription_expired', $sub->id, $sub->user_id);
    }
}
add_action('wheelfy_daily_subscription_check', 'wheelfy_check_expired_subscriptions');

// Schedule daily cron job
if (!wp_next_scheduled('wheelfy_daily_subscription_check')) {
    wp_schedule_event(time(), 'daily', 'wheelfy_daily_subscription_check');
}

/**
 * Migrate existing subscription data from options to database
 * Called once on upgrade
 */
function wheelfy_migrate_subscription_data() {
    // Check if migration already done
    if (get_option('wheelfy_subscription_migration_done', false)) {
        return;
    }
    
    // Migrate plans from options
    $old_plans = get_option('wheelfy_subscription_plans', array());
    if (!empty($old_plans) && is_array($old_plans)) {
        foreach ($old_plans as $old_plan) {
            $plan_data = array(
                'plan_slug' => sanitize_title($old_plan['id'] ?? $old_plan['name']),
                'plan_name' => $old_plan['name'] ?? '',
                'price' => floatval($old_plan['price'] ?? 0),
                'currency' => $old_plan['currency'] ?? 'HUF',
                'commission_rate' => floatval($old_plan['commission_rate'] ?? 0),
                'has_commission' => isset($old_plan['has_commission']) ? intval($old_plan['has_commission']) : 1,
                'bidding_restriction' => $old_plan['bidding_restriction'] ?? 'none',
                'bidding_restriction_label' => $old_plan['bidding_restriction_label'] ?? '',
                'features' => $old_plan['features'] ?? array(),
                'features_list' => $old_plan['features_list'] ?? array(),
                'is_popular' => isset($old_plan['popular']) ? intval($old_plan['popular']) : 0,
                'is_active' => 1
            );
            
            // Check if plan already exists
            $existing = wheelfy_get_subscription_plan_by_slug($plan_data['plan_slug']);
            if (!$existing) {
                wheelfy_create_subscription_plan($plan_data);
            }
        }
    }
    
    // Migrate user subscription data
    $partners = get_users(array(
        'meta_key' => 'user_type',
        'meta_value' => 'partner'
    ));
    
    foreach ($partners as $partner) {
        $plan_slug = get_user_meta($partner->ID, 'subscription_plan', true);
        if ($plan_slug) {
            $plan = wheelfy_get_subscription_plan_by_slug($plan_slug);
            if ($plan) {
                // Check if subscription already exists
                $existing_sub = wheelfy_get_partner_subscription($partner->ID);
                if (!$existing_sub) {
                    wheelfy_create_partner_subscription($partner->ID, $plan->id);
                }
            }
        }
    }
    
    update_option('wheelfy_subscription_migration_done', true);
}
add_action('admin_init', 'wheelfy_migrate_subscription_data', 20);

/**
 * ============================================================================
 * SECTION 8: OFFER LIMIT ENFORCEMENT (NEW)
 * ============================================================================
 */

/**
 * Count active offers for a partner (from transients – source of truth).
 * Active = waiting_customer_approval, accepted, in_progress, pending_completion.
 * Does NOT include: pending, completed, cancelled, rejected.
 *
 * @param int $partner_id Partner user ID
 * @return int Count of active offers
 */
function wheelfly_count_partner_active_offers($partner_id) {
    if (function_exists('wheelfy_get_partner_active_offers_count_from_transients')) {
        return (int) wheelfy_get_partner_active_offers_count_from_transients($partner_id);
    }
    return 0;
}

/**
 * Get partner's current plan's offer limit (global active offers).
 * Free/Basic: unlimited total bids; limit is per-job (first 3 bidders only) – see per-request validation.
 *
 * @param int $partner_id Partner user ID
 * @return int|false Maximum active offers allowed, or false if unlimited (basic = unlimited total)
 */
function wheelfly_get_partner_offer_limit($partner_id) {
    // Check if partner is a car dealership (unlimited offers)
    $partner_type = get_user_meta($partner_id, 'partner_type', true);
    if ($partner_type === 'car_dealership') {
        return false; // Unlimited
    }

    $plan = wheelfy_get_partner_current_plan($partner_id);
    
    if (!$plan) {
        // Default to basic/free: unlimited total (first 3 per job enforced elsewhere)
        return false;
    }
    
    // Determine limit based on plan
    $plan_slug = isset($plan->plan_slug) ? $plan->plan_slug : '';
    
    switch ($plan_slug) {
        case 'basic':
            return false; // Unlimited total; first 3 per job only (enforced per request)
        case 'premium':
            return false; // Unlimited
        case 'exclusive':
            return false; // Unlimited
        default:
            return false; // Default to unlimited (first 3 per job for free)
    }
}

/**
 * Get list of partner IDs who have already submitted a bid/offer for this request.
 * Used for "first 3 bidders per job" enforcement on Free/Basic plan.
 * Falls back to counting partner transients for this request if _bidders list not set (e.g. pre-existing data).
 *
 * @param string $base_request_id Base request ID (e.g. req_xxx) without _partner_ suffix
 * @return array List of partner user IDs
 */
function wheelfly_get_bidders_for_request($base_request_id) {
    $key = 'car_accessories_request_' . $base_request_id . '_bidders';
    $bidders = get_transient($key);
    if (is_array($bidders) && !empty($bidders)) {
        return array_map('intval', $bidders);
    }
    // Fallback: count from existing partner transients for this request (e.g. before _bidders was introduced)
    global $wpdb;
    $prefix = '_transient_car_accessories_request_' . $base_request_id . '_partner_';
    $like = $wpdb->esc_like($prefix) . '%';
    $option_names = $wpdb->get_col($wpdb->prepare(
        "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s",
        $like,
        $wpdb->esc_like('_transient_timeout_') . '%'
    ));
    $offer_sent_statuses = array('waiting_customer_approval', 'accepted', 'in_progress', 'pending_completion', 'complete', 'completed', 'bid_submitted', 'negotiating', 'final_price_sent', 'dealer_confirmed');
    $bidders = array();
    foreach ($option_names as $option_name) {
        $transient_key = str_replace('_transient_', '', $option_name);
        $data = get_transient($transient_key);
        if (is_array($data) && !empty($data['status']) && in_array($data['status'], $offer_sent_statuses, true) && !empty($data['partner_id'])) {
            $bidders[] = (int) $data['partner_id'];
        }
    }
    $bidders = array_values(array_unique($bidders));
    if (!empty($bidders)) {
        set_transient($key, $bidders, 30 * DAY_IN_SECONDS);
    }
    return $bidders;
}

/**
 * Count how many partners have already bid on this request.
 *
 * @param string $base_request_id Base request ID
 * @return int
 */
function wheelfly_count_bidders_for_request($base_request_id) {
    return count(wheelfly_get_bidders_for_request($base_request_id));
}

/**
 * Register that a partner has submitted a bid for this request (call when saving new offer).
 *
 * @param string $base_request_id Base request ID
 * @param int    $partner_id      Partner user ID
 */
function wheelfly_register_bid_for_request($base_request_id, $partner_id) {
    $key = 'car_accessories_request_' . $base_request_id . '_bidders';
    $bidders = wheelfly_get_bidders_for_request($base_request_id);
    if (in_array((int) $partner_id, $bidders, true)) {
        return;
    }
    $bidders[] = (int) $partner_id;
    set_transient($key, $bidders, 30 * DAY_IN_SECONDS);
}

/**
 * Check if partner can send another offer
 * 
 * @param int $partner_id Partner user ID
 * @return array Array with 'can_send' (bool) and 'message' (string)
 */
function wheelfly_can_partner_send_offer($partner_id) {
    $limit = wheelfly_get_partner_offer_limit($partner_id);
    
    // If limit is false (unlimited), always allow
    if ($limit === false) {
        return array(
            'can_send' => true,
            'message' => 'Unlimited offers allowed'
        );
    }
    
    $active_count = wheelfly_count_partner_active_offers($partner_id);
    
    if ($active_count >= $limit) {
        return array(
            'can_send' => false,
            'message' => sprintf(
                __('You have reached your offer limit (%d/%d). Upgrade your plan to send more offers.', 'wheelfy'),
                $active_count,
                $limit
            )
        );
    }
    
    return array(
        'can_send' => true,
        'message' => sprintf(
            __('You can send %d more offer(s) before reaching your limit (%d/%d).', 'wheelfy'),
            $limit - $active_count,
            $active_count,
            $limit
        )
    );
}

/**
 * Validate partner can send an offer (will error if not allowed)
 * 
 * @param int $partner_id Partner user ID
 * @return bool|WP_Error True if allowed, WP_Error if not
 */
function wheelfly_validate_partner_can_send_offer($partner_id) {
    $check = wheelfly_can_partner_send_offer($partner_id);
    
    if (!$check['can_send']) {
        return new WP_Error('offer_limit_exceeded', $check['message']);
    }
    
    return true;
}
/**
 * ============================================================================
 * SECTION 9: AUDIT LOGGING & SECURITY (STEP 5)
 * ============================================================================
 */

/**
 * Log action to audit trail
 * 
 * @param int    $user_id       User ID performing action
 * @param string $action        Action type (e.g., 'offer_sent', 'offer_approved')
 * @param string $object_type   Type of object (e.g., 'request', 'offer')
 * @param string $object_id     ID of the object affected
 * @param array  $details       Additional details to log
 * @param string $status        Status of action (success, failed)
 * @return int|bool             Log ID or false on failure
 */
function wheelfly_log_audit($user_id, $action, $object_type, $object_id, $details = array(), $status = 'success') {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_audit_logs';
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    if (!$table_exists) {
        return false;
    }
    
    $log_data = array(
        'user_id'    => intval($user_id),
        'action'     => sanitize_text_field($action),
        'object_type'=> sanitize_text_field($object_type),
        'object_id'  => sanitize_text_field($object_id),
        'details'    => json_encode($details),
        'ip_address' => isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? sanitize_text_field($_SERVER['HTTP_X_FORWARDED_FOR']) : (isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : ''),
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '',
        'status'     => sanitize_text_field($status),
        'created_at' => current_time('mysql')
    );
    
    $result = $wpdb->insert($table, $log_data, array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'));
    
    return $result ? $wpdb->insert_id : false;
}

/**
 * Check if partner already sent an offer for this request (double-accept protection).
 * Uses transient for this request as source of truth.
 *
 * @param int    $partner_id Partner/user ID
 * @param string $request_id Full request ID (req_xxx or req_xxx_partner_y)
 * @return bool True if offer already sent, false otherwise
 */
function wheelfly_partner_already_sent_offer($partner_id, $request_id) {
    $parts = explode('_partner_', $request_id);
    $base_id = isset($parts[0]) ? $parts[0] : '';
    if ($base_id === '') {
        return false;
    }
    $form_data = get_transient('car_accessories_request_' . $base_id . '_partner_' . $partner_id);
    if (!$form_data || !is_array($form_data) || !isset($form_data['status'])) {
        return false;
    }
    $offer_sent_statuses = array('waiting_customer_approval', 'accepted', 'in_progress', 'pending_completion', 'complete', 'completed');
    // Sell car bidding workflow: one bid per request per dealer (same as one offer)
    $sell_car_bid_statuses = array('bid_submitted', 'negotiating', 'final_price_sent', 'dealer_confirmed');
    $request_type = isset($form_data['request_type']) ? $form_data['request_type'] : '';
    if ($request_type === 'sell_car') {
        $offer_sent_statuses = array_merge($offer_sent_statuses, $sell_car_bid_statuses);
    }
    return in_array($form_data['status'], $offer_sent_statuses, true);
}

/**
 * Check if partner can update an existing bid (sell_car only).
 * Allowed only when current status is bid_submitted or negotiating.
 *
 * @param int    $partner_id Partner user ID
 * @param string $request_id Full request ID (req_xxx or req_xxx_partner_y)
 * @return bool True if update is allowed
 */
function wheelfly_partner_can_update_bid($partner_id, $request_id) {
    $parts = explode('_partner_', $request_id);
    $base_id = isset($parts[0]) ? $parts[0] : '';
    if ($base_id === '') {
        return false;
    }
    $form_data = get_transient('car_accessories_request_' . $base_id . '_partner_' . $partner_id);
    if (!$form_data || !is_array($form_data) || !isset($form_data['status']) || (isset($form_data['request_type']) && $form_data['request_type'] !== 'sell_car')) {
        return false;
    }
    return in_array($form_data['status'], array('bid_submitted', 'negotiating'), true);
}

/**
 * Get offer submission rate limit info for partner
 * Prevents spam offer submissions (max 10 per minute)
 * 
 * @param int $partner_id Partner/user ID
 * @return array Array with 'allowed' (bool) and 'remaining' (int) keys
 */
function wheelfly_get_offer_rate_limit($partner_id) {
    $transient_key = 'wheelfly_offer_rate_limit_' . $partner_id;
    $submission_times = get_transient($transient_key);
    
    if (!is_array($submission_times)) {
        $submission_times = array();
    }
    
    // Get current time
    $current_time = time();
    
    // Remove timestamps older than 60 seconds
    $submission_times = array_filter($submission_times, function($time) use ($current_time) {
        return ($current_time - $time) < 60;
    });
    
    // Max 10 offers per 60 seconds
    $max_per_minute = 10;
    $allowed = count($submission_times) < $max_per_minute;
    $remaining = max(0, $max_per_minute - count($submission_times));
    
    return array(
        'allowed'   => $allowed,
        'remaining' => $remaining,
        'count'     => count($submission_times)
    );
}

/**
 * Record offer submission time for rate limiting
 * 
 * @param int $partner_id Partner/user ID
 */
function wheelfly_record_offer_submission($partner_id) {
    $transient_key = 'wheelfly_offer_rate_limit_' . $partner_id;
    $submission_times = get_transient($transient_key);
    
    if (!is_array($submission_times)) {
        $submission_times = array();
    }
    
    // Add current submission time
    $submission_times[] = time();
    
    // Set transient for 60 seconds
    set_transient($transient_key, $submission_times, 60);
}

/**
 * Validate partner can send offer (comprehensive security check)
 * Checks:
 * - Partner is logged in and authenticated
 * - Partner has not already sent offer for this request (double-accept protection)
 * - Partner is not exceeding rate limit (anti-spam)
 * - For Free/Basic: only first 3 bidders per request can bid (per-job limit)
 * - Partner subscription allows sending offers (offer limit – unlimited for basic)
 *
 * @param int    $partner_id Partner/user ID
 * @param string $request_id Request ID (base ID, e.g. req_xxx)
 * @return array Array with 'valid' (bool), 'message' (string) keys
 */
function wheelfly_comprehensive_offer_validation($partner_id, $request_id) {
    // Check rate limit first
    $rate_limit = wheelfly_get_offer_rate_limit($partner_id);
    if (!$rate_limit['allowed']) {
        return array(
            'valid'   => false,
            'message' => 'Too many offer submissions. Please wait a moment before sending another offer.'
        );
    }
    
    // Normalize request_id to base ID (no _partner_ suffix)
    $base_request_id = $request_id;
    if (strpos($request_id, '_partner_') !== false) {
        $parts = explode('_partner_', $request_id);
        $base_request_id = isset($parts[0]) ? $parts[0] : $request_id;
    }
    
    // Check if offer already sent (double-accept protection)
    $request_id_full = $base_request_id . '_partner_' . $partner_id;
    if (wheelfly_partner_already_sent_offer($partner_id, $request_id_full)) {
        return array(
            'valid'   => false,
            'message' => 'You have already sent an offer for this request.'
        );
    }
    
    // Free/Basic plan: only first 3 bidders per request can submit
    $plan = wheelfy_get_partner_current_plan($partner_id);
    $plan_slug = $plan && isset($plan->plan_slug) ? $plan->plan_slug : 'basic';
    $partner_type = get_user_meta($partner_id, 'partner_type', true);
    $is_free_or_basic = ($partner_type !== 'car_dealership' && ($plan_slug === 'basic' || empty($plan_slug)));
    if ($is_free_or_basic && function_exists('wheelfly_count_bidders_for_request')) {
        $bid_count = wheelfly_count_bidders_for_request($base_request_id);
        if ($bid_count >= 3) {
            return array(
                'valid'   => false,
                'message' => __('Only the first 3 bidders can submit an offer on each request. This request already has 3 bids. Upgrade your plan to bid on any request.', 'wheelfy')
            );
        }
    }
    
    // Check subscription offer limit (global – unlimited for basic now)
    $subscription_check = wheelfly_can_partner_send_offer($partner_id);
    if (!$subscription_check['can_send']) {
        return array(
            'valid'   => false,
            'message' => $subscription_check['message']
        );
    }
    
    // All checks passed
    return array(
        'valid'   => true,
        'message' => 'Offer validation successful'
    );
}

/**
 * ============================================================================
 * SECTION 10: COMMISSION DEDUCTION & PAYOUTS (STEP 7)
 * ============================================================================
 * 
 * Commission deduction system:
 * - Apply commission rate from subscription plan (6.9% for Basic/Premium, 0% for Exclusive)
 * - Deduct commission AFTER customer payment received
 * - Store commission amounts in payment transaction records
 * - Generate commission reports for admin dashboard
 * - Track partner payout amounts (net of commission)
 */

/**
 * Calculate commission for a payment
 * Commission is deducted from the amount charged
 * 
 * Example: Customer pays €100 for offer price €100
 * - Commission rate: 6.9%
 * - Commission amount: €6.90
 * - Partner receives: €93.10
 * 
 * @param int    $partner_id Partner/user ID
 * @param float  $amount Amount to calculate commission on
 * @return array Array with keys: 'gross' (original), 'commission' (amount deducted), 'net' (partner payout)
 */
function wheelfly_calculate_commission($partner_id, $amount) {
    // Get partner's subscription plan
    $subscription = get_user_meta($partner_id, 'wheelfy_subscription_plan_id', true);
    $plan = wheelfy_get_subscription_plan_by_id($subscription);
    
    if (!$plan) {
        // Default to 6.9% commission
        $commission_rate = 6.9;
    } else {
        $commission_rate = floatval($plan->commission_rate ?? 6.9);
    }
    
    $commission_amount = ($amount * $commission_rate) / 100;
    $net_amount = $amount - $commission_amount;
    
    return array(
        'gross'       => floatval($amount),
        'commission'  => floatval(round($commission_amount, 2)),
        'commission_rate' => floatval($commission_rate),
        'net'         => floatval(round($net_amount, 2))
    );
}

/**
 * Record commission deduction for a payment transaction
 * Stores commission details in payment transaction record
 * 
 * @param int   $transaction_id Payment transaction ID (from wp_wheelfy_payment_transactions)
 * @param array $commission_info Commission calculation result from wheelfly_calculate_commission()
 * @return bool True if updated, false otherwise
 */
function wheelfly_record_commission_deduction($transaction_id, $commission_info) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Update transaction with commission info
    $result = $wpdb->update(
        $table,
        array(
            'metadata' => json_encode(array(
                'gross_amount' => $commission_info['gross'],
                'commission_amount' => $commission_info['commission'],
                'commission_rate' => $commission_info['commission_rate'],
                'net_amount' => $commission_info['net']
            ))
        ),
        array('id' => $transaction_id),
        array('%s'),
        array('%d')
    );
    
    return $result !== false;
}

/**
 * Create partner payout record after commission deduction
 * Called when a payment is completed and commission is calculated
 * 
 * @param int   $partner_id Partner/user ID
 * @param float $net_amount Net amount to payout (after commission)
 * @param int   $transaction_id Related payment transaction ID
 * @return int|false Payout ID or false
 */
function wheelfly_create_partner_payout($partner_id, $net_amount, $transaction_id) {
    global $wpdb;
    
    // Create payout table if not exists
    $table = $wpdb->prefix . 'wheelfy_partner_payouts';
    
    // Check if table exists
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") === $table;
    
    if (!$table_exists) {
        // Create the table
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            partner_id bigint(20) UNSIGNED NOT NULL,
            transaction_id bigint(20) UNSIGNED NOT NULL,
            amount decimal(10,2) NOT NULL,
            currency varchar(10) NOT NULL DEFAULT 'HUF',
            status varchar(20) NOT NULL DEFAULT 'pending',
            stripe_transfer_id varchar(255) DEFAULT NULL,
            payout_method varchar(50) DEFAULT NULL,
            scheduled_date datetime DEFAULT NULL,
            completed_date datetime DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY partner_id (partner_id),
            KEY transaction_id (transaction_id),
            KEY status (status),
            KEY scheduled_date (scheduled_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    // Schedule payout for next week
    $scheduled_date = date('Y-m-d H:i:s', strtotime('+7 days'));
    
    $payout_data = array(
        'partner_id'    => intval($partner_id),
        'transaction_id'=> intval($transaction_id),
        'amount'        => floatval($net_amount),
        'currency'      => 'HUF',
        'status'        => 'pending',
        'payout_method' => 'stripe_connect',
        'scheduled_date'=> $scheduled_date,
        'created_at'    => current_time('mysql')
    );
    
    $result = $wpdb->insert($table, $payout_data, array('%d', '%d', '%f', '%s', '%s', '%s', '%s', '%s'));
    
    if ($result) {
        // Log payout creation
        wheelfly_log_audit($partner_id, 'payout_created', 'payout', $wpdb->insert_id, array(
            'transaction_id' => $transaction_id,
            'amount' => $net_amount,
            'scheduled_date' => $scheduled_date
        ), 'success');
        
        return $wpdb->insert_id;
    }
    
    return false;
}

/**
 * Get partner's total commission for a period
 * 
 * @param int    $partner_id Partner/user ID
 * @param string $start_date Start date (format: Y-m-d)
 * @param string $end_date   End date (format: Y-m-d)
 * @return float Total commission deducted in period
 */
function wheelfly_get_partner_commission_total($partner_id, $start_date, $end_date) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Get all completed transactions for partner in period
    $transactions = $wpdb->get_results($wpdb->prepare(
        "SELECT metadata FROM $table 
         WHERE user_id = %d 
         AND status = 'completed'
         AND DATE(created_at) BETWEEN %s AND %s",
        $partner_id,
        $start_date,
        $end_date
    ));
    
    $total_commission = 0;
    
    foreach ($transactions as $transaction) {
        if (!empty($transaction->metadata)) {
            $metadata = json_decode($transaction->metadata, true);
            if (isset($metadata['commission_amount'])) {
                $total_commission += floatval($metadata['commission_amount']);
            }
        }
    }
    
    return floatval(round($total_commission, 2));
}

/**
 * Get partner's net earnings (after commission)
 * 
 * @param int    $partner_id Partner/user ID
 * @param string $start_date Start date (format: Y-m-d)
 * @param string $end_date   End date (format: Y-m-d)
 * @return float Total net earnings (after commission deduction)
 */
function wheelfly_get_partner_net_earnings($partner_id, $start_date, $end_date) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Get all completed transactions for partner in period
    $transactions = $wpdb->get_results($wpdb->prepare(
        "SELECT metadata FROM $table 
         WHERE user_id = %d 
         AND status = 'completed'
         AND DATE(created_at) BETWEEN %s AND %s",
        $partner_id,
        $start_date,
        $end_date
    ));
    
    $total_net = 0;
    
    foreach ($transactions as $transaction) {
        if (!empty($transaction->metadata)) {
            $metadata = json_decode($transaction->metadata, true);
            if (isset($metadata['net_amount'])) {
                $total_net += floatval($metadata['net_amount']);
            }
        }
    }
    
    return floatval(round($total_net, 2));
}

/**
 * Generate commission report for admin
 * Returns summary of all commissions collected in period
 * 
 * @param string $start_date Start date (format: Y-m-d)
 * @param string $end_date   End date (format: Y-m-d)
 * @return array Report data with totals and breakdown
 */
function wheelfly_generate_commission_report($start_date, $end_date) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Get all completed transactions in period
    $transactions = $wpdb->get_results($wpdb->prepare(
        "SELECT user_id, amount, metadata 
         FROM $table 
         WHERE status = 'completed'
         AND DATE(created_at) BETWEEN %s AND %s
         ORDER BY created_at DESC",
        $start_date,
        $end_date
    ));
    
    $total_gross = 0;
    $total_commission = 0;
    $total_net = 0;
    $partner_breakdown = array();
    
    foreach ($transactions as $transaction) {
        $partner_id = intval($transaction->user_id);
        
        if (!isset($partner_breakdown[$partner_id])) {
            $user = get_user_by('ID', $partner_id);
            $partner_breakdown[$partner_id] = array(
                'partner_id' => $partner_id,
                'partner_name' => $user ? $user->display_name ?: $user->user_login : 'Unknown',
                'gross_amount' => 0,
                'commission_amount' => 0,
                'net_amount' => 0
            );
        }
        
        if (!empty($transaction->metadata)) {
            $metadata = json_decode($transaction->metadata, true);
            $gross = isset($metadata['gross_amount']) ? floatval($metadata['gross_amount']) : floatval($transaction->amount);
            $commission = isset($metadata['commission_amount']) ? floatval($metadata['commission_amount']) : 0;
            $net = isset($metadata['net_amount']) ? floatval($metadata['net_amount']) : $gross;
            
            $partner_breakdown[$partner_id]['gross_amount'] += $gross;
            $partner_breakdown[$partner_id]['commission_amount'] += $commission;
            $partner_breakdown[$partner_id]['net_amount'] += $net;
            
            $total_gross += $gross;
            $total_commission += $commission;
            $total_net += $net;
        }
    }
    
    return array(
        'period_start' => $start_date,
        'period_end' => $end_date,
        'total_gross' => floatval(round($total_gross, 2)),
        'total_commission' => floatval(round($total_commission, 2)),
        'total_net' => floatval(round($total_net, 2)),
        'average_commission_rate' => $total_gross > 0 ? floatval(round(($total_commission / $total_gross) * 100, 2)) : 0,
        'partner_breakdown' => array_values($partner_breakdown),
        'transaction_count' => count($transactions)
    );
}

/**
 * ============================================================================
 * SECTION 11: ADMIN OVERRIDE CAPABILITIES (STEP 8)
 * ============================================================================
 * 
 * Admin tools to override and manage system constraints:
 * - Force-complete requests (bypass normal workflow)
 * - Override offer limits per partner (allow more than plan limit)
 * - Adjust commission rates per partner (customize)
 * - Cancel/refund transactions with audit trail
 * - Complete audit logging of all admin actions
 */

/**
 * Force-complete a request (admin override)
 * Admin can manually mark a request as complete
 * 
 * @param int    $request_id Request ID
 * @param int    $admin_id Admin user ID performing action
 * @param string $reason Reason for force completion
 * @return bool|WP_Error True on success, error on failure
 */
function wheelfly_admin_force_complete_request($request_id, $admin_id, $reason = '') {
    // Verify admin capability
    $admin_user = get_user_by('ID', $admin_id);
    if (!$admin_user || !in_array('administrator', $admin_user->roles)) {
        return new WP_Error('not_admin', __('Only administrators can force-complete requests.', 'wheelfy'));
    }
    
    // Find request in transient or user meta
    // This would search across all partner service requests
    // For now, we log the action
    
    wheelfly_log_audit($admin_id, 'force_complete_request', 'request', $request_id, array(
        'reason' => $reason,
        'completed_by' => 'admin_override'
    ), 'success');
    
    return true;
}

/**
 * Override offer limit for a partner
 * Admin can set a custom limit for a specific partner
 * 
 * @param int $partner_id Partner/user ID
 * @param int $custom_limit New limit (0 = unlimited)
 * @param int $admin_id Admin user ID
 * @param string $reason Reason for override
 * @return bool True on success
 */
function wheelfly_admin_override_offer_limit($partner_id, $custom_limit, $admin_id, $reason = '') {
    // Verify admin
    $admin_user = get_user_by('ID', $admin_id);
    if (!$admin_user || !in_array('administrator', $admin_user->roles)) {
        return new WP_Error('not_admin', __('Only administrators can override offer limits.', 'wheelfy'));
    }
    
    // Store custom limit in user meta
    update_user_meta($partner_id, 'wheelfly_custom_offer_limit', intval($custom_limit));
    
    // Log override
    wheelfly_log_audit($admin_id, 'override_offer_limit', 'partner', $partner_id, array(
        'custom_limit' => $custom_limit,
        'reason' => $reason
    ), 'success');
    
    return true;
}

/**
 * Get custom offer limit for partner (from admin override)
 * Returns custom limit if set, otherwise null
 * 
 * @param int $partner_id Partner/user ID
 * @return int|null Custom limit or null if not overridden
 */
function wheelfly_get_custom_offer_limit($partner_id) {
    $custom_limit = get_user_meta($partner_id, 'wheelfly_custom_offer_limit', true);
    return empty($custom_limit) ? null : intval($custom_limit);
}

/**
 * Adjust commission rate for a specific partner
 * Admin can override the plan's commission rate for a partner
 * 
 * @param int    $partner_id Partner/user ID
 * @param float  $commission_rate New commission rate (e.g., 6.9)
 * @param int    $admin_id Admin user ID
 * @param string $reason Reason for adjustment
 * @return bool|WP_Error True on success, error on failure
 */
function wheelfly_admin_adjust_commission_rate($partner_id, $commission_rate, $admin_id, $reason = '') {
    // Verify admin
    $admin_user = get_user_by('ID', $admin_id);
    if (!$admin_user || !in_array('administrator', $admin_user->roles)) {
        return new WP_Error('not_admin', __('Only administrators can adjust commission rates.', 'wheelfy'));
    }
    
    // Validate rate (0-100%)
    $rate = floatval($commission_rate);
    if ($rate < 0 || $rate > 100) {
        return new WP_Error('invalid_rate', __('Commission rate must be between 0 and 100.', 'wheelfy'));
    }
    
    // Store custom rate
    update_user_meta($partner_id, 'wheelfly_custom_commission_rate', $rate);
    
    // Log adjustment
    wheelfly_log_audit($admin_id, 'adjust_commission_rate', 'partner', $partner_id, array(
        'commission_rate' => $rate,
        'reason' => $reason
    ), 'success');
    
    return true;
}

/**
 * Get custom commission rate for partner
 * Returns custom rate if set by admin, otherwise returns plan rate
 * 
 * @param int $partner_id Partner/user ID
 * @return float Commission rate
 */
function wheelfly_get_commission_rate_for_partner($partner_id) {
    // Check for custom rate first
    $custom_rate = get_user_meta($partner_id, 'wheelfly_custom_commission_rate', true);
    if ($custom_rate !== '') {
        return floatval($custom_rate);
    }
    
    // Fall back to plan rate
    $subscription = get_user_meta($partner_id, 'wheelfy_subscription_plan_id', true);
    $plan = wheelfy_get_subscription_plan_by_id($subscription);
    
    if ($plan) {
        return floatval($plan->commission_rate ?? 6.9);
    }
    
    return 6.9; // Default rate
}

/**
 * Cancel transaction (with refund)
 * Admin can cancel a payment and initiate refund
 * 
 * @param int    $transaction_id Payment transaction ID
 * @param int    $admin_id Admin user ID
 * @param string $reason Refund reason
 * @return bool|WP_Error True on success, error on failure
 */
function wheelfly_admin_cancel_transaction($transaction_id, $admin_id, $reason = '') {
    global $wpdb;
    
    // Verify admin
    $admin_user = get_user_by('ID', $admin_id);
    if (!$admin_user || !in_array('administrator', $admin_user->roles)) {
        return new WP_Error('not_admin', __('Only administrators can cancel transactions.', 'wheelfy'));
    }
    
    $table = $wpdb->prefix . 'wheelfy_payment_transactions';
    
    // Get transaction
    $transaction = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE id = %d",
        $transaction_id
    ));
    
    if (!$transaction) {
        return new WP_Error('not_found', __('Transaction not found.', 'wheelfy'));
    }
    
    // Update status
    $wpdb->update(
        $table,
        array('status' => 'refunded'),
        array('id' => $transaction_id),
        array('%s'),
        array('%d')
    );
    
    // Log cancellation
    wheelfly_log_audit($admin_id, 'cancel_transaction', 'transaction', $transaction_id, array(
        'amount' => $transaction->amount,
        'reason' => $reason,
        'gateway' => $transaction->gateway
    ), 'success');
    
    return true;
}

/**
 * Get admin action audit log
 * Retrieves all admin-performed actions for a specific user or type
 * 
 * @param string $action_type Action type to filter (optional)
 * @param int    $admin_id Admin user ID to filter (optional)
 * @param int    $limit Number of records to return
 * @return array Array of audit log records
 */
function wheelfly_get_admin_action_log($action_type = null, $admin_id = null, $limit = 50) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_audit_logs';
    
    // Build query
    $query = "SELECT * FROM $table WHERE action LIKE %s ";
    $params = array('%admin_%');
    
    if (!empty($action_type)) {
        $query .= "AND action = %s ";
        $params[] = $action_type;
    }
    
    if (!empty($admin_id)) {
        $query .= "AND user_id = %d ";
        $params[] = intval($admin_id);
    }
    
    $query .= "ORDER BY created_at DESC LIMIT %d";
    $params[] = intval($limit);
    
    $results = $wpdb->get_results($wpdb->prepare($query, ...$params));
    
    return $results ?: array();
}

/**
 * Generate admin activity report
 * Summary of all admin actions in a period
 * 
 * @param string $start_date Start date (Y-m-d)
 * @param string $end_date End date (Y-m-d)
 * @return array Report data
 */
function wheelfly_generate_admin_activity_report($start_date, $end_date) {
    global $wpdb;
    
    $table = $wpdb->prefix . 'wheelfy_audit_logs';
    
    // Get all admin actions
    $logs = $wpdb->get_results($wpdb->prepare(
        "SELECT user_id, action, COUNT(*) as count 
         FROM $table 
         WHERE action LIKE %s 
         AND DATE(created_at) BETWEEN %s AND %s 
         GROUP BY user_id, action 
         ORDER BY created_at DESC",
        'admin_%',
        $start_date,
        $end_date
    ));
    
    $by_admin = array();
    $action_summary = array();
    
    foreach ($logs as $log) {
        $admin_id = intval($log->user_id);
        $action = $log->action;
        
        if (!isset($by_admin[$admin_id])) {
            $admin = get_user_by('ID', $admin_id);
            $by_admin[$admin_id] = array(
                'admin_id' => $admin_id,
                'admin_name' => $admin ? $admin->display_name ?: $admin->user_login : 'Unknown',
                'action_count' => 0
            );
        }
        
        $by_admin[$admin_id]['action_count'] += intval($log->count);
        
        if (!isset($action_summary[$action])) {
            $action_summary[$action] = 0;
        }
        $action_summary[$action] += intval($log->count);
    }
    
    return array(
        'period_start' => $start_date,
        'period_end' => $end_date,
        'total_actions' => array_sum(array_column($logs, 'count')),
        'by_admin' => array_values($by_admin),
        'action_summary' => $action_summary
    );
}

/**
 * Remove admin override (reset to defaults)
 * Clear custom limits, rates, or other admin-set values
 * 
 * @param int    $partner_id Partner/user ID
 * @param string $override_type Type of override to remove
 * @param int    $admin_id Admin user ID
 * @return bool True on success
 */
function wheelfly_admin_remove_override($partner_id, $override_type, $admin_id) {
    // Verify admin
    $admin_user = get_user_by('ID', $admin_id);
    if (!$admin_user || !in_array('administrator', $admin_user->roles)) {
        return new WP_Error('not_admin', __('Only administrators can remove overrides.', 'wheelfy'));
    }
    
    switch ($override_type) {
        case 'offer_limit':
            delete_user_meta($partner_id, 'wheelfly_custom_offer_limit');
            break;
        case 'commission_rate':
            delete_user_meta($partner_id, 'wheelfly_custom_commission_rate');
            break;
        default:
            return new WP_Error('invalid_type', __('Invalid override type.', 'wheelfy'));
    }
    
    // Log removal
    wheelfly_log_audit($admin_id, 'remove_' . $override_type . '_override', 'partner', $partner_id, 
        array('override_type' => $override_type), 'success');
    
    return true;
}

/**
 * ============================================================================
 * INTEGRATION: AUTO-APPLY COMMISSION ON PAYMENT COMPLETION
 * ============================================================================
 * Hook into payment completion to automatically calculate and apply commission
 */

/**
 * Calculate and apply commission when payment is completed
 * Hooks into wheelfy_payment_completed action
 * 
 * @param int    $transaction_id Payment transaction ID
 * @param object $transaction Transaction object
 */
function wheelfly_apply_commission_on_payment_completion($transaction_id, $transaction) {
    // Get partner/user info
    $user = get_user_by('ID', $transaction->user_id);
    if (!$user || !in_array('partner', $user->roles)) {
        return; // Not a partner, skip commission
    }
    
    // Calculate commission based on plan
    $commission = wheelfly_calculate_commission($transaction->user_id, floatval($transaction->amount));
    
    // Record commission deduction
    wheelfly_record_commission_deduction($transaction_id, $commission);
    
    // Create payout record for partner
    $payout_id = wheelfly_create_partner_payout($transaction->user_id, $commission['net'], $transaction_id);
    
    if ($payout_id) {
        // Log the commission application
        wheelfly_log_audit(0, 'commission_applied', 'transaction', $transaction_id, array(
            'partner_id' => $transaction->user_id,
            'gross_amount' => $commission['gross'],
            'commission_amount' => $commission['commission'],
            'commission_rate' => $commission['commission_rate'],
            'net_amount' => $commission['net'],
            'payout_id' => $payout_id
        ), 'success');
    }
}
add_action('wheelfy_payment_completed', 'wheelfly_apply_commission_on_payment_completion', 10, 2);
