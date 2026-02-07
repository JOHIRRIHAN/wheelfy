<?php
/**
 * Admin Request Management Page
 * 
 * @package Wheelfy
 */

// Security check
if (!defined('ABSPATH')) {
    exit;
}

// Check user permissions
if (!current_user_can('manage_options')) {
    wp_die(__('You do not have sufficient permissions to access this page.', 'wheelfy'));
}

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'all';

/**
 * Get all requests from user meta, transients, and posts (for admin)
 */
function wheelfy_admin_get_all_requests($tab = 'all') {
    $all_requests = array();
    
    // 1. Get from user meta (customer_service_requests)
    $users = get_users(array('role' => 'customer', 'number' => -1));
    foreach ($users as $user) {
        $customer_requests = get_user_meta($user->ID, 'customer_service_requests', true);
        if (is_array($customer_requests)) {
            foreach ($customer_requests as $request) {
                if (!isset($request['request_id']) || !isset($request['partner_id'])) {
                    continue;
                }
                $form_data = isset($request['form_data']) ? $request['form_data'] : array();
                $request_type = isset($form_data['request_type']) ? $form_data['request_type'] : 'service';
                $status = isset($request['status']) ? $request['status'] : 'pending';
                $created_at = isset($request['created_at']) ? $request['created_at'] : current_time('mysql');
                
                // Filter by tab
                if ($tab === 'maintenance' && $request_type !== 'maintenance') continue;
                if ($tab === 'sell' && $request_type !== 'sell_car') continue;
                if ($tab === 'pending' && $status !== 'pending') continue;
                if ($tab === 'accepted' && $status !== 'accepted' && $status !== 'waiting_customer_approval') continue;
                if ($tab === 'in_progress' && $status !== 'in_progress') continue;
                if ($tab === 'pending_completion' && $status !== 'pending_completion') continue;
                
                $all_requests[] = array(
                    'source' => 'user_meta',
                    'request_id' => $request['request_id'],
                    'customer_id' => $user->ID,
                    'partner_id' => intval($request['partner_id']),
                    'status' => $status,
                    'request_type' => $request_type,
                    'form_data' => $form_data,
                    'created_at' => $created_at,
                );
            }
        }
    }
    
    // 2. Get from transients (for non-logged-in users)
    global $wpdb;
    $transient_keys = $wpdb->get_col(
        "SELECT option_name FROM {$wpdb->options} 
         WHERE option_name LIKE '_transient_car_accessories_request_%' 
         AND option_name NOT LIKE '%_partner_%'
         ORDER BY option_id DESC LIMIT 500"
    );
    foreach ($transient_keys as $key) {
        // Extract request_id from transient key: _transient_car_accessories_request_{request_id}
        $request_id = str_replace('_transient_car_accessories_request_', '', $key);
        $form_data = get_transient('car_accessories_request_' . $request_id);
        if (is_array($form_data)) {
            $request_type = isset($form_data['request_type']) ? $form_data['request_type'] : 'service';
            $status = isset($form_data['status']) ? $form_data['status'] : 'pending';
            $created_at = isset($form_data['timestamp']) ? $form_data['timestamp'] : current_time('mysql');
            
            // Filter by tab
            if ($tab === 'maintenance' && $request_type !== 'maintenance') continue;
            if ($tab === 'sell' && $request_type !== 'sell_car') continue;
            if ($tab === 'pending' && $status !== 'pending') continue;
            if ($tab === 'accepted' && $status !== 'accepted' && $status !== 'waiting_customer_approval') continue;
            if ($tab === 'in_progress' && $status !== 'in_progress') continue;
            if ($tab === 'pending_completion' && $status !== 'pending_completion') continue;
            
            $all_requests[] = array(
                'source' => 'transient',
                'request_id' => $request_id,
                'customer_id' => isset($form_data['customer_id']) ? intval($form_data['customer_id']) : 0,
                'partner_id' => isset($form_data['partner_id']) ? intval($form_data['partner_id']) : 0,
                'status' => $status,
                'request_type' => $request_type,
                'form_data' => $form_data,
                'created_at' => $created_at,
            );
        }
    }
    
    // 3. Get from posts (legacy requests)
    $post_args = array(
        'post_type' => 'post',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'meta_query' => array(
            array(
                'key' => '_proposal_request_type',
                'compare' => 'EXISTS',
            ),
        ),
    );
    if ($tab === 'maintenance') {
        $post_args['meta_query'][0]['value'] = 'maintenance';
        $post_args['meta_query'][0]['compare'] = '=';
    } elseif ($tab === 'sell') {
        $post_args['meta_query'][0]['value'] = 'sell';
        $post_args['meta_query'][0]['compare'] = '=';
    } elseif ($tab === 'pending') {
        $post_args['meta_query'] = array(
            'relation' => 'AND',
            array('key' => '_proposal_request_type', 'compare' => 'EXISTS'),
            array(
                'relation' => 'OR',
                array('key' => '_proposal_status', 'compare' => 'NOT EXISTS'),
                array('key' => '_proposal_status', 'value' => 'pending', 'compare' => '='),
            ),
        );
    } elseif ($tab === 'accepted') {
        $post_args['meta_query'] = array(
            'relation' => 'AND',
            array('key' => '_proposal_request_type', 'compare' => 'EXISTS'),
            array('key' => '_proposal_status', 'value' => 'accepted', 'compare' => '='),
        );
    } elseif ($tab === 'in_progress') {
        $post_args['meta_query'] = array(
            'relation' => 'AND',
            array('key' => '_proposal_request_type', 'compare' => 'EXISTS'),
            array('key' => '_proposal_status', 'value' => 'in_progress', 'compare' => '='),
        );
    } elseif ($tab === 'pending_completion') {
        $post_args['meta_query'] = array(
            'relation' => 'AND',
            array('key' => '_proposal_request_type', 'compare' => 'EXISTS'),
            array('key' => '_proposal_status', 'value' => 'pending_completion', 'compare' => '='),
        );
    }
    
    $posts = get_posts($post_args);
    foreach ($posts as $post) {
        $request_type = get_post_meta($post->ID, '_proposal_request_type', true);
        $status = get_post_meta($post->ID, '_proposal_status', true) ?: 'pending';
        
        $all_requests[] = array(
            'source' => 'post',
            'post_id' => $post->ID,
            'request_id' => 'post_' . $post->ID,
            'customer_id' => 0,
            'partner_id' => intval(get_post_meta($post->ID, 'partner_id', true)),
            'status' => $status,
            'request_type' => $request_type,
            'form_data' => array(),
            'created_at' => $post->post_date,
        );
    }
    
    // Sort by created_at DESC
    usort($all_requests, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return $all_requests;
}

// Get statistics for all tabs - use new function to get from all sources
$all_requests_list = wheelfy_admin_get_all_requests('all');
$total_requests = count($all_requests_list);

$maintenance_requests_list = wheelfy_admin_get_all_requests('maintenance');
$total_maintenance = count($maintenance_requests_list);

$sell_requests_list = wheelfy_admin_get_all_requests('sell');
$total_sell = count($sell_requests_list);

// Get today's requests
$today = date('Y-m-d');
$total_today = 0;
foreach ($all_requests_list as $req) {
    $req_date = date('Y-m-d', strtotime($req['created_at']));
    if ($req_date === $today) {
        $total_today++;
    }
}

// Get pending requests count - use new function
$pending_requests_list = wheelfy_admin_get_all_requests('pending');
$total_pending = count($pending_requests_list);

// Get accepted requests count - use new function
$accepted_requests_list = wheelfy_admin_get_all_requests('accepted');
$total_accepted = count($accepted_requests_list);
?>

<style>
.wheelfy-admin-request {
    margin: 20px 20px 0 0;
}

.wheelfy-admin-header {
    margin-bottom: 20px;
}

.wheelfy-admin-header h1 {
    font-size: 23px;
    font-weight: 400;
    margin: 0;
    padding: 9px 0 4px 0;
    line-height: 1.3;
}

.wheelfy-admin-header .description {
    margin: 0;
    color: #646970;
    font-size: 13px;
}

.wheelfy-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.wheelfy-kpi-card {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 8px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.kpi-icon {
    width: 56px;
    height: 56px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.kpi-content {
    flex: 1;
}

.kpi-label {
    font-size: 13px;
    color: #646970;
    margin-bottom: 4px;
}

.kpi-value {
    font-size: 28px;
    font-weight: 600;
    color: #1d2327;
    line-height: 1.2;
}

.wheelfy-subscription-tabs {
    margin: 0;
    padding: 0;
    border-bottom: 1px solid #c3c4c7;
}

.wheelfy-subscription-tabs .nav-tab {
    margin-left: 0;
    margin-bottom: -1px;
}

.wheelfy-subscription-tabs .nav-tab-active {
    border-bottom-color: #fff;
    background: #fff;
}

.wheelfy-dashboard-card {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
    margin-top: 20px;
    margin-bottom: 20px;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 20px;
    border-bottom: 1px solid #c3c4c7;
    flex-wrap: wrap;
    gap: 16px;
}

.header-filters {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.search-input {
    padding: 6px 12px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
    font-size: 14px;
    min-width: 200px;
}

.card-header h2 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 4px 0;
    color: #1d2327;
}

.card-description {
    font-size: 13px;
    color: #646970;
    margin: 0;
}

.card-body {
    padding: 0;
}

@media (max-width: 782px) {
    .wheelfy-kpi-grid {
        grid-template-columns: 1fr;
    }
    
    .card-header {
        flex-direction: column;
        gap: 12px;
    }
}

/* Request Details Modal Styles */
.wheelfy-request-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    z-index: 100000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.wheelfy-request-modal-overlay.active {
    display: flex;
}

.wheelfy-request-modal {
    background: #fff;
    border-radius: 4px;
    max-width: 800px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    border: 1px solid #c3c4c7;
    position: relative;
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.wheelfy-request-modal-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #c3c4c7;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff;
    border-radius: 4px 4px 0 0;
}

.wheelfy-request-modal-header h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #1d2327;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.wheelfy-request-modal-close {
    background: transparent;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #646970;
    padding: 4px;
    line-height: 1;
    border-radius: 4px;
    transition: all 0.2s;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.wheelfy-request-modal-close:hover {
    background: #f0f0f1;
    color: #1d2327;
}

.wheelfy-request-modal-body {
    padding: 2rem;
}

.wheelfy-request-modal-section {
    margin-bottom: 2rem;
}

.wheelfy-request-modal-section:last-child {
    margin-bottom: 0;
}

.wheelfy-request-modal-section-title {
    font-size: 16px;
    font-weight: 600;
    color: #1d2327;
    margin: 0 0 1rem 0;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #c3c4c7;
}

.wheelfy-request-modal-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
}

.wheelfy-request-modal-info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.wheelfy-request-modal-info-label {
    font-size: 13px;
    font-weight: 600;
    color: #646970;
    margin-bottom: 4px;
}

.wheelfy-request-modal-info-value {
    font-size: 14px;
    color: #1d2327;
    font-weight: 400;
}

.wheelfy-request-modal-info-value a {
    color: #2271b1;
    text-decoration: none;
}

.wheelfy-request-modal-info-value a:hover {
    color: #135e96;
    text-decoration: underline;
}

.wheelfy-request-modal-badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.wheelfy-request-modal-badge.maintenance {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #a5d6a7;
}

.wheelfy-request-modal-badge.sell {
    background: #fff3e0;
    color: #e65100;
    border: 1px solid #ffcc80;
}

.wheelfy-request-modal-description {
    background: #f6f7f7;
    padding: 12px;
    border-radius: 4px;
    border-left: 4px solid #2271b1;
    color: #1d2327;
    line-height: 1.6;
    white-space: pre-wrap;
    font-size: 14px;
}

.wheelfy-request-modal-full-width {
    grid-column: 1 / -1;
}

.wheelfy-request-modal-photos {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.wheelfy-request-modal-photo-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: 0.5rem;
    overflow: hidden;
    border: 2px solid #e5e7eb;
    cursor: pointer;
    transition: all 0.2s ease;
}

.wheelfy-request-modal-photo-item:hover {
    border-color: #2271b1;
    transform: translateY(-2px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.wheelfy-request-modal-photo-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.wheelfy-request-modal-photo-lightbox {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.9);
    z-index: 100001;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.wheelfy-request-modal-photo-lightbox.active {
    display: flex;
}

.wheelfy-request-modal-photo-lightbox img {
    max-width: 90%;
    max-height: 90%;
    object-fit: contain;
}

.wheelfy-request-modal-photo-lightbox-close {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    font-size: 2rem;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}

.wheelfy-request-modal-photo-lightbox-close:hover {
    background: rgba(255, 255, 255, 0.3);
}

@media (max-width: 768px) {
    .wheelfy-request-modal-info-grid {
        grid-template-columns: 1fr;
    }
    
    .wheelfy-request-modal {
        margin: 10px;
        max-height: 95vh;
    }
    
    .wheelfy-request-modal-body {
        padding: 1.5rem;
    }
}
</style>

<div class="wrap wheelfy-admin-request">
    <!-- Header -->
    <div class="wheelfy-admin-header">
        <h1 class="wp-heading-inline"><?php _e('Request Management', 'wheelfy'); ?></h1>
        <p class="description"><?php _e('Manage all proposal requests and submissions from customers', 'wheelfy'); ?></p>
    </div>
    <hr class="wp-header-end">

    <!-- KPI Cards -->
    <div class="wheelfy-kpi-grid">
        <div class="wheelfy-kpi-card">
            <div class="kpi-icon" style="background: #e3f2fd; color: #1976d2;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <div class="kpi-content">
                <div class="kpi-label"><?php _e('Total Requests', 'wheelfy'); ?></div>
                <div class="kpi-value"><?php echo number_format($total_requests); ?></div>
            </div>
        </div>

        <div class="wheelfy-kpi-card">
            <div class="kpi-icon" style="background: #e8f5e9; color: #388e3c;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
            <div class="kpi-content">
                <div class="kpi-label"><?php _e('Maintenance Requests', 'wheelfy'); ?></div>
                <div class="kpi-value"><?php echo number_format($total_maintenance); ?></div>
            </div>
        </div>

        <div class="wheelfy-kpi-card">
            <div class="kpi-icon" style="background: #fff3e0; color: #f57c00;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"></path>
                    <circle cx="7" cy="17" r="2"></circle>
                    <path d="M9 17h6"></path>
                    <circle cx="17" cy="17" r="2"></circle>
                </svg>
            </div>
            <div class="kpi-content">
                <div class="kpi-label"><?php _e('Sell Car Requests', 'wheelfy'); ?></div>
                <div class="kpi-value"><?php echo number_format($total_sell); ?></div>
            </div>
        </div>

        <div class="wheelfy-kpi-card">
            <div class="kpi-icon" style="background: #f3e5f5; color: #7b1fa2;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M12 6v6l4 2"></path>
                </svg>
            </div>
            <div class="kpi-content">
                <div class="kpi-label"><?php _e('Today\'s Requests', 'wheelfy'); ?></div>
                <div class="kpi-value"><?php echo number_format($total_today); ?></div>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <nav class="nav-tab-wrapper wheelfy-subscription-tabs">
        <a href="<?php echo esc_url(add_query_arg('tab', 'all', admin_url('admin.php?page=wheelfy-request'))); ?>" 
           class="nav-tab <?php echo $current_tab === 'all' ? 'nav-tab-active' : ''; ?>" 
           data-tab="all">
            <?php _e('All Requests', 'wheelfy'); ?> (<?php echo number_format($total_requests); ?>)
        </a>
        <a href="<?php echo esc_url(add_query_arg('tab', 'in_progress', admin_url('admin.php?page=wheelfy-request'))); ?>" 
           class="nav-tab <?php echo $current_tab === 'in_progress' ? 'nav-tab-active' : ''; ?>" 
           data-tab="in_progress">
            <?php _e('In Progress', 'wheelfy'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg('tab', 'pending_completion', admin_url('admin.php?page=wheelfy-request'))); ?>" 
           class="nav-tab <?php echo $current_tab === 'pending_completion' ? 'nav-tab-active' : ''; ?>" 
           data-tab="pending_completion">
            <?php _e('Pending Completion', 'wheelfy'); ?>
        </a>
        <a href="<?php echo esc_url(add_query_arg('tab', 'maintenance', admin_url('admin.php?page=wheelfy-request'))); ?>" 
           class="nav-tab <?php echo $current_tab === 'maintenance' ? 'nav-tab-active' : ''; ?>" 
           data-tab="maintenance">
            <?php _e('Maintenance Requests', 'wheelfy'); ?> (<?php echo number_format($total_maintenance); ?>)
        </a>
        <a href="<?php echo esc_url(add_query_arg('tab', 'sell', admin_url('admin.php?page=wheelfy-request'))); ?>" 
           class="nav-tab <?php echo $current_tab === 'sell' ? 'nav-tab-active' : ''; ?>" 
           data-tab="sell">
            <?php _e('Sell Car Requests', 'wheelfy'); ?> (<?php echo number_format($total_sell); ?>)
        </a>
    </nav>

    <div class="wheelfy-dashboard-card">
        <div class="card-header">
            <div>
                <h2>
                    <?php 
                    if ($current_tab === 'pending') {
                        _e('Pending Requests', 'wheelfy');
                    } elseif ($current_tab === 'accepted') {
                        _e('Accepted Requests', 'wheelfy');
                    } elseif ($current_tab === 'maintenance') {
                        _e('Maintenance Requests', 'wheelfy');
                    } elseif ($current_tab === 'sell') {
                        _e('Sell Car Requests', 'wheelfy');
                    } else {
                        _e('All Requests', 'wheelfy');
                    }
                    ?>
                </h2>
                <p class="card-description">
                    <?php 
                    if ($current_tab === 'pending') {
                        _e('Review and manage pending customer requests', 'wheelfy');
                    } elseif ($current_tab === 'accepted') {
                        _e('View all accepted customer requests', 'wheelfy');
                    } elseif ($current_tab === 'in_progress') {
                        _e('View requests that are currently being worked on by partners', 'wheelfy');
                    } elseif ($current_tab === 'pending_completion') {
                        _e('Review and confirm completed requests from partners', 'wheelfy');
                    } elseif ($current_tab === 'maintenance') {
                        _e('Manage car maintenance service requests from customers', 'wheelfy');
                    } elseif ($current_tab === 'sell') {
                        _e('Manage car selling requests from customers', 'wheelfy');
                    } else {
                        _e('View and manage all customer requests and submissions', 'wheelfy');
                    }
                    ?>
                </p>
            </div>
            <div class="header-filters">
                <input type="text" id="search-requests" class="search-input" placeholder="<?php esc_attr_e('Search requests...', 'wheelfy'); ?>">
            </div>
        </div>
        <div class="card-body">
        <?php
        // Get requests from all sources (user meta, transients, posts)
        $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $per_page = 20;
        $all_requests_data = wheelfy_admin_get_all_requests($current_tab);
        $total_items = count($all_requests_data);
        $offset = ($paged - 1) * $per_page;
        $requests = array_slice($all_requests_data, $offset, $per_page);
        
        if (!empty($requests)) :
        ?>
            <table class="wp-list-table widefat fixed striped table-view-list">
                <thead>
                    <tr>
                        <th><?php _e('Date', 'wheelfy'); ?></th>
                        <th><?php _e('Name', 'wheelfy'); ?></th>
                        <th><?php _e('Car Details', 'wheelfy'); ?></th>
                        <th><?php _e('Request Type', 'wheelfy'); ?></th>
                        <th><?php _e('Status', 'wheelfy'); ?></th>
                        <th><?php _e('Email', 'wheelfy'); ?></th>
                        <th><?php _e('Phone', 'wheelfy'); ?></th>
                        <th><?php _e('Actions', 'wheelfy'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req) : 
                        $form_data = isset($req['form_data']) ? $req['form_data'] : array();
                        $request_type = $req['request_type'];
                        $status = $req['status'];
                        $request_id = $req['request_id'];
                        $customer_id = $req['customer_id'];
                        $partner_id = $req['partner_id'];
                        
                        // Extract data from form_data
                        $full_name = isset($form_data['full_name']) ? $form_data['full_name'] : (isset($form_data['customer_name']) ? $form_data['customer_name'] : '');
                        $email = isset($form_data['email']) ? $form_data['email'] : (isset($form_data['customer_email']) ? $form_data['customer_email'] : '');
                        $phone = isset($form_data['phone']) ? $form_data['phone'] : '';
                        $make = isset($form_data['make']) ? $form_data['make'] : '';
                        $model = isset($form_data['model']) ? $form_data['model'] : '';
                        $year = isset($form_data['year']) ? $form_data['year'] : '';
                        $mileage = isset($form_data['mileage']) ? $form_data['mileage'] : '';
                        $service_description = isset($form_data['service_description']) ? $form_data['service_description'] : (isset($form_data['additional_notes']) ? $form_data['additional_notes'] : '');
                        $car_photos = isset($form_data['car_photos']) ? $form_data['car_photos'] : array();
                        
                        // Get customer name/email if customer_id exists
                        if ($customer_id > 0) {
                            $customer = get_userdata($customer_id);
                            if ($customer) {
                                if (empty($full_name)) $full_name = $customer->display_name ?: $customer->user_login;
                                if (empty($email)) $email = $customer->user_email;
                            }
                        }
                        
                        // Format date
                        $date_display = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($req['created_at']));
                        
                        // Car details string
                        $car_details = '';
                        if ($make && $model && $year) {
                            $car_details = $year . ' ' . $make . ' ' . $model;
                            if ($mileage) {
                                $car_details .= ' (' . number_format($mileage) . ' km)';
                            }
                        } elseif ($service_description) {
                            $car_details = wp_trim_words($service_description, 15);
                        }
                        
                        // Request type label
                        $request_type_label = ($request_type === 'sell_car') ? __('Sell', 'wheelfy') : __('Service', 'wheelfy');
                        
                        // Status label
                        $status_label = ucfirst($status);
                        if ($status === 'waiting_customer_approval') {
                            $status_label = __('Waiting Approval', 'wheelfy');
                        } elseif ($status === 'pending_completion') {
                            $status_label = __('Pending Completion', 'wheelfy');
                        }
                        $status_class = ($status === 'accepted' || $status === 'waiting_customer_approval') ? 'accepted' : 'pending';
                    ?>
                        <tr>
                            <td><?php echo esc_html($date_display); ?></td>
                            <td><strong><?php echo esc_html($full_name ?: 'N/A'); ?></strong></td>
                            <td><?php echo esc_html($car_details ?: 'N/A'); ?></td>
                            <td><span class="badge"><?php echo esc_html($request_type_label); ?></span></td>
                            <td>
                                <?php 
                                $status_class = '';
                                $status_text = '';
                                if ($status === 'accepted' || $status === 'waiting_customer_approval') {
                                    $status_class = 'background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7;';
                                    $status_text = ($status === 'waiting_customer_approval') ? __('Waiting Approval', 'wheelfy') : __('Accepted', 'wheelfy');
                                } elseif ($status === 'in_progress') {
                                    $status_class = 'background: #fff9c4; color: #f57f17; border: 1px solid #fdd835;';
                                    $status_text = __('In Progress', 'wheelfy');
                                } elseif ($status === 'pending_completion') {
                                    $status_class = 'background: #e3f2fd; color: #1976d2; border: 1px solid #90caf9;';
                                    $status_text = __('Pending Completion', 'wheelfy');
                                } elseif ($status === 'complete' || $status === 'completed') {
                                    $status_class = 'background: #f3e5f5; color: #7b1fa2; border: 1px solid #ce93d8;';
                                    $status_text = __('Completed', 'wheelfy');
                                } else {
                                    $status_class = 'background: #fff3e0; color: #f57c00; border: 1px solid #ffcc80;';
                                    $status_text = __('Pending', 'wheelfy');
                                }
                                ?>
                                <span class="badge" style="display: inline-block; padding: 0.375rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($email ?: 'N/A'); ?></td>
                            <td><?php echo esc_html($phone ?: 'N/A'); ?></td>
                            <td>
                                <div style="display: flex; gap: 5px; align-items: center; flex-wrap: wrap;">
                                <button type="button" 
                                        class="button button-small view-request-btn" 
                                        data-request-id="<?php echo esc_attr($request_id); ?>"
                                        data-source="<?php echo esc_attr($req['source']); ?>"
                                        data-request-data='<?php 
                                            echo esc_attr(json_encode(array(
                                                'request_id' => $request_id,
                                                'source' => $req['source'],
                                                'full_name' => $full_name,
                                                'email' => $email,
                                                'phone' => $phone,
                                                'request_type' => $request_type,
                                                'make' => $make,
                                                'model' => $model,
                                                'year' => $year,
                                                'mileage' => $mileage,
                                                'service_description' => $service_description,
                                                'form_data' => $form_data,
                                                'date' => $date_display
                                            )));
                                        ?>'>
                                    View
                                </button>
                                    <?php if ($status === 'pending') : ?>
                                    <button type="button" 
                                            class="button button-small button-primary accept-request-btn" 
                                            data-request-id="<?php echo esc_attr($request_id); ?>"
                                            data-source="<?php echo esc_attr($req['source']); ?>"
                                            data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                            title="Accept Request">
                                        Accept
                                    </button>
                                    <?php elseif ($status === 'pending_completion') : ?>
                                    <span class="button button-small" style="background: #f0f6fc; color: #0073aa; border-color: #c3c4c7; cursor: default;" title="Customer will confirm this request">
                                        ⏳ Waiting for Customer
                                    </span>
                                    <?php endif; ?>
                                    <?php if ($request_type === 'sell_car') : ?>
                                    <button type="button" 
                                            class="button button-small override-request-btn" 
                                            data-request-id="<?php echo esc_attr($request_id); ?>"
                                            data-source="<?php echo esc_attr($req['source']); ?>"
                                            data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                            style="background: #fdf2f2; color: #9b1c1c; border-color: #f8b4b4;"
                                            title="Override Status/Price">
                                        Override
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" 
                                            class="button button-small delete-request-btn" 
                                            data-request-id="<?php echo esc_attr($request_id); ?>"
                                            data-source="<?php echo esc_attr($req['source']); ?>"
                                            style="color: #b32d2e; border-color: #b32d2e;"
                                            title="Delete Request">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php 
            $total_pages = ceil($total_items / $per_page);
            if ($total_pages > 1) : ?>
                <div class="tablenav">
                    <div class="tablenav-pages" style="margin-top: 12px;">
                        <?php
                        $base_url = add_query_arg(
                            array(
                                'page' => isset($_GET['page']) ? sanitize_text_field($_GET['page']) : '',
                                'tab' => $current_tab,
                                'paged' => '%#%',
                            ),
                            admin_url('admin.php')
                        );
                        echo paginate_links(array(
                            'base' => $base_url,
                            'format' => '',
                            'current' => $paged,
                            'total' => $total_pages,
                            'prev_text' => __('‹ Prev', 'wheelfy'),
                            'next_text' => __('Next ›', 'wheelfy'),
                        ));
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div style="padding: 40px 20px; text-align: center; color: #646970;">
                <p style="font-size: 14px; margin: 0;">
                    <?php 
                    if ($current_tab === 'pending') {
                        _e('No pending requests found.', 'wheelfy');
                    } elseif ($current_tab === 'accepted') {
                        _e('No accepted requests found.', 'wheelfy');
                    } else {
                        _e('No requests found.', 'wheelfy');
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>
        </div>
    </div>
</div>

<!-- Request Details Modal -->
<div id="wheelfy-request-modal" class="wheelfy-request-modal-overlay">
    <div class="wheelfy-request-modal">
        <div class="wheelfy-request-modal-header">
            <h2>
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Request Details
            </h2>
            <button type="button" class="wheelfy-request-modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="wheelfy-request-modal-body" id="wheelfy-request-modal-body">
            <!-- Content will be populated by JavaScript -->
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('wheelfy-request-modal');
    const modalBody = document.getElementById('wheelfy-request-modal-body');
    const closeBtn = document.querySelector('.wheelfy-request-modal-close');

    // Helper function to escape HTML
    function escapeHtml(text) {
        if (!text) return 'N/A';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function openModal(data) {
        const requestData = typeof data === 'string' ? JSON.parse(data) : data;
        
        let html = '';
        
        // Contact Information Section
        html += '<div class="wheelfy-request-modal-section">';
        html += '<h3 class="wheelfy-request-modal-section-title">Contact Information</h3>';
        html += '<div class="wheelfy-request-modal-info-grid">';
        html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Full Name</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(requestData.full_name || 'N/A') + '</span></div>';
        html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Email</span><span class="wheelfy-request-modal-info-value"><a href="mailto:' + escapeHtml(requestData.email || '') + '">' + escapeHtml(requestData.email || 'N/A') + '</a></span></div>';
        html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Phone</span><span class="wheelfy-request-modal-info-value"><a href="tel:' + escapeHtml(requestData.phone || '') + '">' + escapeHtml(requestData.phone || 'N/A') + '</a></span></div>';
        if (requestData.location) {
            html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Location</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(requestData.location) + '</span></div>';
        }
        html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Request Type</span><span class="wheelfy-request-modal-info-value"><span class="wheelfy-request-modal-badge ' + escapeHtml(requestData.request_type || '') + '">' + (requestData.request_type ? escapeHtml(requestData.request_type.charAt(0).toUpperCase() + requestData.request_type.slice(1)) : 'N/A') + '</span></span></div>';
        html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Submitted Date</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(requestData.date || 'N/A') + '</span></div>';
        html += '</div></div>';
        
        // Car Details Section - use form_data if available
        const formData = requestData.form_data || {};
        const make = requestData.make || formData.make || '';
        const model = requestData.model || formData.model || '';
        const year = requestData.year || formData.year || '';
        const mileage = requestData.mileage || formData.mileage || '';
        const fuelType = formData.fuel_type || '';
        const licensePlate = formData.license_plate || '';
        
        if (make || model || year) {
            html += '<div class="wheelfy-request-modal-section">';
            html += '<h3 class="wheelfy-request-modal-section-title">Car Details</h3>';
            html += '<div class="wheelfy-request-modal-info-grid">';
            html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Brand</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(make || 'N/A') + '</span></div>';
            html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Model</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(model || 'N/A') + '</span></div>';
            html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Year</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(year || 'N/A') + '</span></div>';
            if (fuelType) {
                html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Fuel Type</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(fuelType) + '</span></div>';
            }
            if (mileage) {
                html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Mileage</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(mileage) + ' km</span></div>';
            }
            if (licensePlate) {
                html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">License Plate</span><span class="wheelfy-request-modal-info-value">' + escapeHtml(licensePlate) + '</span></div>';
            }
            html += '</div></div>';
        }
        
        // Service/Request Details Section
        const serviceDesc = requestData.service_description || formData.service_description || formData.additional_notes || '';
        const requestType = requestData.request_type || formData.request_type || '';
        if (serviceDesc) {
            html += '<div class="wheelfy-request-modal-section">';
            html += '<h3 class="wheelfy-request-modal-section-title">' + (requestType === 'sell_car' ? 'Additional Details' : 'Service Information') + '</h3>';
            html += '<div class="wheelfy-request-modal-info-item"><span class="wheelfy-request-modal-info-label">Description</span><div class="wheelfy-request-modal-description">' + escapeHtml(serviceDesc) + '</div></div>';
            html += '</div>';
        }
        
        // Car Photos Section (for sell requests)
        const carPhotos = requestData.car_photos || formData.car_photos || [];
        if (requestType === 'sell_car' && carPhotos.length > 0) {
            html += '<div class="wheelfy-request-modal-section">';
            html += '<h3 class="wheelfy-request-modal-section-title">Car Photos</h3>';
            html += '<div class="wheelfy-request-modal-photos">';
            carPhotos.forEach(function(photo, index) {
                let photoUrl = '';
                let fullUrl = '';
                if (typeof photo === 'number') {
                    // Attachment ID - use WordPress attachment URL
                    photoUrl = '<?php echo admin_url("admin-ajax.php"); ?>?action=wheelfy_get_attachment_url&attachment_id=' + photo + '&size=medium';
                    fullUrl = '<?php echo admin_url("admin-ajax.php"); ?>?action=wheelfy_get_attachment_url&attachment_id=' + photo + '&size=full';
                } else if (typeof photo === 'object') {
                    photoUrl = photo.url || photo.medium_url || '';
                    fullUrl = photo.full_url || photo.url || photoUrl;
                }
                if (photoUrl) {
                    html += '<div class="wheelfy-request-modal-photo-item" data-full-url="' + escapeHtml(fullUrl) + '">';
                    html += '<img src="' + escapeHtml(photoUrl) + '" alt="Car Photo ' + (index + 1) + '" />';
                    html += '</div>';
                }
            });
            html += '</div>';
            html += '</div>';
        }

        modalBody.innerHTML = html;
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Add photo lightbox functionality
        const photoItems = modalBody.querySelectorAll('.wheelfy-request-modal-photo-item');
        photoItems.forEach(function(item) {
            item.addEventListener('click', function() {
                const fullUrl = this.getAttribute('data-full-url');
                if (fullUrl) {
                    openPhotoLightbox(fullUrl);
                }
            });
        });
    }
    
    function openPhotoLightbox(imageUrl) {
        let lightbox = document.getElementById('wheelfy-request-photo-lightbox');
        if (!lightbox) {
            lightbox = document.createElement('div');
            lightbox.id = 'wheelfy-request-photo-lightbox';
            lightbox.className = 'wheelfy-request-modal-photo-lightbox';
            lightbox.innerHTML = '<img src="" alt="Car Photo" /><button type="button" class="wheelfy-request-modal-photo-lightbox-close">&times;</button>';
            document.body.appendChild(lightbox);
            
            const closeBtn = lightbox.querySelector('.wheelfy-request-modal-photo-lightbox-close');
            closeBtn.addEventListener('click', function() {
                lightbox.classList.remove('active');
                document.body.style.overflow = '';
            });
            
            lightbox.addEventListener('click', function(e) {
                if (e.target === lightbox) {
                    lightbox.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && lightbox.classList.contains('active')) {
                    lightbox.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        }
        
        lightbox.querySelector('img').src = imageUrl;
        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        modalBody.innerHTML = '';
    }

    // Event listeners - use event delegation for dynamically loaded buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.view-request-btn')) {
            e.preventDefault();
            const btn = e.target.closest('.view-request-btn');
            const data = btn.getAttribute('data-request-data');
            openModal(data);
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    // Close on overlay click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) {
            closeModal();
        }
    });
    
    // Handle Accept Request - use event delegation
    document.addEventListener('click', function(e) {
        if (e.target.closest('.accept-request-btn')) {
            e.preventDefault();
            e.stopPropagation();
            
            const btn = e.target.closest('.accept-request-btn');
            const requestId = btn.getAttribute('data-request-id');
            const source = btn.getAttribute('data-source');
            const partnerId = btn.getAttribute('data-partner-id');
            const row = btn.closest('tr');
            
            if (!confirm('Are you sure you want to accept this request?')) {
                return;
            }
            
            // Disable button during request
            btn.disabled = true;
            btn.textContent = 'Processing...';
            
            // Send AJAX request
            const formData = new FormData();
            formData.append('action', 'wheelfy_accept_request');
            formData.append('request_id', requestId);
            formData.append('source', source);
            formData.append('partner_id', partnerId);
            formData.append('nonce', '<?php echo wp_create_nonce("wheelfy_request_action"); ?>');
            
            const ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url("admin-ajax.php"); ?>';
            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    row.style.opacity = '0.7';
                    row.style.backgroundColor = '#e8f5e9';
                    btn.textContent = 'Accepted';
                    btn.classList.remove('button-primary');
                    btn.classList.add('button-secondary');
                    btn.disabled = true;
                    
                    // Show success message
                    if (data.data && data.data.message) {
                        alert(data.data.message);
                    }
                    
                    // Reload page after 1 second to refresh data
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                } else {
                    alert(data.data && data.data.message ? data.data.message : 'Failed to accept request. Please try again.');
                    btn.disabled = false;
                    btn.textContent = 'Accept';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                btn.disabled = false;
                btn.textContent = 'Accept';
            });
        }
    });
    
    // Handle Confirm Completion
    document.querySelectorAll('.confirm-completion-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const postId = this.getAttribute('data-post-id');
            const row = this.closest('tr');
            const button = this;
            
            if (!confirm('Are you sure you want to confirm this request as completed? The customer will be notified.')) {
                return;
            }
            
            // Disable button during request
            button.disabled = true;
            button.textContent = 'Processing...';
            
            // Send AJAX request
            const formData = new FormData();
            formData.append('action', 'wheelfy_confirm_completion');
            formData.append('post_id', postId);
            formData.append('nonce', '<?php echo wp_create_nonce("wheelfy_request_action"); ?>');
            
            fetch(ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    row.style.opacity = '0.7';
                    row.style.backgroundColor = '#f3e5f5';
                    button.textContent = 'Completed';
                    button.classList.remove('button-primary');
                    button.classList.add('button-secondary');
                    button.disabled = true;
                    
                    // Update status badge
                    const statusCell = row.querySelector('td:nth-child(5)');
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="badge" style="display: inline-block; padding: 0.375rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; background: #f3e5f5; color: #7b1fa2; border: 1px solid #ce93d8;">Completed</span>';
                    }
                    
                    // Show success message
                    if (data.data && data.data.message) {
                        alert(data.data.message);
                    }
                    
                    // Reload page after 1 second to refresh data
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                } else {
                    alert(data.data && data.data.message ? data.data.message : 'Failed to confirm completion. Please try again.');
                    button.disabled = false;
                    button.textContent = '✓ Confirm Completion';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                button.disabled = false;
                button.textContent = '✓ Confirm Completion';
            }
        });
    });

    // Admin Override Handler
    document.addEventListener('click', function(e) {
        let overrideBtn = null;
        if (e.target.classList && e.target.classList.contains('override-request-btn')) {
            overrideBtn = e.target;
        } else if (e.target.closest) {
            overrideBtn = e.target.closest('.override-request-btn');
        }

        if (overrideBtn) {
            const requestId = overrideBtn.getAttribute('data-request-id');
            const partnerId = overrideBtn.getAttribute('data-partner-id');
            const source = overrideBtn.getAttribute('data-source');

            const newStatus = prompt('Enter new status (accepted, in_progress, completed, rejected):', 'completed');
            if (!newStatus) return;

            let finalPrice = '';
            if (newStatus === 'completed') {
                finalPrice = prompt('Enter final sale price (optional):', '');
            }

            if (!confirm(`Are you sure you want to override request ${requestId} to ${newStatus}?`)) {
                return;
            }

            overrideBtn.disabled = true;
            const originalText = overrideBtn.innerHTML;
            overrideBtn.innerHTML = 'Updating...';

            const formData = new FormData();
            formData.append('action', 'wheelfy_admin_override_sell_car_status');
            formData.append('nonce', '<?php echo wp_create_nonce("wheelfy_nonce"); ?>');
            formData.append('request_id', requestId);
            formData.append('partner_id', partnerId);
            formData.append('status', newStatus);
            if (finalPrice) {
                formData.append('final_sale_price', finalPrice);
            }

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Request overridden successfully.');
                    location.reload();
                } else {
                    alert(data.data.message || 'Error overriding request.');
                    overrideBtn.disabled = false;
                    overrideBtn.innerHTML = originalText;
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred.');
                overrideBtn.disabled = false;
                overrideBtn.innerHTML = originalText;
            });
        }
    });
    
    // Handle Delete Request - use event delegation
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-request-btn')) {
            e.preventDefault();
            e.stopPropagation();
            
            const btn = e.target.closest('.delete-request-btn');
            const requestId = btn.getAttribute('data-request-id');
            const source = btn.getAttribute('data-source');
            const row = btn.closest('tr');
            
            if (!confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
                return;
            }
            
            // Disable button during request
            btn.disabled = true;
            btn.textContent = 'Deleting...';
            
            // Send AJAX request
            const formData = new FormData();
            formData.append('action', 'wheelfy_delete_request');
            formData.append('request_id', requestId);
            formData.append('source', source);
            formData.append('nonce', '<?php echo wp_create_nonce("wheelfy_request_action"); ?>');
            
            const ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url("admin-ajax.php"); ?>';
            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Animate row removal
                    row.style.transition = 'opacity 0.3s ease';
                    row.style.opacity = '0';
                    
                    setTimeout(function() {
                        row.remove();
                        
                        // Check if table is empty
                        const tbody = document.querySelector('.wp-list-table tbody');
                        if (tbody && tbody.children.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="8" style="padding: 40px 20px; text-align: center; color: #646970;"><p style="font-size: 14px; margin: 0;">No requests found.</p></td></tr>';
                        }
                        // Reload page to refresh counts
                        window.location.reload();
                    }, 300);
                } else {
                    alert(data.data && data.data.message ? data.data.message : 'Failed to delete request. Please try again.');
                    btn.disabled = false;
                    btn.textContent = 'Delete';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                btn.disabled = false;
                btn.textContent = 'Delete';
            });
        }
    });
    
    // Fix search to work without jQuery dependency (fallback to vanilla JS)
    const searchInput = document.getElementById('search-requests');
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            const searchTerm = this.value.trim().toLowerCase();
            
            const table = document.querySelector('.table-view-list tbody');
            if (!table) return;
            
            const rows = table.querySelectorAll('tr');
            
            if (searchTerm.length < 2) {
                // Show all rows
                rows.forEach(row => {
                    row.style.display = '';
                });
                return;
            }
            
            searchTimeout = setTimeout(function() {
                rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    if (cells.length < 7) return;
                    
                    const name = (cells[1].textContent || '').toLowerCase();
                    const carDetails = (cells[2].textContent || '').toLowerCase();
                    const requestType = (cells[3].textContent || '').toLowerCase();
                    const email = (cells[5].textContent || '').toLowerCase();
                    const phone = (cells[6].textContent || '').toLowerCase();
                    
                    const fullText = (name + ' ' + carDetails + ' ' + requestType + ' ' + email + ' ' + phone).toLowerCase();
                    
                    if (fullText.indexOf(searchTerm) > -1) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }, 300);
        });
    }
    
    // Search functionality with autocomplete/suggestions (jQuery version - kept for compatibility)
    let searchTimeout;
    const $searchInput = jQuery('#search-requests');
    const $searchWrapper = $searchInput.parent();
    
    // Create suggestions dropdown
    if (jQuery('#search-suggestions').length === 0) {
        $searchWrapper.css('position', 'relative');
        $searchWrapper.append('<div id="search-suggestions" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #8c8f94;border-top:none;border-radius:0 0 4px 4px;max-height:300px;overflow-y:auto;z-index:1000;box-shadow:0 2px 8px rgba(0,0,0,0.1);"></div>');
    }
    
    const $suggestions = jQuery('#search-suggestions');
    
    $searchInput.on('keyup', function(e) {
        clearTimeout(searchTimeout);
        const searchTerm = jQuery(this).val().trim();
        
        // Clear suggestions if less than 2 characters
        if (searchTerm.length < 2) {
            $suggestions.hide().empty();
            // Show all rows
            jQuery('.table-view-list tbody tr').show();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            const searchLower = searchTerm.toLowerCase();
            const table = jQuery('.table-view-list tbody');
            const matches = [];
            
            table.find('tr').each(function() {
                const $row = jQuery(this);
                const name = $row.find('td:nth-child(2) strong').text().toLowerCase();
                const carDetails = $row.find('td:nth-child(3)').text().toLowerCase();
                const requestType = $row.find('td:nth-child(4)').text().toLowerCase();
                const email = $row.find('td:nth-child(6)').text().toLowerCase();
                const phone = $row.find('td:nth-child(7)').text().toLowerCase();
                const fullText = (name + ' ' + carDetails + ' ' + requestType + ' ' + email + ' ' + phone).toLowerCase();
                
                if (fullText.indexOf(searchLower) > -1) {
                    $row.show();
                    matches.push({
                        name: $row.find('td:nth-child(2) strong').text(),
                        carDetails: $row.find('td:nth-child(3)').text(),
                        email: $row.find('td:nth-child(6)').text(),
                        row: $row
                    });
                } else {
                    $row.hide();
                }
            });
            
            // Show suggestions
            if (matches.length > 0 && matches.length <= 10) {
                $suggestions.empty();
                matches.forEach(function(match) {
                    const $suggestion = jQuery('<div class="search-suggestion-item" style="padding:8px 12px;cursor:pointer;border-bottom:1px solid #f0f0f0;"></div>');
                    $suggestion.html('<strong>' + match.name + '</strong><br><small style="color:#666;">' + match.carDetails + ' - ' + match.email + '</small>');
                    
                    $suggestion.on('mouseenter', function() {
                        jQuery(this).css('background', '#f6f7f7');
                    }).on('mouseleave', function() {
                        jQuery(this).css('background', '#fff');
                    });
                    
                    $suggestion.on('click', function() {
                        $searchInput.val(match.name);
                        $suggestions.hide();
                        // Show only this row
                        table.find('tr').hide();
                        match.row.show();
                    });
                    
                    $suggestions.append($suggestion);
                });
                $suggestions.show();
            } else {
                $suggestions.hide();
            }
        }, 300);
    });
    
    // Hide suggestions when clicking outside
    jQuery(document).on('click', function(e) {
        if (!jQuery(e.target).closest('.header-filters').length) {
            $suggestions.hide();
        }
    });
    
    // Clear search
    $searchInput.on('focus', function() {
        if (jQuery(this).val().length >= 2) {
            jQuery(this).trigger('keyup');
        }
    });
})();
</script>
