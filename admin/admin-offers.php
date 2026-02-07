<?php
/**
 * Admin Offers/Commission Management Page
 * 
 * Shows completed offers/services with calculated commissions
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

global $wpdb;
$table = $wpdb->prefix . 'wheelfy_commission_invoices';

// Handle filters
$type_filter = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : 'all';
$status_filter = isset($_GET['commission_status']) ? sanitize_text_field($_GET['commission_status']) : 'all';
$partner_id_filter = isset($_GET['partner_id']) ? intval($_GET['partner_id']) : 0;
$from_date = isset($_GET['from_date']) ? sanitize_text_field($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? sanitize_text_field($_GET['to_date']) : '';
$search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';

// Build query
$where = array('1=1');
$where_values = array();

if ($type_filter !== 'all') {
    $where[] = 'request_type = %s';
    $where_values[] = $type_filter;
}

if ($status_filter !== 'all') {
    $where[] = 'status = %s';
    $where_values[] = $status_filter;
}

if ($partner_id_filter > 0) {
    $where[] = 'partner_id = %d';
    $where_values[] = $partner_id_filter;
}

if (!empty($from_date)) {
    $where[] = 'DATE(completed_at) >= %s';
    $where_values[] = $from_date;
}

if (!empty($to_date)) {
    $where[] = 'DATE(completed_at) <= %s';
    $where_values[] = $to_date;
}

if (!empty($search)) {
    $where[] = '(request_id LIKE %s OR invoice_number LIKE %s)';
    $search_like = '%' . $wpdb->esc_like($search) . '%';
    $where_values[] = $search_like;
    $where_values[] = $search_like;
}

$where_clause = implode(' AND ', $where);
$where_sql = !empty($where_values) ? $wpdb->prepare($where_clause, $where_values) : $where_clause;

// Get statistics
$stats_query = "SELECT 
    SUM(gross_amount) as total_gross,
    SUM(commission_amount) as total_commission,
    SUM(CASE WHEN request_type = 'service' THEN commission_amount ELSE 0 END) as service_commission,
    SUM(CASE WHEN request_type = 'sell_car' THEN commission_amount ELSE 0 END) as car_sales_commission
    FROM $table WHERE status IN ('due', 'paid')";
$stats = $wpdb->get_row($stats_query);

$total_gross = floatval($stats->total_gross ?? 0);
$total_commission = floatval($stats->total_commission ?? 0);
$service_commission = floatval($stats->service_commission ?? 0);
$car_sales_commission = floatval($stats->car_sales_commission ?? 0);

// Get offers
$offers_query = "SELECT * FROM $table WHERE $where_sql ORDER BY completed_at DESC LIMIT 100";
$offers = $wpdb->get_results($offers_query);

$currency = get_option('wheelfy_currency', 'HUF');
$currency_symbol = get_option('wheelfy_currency_symbol', 'Ft');
?>

<div class="wrap wheelfy-admin-offers">
    <h1 class="wp-heading-inline"><?php _e('Offers', 'wheelfy'); ?></h1>
    <hr class="wp-header-end">

    <!-- Statistics Cards -->
    <div class="wheelfy-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="wheelfy-stat-card" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 0.5rem 0; font-size: 0.875rem; color: #666; text-transform: uppercase;">Total Gross</h3>
            <p style="margin: 0; font-size: 1.75rem; font-weight: bold; color: #333;">
                <?php echo number_format($total_gross, 0, ',', ' ') . ' ' . $currency_symbol; ?>
            </p>
        </div>
        <div class="wheelfy-stat-card" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 0.5rem 0; font-size: 0.875rem; color: #666; text-transform: uppercase;">Commission Due</h3>
            <p style="margin: 0; font-size: 1.75rem; font-weight: bold; color: #e74c3c;">
                <?php 
                $due_query = "SELECT SUM(commission_amount) FROM $table WHERE status = 'due'";
                $due_total = floatval($wpdb->get_var($due_query) ?? 0);
                echo number_format($due_total, 0, ',', ' ') . ' ' . $currency_symbol; 
                ?>
            </p>
        </div>
        <div class="wheelfy-stat-card" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 0.5rem 0; font-size: 0.875rem; color: #666; text-transform: uppercase;">Service Commission</h3>
            <p style="margin: 0; font-size: 1.75rem; font-weight: bold; color: #27ae60;">
                <?php echo number_format($service_commission, 0, ',', ' ') . ' ' . $currency_symbol; ?>
            </p>
        </div>
        <div class="wheelfy-stat-card" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 0.5rem 0; font-size: 0.875rem; color: #666; text-transform: uppercase;">Car Sales Commission</h3>
            <p style="margin: 0; font-size: 1.75rem; font-weight: bold; color: #3498db;">
                <?php echo number_format($car_sales_commission, 0, ',', ' ') . ' ' . $currency_symbol; ?>
            </p>
        </div>
    </div>

    <!-- Filters -->
    <div class="wheelfy-filters" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
        <form method="get" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: end;">
            <input type="hidden" name="page" value="wheelfy-offers">
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('Type', 'wheelfy'); ?></label>
                <select name="type" style="width: 100%; padding: 0.5rem;">
                    <option value="all" <?php selected($type_filter, 'all'); ?>><?php _e('All', 'wheelfy'); ?></option>
                    <option value="service" <?php selected($type_filter, 'service'); ?>><?php _e('Service', 'wheelfy'); ?></option>
                    <option value="sell_car" <?php selected($type_filter, 'sell_car'); ?>><?php _e('Car Sale', 'wheelfy'); ?></option>
                </select>
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('Commission Status', 'wheelfy'); ?></label>
                <select name="commission_status" style="width: 100%; padding: 0.5rem;">
                    <option value="all" <?php selected($status_filter, 'all'); ?>><?php _e('All', 'wheelfy'); ?></option>
                    <option value="due" <?php selected($status_filter, 'due'); ?>><?php _e('Due', 'wheelfy'); ?></option>
                    <option value="paid" <?php selected($status_filter, 'paid'); ?>><?php _e('Paid', 'wheelfy'); ?></option>
                </select>
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('Partner ID', 'wheelfy'); ?></label>
                <input type="number" name="partner_id" value="<?php echo esc_attr($partner_id_filter); ?>" placeholder="e.g. 123" style="width: 100%; padding: 0.5rem;">
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('From', 'wheelfy'); ?></label>
                <input type="date" name="from_date" value="<?php echo esc_attr($from_date); ?>" style="width: 100%; padding: 0.5rem;">
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('To', 'wheelfy'); ?></label>
                <input type="date" name="to_date" value="<?php echo esc_attr($to_date); ?>" style="width: 100%; padding: 0.5rem;">
            </div>
            
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;"><?php _e('Search', 'wheelfy'); ?></label>
                <input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="Partner/Customer/Request ID" style="width: 100%; padding: 0.5rem;">
            </div>
            
            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="button button-primary" style="flex: 1;"><?php _e('Filter', 'wheelfy'); ?></button>
                <a href="<?php echo admin_url('admin.php?page=wheelfy-offers'); ?>" class="button" style="flex: 1; text-align: center; text-decoration: none;"><?php _e('Reset', 'wheelfy'); ?></a>
            </div>
        </form>
    </div>

    <!-- Offers Table -->
    <div class="wheelfy-offers-table" style="background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <h2 style="margin-top: 0;"><?php _e('Completed Offers', 'wheelfy'); ?></h2>
        <p style="color: #666; margin-bottom: 1.5rem;"><?php _e('Each row represents a completed service or car sale with calculated admin commission.', 'wheelfy'); ?></p>
        
        <?php if (empty($offers)) : ?>
            <p><?php _e('No completed offers found.', 'wheelfy'); ?></p>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped" style="width: 100%;">
                <thead>
                    <tr>
                        <th><?php _e('Completed', 'wheelfy'); ?></th>
                        <th><?php _e('Type', 'wheelfy'); ?></th>
                        <th><?php _e('Partner', 'wheelfy'); ?></th>
                        <th><?php _e('Customer', 'wheelfy'); ?></th>
                        <th><?php _e('Details', 'wheelfy'); ?></th>
                        <th><?php _e('Gross', 'wheelfy'); ?></th>
                        <th><?php _e('Commission', 'wheelfy'); ?></th>
                        <th><?php _e('Status', 'wheelfy'); ?></th>
                        <th><?php _e('Actions', 'wheelfy'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($offers as $offer) : 
                        $partner = get_userdata($offer->partner_id);
                        $customer = get_userdata($offer->customer_id);
                        $partner_name = $partner ? ($partner->display_name ?: $partner->user_login) : 'Unknown';
                        $customer_name = $customer ? ($customer->display_name ?: $customer->user_login) : 'Unknown';
                        $partner_email = $partner ? $partner->user_email : '';
                        $customer_email = $customer ? $customer->user_email : '';
                        $business_name = get_user_meta($offer->partner_id, 'business_name', true);
                        $company_tax_id = get_user_meta($offer->partner_id, 'company_tax_id', true);
                        if ($business_name) $partner_name = $business_name;
                    ?>
                        <tr>
                            <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($offer->completed_at)); ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem; font-weight: 600; 
                                    <?php echo $offer->request_type === 'sell_car' ? 'background: #3498db; color: #fff;' : 'background: #27ae60; color: #fff;'; ?>">
                                    <?php echo $offer->request_type === 'sell_car' ? __('Car Sale', 'wheelfy') : __('Service', 'wheelfy'); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo esc_html($partner_name); ?></strong><br>
                                <?php if ($company_tax_id) : ?>
                                    <small style="color: #666;"><?php echo esc_html__('Tax ID:', 'wheelfy') . ' ' . esc_html($company_tax_id); ?></small><br>
                                <?php endif; ?>
                                <small style="color: #666;"><?php echo esc_html($partner_email); ?></small><br>
                                <small style="color: #999;">#<?php echo $offer->partner_id; ?></small>
                            </td>
                            <td>
                                <strong><?php echo esc_html($customer_name); ?></strong><br>
                                <small style="color: #666;"><?php echo esc_html($customer_email); ?></small><br>
                                <small style="color: #999;">#<?php echo $offer->customer_id; ?></small>
                            </td>
                            <td>
                                <strong><?php echo esc_html($offer->request_id); ?></strong><br>
                                <?php 
                                $request_description = wheelfy_get_request_description($offer->request_id, $offer->customer_id);
                                if (!empty($request_description)) : 
                                ?>
                                    <div style="margin-top: 0.5rem; margin-bottom: 0.5rem; color: #333; font-size: 0.875rem; line-height: 1.4;">
                                        <?php echo esc_html(wp_trim_words($request_description, 30)); ?>
                                    </div>
                                <?php endif; ?>
                                <small style="color: #666;">Partner type: <?php echo esc_html($offer->partner_type); ?></small><br>
                                <small style="color: #666;">Plan: <?php echo esc_html(wheelfy_get_offer_plan_display($offer)); ?></small>
                            </td>
                            <td>
                                <strong><?php echo number_format($offer->gross_amount, 0, ',', ' ') . ' ' . $currency_symbol; ?></strong>
                            </td>
                            <td>
                                <strong><?php echo number_format($offer->commission_amount, 0, ',', ' ') . ' ' . $currency_symbol; ?></strong>
                                <?php if ($offer->commission_type === 'percentage' && $offer->commission_rate) : ?>
                                    <br><small style="color: #666;"><?php echo number_format($offer->commission_rate, 1); ?>%</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $plan_slug_normalized = $offer->plan_slug ? strtolower(trim(sanitize_key($offer->plan_slug))) : '';
                                $commission_zero = (floatval($offer->commission_amount) == 0);
                                $rate_zero = (floatval($offer->commission_rate) == 0);
                                $is_exclusive_waiver = ($offer->status === 'waiver') || ($plan_slug_normalized === 'exclusive' && $commission_zero) || ($commission_zero && $rate_zero && $offer->partner_type === 'repair_shop' && $offer->request_type === 'service');
                                $status_display = ucfirst($offer->status);
                                $status_bg = '#e74c3c'; // Default red for 'due'
                                if ($offer->status === 'paid') {
                                    $status_bg = '#27ae60'; // Green for 'paid'
                                    $status_display = __('Paid', 'wheelfy');
                                } elseif ($offer->status === 'waiver' || $is_exclusive_waiver) {
                                    $status_bg = '#95a5a6'; // Gray for 'waiver'
                                    $status_display = __('Waiver', 'wheelfy');
                                } else {
                                    $status_display = __('Due', 'wheelfy');
                                }
                                ?>
                                <span style="padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem; font-weight: 600; background: <?php echo $status_bg; ?>; color: #fff;">
                                    <?php echo esc_html($status_display); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                                    <button class="button button-small download-invoice" data-invoice-id="<?php echo $offer->id; ?>">
                                        <?php _e('Download Invoice', 'wheelfy'); ?>
                                    </button>
                                    <button class="button button-small email-invoice" data-invoice-id="<?php echo $offer->id; ?>">
                                        <?php _e('Email Invoice', 'wheelfy'); ?>
                                    </button>
                                    <?php 
                                    if (!$is_exclusive_waiver && $offer->status === 'due') : 
                                    ?>
                                <button type="button" class="button button-small button-primary mark-paid-invoice" data-invoice-id="<?php echo (int) $offer->id; ?>">
                                    <?php _e('Mark Paid', 'wheelfy'); ?>
                                </button>
                                <?php endif; ?>
                                <?php if ($is_exclusive_waiver) : ?>
                                <span style="font-size: 0.75rem; color: #95a5a6; font-style: italic;"><?php _e('No commission', 'wheelfy'); ?></span>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Download invoice
    $('.download-invoice').on('click', function() {
        var invoiceId = $(this).data('invoice-id');
        var ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
        window.location.href = ajaxUrl + '?action=wheelfy_download_invoice&invoice_id=' + invoiceId + '&nonce=<?php echo wp_create_nonce("wheelfy_download_invoice"); ?>';
    });
    
    // Email invoice
    $('.email-invoice').on('click', function() {
        var invoiceId = $(this).data('invoice-id');
        var button = $(this);
        button.prop('disabled', true).text('<?php _e('Sending...', 'wheelfy'); ?>');
        
        var ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'wheelfy_email_invoice',
                invoice_id: invoiceId,
                nonce: '<?php echo wp_create_nonce("wheelfy_email_invoice"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php _e('Invoice sent successfully!', 'wheelfy'); ?>');
                } else {
                    alert('<?php _e('Error sending invoice.', 'wheelfy'); ?>');
                }
                button.prop('disabled', false).text('<?php _e('Email Invoice', 'wheelfy'); ?>');
            },
            error: function() {
                alert('<?php _e('Error sending invoice.', 'wheelfy'); ?>');
                button.prop('disabled', false).text('<?php _e('Email Invoice', 'wheelfy'); ?>');
            }
        });
    });

    // Mark Paid (admin only) – updates status in DB; partner view updates on next load
    $(document).on('click', '.mark-paid-invoice', function() {
        var btn = $(this);
        var invoiceId = btn.data('invoice-id');
        if (!invoiceId) return;
        if (!confirm('<?php echo esc_js(__('Mark this commission as paid? This will update the status for both Admin and Partner views.', 'wheelfy')); ?>')) {
            return;
        }
        btn.prop('disabled', true).text('<?php _e('Updating...', 'wheelfy'); ?>');
        var ajaxUrl = typeof ajaxurl !== 'undefined' ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'wheelfy_mark_invoice_paid',
                invoice_id: invoiceId,
                nonce: '<?php echo wp_create_nonce("wheelfy_mark_invoice_paid"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    var row = btn.closest('tr');
                    row.find('td').eq(7).html('<span style="padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.875rem; font-weight: 600; background: #27ae60; color: #fff;">Paid</span>');
                    btn.remove();
                } else {
                    alert(response.data && response.data.message ? response.data.message : '<?php _e('Error updating status.', 'wheelfy'); ?>');
                    btn.prop('disabled', false).text('<?php _e('Mark Paid', 'wheelfy'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Error updating status.', 'wheelfy'); ?>');
                btn.prop('disabled', false).text('<?php _e('Mark Paid', 'wheelfy'); ?>');
            }
        });
    });
});
</script>
