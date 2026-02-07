<?php
/**
 * Admin Activities Page — site-wide activities with pagination
 *
 * @package Wheelfy
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('administrator')) {
    wp_die(__('You do not have permission to access this page.', 'wheelfy'));
}

require_once get_template_directory() . '/admin/admin-functions.php';

$per_page = 20;
$paged = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
$offset = ($paged - 1) * $per_page;

$result = wheelfy_get_recent_activities($per_page, $offset, true);
$activities = isset($result['items']) ? $result['items'] : array();
$total = isset($result['total']) ? (int) $result['total'] : 0;
$total_pages = $per_page > 0 ? (int) ceil($total / $per_page) : 1;
$base_url = add_query_arg('page', 'wheelfy-activities', admin_url('admin.php'));
?>
<div class="wrap wheelfy-admin-activities">
    <h1 class="wp-heading-inline"><?php _e('Activities', 'wheelfy'); ?></h1>
    <p class="description" style="margin-top:0.5em;"><?php _e('Site-wide activities. Pagination keeps the page fast.', 'wheelfy'); ?></p>
    <hr class="wp-header-end">

    <div class="wheelfy-dashboard-section">
        <div class="activities-list">
            <?php if (!empty($activities)) : ?>
                <?php foreach ($activities as $activity) : ?>
                    <div class="activity-item">
                        <div class="activity-icon activity-<?php echo esc_attr($activity['type']); ?>">
                            <?php echo $activity['icon']; ?>
                        </div>
                        <div class="activity-content">
                            <p class="activity-text"><?php echo esc_html($activity['message']); ?></p>
                            <span class="activity-time"><?php echo esc_html($activity['time']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p class="no-activities"><?php _e('No activities found.', 'wheelfy'); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1) : ?>
            <div class="wheelfy-activities-pagination tablenav bottom" style="margin-top:1.5rem;">
                <div class="tablenav-pages">
                    <span class="displaying-num"><?php echo esc_html(sprintf(_n('%s item', '%s items', $total, 'wheelfy'), number_format_i18n($total))); ?></span>
                    <span class="pagination-links">
                        <?php
                        // Previous
                        if ($paged > 1) {
                            $prev_url = add_query_arg('paged', $paged - 1, $base_url);
                            echo '<a class="prev-page button" href="' . esc_url($prev_url) . '">&laquo;</a> ';
                        } else {
                            echo '<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span> ';
                        }
                        ?>
                        <span class="paging-input">
                            <label for="current-page-selector" class="screen-reader-text"><?php _e('Current page', 'wheelfy'); ?></label>
                            <input class="current-page" id="current-page-selector" type="text" name="paged" value="<?php echo (int) $paged; ?>" size="2" aria-describedby="table-paging" />
                            <span class="tablenav-paging-text">
                                <?php printf(
                                    /* translators: 1: current page, 2: total pages */
                                    _x('of %s', 'paging', 'wheelfy'),
                                    '<span class="total-pages">' . (int) $total_pages . '</span>'
                                ); ?>
                            </span>
                        </span>
                        <?php
                        // Next
                        if ($paged < $total_pages) {
                            $next_url = add_query_arg('paged', $paged + 1, $base_url);
                            echo ' <a class="next-page button" href="' . esc_url($next_url) . '">&raquo;</a>';
                        } else {
                            echo ' <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>';
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.wheelfy-admin-activities .activities-list {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    padding: 20px;
}

.wheelfy-admin-activities .activity-item {
    display: flex;
    align-items: flex-start;
    padding: 16px;
    border-bottom: 1px solid #f0f0f1;
}

.wheelfy-admin-activities .activity-item:last-child {
    border-bottom: none;
}

.wheelfy-admin-activities .activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 16px;
    flex-shrink: 0;
}

.wheelfy-admin-activities .activity-content {
    flex: 1;
}

.wheelfy-admin-activities .activity-text {
    margin: 0 0 4px 0;
    font-size: 14px;
    color: #1d2327;
}

.wheelfy-admin-activities .activity-time {
    font-size: 12px;
    color: #646970;
}

.wheelfy-admin-activities .no-activities {
    padding: 40px;
    text-align: center;
    color: #646970;
    font-size: 14px;
}

.wheelfy-admin-activities .wheelfy-activities-pagination .tablenav-pages {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.wheelfy-admin-activities .wheelfy-activities-pagination .displaying-num {
    margin-right: 0.5rem;
}

.wheelfy-admin-activities .wheelfy-activities-pagination .pagination-links .current-page {
    width: 2.5em;
    text-align: center;
}

.wheelfy-admin-activities .wheelfy-activities-pagination .pagination-links a.button {
    text-decoration: none;
}
</style>

<script>
(function() {
    var inp = document.getElementById('current-page-selector');
    if (!inp) return;
    inp.addEventListener('change', function() {
        var p = parseInt(this.value, 10);
        var total = parseInt(document.querySelector('.total-pages') && document.querySelector('.total-pages').textContent, 10) || 1;
        if (p >= 1 && p <= total) {
            var url = '<?php echo esc_js($base_url); ?>';
            url += (url.indexOf('?') >= 0 ? '&' : '?') + 'paged=' + p;
            window.location = url;
        }
    });
})();
</script>
