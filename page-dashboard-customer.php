<?php
/**
 * Template Name: Customer Dashboard
 *
 * Professional customer profile dashboard shown after login/registration.
 *
 * @package Wheelfy
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Require login
if ( ! is_user_logged_in() ) {
    wp_redirect( wp_login_url( home_url( '/customer-dashboard' ) ) );
    exit;
}

$current_user = wp_get_current_user();

// STRICT: Check user role directly - must be 'customer'
// Customer dashboard is ONLY for customers, not admins or partners
$user_roles = $current_user->roles;

// If user is administrator, redirect to wp-admin
if ( in_array('administrator', $user_roles) ) {
    wp_redirect( admin_url() );
    exit;
}

// If user is partner, redirect to partner dashboard
if ( in_array('partner', $user_roles) ) {
    wp_redirect( home_url( '/partner-dashboard' ) );
    exit;
}

// If user is not customer role, redirect to customer dashboard (fix role)
if ( !in_array('customer', $user_roles) ) {
    // User has wrong role - fix it
    $user = new WP_User($current_user->ID);
    $user->set_role('customer');
    update_user_meta($current_user->ID, 'user_type', 'customer');
}

$user_name    = $current_user->display_name ? $current_user->display_name : $current_user->user_login;
$user_email   = $current_user->user_email;
$user_type    = get_user_meta( $current_user->ID, 'user_type', true );
$user_registered = $current_user->user_registered;

// Get user's first letter for avatar
$user_initials = strtoupper( substr( $user_name, 0, 1 ) );

// Check for custom profile image first
$profile_image_id = get_user_meta( $current_user->ID, 'profile_image_id', true );
if ( $profile_image_id && is_numeric( $profile_image_id ) ) {
    $user_avatar = wp_get_attachment_image_url( $profile_image_id, 'full' );
} else {
    // Fall back to Gravatar
    $user_avatar = get_avatar_url( $current_user->ID, array( 'size' => 150 ) );
}

// Get user meta data
$user_bio = get_user_meta( $current_user->ID, 'user_bio', true );
$user_phone = get_user_meta( $current_user->ID, 'phone_number', true );
$user_location = get_user_meta( $current_user->ID, 'user_location', true );
$user_facebook = get_user_meta( $current_user->ID, 'user_facebook', true );
$user_twitter = get_user_meta( $current_user->ID, 'user_twitter', true );
$user_instagram = get_user_meta( $current_user->ID, 'user_instagram', true );
$user_linkedin = get_user_meta( $current_user->ID, 'user_linkedin', true );

// Mock data for statistics (replace with real data when requests/proposals system is implemented)
$active_requests = wheelfy_get_active_requests_count($current_user->ID); // Dynamic: active service requests
$pending_requests = wheelfy_get_pending_requests_count($current_user->ID); // Dynamic: pending service requests
$total_savings = 0;
$proposals_received = wheelfy_get_messages_received_count($current_user->ID); // Dynamic: messages received (unique senders)
$completed_services = 0;
$total_reviews = wheelfy_get_customer_reviews_count($current_user->ID); // Dynamic: total reviews given
$total_messages = $proposals_received; // Use same count for consistency (unique senders)

// Get recent activities (get more for pagination)
$recent_activities = wheelfy_get_customer_recent_activities($current_user->ID, 50);

// Calculate profile completion
// Required fields: Full Name, Email, Phone, Location, Biography
$completion_fields = 0;
$total_fields = 5; // name, email, phone, location, bio

// Check each required field
if ( !empty($user_name) && $user_name !== 'Not added' ) $completion_fields++;
if ( !empty($user_email) ) $completion_fields++;
if ( !empty($user_phone) && $user_phone !== 'Not added' ) $completion_fields++;
if ( !empty($user_location) && $user_location !== 'Not added' ) $completion_fields++;
if ( !empty($user_bio) && $user_bio !== 'Not added' ) $completion_fields++;

$completion_percentage = round( ( $completion_fields / $total_fields ) * 100 );

get_header();
?>

<style>
.dashboard-container {
    display: flex;
    min-height: calc(100vh - 200px);
    background: hsl(var(--background));
    max-width: 1280px;
    margin: 0 auto; 
    width: 100%;
    gap: 30px;
}

.dashboard-sidebar {
    width: 280px;
    min-width: 280px;
    background: hsl(var(--card));
    border-right: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 0;
    position: sticky;
    top: 1rem;
    height: fit-content;
    max-height: calc(100vh - 100px);
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 4px 20px hsl(var(--background) / 0.5);
    display: flex; 
    flex-direction: column; 
    margin: 1rem 0;
}

.sidebar-header {
    padding: 2rem 1.75rem 1.75rem;
    border-bottom: 1px solid hsl(var(--border));
    background: hsl(var(--card));
    position: relative;
    text-align: center;
}

.profile-image-container {
    position: relative;
    width: 100px;
    height: 100px;
    margin: 0 auto 1.5rem;
}

.profile-image {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid transparent;
    /* background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%)); */
    padding: 4px;
    box-shadow: 0 8px 24px hsl(var(--primary) / 0.25), 0 0 0 1px hsl(var(--primary) / 0.2);
    transition: transform 0.3s ease;
}

.profile-image:hover {
    transform: scale(1.05);
}

.profile-initials {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    display: flex;
    align-items: center; 
    justify-center;
    font-size: 2.5rem;
    font-weight: 800;
    color: hsl(var(--primary-foreground));
    border: 4px solid hsl(var(--card));
    box-shadow: 0 8px 24px hsl(var(--primary) / 0.25), 0 0 0 1px hsl(var(--primary) / 0.2), inset 0 2px 4px hsl(var(--primary) / 0.3);
    position: relative;
    transition: transform 0.3s ease;
}

.profile-initials:hover {
    transform: scale(1.05);
}

.profile-initials::before {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 50%;
    padding: 4px;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask-composite: exclude;
    z-index: -1;
}

.profile-name {
    text-align: center;
    font-size: 1.125rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin-bottom: 0.375rem;
    letter-spacing: -0.02em;
    line-height: 1.3;
}

.profile-email {
    text-align: center;
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
    word-break: break-all;
    padding: 0.375rem 0.75rem;
    background: hsl(var(--background) / 0.5);
    border-radius: 0.5rem;
    display: block;
    margin: 0.25rem auto 0;
    width: fit-content;
    max-width: 100%;
}

.dashboard-nav {
    padding: 1.25rem 1rem 1rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    margin-bottom: 0.5rem;
    border-radius: 0.875rem;
    color: hsl(var(--muted-foreground));
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    font-size: 0.9375rem;
    font-weight: 500;
    border: 1px solid transparent;
}

.nav-item:last-of-type {
    margin-bottom: 0;
}

.nav-item[data-section="settings"] {
    margin-bottom: 1.5rem;
}

.nav-item:hover {
    background: hsl(var(--secondary) / 0.4);
    color: hsl(var(--foreground));
    transform: translateX(6px);
    border-color: hsl(var(--border));
}

.nav-item.active {
    background: linear-gradient(90deg, hsl(var(--primary) / 0.2), hsl(var(--primary) / 0.08));
    color: hsl(var(--primary));
    font-weight: 600;
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.15), inset 0 0 0 1px hsl(var(--primary) / 0.2);
    transform: translateX(0);
}

.nav-item.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 75%;
    background: linear-gradient(180deg, hsl(60 96% 79%), hsl(186 80% 19%));
    border-radius: 0 4px 4px 0;
    box-shadow: 0 0 12px hsl(var(--primary) / 0.6);
}

.nav-item svg {
    width: 21px;
    height: 21px;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.nav-item:hover svg {
    transform: scale(1.1);
}

.nav-item.active svg {
    transform: scale(1.05);
    filter: drop-shadow(0 0 4px hsl(var(--primary) / 0.5));
}

.nav-item .badge {
    margin-left: auto;
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
    min-width: 1.5rem;
    text-align: center;
}

.nav-item .badge.badge-new {
    background: hsl(var(--destructive));
    color: white;
}

.nav-item-logout {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    margin-top: 2rem;
    margin-bottom: 1.5rem;
    border-radius: 0.875rem;
    color: hsl(var(--destructive));
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-top: 1px solid hsl(var(--border));
    padding-top: 1.5rem;
    font-weight: 500;
    border-left: 1px solid transparent;
    border-right: 1px solid transparent;
    border-bottom: 1px solid transparent;
    background: hsl(var(--destructive) / 0.05);
}

.nav-item-logout:hover {
    background: hsl(var(--destructive) / 0.12);
    border-color: hsl(var(--destructive) / 0.3);
    transform: translateX(4px);
    box-shadow: 0 2px 8px hsl(var(--destructive) / 0.15);
}

.nav-item-logout svg {
    width: 21px;
    height: 21px;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.nav-item-logout:hover svg {
    transform: translateX(2px);
}

.dashboard-content {
    flex: 1;
    padding: 0;
    overflow-x: hidden;
    max-width: calc(1280px - 280px);
    width: 100%;
    margin: 1rem 0;
}

.dashboard-section {
    display: none;
    background: hsl(var(--card));
    border-radius: 1rem;
    margin-bottom: 45px;
    overflow: hidden;
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.dashboard-section.active {
    display: block;
    opacity: 1;
    transform: translateY(0);
    animation: fadeInUp 0.4s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.section-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-top: 0;
    margin-bottom: 2rem;
    padding: 2rem 2.5rem 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
    background: hsl(var(--card));
    border-radius: 1rem 1rem 0 0;
    gap: 2rem;
}

.section-header-content {
    flex: 1;
}

.section-header h1 {
    font-size: 2.25rem;
    font-weight: 800;
    color: hsl(var(--foreground));
    margin: 0 0 0.5rem;
    letter-spacing: -0.03em;
}

.welcome-text {
    color: hsl(var(--muted-foreground));
    font-size: 0.9375rem;
    font-weight: 500;
}

/* Dashboard CTA Action Cards – prominent primary actions */
.dashboard-cta-cards {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    padding: 0 2.5rem 2rem;
    margin-bottom: 0.5rem;
}
@media (min-width: 768px) {
    .dashboard-cta-cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }
}
.dashboard-cta-card {
    display: block;
    text-decoration: none;
    color: inherit;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1.25rem;
    padding: 2rem 1.75rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    box-shadow: 0 1px 3px hsl(var(--foreground) / 0.05);
}
.dashboard-cta-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, hsl(var(--primary)), hsl(var(--primary) / 0.7));
    opacity: 0;
    transition: opacity 0.3s;
}
.dashboard-cta-card:hover {
    border-color: hsl(var(--primary) / 0.5);
    transform: translateY(-4px);
    box-shadow: 0 12px 28px hsl(var(--primary) / 0.12), 0 0 0 1px hsl(var(--primary) / 0.15);
}
.dashboard-cta-card:hover::before {
    opacity: 1;
}
.dashboard-cta-card-icon {
    width: 56px;
    height: 56px;
    border-radius: 1rem;
    background: hsl(var(--primary) / 0.12);
    color: hsl(var(--primary));
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.25rem;
    flex-shrink: 0;
}
.dashboard-cta-card:hover .dashboard-cta-card-icon {
    background: hsl(var(--primary) / 0.2);
    color: hsl(var(--primary));
}
.dashboard-cta-card-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0 0 0.5rem;
    letter-spacing: -0.02em;
    line-height: 1.3;
}
.dashboard-cta-card-desc {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
    line-height: 1.45;
}
.dashboard-cta-card-arrow {
    margin-top: 1rem;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.875rem;
    font-weight: 600;
    color: hsl(var(--primary));
    transition: transform 0.2s;
}
.dashboard-cta-card:hover .dashboard-cta-card-arrow {
    transform: translateX(4px);
}

.dashboard-overview {
    display: grid; 
    grid-template-columns: 1fr; 
    gap: 0;
    padding: 2rem 2.5rem 2.5rem;
}

.overview-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.overview-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1.25rem;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.75rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.overview-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, hsl(60 96% 79%), hsl(186 80% 19%));
    opacity: 0;
    transition: opacity 0.3s;
}

.overview-card:hover {
    border-color: hsl(var(--primary) / 0.4);
    transform: translateY(-4px);
    box-shadow: 0 8px 24px hsl(var(--primary) / 0.15), 0 0 0 1px hsl(var(--primary) / 0.2);
}

.overview-card:hover::before {
    opacity: 1;
}

.overview-icon {
    width: 64px;
    height: 64px;
    border-radius: 1rem;
    display: flex; 
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.3s;
}

.overview-icon svg {
    width: 28px;
    height: 28px;
    display: block;
}

.overview-icon-info {
    background: hsl(var(--primary) / 0.1);
    color: hsl(var(--primary));
}

.overview-content h3 {
    font-size: 2.5rem;
    font-weight: 800;
    color: hsl(var(--foreground));
    margin: 0 0 0.375rem;
    letter-spacing: -0.02em;
    line-height: 1;
}

.overview-content p {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
}

.recent-activity-summary {
    background: transparent;
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 1.75rem;
    transition: all 0.3s;
    margin-top: 0;
}

.recent-activity-summary h2 {
    font-size: 1.375rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0 0 1.75rem;
    letter-spacing: -0.02em;
}

.activity-summary-list {
    margin-bottom: 1.5rem;
}

.activity-summary-item {
    display: flex;
    align-items: flex-start;
    gap: 1.125rem;
    padding: 1.125rem 0;
    border-bottom: 1px solid hsl(var(--border));
    transition: all 0.2s;
}

.activity-summary-item.activity-hidden {
    display: none;
}

.activity-summary-item:hover {
    padding-left: 0.5rem;
}

.activity-summary-item:last-child:not(.activity-hidden) {
    border-bottom: none;
}

.load-more-activities-btn {
    display: block;
    width: 100%;
    padding: 0.875rem;
    margin-top: 1rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    color: hsl(var(--foreground));
    cursor: pointer;
    font-size: 0.875rem;
    transition: all 0.2s;
    text-align: center;
}

.load-more-activities-btn:hover {
    background: hsl(var(--primary) / 0.1);
    border-color: hsl(var(--primary) / 0.5);
}

.activity-summary-icon {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 0.5rem;
    box-shadow: 0 0 0 3px hsl(var(--card)), 0 2px 4px hsl(var(--background) / 0.3);
}

.activity-icon-info {
    background: hsl(var(--primary));
}

.activity-icon-warning {
    background: hsl(var(--warning));
}

.activity-summary-content p {
    margin: 0 0 0.25rem;
    color: hsl(var(--foreground));
    font-size: 0.875rem;
}

.activity-summary-content p strong {
    font-weight: 600;
}

.activity-summary-content span {
    font-size: 0.75rem;
    color: hsl(var(--muted-foreground));
}

.view-all-link {
    color: hsl(var(--primary));
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: gap 0.2s;
}

.view-all-link:hover {
    gap: 0.75rem;
}

/* Mobile First Responsive Styles */
@media (max-width: 768px) {
    .dashboard-container {
        flex-direction: column;
        gap: 1rem;
        padding: 0 0.75rem;
        min-height: auto;
    }
    
    .dashboard-sidebar {
        width: 100%;
        min-width: 100%;
        height: auto;
        position: relative;
        top: 0;
        border-right: none;
        border-bottom: 1px solid hsl(var(--border));
        border-radius: 0.75rem;
        margin: 0.5rem 0;
        max-height: none;
        box-shadow: 0 2px 8px hsl(var(--background) / 0.3);
    }
    
    .sidebar-header {
        padding: 1.5rem 1rem 1.25rem;
    }
    
    .profile-image-container {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem;
    }
    
    .profile-image,
    .profile-initials {
        width: 80px;
        height: 80px;
        font-size: 2rem;
    }
    
    .edit-image-btn {
        width: 28px;
        height: 28px;
    }
    
    .edit-image-btn svg {
        width: 14px;
        height: 14px;
    }
    
    .profile-name {
        font-size: 1rem;
    }
    
    .profile-email {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
    
    .dashboard-nav {
        display: flex;
        flex-direction: column;
        overflow: visible;
        overflow-x: hidden;
        padding: 0.75rem 0.75rem 0.75rem;
        gap: 0;
        width: 100%;
    }
    
    .nav-item {
        white-space: normal;
        word-wrap: break-word;
        margin-bottom: 0.5rem;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        width: 100%;
        max-width: 100%;
        flex-shrink: 0;
        box-sizing: border-box;
    }
    
    .nav-item svg {
        width: 18px;
        height: 18px;
    }
    
    .nav-item[data-section="settings"] {
        margin-bottom: 1.5rem;
    }
    
    .nav-item-logout {
        margin-top: 0;
        border-top: 1px solid hsl(var(--border));
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        margin-bottom: 0.5rem;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        white-space: normal;
        word-wrap: break-word;
    }
    
    .nav-item-logout svg {
        width: 18px;
        height: 18px;
    }
    
    .dashboard-content {
        max-width: 100%;
        padding: 0;
        margin: 0.5rem 0;
    }
    
    .dashboard-section {
        margin-bottom: 1.5rem;
        border-radius: 0.75rem;
    }
    
    .section-header {
        padding: 1.25rem 1rem 1rem;
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .section-header h1 {
        font-size: 1.5rem;
    }
    
    .welcome-text {
        font-size: 0.875rem;
    }
    
    .dashboard-overview {
        padding: 1.25rem 1rem 1.5rem;
    }
    
    .overview-cards {
        grid-template-columns: 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .overview-card {
        padding: 1.25rem;
        gap: 1rem;
    }
    
    .overview-icon {
        width: 48px;
        height: 48px;
    }
    
    .overview-icon svg {
        width: 22px;
        height: 22px;
    }
    
    .overview-content h3 {
        font-size: 2rem;
    }
    
    .overview-content p {
        font-size: 0.8125rem;
    }
    
    .recent-activity-summary {
        padding: 1.25rem;
    }
    
    .recent-activity-summary h2 {
        font-size: 1.125rem;
        margin-bottom: 1.25rem;
    }
    
    .activity-summary-item {
        padding: 0.875rem 0;
        gap: 0.875rem;
    }
    
    .profile-content {
        padding: 1.25rem 1rem 1.5rem;
    }
    
    .profile-card {
        padding: 1.25rem;
        margin-bottom: 1rem;
        border-radius: 0.75rem;
    }
    
    .card-header {
        margin-bottom: 1rem;
        padding-bottom: 0.875rem;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .card-header h3 {
        font-size: 1.125rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1.25rem;
    }
    
    .stat-icon {
        width: 40px;
        height: 40px;
    }
    
    .stat-icon svg {
        width: 20px;
        height: 20px;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .quick-actions-grid {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    
    .quick-action-btn {
        padding: 0.875rem;
        font-size: 0.875rem;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .social-links-container {
        gap: 0.75rem;
    }
    
    .social-link-item {
        padding: 0.875rem;
    }
    
    .activity-timeline {
        gap: 1.25rem;
    }
    
    .activity-item {
        padding-left: 3rem;
        gap: 1rem;
        padding-bottom: 1.25rem;
    }
    
    .activity-item::before {
        left: 18px;
        top: 36px;
    }
    
    .activity-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.5rem;
    }
    
    .activity-icon svg {
        width: 18px;
        height: 18px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
        padding: 0.75rem 1.25rem;
        font-size: 0.875rem;
    }
    
    .edit-btn {
        padding: 0.5rem 1rem;
        font-size: 0.8125rem;
    }
    
    .settings-content {
        padding: 1.25rem 1rem 1.5rem;
    }
    
    .settings-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 1rem 0;
    }
    
    .image-upload-actions {
        padding: 0.5rem;
        margin-top: 0.75rem;
    }
    
    .image-upload-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .btn-sm {
        width: 100%;
        padding: 0.625rem 1rem;
    }
    
    .completion-badge {
        font-size: 0.8125rem;
        padding: 0.25rem 0.75rem;
    }
    
    .bio-edit-form textarea {
        font-size: 0.875rem;
        padding: 0.75rem;
    }
    
    .info-input,
    .social-link-input {
        font-size: 0.875rem;
        padding: 0.625rem;
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .dashboard-container {
        flex-direction: column;
        gap: 1.5rem;
        padding: 0 1rem;
    }
    
    .dashboard-sidebar {
        width: 100%;
        min-width: 100%;
        height: auto;
        position: relative;
        border-right: none;
        border-bottom: 1px solid hsl(var(--border));
    }
    
    .dashboard-content {
        max-width: 100%;
        padding: 0;
    }
    
    .dashboard-nav {
        display: flex;
        flex-direction: column;
        overflow: visible;
        overflow-x: hidden;
        padding: 1rem;
        gap: 0;
        width: 100%;
    }
    
    .nav-item {
        white-space: normal;
        word-wrap: break-word;
        margin-bottom: 0.5rem;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
    }
    
    .nav-item[data-section="settings"] {
        margin-bottom: 1.5rem;
    }
    
    .nav-item-logout {
        margin-top: 0;
        border-top: 1px solid hsl(var(--border));
        padding-top: 1rem;
        margin-bottom: 0.5rem;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        white-space: normal;
        word-wrap: break-word;
    }
    
    .overview-cards {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    }
}

@media (min-width: 1025px) and (max-width: 1280px) {
    .dashboard-container {
        max-width: 100%;
        padding: 0 1rem;
    }
    
    .dashboard-sidebar {
        top: 0.5rem;
        margin: 0.5rem 0;
        height: fit-content;
        max-height: calc(100vh - 60px);
        overflow: hidden;
    }
    
    .dashboard-content {
        margin: 0.5rem 0;
        max-width: calc(100% - 280px);
    }
    
    .section-header {
        padding: 1.5rem 1.75rem 1.25rem;
    }
    
    .dashboard-overview {
        padding: 1.5rem 1.75rem 2rem;
    }
}

/* Profile Image Edit Button */
.edit-image-btn {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    border: 3px solid hsl(var(--card));
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    color: hsl(var(--primary-foreground));
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.3);
}

.edit-image-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.4);
}

.profile-image-container {
    position: relative;
}

/* Image Upload Actions */
.image-upload-actions {
    margin-top: 1rem;
    text-align: center;
    padding: 0.75rem;
    border-radius: 0.75rem;

}

.image-upload-buttons {
    display: flex;
    gap: 0.5rem;
    justify-content: center;
    align-items: center;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    border-radius: 0.5rem;
}

.image-upload-status {
    margin-top: 0.5rem;
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    padding: 0.5rem;
    border-radius: 0.5rem;
    text-align: center;
    font-weight: 500;
}

/* Profile Content Styles */
.profile-content {
    padding: 2rem 2.5rem 2.5rem;
}

.profile-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 1.75rem;
    margin-bottom: 1.5rem;
}

.card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid hsl(var(--border));
}

.card-header h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0;
}

.card-body {
    margin-top: 1rem;
}

/* Profile Completion */
.completion-card {
    background: linear-gradient(135deg, hsl(var(--primary) / 0.1), hsl(var(--primary) / 0.05));
    border-color: hsl(var(--primary) / 0.3);
}

.completion-badge {
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    padding: 0.375rem 0.875rem;
    border-radius: 9999px;
    font-size: 0.875rem;
    font-weight: 700;
}

.completion-bar {
    width: 100%;
    height: 8px;
    background: hsl(var(--secondary));
    border-radius: 9999px;
    overflow: hidden;
    margin-bottom: 0.75rem;
}

.completion-fill {
    height: 100%;
    background: linear-gradient(90deg, hsl(60 96% 79%), hsl(186 80% 19%));
    transition: width 0.5s ease;
    border-radius: 9999px;
}

.completion-text {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
}

/* Statistics Grid */
.stats-grid {
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.stat-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.3s;
}

.stat-card:hover {
    border-color: hsl(var(--primary) / 0.5);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.1);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-card-primary .stat-icon {
    background: hsl(var(--primary) / 0.1);
    color: hsl(var(--primary));
}

.stat-card-info .stat-icon {
    background: hsl(var(--primary) / 0.1);
    color: hsl(var(--primary));
}

.stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0 0 0.25rem;
}

.stat-label {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
}

/* Quick Actions */
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.quick-action-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.75rem;
    color: hsl(var(--foreground));
    cursor: pointer;
    transition: all 0.3s;
    font-size: 0.9375rem;
    font-weight: 500;
}

.quick-action-btn:hover {
    background: hsl(var(--secondary) / 0.8);
    border-color: hsl(var(--primary) / 0.5);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.15);
}

.quick-action-btn.nav-link {
    text-align: left;
    width: 100%;
}

.quick-action-btn svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

/* Bio Section */
.bio-text {
    color: hsl(var(--muted-foreground));
    font-size: 0.9375rem;
    line-height: 1.6;
    margin: 0;
    min-height: 3rem;
}

.bio-edit-form {
    display: none;
}

.bio-edit-form textarea {
    width: 100%;
    padding: 0.875rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    font-family: inherit;
    resize: vertical;
    margin-bottom: 1rem;
}

.bio-edit-form textarea:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

/* Personal Information */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.info-item {
    display: flex; 
    flex-direction: column; 
}

.info-item label {
    font-size: 0.75rem;
    font-weight: 600;
    color: hsl(var(--muted-foreground));
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}

.info-value {
    font-size: 0.9375rem;
    color: hsl(var(--foreground));
    margin: 0;
    padding: 0.5rem 0;
}

.info-input {
    display: none;
    width: 100%;
    padding: 0.75rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
}

.info-input:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

/* Social Media Links */
.social-links-container {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.social-link-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.75rem;
    transition: all 0.3s;
}

.social-link-item:hover {
    border-color: hsl(var(--primary) / 0.5);
}

.social-link-item svg {
    width: 24px;
    height: 24px;
    flex-shrink: 0;
    color: hsl(var(--muted-foreground));
}

.social-link-value {
    flex: 1;
    font-size: 0.9375rem;
    color: hsl(var(--muted-foreground));
}

.social-link-input {
    display: none;
    flex: 1;
    padding: 0.75rem;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
}

.social-link-input:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

/* Activity Timeline */
.activity-timeline {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.activity-item {
    display: flex;
    gap: 1.25rem;
    position: relative;
    padding-left: 3.5rem;
    padding-bottom: 1.5rem;
    padding-top: 0.25rem;
    align-items: flex-start;
    transition: transform 0.2s ease;
}

.activity-item:hover {
    transform: translateX(4px);
}

.activity-item:hover .activity-icon {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.activity-item:last-child {
    padding-bottom: 0;
}

.activity-item::before {
    content: '';
    position: absolute;
    left: 24px;
    top: 48px;
    bottom: -1.5rem;
    width: 2px;
    background: hsl(var(--border));
    opacity: 0.5;
}

.activity-item:last-child::before {
    display: none;
}

.activity-icon {
    position: absolute;
    left: 0;
    width: 48px;
    height: 48px;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 3px solid hsl(var(--card));
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.activity-icon svg {
    width: 24px;
    height: 24px;
}

.activity-icon-success {
    background: #10b981;
    color: white;
}

.activity-icon-info {
    background: #3b82f6;
    color: white;
}

.activity-icon-warning {
    background: #f59e0b;
    color: white;
}

.activity-icon-error {
    background: #ef4444;
    color: white;
}

.notification-unread {
    background: hsl(var(--primary) / 0.05);
    border-left: 3px solid hsl(var(--primary));
}

.notification-unread .activity-text {
    font-weight: 600;
}

.notification-mark-read:hover {
    opacity: 1 !important;
}

.activity-content {
    flex: 1;
    min-width: 0;
}

.activity-text {
    font-size: 1rem;
    color: hsl(var(--foreground));
    margin: 0 0 0.5rem;
    line-height: 1.5;
}

.activity-text strong {
    font-weight: 700;
    font-size: 1.0625rem;
    display: block;
    margin-bottom: 0.375rem;
}

.activity-description {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    margin: 0 0 0.5rem;
    line-height: 1.5;
}

.activity-time {
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
    display: block;
    margin-top: 0.25rem;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 0.75rem;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid hsl(var(--border));
}

.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 0.5rem;
    font-size: 0.9375rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.3);
}

.btn-outline {
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    color: hsl(var(--foreground));
}

.btn-outline:hover {
    background: hsl(var(--secondary) / 0.8);
    border-color: hsl(var(--border));
}

.btn-danger {
    color: hsl(var(--destructive));
    border-color: hsl(var(--destructive));
}

.btn-danger:hover {
    background: hsl(var(--destructive) / 0.1);
}

.icon-btn {
    background: transparent;
    border: none;
    color: hsl(var(--muted-foreground));
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.icon-btn:hover {
    background: hsl(var(--secondary));
    color: hsl(var(--foreground));
}

.edit-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1.25rem;
    background: hsl(var(--secondary));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    color: hsl(var(--foreground));
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.edit-btn:hover {
    background: hsl(var(--secondary) / 0.8);
    border-color: hsl(var(--primary) / 0.5);
}

/* Settings Section */
.settings-content {
    padding: 2rem 2.5rem 2.5rem;
}

.settings-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.25rem 0;
    border-bottom: 1px solid hsl(var(--border));
}

.settings-item:last-child {
    border-bottom: none;
}

.settings-label label {
    font-size: 0.9375rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    display: block;
    margin-bottom: 0.25rem;
}

.settings-description {
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
}

/* Toggle Switch */
.toggle-switch {
    position: relative;
    display: inline-block;
    width: 48px;
    height: 26px;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: hsl(var(--secondary));
    transition: 0.3s;
    border-radius: 26px;
}

.toggle-slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 3px;
    bottom: 3px;
    background-color: hsl(var(--foreground));
    transition: 0.3s;
    border-radius: 50%;
}

.toggle-switch input:checked + .toggle-slider {
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
}

.toggle-switch input:checked + .toggle-slider:before {
    transform: translateX(22px);
}

.danger-zone {
    border-color: hsl(var(--destructive) / 0.3);
}

.danger-zone .card-header h3 {
    color: hsl(var(--destructive));
}

.danger-actions {
    display: flex;
    gap: 1rem;
}

/* Empty States */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.empty-state-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: hsl(var(--secondary));
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.5rem;
    color: hsl(var(--muted-foreground));
    opacity: 0.6;
}

.empty-state-icon svg {
    width: 40px;
    height: 40px;
}

.empty-state-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0 0 0.75rem;
}

.empty-state-description {
    font-size: 0.9375rem;
    color: hsl(var(--muted-foreground));
    margin: 0;
    max-width: 400px;
    line-height: 1.6;
}

/* Reviews Section */
.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    padding: 2rem 2.5rem 2.5rem;
}

.review-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 1.5rem;
    transition: all 0.3s ease;
}

.review-card:hover {
    border-color: hsl(var(--primary) / 0.5);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.1);
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    gap: 1rem;
}

.review-partner {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    flex: 1;
}

.partner-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    flex-shrink: 0;
}

.partner-info {
    flex: 1;
}

.partner-name {
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: hsl(var(--foreground));
}

.review-service {
    margin: 0;
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
}

.review-rating {
    display: flex;
    gap: 0.25rem;
    align-items: center;
    flex-shrink: 0;
}

.star {
    width: 20px;
    height: 20px;
    color: hsl(var(--primary));
}

.star-empty {
    color: hsl(var(--muted-foreground) / 0.3);
}

.review-content {
    margin-top: 1rem;
}

.review-text {
    margin: 0 0 1rem 0;
    font-size: 0.9375rem;
    line-height: 1.6;
    color: hsl(var(--foreground));
}

.review-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid hsl(var(--border));
}

.review-date {
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
}

.review-status {
    font-size: 0.75rem;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-published {
    background: hsl(var(--primary) / 0.1);
    color: hsl(var(--primary));
}

.status-pending {
    background: hsl(var(--muted-foreground) / 0.1);
    color: hsl(var(--muted-foreground));
}

.search-input {
    padding: 0.5rem 1rem;
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    background: hsl(var(--background));
    color: hsl(var(--foreground));
    font-size: 0.875rem;
    min-width: 250px;
    transition: all 0.2s ease;
}

.search-input:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.search-input::placeholder {
    color: hsl(var(--muted-foreground));
}

.filter-select {
    padding: 0.5rem 1rem;
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    background: hsl(var(--background));
    color: hsl(var(--foreground));
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.filter-select:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.header-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
    flex-wrap: wrap;
}

.section-description {
    margin: 0.5rem 0 0 0;
    font-size: 0.9375rem;
    color: hsl(var(--muted-foreground));
    font-weight: 400;
}

/* Review Modal */
.review-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 1rem;
    animation: fadeIn 0.3s ease;
}

.review-modal.active {
    display: flex;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.review-modal-content {
    background: hsl(var(--card));
    border-radius: 1.5rem;
    width: 100%;
    max-width: 600px;
    max-height: 90vh;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

@keyframes slideUp {
    from {
        transform: translateY(30px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.review-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 2rem 2rem 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
}

.review-modal-header h2 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 700;
    color: hsl(var(--foreground));
}

.modal-close-btn {
    background: none;
    border: none;
    color: hsl(var(--muted-foreground));
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close-btn:hover {
    background: hsl(var(--muted) / 0.5);
    color: hsl(var(--foreground));
}

.review-modal-body {
    padding: 30px;
    flex: 1;
    overflow-y: auto;
}

.review-form {
    padding: 2rem;
    width: 100%;
    box-sizing: border-box;
}

.review-modal-close {
    background: none;
    border: none;
    color: hsl(var(--muted-foreground));
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}

.review-modal-close:hover {
    background: hsl(var(--muted) / 0.5);
    color: hsl(var(--foreground));
}

.review-modal-close svg {
    width: 20px;
    height: 20px;
}

.form-group {
    margin-bottom: 1.5rem;
    width: 100%;
}

.form-group:last-of-type {
    margin-bottom: 0;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-size: 0.9375rem;
    font-weight: 600;
    color: hsl(var(--foreground));
}

.required {
    color: hsl(var(--destructive));
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid hsl(var(--border));
    border-radius: 0.75rem;
    background: hsl(var(--background));
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    font-family: inherit;
    transition: all 0.2s ease;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.form-textarea {
    resize: vertical;
    min-height: 120px;
}

.form-help {
    margin: 0.5rem 0 0 0;
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
}

.partner-search-wrapper {
    position: relative;
}

.partner-search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    margin-top: 0.5rem;
    max-height: 300px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.partner-search-item {
    padding: 1rem;
    cursor: pointer;
    border-bottom: 1px solid hsl(var(--border));
    transition: background 0.2s;
}

.partner-search-item:hover {
    background: hsl(var(--muted) / 0.5);
}

.partner-search-item:last-child {
    border-bottom: none;
}

.partner-search-name {
    font-weight: 600;
    color: hsl(var(--foreground));
    margin-bottom: 0.25rem;
}

.partner-search-email {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
}

.has-review-badge {
    display: inline-block;
    padding: 0.25rem 0.5rem;
    background: hsl(var(--muted));
    color: hsl(var(--muted-foreground));
    border-radius: 0.25rem;
    font-size: 0.75rem;
    margin-top: 0.5rem;
}

.selected-partner-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    background: hsl(var(--muted) / 0.3);
    border-radius: 0.5rem;
    margin-top: 0.5rem;
}

.selected-partner-name {
    font-weight: 600;
    color: hsl(var(--foreground));
}

.rating-input {
    display: flex;
    flex-direction: row;
    gap: 0.5rem;
    margin-top: 0.5rem;
    align-items: center;
}

.rating-star {
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    color: hsl(var(--muted-foreground));
    transition: all 0.2s;
    flex-shrink: 0;
}

.rating-star:hover,
.rating-star.hover,
.rating-star.active {
    color: hsl(45 96% 55%);
}

.rating-star svg {
    width: 32px;
    height: 32px;
    display: block;
}

.review-actions {
    display: flex;
    gap: 0.75rem;
    margin-top: 1rem;
}

.status-editable {
    background: hsl(142 76% 36%);
    color: white;
}

.status-locked {
    background: hsl(var(--muted));
    color: hsl(var(--muted-foreground));
}

.status-cancelled {
    background: hsl(var(--destructive));
    color: hsl(var(--destructive-foreground));
}

.review-status {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.btn-link {
    background: none;
    border: none;
    color: hsl(var(--primary));
    cursor: pointer;
    text-decoration: underline;
    font-size: 0.875rem;
    padding: 0;
}

.btn-link:hover {
    color: hsl(var(--primary) / 0.8);
}

.search-no-results {
    padding: 1rem;
    text-align: center;
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
}

/* Duplicate styles removed - using main .rating-input and .rating-star styles above */
.star-rating-selector {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.rating-label {
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    font-weight: 500;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid hsl(var(--border));
}

.form-actions .btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    font-size: 0.9375rem;
    font-weight: 600;
}

/* Enhanced Review Cards */
.review-card {
    position: relative;
    overflow: hidden;
}

.review-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, hsl(var(--primary)), hsl(var(--primary) / 0.5));
    opacity: 0;
    transition: opacity 0.3s ease;
}

.review-card:hover::before {
    opacity: 1;
}

@media (max-width: 768px) {
    .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .section-header h1 {
        margin-bottom: 0.25rem;
    }
    
    .header-actions {
        width: 100%;
        flex-direction: column;
    }
    
    .header-actions .search-input,
    .header-actions .filter-select,
    .header-actions .btn {
        width: 100%;
    }
    
    .review-header {
        flex-direction: column;
    }
    
    .review-rating {
        align-self: flex-start;
    }
    
    .reviews-list {
        padding: 1.5rem 1rem;
    }
    
    /* Review Modal Responsive Styles */
    .review-modal {
        padding: 1rem;
        align-items: flex-end;
    }
    
    .review-modal-content {
        width: 100%;
        max-width: 100%;
        margin: 0;
        border-radius: 1rem 1rem 0 0;
        max-height: 95vh;
        display: flex;
        flex-direction: column;
    }
    
    .review-modal-body {
        overflow-y: auto;
        flex: 1;
    }
    
    .review-modal-header {
        padding: 1.25rem 1.5rem;
        flex-shrink: 0;
    }
    
    .review-modal-header h2 {
        font-size: 1.25rem;
    }
    
    .review-form {
        padding: 1.5rem;
    }
    
    .form-group {
        margin-bottom: 1.25rem;
    }
    
    .rating-input {
        flex-direction: row;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .rating-star svg {
        width: 28px;
        height: 28px;
    }
    
    .form-textarea {
        min-height: 100px;
    }
    
    .form-actions {
        flex-direction: column-reverse;
        gap: 0.75rem;
        margin-top: 1.5rem;
        padding-top: 1.25rem;
    }
    
    .form-actions .btn {
        width: 100%;
        justify-content: center;
        padding: 0.875rem 1.5rem;
    }
    
    .selected-partner-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
}

@media (max-width: 480px) {
    .review-modal {
        padding: 0.5rem;
    }
    
    .review-modal-content {
        border-radius: 0.75rem 0.75rem 0 0;
        max-height: 98vh;
    }
    
    .review-modal-header {
        padding: 1rem 1.25rem;
    }
    
    .review-modal-header h2 {
        font-size: 1.125rem;
    }
    
    .review-form {
        padding: 1.25rem;
    }
    
    .rating-star svg {
        width: 24px;
        height: 24px;
    }
    
    .form-textarea {
        min-height: 90px;
        font-size: 0.875rem;
    }
}

/* Requests Section */
.requests-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.customer-request-card {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    padding: 1.5rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    cursor: pointer;
}

.customer-request-card:hover {
    border-color: hsl(var(--primary) / 0.5);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.1);
    transform: translateY(-2px);
}

.request-partner-info {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding: 0rem;
    flex: 1;
}

.request-partner-info .partner-logo {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: hsl(var(--secondary));
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1px solid hsl(var(--border));
    overflow: hidden;
}

.request-partner-info .partner-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.request-partner-info .request-details {
    flex: 1;
}

.request-partner-info .request-partner-name {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.5rem;
    flex-wrap: wrap;
}

.request-partner-info .request-partner-name h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    margin: 0;
}

/* Partner Profile Link Styles */
.partner-profile-link {
    color: hsl(var(--foreground));
    text-decoration: none;
    transition: all 0.2s ease;
    position: relative;
}

.partner-profile-link:hover {
    color: hsl(186 80% 35%);
}

.partner-profile-link::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    transition: width 0.3s ease;
}

.partner-profile-link:hover::after {
    width: 100%;
}

.partner-logo a {
    display: block;
    border-radius: 0.75rem;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.partner-logo a:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px hsl(var(--foreground) / 0.15);
}

/* Partner Avatar Link in Reviews */
.partner-avatar-link {
    display: block;
    text-decoration: none;
    transition: transform 0.2s ease;
}

.partner-avatar-link:hover {
    transform: scale(1.1);
}

.partner-avatar-link .partner-avatar {
    cursor: pointer;
}

/* View Profile Button */
.view-profile-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px hsl(186 80% 19% / 0.3);
}

/* Modal Action Button */
.modal-action-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px hsl(186 80% 19% / 0.3);
}

/* Chat Header Partner Link */
.chat-partner-name-link {
    text-decoration: none;
    color: inherit;
}

.chat-partner-name-link:hover .chat-partner-name {
    color: hsl(186 80% 35%);
}

.chat-partner-avatar-link {
    display: block;
    transition: transform 0.2s ease;
}

.chat-partner-avatar-link:hover {
    transform: scale(1.08);
}

.request-partner-info .request-meta {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
    margin-bottom: 0.75rem;
}

.request-partner-info .request-meta .rating {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    color: hsl(45 96% 55%);
}

.request-partner-info .request-meta .location {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.request-partner-info .request-info {
    margin-top: 0.75rem;
}

.request-partner-info .request-description {
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    margin: 0 0 0.5rem 0;
    line-height: 1.5;
}

.request-partner-info .request-date {
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
}

.customer-request-card .request-actions {
    flex-shrink: 0;
    display: flex;
    align-items: center;
}

.badge-pending {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 1rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: lowercase;
    letter-spacing: 0.05em;
    background: hsl(var(--secondary));
    color: hsl(var(--muted-foreground));
    border: 1px solid hsl(var(--border));
    cursor: default;
}

.badge-not-accepted {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 1rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
    letter-spacing: 0.05em;
    background: hsl(var(--secondary));
    color: hsl(var(--muted-foreground));
    border: 1px solid hsl(var(--border));
    cursor: default;
}

.badge-accepted {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 1rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
    letter-spacing: 0.05em;
    background: linear-gradient(135deg, hsl(var(--brand-green)), hsl(186 80% 25%));
    color: hsl(var(--primary-foreground));
    border: 1px solid hsl(var(--brand-green) / 0.3);
    cursor: default;
    box-shadow: 0 2px 8px hsl(var(--brand-green) / 0.2);
}

.badge-cancelled {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.5rem 1rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
    letter-spacing: 0.05em;
    background: hsl(0 72% 51% / 0.1);
    color: hsl(0 72% 51%);
    border: 1px solid hsl(0 72% 51% / 0.3);
    cursor: default;
}

.btn-cancel-request {
    background: hsl(0 72% 51%) !important;
    color: white !important;
    border: none !important;
    padding: 0.5rem 1rem !important;
    border-radius: 0.5rem !important;
    cursor: pointer !important;
    font-size: 0.875rem !important;
    font-weight: 500 !important;
    transition: all 0.2s !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
}

.btn-cancel-request:hover {
    background: hsl(0 72% 45%) !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px hsl(0 72% 51% / 0.3);
}

.btn-cancel-request:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.badge-premium {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.75rem;
    background: linear-gradient(135deg, hsl(45 96% 55%), hsl(45 96% 45%));
    color: hsl(220 20% 10%);
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 0 2px 8px hsl(45 96% 55% / 0.3);
}

.badge-exclusive {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.75rem;
    background: linear-gradient(135deg, hsl(210 100% 90%), hsl(210 100% 70%));
    color: hsl(220 20% 10%);
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    box-shadow: 0 2px 8px hsl(210 100% 90% / 0.3);
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    gap: 1rem;
}

.request-type-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    background: hsl(var(--secondary));
    color: hsl(var(--foreground));
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.request-status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.request-status-badge.status-pending {
    background: hsl(45 96% 55% / 0.2);
    color: hsl(45 96% 55%);
    border: 1px solid hsl(45 96% 55% / 0.3);
}

.request-status-badge.status-in-progress {
    background: hsl(var(--primary) / 0.2);
    color: hsl(var(--primary));
    border: 1px solid hsl(var(--primary) / 0.3);
}

.request-status-badge.status-completed {
    background: hsl(186 80% 19% / 0.2);
    color: hsl(186 80% 50%);
    border: 1px solid hsl(186 80% 19% / 0.3);
}

.request-status-badge.status-cancelled {
    background: hsl(0 84% 60% / 0.2);
    color: hsl(0 84% 60%);
    border: 1px solid hsl(0 84% 60% / 0.3);
}

/* Partner Details Modal Styles */
.partner-details-content {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.partner-details-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
}

.partner-details-logo {
    flex-shrink: 0;
}

.partner-details-title {
    flex: 1;
}

.partner-details-body {
    padding: 1rem 0;
}

.partner-details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
}

.partner-details-grid .detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.partner-details-grid .detail-item label {
    font-size: 0.75rem;
    font-weight: 600;
    color: hsl(var(--muted-foreground));
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.partner-details-grid .detail-item p {
    font-size: 0.9375rem;
    color: hsl(var(--foreground));
    margin: 0;
    padding: 0.5rem 0;
}

.partner-details-grid .detail-item p .chat-locked {
    color: hsl(var(--muted-foreground)) !important;
    font-style: italic;
}

@media (max-width: 768px) {
    .partner-details-header {
        flex-direction: column;
        text-align: center;
    }
    
    .partner-details-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
}

.request-content {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.request-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    margin: 0;
    line-height: 1.5;
}

.request-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
}

.request-partner,
.request-date,
.quotes-received {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.meta-label {
    font-weight: 600;
}

.meta-value {
    color: hsl(var(--foreground));
}

.badge-quote {
    background: hsl(var(--primary) / 0.2);
    color: hsl(var(--primary));
    padding: 0.125rem 0.5rem;
    border-radius: 0.25rem;
    font-weight: 600;
}

.request-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid hsl(var(--border));
    gap: 1rem;
    flex-wrap: wrap;
}

.quotes-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    background: hsl(var(--primary) / 0.2);
    color: hsl(var(--primary));
    border-radius: 0.5rem;
    font-size: 0.875rem;
    font-weight: 600;
}

.last-update {
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
}

.request-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.filter-select {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    border: 1px solid hsl(var(--border));
    background: hsl(var(--card));
    color: hsl(var(--foreground));
    font-size: 0.875rem;
    cursor: pointer;
}

.filter-select:focus {
    outline: none;
    border-color: hsl(var(--primary));
}

/* Accepted Request Modal */
.request-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(4px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    overflow-y: auto;
}

.request-modal-overlay.active {
    display: flex;
}

.request-modal {
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    animation: modalFadeIn 0.3s ease;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.request-modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    background: hsl(var(--card));
    z-index: 10;
}

.request-modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    margin: 0;
}

.request-modal-close {
    width: 32px;
    height: 32px;
    border-radius: 0.5rem;
    background: transparent;
    border: 1px solid hsl(var(--border));
    color: hsl(var(--foreground));
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.request-modal-close:hover {
    background: hsl(var(--secondary));
    border-color: hsl(var(--primary));
}

.request-modal-body {
    padding: 1.5rem;
}

.request-modal-section {
    margin-bottom: 1.5rem;
}

.request-modal-section:last-child {
    margin-bottom: 0;
}

.request-modal-section-title {
    font-size: 1rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid hsl(var(--border));
}

.request-detail-grid {
    display: grid;
    gap: 1rem;
}

.request-detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.request-detail-label {
    font-size: 0.875rem;
    font-weight: 600;
    color: hsl(var(--muted-foreground));
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.request-detail-value {
    font-size: 1rem;
    color: hsl(var(--foreground));
}

.request-detail-value a {
    color: hsl(var(--primary));
    text-decoration: none;
    word-break: break-all;
}

.request-detail-value a:hover {
    text-decoration: underline;
}

.modal-chat-button {
    width: 100%;
    padding: 0.75rem 1.5rem;
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    border: none;
    border-radius: 0.5rem;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s;
    margin-top: 1rem;
}

.modal-chat-button:hover {
    background: hsl(var(--primary) / 0.9);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.3);
}

@media (max-width: 768px) {
    .request-modal {
        max-width: 95%;
        margin: 1rem;
    }
    
    .request-detail-value a[href^="tel:"] {
        font-size: 1.125rem;
        padding: 0.5rem;
        background: hsl(var(--primary) / 0.1);
        border-radius: 0.5rem;
        display: inline-block;
    }
}

@media (max-width: 768px) {
    .request-footer {
        flex-direction: column;
        align-items: stretch;
    }
    
    .request-actions {
        width: 100%;
    }
    
    .request-actions .btn {
        flex: 1;
    }
    
    .request-meta {
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .request-partner-info {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .request-partner-info .partner-actions {
        width: 100%;
    }
    
    .request-partner-info .partner-actions .btn {
        width: 100%;
    }
}

/* Messages Section */
.messaging-container {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 0;
    height: calc(100vh - 200px);
    min-height: 600px;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 1rem;
    overflow: hidden;
    box-shadow: 0 2px 8px hsl(var(--background) / 0.1);
}

.conversations-panel {
    display: flex;
    flex-direction: column;
    background: hsl(var(--card));
    border-right: 1px solid hsl(var(--border));
    overflow: hidden;
}

.conversations-header {
    padding: 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
    background: hsl(var(--card));
}

.conversations-header h2 {
    margin: 0 0 1rem;
    font-size: 1.25rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    letter-spacing: -0.02em;
}

.conversations-header .search-input {
    width: 100%;
    padding: 0.625rem 1rem;
    border: 1px solid hsl(var(--border));
    border-radius: 0.75rem;
    background: hsl(var(--background));
    color: hsl(var(--foreground));
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.conversations-header .search-input:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.conversations-list {
    flex: 1;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    background: hsl(var(--card));
    padding: 0.5rem 0;
}

.conversations-list::-webkit-scrollbar {
    width: 6px;
}

.conversations-list::-webkit-scrollbar-track {
    background: hsl(var(--background));
}

.conversations-list::-webkit-scrollbar-thumb {
    background: hsl(var(--border));
    border-radius: 3px;
}

.conversations-list::-webkit-scrollbar-thumb:hover {
    background: hsl(var(--muted-foreground) / 0.3);
}

.conversation-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem 1.5rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-left: 3px solid transparent;
    position: relative;
}

.conversation-item:hover {
    background: hsl(var(--secondary) / 0.5);
}

.conversation-item.active {
    background: linear-gradient(90deg, hsl(var(--primary) / 0.1), transparent);
    border-left-color: hsl(var(--primary));
}

.conversation-item.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: linear-gradient(180deg, hsl(60 96% 79%), hsl(186 80% 19%));
}

.avatar-container,
.conversation-avatar {
    position: relative;
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    overflow: hidden;
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.2);
}

.conversation-avatar-image {
    background: transparent;
    padding: 0;
}

.conversation-avatar-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    overflow: hidden;
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.2);
}

.conversation-avatar-image {
    background: transparent;
    padding: 0;
}

.conversation-avatar-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.avatar-initials {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
}

.unread-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: hsl(var(--destructive));
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    border: 2px solid hsl(var(--background));
}

.conversation-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.conversation-info .partner-name,
.conversation-name {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    line-height: 1.3;
}

.conversation-info .last-message,
.conversation-preview {
    margin: 0;
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    line-height: 1.4;
}

.conversation-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: flex-start;
    gap: 0.5rem;
    flex-shrink: 0;
}

.timestamp,
.conversation-time {
    font-size: 0.75rem;
    color: hsl(var(--muted-foreground));
    white-space: nowrap;
    font-weight: 500;
}

.conversation-unread {
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.125rem 0.5rem;
    border-radius: 9999px;
    min-width: 20px;
    text-align: center;
}

.service-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
    font-weight: 600;
}

.service-badge.status-completed {
    background: hsl(var(--primary) / 0.1);
    color: hsl(var(--primary));
}

.service-badge.status-pending {
    background: hsl(var(--muted-foreground) / 0.1);
    color: hsl(var(--muted-foreground));
}

.chat-view,
.chat-panel {
    position: relative;
    display: flex;
    flex-direction: column;
    background: hsl(var(--card));
    height: 100%;
    overflow: hidden;
}

.chat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
    justify-content: space-between;
    align-items: center;
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
    background: hsl(var(--card));
    flex-shrink: 0;
    box-shadow: 0 2px 4px hsl(var(--background) / 0.05);
}

.chat-partner-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.chat-partner-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.25rem;
    flex-shrink: 0;
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.2);
    overflow: hidden;
    position: relative;
}

.chat-partner-avatar-image {
    background: transparent;
    padding: 0;
}

.chat-partner-avatar-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.chat-partner-name {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: hsl(var(--foreground));
    line-height: 1.3;
}

.chat-status {
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.25rem;
}

.chat-status.status-active {
    color: hsl(142 76% 36%);
}

.chat-status.status-active::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: hsl(142 76% 36%);
    display: inline-block;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.chat-actions {
    display: flex;
    gap: 0.75rem;
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    background: hsl(var(--background) / 0.5);
    background-image: 
        radial-gradient(circle at 1px 1px, hsl(var(--border) / 0.1) 1px, transparent 0);
    background-size: 24px 24px;
    min-height: 0;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    will-change: scroll-position;
}

.chat-messages::-webkit-scrollbar {
    width: 8px;
}

.chat-messages::-webkit-scrollbar-track {
    background: transparent;
}

.chat-messages::-webkit-scrollbar-thumb {
    background: hsl(var(--border));
    border-radius: 4px;
}

.chat-messages::-webkit-scrollbar-thumb:hover {
    background: hsl(var(--muted-foreground) / 0.4);
}

/* Screen reader only class for accessibility */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border-width: 0;
}

/* Focus styles for accessibility */
.chat-messages:focus {
    outline: 2px solid hsl(var(--primary));
    outline-offset: -2px;
}

.conversation-item:focus,
.messageInput:focus,
#sendBtn:focus,
#attachmentBtn:focus {
    outline: 2px solid hsl(var(--primary));
    outline-offset: 2px;
}


.message-bubble {
    display: flex;
    flex-direction: column;
    max-width: 70%;
    min-width: 120px;
    margin-bottom: 0.5rem;
    padding: 0.875rem 1.125rem;
    border-radius: 1.125rem;
    position: relative;
    word-wrap: break-word;
    box-shadow: 0 2px 8px hsl(var(--background) / 0.15);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    will-change: transform, opacity;
    animation: slideInMessage 0.3s ease-out;
    backface-visibility: hidden;
    transform: translateZ(0);
}

.message-bubble:hover {
    transform: translateY(-1px) translateZ(0);
    box-shadow: 0 4px 12px hsl(var(--background) / 0.2);
}

.message-bubble[style*="animation: none"] {
    animation: none !important;
}

@keyframes slideInMessage {
    from {
        opacity: 0;
        transform: translateY(8px) scale(0.98) translateZ(0);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1) translateZ(0);
    }
}

/* Logged-in user's messages = RIGHT side */
.message-bubble.own-message {
    align-self: flex-end;
    margin-left: auto;
    margin-right: 0;
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    border-bottom-right-radius: 0.25rem;
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.25);
}

/* Other user's messages = LEFT side */
.message-bubble.other-message {
    align-self: flex-start;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border) / 0.5);
    border-bottom-left-radius: 0.25rem;
    color: hsl(var(--foreground));
    margin-right: auto;
    margin-left: 0;
}

.message-bubble p {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.5;
    color: inherit;
    white-space: pre-wrap;
    word-break: break-word;
}

.message-time {
    font-size: 0.75rem;
    opacity: 0.7;
    margin-top: 0.375rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Reply Preview Bar */
.reply-preview-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1rem;
    background: hsl(var(--muted) / 0.5);
    border-top: 1px solid hsl(var(--border));
    border-bottom: 1px solid hsl(var(--border));
    gap: 0.75rem;
}

.reply-preview-content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.reply-preview-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: hsl(var(--muted-foreground));
}

.reply-preview-label {
    font-weight: 500;
}

.reply-preview-name {
    font-weight: 600;
    color: hsl(var(--primary));
}

.reply-preview-text {
    font-size: 0.8125rem;
    color: hsl(var(--foreground));
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.reply-preview-close {
    flex-shrink: 0;
    background: transparent;
    border: none;
    padding: 0.25rem;
    cursor: pointer;
    color: hsl(var(--muted-foreground));
    border-radius: 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.2s, color 0.2s;
}

.reply-preview-close:hover {
    background: hsl(var(--muted));
    color: hsl(var(--foreground));
}

.reply-preview-close:focus {
    outline: 2px solid hsl(var(--primary));
    outline-offset: 2px;
}

/* Message Reply Container */
.message-reply-container {
    padding: 0.5rem 0.75rem;
    margin-bottom: 0.5rem;
    background: hsl(var(--muted) / 0.3);
    border-left: 3px solid hsl(var(--primary));
    border-radius: 0.375rem;
    cursor: pointer;
    transition: background-color 0.2s;
}

.message-reply-container:hover {
    background: hsl(var(--muted) / 0.5);
}

.message-reply-container:focus {
    outline: 2px solid hsl(var(--primary));
    outline-offset: 2px;
}

.message-reply-sender {
    font-size: 0.75rem;
    font-weight: 600;
    color: hsl(var(--primary));
    margin-bottom: 0.25rem;
}

.message-reply-text {
    font-size: 0.8125rem;
    color: hsl(var(--foreground) / 0.8);
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    line-height: 1.4;
}

.message-reply-unavailable {
    font-size: 0.75rem;
    color: hsl(var(--muted-foreground));
    font-style: italic;
}

/* Message Bubble Reply Button - Hidden, using context menu instead */
.message-reply-btn {
    display: none !important;
}

/* Message Delete Button - Hidden, using context menu instead */
.message-delete-btn {
    display: none !important;
}

/* Message highlight for scroll-to */
.message-bubble.highlight-message {
    animation: highlightMessage 2s ease-out;
}

@keyframes highlightMessage {
    0% {
        background-color: hsl(var(--primary) / 0.3);
        box-shadow: 0 0 0 0 hsl(var(--primary) / 0.5);
    }
    50% {
        background-color: hsl(var(--primary) / 0.2);
        box-shadow: 0 0 0 4px hsl(var(--primary) / 0.3);
    }
    100% {
        background-color: transparent;
        box-shadow: 0 0 0 0 transparent;
    }
}

/* Message Context Menu (Right-click menu) */
.message-context-menu {
    position: fixed;
    z-index: 9999;
    background: hsl(var(--card));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    box-shadow: 0 10px 40px hsl(var(--foreground) / 0.15), 0 4px 12px hsl(var(--foreground) / 0.1);
    padding: 0.375rem;
    min-width: 140px;
    animation: contextMenuFadeIn 0.15s ease-out;
}

@keyframes contextMenuFadeIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.message-context-menu-item {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    padding: 0.5rem 0.75rem;
    border: none;
    background: transparent;
    width: 100%;
    text-align: left;
    cursor: pointer;
    border-radius: 0.375rem;
    font-size: 0.875rem;
    color: hsl(var(--foreground));
    transition: background-color 0.15s ease;
}

.message-context-menu-item:hover {
    background: hsl(var(--muted));
}

.message-context-menu-item svg {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.message-context-menu-item.reply-item svg {
    color: hsl(var(--primary));
}

.message-context-menu-item.delete-item {
    color: hsl(var(--destructive));
}

.message-context-menu-item.delete-item:hover {
    background: hsl(var(--destructive) / 0.1);
}

.message-context-menu-item.delete-item svg {
    color: hsl(var(--destructive));
}

/* Deleted Message State */
.message-bubble.message-deleted {
    opacity: 0.7;
}

.message-deleted-text {
    font-style: italic;
    color: hsl(var(--muted-foreground));
    font-size: 0.875rem;
}

/* Conversation Delete Button */
.conversation-delete-btn {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    background: transparent;
    border: none;
    padding: 0.25rem;
    cursor: pointer;
    opacity: 0;
    transition: opacity 0.2s, background-color 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 0.25rem;
    z-index: 10;
}

.conversation-item:hover .conversation-delete-btn {
    opacity: 1;
}

.conversation-delete-btn:hover {
    background: hsl(var(--destructive) / 0.1);
}

.conversation-delete-btn svg {
    width: 18px;
    height: 18px;
    color: hsl(var(--muted-foreground));
    pointer-events: none;
}

.conversation-delete-btn:hover svg {
    color: hsl(var(--destructive));
}

/* Chat Header Delete Button */
.chat-delete-btn {
    background: transparent;
    border: none;
    padding: 0.5rem;
    cursor: pointer;
    color: hsl(var(--muted-foreground));
    border-radius: 0.375rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.2s, color 0.2s;
    margin-left: auto;
}

.chat-delete-btn:hover {
    background: hsl(var(--destructive) / 0.1);
    color: hsl(var(--destructive));
}

.chat-delete-btn:focus {
    outline: 2px solid hsl(var(--destructive));
    outline-offset: 2px;
}

.chat-delete-btn svg {
    width: 20px;
    height: 20px;
    pointer-events: none;
}

.message-time {
    font-size: 0.75rem;
    opacity: 0.7;
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin-top: 0.375rem;
    color: inherit;
}

.message-bubble.received .message-time {
    color: hsl(var(--muted-foreground));
}

.message-bubble.sent .message-time {
    color: hsl(var(--primary-foreground) / 0.8);
}

.conversation-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem;
    border-radius: 0.875rem;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-bottom: 0.5rem;
    background: hsl(var(--card));
    border: 1px solid transparent;
    position: relative;
}

.conversation-item:hover {
    background: hsl(var(--muted) / 0.3);
    border-color: hsl(var(--border));
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.conversation-item.active {
    background: hsl(var(--primary) / 0.08);
    border-color: hsl(var(--primary) / 0.3);
    box-shadow: 0 2px 8px hsl(var(--primary) / 0.15);
}

.conversation-item.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: hsl(var(--primary));
    border-radius: 0 2px 2px 0;
}

.conversation-avatar {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(var(--primary)), hsl(var(--primary) / 0.7));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    flex-shrink: 0;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    position: relative;
}

.conversation-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.conversation-name {
    font-weight: 600;
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    line-height: 1.4;
    margin: 0;
}

.conversation-preview {
    font-size: 0.8125rem;
    color: hsl(var(--muted-foreground));
    line-height: 1.4;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

.conversation-meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.375rem;
    flex-shrink: 0;
    margin-left: 0.5rem;
}

.conversation-time {
    font-size: 0.75rem;
    color: hsl(var(--muted-foreground));
    white-space: nowrap;
    font-weight: 500;
}

.conversation-unread {
    background: hsl(var(--destructive));
    color: white;
    border-radius: 9999px;
    padding: 0.125rem 0.5rem;
    font-size: 0.6875rem;
    font-weight: 700;
    min-width: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
}

.chat-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: hsl(var(--card));
    min-width: 0;
}

.chat-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid hsl(var(--border));
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: hsl(var(--card));
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.chat-partner-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.chat-partner-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, hsl(var(--primary)), hsl(var(--primary) / 0.7));
    color: hsl(var(--primary-foreground));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    flex-shrink: 0;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.chat-partner-name {
    margin: 0 0 0.25rem 0;
    font-size: 1.125rem;
    font-weight: 700;
    color: hsl(var(--foreground));
    line-height: 1.3;
}

.chat-status {
    font-size: 0.75rem;
    padding: 0.25rem 0.625rem;
    border-radius: 9999px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
}

.status-active {
    background: hsl(142 76% 36% / 0.15);
    color: hsl(142 76% 36%);
}

.status-active::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: hsl(142 76% 36%);
    display: inline-block;
}



@keyframes slideInMessage {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message-attachment {
    margin-top: 0.5rem;
    padding: 0.5rem;
    background: hsl(var(--muted) / 0.3);
    border-radius: 0.5rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.message-attachment img {
    max-width: 200px;
    border-radius: 0.5rem;
}

.chat-readonly-notice {
    padding: 0.75rem 1.25rem;
    margin: 0 1.5rem 0.5rem;
    background: hsl(var(--muted));
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem;
    font-size: 0.875rem;
    color: hsl(var(--muted-foreground));
    text-align: center;
}

.chat-toast {
    position: absolute;
    bottom: 5.5rem;
    left: 50%;
    transform: translateX(-50%);
    padding: 0.75rem 1.25rem;
    max-width: 90%;
    background: hsl(var(--destructive) / 0.95);
    color: hsl(var(--destructive-foreground, 0 0% 100%));
    border-radius: 0.5rem;
    font-size: 0.875rem;
    box-shadow: 0 4px 12px hsl(0 0% 0% / 0.2);
    z-index: 50;
    animation: chatToastIn 0.25s ease-out;
}

@keyframes chatToastIn {
    from { opacity: 0; transform: translateX(-50%) translateY(8px); }
    to { opacity: 1; transform: translateX(-50%) translateY(0); }
}

.chat-composer {
    padding: 1.25rem 1.5rem;
    border-top: 1px solid hsl(var(--border));
    background: hsl(var(--card));
    flex-shrink: 0;
    box-shadow: 0 -2px 4px hsl(var(--background) / 0.05);
}

.composer-attachments {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    padding-bottom: 0.75rem;
    margin-bottom: 0.75rem;
    border-bottom: 1px solid hsl(var(--border));
    gap: 0.5rem;
    margin-bottom: 0.75rem;
    flex-wrap: wrap;
}

.attachment-preview {
    position: relative;
    padding: 0.5rem;
    background: hsl(var(--muted) / 0.5);
    border-radius: 0.5rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.attachment-preview img {
    width: 48px;
    height: 48px;
    object-fit: cover;
    border-radius: 0.25rem;
}

.remove-attachment {
    background: hsl(var(--destructive));
    color: hsl(var(--destructive-foreground));
    border: none;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
}

.composer-input-wrapper {
    display: flex;
    align-items: flex-end;
    gap: 0.75rem;
    background: hsl(var(--background));
    border: 1px solid hsl(var(--border));
    border-radius: 1.25rem;
    padding: 0.5rem;
    transition: all 0.3s ease;
}

.composer-input-wrapper:focus-within {
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.btn-icon {
    background: none;
    border: none;
    color: hsl(var(--muted-foreground));
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 0.75rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 44px;
    height: 44px;
}

.btn-icon:hover {
    background: hsl(var(--secondary));
    color: hsl(var(--foreground));
}

.attachment-btn {
    color: hsl(var(--muted-foreground));
}

.attachment-btn:hover {
    background: hsl(var(--secondary));
    color: hsl(var(--foreground));
}

.send-btn {
    background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%));
    color: hsl(var(--primary-foreground));
    border-radius: 0.75rem;
}

.send-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px hsl(var(--primary) / 0.3);
}

.send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.composer-input {
    flex: 1;
    border: none;
    background: transparent;
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    resize: none;
    max-height: 120px;
    min-height: 44px;
    padding: 0.75rem 1rem;
    font-family: inherit;
}

.composer-input:focus {
    outline: none;
}

.composer-input:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.chat-placeholder {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: hsl(var(--background));
    background-image: 
        radial-gradient(circle at 1px 1px, hsl(var(--border) / 0.1) 1px, transparent 0);
    background-size: 20px 20px;
}

.placeholder-content {
    text-align: center;
    color: hsl(var(--muted-foreground));
    padding: 2rem;
}

.placeholder-content svg {
    margin: 0 auto 1.5rem;
    opacity: 0.4;
    color: hsl(var(--muted-foreground));
}

.placeholder-content h3 {
    margin: 0 0 0.5rem 0;
    font-size: 1.5rem;
    font-weight: 700;
    color: hsl(var(--foreground));
}

.placeholder-content p {
    margin: 0;
    font-size: 1rem;
    color: hsl(var(--muted-foreground));
}

.empty-state {
    padding: 3rem 2rem;
    text-align: center;
    color: hsl(var(--muted-foreground));
}

.empty-state-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 1rem;
    opacity: 0.5;
    color: hsl(var(--muted-foreground));
}

.empty-state-title {
    margin: 0 0 0.5rem;
    font-size: 1.125rem;
    font-weight: 600;
    color: hsl(var(--foreground));
}

.empty-state-text {
    margin: 0;
    font-size: 0.9375rem;
    line-height: 1.5;
}

.conversations-loading,
.messages-loading {
    padding: 2rem;
    text-align: center;
    color: hsl(var(--muted-foreground));
}

@media (max-width: 1024px) {
    .messaging-container {
        grid-template-columns: 1fr;
        height: auto;
        min-height: 500px;
    }
    
    .conversations-panel {
        border-right: none;
        border-bottom: 1px solid hsl(var(--border));
        max-height: 400px;
    }
    
    .conversations-list {
        max-height: 350px;
    }
    
    .chat-view,
    .chat-panel {
        min-height: 500px;
    }
    
    .message-bubble {
        max-width: 85%;
    }
}

@media (max-width: 768px) {
    .messaging-container {
        border-radius: 0;
        min-height: calc(100vh - 200px);
    }
    
    .conversations-header {
        padding: 1rem;
    }
    
    .conversations-header h2 {
        font-size: 1.125rem;
    }
    
    .conversation-item {
        padding: 0.875rem 1rem;
    }
    
    .chat-header {
        padding: 1rem;
    }
    
    .chat-messages {
        padding: 1rem;
    }
    
    .chat-composer {
        padding: 1rem;
    }
    
    .message-bubble {
        max-width: 90%;
    }
}

/* Scrollbar styling for conversations list */
.conversations-list::-webkit-scrollbar {
    width: 6px;
}

.conversations-list::-webkit-scrollbar-track {
    background: transparent;
}

.conversations-list::-webkit-scrollbar-thumb {
    background: hsl(var(--muted-foreground) / 0.3);
    border-radius: 3px;
}

.conversations-list::-webkit-scrollbar-thumb:hover {
    background: hsl(var(--muted-foreground) / 0.5);
}

/* Scrollbar styling for chat messages */
.chat-messages::-webkit-scrollbar {
    width: 6px;
}

.chat-messages::-webkit-scrollbar-track {
    background: transparent;
}

.chat-messages::-webkit-scrollbar-thumb {
    background: hsl(var(--muted-foreground) / 0.3);
    border-radius: 3px;
}

.chat-messages::-webkit-scrollbar-thumb:hover {
    background: hsl(var(--muted-foreground) / 0.5);
}

@media (max-width: 768px) {
    .messaging-container {
        flex-direction: column;
        height: auto;
        min-height: auto;
    }
    
    .conversations-panel {
        width: 100%;
        max-height: 300px;
    }
    
    .chat-panel {
        min-height: 500px;
    }
    
    .conversation-item {
        padding: 0.875rem;
    }
    
    .conversation-avatar {
        width: 44px;
        height: 44px;
        font-size: 1rem;
    }
}

.message-bubble.sent p {
    color: hsl(var(--primary-foreground));
}

.message-bubble.sent .message-time {
    color: hsl(var(--primary-foreground));
    opacity: 0.8;
}

.chat-input-area {
    display: flex;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid hsl(var(--border));
    align-items: flex-end;
}

.chat-input-area textarea {
    flex: 1;
    padding: 0.75rem 1rem;
    border: 1px solid hsl(var(--border));
    border-radius: 0.75rem;
    background: hsl(var(--background));
    color: hsl(var(--foreground));
    font-size: 0.9375rem;
    font-family: inherit;
    resize: none;
    min-height: 44px;
    max-height: 120px;
}

.chat-input-area textarea:focus {
    outline: none;
    border-color: hsl(var(--primary));
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.1);
}

.chat-send-btn {
    width: 44px;
    height: 44px;
    border-radius: 0.75rem;
    background: hsl(var(--primary));
    color: hsl(var(--primary-foreground));
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.chat-send-btn:hover {
    background: hsl(var(--primary) / 0.9);
    transform: scale(1.05);
}

@media (max-width: 1024px) {
    .messaging-container {
        grid-template-columns: 1fr;
        height: auto;
    }
    
    .conversations-list {
        max-height: 400px;
    }
    
    .chat-view {
        min-height: 500px;
    }
}
</style>

<div class="dashboard-container">
    <!-- Dashboard Sidebar -->
    <aside class="dashboard-sidebar">
        <div class="sidebar-header">
            <div class="profile-image-container" id="profileImageContainer">
                <?php if ( $profile_image_id && is_numeric( $profile_image_id ) && $user_avatar && strpos( $user_avatar, 'gravatar.com' ) === false ) : ?>
                    <img src="<?php echo esc_url( $user_avatar ); ?>" alt="Profile" class="profile-image" id="profileImage">
                <?php else : ?>
                    <div class="profile-initials" id="profileInitials">
                    </div>
                <?php endif; ?>
                <button class="edit-image-btn" id="editImageBtn" title="<?php esc_attr_e('Profilkép szerkesztése', 'wheelfy'); ?>">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M14.5 2.5L17.5 5.5M16 1L19 4L11 12H8V9L16 1Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M16 6V16C16 17.1046 15.1046 18 14 18H4C2.89543 18 2 17.1046 2 16V6C2 4.89543 2.89543 4 4 4H14C15.1046 4 16 4.89543 16 6Z" stroke="currentColor" stroke-width="2"></path>
                    </svg>
                </button>
                <input type="file" id="profileImageInput" accept="image/*" style="display: none;">
                <div class="image-upload-actions" id="imageUploadActions" style="display: none;">
                    <div class="image-upload-buttons">
                        <button class="btn btn-primary btn-sm" id="saveImageBtn">
                            <svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M16.7071 5.29289C17.0976 5.68342 17.0976 6.31658 16.7071 6.70711L8.70711 14.7071C8.31658 15.0976 7.68342 15.0976 7.29289 14.7071L3.29289 10.7071C2.90237 10.3166 2.90237 9.68342 3.29289 9.29289C3.68342 8.90237 4.31658 8.90237 4.70711 9.29289L8 12.5858L15.2929 5.29289C15.6834 4.90237 16.3166 4.90237 16.7071 5.29289Z" fill="currentColor"></path>
                            </svg>
                            <?php _e('Mentés', 'wheelfy'); ?>
                        </button>
                        <button class="btn btn-outline btn-sm" id="cancelImageBtn">
                            <svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                            <?php _e('Mégse', 'wheelfy'); ?>
                        </button>
                    </div>
                    <div class="image-upload-status" id="imageStatus" style="display: none;"></div>
                </div>
                    </div>
            <h2 class="profile-name" id="profileName"><?php echo esc_html( $user_name ); ?></h2>
            <p class="profile-email"><?php echo esc_html( $user_email ); ?></p>
            </div>

        <nav class="dashboard-nav">
            <a href="#dashboard" class="nav-item active" data-section="dashboard">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 3H9V9H3V3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M11 3H17V9H11V3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M3 11H9V17H3V11Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M11 11H17V17H11V11Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <?php _e('Irányítópult', 'wheelfy'); ?>
            </a>
            <a href="#profile" class="nav-item" data-section="profile">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 10C12.7614 10 15 7.76142 15 5C15 2.23858 12.7614 0 10 0C7.23858 0 5 2.23858 5 5C5 7.76142 7.23858 10 10 10Z" fill="currentColor"></path>
                    <path d="M10 12C6.68629 12 0 13.7909 0 17V20H20V17C20 13.7909 13.3137 12 10 12Z" fill="currentColor"></path>
                </svg>
                <?php _e('Profil', 'wheelfy'); ?>
            </a>
            <a href="#messages" class="nav-item" data-section="messages">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M18 2H2C0.895431 2 0 2.89543 0 4V16C0 17.1046 0.895431 18 2 18H18C19.1046 18 20 17.1046 20 16V4C20 2.89543 19.1046 2 18 2Z" stroke="currentColor" stroke-width="2"></path>
                    <path d="M2 6L10 11L18 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                </svg>
                <?php _e('Üzenetek', 'wheelfy'); ?>
                <span class="badge" id="messagesBadgeCount" style="display: none;">0</span>
            </a>
            <a href="#requests" class="nav-item" data-section="requests">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2 4H18V16H2V4Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M6 8H14M6 12H10" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                </svg>
                <?php _e('Kérések', 'wheelfy'); ?>
                <span class="badge" id="requestsBadgeCount" style="display: none;">0</span>
            </a>
            <a href="#reviews" class="nav-item" data-section="reviews">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 1L12.5 7H19L14 11L16.5 17L10 13L3.5 17L6 11L1 7H7.5L10 1Z" fill="currentColor"></path>
                </svg>
                <?php _e('Értékelések', 'wheelfy'); ?>
            </a>
            <a href="#notifications" class="nav-item" data-section="notifications">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 2C8.34315 2 7 3.34315 7 5V8C7 9.10457 6.89543 10 6 10H4C2.89543 10 2 10.8954 2 12V14C2 15.1046 2.89543 16 4 16H16C17.1046 16 18 15.1046 18 14V12C18 10.8954 17.1046 10 16 10H14C13.1046 10 13 9.10457 13 8V5C13 3.34315 11.6569 2 10 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M7 16C7 17.1046 7.89543 18 9 18H11C12.1046 18 13 17.1046 13 16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <?php _e('Értesítések', 'wheelfy'); ?>
                <span class="badge" id="notificationsBadgeCount" style="display: none;">0</span>
            </a>
            <a href="#settings" class="nav-item" data-section="settings">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 12C11.1046 12 12 11.1046 12 10C12 8.89543 11.1046 8 10 8C8.89543 8 8 8.89543 8 10C8 11.1046 8.89543 12 10 12Z" stroke="currentColor" stroke-width="2"></path>
                    <path d="M17.6569 10C17.6569 10.4142 17.6569 10.8284 17.6569 11.2426C17.6569 11.6569 17.6569 12.0711 17.6569 12.4853C17.6569 12.8995 17.6569 13.3137 17.6569 13.7279C17.6569 14.1421 17.6569 14.5563 17.6569 14.9706C17.6569 15.3848 17.6569 15.799 17.6569 16.2132C17.6569 16.6274 17.6569 17.0416 17.6569 17.4558C17.6569 17.87 17.6569 18.2842 17.6569 18.6984" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                    <path d="M2.34315 10C2.34315 9.58579 2.34315 9.17157 2.34315 8.75736C2.34315 8.34315 2.34315 7.92893 2.34315 7.51472C2.34315 7.1005 2.34315 6.68629 2.34315 6.27208C2.34315 5.85786 2.34315 5.44365 2.34315 5.02943C2.34315 4.61522 2.34315 4.20101 2.34315 3.78679C2.34315 3.37258 2.34315 2.95837 2.34315 2.54415C2.34315 2.12994 2.34315 1.71573 2.34315 1.30151" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                </svg>
                <?php _e('Beállítások', 'wheelfy'); ?>
            </a>
            <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="nav-item-logout">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13 7L17 11M17 11L13 15M17 11H7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M7 3H5C3.89543 3 3 3.89543 3 5V15C3 16.1046 3.89543 17 5 17H7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <span><?php _e('Kijelentkezés', 'wheelfy'); ?></span>
            </a>
        </nav>
    </aside>

    <!-- Dashboard Content -->
    <div class="dashboard-content">
        <!-- Dashboard Overview Section -->
        <section id="dashboardSection" class="dashboard-section active">
            <div class="section-header">
                <div>
                    <h1><?php _e('Irányítópult', 'wheelfy'); ?></h1>
                    <span class="welcome-text"><?php printf(__('Üdvözöljük újra, %s', 'wheelfy'), esc_html($user_name)); ?></span>
                </div>
                </div>

            <?php
            $service_request_url = home_url('/request-proposal');
            $sell_car_url       = home_url('/sell-your-car');
            $service_page       = get_page_by_path('request-proposal');
            $sell_page          = get_page_by_path('sell-your-car');
            if ($service_page && $service_page->ID) {
                $service_request_url = get_permalink($service_page);
            }
            if ($sell_page && $sell_page->ID) {
                $sell_car_url = get_permalink($sell_page);
            }
            ?>
            <div class="dashboard-cta-cards" aria-label="<?php esc_attr_e('Gyors műveletek', 'wheelfy'); ?>">
                <a href="<?php echo esc_url($service_request_url); ?>" class="dashboard-cta-card dashboard-cta-card-service">
                    <div class="dashboard-cta-card-icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"></path>
                        </svg>
                    </div>
                    <h2 class="dashboard-cta-card-title"><?php _e('Szolgáltatási kérés leadása', 'wheelfy'); ?></h2>
                    <p class="dashboard-cta-card-desc"><?php _e('Javításra van szüksége? Küldje be kérését itt.', 'wheelfy'); ?></p>
                    <span class="dashboard-cta-card-arrow"><?php _e('Kezdje el', 'wheelfy'); ?> →</span>
                </a>
                <a href="<?php echo esc_url($sell_car_url); ?>" class="dashboard-cta-card dashboard-cta-card-sell">
                    <div class="dashboard-cta-card-icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.6-1.9C18.4 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9-.6 1.1-.4 2.3.4 3.1.7.7 1.7 1.2 2.8 1.2h.2"></path>
                            <path d="M14 9V6c0-1.1-.9-2-2-2H4"></path>
                            <path d="M6 19v2"></path>
                            <path d="M10 19v2"></path>
                            <path d="M14 19v2"></path>
                        </svg>
                    </div>
                    <h2 class="dashboard-cta-card-title"><?php _e('Adja el autóját', 'wheelfy'); ?></h2>
                    <p class="dashboard-cta-card-desc"><?php _e('El akarja adni autóját? Tegye fel ma.', 'wheelfy'); ?></p>
                    <span class="dashboard-cta-card-arrow"><?php _e('Kezdje el', 'wheelfy'); ?> →</span>
                </a>
            </div>

            <div class="dashboard-overview">
                <div class="overview-cards">
                    <div class="overview-card">
                        <div class="overview-icon overview-icon-info">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                </div>
                        <div class="overview-content">
                            <h3 id="messagesReceivedCount"><?php echo esc_html( $proposals_received ); ?></h3>
                            <p><?php _e('Érkezett üzenetek', 'wheelfy'); ?></p>
                </div>
            </div>

                    <div class="overview-card">
                        <div class="overview-icon overview-icon-info">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                        <div class="overview-content">
                            <h3><?php echo esc_html( $active_requests ); ?></h3>
                            <p><?php _e('Aktív kérések', 'wheelfy'); ?></p>
                        </div>
                    </div>

                    <div class="overview-card">
                        <div class="overview-icon overview-icon-info">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"></circle>
                                <polyline points="12 6 12 12 16 14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></polyline>
                            </svg>
                        </div>
                        <div class="overview-content">
                            <h3><?php echo esc_html( $pending_requests ); ?></h3>
                            <p><?php _e('Függőben lévő kérések', 'wheelfy'); ?></p>
                            </div>
                            </div>
                        </div>

                <div class="recent-activity-summary">
                    <h2><?php _e('Legutóbbi tevékenység', 'wheelfy'); ?></h2>
                    <div class="activity-summary-list" id="recentActivityList">
                        <?php 
                        $activities_per_page = 5;
                        if (!empty($recent_activities)) : ?>
                            <?php 
                            $activity_index = 0;
                            foreach ($recent_activities as $activity) : 
                                $is_hidden = $activity_index >= $activities_per_page;
                            ?>
                        <div class="activity-summary-item<?php echo $is_hidden ? ' activity-hidden' : ''; ?>" data-activity-index="<?php echo $activity_index; ?>">
                                    <div class="activity-summary-icon activity-icon-<?php echo esc_attr($activity['icon']); ?>"></div>
                            <div class="activity-summary-content">
                                        <p><?php echo esc_html($activity['message']); ?></p>
                                        <span><?php echo esc_html($activity['time']); ?></span>
                    </div>
                </div>
                            <?php 
                            $activity_index++;
                            endforeach; 
                            ?>
                        <?php else : ?>
                        <div class="activity-summary-item">
                            <div class="activity-summary-content">
                                    <p><?php _e('No recent activities.', 'wheelfy'); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($recent_activities) > $activities_per_page) : ?>
                    <button type="button" id="loadMoreActivities" class="load-more-activities-btn" data-total="<?php echo count($recent_activities); ?>" data-per-page="<?php echo $activities_per_page; ?>" data-showing="<?php echo $activities_per_page; ?>">
                        <span style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                            Load More (<?php echo count($recent_activities) - $activities_per_page; ?> remaining)
                        </span>
                    </button>
                    <?php endif; ?>
                    <a href="#notifications" class="view-all-link nav-link" data-section="notifications">
                        View all activity →
                    </a>
                </div>
                                </div>
        </section>

        <!-- Profile Section -->
        <section id="profileSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php _e('Profilom', 'wheelfy'); ?></h1>
                <button class="edit-btn" id="editProfileBtn">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M13.5 2.5L15.5 4.5M14 1L17 4L9 12H6V9L14 1Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M14 6V14C14 15.1046 13.1046 16 12 16H4C2.89543 16 2 15.1046 2 14V6C2 4.89543 2.89543 4 4 4H12C13.1046 4 14 4.89543 14 6Z" stroke="currentColor" stroke-width="2"></path>
                    </svg>
                    Edit
                </button>
                        </div>

            <div class="profile-content">
                <!-- Profile Completion Card -->
                <div class="profile-card completion-card">
                    <div class="card-header">
                        <h3><?php _e('Profil kitöltöttsége', 'wheelfy'); ?></h3>
                        <span class="completion-badge" id="completionPercentage"><?php echo esc_html( $completion_percentage ); ?>%</span>
                                    </div>
                    <div class="card-body">
                        <div class="completion-bar">
                            <div class="completion-fill" id="completionFill" style="width: <?php echo esc_attr( $completion_percentage ); ?>%;"></div>
                                </div>
                        <?php if ( $completion_percentage < 100 ) : 
                            // Build missing fields message
                            $missing_fields = array();
                            if ( empty($user_name) || $user_name === 'Not added' ) $missing_fields[] = __('Teljes név', 'wheelfy');
                            if ( empty($user_email) ) $missing_fields[] = 'Email';
                            if ( empty($user_phone) || $user_phone === 'Not added' ) $missing_fields[] = __('Telefon', 'wheelfy');
                            if ( empty($user_location) || $user_location === 'Not added' ) $missing_fields[] = __('Helyszín', 'wheelfy');
                            if ( empty($user_bio) || $user_bio === 'Not added' ) $missing_fields[] = __('Bemutatkozás', 'wheelfy');
                        ?>
                        <p class="completion-text" style="margin-bottom: 0.5rem;"><?php _e('Töltse ki profilját a jobb élmény érdekében', 'wheelfy'); ?></p>
                        <p class="completion-text" style="font-size: 0.8rem; color: hsl(var(--muted-foreground));">
                            <strong><?php _e('Hiányzik:', 'wheelfy'); ?></strong> <?php echo esc_html(implode(', ', $missing_fields)); ?>
                        </p>
                        <?php else : ?>
                        <p class="completion-text" style="color: hsl(142 76% 36%);"><?php _e('✓ A profilod kész!', 'wheelfy'); ?></p>
                        <?php endif; ?>
                            </div>
                                    </div>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card stat-card-primary">
                        <div class="stat-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z" fill="currentColor"></path>
                            </svg>
                                </div>
                        <div class="stat-content">
                            <h4 class="stat-value" id="totalReviews"><?php echo esc_html( $total_reviews ); ?></h4>
                            <p class="stat-label"><?php _e('Értékelések', 'wheelfy'); ?></p>
                            </div>
                                    </div>
                    <div class="stat-card stat-card-info">
                        <div class="stat-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                                </div>
                        <div class="stat-content">
                            <h4 class="stat-value" id="totalMessages"><?php echo esc_html( $total_messages ); ?></h4>
                            <p class="stat-label"><?php _e('Üzenetek', 'wheelfy'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Bio Section -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3><?php _e('Bemutatkozás', 'wheelfy'); ?></h3>
                        <button class="icon-btn edit-bio-btn" id="editBioBtn">
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M13.5 2.5L15.5 4.5M14 1L17 4L9 12H6V9L14 1Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="card-body">
                        <p class="bio-text" id="bioText"><?php echo $user_bio ? esc_html( $user_bio ) : __('Még nem adott meg bemutatkozást. Kattintson a szerkesztésre a hozzáadáshoz.', 'wheelfy'); ?></p>
                        <div class="bio-edit-form" id="bioEditForm" style="display: none;">
                            <textarea id="bioTextarea" rows="5" placeholder="<?php esc_attr_e('Írja ide a bemutatkozását...', 'wheelfy'); ?>"><?php echo esc_textarea( $user_bio ); ?></textarea>
                            <div class="form-actions">
                                <button class="btn btn-primary" id="saveBioBtn"><?php _e('Mentés', 'wheelfy'); ?></button>
                                <button class="btn btn-outline" id="cancelBioBtn"><?php _e('Mégse', 'wheelfy'); ?></button>
                            </div>
                        </div>
            </div>
            </div>

                <!-- Personal Information -->
                <div class="profile-card">
                    <div class="card-header">
                        <h3><?php _e('Személyes információk', 'wheelfy'); ?></h3>
                        <button class="icon-btn edit-info-btn" id="editInfoBtn">
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M13.5 2.5L15.5 4.5M14 1L17 4L9 12H6V9L14 1Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </button>
                                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label><?php _e('Teljes név', 'wheelfy'); ?></label>
                                <p class="info-value" id="fullNameValue"><?php echo esc_html( $user_name ); ?></p>
                                <input type="text" class="info-input" id="fullNameInput" value="<?php echo esc_attr( $user_name ); ?>" style="display: none;">
                                    </div>
                            <div class="info-item">
                                <label><?php _e('E-mail', 'wheelfy'); ?></label>
                                <p class="info-value" id="emailValue"><?php echo esc_html( $user_email ); ?></p>
                                <input type="email" class="info-input" id="emailInput" value="<?php echo esc_attr( $user_email ); ?>" style="display: none;">
                                </div>
                            <div class="info-item">
                                <label><?php _e('Telefonszám', 'wheelfy'); ?></label>
                                <p class="info-value" id="phoneValue"><?php echo ($user_phone && $user_phone !== 'Not added') ? esc_html( $user_phone ) : esc_html__('Nincs megadva', 'wheelfy'); ?></p>
                                <input type="tel" class="info-input" id="phoneInput" value="<?php echo esc_attr( $user_phone ); ?>" placeholder="<?php esc_attr_e('+36 30 123 4567', 'wheelfy'); ?>" style="display: none;">
                            </div>
                            <div class="info-item">
                                <label><?php _e('Helyszín', 'wheelfy'); ?></label>
                                <p class="info-value" id="locationValue"><?php echo ($user_location && $user_location !== 'Not added') ? esc_html( $user_location ) : esc_html__('Nincs megadva', 'wheelfy'); ?></p>
                                <input type="text" class="info-input" id="locationInput" value="<?php echo esc_attr( $user_location ); ?>" placeholder="<?php esc_attr_e('Város, Ország', 'wheelfy'); ?>" style="display: none;">
                                <input type="hidden" id="profileLocationLat" value="">
                                <input type="hidden" id="profileLocationLng" value="">
                        </div>
                                    </div>
                        <div class="form-actions" id="infoFormActions" style="display: none;">
                            <button class="btn btn-primary" id="saveInfoBtn"><?php _e('Mentés', 'wheelfy'); ?></button>
                            <button class="btn btn-outline" id="cancelInfoBtn"><?php _e('Mégse', 'wheelfy'); ?></button>
                                </div>
                            </div>
                        </div>
            </div>
        </section>

        <!-- Messages Section -->
        <section id="messagesSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php esc_html_e('Üzenetek', 'wheelfy'); ?></h1>
            </div>
                <div class="messaging-container">
                <!-- Conversation List (Left Panel) -->
                <div class="conversations-panel">
                        <div class="conversations-header">
                        <h2><?php esc_html_e('Beszélgetések', 'wheelfy'); ?></h2>
                        <input type="text" placeholder="<?php esc_attr_e('Beszélgetések keresése...', 'wheelfy'); ?>" class="search-input" id="conversationSearch">
                        </div>
                    <div class="conversations-list" id="conversationsList">
                        <div class="conversations-loading" id="conversationsLoading" style="text-align: center; padding: 2rem;">
                            <p>Loading conversations...</p>
                                    </div>
                        <div class="empty-state" id="conversationsEmpty" style="display: none;">
                            <div class="empty-state-icon">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path>
                                </svg>
                                    </div>
                            <h3 class="empty-state-title"><?php esc_html_e('Nincs beszélgetés', 'wheelfy'); ?></h3>
                            <p class="empty-state-text"><?php esc_html_e('Kezdjen beszélgetést egy partnerrel, miután elfogadják a kérését.', 'wheelfy'); ?></p>
                                    </div>
                                </div>
                        </div>
                
                <!-- Chat Window (Right Panel) -->
                <div class="chat-panel" id="chatPanel" style="display: none;">
                        <div class="chat-header">
                            <div class="chat-partner-info">
                            <a href="#" class="chat-partner-avatar-link" id="chatPartnerAvatarLink"><div class="chat-partner-avatar" id="chatPartnerAvatar"></div></a>
                                <div>
                                <a href="#" class="partner-profile-link chat-partner-name-link" id="chatPartnerNameLink"><h3 class="chat-partner-name" id="chatPartnerName"></h3></a>
                                <span class="chat-status status-active" id="chatStatus"><?php _e('Online', 'wheelfy'); ?></span>
                                </div>
                            </div>
                            </div>
                    <div class="chat-messages" id="chatMessages" role="log" aria-live="polite" aria-relevant="additions" aria-label="<?php esc_attr_e('Chat üzenetek', 'wheelfy'); ?>" tabindex="-1">
                        <div class="messages-loading" id="messagesLoading" style="text-align: center; padding: 2rem;" role="status" aria-live="polite">
                            <p><?php _e('Üzenetek betöltése...', 'wheelfy'); ?></p>
                        </div>
                    </div>
                    <!-- Screen reader status announcements -->
                    <div id="chatStatusAnnouncements" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
                    <div id="chatReadOnlyNotice" class="chat-readonly-notice" style="display: none;" role="alert"><?php echo esc_html(__('This conversation is read-only. The request has been completed.', 'wheelfy')); ?></div>
                    <div id="chatToast" class="chat-toast" role="alert" aria-live="assertive" style="display: none;"></div>
                    <!-- Reply Preview Bar -->
                    <div id="replyPreviewBar" class="reply-preview-bar" style="display: none;" role="region" aria-label="<?php esc_attr_e('Válasz előnézet', 'wheelfy'); ?>">
                        <div class="reply-preview-content">
                            <div class="reply-preview-info">
                                <span class="reply-preview-label"><?php _e('Válasz erre:', 'wheelfy'); ?></span>
                                <span class="reply-preview-name" id="replyPreviewName"></span>
                            </div>
                            <div class="reply-preview-text" id="replyPreviewText"></div>
                        </div>
                        <button type="button" id="cancelReplyBtn" class="reply-preview-close" aria-label="<?php esc_attr_e('Mégse', 'wheelfy'); ?>" title="<?php esc_attr_e('Mégse', 'wheelfy'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                        <input type="hidden" id="replyToMessageId" value="">
                    </div>
                    <div class="chat-composer">
                        <form id="messageForm" aria-label="<?php esc_attr_e('Üzenet küldése', 'wheelfy'); ?>">
                            <input type="hidden" id="currentThreadId" value="">
                            <div class="composer-attachments" id="composerAttachments" style="display: none;" role="region" aria-label="Attachments"></div>
                            <div class="composer-input-wrapper">
                                <button type="button" class="btn-icon attachment-btn" id="attachmentBtn" aria-label="<?php esc_attr_e('Fájl csatolása', 'wheelfy'); ?>" title="<?php esc_attr_e('Fájl csatolása', 'wheelfy'); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                    <span class="sr-only">Attach file</span>
                                </button>
                                <input type="file" id="fileInput" style="display: none;" accept="image/*,.pdf,.doc,.docx,.zip" multiple aria-label="File input">
                                <label for="messageInput" class="sr-only">Type a message</label>
                                <textarea id="messageInput" class="composer-input" placeholder="<?php esc_attr_e('Írja meg üzenetét...', 'wheelfy'); ?>" rows="1" aria-label="<?php esc_attr_e('Írja meg üzenetét...', 'wheelfy'); ?>" aria-describedby="messageInputHint"></textarea>
                                <span id="messageInputHint" class="sr-only">Press Enter to send, Shift+Enter for new line</span>
                                <button type="submit" class="btn-icon send-btn" id="sendBtn" aria-label="<?php esc_attr_e('Üzenet küldése', 'wheelfy'); ?>" title="<?php esc_attr_e('Küldés', 'wheelfy'); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <line x1="22" y1="2" x2="11" y2="13"></line>
                                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                    </svg>
                                    <span class="sr-only">Send message</span>
                                </button>
                            </div>
                        </form>
                            </div>
                            </div>
                
                <!-- No Chat Selected State -->
                <div class="chat-placeholder" id="chatPlaceholder">
                    <div class="placeholder-content">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path>
                        </svg>
                        <h3><?php _e('Válasszon egy beszélgetést', 'wheelfy'); ?></h3>
                        <p><?php _e('Válasszon egy beszélgetést a listából az üzenetküldéshez', 'wheelfy'); ?></p>
                            </div>
                        </div>
            </div>
        </section>

        <!-- Partner Details Modal -->
        <div id="partnerDetailsModal" class="review-modal">
            <div class="review-modal-content">
                <div class="review-modal-header">
                    <h2><?php _e('Partner adatai', 'wheelfy'); ?></h2>
                    <button class="modal-close-btn" onclick="closePartnerDetailsModal()" aria-label="<?php esc_attr_e('Bezárás', 'wheelfy'); ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </button>
                        </div>
                <div class="partner-details-content" style="padding: 2rem;">
                    <div class="partner-details-header">
                        <div class="partner-details-logo">
                            <img id="modalPartnerLogo" src="" alt="" width="120" height="120" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 2px solid hsl(var(--border));">
                    </div>
                        <div class="partner-details-title">
                            <h2 id="modalPartnerName" class="partner-details-name" style="font-size: 1.75rem; font-weight: 700; color: hsl(var(--foreground)); margin: 0 0 0.75rem 0;"></h2>
                            <span id="modalPartnerBadge" class="badge"></span>
                </div>
            </div>
                    <div class="partner-details-body">
                        <div class="partner-details-grid">
                            <div class="detail-item">
                                <label><?php _e('Értékelés', 'wheelfy'); ?></label>
                                <p id="modalPartnerRating">-</p>
                            </div>
                            <div class="detail-item">
                                <label><?php _e('Ár', 'wheelfy'); ?></label>
                                <p id="modalPartnerPrice">-</p>
                            </div>
                            <div class="detail-item">
                                <label><?php _e('Helyszín', 'wheelfy'); ?></label>
                                <p id="modalPartnerLocation">-</p>
                            </div>
                            <div class="detail-item" style="display: none;">
                                <label><?php _e('E-mail', 'wheelfy'); ?></label>
                                <p id="modalPartnerEmail">-</p>
                            </div>
                            <div class="detail-item" style="display: none;">
                                <label><?php _e('Telefon', 'wheelfy'); ?></label>
                                <p id="modalPartnerPhone">-</p>
                            </div>
                            <div class="detail-item">
                                <label><?php _e('Chat', 'wheelfy'); ?></label>
                                <p id="modalPartnerChat">-</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Requests Section -->
        <section id="requestsSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php _e('Kéréseim', 'wheelfy'); ?></h1>
                <div class="header-actions">
                    <select class="filter-select" id="requestStatusFilter">
                        <option value="all"><?php _e('Összes kérés', 'wheelfy'); ?></option>
                        <option value="pending"><?php _e('Függőben', 'wheelfy'); ?></option>
                        <option value="in-progress"><?php _e('Folyamatban', 'wheelfy'); ?></option>
                        <option value="completed"><?php _e('Befejezett', 'wheelfy'); ?></option>
                        <option value="cancelled"><?php _e('Törölt', 'wheelfy'); ?></option>
                    </select>
                </div>
            </div>
            <div class="profile-content">
                <?php
                // Get dynamic customer requests data
                $customer_requests = array();
                $current_user_id = get_current_user_id();
                $current_user_email = '';
                
                if ($current_user_id > 0) {
                    $current_user = get_userdata($current_user_id);
                    $current_user_email = $current_user ? $current_user->user_email : '';
                    
                    // Link pending requests from email-based storage (if user just logged in)
                    if (!empty($current_user_email)) {
                        $pending_requests_key = 'wheelfy_pending_requests_' . md5($current_user_email);
                        $pending_requests = get_option($pending_requests_key, array());
                        
                        if (is_array($pending_requests) && !empty($pending_requests)) {
                            // Move pending requests to user meta
                            $customer_requests_meta = get_user_meta($current_user_id, 'customer_service_requests', true);
                            if (!is_array($customer_requests_meta)) {
                                $customer_requests_meta = array();
                            }
                            
                            foreach ($pending_requests as $pending_request) {
                                $customer_requests_meta[] = $pending_request;
                            }
                            
                            update_user_meta($current_user_id, 'customer_service_requests', $customer_requests_meta);
                            // Delete pending requests option after linking
                            delete_option($pending_requests_key);
                        }
                    }
                }
                
                // Query 1: Get requests from posts (proposals) created by current user
                $proposal_args = array(
                    'post_type' => 'post',
                    'author' => $current_user_id,
                    'posts_per_page' => -1,
                    'meta_query' => array(
                    array(
                            'key' => '_proposal_status',
                            'compare' => 'EXISTS'
                        )
                    ),
                    'orderby' => 'date',
                    'order' => 'DESC'
                );
                
                $proposal_posts = get_posts($proposal_args);
                
                foreach ($proposal_posts as $post) {
                    $request_id = 'post_' . $post->ID;
                    $status = get_post_meta($post->ID, '_proposal_status', true) ?: 'pending';
                    $partner_id = get_post_meta($post->ID, 'partner_id', true) ?: 0;
                    
                    // Only show requests where a partner has been assigned
                    if ($partner_id <= 0) {
                        continue;
                    }
                    
                    $request_type = get_post_meta($post->ID, '_proposal_request_type', true) ?: 'Service Request';
                    
                    // Get car details for request details
                    $car_brand = get_post_meta($post->ID, '_proposal_car_brand', true);
                    $car_model = get_post_meta($post->ID, '_proposal_car_model', true);
                    $car_year = get_post_meta($post->ID, '_proposal_car_year', true);
                    $request_details = '';
                    if ($car_brand && $car_model && $car_year) {
                        $request_details = $car_year . ' ' . $car_brand . ' ' . $car_model . ' - ' . $request_type;
                    } else {
                        $request_details = $post->post_title;
                    }
                    
                    // Get partner info
                    $partner_name = __('Nincs kijelölve', 'wheelfy');
                    $partner_tier = '';
                    $partner_rating = 4.5;
                    $partner_location = __('Helyszín nincs megadva', 'wheelfy');
                    
                    if ($partner_id > 0) {
                        $partner_user = get_userdata($partner_id);
                        if ($partner_user) {
                            $partner_name = get_user_meta($partner_id, 'business_name', true);
                            if (empty($partner_name)) {
                                $partner_name = $partner_user->display_name ?: $partner_user->user_login;
                            }
                            $partner_tier = function_exists('wheelfy_get_partner_badge_tier') ? wheelfy_get_partner_badge_tier($partner_id) : '';
                            // Get dynamic rating from reviews, fallback to stored rating or 0.0
                            if (function_exists('wheelfy_get_partner_dynamic_rating')) {
                                $partner_rating = wheelfy_get_partner_dynamic_rating($partner_id);
                                if ($partner_rating == 0.0) {
                                    $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                    if (empty($partner_rating) || $partner_rating === '0') {
                                        $partner_rating = 0.0; // Show 0.0 if no reviews instead of fake 4.5
                                    } else {
                                        $partner_rating = floatval($partner_rating);
                                    }
                                }
                            } else {
                                $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                if (empty($partner_rating) || $partner_rating === '0') {
                                    $partner_rating = 0.0;
                                } else {
                                    $partner_rating = floatval($partner_rating);
                                }
                            }
                            $partner_location = get_user_meta($partner_id, 'user_location', true) ?: __('Helyszín nincs megadva', 'wheelfy');
                        }
                    }
                    
                    // Get partner email and phone
                    $partner_email = '';
                    $partner_phone = '';
                    if ($partner_id > 0) {
                        $partner_user = get_userdata($partner_id);
                        if ($partner_user) {
                            $partner_email = $partner_user->user_email;
                            $partner_phone = get_user_meta($partner_id, 'phone_number', true) ?: '';
                        }
                    }
                    
                    $customer_requests[] = array(
                        'id' => $request_id,
                        'request_type' => $request_type,
                        'request_details' => $request_details,
                        'partner_id' => $partner_id,
                        'partner_name' => $partner_name,
                        'partner_tier' => $partner_tier,
                        'partner_rating' => floatval($partner_rating),
                        'partner_location' => $partner_location,
                        'partner_email' => $partner_email,
                        'partner_phone' => $partner_phone,
                        'status' => $status,
                        'request_date' => $post->post_date,
                        'quotes_received' => 0, // TODO: Count actual quotes
                        'last_update' => sprintf(_x('%s ezelőtt', 'időintervallum', 'wheelfy'), human_time_diff(strtotime($post->post_modified), current_time('timestamp')))
                    );
                }
                
                // Query 2: Get requests from user meta (permanent storage)
                if ($current_user_id > 0) {
                    $saved_requests = get_user_meta($current_user_id, 'customer_service_requests', true);
                    if (is_array($saved_requests) && !empty($saved_requests)) {
                        foreach ($saved_requests as $saved_request) {
                        if (!isset($saved_request['request_id']) || !isset($saved_request['partner_id'])) {
                            continue;
                        }
                        
                        $request_id = $saved_request['request_id'];
                        $partner_id = intval($saved_request['partner_id']);
                        $status = isset($saved_request['status']) ? $saved_request['status'] : 'pending';
                        $created_at = isset($saved_request['created_at']) ? $saved_request['created_at'] : current_time('mysql');
                        $form_data = isset($saved_request['form_data']) ? $saved_request['form_data'] : array();
                        
                        // Only show requests where a partner has been assigned
                        if ($partner_id <= 0) {
                            continue;
                        }
                        
                        // Get partner info
                        $partner_name = __('Nincs kijelölve', 'wheelfy');
                        $partner_tier = '';
                        $partner_rating = 4.5;
                        $partner_location = __('Helyszín nincs megadva', 'wheelfy');
                        
                        if ($partner_id > 0) {
                            $partner_user = get_userdata($partner_id);
                            if ($partner_user) {
                                $partner_name = get_user_meta($partner_id, 'business_name', true);
                                if (empty($partner_name)) {
                                    $partner_name = $partner_user->display_name ?: $partner_user->user_login;
                                }
                                $partner_tier = function_exists('wheelfy_get_partner_badge_tier') ? wheelfy_get_partner_badge_tier($partner_id) : '';
                                // Get dynamic rating from reviews, fallback to stored rating or 0.0
                                if (function_exists('wheelfy_get_partner_dynamic_rating')) {
                                    $partner_rating = wheelfy_get_partner_dynamic_rating($partner_id);
                                    if ($partner_rating == 0.0) {
                                        $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                        if (empty($partner_rating) || $partner_rating === '0') {
                                            $partner_rating = 0.0; // Show 0.0 if no reviews instead of fake 4.5
                                        } else {
                                            $partner_rating = floatval($partner_rating);
                                        }
                                    }
                                } else {
                                    $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                    if (empty($partner_rating) || $partner_rating === '0') {
                                        $partner_rating = 0.0;
                                    } else {
                                        $partner_rating = floatval($partner_rating);
                                    }
                                }
                                $partner_location = get_user_meta($partner_id, 'user_location', true) ?: __('Helyszín nincs megadva', 'wheelfy');
                            }
                        }
                        
                        // Build request type and details from form_data (so Sell Car shows correctly and one row per dealer)
                        $req_type = isset($form_data['request_type']) ? $form_data['request_type'] : '';
                        $request_type_label = __('Autószerviz szolgáltatások', 'wheelfy');
                        if ($req_type === 'sell_car') {
                            $request_type_label = __('Eladási kérelem', 'wheelfy');
                        } elseif (!empty($req_type)) {
                            $request_type_label = $req_type;
                        }
                        $request_details = __('Szervizkérés', 'wheelfy');
                        if (isset($form_data['make']) && isset($form_data['model']) && isset($form_data['year'])) {
                            $vehicle_str = $form_data['year'] . ' ' . $form_data['make'] . ' ' . $form_data['model'];
                            if ($req_type === 'sell_car') {
                                $price_str = isset($form_data['price']) && $form_data['price'] !== '' ? ' (Ft ' . $form_data['price'] . ')' : '';
                                $request_details = $vehicle_str . ' - ' . $request_type_label . $price_str;
                            } else {
                                $request_details = $vehicle_str . ' - ' . $request_type_label;
                                if (isset($form_data['services']) && is_array($form_data['services']) && !empty($form_data['services'])) {
                                    $request_details .= ' (' . implode(', ', array_slice($form_data['services'], 0, 3)) . ')';
                                }
                            }
                        } elseif (isset($form_data['timestamp'])) {
                            $request_details = $request_type_label;
                        }
                        
                        $request_date = isset($form_data['timestamp']) ? $form_data['timestamp'] : $created_at;
                        
                        // Get partner email and phone
                        $partner_email = '';
                        $partner_phone = '';
                        if ($partner_id > 0) {
                            $partner_user = get_userdata($partner_id);
                            if ($partner_user) {
                                $partner_email = $partner_user->user_email;
                                $partner_phone = get_user_meta($partner_id, 'phone_number', true) ?: '';
                            }
                        }
                        
                        $customer_requests[] = array(
                            'id' => $request_id . '_partner_' . $partner_id,
                            'request_type' => $request_type_label,
                            'request_details' => $request_details,
                            'partner_id' => $partner_id,
                            'partner_name' => $partner_name,
                            'partner_tier' => $partner_tier,
                            'partner_rating' => floatval($partner_rating),
                            'partner_location' => $partner_location,
                            'partner_email' => $partner_email,
                            'partner_phone' => $partner_phone,
                            'status' => $status,
                            'request_date' => $request_date,
                            'quotes_received' => 0,
                            'last_update' => sprintf(_x('%s ezelőtt', 'időintervallum', 'wheelfy'), human_time_diff(strtotime($request_date), current_time('timestamp')))
                        );
                        }
                    }
                }
                
                // Query 3: Get requests from transients (recent form submissions with partner assigned)
                global $wpdb;
                $transient_prefix = '_transient_car_accessories_request_';
                $transient_timeout_prefix = '_transient_timeout_car_accessories_request_';
                
                // Get all transients that match our pattern (including partner-specific ones)
                $transient_keys = $wpdb->get_col($wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} 
                    WHERE (option_name LIKE %s OR option_name LIKE %s)
                    AND option_name NOT LIKE %s
                    ORDER BY option_id DESC",
                    $transient_prefix . '%',
                    $transient_prefix . '%_partner_%',
                    $transient_timeout_prefix . '%'
                ));
                
                // Track which base request IDs we've already processed to avoid duplicates
                $processed_request_ids = array();
                
                // First pass: collect all partner-specific transients (they take priority)
                $partner_transients = array();
                $base_transients = array();
                
                foreach ($transient_keys as $transient_key) {
                    $key_part = str_replace($transient_prefix, '', $transient_key);
                    if (strpos($key_part, '_partner_') !== false) {
                        $parts = explode('_partner_', $key_part);
                        $base_id = $parts[0];
                        $partner_transients[$base_id] = $transient_key;
                    } else {
                        $base_transients[$key_part] = $transient_key;
                    }
                }
                
                // Process transients - partner-specific ones take priority over base ones
                foreach ($transient_keys as $transient_key) {
                    // Extract request_id and partner_id if present
                    $key_part = str_replace($transient_prefix, '', $transient_key);
                    if (strpos($key_part, '_partner_') !== false) {
                        $parts = explode('_partner_', $key_part);
                        $request_id = $parts[0];
                        $partner_id = isset($parts[1]) ? intval($parts[1]) : 0;
                        $form_data = get_transient('car_accessories_request_' . $request_id . '_partner_' . $partner_id);
                    } else {
                        $request_id = $key_part;
                        
                        // SKIP base transient if a partner-specific version exists
                        // This prevents duplicate entries (one with partner, one without)
                        if (isset($partner_transients[$request_id])) {
                            continue; // Partner version will be processed instead
                        }
                        
                        $form_data = get_transient('car_accessories_request_' . $request_id);
                        $partner_id = isset($form_data['partner_id']) ? intval($form_data['partner_id']) : 0;
                    }
                    
                    // Skip if we've already processed this base request ID
                    if (isset($processed_request_ids[$request_id])) {
                        continue;
                    }
                    
                    if ($form_data && isset($form_data['timestamp'])) {
                        // CRITICAL SECURITY FIX: Only show requests that belong to the current customer
                        // Check if this request belongs to the current logged-in user
                        if (isset($form_data['customer_id'])) {
                            // If customer_id is set, it MUST match current user
                            if (intval($form_data['customer_id']) !== $current_user_id) {
                                continue; // Skip - this request belongs to another customer
                            }
                        } elseif (isset($form_data['customer_email'])) {
                            // Fallback: Check by email if customer_id not set
                            if ($form_data['customer_email'] !== $current_user_email) {
                                continue; // Skip - this request belongs to another customer
                            }
                        } else {
                            // No customer identifier - skip this transient for security
                            // These are orphan requests without ownership
                            continue;
                        }
                        
                        // Skip if already added from user meta (check by base request ID)
                        $already_added = false;
                        foreach ($customer_requests as $existing_request) {
                            // Check if the base request ID matches (ignore partner suffix)
                            $existing_base_id = $existing_request['id'];
                            if (strpos($existing_base_id, '_partner_') !== false) {
                                $existing_base_id = explode('_partner_', $existing_base_id)[0];
                            }
                            if ($existing_base_id === $request_id) {
                                $already_added = true;
                                break;
                            }
                        }
                        if ($already_added) {
                            continue;
                        }
                        
                        // Mark this base request ID as processed
                        $processed_request_ids[$request_id] = true;
                        
                        $status = isset($form_data['status']) ? $form_data['status'] : 'pending';
                        
                        // Get partner info
                        $partner_name = __('Nincs kijelölve', 'wheelfy');
                        $partner_tier = '';
                        $partner_rating = 4.5;
                        $partner_location = __('Helyszín nincs megadva', 'wheelfy');
                        
                        if ($partner_id > 0) {
                            $partner_user = get_userdata($partner_id);
                            if ($partner_user) {
                                $partner_name = get_user_meta($partner_id, 'business_name', true);
                                if (empty($partner_name)) {
                                    $partner_name = $partner_user->display_name ?: $partner_user->user_login;
                                }
                                $partner_tier = function_exists('wheelfy_get_partner_badge_tier') ? wheelfy_get_partner_badge_tier($partner_id) : '';
                                // Get dynamic rating from reviews, fallback to stored rating or 0.0
                                if (function_exists('wheelfy_get_partner_dynamic_rating')) {
                                    $partner_rating = wheelfy_get_partner_dynamic_rating($partner_id);
                                    if ($partner_rating == 0.0) {
                                        $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                        if (empty($partner_rating) || $partner_rating === '0') {
                                            $partner_rating = 0.0; // Show 0.0 if no reviews instead of fake 4.5
                                        } else {
                                            $partner_rating = floatval($partner_rating);
                                        }
                                    }
                                } else {
                                    $partner_rating = get_user_meta($partner_id, 'partner_rating', true);
                                    if (empty($partner_rating) || $partner_rating === '0') {
                                        $partner_rating = 0.0;
                                    } else {
                                        $partner_rating = floatval($partner_rating);
                                    }
                                }
                                $partner_location = get_user_meta($partner_id, 'user_location', true) ?: __('Helyszín nincs megadva', 'wheelfy');
                            }
                        }
                        
                        // Build request type and details from form_data (same as Query 2 – Sell Car shows one row per dealer)
                        $req_type = isset($form_data['request_type']) ? $form_data['request_type'] : '';
                        $request_type_label = 'Car Services';
                        if ($req_type === 'sell_car') {
                            $request_type_label = 'Sell Car Request';
                        } elseif (!empty($req_type)) {
                            $request_type_label = $req_type;
                        }
                        $request_details = 'Service Request';
                        if (isset($form_data['make']) && isset($form_data['model']) && isset($form_data['year'])) {
                            $vehicle_str = $form_data['year'] . ' ' . $form_data['make'] . ' ' . $form_data['model'];
                            if ($req_type === 'sell_car') {
                                $price_str = isset($form_data['price']) && $form_data['price'] !== '' ? ' (Ft ' . $form_data['price'] . ')' : '';
                                $request_details = $vehicle_str . ' - ' . $request_type_label . $price_str;
                            } else {
                                $request_details = $vehicle_str . ' - ' . $request_type_label;
                                if (isset($form_data['services']) && is_array($form_data['services']) && !empty($form_data['services'])) {
                                    $request_details .= ' (' . implode(', ', array_slice($form_data['services'], 0, 3)) . ')';
                                }
                            }
                        }
                        
                        // Get partner email and phone
                        $partner_email = '';
                        $partner_phone = '';
                        if ($partner_id > 0) {
                            $partner_user = get_userdata($partner_id);
                            if ($partner_user) {
                                $partner_email = $partner_user->user_email;
                                $partner_phone = get_user_meta($partner_id, 'phone_number', true) ?: '';
                            }
                        }
                        
                        $customer_requests[] = array(
                            'id' => $request_id . '_partner_' . $partner_id,
                            'request_type' => $request_type_label,
                            'request_details' => $request_details,
                            'partner_id' => $partner_id,
                            'partner_name' => $partner_name,
                            'partner_tier' => $partner_tier,
                            'partner_rating' => floatval($partner_rating),
                            'partner_location' => $partner_location,
                            'status' => $status,
                            'request_date' => $form_data['timestamp'],
                            'quotes_received' => 0,
                            'last_update' => human_time_diff(strtotime($form_data['timestamp']), current_time('timestamp')) . ' ago'
                        );
                    }
                }
                
                // Dedupe by id so one request is never shown twice (e.g. same request from user meta + transient)
                $seen_ids = array();
                $customer_requests = array_values(array_filter($customer_requests, function($r) use (&$seen_ids) {
                    $id = isset($r['id']) ? $r['id'] : '';
                    if ($id === '' || isset($seen_ids[$id])) {
                        return false;
                    }
                    $seen_ids[$id] = true;
                    return true;
                }));
                
                // Sort by date (newest first)
                usort($customer_requests, function($a, $b) {
                    return strtotime($b['request_date']) - strtotime($a['request_date']);
                });
                
                // Calculate actual request count for badge
                $active_requests_count = count($customer_requests);
                
                if (empty($customer_requests)) :
                ?>
                <div class="requests-list" id="customerRequestsList" data-total-count="0" data-initial-limit="8">
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 12h6m-3-3v6m-9 1V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            </svg>
                        </div>
                        <h3 class="empty-state-title"><?php esc_html_e('Még nincs kérés', 'wheelfy'); ?></h3>
                        <p class="empty-state-text"><?php esc_html_e('Még nem nyújtott be szolgáltatási kérést.', 'wheelfy'); ?></p>
                    </div>
                </div>
                <?php else : 
                    // Paginate initial render (Load More will fetch more via AJAX)
                    $initial_requests_limit = 8;
                    // Show ALL requests (not just accepted) - allows real-time viewing
                    // The filter dropdown will handle filtering by status
                    $all_requests = array_slice($customer_requests, 0, $initial_requests_limit);
                ?>
                <div class="requests-list" id="customerRequestsList" data-total-count="<?php echo esc_attr($active_requests_count); ?>" data-initial-limit="<?php echo esc_attr($initial_requests_limit); ?>">
                    <?php foreach ($all_requests as $request) : 
                        $request_id = $request['id'];
                        $request_type = $request['request_type'];
                        $request_details = $request['request_details'];
                        $partner_id = isset($request['partner_id']) ? $request['partner_id'] : 0;
                        $partner_name = $request['partner_name'];
                        $partner_tier = isset($request['partner_tier']) ? $request['partner_tier'] : '';
                        // Get rating - use dynamic rating if partner_id exists
                        $partner_rating = 0.0;
                        if (isset($request['partner_rating'])) {
                            $partner_rating = floatval($request['partner_rating']);
                        }
                        // Recalculate dynamic rating for display
                        if ($partner_id > 0 && function_exists('wheelfy_get_partner_dynamic_rating')) {
                            $dynamic_rating = wheelfy_get_partner_dynamic_rating($partner_id);
                            if ($dynamic_rating > 0.0) {
                                $partner_rating = $dynamic_rating;
                            } elseif ($partner_rating == 0.0 || $partner_rating == 4.5) {
                                // If no reviews, check stored rating or show 0.0
                                $stored_rating = get_user_meta($partner_id, 'partner_rating', true);
                                if (!empty($stored_rating) && $stored_rating !== '0') {
                                    $partner_rating = floatval($stored_rating);
                                } else {
                                    $partner_rating = 0.0;
                                }
                            }
                        }
                        $partner_location = isset($request['partner_location']) ? $request['partner_location'] : __('Helyszín nincs megadva', 'wheelfy');
                        $status = $request['status'];
                        $request_date = $request['request_date'];
                        $quotes_received = $request['quotes_received'];
                        $last_update = $request['last_update'];
                        
                        // Format date
                        $formatted_date = date('M d, Y g:i A', strtotime($request_date));
                        
                        // Status badge class
                        $status_class = 'status-' . $status;
                        $status_text = ucfirst(str_replace('-', ' ', $status));
                        
                        // Get partner logo
                        $logo_url = '';
                        if ($partner_id > 0) {
                            $logo_id = get_user_meta($partner_id, 'partner_logo_id', true);
                            if (empty($logo_id)) {
                                $logo_id = get_user_meta($partner_id, 'profile_image_id', true);
                            }
                            if ($logo_id && is_numeric($logo_id)) {
                                $logo_url = wp_get_attachment_image_url($logo_id, 'thumbnail');
                                if (!$logo_url) {
                                    $logo_url = wp_get_attachment_image_url($logo_id, 'medium');
                                }
                            }
                        }
                        if (empty($logo_url) && $partner_id > 0) {
                            $logo_url = get_avatar_url($partner_id, array('size' => 64, 'default' => 'mm'));
                        } elseif (empty($logo_url)) {
                            // Fallback avatar using first letter
                            $initials = strtoupper(substr($partner_name, 0, 1));
                            $logo_url = 'https://ui-avatars.com/api/?name=' . urlencode($partner_name) . '&size=64&background=random';
                        }
                        
                        // Extract city from location
                        $city = $partner_location;
                        if (strpos($partner_location, ',') !== false) {
                            $parts = explode(',', $partner_location);
                            $city = trim($parts[0]);
                        }
                    ?>
                    <div class="request-card customer-request-card" 
                         data-request-id="<?php echo esc_attr($request['id']); ?>" 
                         data-status="<?php echo esc_attr($status); ?>"
                         data-request-details="<?php echo esc_attr($request_details); ?>"
                         data-request-date="<?php echo esc_attr($request_date); ?>"
                         data-partner-data='<?php 
                        // Get partner contact info
                        $partner_email = '';
                        $partner_phone = '';
                        $partner_price = '';
                        $partner_price_currency = '';
                        if ($partner_id > 0) {
                            $partner_user = get_userdata($partner_id);
                            $partner_email = $partner_user ? $partner_user->user_email : '';
                            $partner_phone = get_user_meta($partner_id, 'phone_number', true);
                            $partner_price = get_user_meta($partner_id, 'partner_price', true);
                            $partner_price_currency = get_user_meta($partner_id, 'partner_price_currency', true) ?: 'HUF';
                        }
                        
                        // Format price
                        $price_display = __('Nincs beállítva', 'wheelfy');
                        if ($partner_price) {
                            $currency_symbols = array('USD' => '$', 'HUF' => 'Ft', 'EUR' => '€');
                            $symbol = isset($currency_symbols[$partner_price_currency]) ? $currency_symbols[$partner_price_currency] : 'Ft';
                            $price_display = number_format(floatval($partner_price), 2) . ' ' . $symbol . ' ' . $partner_price_currency;
                        }
                        
                        // Calculate dynamic rating for modal (recalculate here to ensure it's fresh)
                        $modal_partner_rating = $partner_rating; // Use existing rating as fallback
                        if ($partner_id > 0 && function_exists('wheelfy_get_partner_dynamic_rating')) {
                            $dynamic_rating = wheelfy_get_partner_dynamic_rating($partner_id);
                            if ($dynamic_rating > 0.0) {
                                $modal_partner_rating = $dynamic_rating;
                            } elseif ($modal_partner_rating == 0.0 || $modal_partner_rating == 4.5) {
                                // If no reviews, check stored rating or show 0.0
                                $stored_rating = get_user_meta($partner_id, 'partner_rating', true);
                                if (!empty($stored_rating) && $stored_rating !== '0') {
                                    $modal_partner_rating = floatval($stored_rating);
                                } else {
                                    $modal_partner_rating = 0.0;
                                }
                            }
                        }
                        
                        // Use modal_partner_rating for both card display and data attribute to ensure consistency
                        $display_rating = $modal_partner_rating;
                        
                        // Get partner type
                        $partner_type = '';
                        if ($partner_id > 0) {
                            $partner_type = get_user_meta($partner_id, 'partner_type', true) ?: '';
                        }
                        
                        $partner_data = array(
                            'id' => $partner_id,
                            'name' => $partner_name,
                            'logo' => $logo_url,
                            'tier' => $partner_tier,
                            'rating' => number_format($modal_partner_rating, 1),
                            'location' => $partner_location,
                            'price' => $price_display,
                            'email' => $partner_email,
                            'phone' => $partner_phone ?: __('Nincs beállítva', 'wheelfy'),
                            'status' => $status,
                            'partner_type' => $partner_type
                        );
                        echo esc_attr(json_encode($partner_data));
                    ?>'>
                        <div class="request-partner-info">
                            <div class="partner-logo">
                                <img 
                                    src="<?php echo esc_url($logo_url); ?>" 
                                    alt="<?php echo esc_attr($partner_name); ?>"
                                    loading="lazy"
                                    width="64"
                                    height="64"
                                    onerror="this.onerror=null; this.src='<?php echo esc_url(get_avatar_url(0, array('size' => 64, 'default' => 'mm'))); ?>';"
                                >
                            </div>
                            <div class="request-details">
                                <div class="request-partner-name">
                                    <h3><?php echo esc_html($partner_name); ?></h3>
                                    <?php if ($partner_tier === 'premium') : ?>
                                        <span class="badge badge-premium">⭐ <?php esc_html_e('Prémium', 'wheelfy'); ?></span>
                                    <?php elseif ($partner_tier === 'exclusive') : ?>
                                        <span class="badge badge-exclusive">💎 <?php esc_html_e('Exkluzív', 'wheelfy'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="request-meta">
                                    <span class="rating" data-partner-id="<?php echo esc_attr($partner_id); ?>" data-rating="<?php echo esc_attr($display_rating); ?>" id="requestRating_<?php echo esc_attr($request_id); ?>">⭐ <?php echo number_format($display_rating, 1); ?></span>
                                    <span>•</span>
                                    <div class="location">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                            <circle cx="12" cy="10" r="3"></circle>
                                        </svg>
                                        <span><?php echo esc_html($city); ?></span>
                                    </div>
                                </div>
                                <div class="request-info">
                                    <p class="request-description"><?php echo esc_html($request_details); ?></p>
                                    <span class="request-date"><?php echo esc_html($formatted_date); ?></span>
                            </div>
                            </div>
                        </div>
                        <div class="request-actions">
                            <?php 
                            // Get offer details for bidding workflow
                            $offer_price = isset($request['offer_price']) ? floatval($request['offer_price']) : 0;
                            $offer_note = isset($request['offer_note']) ? $request['offer_note'] : '';
                            $final_sale_price = isset($request['final_sale_price']) ? floatval($request['final_sale_price']) : 0;
                            $is_sell_car = (strtolower($request_type) === 'sell_car' || stripos($request_type, 'sell car') !== false || stripos($request_details, 'Sell Car Request') !== false);
                            ?>
                            <?php if ($status === 'waiting_customer_approval') : ?>
                                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                    <span class="badge badge-offer-pending" data-request-id="<?php echo esc_attr($request_id); ?>" style="background: hsl(280 70% 50% / 0.1); color: hsl(280 70% 50%); border: 1px solid hsl(280 70% 50% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">
                                        Offer: Ft <?php echo number_format($offer_price, 0, '.', ' '); ?>
                                    </span>
                                    <button 
                                        type="button" 
                                        class="btn-approve-offer" 
                                        data-request-id="<?php echo esc_attr($request_id); ?>"
                                        data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                        data-offer-price="<?php echo esc_attr($offer_price); ?>"
                                        title="<?php esc_attr_e('Ajánlat elfogadása', 'wheelfy'); ?>"
                                        style="background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        Approve Offer
                                    </button>
                                </div>
                            <?php elseif ($is_sell_car && in_array($status, array('bid_submitted', 'negotiating'))) : ?>
                                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                    <span class="badge badge-bid" style="background: hsl(var(--primary) / 0.1); color: hsl(var(--primary)); border: 1px solid hsl(var(--primary) / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 700;">
                                        Bid: Ft <?php echo number_format($offer_price, 0, '.', ' '); ?>
                                    </span>
                                    <button 
                                        type="button" 
                                        class="btn-select-dealer" 
                                        data-request-id="<?php echo esc_attr($request_id); ?>"
                                        data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                        data-partner-name="<?php echo esc_attr($partner_name); ?>"
                                        data-offer-price="<?php echo esc_attr($offer_price); ?>"
                                        title="<?php esc_attr_e('Kereskedő kiválasztása és ár jóváhagyása', 'wheelfy'); ?>"
                                        style="background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 600; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        Select Dealer
                                    </button>
                                </div>
                            <?php elseif ($is_sell_car && $status === 'final_price_sent') : ?>
                                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                    <span class="badge badge-final-price" style="background: hsl(var(--primary) / 0.1); color: hsl(var(--primary)); border: 1px solid hsl(var(--primary) / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">
                                        Price Sent: Ft <?php echo number_format($final_sale_price, 0, '.', ' '); ?>
                                    </span>
                                    <span style="font-size: 0.75rem; color: hsl(var(--muted-foreground)); font-style: italic;"><?php esc_html_e('Várakozás a kereskedő elfogadására...', 'wheelfy'); ?></span>
                                </div>
                            <?php elseif ($is_sell_car && $status === 'not_selected') : ?>
                                <span class="badge badge-not-selected" style="background: hsl(var(--muted) / 0.5); color: hsl(var(--muted-foreground)); border: 1px solid hsl(var(--border)); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem;">
                                    Not Selected
                                </span>
                            <?php elseif ($is_sell_car && $status === 'dealer_confirmed') : ?>
                                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                    <span class="badge badge-confirmed" style="background: hsl(142 76% 36% / 0.2); color: hsl(142 76% 36%); border: 1px solid hsl(142 76% 36% / 0.4); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 700;">
                                        Dealer Accepted!
                                    </span>
                                    <span style="font-size: 0.75rem; color: hsl(var(--muted-foreground));"><?php esc_html_e('Folyamat folyamatban...', 'wheelfy'); ?></span>
                                </div>
                            <?php elseif ($status === 'accepted') : ?>
                                <?php if ($is_sell_car) : ?>
                                    <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                        <span class="badge badge-accepted" data-request-id="<?php echo esc_attr($request_id); ?>" style="background: hsl(142 76% 36% / 0.1); color: hsl(142 76% 36%); border: 1px solid hsl(142 76% 36% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">
                                            Dealer Interested
                                        </span>
                                        <button 
                                            type="button" 
                                            class="btn-confirm-sale" 
                                            data-request-id="<?php echo esc_attr($request_id); ?>"
                                            data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                            title="<?php esc_attr_e('Értékesítés jóváhagyása', 'wheelfy'); ?>"
                                            style="background: hsl(142 76% 36%); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            Confirm Sale (Legacy)
                                        </button>
                                    </div>
                                <?php else : ?>
                                    <span class="badge badge-accepted" data-request-id="<?php echo esc_attr($request_id); ?>">
                                        Accepted
                                    </span>
                                <?php endif; ?>
                            <?php elseif ($status === 'in_progress' || $status === 'in-progress') : ?>
                                <span class="badge request-status-badge status-in-progress" data-request-id="<?php echo esc_attr($request_id); ?>">
                                    In Progress
                                </span>
                            <?php elseif ($status === 'pending_completion') : ?>
                                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                                    <span class="badge badge-pending-confirmation" data-request-id="<?php echo esc_attr($request_id); ?>" style="background: hsl(35 100% 50% / 0.1); color: hsl(35 100% 50%); border: 1px solid hsl(35 100% 50% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">
                                        Awaiting Your Confirmation
                                    </span>
                                    <button 
                                        type="button" 
                                        class="btn-confirm-completion" 
                                        data-request-id="<?php echo esc_attr($request_id); ?>"
                                        data-partner-id="<?php echo esc_attr($partner_id); ?>"
                                        title="<?php esc_attr_e('Befejezés jóváhagyása', 'wheelfy'); ?>"
                                        style="background: hsl(142 76% 36%); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                        </svg>
                                        Confirm Completion
                                    </button>
                                </div>
                            <?php elseif ($status === 'complete' || $status === 'completed') : ?>
                                <span class="badge request-status-badge status-completed" data-request-id="<?php echo esc_attr($request_id); ?>">
                                    Completed
                                </span>
                            <?php elseif ($status === 'cancelled') : ?>
                                <span class="badge badge-cancelled" data-request-id="<?php echo esc_attr($request_id); ?>">
                                    Cancelled
                                </span>
                            <?php else : ?>
                                <div class="request-status-actions" style="display: flex; align-items: center; gap: 0.75rem;">
                                    <span class="badge badge-not-accepted" data-request-id="<?php echo esc_attr($request_id); ?>">
                                        pending
                                    </span>
                                    <button 
                                        type="button" 
                                        class="btn-cancel-request" 
                                        data-request-id="<?php echo esc_attr($request_id); ?>"
                                        title="<?php esc_attr_e('Kérés törlése', 'wheelfy'); ?>"
                                        style="background: hsl(var(--destructive)); color: hsl(var(--destructive-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="18" y1="6" x2="6" y2="18"></line>
                                            <line x1="6" y1="6" x2="18" y2="18"></line>
                                        </svg>
                                        Cancel
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="requests-load-more-wrap" id="customerRequestsLoadMoreWrap" style="display: none; justify-content: center; margin-top: 1rem;">
                    <button
                        type="button"
                        id="loadMoreCustomerRequests"
                        data-original-text="<?php esc_attr_e('Továbbiak betöltése', 'wheelfy'); ?>"
                        style="background: hsl(var(--card)); color: hsl(var(--foreground)); border: 1px solid hsl(var(--border)); padding: 0.75rem 1.25rem; border-radius: 0.875rem; cursor: pointer; font-size: 0.95rem; font-weight: 650; transition: all 0.2s; display: none; align-items: center; gap: 0.5rem;"
                    >
                        <?php _e('Továbbiak betöltése', 'wheelfy'); ?>
                    </button>
                </div>
            </div>
        </section>

        <!-- Accepted Request Modal -->
        <div id="acceptedRequestModal" class="request-modal-overlay">
            <div class="request-modal">
                <div class="request-modal-header">
                    <h2 class="request-modal-title" id="modalPartnerName"><?php esc_html_e('Partner adatai', 'wheelfy'); ?></h2>
                    <button class="request-modal-close" id="closeAcceptedRequestModal">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                <div class="request-modal-body" id="acceptedRequestModalBody">
                    <!-- Content will be populated dynamically -->
                </div>
            </div>
        </div>

        <!-- Messages Section -->
        <section id="messagesSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php esc_html_e('Üzenetek', 'wheelfy'); ?></h1>
            </div>
            <div class="messaging-container">
                <!-- Conversation List (Left Panel) -->
                <div class="conversations-panel">
                    <div class="conversations-header">
                        <h2><?php esc_html_e('Beszélgetések', 'wheelfy'); ?></h2>
                        <input type="text" placeholder="<?php esc_attr_e('Beszélgetések keresése...', 'wheelfy'); ?>" class="search-input" id="conversationSearch">
                    </div>
                    <div class="conversations-list" id="conversationsList">
                        <div class="conversations-loading" id="conversationsLoading" style="text-align: center; padding: 2rem;">
                            <p>Loading conversations...</p>
                        </div>
                        <div class="empty-state" id="conversationsEmpty" style="display: none;">
                            <div class="empty-state-icon">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path>
                                </svg>
                            </div>
                            <h3 class="empty-state-title"><?php esc_html_e('Nincs beszélgetés', 'wheelfy'); ?></h3>
                            <p class="empty-state-text"><?php esc_html_e('Kezdjen beszélgetést egy partnerrel, miután elfogadják a kérését.', 'wheelfy'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Chat Window (Right Panel) -->
                <div class="chat-panel" id="chatPanel" style="display: none;">
                    <div class="chat-header">
                        <div class="chat-partner-info">
                            <a href="#" class="chat-partner-avatar-link" id="chatPartnerAvatarLink2"><div class="chat-partner-avatar" id="chatPartnerAvatar2"></div></a>
                            <div>
                                <a href="#" class="partner-profile-link chat-partner-name-link" id="chatPartnerNameLink2"><h3 class="chat-partner-name" id="chatPartnerName2"></h3></a>
                                <span class="chat-status status-active" id="chatStatus2">Online</span>
                            </div>
                        </div>
                    </div>
                    <div class="chat-messages" id="chatMessages" role="log" aria-live="polite" aria-relevant="additions" aria-label="<?php esc_attr_e('Chat üzenetek', 'wheelfy'); ?>" tabindex="-1">
                        <div class="messages-loading" id="messagesLoading" style="text-align: center; padding: 2rem;" role="status" aria-live="polite">
                            <p><?php _e('Üzenetek betöltése...', 'wheelfy'); ?></p>
                        </div>
                    </div>
                    <!-- Screen reader status announcements -->
                    <div id="chatStatusAnnouncements" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
                    <div id="chatReadOnlyNotice" class="chat-readonly-notice" style="display: none;" role="alert"><?php echo esc_html(__('This conversation is read-only. The request has been completed.', 'wheelfy')); ?></div>
                    <div id="chatToast" class="chat-toast" role="alert" aria-live="assertive" style="display: none;"></div>
                    <!-- Reply Preview Bar -->
                    <div id="replyPreviewBar" class="reply-preview-bar" style="display: none;" role="region" aria-label="<?php esc_attr_e('Válasz előnézet', 'wheelfy'); ?>">
                        <div class="reply-preview-content">
                            <div class="reply-preview-info">
                                <span class="reply-preview-label">Replying to</span>
                                <span class="reply-preview-name" id="replyPreviewName"></span>
                            </div>
                            <div class="reply-preview-text" id="replyPreviewText"></div>
                        </div>
                        <button type="button" id="cancelReplyBtn" class="reply-preview-close" aria-label="<?php esc_attr_e('Mégse', 'wheelfy'); ?>" title="<?php esc_attr_e('Mégse', 'wheelfy'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                        <input type="hidden" id="replyToMessageId" value="">
                    </div>
                    <div class="chat-composer">
                        <form id="messageForm">
                            <input type="hidden" id="currentThreadId" value="">
                            <div class="composer-attachments" id="composerAttachments" style="display: none;"></div>
                            <div class="composer-input-wrapper">
                                <button type="button" class="btn-icon attachment-btn" id="attachmentBtn" title="<?php esc_attr_e('Fájl csatolása', 'wheelfy'); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                </button>
                                <input type="file" id="fileInput" style="display: none;" accept="image/*,.pdf,.doc,.docx,.zip" multiple>
                                <textarea id="messageInput" class="composer-input" placeholder="<?php esc_attr_e('Írja meg üzenetét...', 'wheelfy'); ?>" rows="1"></textarea>
                                <button type="submit" class="btn-icon send-btn" id="sendBtn" title="<?php esc_attr_e('Küldés', 'wheelfy'); ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="22" y1="2" x2="11" y2="13"></line>
                                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- No Chat Selected State -->
                <div class="chat-placeholder" id="chatPlaceholder">
                    <div class="placeholder-content">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path>
                        </svg>
                        <h3>Select a conversation</h3>
                        <p>Choose a conversation from the list to start messaging</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Reviews Section -->
        <section id="reviewsSection" class="dashboard-section">
            <div class="section-header">
                <div class="section-header-content">
                    <h1><?php _e('Általam írt értékelések', 'wheelfy'); ?></h1>
                    <p class="section-description"><?php _e('Kezelje és kövesse nyomon az összes értékelését a partnerekről és szolgáltatásokról', 'wheelfy'); ?></p>
                </div>
                <div class="header-actions">
                    <select class="filter-select" id="filterMyReviews">
                        <option value="all"><?php _e('All Reviews', 'wheelfy'); ?></option>
                        <option value="5"><?php _e('5 Stars', 'wheelfy'); ?></option>
                        <option value="4"><?php _e('4 Stars', 'wheelfy'); ?></option>
                        <option value="3"><?php _e('3 Stars', 'wheelfy'); ?></option>
                        <option value="2"><?php _e('2 Stars', 'wheelfy'); ?></option>
                        <option value="1"><?php _e('1 Star', 'wheelfy'); ?></option>
                    </select>
                    <input type="search" class="search-input" placeholder="<?php esc_attr_e('Search reviews...', 'wheelfy'); ?>" id="searchMyReviews">
                    <button class="btn btn-primary" id="addReviewBtn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <?php _e('Új értékelés hozzáadása', 'wheelfy'); ?>
                    </button>
                </div>
            </div>
            <div class="profile-content">
                <div class="reviews-list" id="reviewsList">
                    <div class="reviews-loading" id="reviewsLoading" style="text-align: center; padding: 2rem;">
                        <p>Loading reviews...</p>
                    </div>
                    <div class="empty-state" id="reviewsEmpty" style="display: none;">
                        <div class="empty-state-icon">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"></path>
                            </svg>
                        </div>
                        <h3 class="empty-state-title"><?php _e('Még nincsenek értékelések', 'wheelfy'); ?></h3>
                        <p class="empty-state-text"><?php _e('Még nem írt értékelést. Kattintson az "Új értékelés hozzáadása" gombra a kezdéshez.', 'wheelfy'); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Review Modal -->
            <div id="reviewModal" class="review-modal" style="display: none;">
                <div class="review-modal-content">
                    <div class="review-modal-header">
                        <h2 id="reviewModalTitle"><?php _e('Új értékelés hozzáadása', 'wheelfy'); ?></h2>
                        <button class="review-modal-close" id="closeReviewModal">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                                    </div>
                    <div class="review-modal-body">
                        <form id="reviewForm">
                            <input type="hidden" id="reviewId" name="review_id" value="">
                            <input type="hidden" id="reviewPartnerId" name="partner_id" value="">
                            
                            <div class="form-group">
                                <label for="reviewPartnerSelect"><?php _e('Partner kiválasztása', 'wheelfy'); ?></label>
                                <div class="partner-search-wrapper">
                                    <input type="text" id="reviewPartnerSearch" class="form-input" placeholder="<?php esc_attr_e('Partnerek keresése...', 'wheelfy'); ?>" autocomplete="off">
                                    <div id="partnerSearchResults" class="partner-search-results" style="display: none;"></div>
                                    </div>
                                <div id="selectedPartnerInfo" class="selected-partner-info" style="display: none;">
                                    <div class="selected-partner-name"></div>
                                    <button type="button" class="btn-link" id="changePartnerBtn">Change</button>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><?php _e('Értékelés', 'wheelfy'); ?></label>
                                <div class="rating-input" id="ratingInput">
                                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                                        <button type="button" class="rating-star" data-rating="<?php echo $i; ?>">
                                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                        </svg>
                                        </button>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" id="reviewRating" name="rating" value="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="reviewText"><?php _e('Értékelés szövege', 'wheelfy'); ?></label>
                                <textarea id="reviewText" name="review_text" class="form-textarea" rows="5" placeholder="<?php esc_attr_e('Írja le a véleményét itt...', 'wheelfy'); ?>" required></textarea>
                                </div>
                            
                            <div class="form-actions">
                                <button type="button" class="btn btn-outline" id="cancelReviewBtn"><?php _e('Mégse', 'wheelfy'); ?></button>
                                <button type="submit" class="btn btn-primary" id="submitReviewBtn"><?php _e('Értékelés beküldése', 'wheelfy'); ?></button>
                            </div>
                        </form>
                        </div>
                </div>
            </div>
        </section>

        <!-- Notifications Section -->
        <section id="notificationsSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php _e('Értesítések', 'wheelfy'); ?></h1>
                <button class="edit-btn btn-sm" id="markAllReadBtn" style="display: none;">
                    <?php _e('Összes megjelölése olvasottként', 'wheelfy'); ?>
                </button>
                                        </div>
            <div class="profile-content">
                <div class="profile-card">
                    <div class="card-body">
                        <div class="activity-timeline" id="notificationsList">
                            <div class="empty-state" id="notificationsEmpty" style="display: none;">
                                <div class="empty-state-icon">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                    </svg>
                                </div>
                                <h3 class="empty-state-title"><?php _e('Nincsenek értesítések', 'wheelfy'); ?></h3>
                                <p class="empty-state-text"><?php _e('Minden értesítést megnézett!', 'wheelfy'); ?></p>
                                </div>
                            <div class="notifications-loading" id="notificationsLoading" style="text-align: center; padding: 2rem;">
                                <p>Loading notifications...</p>
                            </div>
                                    </div>
                                </div>
                            </div>
                        </div>
        </section>

        <!-- Settings Section -->
        <section id="settingsSection" class="dashboard-section">
            <div class="section-header">
                <h1><?php _e('Beállítások', 'wheelfy'); ?></h1>
                                </div>
            <div class="settings-content">
                <div class="profile-card">
                    <div class="card-header">
                        <h3><?php _e('Értesítési beállítások', 'wheelfy'); ?></h3>
                                </div>
                    <div class="card-body">
                        <div class="settings-item">
                            <div class="settings-label">
                                <label><?php _e('E-mail értesítések', 'wheelfy'); ?></label>
                                <p class="settings-description"><?php _e('Fontos értesítések fogadása e-mailben', 'wheelfy'); ?></p>
                                </div>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                            </div>
                        <div class="settings-item">
                            <div class="settings-label">
                                <label><?php _e('Üzenet értesítések', 'wheelfy'); ?></label>
                                <p class="settings-description"><?php _e('Riasztás kapása új üzenetek érkezésekor', 'wheelfy'); ?></p>
                        </div>
                            <label class="toggle-switch">
                                <?php 
                                $current_user_id = get_current_user_id();
                                $message_notifications_enabled = get_user_meta($current_user_id, 'message_notifications_enabled', true);
                                $message_notifications_checked = ($message_notifications_enabled === '' || $message_notifications_enabled === '1') ? 'checked' : '';
                                ?>
                                <input type="checkbox" id="messageNotificationsToggle" <?php echo $message_notifications_checked; ?>>
                                <span class="toggle-slider"></span>
                                </label>
                        </div>
            </div>
        </div>
    </div>
</section>
    </div>
</div>

<script>
// Make AJAX variables available
var wheelfy = {
    ajaxUrl: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
    nonce: '<?php echo esc_js( wp_create_nonce( 'wheelfy_nonce' ) ); ?>',
    userId: '<?php echo esc_js( get_current_user_id() ); ?>'
};

// Image Modal Functions (Global scope so they can be called from renderMessages)
function openImageModal(imageUrl, imageName) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('imageModalImg');
    const downloadBtn = document.getElementById('imageModalDownload');
    
    if (modal && modalImg) {
        modalImg.src = imageUrl;
        modalImg.alt = imageName || 'Image';
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
        // Set download attribute
        if (downloadBtn) {
            downloadBtn.onclick = function() {
                const link = document.createElement('a');
                link.href = imageUrl;
                link.download = imageName || 'image';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            };
        }
    }
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

/**
 * Update Profile Completion Percentage
 * Calculates based on: Full Name, Email, Phone, Location, Biography
 */
function updateProfileCompletion() {
    const totalFields = 5;
    let filledFields = 0;
    
    // Get values from display elements
    const fullNameValue = document.getElementById('fullNameValue');
    const emailValue = document.getElementById('emailValue');
    const phoneValue = document.getElementById('phoneValue');
    const locationValue = document.getElementById('locationValue');
    const bioText = document.getElementById('bioText');
    
    // Check each field
    if (fullNameValue && fullNameValue.textContent && fullNameValue.textContent !== 'Not added') filledFields++;
    if (emailValue && emailValue.textContent && emailValue.textContent !== 'Not added') filledFields++;
    if (phoneValue && phoneValue.textContent && phoneValue.textContent !== 'Not added') filledFields++;
    if (locationValue && locationValue.textContent && locationValue.textContent !== 'Not added') filledFields++;
    if (bioText && bioText.textContent && !bioText.textContent.includes('haven\'t added') && bioText.textContent !== 'Not added') filledFields++;
    
    // Calculate percentage
    const percentage = Math.round((filledFields / totalFields) * 100);
    
    // Update UI elements
    const completionPercentage = document.getElementById('completionPercentage');
    const completionFill = document.getElementById('completionFill');
    const completionCard = document.querySelector('.completion-card .card-body');
    
    if (completionPercentage) {
        completionPercentage.textContent = percentage + '%';
    }
    
    if (completionFill) {
        completionFill.style.width = percentage + '%';
    }
    
    // Update missing fields message
    if (completionCard) {
        const missingFields = [];
        if (!fullNameValue || !fullNameValue.textContent || fullNameValue.textContent === 'Not added') missingFields.push('Full Name');
        if (!emailValue || !emailValue.textContent || emailValue.textContent === 'Not added') missingFields.push('Email');
        if (!phoneValue || !phoneValue.textContent || phoneValue.textContent === 'Not added') missingFields.push('Phone');
        if (!locationValue || !locationValue.textContent || locationValue.textContent === 'Not added') missingFields.push('Location');
        if (!bioText || !bioText.textContent || bioText.textContent.includes('haven\'t added') || bioText.textContent === 'Not added') missingFields.push('Biography');
        
        // Find or create completion text elements
        let completionTexts = completionCard.querySelectorAll('.completion-text');
        
        if (percentage >= 100) {
            // Clear all existing texts and show complete message
            completionTexts.forEach(el => el.remove());
            const completeMsg = document.createElement('p');
            completeMsg.className = 'completion-text';
            completeMsg.style.color = 'hsl(142 76% 36%)';
            completeMsg.textContent = '✓ Your profile is complete!';
            completionCard.querySelector('.completion-bar').after(completeMsg);
        } else {
            // Update or create missing fields message
            if (completionTexts.length >= 2) {
                completionTexts[1].innerHTML = '<strong>Missing:</strong> ' + missingFields.join(', ');
            } else if (completionTexts.length === 1) {
                const missingMsg = document.createElement('p');
                missingMsg.className = 'completion-text';
                missingMsg.style.fontSize = '0.8rem';
                missingMsg.style.color = 'hsl(var(--muted-foreground))';
                missingMsg.innerHTML = '<strong>Missing:</strong> ' + missingFields.join(', ');
                completionTexts[0].after(missingMsg);
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Recent Activity Load More functionality
    const loadMoreActivitiesBtn = document.getElementById('loadMoreActivities');
    if (loadMoreActivitiesBtn) {
        loadMoreActivitiesBtn.addEventListener('click', function() {
            const total = parseInt(this.getAttribute('data-total'));
            const perPage = parseInt(this.getAttribute('data-per-page'));
            let showing = parseInt(this.getAttribute('data-showing'));
            
            // Show next batch
            const newShowing = Math.min(showing + perPage, total);
            
            // Show hidden items
            const activityList = document.getElementById('recentActivityList');
            if (activityList) {
                const items = activityList.querySelectorAll('.activity-summary-item');
                items.forEach((item, index) => {
                    if (index < newShowing) {
                        item.classList.remove('activity-hidden');
                    }
                });
            }
            
            // Update button
            this.setAttribute('data-showing', newShowing);
            const remaining = total - newShowing;
            
            if (remaining > 0) {
                this.innerHTML = `<span style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                    <?php _e('Továbbiak betöltése', 'wheelfy'); ?> (${remaining} <?php _e('maradt', 'wheelfy'); ?>)
                </span>`;
            } else {
                this.style.display = 'none';
            }
        });
    }
    
    const navItems = document.querySelectorAll('.nav-item[data-section]');
    const navLinks = document.querySelectorAll('.nav-link[data-section]');
    const sections = document.querySelectorAll('.dashboard-section');
    
    // Function to switch sections
    function switchSection(sectionName, clickedElement) {
        // Hide all sections
        sections.forEach(section => section.classList.remove('active'));
        
        // Remove active class from all nav items
        navItems.forEach(nav => nav.classList.remove('active'));
        
        // Show selected section
        const section = document.getElementById(sectionName + 'Section');
        if (section) {
            section.classList.add('active');
            
            // If clicked element is a nav-item, add active class
            if (clickedElement && clickedElement.classList.contains('nav-item')) {
                clickedElement.classList.add('active');
            } else {
                // Find and activate corresponding nav-item
                const correspondingNavItem = document.querySelector(`.nav-item[data-section="${sectionName}"]`);
                if (correspondingNavItem) {
                    correspondingNavItem.classList.add('active');
                }
            }
            
            // Initialize messaging section when shown
            if (sectionName === 'messages') {
                // Stop any existing polling
                if (typeof stopMessagePolling === 'function') {
                    stopMessagePolling();
                }
                // Load conversations (respect search state)
                if (typeof loadConversations === 'function') {
                    const searchInput = document.getElementById('conversationSearch');
                    const searchTerm = searchInput && searchInput.value.trim() ? searchInput.value.trim() : '';
                    loadConversations(searchTerm);
                }
                // Start real-time polling
                if (typeof startMessagePolling === 'function') {
                    startMessagePolling();
                }
            } else {
                // Stop polling when leaving messaging section
                if (typeof stopMessagePolling === 'function') {
                    stopMessagePolling();
                }
            }
            
            // Initialize requests section when shown
            if (sectionName === 'requests') {
                // Stop any existing request polling
                if (typeof stopRequestPolling === 'function') {
                    stopRequestPolling();
                }
                
                // IMPORTANT: Re-apply current filter to PHP-rendered content
                // This ensures the filter state is maintained when switching tabs
                if (typeof applyRequestFilter === 'function') {
                    applyRequestFilter();
                }
                
                // Don't load immediately - let PHP-rendered content show first
                // Start real-time polling which will update silently in background
                if (typeof startRequestPolling === 'function') {
                    // Delay polling start to allow PHP content to be visible first
                    // Polling will update silently without showing loading indicators
                    setTimeout(function() {
                        startRequestPolling();
                    }, 500);
                }
            } else {
                // Stop polling when leaving requests section
                if (typeof stopRequestPolling === 'function') {
                    stopRequestPolling();
                }
            }
            
            // Scroll to top of dashboard content
            const dashboardContent = document.querySelector('.dashboard-content');
            if (dashboardContent) {
                dashboardContent.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }
    
    // Navigation functionality for nav-items
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const targetSection = this.getAttribute('data-section');
            switchSection(targetSection, this);
        });
    });
    
    // Navigation functionality for nav-links (like "View full profile →")
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetSection = this.getAttribute('data-section');
            switchSection(targetSection, this);
        });
    });

    // Profile Image Upload
    const editImageBtn = document.getElementById('editImageBtn');
    const profileImageInput = document.getElementById('profileImageInput');
    const imageUploadActions = document.getElementById('imageUploadActions');
    const saveImageBtn = document.getElementById('saveImageBtn');
    const cancelImageBtn = document.getElementById('cancelImageBtn');
    
    let originalImageState = null;
    let selectedFile = null;
    
    if (editImageBtn && profileImageInput) {
        // Store original state
        const profileImage = document.getElementById('profileImage');
        const profileInitials = document.getElementById('profileInitials');
        if (profileImage) {
            originalImageState = { type: 'image', src: profileImage.src };
        } else if (profileInitials) {
            originalImageState = { type: 'initials', text: profileInitials.textContent.trim() };
        }
        
        editImageBtn.addEventListener('click', function() {
            profileImageInput.click();
        });
        
        profileImageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                selectedFile = file;
                // Preview image
                const reader = new FileReader();
                reader.onload = function(e) {
                    const profileImage = document.getElementById('profileImage');
                    const profileInitials = document.getElementById('profileInitials');
                    
                    if (profileImage) {
                        profileImage.src = e.target.result;
                    } else if (profileInitials) {
                        // Create img element if using initials
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = 'Profile';
                        img.className = 'profile-image';
                        img.id = 'profileImage';
                        profileInitials.parentNode.replaceChild(img, profileInitials);
                    }
                    
                    // Show save/cancel buttons
                    if (imageUploadActions) {
                        imageUploadActions.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Save image
        if (saveImageBtn) {
            saveImageBtn.addEventListener('click', function() {
                if (selectedFile) {
                    // Show loading state
                    saveImageBtn.disabled = true;
                    saveImageBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M10 2C5.58172 2 2 5.58172 2 10C2 14.4183 5.58172 18 10 18C14.4183 18 18 14.4183 18 10C18 5.58172 14.4183 2 10 2Z" stroke="currentColor" stroke-width="2"/><path d="M10 2V6C10 7.10457 10.8954 8 12 8H16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg> <?php _e('Mentés...', 'wheelfy'); ?>';
                    
                    // Upload to server via AJAX
                    const formData = new FormData();
                    formData.append('action', 'upload_profile_image');
                    formData.append('file', selectedFile);
                    formData.append('nonce', wheelfy.nonce);
                    
                    fetch(wheelfy.ajaxUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success && data.data && data.data.url) {
                            // Update or create profile image element
                            const profileImageContainer = document.getElementById('profileImageContainer');
                            let profileImage = document.getElementById('profileImage');
                            const profileInitials = document.getElementById('profileInitials');
                            
                            // If initials exist, replace with image
                            if (profileInitials && !profileImage) {
                                profileInitials.remove();
                                profileImage = document.createElement('img');
                                profileImage.src = data.data.url;
                                profileImage.alt = 'Profile';
                                profileImage.className = 'profile-image';
                                profileImage.id = 'profileImage';
                                profileImageContainer.insertBefore(profileImage, editImageBtn);
                            } else if (profileImage) {
                                // Update existing image
                                profileImage.src = data.data.url;
                            }
                            
                            // Update original state
                            originalImageState = { type: 'image', src: data.data.url };
                            
                            // Hide buttons
                            if (imageUploadActions) {
                                imageUploadActions.style.display = 'none';
                            }
                            selectedFile = null;
                            profileImageInput.value = '';
                            
                            // Show success message briefly
                            const imageStatus = document.getElementById('imageStatus');
                            if (imageStatus) {
                                imageStatus.textContent = '<?php _e('Kép sikeresen elmentve!', 'wheelfy'); ?>';
                                imageStatus.style.display = 'block';
                                imageStatus.style.color = '#10b981'; // Green color for success
                                imageStatus.style.backgroundColor = 'rgba(16, 185, 129, 0.1)';
                                setTimeout(() => {
                                    imageStatus.style.display = 'none';
                                }, 3000);
                            }
                        } else {
                            // Show error message
                            const errorMsg = data.data && data.data.message ? data.data.message : '<?php _e('Nem sikerült a kép feltöltése. Kérjük, próbálja újra.', 'wheelfy'); ?>';
                            const imageStatus = document.getElementById('imageStatus');
                            if (imageStatus) {
                                imageStatus.textContent = errorMsg;
                                imageStatus.style.display = 'block';
                                imageStatus.style.color = 'hsl(var(--destructive))';
                                imageStatus.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                            }
                            
                            // Revert to original state
                            if (originalImageState) {
                                if (originalImageState.type === 'image') {
                                    const profileImage = document.getElementById('profileImage');
                                    if (profileImage) {
                                        profileImage.src = originalImageState.src;
                                    }
                                } else if (originalImageState.type === 'initials') {
                                    const profileImage = document.getElementById('profileImage');
                                    const profileInitials = document.getElementById('profileInitials');
                                    if (profileImage && !profileInitials) {
                                        const initialsDiv = document.createElement('div');
                                        initialsDiv.className = 'profile-initials';
                                        initialsDiv.id = 'profileInitials';
                                        profileImage.parentNode.replaceChild(initialsDiv, profileImage);
                                    }
                                }
                            }
                        }
                        saveImageBtn.disabled = false;
                        saveImageBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M16.7071 5.29289C17.0976 5.68342 17.0976 6.31658 16.7071 6.70711L8.70711 14.7071C8.31658 15.0976 7.68342 15.0976 7.29289 14.7071L3.29289 10.7071C2.90237 10.3166 2.90237 9.68342 3.29289 9.29289C3.68342 8.90237 4.31658 8.90237 4.70711 9.29289L8 12.5858L15.2929 5.29289C15.6834 4.90237 16.3166 4.90237 16.7071 5.29289Z" fill="currentColor"></path></svg> <?php _e('Mentés', 'wheelfy'); ?>';
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        const imageStatus = document.getElementById('imageStatus');
                        if (imageStatus) {
                            imageStatus.textContent = '<?php _e('Hálózati hiba. Kérjük, ellenőrizze a kapcsolatot és próbálja újra.', 'wheelfy'); ?>';
                            imageStatus.style.display = 'block';
                            imageStatus.style.color = 'hsl(var(--destructive))';
                            imageStatus.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                        }
                        
                        // Revert to original state
                        if (originalImageState) {
                            if (originalImageState.type === 'image') {
                                const profileImage = document.getElementById('profileImage');
                                if (profileImage) {
                                    profileImage.src = originalImageState.src;
                                }
                            } else if (originalImageState.type === 'initials') {
                                const profileImage = document.getElementById('profileImage');
                                const profileInitials = document.getElementById('profileInitials');
                                if (profileImage && !profileInitials) {
                                    const initialsDiv = document.createElement('div');
                                    initialsDiv.className = 'profile-initials';
                                    initialsDiv.id = 'profileInitials';
                                    profileImage.parentNode.replaceChild(initialsDiv, profileImage);
                                }
                            }
                        }
                        
                        // Hide buttons
                        if (imageUploadActions) {
                            imageUploadActions.style.display = 'none';
                        }
                        selectedFile = null;
                        profileImageInput.value = '';
                        saveImageBtn.disabled = false;
                        saveImageBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M16.7071 5.29289C17.0976 5.68342 17.0976 6.31658 16.7071 6.70711L8.70711 14.7071C8.31658 15.0976 7.68342 15.0976 7.29289 14.7071L3.29289 10.7071C2.90237 10.3166 2.90237 9.68342 3.29289 9.29289C3.68342 8.90237 4.31658 8.90237 4.70711 9.29289L8 12.5858L15.2929 5.29289C15.6834 4.90237 16.3166 4.90237 16.7071 5.29289Z" fill="currentColor"></path></svg> Save';
                    });
                }
            });
        }
        
        // Cancel image upload
        if (cancelImageBtn) {
            cancelImageBtn.addEventListener('click', function() {
                // Revert to original state
                if (originalImageState) {
                    if (originalImageState.type === 'image') {
                        const profileImage = document.getElementById('profileImage');
                        if (profileImage) {
                            profileImage.src = originalImageState.src;
                        }
                    } else if (originalImageState.type === 'initials') {
                        const profileImage = document.getElementById('profileImage');
                        const profileInitials = document.getElementById('profileInitials');
                        if (profileImage && !profileInitials) {
                            const initialsDiv = document.createElement('div');
                            initialsDiv.className = 'profile-initials';
                            initialsDiv.id = 'profileInitials';
                            initialsDiv.textContent = originalImageState.text;
                            profileImage.parentNode.replaceChild(initialsDiv, profileImage);
                        } else if (profileInitials) {
                            profileInitials.textContent = originalImageState.text;
                        }
                    }
                }
                
                // Hide buttons and reset input
                if (imageUploadActions) {
                    imageUploadActions.style.display = 'none';
                }
                selectedFile = null;
                profileImageInput.value = '';
            });
        }
    }

    // Bio Edit Functionality
    const editBioBtn = document.getElementById('editBioBtn');
    const bioText = document.getElementById('bioText');
    const bioEditForm = document.getElementById('bioEditForm');
    const bioTextarea = document.getElementById('bioTextarea');
    const saveBioBtn = document.getElementById('saveBioBtn');
    const cancelBioBtn = document.getElementById('cancelBioBtn');
    
    if (editBioBtn) {
        editBioBtn.addEventListener('click', function() {
            bioText.style.display = 'none';
            bioEditForm.style.display = 'block';
            bioTextarea.value = bioText.textContent.trim();
        });
    }
    
    if (cancelBioBtn) {
        cancelBioBtn.addEventListener('click', function() {
            bioText.style.display = 'block';
            bioEditForm.style.display = 'none';
        });
    }
    
    if (saveBioBtn) {
        saveBioBtn.addEventListener('click', function() {
            if (!bioTextarea) return;
            
            const newBio = bioTextarea.value.trim();
            
            // Disable button during save
            saveBioBtn.disabled = true;
            saveBioBtn.textContent = '<?php _e('Mentés...', 'wheelfy'); ?>';
            
            // Prepare data
            const formData = new FormData();
            formData.append('action', 'update_bio');
            formData.append('nonce', wheelfy.nonce);
            formData.append('bio', newBio);
            
            // Send AJAX request
            fetch(wheelfy.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (bioText) {
                        bioText.textContent = newBio || '<?php _e('Még nem adott meg bemutatkozást. Kattintson a szerkesztésre a hozzáadáshoz.', 'wheelfy'); ?>';
                        bioText.style.display = 'block';
                    }
                    bioEditForm.style.display = 'none';
                    
                    // Update profile completion percentage
                    updateProfileCompletion();
                } else {
                    alert(data.data.message || '<?php _e('Mentés sikertelen. Kérjük, próbálja újra.', 'wheelfy'); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php _e('Hiba történt. Kérjük, próbálja újra.', 'wheelfy'); ?>');
            })
            .finally(() => {
                saveBioBtn.disabled = false;
                saveBioBtn.textContent = '<?php _e('Mentés', 'wheelfy'); ?>';
            });
        });
    }

    // Personal Information Edit
    const editInfoBtn = document.getElementById('editInfoBtn');
    const infoFormActions = document.getElementById('infoFormActions');
    const saveInfoBtn = document.getElementById('saveInfoBtn');
    const cancelInfoBtn = document.getElementById('cancelInfoBtn');
    const profileLocationLat = document.getElementById('profileLocationLat');
    const profileLocationLng = document.getElementById('profileLocationLng');
    
    if (editInfoBtn) {
        editInfoBtn.addEventListener('click', function() {
            // Show inputs, hide values
            document.querySelectorAll('.info-value').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.info-input').forEach(el => el.style.display = 'block');
            infoFormActions.style.display = 'flex';
        });
    }
    
    if (cancelInfoBtn) {
        cancelInfoBtn.addEventListener('click', function() {
            document.querySelectorAll('.info-value').forEach(el => el.style.display = 'block');
            document.querySelectorAll('.info-input').forEach(el => el.style.display = 'none');
            infoFormActions.style.display = 'none';
            if (profileLocationLat) profileLocationLat.value = '';
            if (profileLocationLng) profileLocationLng.value = '';
        });
    }
    
    if (saveInfoBtn) {
        saveInfoBtn.addEventListener('click', function() {
            const fullNameInput = document.getElementById('fullNameInput');
            const emailInput = document.getElementById('emailInput');
            const phoneInput = document.getElementById('phoneInput');
            const locationInput = document.getElementById('locationInput');
            
            // Disable button during save
            saveInfoBtn.disabled = true;
            saveInfoBtn.textContent = '<?php _e('Mentés...', 'wheelfy'); ?>';
            
            // Prepare data
            const formData = new FormData();
            formData.append('action', 'update_profile_info');
            formData.append('nonce', wheelfy.nonce);
            formData.append('full_name', fullNameInput ? fullNameInput.value : '');
            formData.append('email', emailInput ? emailInput.value : '');
            formData.append('phone', phoneInput ? phoneInput.value : '');
            formData.append('location', locationInput ? locationInput.value : '');
            formData.append('location_lat', profileLocationLat ? profileLocationLat.value : '');
            formData.append('location_lng', profileLocationLng ? profileLocationLng.value : '');
            
            // Send AJAX request
            fetch(wheelfy.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update display values
                    if (fullNameInput) document.getElementById('fullNameValue').textContent = fullNameInput.value || '<?php _e('Nincs megadva', 'wheelfy'); ?>';
                    if (emailInput) document.getElementById('emailValue').textContent = emailInput.value || '<?php _e('Nincs megadva', 'wheelfy'); ?>';
                    if (phoneInput) document.getElementById('phoneValue').textContent = phoneInput.value || '<?php _e('Nincs megadva', 'wheelfy'); ?>';
                    if (locationInput) document.getElementById('locationValue').textContent = locationInput.value || '<?php _e('Nincs megadva', 'wheelfy'); ?>';
                    
                    // Update sidebar name if full name changed
                    const profileName = document.getElementById('profileName');
                    if (profileName && fullNameInput) {
                        profileName.textContent = fullNameInput.value || profileName.textContent;
                    }
                    
                    // Update sidebar email if email changed
                    const profileEmail = document.querySelector('.profile-email');
                    if (profileEmail && emailInput) {
                        profileEmail.textContent = emailInput.value;
                    }
                    
                    // Update profile completion percentage
                    updateProfileCompletion();
                    
                    // Hide inputs, show values
                    document.querySelectorAll('.info-value').forEach(el => el.style.display = 'block');
                    document.querySelectorAll('.info-input').forEach(el => el.style.display = 'none');
                    infoFormActions.style.display = 'none';
                } else {
                    alert(data.data.message || '<?php _e('Mentés sikertelen. Kérjük, próbálja újra.', 'wheelfy'); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php _e('Hiba történt. Kérjük, próbálja újra.', 'wheelfy'); ?>');
            })
            .finally(() => {
                saveInfoBtn.disabled = false;
                saveInfoBtn.textContent = '<?php _e('Mentés', 'wheelfy'); ?>';
            });
        });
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

    async function wheelfyGeolocationPermissionState() {
        try {
            if (!navigator.permissions || !navigator.permissions.query) return null;
            const status = await navigator.permissions.query({ name: 'geolocation' });
            return status && status.state ? status.state : null; // granted|prompt|denied
        } catch (e) {
            return null;
        }
    }

    function wheelfyIsInsecureGeoContext() {
        const host = (window.location && window.location.hostname) ? window.location.hostname : '';
        const isLocal = host === 'localhost' || host === '127.0.0.1';
        return !isLocal && !window.isSecureContext;
    }

    function wheelfyShowGeoEnableHelp({ onRetry } = {}) {
        const msg =
            "<?php _e('A helymeghatározási engedély le van tiltva.', 'wheelfy'); ?>\n" +
            "<?php _e('Engedélyezéshez: Kattintson a lakat ikonra a címsor mellett → Webhelybeállítások/Engedélyek → Hely → Engedélyezés.', 'wheelfy'); ?>\n" +
            "<?php _e('Ezután frissítse az oldalt, és próbálja újra.', 'wheelfy'); ?>";
        if (window.wheelfyToast) {
            window.wheelfyToast(msg, {
                type: 'warning',
                duration: 9000,
                actions: typeof onRetry === 'function' ? [{ label: 'Retry', onClick: onRetry }] : []
            });
        } else {
            alert(msg);
        }
    }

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
            const msg = 'Google Maps API key is not configured. Please set it in Admin → Theme Options → Google Maps API Key.';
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
            const msg = 'Failed to load Google Maps. Please check API key, billing, and API restrictions.';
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
                widget.placeholder = inputEl.placeholder || 'Search location';
                widget.value = inputEl.value || '';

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

                inputEl.type = 'hidden';
                inputEl.setAttribute('aria-hidden', 'true');
                inputEl.parentNode.insertBefore(widget, inputEl);
                inputEl._wheelfyPlacesWidget = widget;

                widget.addEventListener('gmp-error', () => {
                    const msg = 'Google Places request was denied. Enable "Places API (New)" and check API key restrictions/billing.';
                    if (window.wheelfyToast) window.wheelfyToast(msg, { type: 'error', duration: 10000 });
                });

                widget.addEventListener('input', () => {
                    inputEl.value = widget.value || '';
                });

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
    wheelfyBindLocationAutocomplete(document.getElementById('locationInput'), profileLocationLat, profileLocationLng);

    // Note: Review Modal Functionality is handled by the review system code below (lines 7208+)
    // This duplicate code has been removed to avoid conflicts
    
    // Request Status Filter - load paginated data + apply filter
    const requestStatusFilter = document.getElementById('requestStatusFilter');
    if (requestStatusFilter) {
        requestStatusFilter.addEventListener('change', function() {
            // Reset pagination and fetch first page for selected filter
            if (typeof currentCustomerRequestFilter !== 'undefined') {
                currentCustomerRequestFilter = this.value || 'all';
            }
            if (typeof customerRequestsOffset !== 'undefined') {
                customerRequestsOffset = 0;
            }
            if (typeof customerRequestsTotal !== 'undefined') {
                customerRequestsTotal = 0;
            }
            if (typeof loadCustomerRequests === 'function') {
                loadCustomerRequests(this.value || 'all', false, false);
            } else if (typeof applyRequestFilter === 'function') {
                // Fallback: client-side filter only
                applyRequestFilter();
            }
        });
    }
    
    // View Request Details Button
    const viewRequestBtns = document.querySelectorAll('.view-request-btn');
    viewRequestBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const requestId = this.getAttribute('data-request-id');
            // TODO: Open request details modal or navigate to request details page
            alert('<?php _e('Részletek megtekintése ehhez a kéréshez:', 'wheelfy'); ?> ' + requestId + '\n<?php _e('(Ez egy modallal vagy részletes oldallal lesz megvalósítva)', 'wheelfy'); ?>');
        });
    });
    
    // Message Partner Button
    const messagePartnerBtns = document.querySelectorAll('.message-partner-btn');
    messagePartnerBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const partnerName = this.getAttribute('data-partner');
            // Navigate to messages section and open conversation with this partner
            const messagesNav = document.querySelector('.nav-item[data-section="messages"]');
            if (messagesNav) {
                messagesNav.click();
                // TODO: Open conversation with this partner
                setTimeout(() => {
                    alert('<?php _e('Beszélgetés megnyitása:', 'wheelfy'); ?> ' + partnerName + '\n<?php _e('(Ez az üzenetküldő rendszerrel lesz megvalósítva)', 'wheelfy'); ?>');
                }, 300);
            }
        });
    });
    
    // Accept Quote Button - Now using badge (no action needed)
    // const acceptQuoteBtns = document.querySelectorAll('.accept-quote-btn');
    // acceptQuoteBtns.forEach(btn => {
    //     btn.addEventListener('click', function() {
    //         const requestId = this.getAttribute('data-request-id');
    //         if (confirm('Are you sure you want to accept this quote?')) {
    //             // TODO: Implement accept quote functionality via AJAX
    //             this.disabled = true;
    //             this.textContent = 'Accepting...';
    //             setTimeout(() => {
    //                 alert('Quote accepted successfully! (This will be implemented with AJAX)');
    //                 // Update UI to show accepted status
    //                 const requestCard = this.closest('.customer-request-card');
    //                 if (requestCard) {
    //                     requestCard.setAttribute('data-status', 'in-progress');
    //                     const statusBadge = requestCard.querySelector('.request-status-badge');
    //                     if (statusBadge) {
    //                         statusBadge.textContent = 'In Progress';
    //                         statusBadge.className = 'request-status-badge status-in-progress';
    //                     }
    //                     this.remove();
    //                 }
    //             }, 1000);
    //         }
    //     });
    // });
    
    // View Quote Button
    const viewQuoteBtns = document.querySelectorAll('.view-quote-btn');
    viewQuoteBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation(); // Prevent card click
            const requestId = this.getAttribute('data-request-id');
            // TODO: Open quote details modal
            alert('<?php _e('Árajánlat részleteinek megtekintése ehhez a kéréshez:', 'wheelfy'); ?> ' + requestId + '\n<?php _e('(Ez egy modallal lesz megvalósítva)', 'wheelfy'); ?>');
        });
    });
    
    // NOTE: Request card click handlers are now handled by event delegation
    // in the main DOMContentLoaded handler (see openRequestModal function)
    // This unified handler properly handles all statuses (pending, accepted, completed, etc.)
});

// Partner Details Modal Functions
function openPartnerDetailsModal(partnerData) {
    const modal = document.getElementById('partnerDetailsModal');
    if (!modal) return;
    
    const status = partnerData.status || 'pending';
    const isAccepted = status === 'in-progress' || status === 'completed';
    
    // Populate modal
    document.getElementById('modalPartnerLogo').src = partnerData.logo || '';
    document.getElementById('modalPartnerLogo').alt = partnerData.name || '';
    document.getElementById('modalPartnerName').textContent = partnerData.name || 'Unknown';
    
    // Set badge
    const badgeEl = document.getElementById('modalPartnerBadge');
    badgeEl.className = 'badge';
    badgeEl.textContent = '';
    if (partnerData.tier === 'premium') {
        badgeEl.classList.add('badge-premium');
        badgeEl.textContent = '⭐ Premium';
    } else if (partnerData.tier === 'exclusive') {
        badgeEl.classList.add('badge-exclusive');
        badgeEl.textContent = '💎 Exclusive';
    }
    
    // Set details
    document.getElementById('modalPartnerRating').textContent = '⭐ ' + (partnerData.rating || '0.0');
    document.getElementById('modalPartnerPrice').textContent = partnerData.price || __('Nincs beállítva', 'wheelfy');
    document.getElementById('modalPartnerLocation').textContent = partnerData.location || __('Nincs beállítva', 'wheelfy');
    
    // Email and Phone are hidden from customers (privacy protection)
    // Chat - show or lock based on status
    const chatEl = document.getElementById('modalPartnerChat');
    
    if (isAccepted) {
        chatEl.innerHTML = '<button class="btn btn-primary btn-sm" onclick="openChat(\'' + partnerData.id + '\', \'' + partnerData.name + '\')"><?php _e('Chat indítása', 'wheelfy'); ?></button>';
    } else {
        chatEl.innerHTML = '<span class="chat-locked"><?php _e('🔒 Zárolva - Elfogadás után érhető el', 'wheelfy'); ?></span>';
    }
    
    // Show modal
    modal.classList.add('active');
}

function closePartnerDetailsModal() {
    const modal = document.getElementById('partnerDetailsModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function openChat(partnerId, partnerName) {
    // Navigate to messages section
    const messagesNav = document.querySelector('.nav-item[data-section="messages"]');
    if (messagesNav) {
        messagesNav.click();
        // TODO: Open conversation with this partner
                setTimeout(() => {
            alert('<?php _e('Chat megnyitása:', 'wheelfy'); ?> ' + partnerName + '\n<?php _e('(Ez az üzenetküldő rendszerrel lesz megvalósítva)', 'wheelfy'); ?>');
        }, 300);
    }
    closePartnerDetailsModal();
}

// Close modal on overlay click or escape key
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('partnerDetailsModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closePartnerDetailsModal();
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.classList.contains('active')) {
                closePartnerDetailsModal();
            }
        });
    }
    
    // Update badge count (prefer total count, not just loaded cards)
    const requestsBadgeCount = document.getElementById('requestsBadgeCount');
    const requestsListEl = document.getElementById('customerRequestsList');
    const requestCards = document.querySelectorAll('.customer-request-card');
    const totalFromDataset = requestsListEl ? parseInt(requestsListEl.getAttribute('data-total-count') || '0', 10) : 0;
    const badgeCount = totalFromDataset || requestCards.length;
    
    if (requestsBadgeCount) {
        if (badgeCount > 0) {
            requestsBadgeCount.textContent = badgeCount;
            requestsBadgeCount.style.display = 'inline-flex';
        } else {
            requestsBadgeCount.style.display = 'none';
        }
    }
    
    // Cancel Request Handler - Use event delegation for dynamically added buttons
    // Set up global event listener that works for all cancel buttons (including dynamically added ones)
    document.addEventListener('click', function(e) {
        // Check if clicked element is a cancel button or inside a cancel button
        // Handle clicks on button, SVG, or text inside the button
        let cancelBtn = null;
        if (e.target.classList && e.target.classList.contains('btn-cancel-request')) {
            cancelBtn = e.target;
        } else if (e.target.closest) {
            cancelBtn = e.target.closest('.btn-cancel-request');
        }
        
        if (!cancelBtn) return;
        
        e.preventDefault();
        e.stopPropagation(); // Prevent card click event
        
        const requestId = cancelBtn.getAttribute('data-request-id');
        const requestCard = cancelBtn.closest('.customer-request-card');
        
        if (!requestId || !requestCard) {
            console.error('Cancel button missing request ID or card:', { requestId, requestCard });
            return;
        }
        
        // Check if button is already disabled (prevent double clicks)
        if (cancelBtn.disabled) {
            return;
        }
        
        // Show confirmation dialog
        if (!confirm('<?php _e('Biztosan törölni szeretné ezt a kérést? Ez a művelet nem vonható vissza.', 'wheelfy'); ?>')) {
            return;
        }
        
        // Disable button and show loading state
        cancelBtn.disabled = true;
        const originalText = cancelBtn.innerHTML;
        cancelBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10"></circle></svg> <?php _e('Törlés...', 'wheelfy'); ?>';
        
        // Prepare form data
        const formData = new FormData();
        formData.append('action', 'cancel_customer_request');
        formData.append('nonce', wheelfy.nonce);
        formData.append('request_id', requestId);
        
        // Send AJAX request
        fetch(wheelfy.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Update request card status immediately
                requestCard.setAttribute('data-status', 'cancelled');
                
                // Update badge immediately
                const statusBadge = requestCard.querySelector('.badge-not-accepted');
                const statusActions = requestCard.querySelector('.request-status-actions');
                if (statusBadge) {
                    statusBadge.className = 'badge badge-cancelled';
                    statusBadge.textContent = '<?php _e('Törölve', 'wheelfy'); ?>';
                    // Remove the entire request-status-actions div and replace with just the badge
                    if (statusActions) {
                        statusActions.outerHTML = '<span class="badge badge-cancelled" data-request-id="' + requestId + '">Cancelled</span>';
                    }
                }
                
                // Update badge count
                const requestsBadgeCount = document.getElementById('requestsBadgeCount');
                if (requestsBadgeCount) {
                    const currentCount = parseInt(requestsBadgeCount.textContent) || 0;
                    const newCount = Math.max(0, currentCount - 1);
                    if (newCount > 0) {
                        requestsBadgeCount.textContent = newCount;
                    } else {
                        requestsBadgeCount.style.display = 'none';
                    }
                }
                
                // Reload requests to reflect the change in real-time
                if (typeof loadCustomerRequests === 'function') {
                    // Small delay to ensure server has processed the cancellation
                    setTimeout(() => {
                        loadCustomerRequests();
                    }, 300);
                }
                
                // Show success message
                const successMsg = document.createElement('div');
                successMsg.className = 'request-cancel-success';
                successMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: hsl(142 76% 36%); color: white; padding: 1rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; animation: slideIn 0.3s ease;';
                successMsg.textContent = '<?php _e('Kérés sikeresen törölve.', 'wheelfy'); ?>';
                document.body.appendChild(successMsg);
                
                setTimeout(() => {
                    successMsg.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => successMsg.remove(), 300);
                }, 3000);
            } else {
                alert(data.data && data.data.message ? data.data.message : 'Failed to cancel request. Please try again.');
                cancelBtn.disabled = false;
                cancelBtn.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error cancelling request:', error);
            alert('An error occurred. Please try again.');
            cancelBtn.disabled = false;
            cancelBtn.innerHTML = originalText;
        });
    });
});

// Handle Approve Offer button clicks (NEW WORKFLOW)
document.addEventListener('click', function(e) {
    let approveBtn = null;
    if (e.target.classList && e.target.classList.contains('btn-approve-offer')) {
        approveBtn = e.target;
    } else if (e.target.closest) {
        approveBtn = e.target.closest('.btn-approve-offer');
    }
    
    if (!approveBtn) return;
    
    e.preventDefault();
    e.stopPropagation();
    
    const requestId = approveBtn.getAttribute('data-request-id');
    const partnerId = approveBtn.getAttribute('data-partner-id');
    const offerPrice = approveBtn.getAttribute('data-offer-price');
    const requestCard = approveBtn.closest('.customer-request-card');
    
    if (!requestId || !partnerId) {
        console.error('Approve button missing required data');
        return;
    }
    
    if (approveBtn.disabled) return;
    
    // Show confirmation dialog
    if (!confirm(`<?php _e('Biztosan elfogadja ezt az ajánlatot:', 'wheelfy'); ?> Ft${offerPrice}? <?php _e('Az elfogadás után a partner elkezdheti a munkát a kérésén.', 'wheelfy'); ?>`)) {
        return;
    }
    
    // Disable button and show loading state
    approveBtn.disabled = true;
    const originalText = approveBtn.innerHTML;
    approveBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10"></circle></svg> <?php _e('Megerősítés...', 'wheelfy'); ?>';
    
    // Prepare form data
    const formData = new FormData();
    formData.append('action', 'wheelfy_customer_approve_offer');
    formData.append('nonce', wheelfy.nonce);
    formData.append('request_id', requestId);
    formData.append('partner_id', partnerId);
    
    // Send AJAX request
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        // Try to parse JSON, handling potential PHP warnings before the JSON
        let data;
        try {
            const jsonStart = text.indexOf('{');
            if (jsonStart > 0) {
                console.warn('PHP output before JSON:', text.substring(0, jsonStart));
                text = text.substring(jsonStart);
            }
            data = JSON.parse(text);
        } catch (e) {
            console.error('Failed to parse response:', text);
            throw new Error('Invalid server response');
        }
        
        if (data.success) {
            // Update request card status
            if (requestCard) {
                requestCard.setAttribute('data-status', 'accepted');
            }
            
            // Reload requests
            if (typeof loadCustomerRequests === 'function') {
                setTimeout(() => loadCustomerRequests(), 300);
            }
            
            // Show success message
            const successMsg = document.createElement('div');
            successMsg.className = 'request-approve-success';
            successMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: hsl(142 76% 36%); color: white; padding: 1rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; animation: slideIn 0.3s ease;';
            successMsg.textContent = '<?php _e('Ajánlat elfogadva! Most már cseveghet a partnerrel.', 'wheelfy'); ?>';
            document.body.appendChild(successMsg);
            
            setTimeout(() => {
                successMsg.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => successMsg.remove(), 300);
            }, 3000);
        } else {
            alert(data.data && data.data.message ? data.data.message : 'Failed to approve offer. Please try again.');
            approveBtn.disabled = false;
            approveBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error approving offer:', error);
        alert('An error occurred. Please try again.');
        approveBtn.disabled = false;
        approveBtn.innerHTML = originalText;
    });
});

// Handle Confirm Completion button clicks (NEW WORKFLOW)
document.addEventListener('click', function(e) {
    let confirmBtn = null;
    if (e.target.classList && e.target.classList.contains('btn-confirm-completion')) {
        confirmBtn = e.target;
    } else if (e.target.closest) {
        confirmBtn = e.target.closest('.btn-confirm-completion');
    }
    
    if (!confirmBtn) return;
    
    e.preventDefault();
    e.stopPropagation();
    
    const requestId = confirmBtn.getAttribute('data-request-id');
    const partnerId = confirmBtn.getAttribute('data-partner-id');
    const requestCard = confirmBtn.closest('.customer-request-card');
    
    if (!requestId) {
        console.error('Confirm button missing request ID');
        return;
    }
    
    if (confirmBtn.disabled) return;
    
    // Show confirmation dialog
    if (!confirm('<?php _e('Biztos benne, hogy meg akarja erősíteni a kérés befejezését? Ez a művelet végleges.', 'wheelfy'); ?>')) {
        return;
    }
    
    // Disable button and show loading state
    confirmBtn.disabled = true;
    const originalText = confirmBtn.innerHTML;
    confirmBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10"></circle></svg> <?php _e('Megerősítés...', 'wheelfy'); ?>';
    
    // Prepare form data
    const formData = new FormData();
    formData.append('action', 'wheelfy_customer_confirm_completion');
    formData.append('nonce', wheelfy.nonce);
    formData.append('request_id', requestId);
    if (partnerId) {
        formData.append('partner_id', partnerId);
    }
    
    // Send AJAX request
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        // Try to parse JSON, handling potential PHP warnings before the JSON
        let data;
        try {
            const jsonStart = text.indexOf('{');
            if (jsonStart > 0) {
                console.warn('PHP output before JSON:', text.substring(0, jsonStart));
                text = text.substring(jsonStart);
            }
            data = JSON.parse(text);
        } catch (e) {
            console.error('Failed to parse response:', text);
            throw new Error('Invalid server response');
        }
        
        if (data.success) {
            // Update request card status
            if (requestCard) {
                requestCard.setAttribute('data-status', 'complete');
            }
            
            // Reload requests
            if (typeof loadCustomerRequests === 'function') {
                setTimeout(() => loadCustomerRequests(), 300);
            }
            
            // Show success message
            const successMsg = document.createElement('div');
            successMsg.className = 'request-complete-success';
            successMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: hsl(142 76% 36%); color: white; padding: 1rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; animation: slideIn 0.3s ease;';
            successMsg.textContent = '<?php _e('Szolgáltatás befejezve! Köszönjük, hogy minket választott.', 'wheelfy'); ?>';
            document.body.appendChild(successMsg);
            
            setTimeout(() => {
                successMsg.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => successMsg.remove(), 300);
            }, 3000);
        } else {
            alert(data.data && data.data.message ? data.data.message : 'Failed to confirm completion. Please try again.');
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error confirming completion:', error);
        alert('An error occurred. Please try again.');
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalText;
    });
});

// Select Dealer & Submit Final Price for Sell Car (NEW WORKFLOW)
document.addEventListener('click', function(e) {
    let selectDealerBtn = null;
    if (e.target.classList && e.target.classList.contains('btn-select-dealer')) {
        selectDealerBtn = e.target;
    } else if (e.target.closest) {
        selectDealerBtn = e.target.closest('.btn-select-dealer');
    }

    if (selectDealerBtn && !selectDealerBtn.disabled) {
        e.preventDefault();
        e.stopPropagation();

        const requestId = selectDealerBtn.getAttribute('data-request-id');
        const partnerId = selectDealerBtn.getAttribute('data-partner-id');
        const partnerName = selectDealerBtn.getAttribute('data-partner-name');
        const offerPrice = selectDealerBtn.getAttribute('data-offer-price');

        // Reuse/Create modal for final price
        const overlay = document.createElement('div');
        overlay.id = 'selectDealerModalOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:99999;';
        overlay.innerHTML = `
            <div class="select-dealer-modal" style="background:hsl(var(--background));border-radius:0.75rem;padding:1.5rem;max-width:420px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.3);border:1px solid hsl(var(--border));">
                <h3 style="margin:0 0 0.75rem 0;font-size:1.25rem;color:hsl(var(--foreground));"><?php _e('Kereskedő kiválasztása', 'wheelfy'); ?></h3>
                <p style="margin:0 0 1rem 0;font-size:0.9rem;color:hsl(var(--muted-foreground));line-height:1.5;"><?php printf(_x('%s kereskedőt választja. Az ajánlata %s Ft volt.', 'kereskedő választás', 'wheelfy'), '<strong>${partnerName}</strong>', '<strong>${offerPrice}</strong>'); ?></p>
                <p style="margin:0 0 1rem 0;font-size:0.9rem;color:hsl(var(--foreground));"><?php _e('Adja meg a végleges megállapodott árat (ha eltér az ajánlatitól):', 'wheelfy'); ?></p>
                <div style="margin-bottom:1rem;">
                    <label for="selectDealerFinalPrice" style="display:block;margin-bottom:0.4rem;font-size:0.875rem;font-weight:500;color:hsl(var(--foreground));"><?php _e('Végleges megállapodott ár (Ft)', 'wheelfy'); ?> <span style="color:hsl(var(--destructive));">*</span></label>
                    <input type="number" id="selectDealerFinalPrice" min="0" step="1" placeholder="e.g. ${offerPrice}" value="${offerPrice}"
                        style="width:100%;padding:0.65rem 0.85rem;border:1px solid hsl(var(--border));border-radius:0.5rem;font-size:1rem;background:hsl(var(--background));color:hsl(var(--foreground));box-sizing:border-box;">
                    <span id="selectDealerPriceError" style="display:none;font-size:0.8rem;color:hsl(var(--destructive));margin-top:0.35rem;"></span>
                </div>
                <p style="margin:0 0 1rem 0;font-size:0.8rem;color:muted-foreground;"><?php _e('A kereskedőnek meg kell erősítenie ezt az árat az eladás véglegesítéséhez.', 'wheelfy'); ?></p>
                <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                    <button type="button" id="selectDealerModalCancel" style="padding:0.5rem 1rem;border:1px solid hsl(var(--border));border-radius:0.5rem;background:transparent;color:hsl(var(--foreground));cursor:pointer;"><?php _e('Mégse', 'wheelfy'); ?></button>
                    <button type="button" id="selectDealerModalConfirm" style="padding:0.5rem 1rem;border:none;border-radius:0.5rem;background:hsl(var(--primary));color:hsl(var(--primary-foreground));cursor:pointer;font-weight:600;"><?php _e('Végleges ár beküldése', 'wheelfy'); ?></button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);

        const priceInput = overlay.querySelector('#selectDealerFinalPrice');
        const priceError = overlay.querySelector('#selectDealerPriceError');

        const closeModal = () => overlay.remove();
        overlay.querySelector('#selectDealerModalCancel').addEventListener('click', closeModal);
        overlay.addEventListener('click', (ev) => { if (ev.target === overlay) closeModal(); });

        overlay.querySelector('#selectDealerModalConfirm').addEventListener('click', function() {
            const val = parseFloat(priceInput.value);
            if (isNaN(val) || val <= 0) {
                priceError.textContent = '<?php _e('Kérjük, adjon meg egy érvényes árat.', 'wheelfy'); ?>';
                priceError.style.display = 'block';
                return;
            }

            this.disabled = true;
            this.innerHTML = '<span class="spinner"></span> Sending...';

            const formData = new FormData();
            formData.append('action', 'wheelfy_customer_submit_final_price_sell_car');
            formData.append('nonce', wheelfy.nonce);
            formData.append('request_id', requestId);
            formData.append('partner_id', partnerId);
            formData.append('final_sale_price', val);

            fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('<?php _e('Siker! A kereskedőt értesítettük, most meg kell erősítenie a végleges árat.', 'wheelfy'); ?>');
                    closeModal();
                    if (typeof loadCustomerRequests === 'function') loadCustomerRequests();
                } else {
                    alert(data.data.message || '<?php _e('Hiba az ár beküldésekor.', 'wheelfy'); ?>');
                    this.disabled = false;
                    this.innerHTML = 'Submit Final Price';
                }
            })
            .catch(err => {
                console.error(err);
                alert('<?php _e('Rendszerhiba történt.', 'wheelfy'); ?>');
                this.disabled = false;
            });
        });
    }
});

// Handle Confirm Sale button clicks (SELL CAR WORKFLOW) — show modal with final price input
document.addEventListener('click', function(e) {
    let confirmSaleBtn = null;
    if (e.target.classList && e.target.classList.contains('btn-confirm-sale')) {
        confirmSaleBtn = e.target;
    } else if (e.target.closest) {
        confirmSaleBtn = e.target.closest('.btn-confirm-sale');
    }
    
    if (!confirmSaleBtn) return;
    
    e.preventDefault();
    e.stopPropagation();
    
    const requestId = confirmSaleBtn.getAttribute('data-request-id');
    const partnerId = confirmSaleBtn.getAttribute('data-partner-id');
    const requestCard = confirmSaleBtn.closest('.customer-request-card');
    
    if (!requestId) {
        console.error('Confirm Sale button missing request ID');
        return;
    }
    
    if (confirmSaleBtn.disabled) return;
    
    // Build modal with final price input (stored for dealer dashboard / future use)
    const overlay = document.createElement('div');
    overlay.id = 'confirmSaleModalOverlay';
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:99999;';
    overlay.innerHTML = `
        <div class="confirm-sale-modal" style="background:hsl(var(--background));border-radius:0.75rem;padding:1.5rem;max-width:420px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.3);border:1px solid hsl(var(--border));">
            <h3 style="margin:0 0 0.75rem 0;font-size:1.25rem;color:hsl(var(--foreground));"><?php _e('Autóeladás megerősítése', 'wheelfy'); ?></h3>
            <p style="margin:0 0 1rem 0;font-size:0.9rem;color:hsl(var(--muted-foreground));line-height:1.5;"><?php _e('Adja meg a végleges megállapodott eladási árat. Ez el lesz mentve és látható lesz a kereskedő számára.', 'wheelfy'); ?></p>
            <div style="margin-bottom:1rem;">
                <label for="confirmSaleFinalPrice" style="display:block;margin-bottom:0.4rem;font-size:0.875rem;font-weight:500;color:hsl(var(--foreground));"><?php _e('Végleges eladási ár (Ft)', 'wheelfy'); ?> <span style="color:hsl(var(--destructive));">*</span></label>
                <input type="number" id="confirmSaleFinalPrice" min="0" step="0.01" placeholder="e.g. 4500"
                    style="width:100%;padding:0.65rem 0.85rem;border:1px solid hsl(var(--border));border-radius:0.5rem;font-size:1rem;background:hsl(var(--background));color:hsl(var(--foreground));box-sizing:border-box;">
                <span id="confirmSalePriceError" style="display:none;font-size:0.8rem;color:hsl(var(--destructive));margin-top:0.35rem;"></span>
            </div>
            <p style="margin:0 0 1rem 0;font-size:0.8rem;color:hsl(var(--muted-foreground));"><?php _e('Ez a művelet végleges. A kereskedőt értesítjük.', 'wheelfy'); ?></p>
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" id="confirmSaleModalCancel" style="padding:0.5rem 1rem;border:1px solid hsl(var(--border));border-radius:0.5rem;background:transparent;color:hsl(var(--foreground));cursor:pointer;"><?php _e('Mégse', 'wheelfy'); ?></button>
                <button type="button" id="confirmSaleModalConfirm" style="padding:0.5rem 1rem;border:none;border-radius:0.5rem;background:hsl(142 76% 36%);color:white;cursor:pointer;font-weight:500;"><?php _e('Eladás megerősítése', 'wheelfy'); ?></button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    
    const priceInput = overlay.querySelector('#confirmSaleFinalPrice');
    const priceError = overlay.querySelector('#confirmSalePriceError');
    
    function closeModal() {
        overlay.remove();
    }
    
    overlay.querySelector('#confirmSaleModalCancel').addEventListener('click', closeModal);
    overlay.addEventListener('click', function(ev) {
        if (ev.target === overlay) closeModal();
    });
    
    overlay.querySelector('#confirmSaleModalConfirm').addEventListener('click', function() {
        const raw = priceInput.value.trim();
        const val = parseFloat(raw);
        if (raw === '' || isNaN(val) || val <= 0) {
            priceError.textContent = '<?php _e('Kérjük, adjon meg egy érvényes végleges eladási árat.', 'wheelfy'); ?>';
            priceError.style.display = 'block';
            priceInput.style.borderColor = 'hsl(var(--destructive))';
            return;
        }
        priceError.style.display = 'none';
        priceInput.style.borderColor = '';
        closeModal();
        
        // Disable button and show loading
        confirmSaleBtn.disabled = true;
        const originalText = confirmSaleBtn.innerHTML;
        confirmSaleBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10"></circle></svg> Confirming...';
        
        const formData = new FormData();
        formData.append('action', 'wheelfy_customer_confirm_sale');
        formData.append('nonce', wheelfy.nonce);
        formData.append('request_id', requestId);
        formData.append('final_sale_price', val);
        if (partnerId) formData.append('partner_id', partnerId);
        
        fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData })
        .then(response => response.text())
        .then(text => {
            let data;
            try {
                const jsonStart = text.indexOf('{');
                if (jsonStart > 0) text = text.substring(jsonStart);
                data = JSON.parse(text);
            } catch (err) {
                throw new Error('Invalid server response');
            }
            if (data.success) {
                if (requestCard) requestCard.setAttribute('data-status', 'complete');
                if (typeof loadCustomerRequests === 'function') setTimeout(() => loadCustomerRequests(), 300);
                const successMsg = document.createElement('div');
                successMsg.className = 'request-sale-success';
                successMsg.style.cssText = 'position: fixed; top: 20px; right: 20px; background: hsl(142 76% 36%); color: white; padding: 1rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 10000; animation: slideIn 0.3s ease;';
                successMsg.textContent = '<?php _e('🚗 Autóeladás megerősítve! Végleges ár elmentve. A kereskedőt értesítettük.', 'wheelfy'); ?>';
                document.body.appendChild(successMsg);
                setTimeout(() => { successMsg.style.animation = 'slideOut 0.3s ease'; setTimeout(() => successMsg.remove(), 300); }, 3000);
            } else {
                alert((data.data && data.data.message) ? data.data.message : 'Failed to confirm sale. Please try again.');
                confirmSaleBtn.disabled = false;
                confirmSaleBtn.innerHTML = originalText;
            }
        })
        .catch(function(err) {
            console.error('Error confirming sale:', err);
            alert('An error occurred. Please try again.');
            confirmSaleBtn.disabled = false;
            confirmSaleBtn.innerHTML = originalText;
        });
    });
    
    setTimeout(function() { priceInput.focus(); }, 100);
});
    
// Add CSS animations for success message
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// ============================================================================
// REAL-TIME NOTIFICATION SYSTEM
// ============================================================================

let notificationPollInterval = null;
let lastNotificationCheck = 0;

/**
 * Get notification icon based on type
 */
function getNotificationIcon(type) {
    const icons = {
        'message': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path></svg>',
        'review': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"></path></svg>',
        'request_accepted': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
        'request_in_progress': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
        'request_rejected': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
        'request_deleted': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>',
        'new_request': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>',
        'system': '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
    };
    return icons[type] || icons['system'];
}

/**
 * Get notification icon class based on type
 */
function getNotificationIconClass(type) {
    const classes = {
        'message': 'activity-icon-info',
        'review': 'activity-icon-warning',
        'request_accepted': 'activity-icon-success',
        'request_in_progress': 'activity-icon-warning',
        'request_rejected': 'activity-icon-error',
        'request_deleted': 'activity-icon-error',
        'new_request': 'activity-icon-info',
        'system': 'activity-icon-info'
    };
    return classes[type] || 'activity-icon-info';
}

/**
 * Format time ago
 */
function formatTimeAgo(timestamp) {
    const now = Math.floor(Date.now() / 1000);
    const diff = now - timestamp;
    
    if (diff < 60) return '<?php _e('Éppen most', 'wheelfy'); ?>';
    if (diff < 3600) return Math.floor(diff / 60) + ' <?php _e('perce', 'wheelfy'); ?>';
    if (diff < 86400) return Math.floor(diff / 3600) + ' <?php _e('órája', 'wheelfy'); ?>';
    if (diff < 604800) return Math.floor(diff / 86400) + ' <?php _e('napja', 'wheelfy'); ?>';
    return Math.floor(diff / 604800) + ' <?php _e('hete', 'wheelfy'); ?>';
}

/**
 * Notification pagination settings
 */
let allNotifications = [];
let displayedNotificationsCount = 0;
const NOTIFICATIONS_PER_PAGE = 5;

/**
 * Render notifications
 */
function renderNotifications(notifications) {
    const container = document.getElementById('notificationsList');
    const emptyState = document.getElementById('notificationsEmpty');
    const loading = document.getElementById('notificationsLoading');
    
    if (!container) return;
    
    // Hide loading
    if (loading) loading.style.display = 'none';
    
    if (!notifications || notifications.length === 0) {
        if (emptyState) emptyState.style.display = 'block';
        container.innerHTML = '';
        container.appendChild(emptyState);
        // Remove load more button if exists
        const existingLoadMore = document.getElementById('loadMoreNotifications');
        if (existingLoadMore) existingLoadMore.remove();
        return;
    }
    
    if (emptyState) emptyState.style.display = 'none';
    
    // Sort by timestamp (newest first)
    notifications.sort((a, b) => {
        return (b.timestamp || 0) - (a.timestamp || 0);
    });
    
    // Store all notifications and reset counter
    allNotifications = notifications;
    displayedNotificationsCount = 0;
    container.innerHTML = '';
    
    // Show first batch
    showMoreNotifications();
}

/**
 * Show more notifications (pagination)
 */
function showMoreNotifications() {
    const container = document.getElementById('notificationsList');
    if (!container) return;
    
    const startIndex = displayedNotificationsCount;
    const endIndex = Math.min(startIndex + NOTIFICATIONS_PER_PAGE, allNotifications.length);
    
    for (let i = startIndex; i < endIndex; i++) {
        const notif = allNotifications[i];
        renderSingleNotification(notif, container);
    }
    
    displayedNotificationsCount = endIndex;
    
    // Update or create load more button
    updateLoadMoreButton();
    
    // Reattach event handlers for new items
    attachNotificationEventHandlers();
}

/**
 * Update load more button visibility
 */
function updateLoadMoreButton() {
    const container = document.getElementById('notificationsList');
    if (!container) return;
    
    let loadMoreBtn = document.getElementById('loadMoreNotifications');
    
    if (displayedNotificationsCount < allNotifications.length) {
        const remaining = allNotifications.length - displayedNotificationsCount;
        
        if (!loadMoreBtn) {
            loadMoreBtn = document.createElement('button');
            loadMoreBtn.id = 'loadMoreNotifications';
            loadMoreBtn.className = 'load-more-btn';
            loadMoreBtn.style.cssText = 'display: block; width: 100%; padding: 1rem; margin-top: 1rem; background: hsl(var(--secondary)); border: 1px solid hsl(var(--border)); border-radius: 0.5rem; color: hsl(var(--foreground)); cursor: pointer; font-size: 0.9rem; transition: all 0.2s; text-align: center;';
            loadMoreBtn.addEventListener('click', showMoreNotifications);
            loadMoreBtn.addEventListener('mouseenter', function() {
                this.style.background = 'hsl(var(--primary) / 0.1)';
                this.style.borderColor = 'hsl(var(--primary) / 0.5)';
            });
            loadMoreBtn.addEventListener('mouseleave', function() {
                this.style.background = 'hsl(var(--secondary))';
                this.style.borderColor = 'hsl(var(--border))';
            });
            container.parentNode.appendChild(loadMoreBtn);
        }
        
        loadMoreBtn.innerHTML = `<span style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
            <?php printf(__('Továbbiak betöltése (%d maradt)', 'wheelfy'), '${remaining}'); ?>
        </span>`;
        loadMoreBtn.style.display = 'block';
    } else {
        if (loadMoreBtn) {
            loadMoreBtn.style.display = 'none';
        }
    }
}

/**
 * Render a single notification item
 */
function renderSingleNotification(notif, container) {
    const item = document.createElement('div');
    item.className = 'activity-item' + (notif.read ? '' : ' notification-unread');
    item.setAttribute('data-notification-id', notif.id);
    
    const iconClass = getNotificationIconClass(notif.type);
    const icon = getNotificationIcon(notif.type);
    
    // For message notifications, use a data attribute to store thread info
    const isMessageNotification = notif.type === 'message';
    const isRequestNotification = notif.type === 'request_in_progress' || notif.type === 'request_accepted';
    const threadId = (notif.meta && notif.meta.related_id) ? notif.meta.related_id : '';
    const requestId = (notif.meta && notif.meta.request_id) ? notif.meta.request_id : '';
    const linkClass = isMessageNotification ? 'notification-link message-notification-link' : (isRequestNotification ? 'notification-link request-notification-link' : 'notification-link');
    const linkHref = isMessageNotification ? '#' : (notif.meta && notif.meta.link ? notif.meta.link : '#');
    const linkDataAttributes = isMessageNotification && threadId ? `data-thread-id="${threadId}" data-notification-id="${notif.id}"` : (isRequestNotification && requestId ? `data-request-id="${requestId}" data-notification-id="${notif.id}"` : '');
    
    item.innerHTML = `
        <div class="activity-icon ${iconClass}">
            ${icon}
        </div>
        <div class="activity-content">
            <p class="activity-text"><strong>${notif.title}</strong></p>
            <p class="activity-description">${notif.message}</p>
            ${notif.meta && (notif.meta.link || isMessageNotification || isRequestNotification) ? `<a href="${linkHref}" class="${linkClass}" ${linkDataAttributes} style="color: hsl(var(--primary)); text-decoration: none; font-size: 0.875rem; margin-top: 0.5rem; display: inline-block; cursor: pointer;">${notif.meta.action_text || (isMessageNotification ? '<?php _e('Üzenet megtekintése', 'wheelfy'); ?>' : (isRequestNotification ? '<?php _e('Kérés megtekintése', 'wheelfy'); ?>' : '<?php _e('Megtekintés', 'wheelfy'); ?>'))}</a>` : ''}
            <span class="activity-time">${formatTimeAgo(notif.timestamp)}</span>
        </div>
        ${!notif.read ? '<button class="notification-mark-read" data-notification-id="' + notif.id + '" title="<?php _e('Megjelölés olvasottként', 'wheelfy'); ?>" style="background: none; border: none; color: hsl(var(--muted-foreground)); cursor: pointer; padding: 0.5rem; opacity: 0.6; transition: opacity 0.2s;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg></button>' : ''}
    `;
    
    container.appendChild(item);
}

/**
 * Attach event handlers for notification items
 */
function attachNotificationEventHandlers() {
    const container = document.getElementById('notificationsList');
    if (!container) return;
    
    // Add click handlers for mark as read (only for items without handlers)
    container.querySelectorAll('.notification-mark-read:not([data-handler-attached])').forEach(btn => {
        btn.setAttribute('data-handler-attached', 'true');
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const notifId = this.getAttribute('data-notification-id');
            markNotificationRead(notifId);
        });
    });
    
    // Add click handlers for message notification links
    container.querySelectorAll('.message-notification-link:not([data-handler-attached])').forEach(link => {
        link.setAttribute('data-handler-attached', 'true');
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const threadId = this.getAttribute('data-thread-id');
            const notificationId = this.getAttribute('data-notification-id');
            
            if (!threadId) {
                console.error('Thread ID not found in notification');
                return;
            }
            
            // Mark notification as read
            if (notificationId) {
                markNotificationRead(notificationId);
            }
            
            // Switch to messages section
            const messagesNav = document.querySelector('[data-section="messages"]');
            if (messagesNav) {
                messagesNav.click();
                
                // After switching, open the conversation
                setTimeout(function() {
                    // Get thread data to find other user info (respect search state)
                    if (typeof loadConversations === 'function') {
                        const searchInput = document.getElementById('conversationSearch');
                        const searchTerm = searchInput && searchInput.value.trim() ? searchInput.value.trim() : '';
                        loadConversations(searchTerm);
                    }
                    
                    // Wait a bit for conversations to load, then select the thread
                    setTimeout(function() {
                        // Try to select the conversation using selectConversation function
                        if (typeof selectConversation === 'function') {
                            // First try to find the conversation item in the list
                            const conversationItem = document.querySelector(`.conversation-item[data-thread-id="${threadId}"]`);
                            if (conversationItem) {
                                conversationItem.click();
                            } else {
                                // If conversation item not found, try to load thread and get user info
                                const formData = new FormData();
                                formData.append('action', 'get_thread_messages');
                                formData.append('nonce', wheelfy.nonce);
                                formData.append('thread_id', threadId);
                                
                                fetch(wheelfy.ajaxUrl, {
                                    method: 'POST',
                                    body: formData
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success && data.data && data.data.thread) {
                                        const thread = data.data.thread;
                                        const otherUserId = thread.other_user_id || (thread.customer_id == wheelfy.userId ? thread.partner_id : thread.customer_id);
                                        const otherUserName = thread.other_user_name || __('Partner', 'wheelfy');
                                        const otherUserAvatar = thread.other_user_avatar || '';
                                        selectConversation(threadId, otherUserId, otherUserName, otherUserAvatar);
                                    }
                                })
                                .catch(error => {
                                    console.error('Error loading thread:', error);
                                });
                            }
                        }
                    }, 800);
                }, 500);
            }
        });
    });
    
    // Add click handlers for request notification links
    container.querySelectorAll('.request-notification-link:not([data-handler-attached])').forEach(link => {
        link.setAttribute('data-handler-attached', 'true');
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const requestId = this.getAttribute('data-request-id');
            const notificationId = this.getAttribute('data-notification-id');
            
            // Mark notification as read
            if (notificationId) {
                markNotificationRead(notificationId);
            }
            
            // Switch to requests section
            const requestsNav = document.querySelector('[data-section="requests"]');
            if (requestsNav) {
                requestsNav.click();
                
                // After switching, try to highlight the request
                setTimeout(function() {
                    if (requestId) {
                        // Try to find the request card
                        const requestCard = document.querySelector(`[data-request-id="${requestId}"], [data-request-id*="${requestId}"]`);
                        if (requestCard) {
                            requestCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            requestCard.style.border = '2px solid hsl(var(--primary))';
                            requestCard.style.boxShadow = '0 0 0 4px hsl(var(--primary) / 0.2)';
                            setTimeout(function() {
                                requestCard.style.border = '';
                                requestCard.style.boxShadow = '';
                            }, 3000);
                        }
                    }
                }, 500);
            }
        });
    });
}

/**
 * Fetch notifications from server
 */
function fetchNotifications() {
    const formData = new FormData();
    formData.append('action', 'get_notifications');
    formData.append('nonce', wheelfy.nonce);
    formData.append('limit', '50');
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderNotifications(data.data.notifications);
            updateNotificationBadge(data.data.unread_count);
            lastNotificationCheck = Date.now();
        } else {
            console.error('Failed to fetch notifications:', data.data);
        }
    })
    .catch(error => {
        console.error('Error fetching notifications:', error);
    });
}

/**
 * Mark notification as read
 */
function markNotificationRead(notificationId) {
    const formData = new FormData();
    formData.append('action', 'mark_notification_read');
    formData.append('nonce', wheelfy.nonce);
    formData.append('notification_id', notificationId);
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update badge
            if (data.data.unread_count !== undefined) {
                updateNotificationBadge(data.data.unread_count);
            }
            // Remove unread class
            const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (item) {
                item.classList.remove('notification-unread');
                const markReadBtn = item.querySelector('.notification-mark-read');
                if (markReadBtn) markReadBtn.remove();
            }
        }
    })
    .catch(error => {
        console.error('Error marking notification as read:', error);
    });
}

/**
 * Mark all notifications as read
 */
function markAllNotificationsRead() {
    const formData = new FormData();
    formData.append('action', 'mark_all_notifications_read');
    formData.append('nonce', wheelfy.nonce);
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateNotificationBadge(0);
            // Reload notifications
            fetchNotifications();
        }
    })
    .catch(error => {
        console.error('Error marking all notifications as read:', error);
    });
}

/**
 * Update notification badge count
 */
function updateNotificationBadge(count) {
    const badge = document.getElementById('notificationsBadgeCount');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }
    }
    
    // Show/hide mark all as read button
    const markAllBtn = document.getElementById('markAllReadBtn');
    if (markAllBtn) {
        markAllBtn.style.display = count > 0 ? 'inline-flex' : 'none';
    }
}

/**
 * Start real-time notification polling
 */
function startNotificationPolling() {
    // Initial fetch
    fetchNotifications();
    
    // Poll every 30 seconds
    notificationPollInterval = setInterval(() => {
        fetchNotifications();
    }, 30000);
}

/**
 * Stop notification polling
 */
function stopNotificationPolling() {
    if (notificationPollInterval) {
        clearInterval(notificationPollInterval);
        notificationPollInterval = null;
    }
}

// Initialize notification system when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Start polling
    startNotificationPolling();
    
    // Mark all as read button
    const markAllBtn = document.getElementById('markAllReadBtn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            markAllNotificationsRead();
        });
    }
    
    // Stop polling when page is hidden (browser optimization)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopNotificationPolling();
        } else {
            startNotificationPolling();
        }
    });
});

// ============================================================================
// REVIEW SYSTEM
// ============================================================================

let selectedRating = 0;
let selectedPartner = null;
let partnerSearchTimeout = null;
let allReviews = [];

/**
 * Format time ago for reviews
 */
function formatReviewTimeAgo(timestamp) {
    if (!timestamp) return '<?php _e('Ismeretlen', 'wheelfy'); ?>';
    const now = Math.floor(Date.now() / 1000);
    const diff = now - timestamp;
    
    if (diff < 3600) return Math.floor(diff / 60) + ' <?php _e('perce', 'wheelfy'); ?>';
    if (diff < 86400) return Math.floor(diff / 3600) + ' <?php _e('órája', 'wheelfy'); ?>';
    if (diff < 604800) return Math.floor(diff / 86400) + ' <?php _e('napja', 'wheelfy'); ?>';
    if (diff < 2592000) return Math.floor(diff / 604800) + ' <?php _e('hete', 'wheelfy'); ?>';
    return Math.floor(diff / 2592000) + ' <?php _e('hónapja', 'wheelfy'); ?>';
}

/**
 * Render reviews
 */
function renderReviews(reviews) {
    const container = document.getElementById('reviewsList');
    const loading = document.getElementById('reviewsLoading');
    const empty = document.getElementById('reviewsEmpty');
    
    if (!container) return;
    
    if (loading) loading.style.display = 'none';
    
    if (!reviews || reviews.length === 0) {
        if (empty) empty.style.display = 'block';
        container.innerHTML = '';
        container.appendChild(empty);
        return;
    }
    
    if (empty) empty.style.display = 'none';
    
    container.innerHTML = '';
    
    reviews.forEach(review => {
        const card = document.createElement('div');
        card.className = 'review-card';
        card.setAttribute('data-rating', review.rating);
        card.setAttribute('data-review-id', review.id);
        
        const isEditable = review.is_editable !== false;
        const isLocked = review.is_locked === true;
        
        const partnerInitial = review.partner_name ? review.partner_name.charAt(0).toUpperCase() : '?';
        const timeAgo = review.created_timestamp ? formatReviewTimeAgo(review.created_timestamp) : '<?php _e('Ismeretlen', 'wheelfy'); ?>';
        
        let statusLabel = '';
        let statusClass = 'status-published';
        if (isLocked) {
            statusLabel = '<span class="review-status status-locked"><?php _e('🔒 Zárolva', 'wheelfy'); ?></span>';
            statusClass = 'status-locked';
        } else {
            statusLabel = '<span class="review-status status-editable"><?php _e('🟢 Szerkeszthető', 'wheelfy'); ?></span>';
            statusClass = 'status-editable';
        }
        
        let actionButtons = '';
        if (isEditable && !isLocked) {
            actionButtons = `
                <div class="review-actions">
                    <button class="btn btn-sm btn-outline edit-review-btn" data-review-id="${review.id}" data-partner-id="${review.partner_id}" data-rating="${review.rating}" data-review-text="${review.review_text.replace(/"/g, '&quot;')}">
                        <?php _e('Szerkesztés', 'wheelfy'); ?>
                    </button>
                    <button class="btn btn-sm btn-outline cancel-review-btn" data-review-id="${review.id}" style="color: hsl(var(--destructive)); border-color: hsl(var(--destructive));">
                        Cancel
                    </button>
                </div>
            `;
        }
        
        let starsHtml = '';
        for (let i = 1; i <= 5; i++) {
            const isFilled = i <= review.rating;
            starsHtml += `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="${isFilled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" class="star ${isFilled ? 'star-filled' : 'star-empty'}">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
            `;
        }
        
        // Generate partner profile link
        const reviewPartnerProfileUrl = review.partner_id > 0 ? '<?php echo home_url('/partner/'); ?>' + review.partner_id + '/' : '#';
        
        card.innerHTML = `
            <div class="review-header">
                <div class="review-partner">
                    ${review.partner_id > 0 
                        ? `<a href="${reviewPartnerProfileUrl}" class="partner-avatar-link" title="${review.partner_name || __('Partner', 'wheelfy')} <?php _e('profiljának megtekintése', 'wheelfy'); ?>"><div class="partner-avatar">${partnerInitial}</div></a>`
                        : `<div class="partner-avatar">${partnerInitial}</div>`
                    }
                    <div class="partner-info">
                        ${review.partner_id > 0 
                            ? `<a href="${reviewPartnerProfileUrl}" class="partner-profile-link"><h4 class="partner-name">${review.partner_name || '<?php _e('Ismeretlen partner', 'wheelfy'); ?>'}</h4></a>`
                            : `<h4 class="partner-name">${review.partner_name || '<?php _e('Ismeretlen partner', 'wheelfy'); ?>'}</h4>`
                        }
                    </div>
                </div>
                <div class="review-rating">
                    ${starsHtml}
                </div>
            </div>
            <div class="review-content">
                <p class="review-text">${review.review_text || ''}</p>
                <div class="review-footer">
                    <span class="review-date">${timeAgo}</span>
                    ${statusLabel}
                </div>
                ${actionButtons}
            </div>
        `;
        
        container.appendChild(card);
    });
    
    // Add event listeners for edit/cancel buttons
    container.querySelectorAll('.edit-review-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const reviewId = this.getAttribute('data-review-id');
            const partnerId = this.getAttribute('data-partner-id');
            const rating = this.getAttribute('data-rating');
            const reviewText = this.getAttribute('data-review-text');
            openReviewModal(reviewId, partnerId, rating, reviewText);
        });
    });
    
    container.querySelectorAll('.cancel-review-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const reviewId = this.getAttribute('data-review-id');
            cancelReview(reviewId);
        });
    });
}

/**
 * Filter and search reviews
 */
function filterAndSearchReviews() {
    const filterSelect = document.getElementById('filterMyReviews');
    const searchInput = document.getElementById('searchMyReviews');
    
    if (!filterSelect || !searchInput) return;
    
    const filterValue = filterSelect.value || 'all';
    const searchValue = searchInput.value.toLowerCase().trim() || '';
    
    let filteredReviews = [...allReviews];
    
    // Filter by rating
    if (filterValue !== 'all') {
        const rating = parseInt(filterValue);
        filteredReviews = filteredReviews.filter(review => review.rating === rating);
    }
    
    // Search in partner name and review text
    if (searchValue) {
        filteredReviews = filteredReviews.filter(review => {
            const partnerName = (review.partner_name || '').toLowerCase();
            const reviewText = (review.review_text || '').toLowerCase();
            return partnerName.includes(searchValue) || reviewText.includes(searchValue);
        });
    }
    
    // Render filtered reviews
    renderReviews(filteredReviews);
}

/**
 * Load customer reviews
 */
function loadCustomerReviews() {
    const formData = new FormData();
    formData.append('action', 'get_customer_reviews');
    formData.append('nonce', wheelfy.nonce);
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store all reviews for filtering/searching
            allReviews = data.data.reviews || [];
            // Apply current filter and search
            filterAndSearchReviews();
        } else {
            console.error('Failed to load reviews:', data.data);
            allReviews = [];
            renderReviews([]);
        }
    })
    .catch(error => {
        console.error('Error loading reviews:', error);
        allReviews = [];
        renderReviews([]);
    });
}

/**
 * Search eligible partners
 */
function searchEligiblePartners(searchTerm) {
    if (partnerSearchTimeout) {
        clearTimeout(partnerSearchTimeout);
    }
    
    partnerSearchTimeout = setTimeout(() => {
        const formData = new FormData();
        formData.append('action', 'get_eligible_partners');
        formData.append('nonce', wheelfy.nonce);
        formData.append('search', searchTerm);
        
        fetch(wheelfy.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayPartnerSearchResults(data.data.partners);
            } else {
                document.getElementById('partnerSearchResults').innerHTML = '<div class="search-no-results"><?php _e('Partnerek nem találhatók', 'wheelfy'); ?></div>';
            }
        })
        .catch(error => {
            console.error('Error searching partners:', error);
        });
    }, 300);
}

/**
 * Display partner search results
 */
function displayPartnerSearchResults(partners) {
    const resultsContainer = document.getElementById('partnerSearchResults');
    if (!resultsContainer) return;
    
    if (!partners || partners.length === 0) {
        resultsContainer.innerHTML = '<div class="search-no-results"><?php _e('Nem találhatók alkalmas partnerek', 'wheelfy'); ?></div>';
        resultsContainer.style.display = 'block';
        return;
    }
    
    resultsContainer.innerHTML = '';
    partners.forEach(partner => {
        const item = document.createElement('div');
        item.className = 'partner-search-item';
        item.innerHTML = `
            <div class="partner-search-name">${partner.partner_name}</div>
            ${partner.has_review ? '<span class="has-review-badge"><?php _e('Már értékelve', 'wheelfy'); ?></span>' : ''}
        `;
        item.addEventListener('click', function() {
            selectPartner(partner);
        });
        resultsContainer.appendChild(item);
    });
    
    resultsContainer.style.display = 'block';
}

/**
 * Select partner for review
 */
function selectPartner(partner) {
    selectedPartner = partner;
    document.getElementById('reviewPartnerId').value = partner.partner_id;
    document.getElementById('reviewPartnerSearch').value = '';
    document.getElementById('partnerSearchResults').style.display = 'none';
    
    const selectedInfo = document.getElementById('selectedPartnerInfo');
    const selectedName = selectedInfo.querySelector('.selected-partner-name');
    if (selectedName) {
        selectedName.textContent = partner.partner_name;
    }
    selectedInfo.style.display = 'block';
    document.getElementById('reviewPartnerSearch').style.display = 'none';
}

/**
 * Open review modal
 */
function openReviewModal(reviewId = '', partnerId = '', rating = 0, reviewText = '') {
    const modal = document.getElementById('reviewModal');
    const modalTitle = document.getElementById('reviewModalTitle');
    const reviewIdInput = document.getElementById('reviewId');
    const partnerIdInput = document.getElementById('reviewPartnerId');
    const ratingInput = document.getElementById('reviewRating');
    const reviewTextArea = document.getElementById('reviewText');
    const partnerSearch = document.getElementById('reviewPartnerSearch');
    const selectedInfo = document.getElementById('selectedPartnerInfo');
    
    if (reviewId) {
        // Edit mode
        modalTitle.textContent = '<?php _e('Értékelés szerkesztése', 'wheelfy'); ?>';
        reviewIdInput.value = reviewId;
        partnerIdInput.value = partnerId;
        ratingInput.value = rating;
        reviewTextArea.value = reviewText;
        
        // Set rating stars
        setRatingStars(rating);
        
        // Hide partner selection (can't change partner when editing)
        partnerSearch.style.display = 'none';
        selectedInfo.style.display = 'block';
        selectedInfo.querySelector('.selected-partner-name').textContent = '<?php _e('Partner (nem módosítható)', 'wheelfy'); ?>';
    } else {
        // Add mode
        modalTitle.textContent = '<?php _e('Új értékelés hozzáadása', 'wheelfy'); ?>';
        reviewIdInput.value = '';
        partnerIdInput.value = '';
        ratingInput.value = '0';
        reviewTextArea.value = '';
        setRatingStars(0);
        
        // Show partner selection
        partnerSearch.style.display = 'block';
        selectedInfo.style.display = 'none';
    }
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

/**
 * Close review modal
 */
function closeReviewModal() {
    document.getElementById('reviewModal').style.display = 'none';
    selectedPartner = null;
    selectedRating = 0;
    document.getElementById('reviewForm').reset();
    document.getElementById('partnerSearchResults').style.display = 'none';
}

/**
 * Set rating stars
 */
function setRatingStars(rating) {
    selectedRating = parseInt(rating) || 0;
    document.getElementById('reviewRating').value = selectedRating;
    
    document.querySelectorAll('.rating-star').forEach((star, index) => {
        const starNum = index + 1;
        if (starNum <= selectedRating) {
            star.classList.add('active');
            star.querySelector('svg').setAttribute('fill', 'currentColor');
        } else {
            star.classList.remove('active');
            star.querySelector('svg').setAttribute('fill', 'none');
        }
    });
}

/**
 * Submit review
 */
function submitReview(e) {
    e.preventDefault();
    
    const reviewId = document.getElementById('reviewId').value;
    const partnerId = document.getElementById('reviewPartnerId').value;
    const rating = document.getElementById('reviewRating').value;
    const reviewText = document.getElementById('reviewText').value;
    
    if (!partnerId || !rating || !reviewText) {
        alert('<?php _e('Kérjük, töltsön ki minden mezőt.', 'wheelfy'); ?>');
        return;
    }
    
    const submitBtn = document.getElementById('submitReviewBtn');
    submitBtn.disabled = true;
    submitBtn.textContent = '<?php _e('Beküldés...', 'wheelfy'); ?>';
    
    const formData = new FormData();
    formData.append('action', 'create_review');
    formData.append('nonce', wheelfy.nonce);
    formData.append('partner_id', partnerId);
    formData.append('rating', rating);
    formData.append('review_text', reviewText);
    if (reviewId) {
        formData.append('review_id', reviewId);
    }
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.data.message);
            closeReviewModal();
            loadCustomerReviews();
        } else {
            alert(data.data.message || 'Failed to submit review.');
            submitBtn.disabled = false;
            submitBtn.textContent = '<?php _e('Értékelés beküldése', 'wheelfy'); ?>';
        }
    })
    .catch(error => {
        console.error('Error submitting review:', error);
        alert('An error occurred. Please try again.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Review';
    });
}

/**
 * Cancel review
 */
function cancelReview(reviewId) {
    if (!confirm('Are you sure you want to cancel this review? This action cannot be undone.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'cancel_review');
    formData.append('nonce', wheelfy.nonce);
    formData.append('review_id', reviewId);
    
    fetch(wheelfy.ajaxUrl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.data.message);
            loadCustomerReviews();
        } else {
            alert(data.data.message || 'Failed to cancel review.');
        }
    })
    .catch(error => {
        console.error('Error cancelling review:', error);
        alert('An error occurred. Please try again.');
    });
}

/**
 * Filter and search reviews
 */
function filterAndSearchReviews() {
    const filterSelect = document.getElementById('filterMyReviews');
    const searchInput = document.getElementById('searchMyReviews');
    
    if (!filterSelect || !searchInput) return;
    
    const filterValue = filterSelect.value || 'all';
    const searchValue = searchInput.value.toLowerCase().trim() || '';
    
    let filteredReviews = [...allReviews];
    
    // Filter by rating
    if (filterValue !== 'all') {
        const rating = parseInt(filterValue);
        filteredReviews = filteredReviews.filter(review => review.rating === rating);
    }
    
    // Search in partner name and review text
    if (searchValue) {
        filteredReviews = filteredReviews.filter(review => {
            const partnerName = (review.partner_name || '').toLowerCase();
            const reviewText = (review.review_text || '').toLowerCase();
            return partnerName.includes(searchValue) || reviewText.includes(searchValue);
        });
    }
    
    // Render filtered reviews
    renderReviews(filteredReviews);
}

// Initialize review system
document.addEventListener('DOMContentLoaded', function() {
    // Load reviews on page load
    loadCustomerReviews();
    
    // Filter dropdown change event
    const filterSelect = document.getElementById('filterMyReviews');
    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            filterAndSearchReviews();
        });
    }
    
    // Search input event
    const searchInput = document.getElementById('searchMyReviews');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                filterAndSearchReviews();
            }, 300);
        });
    }
    
    // Add Review button
    const addReviewBtn = document.getElementById('addReviewBtn');
    if (addReviewBtn) {
        addReviewBtn.addEventListener('click', function() {
            openReviewModal();
        });
    }
    
    // Close modal buttons
    const closeModalBtn = document.getElementById('closeReviewModal');
    const cancelReviewBtn = document.getElementById('cancelReviewBtn');
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', closeReviewModal);
    }
    if (cancelReviewBtn) {
        cancelReviewBtn.addEventListener('click', closeReviewModal);
    }
    
    // Rating stars
    document.querySelectorAll('.rating-star').forEach((star, index) => {
        star.addEventListener('click', function() {
            setRatingStars(index + 1);
        });
        star.addEventListener('mouseenter', function() {
            const hoverRating = index + 1;
            document.querySelectorAll('.rating-star').forEach((s, i) => {
                if (i < hoverRating) {
                    s.classList.add('hover');
                } else {
                    s.classList.remove('hover');
                }
            });
        });
    });
    
    document.getElementById('ratingInput').addEventListener('mouseleave', function() {
        document.querySelectorAll('.rating-star').forEach(s => s.classList.remove('hover'));
        setRatingStars(selectedRating);
    });
    
    // Partner search
    const partnerSearch = document.getElementById('reviewPartnerSearch');
    if (partnerSearch) {
        partnerSearch.addEventListener('input', function() {
            const searchTerm = this.value.trim();
            if (searchTerm.length >= 2) {
                searchEligiblePartners(searchTerm);
            } else {
                document.getElementById('partnerSearchResults').style.display = 'none';
            }
        });
    }
    
    // Change partner button
    const changePartnerBtn = document.getElementById('changePartnerBtn');
    if (changePartnerBtn) {
        changePartnerBtn.addEventListener('click', function() {
            selectedPartner = null;
            document.getElementById('reviewPartnerId').value = '';
            document.getElementById('selectedPartnerInfo').style.display = 'none';
            document.getElementById('reviewPartnerSearch').style.display = 'block';
            document.getElementById('reviewPartnerSearch').value = '';
        });
    }
    
    // Review form submission
    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', submitReview);
    }
    
    // Close modal on outside click
    const reviewModal = document.getElementById('reviewModal');
    if (reviewModal) {
        reviewModal.addEventListener('click', function(e) {
            if (e.target === reviewModal) {
                closeReviewModal();
            }
        });
    }
});

// ============================================================================
// MESSAGING SYSTEM
// ============================================================================

let messagePollInterval = null;
let currentThreadId = null;
let attachmentIds = [];

// ============================================================================
// CHAT SECURITY - Contact Information Blocking
// ============================================================================
<?php echo wheelfy_get_chat_validation_js(); ?>

function formatMessageTime(timestamp) {
    if (!timestamp) return 'Just now';
    const now = Math.floor(Date.now() / 1000);
    const diff = now - timestamp;
    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
    return new Date(timestamp * 1000).toLocaleDateString();
}

function renderConversations(conversations, searchTerm = '') {
    const container = document.getElementById('conversationsList');
    const loading = document.getElementById('conversationsLoading');
    const empty = document.getElementById('conversationsEmpty');
    if (!container) return;
    if (loading) loading.style.display = 'none';
    if (!conversations || conversations.length === 0) {
        if (empty) {
            // Update empty state message based on search
            const emptyTitle = empty.querySelector('.empty-state-title');
            const emptyText = empty.querySelector('.empty-state-text');
            if (emptyTitle && emptyText) {
                if (searchTerm && searchTerm.trim() !== '') {
                    emptyTitle.textContent = '<?php _e('Nem találhatók egyező beszélgetések', 'wheelfy'); ?>';
                    emptyText.textContent = `<?php printf(__('Nincs a(z) "%s" kifejezésre illő beszélgetés. Próbálkozzon más keresési feltétellel.', 'wheelfy'), '${searchTerm}'); ?>`;
                } else {
                    emptyTitle.textContent = '<?php _e('Nincsenek beszélgetések', 'wheelfy'); ?>';
                    emptyText.textContent = '<?php _e('Indítson beszélgetést egy partnerrel, miután elfogadta a kérését.', 'wheelfy'); ?>';
                }
            }
            empty.style.display = 'block';
        }
        container.innerHTML = '';
        container.appendChild(empty);
        return;
    }
    if (empty) empty.style.display = 'none';
    
    // REAL-TIME DELETE SYNC: Check for deleted conversations in current DOM
    // Get all currently rendered conversation IDs
    const renderedConversationElements = container.querySelectorAll('.conversation-item[data-thread-id]');
    const renderedConversationIds = new Set();
    renderedConversationElements.forEach(el => {
        const threadId = el.getAttribute('data-thread-id');
        if (threadId) renderedConversationIds.add(threadId);
    });
    
    // Get conversation IDs from server data
    const serverConversationIds = new Set();
    conversations.forEach(conv => {
        if (conv.thread_id) serverConversationIds.add(conv.thread_id);
    });
    
    // Find conversations that are in DOM but not in server data (deleted)
    const deletedConversationIds = new Set();
    renderedConversationIds.forEach(threadId => {
        if (!serverConversationIds.has(threadId)) {
            deletedConversationIds.add(threadId);
        }
    });
    
    // Remove deleted conversations from DOM instantly (real-time sync)
    if (deletedConversationIds.size > 0) {
        console.log('Real-time conversation delete sync: Detected', deletedConversationIds.size, 'deleted conversation(s)');
        deletedConversationIds.forEach(threadId => {
            const conversationElement = container.querySelector(`.conversation-item[data-thread-id="${threadId}"]`);
            if (conversationElement) {
                console.log('Real-time conversation delete sync: Removing conversation from DOM - Thread ID:', threadId);
                
                // Check if this conversation is currently open
                const isCurrentlyOpen = currentThreadId === threadId;
                
                // Add fade-out animation
                conversationElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease, height 0.3s ease, margin 0.3s ease';
                conversationElement.style.opacity = '0';
                conversationElement.style.transform = 'translateX(-20px)';
                conversationElement.style.overflow = 'hidden';
                
                // Remove from DOM after animation
                setTimeout(() => {
                    conversationElement.remove();
                    console.log('Real-time conversation delete sync: Conversation removed - Thread ID:', threadId);
                    
                    // If this conversation was open, close the chat panel
                    if (isCurrentlyOpen) {
                        document.getElementById('chatPanel').style.display = 'none';
                        document.getElementById('chatPlaceholder').style.display = 'flex';
                        currentThreadId = null;
                        
                        // Clear messages
                        const messageContainer = document.getElementById('chatMessages');
                        if (messageContainer) {
                            messageContainer.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">💬</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Beszélgetés törölve', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Ez a beszélgetés törölve lett.', 'wheelfy'); ?></p></div>';
                        }
                    }
                    
                    // Check if conversations list is now empty
                    const remainingConversations = container.querySelectorAll('.conversation-item');
                    if (remainingConversations.length === 0) {
                        if (empty) {
                            empty.style.display = 'block';
                            container.appendChild(empty);
                        }
                    }
                }, 300);
            }
        });
    }
    
    container.innerHTML = '';
    conversations.forEach(conv => {
        const item = document.createElement('div');
        item.className = 'conversation-item';
        
        // Handle partners without conversations (thread_id is null)
        const threadId = conv.thread_id || null;
        const hasConversation = conv.has_conversation !== false && threadId !== null;
        
        if (threadId) {
            item.setAttribute('data-thread-id', threadId);
            if (threadId === currentThreadId) item.classList.add('active');
        } else {
            // Mark as search result without conversation
            item.setAttribute('data-partner-id', conv.other_user_id);
            item.classList.add('search-result-no-conversation');
        }
        
        item.setAttribute('data-other-user-id', conv.other_user_id);
        
        const avatarInitial = conv.other_user_name ? conv.other_user_name.charAt(0).toUpperCase() : '?';
        const lastMessageText = hasConversation && conv.last_message ? conv.last_message.text : '<?php _e('Még nincsenek üzenetek', 'wheelfy'); ?>';
        const lastMessageTime = hasConversation && conv.last_message ? formatMessageTime(conv.last_message.timestamp) : '';
        const isFromMe = hasConversation && conv.last_message && conv.last_message.sender_id === parseInt(wheelfy.userId || '0');
        
        // Create avatar HTML - use image if available, otherwise use initial
        let avatarHtml = '';
        if (conv.other_user_avatar) {
            avatarHtml = `<div class="conversation-avatar conversation-avatar-image"><img src="${conv.other_user_avatar}" alt="${conv.other_user_name || 'User'}" onerror="this.parentElement.innerHTML='${avatarInitial}'; this.parentElement.classList.remove('conversation-avatar-image');"></div>`;
        } else {
            avatarHtml = `<div class="conversation-avatar">${avatarInitial}</div>`;
        }
        
        // Create conversation delete button (only for existing conversations)
        let deleteBtn = null;
        if (hasConversation && threadId) {
            deleteBtn = document.createElement('button');
            deleteBtn.className = 'conversation-delete-btn';
            deleteBtn.type = 'button';
            deleteBtn.setAttribute('aria-label', `<?php printf(__('Beszélgetés törlése %s partnerrel', 'wheelfy'), '${conv.other_user_name || "Ismeretlen"}'); ?>`);
            deleteBtn.setAttribute('title', '<?php _e('Beszélgetés törlése', 'wheelfy'); ?>');
            deleteBtn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>`;
            deleteBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                handleDeleteConversation(threadId);
            });
            deleteBtn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    e.stopPropagation();
                    handleDeleteConversation(threadId);
                }
            });
        }
        
        item.innerHTML = `${avatarHtml}<div class="conversation-info"><div class="conversation-name">${conv.other_user_name || '<?php _e('Ismeretlen', 'wheelfy'); ?>'}</div><div class="conversation-preview">${isFromMe ? '<?php _e('Ön:', 'wheelfy'); ?> ' : ''}${lastMessageText}</div></div><div class="conversation-meta"><div class="conversation-time">${lastMessageTime}</div>${conv.unread_count > 0 ? `<div class="conversation-unread" aria-label="${conv.unread_count} <?php _e('olvasatlan üzenet', 'wheelfy'); ?>">${conv.unread_count}</div>` : ''}</div>`;
        if (deleteBtn) {
            item.appendChild(deleteBtn);
        }
        
        // Make conversation item keyboard accessible
        item.setAttribute('role', 'button');
        item.setAttribute('tabindex', '0');
        item.setAttribute('aria-label', `Conversation with ${conv.other_user_name || 'Unknown'}. ${isFromMe ? 'You' : conv.other_user_name || 'They'}: ${lastMessageText}. ${lastMessageTime}. ${conv.unread_count > 0 ? conv.unread_count + ' unread messages' : 'No unread messages'}`);
        
        // Click handler - handle both existing conversations and new ones
        const handleSelect = () => {
            if (threadId) {
                // Existing conversation - open directly
                selectConversation(threadId, conv.other_user_id, conv.other_user_name, conv.other_user_avatar);
            } else {
                // No conversation yet - create or get thread first
                findOrCreateConversation(conv.other_user_id, conv.other_user_name, conv.other_user_avatar);
            }
        };
        item.addEventListener('click', handleSelect);
        
        // Keyboard handler (Enter or Space)
        item.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleSelect();
            }
        });
        
        container.appendChild(item);
    });
}

// Store last rendered message IDs to prevent unnecessary re-renders
let lastRenderedMessageIds = new Set();
let isScrolledToBottom = true;

// Helper function to escape HTML and preserve newlines
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Reply functionality
let replyingToMessageId = null;
let replyingToMessageData = null;

function handleReplyToMessage(msg, senderName) {
    // Use actual sender name from message data, not the passed parameter
    const actualSenderName = msg.sender_name || senderName || 'Unknown User';
    
    replyingToMessageId = msg.id;
    replyingToMessageData = {
        id: msg.id,
        sender_name: actualSenderName,
        message_text: msg.message_text || ''
    };
    
    const replyPreviewBar = document.getElementById('replyPreviewBar');
    const replyPreviewName = document.getElementById('replyPreviewName');
    const replyPreviewText = document.getElementById('replyPreviewText');
    const replyToMessageId = document.getElementById('replyToMessageId');
    
    if (replyPreviewBar && replyPreviewName && replyPreviewText && replyToMessageId) {
        replyPreviewName.textContent = actualSenderName;
        const previewText = (msg.message_text || '').length > 60 
            ? (msg.message_text || '').substring(0, 60) + '...' 
            : (msg.message_text || '');
        replyPreviewText.textContent = previewText || '(No text)';
        replyToMessageId.value = msg.id;
        replyPreviewBar.style.display = 'flex';
        
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.focus();
        }
        
        const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
        if (statusAnnouncements) {
            statusAnnouncements.textContent = `<?php printf(__('Válasz %s üzenetére', 'wheelfy'), '${actualSenderName}'); ?>`;
        }
    }
}

function cancelReply() {
    replyingToMessageId = null;
    replyingToMessageData = null;
    
    const replyPreviewBar = document.getElementById('replyPreviewBar');
    const replyToMessageId = document.getElementById('replyToMessageId');
    
    if (replyPreviewBar) {
        replyPreviewBar.style.display = 'none';
    }
    if (replyToMessageId) {
        replyToMessageId.value = '';
    }
    
    const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
    if (statusAnnouncements) {
        statusAnnouncements.textContent = '<?php _e('Válasz elvetve', 'wheelfy'); ?>';
    }
}

function scrollToMessage(messageId) {
    const container = document.getElementById('chatMessages');
    if (!container) return;
    
    const targetMessage = container.querySelector(`[data-message-id="${messageId}"]`);
    if (targetMessage) {
        targetMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
        targetMessage.classList.add('highlight-message');
        
        setTimeout(() => {
            targetMessage.classList.remove('highlight-message');
        }, 2000);
        
        targetMessage.setAttribute('tabindex', '-1');
        targetMessage.focus();
    }
}

window.scrollToMessage = scrollToMessage;

// ============================================
// MESSAGE CONTEXT MENU (Right-click menu)
// ============================================
let activeContextMenu = null;
let contextMenuMessageData = null;

// Create and show context menu on right-click
function showMessageContextMenu(event, messageElement, messageData) {
    event.preventDefault();
    event.stopPropagation();
    
    // Remove any existing context menu
    hideMessageContextMenu();
    
    const isDeleted = messageElement.classList.contains('message-deleted');
    if (isDeleted) return; // Don't show menu for deleted messages
    
    const currentUserId = parseInt(wheelfy.userId || '0');
    const isOwnMessage = parseInt(messageData.sender_id || '0') === currentUserId;
    
    // Store message data for actions
    contextMenuMessageData = messageData;
    
    // Create context menu
    const menu = document.createElement('div');
    menu.className = 'message-context-menu';
    menu.setAttribute('role', 'menu');
    menu.setAttribute('aria-label', 'Message options');
    
    // Reply option (always available for non-deleted messages)
    const replyItem = document.createElement('button');
    replyItem.className = 'message-context-menu-item reply-item';
    replyItem.setAttribute('role', 'menuitem');
    replyItem.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="9 10 4 15 9 20"></polyline>
            <path d="M20 4v7a4 4 0 0 1-4 4H4"></path>
        </svg>
        <span><?php _e('Válasz', 'wheelfy'); ?></span>
    `;
    replyItem.addEventListener('click', () => {
        handleReplyToMessage(contextMenuMessageData, contextMenuMessageData.sender_name);
        hideMessageContextMenu();
    });
    menu.appendChild(replyItem);
    
    // Delete option (only for own messages)
    if (isOwnMessage) {
        const deleteItem = document.createElement('button');
        deleteItem.className = 'message-context-menu-item delete-item';
        deleteItem.setAttribute('role', 'menuitem');
        deleteItem.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            </svg>
            <span><?php _e('Törlés', 'wheelfy'); ?></span>
        `;
        deleteItem.addEventListener('click', () => {
            const threadId = contextMenuMessageData.thread_id || currentThreadId;
            handleDeleteMessage(contextMenuMessageData.id, threadId);
            hideMessageContextMenu();
        });
        menu.appendChild(deleteItem);
    }
    
    // Position the menu at cursor position
    document.body.appendChild(menu);
    
    // Get menu dimensions
    const menuRect = menu.getBoundingClientRect();
    const viewportWidth = window.innerWidth;
    const viewportHeight = window.innerHeight;
    
    // Calculate position (ensure menu stays within viewport)
    let left = event.clientX;
    let top = event.clientY;
    
    if (left + menuRect.width > viewportWidth) {
        left = viewportWidth - menuRect.width - 10;
    }
    if (top + menuRect.height > viewportHeight) {
        top = viewportHeight - menuRect.height - 10;
    }
    
    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
    
    activeContextMenu = menu;
    
    // Focus first item for accessibility
    const firstItem = menu.querySelector('.message-context-menu-item');
    if (firstItem) {
        firstItem.focus();
    }
}

// Hide context menu
function hideMessageContextMenu() {
    if (activeContextMenu) {
        activeContextMenu.remove();
        activeContextMenu = null;
        contextMenuMessageData = null;
    }
}

// Close context menu on click outside or Escape key
document.addEventListener('click', (e) => {
    if (activeContextMenu && !activeContextMenu.contains(e.target)) {
        hideMessageContextMenu();
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && activeContextMenu) {
        hideMessageContextMenu();
    }
});

// Close context menu on scroll
document.addEventListener('scroll', hideMessageContextMenu, true);

// Delete message handler
function handleDeleteMessage(messageId, threadId) {
    console.log('handleDeleteMessage called - Message ID:', messageId, 'Thread ID:', threadId);
    
    if (!messageId || !threadId) {
        console.error('Delete message: Missing messageId or threadId');
        alert('<?php _e('Hiba: Hiányzó üzenet vagy beszélgetés információ.', 'wheelfy'); ?>');
        return;
    }
    
    if (!confirm('<?php _e('Biztosan törölni szeretné ezt az üzenetet? Ez a művelet nem vonható vissza.', 'wheelfy'); ?>')) {
        return;
    }
    
    // Find the message element in DOM
    const messageContainer = document.getElementById('chatMessages');
    if (!messageContainer) {
        console.error('Delete message: Message container not found');
        return;
    }
    
    const messageElement = messageContainer.querySelector(`[data-message-id="${messageId}"]`);
    if (!messageElement) {
        console.error('Delete message: Message element not found in DOM');
        // Fallback to reload if element not found
        if (typeof loadThreadMessages === 'function') {
            loadThreadMessages(threadId);
        }
        return;
    }
    
    // Disable delete button to prevent double clicks
    const deleteBtn = messageElement.querySelector('.message-delete-btn');
    if (deleteBtn) {
        deleteBtn.disabled = true;
        deleteBtn.style.opacity = '0.5';
        deleteBtn.style.cursor = 'not-allowed';
    }
    
    console.log('Delete message: Sending AJAX request');
    
    const formData = new FormData();
    formData.append('action', 'delete_message');
    formData.append('nonce', wheelfy.nonce);
    formData.append('message_id', messageId);
    formData.append('thread_id', threadId);
    
    fetch(wheelfy.ajaxUrl, { 
        method: 'POST', 
        body: formData 
    })
    .then(response => {
        console.log('Delete message: Response received', response);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Delete message: Response data', data);
        if (data.success) {
            console.log('Delete message: Success - Removing message from DOM');
            
            // Get message text for conversation preview update
            const messageTextElement = messageElement.querySelector('p');
            const messageText = messageTextElement ? messageTextElement.textContent.trim() : '';
            
            // Check if this is the last message by checking all message bubbles
            const allMessageBubbles = messageContainer.querySelectorAll('.message-bubble');
            const isLastMessage = allMessageBubbles.length === 1 || 
                                 messageElement === allMessageBubbles[allMessageBubbles.length - 1];
            
            // Add fade-out animation
            messageElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease, height 0.3s ease, margin 0.3s ease';
            messageElement.style.opacity = '0';
            messageElement.style.transform = 'translateX(-20px)';
            messageElement.style.overflow = 'hidden';
            
            // Remove from DOM after animation
            setTimeout(() => {
                messageElement.remove();
                console.log('Delete message: Message removed from DOM - Message ID:', messageId);
                
                // Check if messages container is now empty
                const remainingMessages = messageContainer.querySelectorAll('.message-bubble');
                if (remainingMessages.length === 0) {
                    messageContainer.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">💬</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Még nincsenek üzenetek', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Indítsa el a beszélgetést!', 'wheelfy'); ?></p></div>';
                }
                
                // Update conversation list preview if this was the last message
                if (isLastMessage && messageText) {
                    updateConversationPreview(threadId, messageText);
                }
            }, 300);
            
            // Announce to screen readers
            const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
            if (statusAnnouncements) {
                statusAnnouncements.textContent = '<?php _e('Üzenet sikeresen törölve', 'wheelfy'); ?>';
            }
        } else {
            // Re-enable delete button on error
            if (deleteBtn) {
                deleteBtn.disabled = false;
                deleteBtn.style.opacity = '';
                deleteBtn.style.cursor = '';
            }
            
            const errorMsg = data.data && data.data.message ? data.data.message : 'Failed to delete message';
            console.error('Delete message: Error response', errorMsg);
            alert(errorMsg);
        }
    })
    .catch(error => {
        // Re-enable delete button on error
        if (deleteBtn) {
            deleteBtn.disabled = false;
            deleteBtn.style.opacity = '';
            deleteBtn.style.cursor = '';
        }
        
        console.error('Delete message: Fetch error', error);
        alert('An error occurred while deleting the message. Please check the console for details.');
    });
}

// Helper function to update conversation preview in conversation list
function updateConversationPreview(threadId, deletedMessageText) {
    const conversationItem = document.querySelector(`.conversation-item[data-thread-id="${threadId}"]`);
    if (!conversationItem) {
        console.log('Delete message: Conversation item not found for preview update');
        return;
    }
    
    const previewElement = conversationItem.querySelector('.conversation-preview');
    if (!previewElement) {
        console.log('Delete message: Preview element not found');
        return;
    }
    
    // Get all remaining messages to find the new last message
    const messageContainer = document.getElementById('chatMessages');
    if (!messageContainer) return;
    
    const allMessages = messageContainer.querySelectorAll('.message-bubble');
    if (allMessages.length === 0) {
        // No messages left
        previewElement.textContent = '<?php _e('Még nincsenek üzenetek', 'wheelfy'); ?>';
        return;
    }
    
    // Get the last remaining message
    const lastMessage = allMessages[allMessages.length - 1];
    const lastMessageTextElement = lastMessage.querySelector('p');
    const lastMessageTimeElement = lastMessage.querySelector('.message-time');
    
    if (lastMessageTextElement) {
        const lastMessageText = lastMessageTextElement.textContent.trim();
        const isFromMe = lastMessage.classList.contains('own-message');
        const previewText = lastMessageText.length > 50 ? lastMessageText.substring(0, 50) + '...' : lastMessageText;
        previewElement.textContent = isFromMe ? `<?php _e('Ön:', 'wheelfy'); ?> ${previewText}` : previewText;
    }
    
    // Update timestamp if available
    if (lastMessageTimeElement) {
        const timeElement = conversationItem.querySelector('.conversation-time');
        if (timeElement) {
            const timeText = lastMessageTimeElement.textContent.trim().split(' ')[0]; // Get just the time part
            timeElement.textContent = timeText;
        }
    }
    
    console.log('Delete message: Conversation preview updated');
}

// Delete conversation handler
function handleDeleteConversation(threadId) {
    console.log('handleDeleteConversation called - Thread ID:', threadId);
    
    if (!threadId) {
        console.error('Delete conversation: Missing threadId');
        alert('<?php _e('Hiba: Hiányzó beszélgetés információ.', 'wheelfy'); ?>');
        return;
    }
    
    if (!confirm('<?php _e('Biztosan törölni szeretné ezt a beszélgetést? El lesz távolítva a beszélgetési listájából.', 'wheelfy'); ?>')) {
        return;
    }
    
    // Find the conversation item in DOM
    const conversationItem = document.querySelector(`.conversation-item[data-thread-id="${threadId}"]`);
    if (!conversationItem) {
        console.error('Delete conversation: Conversation item not found in DOM');
        return;
    }
    
    // Disable delete button to prevent double clicks
    const deleteBtn = conversationItem.querySelector('.conversation-delete-btn');
    if (deleteBtn) {
        deleteBtn.disabled = true;
        deleteBtn.style.opacity = '0.5';
        deleteBtn.style.cursor = 'not-allowed';
    }
    
    console.log('Delete conversation: Sending AJAX request');
    
    const formData = new FormData();
    formData.append('action', 'delete_conversation');
    formData.append('nonce', wheelfy.nonce);
    formData.append('thread_id', threadId);
    
    fetch(wheelfy.ajaxUrl, { 
        method: 'POST', 
        body: formData 
    })
    .then(response => {
        console.log('Delete conversation: Response received', response);
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Delete conversation: Response data', data);
        if (data.success) {
            console.log('Delete conversation: Success - Removing conversation from DOM');
            
            // Check if this conversation is currently open
            const isCurrentlyOpen = currentThreadId === threadId;
            
            // Add fade-out animation
            conversationItem.style.transition = 'opacity 0.3s ease, transform 0.3s ease, height 0.3s ease, margin 0.3s ease';
            conversationItem.style.opacity = '0';
            conversationItem.style.transform = 'translateX(-20px)';
            conversationItem.style.overflow = 'hidden';
            
            // Remove from DOM after animation
            setTimeout(() => {
                conversationItem.remove();
                console.log('Delete conversation: Conversation removed from DOM - Thread ID:', threadId);
                
                // If this conversation was open, close the chat panel
                if (isCurrentlyOpen) {
                    document.getElementById('chatPanel').style.display = 'none';
                    document.getElementById('chatPlaceholder').style.display = 'flex';
                    currentThreadId = null;
                    
                    // Clear messages
                    const messageContainer = document.getElementById('chatMessages');
                    if (messageContainer) {
                        messageContainer.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">💬</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Beszélgetés törölve', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Ez a beszélgetés törölve lett.', 'wheelfy'); ?></p></div>';
                    }
                }
                
                // Check if conversations list is now empty
                const conversationsList = document.getElementById('conversationsList');
                if (conversationsList) {
                    const remainingConversations = conversationsList.querySelectorAll('.conversation-item');
                    if (remainingConversations.length === 0) {
                        const empty = document.getElementById('conversationsEmpty');
                        if (empty) {
                            empty.style.display = 'block';
                            conversationsList.appendChild(empty);
                        }
                    }
                }
            }, 300);
            
            // Update message count in dashboard and profile
            const updatedCount = data.data && data.data.updated_conversation_count !== undefined ? data.data.updated_conversation_count : null;
            if (updatedCount !== null) {
                console.log('Delete conversation: Updating message count to', updatedCount);
                
                // Update dashboard message count
                const messagesReceivedCount = document.getElementById('messagesReceivedCount');
                if (messagesReceivedCount) {
                    messagesReceivedCount.textContent = updatedCount;
                }
                
                // Update profile message count
                const totalMessages = document.getElementById('totalMessages');
                if (totalMessages) {
                    totalMessages.textContent = updatedCount;
                }
            }
            
            // Announce to screen readers
            const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
            if (statusAnnouncements) {
                statusAnnouncements.textContent = '<?php _e('Beszélgetés sikeresen törölve', 'wheelfy'); ?>';
            }
        } else {
            // Re-enable delete button on error
            if (deleteBtn) {
                deleteBtn.disabled = false;
                deleteBtn.style.opacity = '';
                deleteBtn.style.cursor = '';
            }
            
            const errorMsg = data.data && data.data.message ? data.data.message : 'Failed to delete conversation';
            console.error('Delete conversation: Error response', errorMsg);
            alert(errorMsg);
        }
    })
    .catch(error => {
        // Re-enable delete button on error
        if (deleteBtn) {
            deleteBtn.disabled = false;
            deleteBtn.style.opacity = '';
            deleteBtn.style.cursor = '';
        }
        
        console.error('Delete conversation: Fetch error', error);
        alert('An error occurred while deleting the conversation. Please check the console for details.');
    });
}

function renderMessages(messages, thread) {
    const container = document.getElementById('chatMessages');
    const loading = document.getElementById('messagesLoading');
    if (!container) return;
    if (loading) loading.style.display = 'none';
    
    // Get current thread ID
    const threadId = document.getElementById('currentThreadId') ? document.getElementById('currentThreadId').value : '';
    
    // Check if we're scrolled to bottom before updating
    const wasScrolledToBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 50;
    
    if (!messages || messages.length === 0) {
        container.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">💬</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Még nincsenek üzenetek', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Indítsa el a beszélgetést!', 'wheelfy'); ?></p></div>';
        lastRenderedMessageIds.clear();
        return;
    }
    
    // REAL-TIME DELETE SYNC: Check for deleted messages in current DOM
    // Get all currently rendered message IDs
    const renderedMessageElements = container.querySelectorAll('.message-bubble[data-message-id]');
    const renderedMessageIds = new Set();
    renderedMessageElements.forEach(el => {
        const msgId = el.getAttribute('data-message-id');
        if (msgId) renderedMessageIds.add(msgId);
    });
    
    // Check which messages are now deleted (were in DOM but now marked as deleted in data)
    const deletedMessageIds = new Set();
    messages.forEach(msg => {
        const msgId = msg.id || `${msg.sender_id}_${msg.created_timestamp}`;
        if (renderedMessageIds.has(msgId) && msg.is_deleted === true) {
            deletedMessageIds.add(msgId);
        }
    });
    
    // REAL-TIME DELETE SYNC: Remove deleted messages from DOM instantly
    if (deletedMessageIds.size > 0) {
        console.log('Real-time delete sync: Detected', deletedMessageIds.size, 'deleted message(s)');
        deletedMessageIds.forEach(msgId => {
            const messageElement = container.querySelector(`[data-message-id="${msgId}"]`);
            if (messageElement && !messageElement.classList.contains('message-deleted')) {
                console.log('Real-time delete sync: Removing message from DOM - Message ID:', msgId);
                
                // Update any reply containers that reference this deleted message
                const replyContainers = container.querySelectorAll(`[data-parent-message-id="${msgId}"]`);
                replyContainers.forEach(replyContainer => {
                    const unavailableDiv = replyContainer.querySelector('.message-reply-unavailable');
                    if (!unavailableDiv) {
                        replyContainer.innerHTML = '<div class="message-reply-unavailable"><?php _e('Üzenet törölve', 'wheelfy'); ?></div>';
                        console.log('Real-time delete sync: Updated reply container for deleted parent message');
                    }
                });
                
                // Add fade-out animation
                messageElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease, height 0.3s ease, margin 0.3s ease';
                messageElement.style.opacity = '0';
                messageElement.style.transform = 'translateX(-20px)';
                messageElement.style.overflow = 'hidden';
                
                // Remove from DOM after animation
                setTimeout(() => {
                    messageElement.remove();
                    console.log('Real-time delete sync: Message removed - Message ID:', msgId);
                    
                    // Check if messages container is now empty
                    const remainingMessages = container.querySelectorAll('.message-bubble');
                    if (remainingMessages.length === 0) {
                        container.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">💬</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Még nincsenek üzenetek', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Indítsa el a beszélgetést!', 'wheelfy'); ?></p></div>';
                    }
                    
                    // Update conversation preview if this was the last message
                    updateConversationPreview(threadId, '');
                }, 300);
            }
        });
    }
    
    // Create a set of current message IDs
    const currentMessageIds = new Set();
    messages.forEach(msg => {
        if (msg.id) currentMessageIds.add(msg.id);
        else if (msg.created_timestamp && msg.sender_id) {
            currentMessageIds.add(`${msg.sender_id}_${msg.created_timestamp}`);
        }
    });
    
    // Check if messages have actually changed
    const messagesChanged = currentMessageIds.size !== lastRenderedMessageIds.size ||
        ![...currentMessageIds].every(id => lastRenderedMessageIds.has(id));
    
    if (!messagesChanged && container.children.length > 0 && deletedMessageIds.size === 0) {
        // Only update read status and timestamps without full re-render
        // But if there are deleted messages, we need to re-render to show deleted state
        return;
    }
    
    // Use DocumentFragment for better performance
    const fragment = document.createDocumentFragment();
    const currentUserId = parseInt(wheelfy.userId || '0');
    
    messages.forEach((msg, index) => {
        const msgId = msg.id || `${msg.sender_id}_${msg.created_timestamp}`;
        const isNewMessage = !lastRenderedMessageIds.has(msgId);
        
        const bubble = document.createElement('div');
        const msgSenderId = parseInt(msg.sender_id || '0');
        
        // Logged-in user's messages = RIGHT side, Other user's messages = LEFT side
        const isOwnMessage = msgSenderId === currentUserId;
        
        // Set bubble class based on sender perspective
        bubble.className = `message-bubble ${isOwnMessage ? 'own-message' : 'other-message'}`;
        
        // Only animate new messages
        if (!isNewMessage) {
            bubble.style.animation = 'none';
        }
        
        // Add data attribute for tracking
        bubble.setAttribute('data-message-id', msgId);
        
        // Add ARIA attributes for screen readers
        // Get actual sender name from message data
        const actualSenderName = msg.sender_name || (isOwnMessage ? '<?php _e('Ön', 'wheelfy'); ?>' : (thread && thread.other_user_name ? thread.other_user_name : '<?php _e('Másik felhasználó', 'wheelfy'); ?>'));
        const senderName = isOwnMessage ? '<?php _e('Ön', 'wheelfy'); ?>' : actualSenderName;
        const timeText = formatMessageTime(msg.created_timestamp);
        const readStatus = msg.read ? '<?php _e('elolvasva', 'wheelfy'); ?>' : '<?php _e('elküldve', 'wheelfy'); ?>';
        bubble.setAttribute('role', 'article');
        bubble.setAttribute('aria-label', `<?php printf(__('Üzenet tőle: %s, %s, %s', 'wheelfy'), '${senderName}', '${timeText}', '${readStatus}'); ?>`);
        
        // Add right-click context menu handler
        const messageDataForContext = {
            id: msg.id,
            sender_id: msg.sender_id,
            sender_name: actualSenderName,
            message_text: msg.message_text || '',
            thread_id: threadId
        };
        bubble.addEventListener('contextmenu', (e) => {
            showMessageContextMenu(e, bubble, messageDataForContext);
        });
        
        let attachmentsHtml = '';
        if (msg.attachment_urls && msg.attachment_urls.length > 0) {
            attachmentsHtml = '<div class="message-attachments" style="margin-top: 0.5rem;" role="group" aria-label="Message attachments">';
            msg.attachment_urls.forEach((att, attIndex) => {
                if (att.type && att.type.startsWith('image/')) {
                    attachmentsHtml += `<img src="${att.url}" alt="${att.name || '<?php _e('Kép csatolmány', 'wheelfy'); ?>'}" class="message-image-clickable" data-image-url="${att.url}" data-image-name="${att.name || '<?php _e('kép', 'wheelfy'); ?>'}" style="max-width: 200px; border-radius: 0.5rem; display: block; cursor: pointer; transition: opacity 0.2s;" loading="lazy" tabindex="0" role="button" aria-label="<?php printf(__('Kép megtekintése: %s', 'wheelfy'), '${att.name || "kép"}'); ?>" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">`;
                } else {
                    attachmentsHtml += `<div style="padding: 0.5rem; background: hsl(var(--muted) / 0.3); border-radius: 0.5rem; margin-top: 0.25rem;"><a href="${att.url}" target="_blank" style="color: hsl(var(--primary)); text-decoration: none; display: flex; align-items: center; gap: 0.5rem;" aria-label="<?php printf(__('Csatolmány letöltése: %s', 'wheelfy'), '${att.name}'); ?>">📎 <span>${att.name}</span></a></div>`;
                }
            });
            attachmentsHtml += '</div>';
        }
        
        // Add reply button
        const replyBtn = document.createElement('button');
        replyBtn.className = 'message-reply-btn';
        replyBtn.type = 'button';
        replyBtn.setAttribute('aria-label', `<?php printf(__('Válasz %s üzenetére', 'wheelfy'), '${senderName}'); ?>`);
        replyBtn.setAttribute('title', '<?php _e('Válasz', 'wheelfy'); ?>');
        replyBtn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 10 4 15 9 20"></polyline><path d="M20 4v7a4 4 0 0 1-4 4H4"></path></svg>`;
        replyBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            handleReplyToMessage(msg, senderName);
        });
        replyBtn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                e.stopPropagation();
                handleReplyToMessage(msg, senderName);
            }
        });
        
        // Add reply container if this message is a reply
        let replyContainer = null;
        if (msg.parent_message_id) {
            if (msg.parent_message && !msg.parent_message.deleted) {
                // Parent message exists and is not deleted
                const parentSenderName = msg.parent_message.sender_name || 'Unknown User';
                const parentText = msg.parent_message.message_text || '';
                const escapedParentText = escapeHtml(parentText);
                const truncatedText = parentText.length > 100 ? parentText.substring(0, 100) + '...' : parentText;
                const escapedTruncatedText = escapeHtml(truncatedText);
                replyContainer = document.createElement('div');
                replyContainer.className = 'message-reply-container';
                replyContainer.setAttribute('role', 'button');
                replyContainer.setAttribute('tabindex', '0');
                replyContainer.setAttribute('data-parent-message-id', msg.parent_message_id);
                replyContainer.setAttribute('aria-label', `<?php printf(__('Válasz %s üzenetére: %s', 'wheelfy'), '${parentSenderName}', '${escapedParentText}'); ?>`);
                replyContainer.innerHTML = `<div class="message-reply-sender">${escapeHtml(parentSenderName)}</div><div class="message-reply-text">${escapedTruncatedText}</div>`;
                replyContainer.addEventListener('click', () => scrollToMessage(msg.parent_message_id));
                replyContainer.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        scrollToMessage(msg.parent_message_id);
                    }
                });
            } else {
                // Parent message deleted or not found
                replyContainer = document.createElement('div');
                replyContainer.className = 'message-reply-container';
                replyContainer.innerHTML = '<div class="message-reply-unavailable"><?php _e('Üzenet törölve', 'wheelfy'); ?></div>';
            }
        }
        
        // Check if message is deleted
        const isDeleted = msg.is_deleted === true;
        
        // Add delete button (only for own messages that are not deleted)
        let deleteBtn = null;
        if (isOwnMessage && !isDeleted) {
            deleteBtn = document.createElement('button');
            deleteBtn.className = 'message-delete-btn';
            deleteBtn.type = 'button';
            deleteBtn.setAttribute('aria-label', '<?php _e('Üzenet törlése', 'wheelfy'); ?>');
            deleteBtn.setAttribute('title', '<?php _e('Törlés', 'wheelfy'); ?>');
            deleteBtn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>`;
            deleteBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                handleDeleteMessage(msg.id, threadId);
            });
            deleteBtn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    e.stopPropagation();
                    handleDeleteMessage(msg.id, threadId);
                }
            });
        }
        
        // Add screen reader text for message content
        const messageText = isDeleted ? '' : (msg.message_text || '');
        const escapedMessageText = escapeHtml(messageText);
        const srText = document.createElement('span');
        srText.className = 'sr-only';
        if (isDeleted) {
            srText.textContent = `<?php printf(__('%s üzenete törölve lett. %s.', 'wheelfy'), '${senderName}', '${timeText}'); ?>`;
        } else {
            srText.textContent = `<?php printf(__('%s mondta: %s. %s. %s.', 'wheelfy'), '${senderName}', '${messageText}', '${timeText}', '${readStatus}'); ?>`;
        }
        
        const messageParagraph = document.createElement('p');
        messageParagraph.style.cssText = 'margin: 0; line-height: 1.5; word-wrap: break-word; white-space: pre-wrap;';
        if (isDeleted) {
            messageParagraph.className = 'message-deleted-text';
            messageParagraph.textContent = '<?php _e('Ez az üzenet törölve lett', 'wheelfy'); ?>';
        } else {
            messageParagraph.textContent = messageText;
        }
        
        // Add deleted class to bubble
        if (isDeleted) {
            bubble.classList.add('message-deleted');
        }
        
        const timeDiv = document.createElement('div');
        timeDiv.className = 'message-time';
        timeDiv.style.cssText = 'font-size: 0.75rem; opacity: 0.7; margin-top: 0.375rem; display: flex; align-items: center; gap: 0.25rem;';
        timeDiv.setAttribute('aria-hidden', 'true');
        timeDiv.innerHTML = `${timeText} <span style="font-size: 0.875rem;" aria-label="${readStatus}">${msg.read ? '✓✓' : '✓'}</span>`;
        
        // Build bubble content
        bubble.appendChild(srText);
        if (replyContainer) {
            bubble.appendChild(replyContainer);
        }
        bubble.appendChild(messageParagraph);
        if (attachmentsHtml) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = attachmentsHtml;
            while (tempDiv.firstChild) {
                bubble.appendChild(tempDiv.firstChild);
            }
        }
        bubble.appendChild(timeDiv);
        if (deleteBtn) {
            bubble.appendChild(deleteBtn);
        }
        if (!isDeleted) {
            bubble.appendChild(replyBtn);
        }
        fragment.appendChild(bubble);
    });
    
    // Clear and append fragment in one operation
    container.innerHTML = '';
    container.appendChild(fragment);
    
    // Add click and keyboard handlers for images
    container.querySelectorAll('.message-image-clickable').forEach(img => {
        const handleImageClick = function() {
            openImageModal(this.getAttribute('data-image-url'), this.getAttribute('data-image-name'));
        };
        img.addEventListener('click', handleImageClick);
        img.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleImageClick.call(this);
            }
        });
    });
    
    // Store previous IDs before updating (for new message detection)
    const previousRenderedIds = new Set(lastRenderedMessageIds);
    
    // Update last rendered IDs
    lastRenderedMessageIds = currentMessageIds;
    
    // Smooth scroll to bottom only if user was already at bottom
    requestAnimationFrame(() => {
        if (wasScrolledToBottom || container.scrollHeight - container.scrollTop <= container.clientHeight + 100) {
            container.scrollTo({
                top: container.scrollHeight,
                behavior: 'smooth'
            });
        }
    });
    
    // Announce new messages to screen readers (only for new messages, and only if user is not actively typing)
    const newMessages = messages.filter(msg => {
        const msgId = msg.id || `${msg.sender_id}_${msg.created_timestamp}`;
        return !previousRenderedIds.has(msgId);
    });
    
    if (newMessages.length > 0) {
        const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
        const messageInput = document.getElementById('messageInput');
        const isUserTyping = messageInput && document.activeElement === messageInput;
        
        // Only announce if user is not actively typing (to avoid interrupting)
        if (statusAnnouncements && !isUserTyping) {
            const currentUserId = parseInt(wheelfy.userId || '0');
            // Announce the most recent new message
            const latestNewMessage = newMessages[newMessages.length - 1];
            const isOwn = parseInt(latestNewMessage.sender_id || '0') === currentUserId;
            const senderName = isOwn ? '<?php _e('Ön', 'wheelfy'); ?>' : (thread && thread.other_user_name ? thread.other_user_name : '<?php _e('Másik felhasználó', 'wheelfy'); ?>');
            const messagePreview = (latestNewMessage.message_text || '').substring(0, 50);
            if (messagePreview) {
                statusAnnouncements.textContent = `${senderName}: ${messagePreview}`;
            }
        }
    }
}

// Track the last search term to prevent race conditions
let lastSearchTerm = '';
let lastSearchTimestamp = 0;

function loadConversations(searchTerm = '') {
    // If no search term provided, check the input field
    if (!searchTerm || searchTerm.trim() === '') {
        const searchInput = document.getElementById('conversationSearch');
        if (searchInput && searchInput.value.trim().length > 0) {
            searchTerm = searchInput.value.trim();
        }
    }
    
    const formData = new FormData();
    const isSearchingNow = searchTerm && searchTerm.trim() !== '';
    const currentTimestamp = Date.now();
    
    if (isSearchingNow) {
        formData.append('action', 'search_conversations');
        formData.append('search_term', searchTerm.trim());
        lastSearchTerm = searchTerm.trim();
        lastSearchTimestamp = currentTimestamp;
    } else {
        formData.append('action', 'get_conversations');
        lastSearchTerm = '';
    }
    
    formData.append('nonce', wheelfy.nonce);
    
    fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        // CRITICAL: Prevent race conditions - only render if this is the latest request
        // Check if search state has changed since this request was made
        const searchInput = document.getElementById('conversationSearch');
        const currentSearchValue = searchInput ? searchInput.value.trim() : '';
        
        // If we were searching but now the input is empty, ignore this response
        if (isSearchingNow && currentSearchValue === '') {
            console.log('Search was cleared, ignoring stale search response');
            return;
        }
        
        // If we weren't searching but now there's a search term, ignore this response
        if (!isSearchingNow && currentSearchValue.length > 0) {
            console.log('Search started, ignoring stale default conversation response');
            return;
        }
        
        // If searching, ensure the search term matches
        if (isSearchingNow && currentSearchValue !== searchTerm.trim()) {
            console.log('Search term changed, ignoring stale response');
            return;
        }
        
        if (data.success) {
            renderConversations(data.data.conversations, isSearchingNow ? searchTerm : '');
            updateMessageBadge(data.data.unread_count);
        } else {
            console.error('Failed to load conversations:', data.data);
            // Only render empty if we're not in a search state
            if (!isSearchingNow) {
                renderConversations([]);
            }
        }
    })
    .catch(error => {
        console.error('Error loading conversations:', error);
        // Only render empty if we're not in a search state
        if (!isSearchingNow) {
            renderConversations([]);
        }
    });
}

// Debounced search function
let searchTimeout = null;
function handleConversationSearch() {
    const searchInput = document.getElementById('conversationSearch');
    if (!searchInput) return;
    
    // Clear existing timeout
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    
    // Get search term
    const searchTerm = searchInput.value.trim();
    
    // Show loading state if searching (not if clearing)
    const loading = document.getElementById('conversationsLoading');
    if (searchTerm && loading) {
        loading.style.display = 'block';
    }
    
    // If search is cleared, immediately load all conversations
    if (searchTerm === '') {
        console.log('Search cleared, loading all conversations');
        loadConversations('');
        return;
    }
    
    // Debounce: wait 400ms after user stops typing
    searchTimeout = setTimeout(() => {
        console.log('Search conversations:', searchTerm);
        loadConversations(searchTerm);
    }, 400);
}

// Search conversations function (called directly from input) - kept for backward compatibility
function searchConversations(searchTerm) {
    loadConversations(searchTerm);
}

function selectConversation(threadId, otherUserId, otherUserName, otherUserAvatar) {
    currentThreadId = threadId;
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.classList.remove('active');
        item.setAttribute('aria-selected', 'false');
        if (item.getAttribute('data-thread-id') === threadId) {
            item.classList.add('active');
            item.setAttribute('aria-selected', 'true');
        }
    });
    document.getElementById('chatPanel').style.display = 'flex';
    document.getElementById('chatPlaceholder').style.display = 'none';
    document.getElementById('currentThreadId').value = threadId;
    
    // Announce conversation selection to screen readers
    const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
    if (statusAnnouncements) {
        statusAnnouncements.textContent = `<?php printf(__('Megnyitott beszélgetés vele: %s', 'wheelfy'), '${otherUserName || "Ügyfél"}'); ?>`;
    }
    
    loadThreadMessages(threadId);
    
    // Focus management: Move focus to message input after a short delay
    setTimeout(() => {
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.focus();
        }
    }, 100);
    document.getElementById('chatPartnerName').textContent = otherUserName || __('Partner', 'wheelfy');
    const avatar = document.getElementById('chatPartnerAvatar');
    const avatarInitial = otherUserName ? otherUserName.charAt(0).toUpperCase() : '?';
    
    // Update partner profile links
    const partnerProfileUrl = otherUserId > 0 ? '<?php echo home_url('/partner/'); ?>' + otherUserId + '/' : '#';
    const chatPartnerNameLink = document.getElementById('chatPartnerNameLink');
    const chatPartnerAvatarLink = document.getElementById('chatPartnerAvatarLink');
    if (chatPartnerNameLink) {
        chatPartnerNameLink.href = partnerProfileUrl;
        chatPartnerNameLink.title = `${otherUserName || __('Partner', 'wheelfy')} <?php _e('profiljának megtekintése', 'wheelfy'); ?>`;
    }
    if (chatPartnerAvatarLink) {
        chatPartnerAvatarLink.href = partnerProfileUrl;
        chatPartnerAvatarLink.title = `<?php printf(__('%s profiljának megtekintése', 'wheelfy'), '${otherUserName || "Partner"}'); ?>`;
    }
    
    // Update chat header avatar with image if available
    if (otherUserAvatar) {
        avatar.innerHTML = `<img src="${otherUserAvatar}" alt="${otherUserName || __('Felhasználó', 'wheelfy')}" onerror="this.parentElement.textContent='${avatarInitial}'; this.parentElement.classList.remove('chat-partner-avatar-image');">`;
        avatar.classList.add('chat-partner-avatar-image');
    } else {
        avatar.textContent = avatarInitial;
        avatar.classList.remove('chat-partner-avatar-image');
    }
    
    loadThreadMessages(threadId);
    
    // Focus on message input after a short delay
    setTimeout(function() {
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.focus();
        }
    }, 300);
}

/**
 * Find or create a conversation with a partner
 * This function will check existing conversations first, then create a new thread if needed
 */
function findOrCreateConversation(partnerId, partnerName, partnerAvatar) {
    // First, reload conversations to get the latest list
    if (typeof loadConversations === 'function') {
        loadConversations();
    }
    
    // Wait a bit for conversations to load, then check if thread exists
    setTimeout(function() {
        // Make an AJAX call to get or create the thread
        const formData = new FormData();
        formData.append('action', 'get_or_create_thread');
        formData.append('nonce', wheelfy.nonce);
        formData.append('other_user_id', partnerId);
        
        fetch(wheelfy.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.thread_id) {
                const threadId = data.data.thread_id;
                const threadPartnerName = data.data.other_user_name || partnerName;
                const threadPartnerAvatar = data.data.other_user_avatar || partnerAvatar;
                
                // Select the conversation
                if (typeof selectConversation === 'function') {
                    selectConversation(threadId, partnerId, threadPartnerName, threadPartnerAvatar);
                }
                
                // Reload conversations to update the list
                if (typeof loadConversations === 'function') {
                    setTimeout(function() {
                        loadConversations();
                    }, 500);
                }
            } else {
                console.error('Failed to get or create thread:', data.data);
                alert('Failed to start chat. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error getting or creating thread:', error);
            alert('An error occurred. Please try again.');
        });
    }, 800);
}

function loadThreadMessages(threadId, retryCount = 0) {
    const container = document.getElementById('chatMessages');
    const loading = document.getElementById('messagesLoading');
    if (loading) loading.style.display = 'block';
    
    // Validate threadId
    if (!threadId || threadId.trim() === '') {
        if (loading) loading.style.display = 'none';
        container.innerHTML = '<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">⚠️</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Érvénytelen beszélgetés', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Kérjük, válasszon egy érvényes beszélgetést.', 'wheelfy'); ?></p></div>';
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'get_thread_messages');
    formData.append('nonce', wheelfy.nonce);
    formData.append('thread_id', threadId.trim());
    
    fetch(wheelfy.ajaxUrl, { 
        method: 'POST', 
        body: formData,
        credentials: 'same-origin'
    })
    .then(response => {
        // Check if response is ok
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Invalid response format');
        }
        return response.json();
    })
    .then(data => {
        if (loading) loading.style.display = 'none';
        
        if (data.success) {
            renderMessages(data.data.messages, data.data.thread);
            var thread = data.data.thread || {};
            var isReadOnly = !!thread.is_read_only;
            var readOnlyEl = document.getElementById('chatReadOnlyNotice');
            var msgInput = document.getElementById('messageInput');
            var sendBtnEl = document.getElementById('sendBtn');
            var attachBtn = document.getElementById('attachmentBtn');
            if (readOnlyEl) readOnlyEl.style.display = isReadOnly ? 'block' : 'none';
            if (msgInput) { msgInput.disabled = isReadOnly; msgInput.placeholder = isReadOnly ? '<?php echo esc_js(__('This conversation is read-only.', 'wheelfy')); ?>' : '<?php echo esc_js(__('Írja meg üzenetét...', 'wheelfy')); ?>'; }
            if (sendBtnEl) sendBtnEl.disabled = isReadOnly;
            if (attachBtn) attachBtn.style.display = isReadOnly ? 'none' : '';
            if (data.data.thread && data.data.thread.other_user_avatar) {
                const avatar = document.getElementById('chatPartnerAvatar');
                const otherUserName = document.getElementById('chatPartnerName').textContent;
                const avatarInitial = otherUserName ? otherUserName.charAt(0).toUpperCase() : '?';
                avatar.innerHTML = `<img src="${data.data.thread.other_user_avatar}" alt="${otherUserName || 'User'}" onerror="this.parentElement.textContent='${avatarInitial}'; this.parentElement.classList.remove('chat-partner-avatar-image');">`;
                avatar.classList.add('chat-partner-avatar-image');
            }
        } else {
            console.error('Failed to load messages:', data.data);
            const errorMessage = data.data && data.data.message ? data.data.message : 'Failed to load messages.';
            
            // Retry logic for certain errors
            if (retryCount < 2 && (errorMessage.includes('Security check failed') || errorMessage.includes('Thread not found'))) {
                console.log(`Retrying message load (attempt ${retryCount + 1})...`);
                setTimeout(() => {
                    loadThreadMessages(threadId, retryCount + 1);
                }, 1000);
                return;
            }
            
            container.innerHTML = `<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">⚠️</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Üzenetek betöltése sikertelen', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;">${errorMessage}</p><button onclick="loadThreadMessages('${threadId}')" style="margin-top: 1rem; padding: 0.5rem 1rem; background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem;"><?php _e('Újra', 'wheelfy'); ?></button></div>`;
        }
    })
    .catch(error => {
        if (loading) loading.style.display = 'none';
        console.error('Error loading messages:', error);
        
        // Retry logic for network errors
        if (retryCount < 2) {
            console.log(`Retrying message load due to network error (attempt ${retryCount + 1})...`);
            setTimeout(() => {
                loadThreadMessages(threadId, retryCount + 1);
            }, 1000);
            return;
        }
        
        container.innerHTML = `<div class="empty-state" style="text-align: center; padding: 3rem 2rem; color: hsl(var(--muted-foreground));"><div style="font-size: 3rem; margin-bottom: 1rem;">⚠️</div><h3 style="margin: 0 0 0.5rem; font-size: 1.125rem; font-weight: 600; color: hsl(var(--foreground));"><?php _e('Kapcsolati hiba', 'wheelfy'); ?></h3><p style="margin: 0; font-size: 0.9375rem;"><?php _e('Üzenetek betöltése nem sikerült. Kérjük, ellenőrizze a kapcsolatot és próbálja újra.', 'wheelfy'); ?></p><button onclick="loadThreadMessages('${threadId}')" style="margin-top: 1rem; padding: 0.5rem 1rem; background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem;"><?php _e('Újra', 'wheelfy'); ?></button></div>`;
    });
}

function sendMessage(e) {
    e.preventDefault();
    if (typeof wheelfy === 'undefined' || !wheelfy.ajaxUrl) {
        alert('<?php echo esc_js(__('Page configuration error. Please refresh the page and try again.', 'wheelfy')); ?>');
        return;
    }
    const threadId = document.getElementById('currentThreadId').value;
    const messageInput = document.getElementById('messageInput');
    const messageText = messageInput.value.trim();
    const statusAnnouncements = document.getElementById('chatStatusAnnouncements');
    
    if (!threadId) {
        const errorMsg = '<?php _e('Kérjük, először válasszon egy beszélgetést.', 'wheelfy'); ?>';
        if (statusAnnouncements) {
            statusAnnouncements.textContent = errorMsg;
        }
        alert(errorMsg);
        return;
    }
    if (!messageText && attachmentIds.length === 0) return;
    
    // Frontend validation: Check for contact information
    if (messageText && typeof WheelfyChatSecurity !== 'undefined') {
        const validation = WheelfyChatSecurity.containsContactInfo(messageText);
        if (validation.hasContact) {
            const errorMsg = validation.message || '<?php echo esc_js(__('Sharing contact information is not allowed.', 'wheelfy')); ?>';
            if (statusAnnouncements) {
                statusAnnouncements.textContent = errorMsg;
            }
            alert(errorMsg);
            return;
        }
    }
    
    const sendBtn = document.getElementById('sendBtn');
    sendBtn.disabled = true;
    sendBtn.setAttribute('aria-busy', 'true');
    
    const formData = new FormData();
    formData.append('action', 'send_message');
    formData.append('nonce', wheelfy.nonce);
    formData.append('thread_id', threadId);
    formData.append('message_text', messageText);
    if (replyingToMessageId) {
        formData.append('parent_message_id', replyingToMessageId);
    }
    if (attachmentIds.length > 0) {
        attachmentIds.forEach(id => formData.append('attachment_ids[]', id));
    }
    
    fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin' })
    .then(function(response) {
        var contentType = response.headers.get('content-type');
        if (!contentType || contentType.indexOf('application/json') === -1) {
            return response.text().then(function(text) {
                console.error('Send message: non-JSON response', text ? text.substring(0, 200) : response.status);
                throw new Error('Server returned an invalid response. Please refresh and try again.');
            });
        }
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            messageInput.value = '';
            messageInput.style.height = 'auto';
            attachmentIds = [];
            document.getElementById('composerAttachments').style.display = 'none';
            document.getElementById('composerAttachments').innerHTML = '';
            
            // Clear reply preview
            cancelReply();
            
            // Announce success to screen readers
            if (statusAnnouncements) {
                statusAnnouncements.textContent = '<?php _e('Üzenet sikeresen elküldve.', 'wheelfy'); ?>';
            }
            
            // Keep focus on input after sending
            messageInput.focus();
            
            loadThreadMessages(threadId);
            loadConversations();
        } else {
            var errorMsg = (data.data && data.data.message) ? data.data.message : 'Failed to send message.';
            if (statusAnnouncements) statusAnnouncements.textContent = 'Error: ' + errorMsg;
            showChatToast(errorMsg);
        }
        sendBtn.disabled = false;
        sendBtn.removeAttribute('aria-busy');
    })
    .catch(function(error) {
        console.error('Error sending message:', error);
        var errorMsg = error && error.message ? error.message : 'An error occurred. Please try again.';
        if (statusAnnouncements) statusAnnouncements.textContent = 'Error: ' + errorMsg;
        showChatToast(errorMsg);
        sendBtn.disabled = false;
        sendBtn.removeAttribute('aria-busy');
    });
}

function showChatToast(message) {
    var toast = document.getElementById('chatToast');
    if (!toast) return;
    toast.textContent = message;
    toast.style.display = 'block';
    clearTimeout(toast._hideTimer);
    toast._hideTimer = setTimeout(function() { toast.style.display = 'none'; }, 4500);
}

function uploadAttachment(file) {
    const formData = new FormData();
    formData.append('action', 'upload_attachment');
    formData.append('nonce', wheelfy.nonce);
    formData.append('attachment', file);
    return fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            attachmentIds.push(data.data.attachment_id);
            displayAttachmentPreview(data.data);
            return data.data;
        } else {
            throw new Error(data.data.message || 'Upload failed');
        }
    });
}

function displayAttachmentPreview(attachment) {
    const container = document.getElementById('composerAttachments');
    container.style.display = 'flex';
    const preview = document.createElement('div');
    preview.className = 'attachment-preview';
    if (attachment.attachment_url && attachment.attachment_url.match(/\.(jpg|jpeg|png|webp)$/i)) {
        preview.innerHTML = `<img src="${attachment.attachment_url}" alt="${attachment.attachment_name}" style="width: 48px; height: 48px; object-fit: cover; border-radius: 0.25rem;"><span>${attachment.attachment_name}</span><button type="button" class="remove-attachment" data-attachment-id="${attachment.attachment_id}">×</button>`;
    } else {
        preview.innerHTML = `<span>📎 ${attachment.attachment_name}</span><button type="button" class="remove-attachment" data-attachment-id="${attachment.attachment_id}">×</button>`;
    }
    container.appendChild(preview);
    preview.querySelector('.remove-attachment').addEventListener('click', function() {
        const attId = parseInt(this.getAttribute('data-attachment-id'));
        attachmentIds = attachmentIds.filter(id => id !== attId);
        preview.remove();
        if (attachmentIds.length === 0) container.style.display = 'none';
    });
}

function updateMessageBadge(count) {
    const badge = document.getElementById('messagesBadgeCount');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-flex';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Global badge polling - runs regardless of which section is active
let badgePollInterval = null;

function fetchUnreadMessageCount() {
    const formData = new FormData();
    formData.append('action', 'get_conversations');
    formData.append('nonce', wheelfy.nonce);
    
    fetch(wheelfy.ajaxUrl, { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success && typeof data.data.unread_count !== 'undefined') {
            updateMessageBadge(data.data.unread_count);
        }
    })
    .catch(error => {
        console.error('Error fetching unread count:', error);
    });
}

function startGlobalBadgePolling() {
    // Fetch immediately on start
    fetchUnreadMessageCount();
    
    // Then poll every 15 seconds for badge updates (lightweight check)
    if (badgePollInterval) {
        clearInterval(badgePollInterval);
    }
    badgePollInterval = setInterval(() => {
        // Only poll for badge if NOT in messages section (messages section has its own polling)
        const messagesSection = document.getElementById('messagesSection');
        if (!messagesSection || !messagesSection.classList.contains('active')) {
            fetchUnreadMessageCount();
        }
    }, 15000); // Every 15 seconds
}

// Start global badge polling on page load
document.addEventListener('DOMContentLoaded', function() {
    // Small delay to ensure page is ready
    setTimeout(startGlobalBadgePolling, 1000);
});

let isPollingActive = false;

// Search state management
function isSearching() {
    const searchInput = document.getElementById('conversationSearch');
    if (!searchInput) return false;
    return searchInput.value.trim().length > 0;
}

function getCurrentSearchTerm() {
    const searchInput = document.getElementById('conversationSearch');
    if (!searchInput) return '';
    return searchInput.value.trim();
}

function startMessagePolling() {
    // Stop any existing polling first
    stopMessagePolling();
    
    if (isPollingActive) return;
    isPollingActive = true;
    
    // Start polling every 5 seconds for real-time updates
    messagePollInterval = setInterval(() => {
        if (!isPollingActive) return;
        
        // Use requestAnimationFrame for smoother updates
        requestAnimationFrame(() => {
            // CRITICAL: Check if user is searching before reloading conversations
            // If searching, use the current search term; otherwise load all conversations
            if (typeof loadConversations === 'function') {
                const currentSearchTerm = getCurrentSearchTerm();
                loadConversations(currentSearchTerm);
            }
            if (currentThreadId && typeof loadThreadMessages === 'function') {
                loadThreadMessages(currentThreadId);
            }
        });
    }, 5000);
}

function stopMessagePolling() {
    isPollingActive = false;
    if (messagePollInterval) {
        clearInterval(messagePollInterval);
        messagePollInterval = null;
    }
}

// Initialize messaging functionality
function initMessaging() {
    // Load conversations if messaging section is active
    const messagesSection = document.getElementById('messagesSection');
    if (messagesSection && messagesSection.classList.contains('active')) {
        if (typeof loadConversations === 'function') {
            // Check if there's an active search before loading
            const searchInput = document.getElementById('conversationSearch');
            const searchTerm = searchInput && searchInput.value.trim() ? searchInput.value.trim() : '';
            loadConversations(searchTerm);
        }
        if (typeof startMessagePolling === 'function') {
            startMessagePolling();
        }
    }
    
    // Set up conversation search
    const searchInput = document.getElementById('conversationSearch');
    if (searchInput) {
        // Real-time search with debouncing
        searchInput.addEventListener('input', handleConversationSearch);
        
        // Clear search on Escape key
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                loadConversations('');
            }
            // Enter key opens first result (if any)
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstConversation = document.querySelector('.conversation-item');
                if (firstConversation) {
                    const threadId = firstConversation.getAttribute('data-thread-id');
                    const otherUserId = firstConversation.getAttribute('data-other-user-id');
                    const otherUserName = firstConversation.querySelector('.conversation-name')?.textContent || '';
                    const otherUserAvatar = firstConversation.querySelector('.conversation-avatar-image img')?.src || '';
                    if (threadId) {
                        selectConversation(threadId, otherUserId, otherUserName, otherUserAvatar);
                    }
                }
            }
        });
        
        // Clear button functionality (optional - can be added as a visual clear button)
        searchInput.addEventListener('focus', function() {
            this.setAttribute('aria-label', '<?php _e('Keressen beszélgetéseket név vagy e-mail alapján', 'wheelfy'); ?>');
        });
    }
    
    // Set up message form
    const messageForm = document.getElementById('messageForm');
    if (messageForm && typeof sendMessage === 'function') {
        messageForm.addEventListener('submit', sendMessage);
        
        // Keyboard accessibility: ENTER to send, SHIFT+ENTER for newline
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('keydown', function(e) {
                // ENTER without SHIFT = send message
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage(e);
                }
                // ESC = cancel reply
                if (e.key === 'Escape' && replyingToMessageId) {
                    cancelReply();
                }
                // SHIFT+ENTER = new line (default behavior, allow it)
            });
            
            // Auto-resize textarea
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });
        }
    }
    
    // Set up cancel reply button
    const cancelReplyBtn = document.getElementById('cancelReplyBtn');
    if (cancelReplyBtn && typeof cancelReply === 'function') {
        cancelReplyBtn.addEventListener('click', cancelReply);
        cancelReplyBtn.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                cancelReply();
            }
        });
    }
    
    // Set up attachment button
    const attachmentBtn = document.getElementById('attachmentBtn');
    const fileInput = document.getElementById('fileInput');
    if (attachmentBtn && fileInput && typeof uploadAttachment === 'function') {
        attachmentBtn.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', function() {
            Array.from(this.files).forEach(file => {
                uploadAttachment(file).catch(error => alert('<?php _e('Nem sikerült feltölteni a fájlt:', 'wheelfy'); ?> ' + error.message));
            });
            this.value = '';
        });
    }
    
    // Set up message input auto-resize and real-time validation
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        // Create error message container for chat
        let chatErrorContainer = document.getElementById('chatSecurityError');
        if (!chatErrorContainer) {
            chatErrorContainer = document.createElement('div');
            chatErrorContainer.id = 'chatSecurityError';
            chatErrorContainer.style.cssText = 'display:none;color:#ef4444;background:rgba(239,68,68,0.1);padding:0.5rem 1rem;border-radius:0.5rem;font-size:0.875rem;margin-bottom:0.5rem;';
            const chatInputContainer = document.querySelector('.chat-input-container, .chat-composer');
            if (chatInputContainer) {
                chatInputContainer.insertBefore(chatErrorContainer, chatInputContainer.firstChild);
            }
        }
        
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            const sendBtn = document.getElementById('sendBtn');
            
            // Real-time contact info validation
            if (typeof WheelfyChatSecurity !== 'undefined' && this.value.trim()) {
                const validation = WheelfyChatSecurity.containsContactInfo(this.value.trim());
                if (validation.hasContact) {
                    chatErrorContainer.textContent = validation.message;
                    chatErrorContainer.style.display = 'block';
                    if (sendBtn) {
                        sendBtn.disabled = true;
                        sendBtn.classList.add('chat-blocked');
                    }
                    return;
                } else {
                    chatErrorContainer.style.display = 'none';
                    if (sendBtn) sendBtn.classList.remove('chat-blocked');
                }
            } else {
                chatErrorContainer.style.display = 'none';
            }
            
            if (sendBtn) sendBtn.disabled = !this.value.trim() && attachmentIds.length === 0;
        });
    }
    
    // Handle page visibility changes
    document.addEventListener('visibilitychange', function() {
        const messagesSection = document.getElementById('messagesSection');
        if (messagesSection && messagesSection.classList.contains('active')) {
            if (document.hidden) {
                if (typeof stopMessagePolling === 'function') {
                    stopMessagePolling();
                }
            } else {
                if (typeof startMessagePolling === 'function') {
                    startMessagePolling();
                }
            }
        }
        
        const requestsSection = document.getElementById('requestsSection');
        if (requestsSection && requestsSection.classList.contains('active')) {
            if (document.hidden) {
                if (typeof stopRequestPolling === 'function') {
                    stopRequestPolling();
                }
            } else {
                if (typeof startRequestPolling === 'function') {
                    startRequestPolling();
                }
            }
        }
    });
}

// ============================================================================
// REQUESTS SYSTEM - Dynamic Loading and Polling
// ============================================================================

let requestPollInterval = null;
let isRequestPollingActive = false;

// Pagination state (mirrors partner dashboard behavior)
let customerRequestsOffset = 0;
let customerRequestsLimit = 8;
let customerRequestsTotal = 0;
let currentCustomerRequestFilter = 'all';

function getLoadedCustomerRequestsCount() {
    const requestsList = document.getElementById('customerRequestsList');
    if (!requestsList) return 0;
    return requestsList.querySelectorAll('.customer-request-card').length;
}

function updateCustomerLoadMoreButton() {
    const btn = document.getElementById('loadMoreCustomerRequests');
    const wrap = document.getElementById('customerRequestsLoadMoreWrap');
    if (!btn) return;

    const loadedCount = getLoadedCustomerRequestsCount();
    const requestsList = document.getElementById('customerRequestsList');
    const totalFromDataset = requestsList ? parseInt(requestsList.getAttribute('data-total-count') || '0', 10) : 0;
    const total = customerRequestsTotal || totalFromDataset || loadedCount;
    const remaining = Math.max(0, total - loadedCount);

    if (remaining <= 0) {
        if (wrap) wrap.style.display = 'none';
        btn.style.display = 'none';
        return;
    }

    if (wrap) wrap.style.display = 'flex';
    btn.style.display = 'inline-flex';
    btn.disabled = false;
    btn.textContent = `${btn.getAttribute('data-original-text') || '<?php _e('Továbbiak betöltése', 'wheelfy'); ?>'} (${remaining} <?php _e('maradt', 'wheelfy'); ?>)`;
}

function loadCustomerRequests(statusFilter = currentCustomerRequestFilter, append = false, refresh = false) {
    const requestsList = document.getElementById('customerRequestsList');
    if (!requestsList) return;
    
    // Store existing content as fallback
    const existingContent = requestsList.innerHTML;
    const hasExistingContent = existingContent.trim().length > 0 && 
                               !existingContent.includes('empty-state') && 
                               !existingContent.includes('No Requests Yet');
    
    // SILENT UPDATE: Don't show any loading indicators
    // Just update in the background without disrupting the user experience
    // Only show loading if there's truly no content (completely empty)
    let showLoading = false;
    if (!append && (!hasExistingContent || existingContent.trim() === '')) {
        showLoading = true;
        requestsList.innerHTML = `
            <div class="empty-state" id="requestsLoadingState">
                <div class="empty-state-icon" style="animation: spin 1s linear infinite;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title"><?php _e('Kérések betöltése...', 'wheelfy'); ?></h3>
                <p class="empty-state-text"><?php _e('Kérjük, várjon, amíg lekérjük a kéréseit.', 'wheelfy'); ?></p>
            </div>
        `;
        
        // Add spin animation if not exists
        if (!document.getElementById('requestLoadingStyle')) {
            const style = document.createElement('style');
            style.id = 'requestLoadingStyle';
            style.textContent = '@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
            document.head.appendChild(style);
        }
    }

    const currentLoadedCount = getLoadedCustomerRequestsCount();
    const effectiveLimit = refresh ? Math.max(customerRequestsLimit, currentLoadedCount || 0) : customerRequestsLimit;
    const effectiveOffset = append ? currentLoadedCount : 0;
    
    // Silent background update - no loading indicators shown
    fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'get_customer_requests',
            nonce: '<?php echo wp_create_nonce("get_customer_requests"); ?>',
            status: statusFilter || 'all',
            limit: String(effectiveLimit),
            offset: String(effectiveOffset)
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        // Remove loading indicator only if we showed one
        if (showLoading) {
            const loadingState = document.getElementById('requestsLoadingState');
            if (loadingState) {
                loadingState.remove();
            }
        }
        
        if (data.success && data.data && data.data.requests) {
            const page = Array.isArray(data.data.requests) ? data.data.requests : [];

            customerRequestsTotal = data.data.total_count ?? customerRequestsTotal ?? page.length;
            // keep dataset in sync (used for Load More + badge)
            requestsList.setAttribute('data-total-count', String(customerRequestsTotal));

            if (append) {
                renderCustomerRequests(page, true);
            } else {
                renderCustomerRequests(page, false);
            }

            customerRequestsOffset = getLoadedCustomerRequestsCount();
            // Badge must use same count as the list (total_count), not total_all
            updateRequestsBadge(customerRequestsTotal);
            updateCustomerLoadMoreButton();
        } else {
            // If we had existing content and AJAX failed, keep it (silent fail)
            if (hasExistingContent && existingContent) {
                // Don't restore - keep current content visible
                // Only log to console for debugging
                console.warn('Failed to refresh requests, keeping existing content:', data.data?.message || 'Unknown error');
                updateCustomerLoadMoreButton();
            } else if (showLoading) {
                // Only show error if we showed loading
                requestsList.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 12h6m-3-3v6m-9 1V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            </svg>
                        </div>
                        <h3 class="empty-state-title"><?php _e('Még nincsenek kérések', 'wheelfy'); ?></h3>
                        <p class="empty-state-text"><?php _e('Még nem küldött be semmilyen szervizkérést.', 'wheelfy'); ?></p>
                    </div>
                `;
                updateCustomerLoadMoreButton();
            }
        }
    })
    .catch(error => {
        // Remove loading indicator only if we showed one
        if (showLoading) {
            const loadingState = document.getElementById('requestsLoadingState');
            if (loadingState) {
                loadingState.remove();
            }
        }
        
        // Silent error handling - preserve existing content
        if (hasExistingContent && existingContent) {
            // Keep existing content visible, don't show error
            console.warn('Error loading requests, keeping existing content:', error);
            updateCustomerLoadMoreButton();
        } else if (showLoading) {
            // Only show error if we showed loading
            requestsList.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <h3 class="empty-state-title"><?php _e('A kérések betöltése sikertelen', 'wheelfy'); ?></h3>
                    <p class="empty-state-text"><?php _e('Kérjük, frissítse az oldalt, vagy próbálja újra később.', 'wheelfy'); ?></p>
                </div>
            `;
            updateCustomerLoadMoreButton();
        }
    });
}

function renderCustomerRequests(requests, append = false) {
    const requestsList = document.getElementById('customerRequestsList');
    if (!requestsList) return;
    
    if ((!requests || requests.length === 0) && !append) {
        requestsList.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 12h6m-3-3v6m-9 1V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    </svg>
                </div>
                <h3 class="empty-state-title"><?php _e('Még nincsenek kérések', 'wheelfy'); ?></h3>
                <p class="empty-state-text"><?php _e('Még nem küldött be semmilyen szervizkérést.', 'wheelfy'); ?></p>
            </div>
        `;
        updateCustomerLoadMoreButton();
        return;
    }
    
    if (!append) {
        requestsList.innerHTML = '';
    } else if (!requests || requests.length === 0) {
        updateCustomerLoadMoreButton();
        return;
    }
    
    requests.forEach(request => {
        const status = request.status || 'pending';
        let statusText = status.charAt(0).toUpperCase() + status.slice(1).replace('-', ' ').replace('_', ' ');
        let statusBadgeClass = 'badge badge-not-accepted';
        
        // Get offer details for waiting_customer_approval status
        const offerPrice = request.offer_price || (request.form_data && request.form_data.offer_price) || 0;
        const offerNote = request.offer_note || (request.form_data && request.form_data.offer_note) || '';
        const partnerId = request.partner_id || 0;

        // Check if this is a Sell Car request
        const requestType = request.request_type || '';
        const requestDetails = request.request_details || '';
        const isSellCar = requestType.toLowerCase() === 'sell_car' || 
                          requestType.toLowerCase().includes('sell car') ||
                          requestDetails.toLowerCase().includes('Sell Car Request');
        
        // Map status to badge classes
        if (status === 'waiting_customer_approval') {
            statusBadgeClass = 'badge badge-offer-pending';
            statusText = '<?php _e('Ajánlat:', 'wheelfy'); ?> Ft ' + (parseFloat(offerPrice) || 0).toLocaleString();
        } else if (isSellCar && (status === 'bid_submitted' || status === 'negotiating')) {
            statusBadgeClass = 'badge badge-bid';
            statusText = '<?php _e('Licit:', 'wheelfy'); ?> Ft ' + (parseFloat(offerPrice) || 0).toLocaleString();
        } else if (isSellCar && status === 'final_price_sent') {
            const finalPrice = request.final_sale_price || 0;
            statusBadgeClass = 'badge badge-final-price';
            statusText = '<?php _e('Ár elküldve:', 'wheelfy'); ?> Ft ' + (parseFloat(finalPrice) || 0).toLocaleString();
        } else if (isSellCar && status === 'dealer_confirmed') {
            statusBadgeClass = 'badge badge-confirmed';
            statusText = '<?php _e('Kereskedő elfogadta!', 'wheelfy'); ?>';
        } else if (isSellCar && status === 'not_selected') {
            statusBadgeClass = 'badge badge-not-selected';
            statusText = '<?php _e('Nincs kiválasztva', 'wheelfy'); ?>';
        } else if (status === 'accepted') {
            statusBadgeClass = 'badge badge-accepted';
            statusText = isSellCar ? '<?php _e('Kereskedő érdeklődik', 'wheelfy'); ?>' : '<?php _e('Elfogadva', 'wheelfy'); ?>';
        } else if (status === 'in_progress' || status === 'in-progress') {
            statusBadgeClass = 'badge request-status-badge status-in-progress';
            statusText = '<?php _e('Folyamatban', 'wheelfy'); ?>';
        } else if (status === 'pending_completion') {
            statusBadgeClass = 'badge badge-pending-confirmation';
            statusText = '<?php _e('Megerősítésre vár', 'wheelfy'); ?>';
        } else if (status === 'complete' || status === 'completed') {
            statusBadgeClass = 'badge request-status-badge status-completed';
            statusText = '<?php _e('Befejezve', 'wheelfy'); ?>';
        } else if (status === 'cancelled') {
            statusBadgeClass = 'badge badge-cancelled';
            statusText = '<?php _e('Törölve', 'wheelfy'); ?>';
        }
        
        // Get partner logo
        const partnerLogo = request.partner_logo || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(request.partner_name || __('Partner', 'wheelfy')) + '&size=64&background=random';
        
        // Extract city from location
        let city = request.partner_location || __('Helyszín nincs megadva', 'wheelfy');
        if (city.includes(',')) {
            city = city.split(',')[0].trim();
        }
        
        // Format date (use last activity if available so updated requests make sense)
        const activityDateValue = request.updated_at || request.request_date;
        const requestDate = new Date(activityDateValue);
        const formattedDate = requestDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
        
        const requestCard = document.createElement('div');
        requestCard.className = 'request-card customer-request-card';
        requestCard.setAttribute('data-request-id', request.id);
        requestCard.setAttribute('data-status', status);
        requestCard.setAttribute('data-request-details', request.request_details || 'Service Request');
        requestCard.setAttribute('data-request-date', activityDateValue || request.request_date || '');
        requestCard.setAttribute('data-rendered-by', 'js');
        
        // Generate partner profile link
        const partnerProfileUrl = partnerId > 0 ? '<?php echo home_url('/partner/'); ?>' + partnerId + '/' : '#';
        const partnerNameHtml = partnerId > 0 
            ? `<a href="${partnerProfileUrl}" class="partner-profile-link" title="${request.partner_name || __('Partner', 'wheelfy')} <?php _e('profiljának megtekintése', 'wheelfy'); ?>" onclick="event.stopPropagation();">${request.partner_name || __('Nincs kijelölve', 'wheelfy')}</a>`
            : `<span>${request.partner_name || __('Nincs kijelölve', 'wheelfy')}</span>`;

        // Keep partner data in-sync for modal helpers that read from DOM attributes
        try {
            const partnerData = {
                id: partnerId,
                name: request.partner_name || __('Nincs kijelölve', 'wheelfy'),
                logo: partnerLogo,
                tier: request.partner_tier || '',
                rating: (request.partner_rating !== undefined && request.partner_rating !== null && request.partner_rating !== '') ? parseFloat(request.partner_rating).toFixed(1) : '0.0',
                location: request.partner_location || __('Helyszín nincs megadva', 'wheelfy'),
                price: request.partner_price || __('Nincs beállítva', 'wheelfy'),
                email: request.partner_email || '',
                phone: request.partner_phone || '',
                status: status,
                partner_type: request.partner_type || ''
            };
            requestCard.setAttribute('data-partner-data', JSON.stringify(partnerData));
        } catch (e) {
            // ignore
        }
        
        // Build action buttons based on status
        let actionsHtml = '';
        if (status === 'pending') {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; align-items: center; gap: 0.75rem;">
                    <span class="${statusBadgeClass}" data-request-id="${request.id}">${statusText}</span>
                    <button type="button" class="btn-cancel-request" data-request-id="${request.id}" title="<?php _e('Kérés törlése', 'wheelfy'); ?>"
                        style="background: hsl(var(--destructive)); color: hsl(var(--destructive-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        <?php _e('Mégse', 'wheelfy'); ?>
                    </button>
                </div>`;
        } else if (status === 'waiting_customer_approval') {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                    <span class="${statusBadgeClass}" data-request-id="${request.id}" style="background: hsl(280 70% 50% / 0.1); color: hsl(280 70% 50%); border: 1px solid hsl(280 70% 50% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">${statusText}</span>
                    <button type="button" class="btn-approve-offer" data-request-id="${request.id}" data-partner-id="${partnerId}" data-offer-price="${offerPrice}" title="<?php _e('Ajánlat elfogadása', 'wheelfy'); ?>"
                        style="background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php _e('Ajánlat elfogadása', 'wheelfy'); ?>
                    </button>
                </div>`;
        } else if (isSellCar && (status === 'bid_submitted' || status === 'negotiating')) {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                    <span class="badge badge-bid" style="background: hsl(var(--primary) / 0.1); color: hsl(var(--primary)); border: 1px solid hsl(var(--primary) / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 700;">
                        ${statusText}
                    </span>
                    <button type="button" class="btn-select-dealer" data-request-id="${request.id}" data-partner-id="${partnerId}" data-partner-name="${request.partner_name}" data-offer-price="${offerPrice}" title="<?php _e('Kereskedő kiválasztása és ár megerősítése', 'wheelfy'); ?>"
                        style="background: hsl(var(--primary)); color: hsl(var(--primary-foreground)); border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 600; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php _e('Kereskedő kiválasztása', 'wheelfy'); ?>
                    </button>
                </div>`;
        } else if (isSellCar && status === 'final_price_sent') {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                    <span class="badge badge-final-price" style="background: hsl(var(--primary) / 0.1); color: hsl(var(--primary)); border: 1px solid hsl(var(--primary) / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">
                        ${statusText}
                    </span>
                    <span style="font-size: 0.75rem; color: hsl(var(--muted-foreground)); font-style: italic;"><?php _e('Várakozás a kereskedő elfogadására...', 'wheelfy'); ?></span>
                </div>`;
        } else if (isSellCar && status === 'not_selected') {
            actionsHtml = `<span class="badge badge-not-selected" style="background: hsl(var(--muted) / 0.5); color: hsl(var(--muted-foreground)); border: 1px solid hsl(var(--border)); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem;"><?php _e('Nincs kiválasztva', 'wheelfy'); ?></span>`;
        } else if (isSellCar && status === 'dealer_confirmed') {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                    <span class="badge badge-confirmed" style="background: hsl(142 76% 36% / 0.2); color: hsl(142 76% 36%); border: 1px solid hsl(142 76% 36% / 0.4); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 700;"><?php _e('Kereskedő elfogadta!', 'wheelfy'); ?></span>
                    <span style="font-size: 0.75rem; color: hsl(var(--muted-foreground));"><?php _e('Folyamat befejezése...', 'wheelfy'); ?></span>
                </div>`;
        } else if (status === 'accepted') {
            if (isSellCar) {
                actionsHtml = `
                    <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                        <span class="badge badge-accepted" data-request-id="${request.id}" style="background: hsl(142 76% 36% / 0.1); color: hsl(142 76% 36%); border: 1px solid hsl(142 76% 36% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;"><?php _e('Kereskedő érdeklődik', 'wheelfy'); ?></span>
                        <button type="button" class="btn-confirm-sale" data-request-id="${request.id}" data-partner-id="${partnerId}" title="<?php _e('Eladás megerősítése', 'wheelfy'); ?>"
                            style="background: hsl(142 76% 36%); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <?php _e('Eladás megerősítése', 'wheelfy'); ?>
                        </button>
                    </div>`;
            } else {
                actionsHtml = `<span class="${statusBadgeClass}" data-request-id="${request.id}">${statusText}</span>`;
            }
        } else if (status === 'pending_completion') {
            actionsHtml = `
                <div class="request-status-actions" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
                    <span class="${statusBadgeClass}" data-request-id="${request.id}" style="background: hsl(35 100% 50% / 0.1); color: hsl(35 100% 50%); border: 1px solid hsl(35 100% 50% / 0.3); padding: 0.5rem 1rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 600;">${statusText}</span>
                    <button type="button" class="btn-confirm-completion" data-request-id="${request.id}" data-partner-id="${partnerId}" title="<?php _e('Befejezés megerősítése', 'wheelfy'); ?>"
                        style="background: hsl(142 76% 36%); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 500; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        <?php _e('Befejezés megerősítése', 'wheelfy'); ?>
                    </button>
                </div>`;
        } else {
            actionsHtml = `<span class="${statusBadgeClass}" data-request-id="${request.id}">${statusText}</span>`;
        }
        
        requestCard.innerHTML = `
            <div class="request-partner-info">
                <div class="partner-logo">
                    ${partnerId > 0 
                        ? `<a href="${partnerProfileUrl}" onclick="event.stopPropagation();" title="<?php esc_attr_e('Profil megtekintése', 'wheelfy'); ?>"><img src="${partnerLogo}" alt="${request.partner_name || __('Partner', 'wheelfy')}" loading="lazy" width="64" height="64" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(request.partner_name || 'P')}&size=64&background=random';"></a>`
                        : `<img src="${partnerLogo}" alt="${request.partner_name || __('Partner', 'wheelfy')}" loading="lazy" width="64" height="64" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(request.partner_name || 'P')}&size=64&background=random';">`
                    }
                </div>
                <div class="request-details">
                    <div class="request-partner-name">
                        <h3>${partnerNameHtml}</h3>
                        ${request.partner_tier === 'premium' ? '<span class="badge badge-premium">⭐ <?php esc_html_e('Prémium', 'wheelfy'); ?></span>' : ''}
                        ${request.partner_tier === 'exclusive' ? '<span class="badge badge-exclusive">💎 <?php esc_html_e('Exkluzív', 'wheelfy'); ?></span>' : ''}
                    </div>
                    <div class="request-meta">
                        <span class="rating" data-partner-id="${partnerId}" data-rating="${request.partner_rating !== undefined && request.partner_rating !== null ? request.partner_rating : '0.0'}" id="requestRating_${request.id}">⭐ ${request.partner_rating !== undefined && request.partner_rating !== null && request.partner_rating !== '' ? parseFloat(request.partner_rating).toFixed(1) : '0.0'}</span>
                        <span>•</span>
                        <div class="location">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>${city}</span>
                        </div>
                    </div>
                    <div class="request-info">
                        <p class="request-description">${request.request_details || 'Service Request'}</p>
                        <span class="request-date">${formattedDate}</span>
                    </div>
                </div>
            </div>
            <div class="request-actions">
                ${actionsHtml}
            </div>
        `;
        
        // Add click handler to open modal for ALL requests (pending shows simple modal, others show full modal)
        requestCard.style.cursor = 'pointer';
        requestCard.addEventListener('click', function(e) {
            // Don't open modal if clicking on the cancel button
            if (e.target.closest('.btn-cancel-request')) {
                return;
            }
            openRequestModal(request);
        });
        
        requestsList.appendChild(requestCard);
    });
    
    // Apply current filter after rendering (must match filter change handler logic)
    applyRequestFilter();
    updateCustomerLoadMoreButton();
}

// Centralized filter function - used by both filter change and after rendering
function applyRequestFilter() {
    const requestStatusFilter = document.getElementById('requestStatusFilter');
    if (!requestStatusFilter) return;
    
    const selectedStatus = requestStatusFilter.value;
    const requestCards = document.querySelectorAll('.customer-request-card');
    
    requestCards.forEach(card => {
        const cardStatus = card.getAttribute('data-status');
        let shouldShow = false;
        
        if (selectedStatus === 'all') {
            shouldShow = true;
        } else if (selectedStatus === 'in-progress') {
            // Match both "in-progress" and "in_progress"
            shouldShow = cardStatus === 'in-progress' || cardStatus === 'in_progress';
        } else if (selectedStatus === 'completed') {
            // Match both "completed" and "complete"
            shouldShow = cardStatus === 'completed' || cardStatus === 'complete';
        } else {
            // Exact match for other statuses
            shouldShow = cardStatus === selectedStatus;
        }
        
        if (shouldShow) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function updateRequestsBadge(count) {
    const badge = document.getElementById('requestsBadgeCount');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Requests pagination init + Load More handler
document.addEventListener('DOMContentLoaded', function() {
    const requestsList = document.getElementById('customerRequestsList');
    if (requestsList) {
        const initialLimit = parseInt(requestsList.getAttribute('data-initial-limit') || '0', 10);
        if (!isNaN(initialLimit) && initialLimit > 0) {
            customerRequestsLimit = initialLimit;
        }
        const totalFromDataset = parseInt(requestsList.getAttribute('data-total-count') || '0', 10);
        if (!isNaN(totalFromDataset)) {
            customerRequestsTotal = totalFromDataset;
        }
        customerRequestsOffset = getLoadedCustomerRequestsCount();
        // Use same count for sidebar Requests badge as for the list (single source of truth)
        if (typeof updateRequestsBadge === 'function') {
            updateRequestsBadge(customerRequestsTotal);
        }
    }

    const requestStatusFilter = document.getElementById('requestStatusFilter');
    if (requestStatusFilter) {
        currentCustomerRequestFilter = requestStatusFilter.value || 'all';
    }

    updateCustomerLoadMoreButton();

    const loadMoreBtn = document.getElementById('loadMoreCustomerRequests');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
            if (this.disabled) return;
            this.disabled = true;
            this.textContent = '<?php _e('Betöltés...', 'wheelfy'); ?>';
            loadCustomerRequests(currentCustomerRequestFilter, true, false);
        });
    }
});

function startRequestPolling() {
    // Prevent duplicate intervals (mirrors partner dashboard fix)
    stopRequestPolling();
    
    // Check if section is actually visible before starting
    const requestsSection = document.getElementById('requestsSection');
    if (!requestsSection || !requestsSection.classList.contains('active')) {
        return;
    }
    
    isRequestPollingActive = true;
    
    // Do an initial refresh (preserves already loaded items)
    loadCustomerRequests(currentCustomerRequestFilter, false, true);

    // Poll every 5 seconds for real-time updates (silent, no loading indicators)
    requestPollInterval = setInterval(() => {
        const requestsSection = document.getElementById('requestsSection');
        if (requestsSection && requestsSection.classList.contains('active') && !document.hidden) {
            // Silent background update - no loading indicators
            loadCustomerRequests(currentCustomerRequestFilter, false, true);
        } else {
            stopRequestPolling();
        }
    }, 5000);
}

function stopRequestPolling() {
    isRequestPollingActive = false;
    if (requestPollInterval) {
        clearInterval(requestPollInterval);
        requestPollInterval = null;
    }
}

// Request Modal Functions - Handles both pending and accepted states
function openRequestModal(request) {
    const status = request.status || 'pending';
    
    // Create a deep copy of request object to avoid modifying the original
    const requestCopy = JSON.parse(JSON.stringify(request));
    
    // Ensure partner_type is available in requestCopy - check data-partner-data attribute if not in request object
    if (!requestCopy.partner_type && requestCopy.partner_id > 0) {
        const requestCard = document.querySelector(`[data-request-id="${requestCopy.id}"]`);
        if (requestCard) {
            const partnerDataStr = requestCard.getAttribute('data-partner-data');
            if (partnerDataStr) {
                try {
                    const partnerData = JSON.parse(partnerDataStr);
                    requestCopy.partner_type = partnerData.partner_type || '';
                } catch (e) {
                    console.error('Error parsing partner data:', e);
                }
            }
        }
    }
    
    // Fetch fresh rating before opening modal (don't modify original request object)
    if (requestCopy.partner_id > 0) {
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'wheelfy_get_partner_rating',
                partner_id: requestCopy.partner_id,
                nonce: '<?php echo wp_create_nonce('wheelfy_nonce'); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.rating !== undefined) {
                // Update copy with fresh rating (not original request object)
                requestCopy.partner_rating = parseFloat(data.data.rating);
            }
            // Open modal with updated rating copy
            if (status === 'pending') {
                openPendingRequestModal(requestCopy);
            } else {
                openAcceptedRequestModal(requestCopy);
            }
        })
        .catch(error => {
            console.error('Error fetching partner rating:', error);
            // Open modal anyway with existing rating
            if (status === 'pending') {
                openPendingRequestModal(requestCopy);
            } else {
                openAcceptedRequestModal(requestCopy);
            }
        });
    } else {
        // No partner ID, open modal directly
        if (status === 'pending') {
            openPendingRequestModal(requestCopy);
        } else {
            openAcceptedRequestModal(requestCopy);
        }
    }
}

// PENDING Request Modal - Simple view with locked chat (2nd image style)
function openPendingRequestModal(request) {
    const acceptedRequestModal = document.getElementById('acceptedRequestModal');
    const acceptedRequestModalBody = document.getElementById('acceptedRequestModalBody');
    const modalPartnerName = document.getElementById('modalPartnerName');
    
    if (!acceptedRequestModal || !acceptedRequestModalBody) {
        console.error('Modal elements not found');
        return;
    }
    
    const partnerName = request.partner_name || __('Partner', 'wheelfy');
    const partnerLocation = request.partner_location || __('Helyszín nincs megadva', 'wheelfy');
    const partnerTier = request.partner_tier || '';
    // Get rating - use request rating if available and valid, otherwise show 0.0
    let partnerRating = '0.0';
    if (request.partner_rating !== undefined && request.partner_rating !== null && request.partner_rating !== '') {
        const ratingValue = parseFloat(request.partner_rating);
        if (!isNaN(ratingValue) && ratingValue >= 0) {
            partnerRating = ratingValue.toFixed(1);
        }
    }
    const partnerLogo = request.partner_logo || `https://ui-avatars.com/api/?name=${encodeURIComponent(partnerName)}&size=100&background=random`;
    // Get partner price - check both direct property and data-partner-data attribute
    let partnerPrice = request.partner_price || __('Nincs beállítva', 'wheelfy');
    // Get partner type from request data - check both direct property and data-partner-data attribute
    let partnerType = request.partner_type || '';
    // If partner_type or partner_price not in request object, try to get from data-partner-data attribute
    if ((!partnerType || partnerPrice === __('Nincs beállítva', 'wheelfy')) && request.partner_id > 0) {
        const requestCard = document.querySelector(`[data-request-id="${request.id}"]`);
        if (requestCard) {
            const partnerDataStr = requestCard.getAttribute('data-partner-data');
            if (partnerDataStr) {
                try {
                    const partnerData = JSON.parse(partnerDataStr);
                    if (!partnerType) {
                        partnerType = partnerData.partner_type || '';
                    }
                    if (partnerPrice === __('Nincs beállítva', 'wheelfy') && partnerData.price) {
                        partnerPrice = partnerData.price;
                    }
                } catch (e) {
                    console.error('Error parsing partner data:', e);
                }
            }
        }
    }
    const isCarDealership = partnerType === 'car_dealership';
    const pendingPartnerProfileUrl = request.partner_id > 0 ? '<?php echo home_url('/partner/'); ?>' + request.partner_id + '/' : '#';
    
    // Update modal title
    if (modalPartnerName) {
        modalPartnerName.textContent = 'Partner Details';
    }
    
    // Build simple modal content for PENDING status
    const modalContent = `
        <div class="pending-modal-content" style="padding: 1rem 0;">
            <!-- Partner Avatar and Name Section -->
            <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem;">
                ${request.partner_id > 0 
                    ? `<a href="${pendingPartnerProfileUrl}" class="partner-avatar-link" title="${partnerName} <?php _e('profiljának megtekintése', 'wheelfy'); ?>"><div style="width: 100px; height: 100px; border-radius: 50%; overflow: hidden; border: 3px solid hsl(var(--border)); flex-shrink: 0; transition: transform 0.2s;"><img src="${partnerLogo}" alt="${partnerName}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(partnerName)}&size=100&background=random';"></div></a>`
                    : `<div style="width: 100px; height: 100px; border-radius: 50%; overflow: hidden; border: 3px solid hsl(var(--border)); flex-shrink: 0;"><img src="${partnerLogo}" alt="${partnerName}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(partnerName)}&size=100&background=random';"></div>`
                }
                <div>
                    ${request.partner_id > 0 
                        ? `<a href="${pendingPartnerProfileUrl}" class="partner-profile-link" title="${partnerName} <?php _e('profiljának megtekintése', 'wheelfy'); ?>"><h3 style="font-size: 1.5rem; font-weight: 700; margin: 0 0 0.5rem 0;">${partnerName}</h3></a>`
                        : `<h3 style="font-size: 1.5rem; font-weight: 700; margin: 0 0 0.5rem 0; color: hsl(var(--foreground));">${partnerName}</h3>`
                    }
                    ${partnerTier === 'premium' ? '<span class="badge badge-premium" style="font-size: 0.75rem;">PREMIUM</span>' : ''}
                    ${partnerTier === 'exclusive' ? '<span class="badge badge-exclusive" style="font-size: 0.75rem;">EXCLUSIVE</span>' : ''}
                    ${request.partner_id > 0 ? `<a href="${pendingPartnerProfileUrl}" class="view-profile-btn" style="display: inline-flex; align-items: center; gap: 0.375rem; margin-left: 0.5rem; padding: 0.375rem 0.75rem; background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%)); color: hsl(var(--primary-foreground)); border-radius: 0.375rem; font-size: 0.75rem; font-weight: 600; text-decoration: none;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg><?php _e('Profil megtekintése', 'wheelfy'); ?></a>` : ''}
                </div>
            </div>
            
            <!-- Info Grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                <div>
                    <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: hsl(var(--muted-foreground)); margin-bottom: 0.25rem; letter-spacing: 0.05em;"><?php _e('Értékelés', 'wheelfy'); ?></span>
                    <span id="pendingModalRating" style="font-size: 1rem; color: hsl(var(--foreground)); display: flex; align-items: center; gap: 0.25rem;">
                        <svg width="16" height="16" viewBox="0 0 20 20" fill="hsl(var(--primary))"><path d="M10 1L12.5 7H19L14 11L16.5 17L10 13L3.5 17L6 11L1 7H7.5L10 1Z"></path></svg>
                        ${partnerRating}
                    </span>
                </div>
                ${!isCarDealership ? `
                <div>
                    <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: hsl(var(--muted-foreground)); margin-bottom: 0.25rem; letter-spacing: 0.05em;"><?php _e('Ár', 'wheelfy'); ?></span>
                    <span style="font-size: 1rem; color: hsl(var(--foreground));">${partnerPrice}</span>
                </div>
                ` : ''}
                <div>
                    <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: hsl(var(--muted-foreground)); margin-bottom: 0.25rem; letter-spacing: 0.05em;"><?php _e('Helyszín', 'wheelfy'); ?></span>
                    <span style="font-size: 1rem; color: hsl(var(--foreground));">${partnerLocation}</span>
                </div>
                <div>
                    <span style="display: block; font-size: 0.75rem; text-transform: uppercase; color: hsl(var(--muted-foreground)); margin-bottom: 0.25rem; letter-spacing: 0.05em;"><?php _e('Chat', 'wheelfy'); ?></span>
                    <span style="font-size: 0.875rem; color: hsl(var(--warning)); display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
                        <?php _e('Zárolva - Elfogadás után elérhető', 'wheelfy'); ?>
                    </span>
                </div>
            </div>
        </div>
    `;
    
    acceptedRequestModalBody.innerHTML = modalContent;
    acceptedRequestModal.classList.add('active');
    
    // Fetch fresh rating in background (silent update if different)
    if (request.partner_id > 0) {
        const initialRating = partnerRating;
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'wheelfy_get_partner_rating',
                partner_id: request.partner_id,
                nonce: '<?php echo wp_create_nonce('wheelfy_nonce'); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.rating !== undefined) {
                const freshRating = parseFloat(data.data.rating).toFixed(1);
                const currentRating = parseFloat(initialRating).toFixed(1);
                // Only update if rating changed (silent background update)
                if (freshRating !== currentRating) {
                    const ratingElement = document.getElementById('pendingModalRating');
                    if (ratingElement) {
                        ratingElement.innerHTML = `<svg width="16" height="16" viewBox="0 0 20 20" fill="hsl(var(--primary))"><path d="M10 1L12.5 7H19L14 11L16.5 17L10 13L3.5 17L6 11L1 7H7.5L10 1Z"></path></svg>${freshRating}`;
                    }
                }
            }
        })
        .catch(error => {
            // Silent fail - initial rating already displayed
            console.error('Error fetching partner rating:', error);
        });
    }
}

// ACCEPTED/Completed Request Modal - Full details with chat button (3rd image style)
function openAcceptedRequestModal(request) {
    const acceptedRequestModal = document.getElementById('acceptedRequestModal');
    const acceptedRequestModalBody = document.getElementById('acceptedRequestModalBody');
    const modalPartnerName = document.getElementById('modalPartnerName');
    
    if (!acceptedRequestModal || !acceptedRequestModalBody) {
        console.error('Modal elements not found');
        return;
    }
    
    const partnerName = request.partner_name || __('Partner', 'wheelfy');
    const partnerEmail = request.partner_email || __('Nincs megadva', 'wheelfy');
    const partnerPhone = request.partner_phone || __('Nincs megadva', 'wheelfy');
    const partnerLocation = request.partner_location || __('Helyszín nincs megadva', 'wheelfy');
    const partnerTier = request.partner_tier || '';
    // Get rating - use request rating if available and valid, otherwise show 0.0
    let partnerRating = '0.0';
    if (request.partner_rating !== undefined && request.partner_rating !== null && request.partner_rating !== '') {
        const ratingValue = parseFloat(request.partner_rating);
        if (!isNaN(ratingValue) && ratingValue >= 0) {
            partnerRating = ratingValue.toFixed(1);
        }
    }
    const requestDetails = request.request_details || 'Service Request';
    const status = request.status || 'accepted';
    const requestDate = new Date(request.request_date);
    const formattedDate = requestDate.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        year: 'numeric', 
        hour: 'numeric', 
        minute: '2-digit' 
    });
    const partnerProfileUrl = request.partner_id > 0 ? '<?php echo home_url('/partner/'); ?>' + request.partner_id + '/' : '#';
    
    // Get status badge
    let statusBadge = '<span class="badge badge-accepted"><?php _e('Elfogadva', 'wheelfy'); ?></span>';
    if (status === 'completed' || status === 'complete') {
        statusBadge = '<span class="badge request-status-badge status-completed"><?php _e('Befejezve', 'wheelfy'); ?></span>';
    } else if (status === 'in-progress' || status === 'in_progress') {
        statusBadge = '<span class="badge request-status-badge status-in-progress"><?php _e('Folyamatban', 'wheelfy'); ?></span>';
    }
    
    // Update modal title
    if (modalPartnerName) {
        modalPartnerName.textContent = 'Partner Details';
    }
    
    // Build Google Maps link
    const mapsLink = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(partnerLocation)}`;
    
    // Build modal content
    const modalContent = `
        <div class="request-modal-section">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                ${statusBadge}
                ${partnerTier === 'premium' ? '<span class="badge badge-premium">PREMIUM</span>' : ''}
                ${partnerTier === 'exclusive' ? '<span class="badge badge-exclusive">EXCLUSIVE</span>' : ''}
            </div>
        </div>
        
        <div class="request-modal-section">
            <h3 class="request-modal-section-title">👤 <?php _e('Partner részletei', 'wheelfy'); ?></h3>
            <div class="request-detail-grid">
                <div class="request-detail-item">
                    <span class="request-detail-label"><?php _e('CÉGNÉV', 'wheelfy'); ?></span>
                    ${request.partner_id > 0 
                        ? `<a href="${partnerProfileUrl}" class="partner-profile-link" style="font-weight: 600; font-size: 1.125rem;">${partnerName}</a>`
                        : `<span class="request-detail-value" style="font-weight: 600; font-size: 1.125rem; color: hsl(var(--foreground));">${partnerName}</span>`
                    }
                </div>
                <div class="request-detail-item">
                    <span class="request-detail-label"><?php _e('HELYSZÍN', 'wheelfy'); ?></span>
                    <span class="request-detail-value">${partnerLocation}</span>
                </div>
                <div class="request-detail-item">
                    <span class="request-detail-label"><?php _e('ÉRTÉKELÉS', 'wheelfy'); ?></span>
                    <span id="acceptedModalRating" class="request-detail-value">⭐ ${partnerRating}</span>
                </div>
            </div>
        </div>
        
        <div class="request-modal-section">
            <h3 class="request-modal-section-title">📋 <?php _e('Kérés információk', 'wheelfy'); ?></h3>
            <div class="request-detail-grid">
                <div class="request-detail-item">
                    <span class="request-detail-label"><?php _e('SZERVIZKÉRÉS', 'wheelfy'); ?></span>
                    <span class="request-detail-value">${requestDetails}</span>
                </div>
                <div class="request-detail-item">
                    <span class="request-detail-label"><?php _e('KÉRÉS DÁTUMA', 'wheelfy'); ?></span>
                    <span class="request-detail-value">${formattedDate}</span>
                </div>
            </div>
        </div>
        
        <div class="request-modal-section">
            <h3 class="request-modal-section-title">💬 <?php _e('Műveletek', 'wheelfy'); ?></h3>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                ${request.partner_id > 0 ? `
                <a href="${partnerProfileUrl}" class="modal-action-button view-profile-btn" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.25rem; background: linear-gradient(135deg, hsl(60 96% 79%), hsl(186 80% 19%)); color: hsl(var(--primary-foreground)); border-radius: 0.5rem; text-decoration: none; font-weight: 600; font-size: 0.9375rem; transition: all 0.2s;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <?php _e('Profil megtekintése', 'wheelfy'); ?>
                </a>
                ` : ''}
                <button type="button" class="modal-chat-button" id="modalChatButton">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z"></path>
                    </svg>
                    <?php _e('Chat indítása', 'wheelfy'); ?>
                </button>
            </div>
        </div>
    `;
    
    acceptedRequestModalBody.innerHTML = modalContent;
    acceptedRequestModal.classList.add('active');
    
    // Fetch fresh rating in background (silent update if different)
    if (request.partner_id > 0) {
        const initialRating = partnerRating;
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'wheelfy_get_partner_rating',
                partner_id: request.partner_id,
                nonce: '<?php echo wp_create_nonce('wheelfy_nonce'); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.rating !== undefined) {
                const freshRating = parseFloat(data.data.rating).toFixed(1);
                const currentRating = parseFloat(initialRating).toFixed(1);
                // Only update if rating changed (silent background update)
                if (freshRating !== currentRating) {
                    const ratingElement = document.getElementById('acceptedModalRating');
                    if (ratingElement) {
                        ratingElement.textContent = '⭐ ' + freshRating;
                    }
                }
            }
        })
        .catch(error => {
            // Silent fail - initial rating already displayed
            console.error('Error fetching partner rating:', error);
        });
    }
    
    // Add click handler to chat button
    const chatButton = document.getElementById('modalChatButton');
    if (chatButton) {
        chatButton.addEventListener('click', function() {
            // Close modal
            acceptedRequestModal.classList.remove('active');
            
            // Switch to messages section
            const messagesNav = document.querySelector('[data-section="messages"]');
            if (messagesNav) {
                messagesNav.click();
                
                // After switching, find or create conversation with this partner
                setTimeout(function() {
                    const partnerId = request.partner_id;
                    const partnerName = request.partner_name;
                    const partnerAvatar = request.partner_logo || '';
                    
                    if (partnerId) {
                        // First, try to find existing conversation
                        findOrCreateConversation(partnerId, partnerName, partnerAvatar);
                    }
                }, 500);
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize messaging (will only start if section is active)
    initMessaging();
    
    // Message Notifications Toggle Handler
    const messageNotificationsToggle = document.getElementById('messageNotificationsToggle');
    if (messageNotificationsToggle) {
        messageNotificationsToggle.addEventListener('change', function() {
            const isEnabled = this.checked ? '1' : '0';
            
            // Disable toggle while saving
            this.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'update_message_notifications');
            formData.append('nonce', wheelfy.nonce);
            formData.append('enabled', isEnabled);
            
            fetch(wheelfy.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                this.disabled = false;
                if (data.success) {
                    // Optional: Show success message
                    console.log('Message notifications preference updated');
                } else {
                    // Revert toggle on error
                    this.checked = !this.checked;
                    alert(data.data && data.data.message ? data.data.message : '<?php _e('Nem sikerült frissíteni a beállítást. Kérjük, próbálja újra.', 'wheelfy'); ?>');
                }
            })
            .catch(error => {
                this.disabled = false;
                // Revert toggle on error
                this.checked = !this.checked;
                console.error('Error updating message notifications:', error);
                alert('An error occurred. Please try again.');
            });
        });
    }
    
    // Add click handlers to all PHP-rendered request cards using event delegation
    const requestsList = document.getElementById('customerRequestsList');
    if (requestsList) {
        requestsList.addEventListener('click', function(e) {
            const card = e.target.closest('.customer-request-card');
            if (!card) return;

            // Prevent double-opening modal for JS-rendered cards (they have their own click handler)
            if (card.getAttribute('data-rendered-by') === 'js') {
                return;
            }
            
            // Don't open modal if clicking on the cancel button
            if (e.target.closest('.btn-cancel-request')) {
                return;
            }
            
            const status = card.getAttribute('data-status');
            const partnerDataStr = card.getAttribute('data-partner-data');
            
            if (partnerDataStr) {
                try {
                    const partnerData = JSON.parse(partnerDataStr);
                    const requestId = card.getAttribute('data-request-id');
                    const requestDetails = card.getAttribute('data-request-details') || 'Service Request';
                    const requestDate = card.getAttribute('data-request-date') || new Date().toISOString();
                    
                    // Parse rating properly - handle 0.0 case
                    let partnerRatingValue = 0.0;
                    if (partnerData.rating !== undefined && partnerData.rating !== null && partnerData.rating !== '') {
                        const parsedRating = parseFloat(partnerData.rating);
                        if (!isNaN(parsedRating) && parsedRating >= 0) {
                            partnerRatingValue = parsedRating;
                        }
                    }
                    
                    const requestData = {
                        id: requestId,
                        partner_id: partnerData.id || 0,
                        partner_name: partnerData.name || __('Partner', 'wheelfy'),
                        partner_logo: partnerData.logo || '',
                        partner_tier: partnerData.tier || '',
                        partner_rating: partnerRatingValue,
                        partner_location: partnerData.location || __('Helyszín nincs megadva', 'wheelfy'),
                        partner_email: partnerData.email || __('Nincs megadva', 'wheelfy'),
                        partner_phone: partnerData.phone || __('Nincs megadva', 'wheelfy'),
                        partner_price: partnerData.price || __('Nincs beállítva', 'wheelfy'),
                        request_details: requestDetails,
                        request_date: requestDate,
                        status: status
                    };
                    
                    // Use the unified modal function that handles both pending and accepted states
                    if (typeof openRequestModal === 'function') {
                        openRequestModal(requestData);
                    } else {
                        console.error('openRequestModal function not found');
                    }
                } catch(e) {
                    console.error('Error parsing partner data:', e);
                }
            }
        });
        
        // Add cursor pointer style to ALL request cards (they are all clickable now)
        const allCards = requestsList.querySelectorAll('.customer-request-card');
        allCards.forEach(function(card) {
            card.style.cursor = 'pointer';
        });
    }
    
    // Accepted Request Modal - Close handlers
    const acceptedRequestModal = document.getElementById('acceptedRequestModal');
    const closeAcceptedRequestModalBtn = document.getElementById('closeAcceptedRequestModal');
    
    if (closeAcceptedRequestModalBtn) {
        closeAcceptedRequestModalBtn.addEventListener('click', function() {
            if (acceptedRequestModal) {
                acceptedRequestModal.classList.remove('active');
            }
        });
    }
    
    // Close modal when clicking overlay
    if (acceptedRequestModal) {
        acceptedRequestModal.addEventListener('click', function(e) {
            if (e.target === acceptedRequestModal) {
                acceptedRequestModal.classList.remove('active');
            }
        });
    }
    
    // Email Notifications Toggle Handler
    const emailNotificationsToggle = document.getElementById('emailNotificationsToggle');
    if (emailNotificationsToggle) {
        emailNotificationsToggle.addEventListener('change', function() {
            const isEnabled = this.checked ? '1' : '0';
            const originalState = !this.checked;
            
            this.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'update_email_notifications');
            formData.append('nonce', wheelfy.nonce);
            formData.append('enabled', isEnabled);
            
            fetch(wheelfy.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Successfully updated
                } else {
                    alert(data.data.message || '<?php _e('Nem sikerült frissíteni az e-mail értesítési beállítást.', 'wheelfy'); ?>');
                    this.checked = originalState;
                }
            })
            .catch(error => {
                console.error('Error updating email notifications:', error);
                alert('An error occurred. Please try again.');
                this.checked = originalState;
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    }
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && acceptedRequestModal && acceptedRequestModal.classList.contains('active')) {
            acceptedRequestModal.classList.remove('active');
        }
        if (e.key === 'Escape') {
            closeImageModal();
        }
    });
    
    // Image Modal Event Listeners
    const imageModal = document.getElementById('imageModal');
    const imageModalClose = document.querySelector('.image-modal-close');
    
    if (imageModalClose) {
        imageModalClose.addEventListener('click', closeImageModal);
    }
    
    if (imageModal) {
        imageModal.addEventListener('click', function(e) {
            if (e.target === imageModal) {
                closeImageModal();
            }
    });
    }
});
</script>

    <!-- Image Modal -->
    <div id="imageModal" class="image-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.9); z-index: 10000; align-items: center; justify-content: center;">
        <div class="image-modal-content" style="position: relative; max-width: 90%; max-height: 90%; display: flex; flex-direction: column; align-items: center;">
            <button class="image-modal-close" style="position: absolute; top: -40px; right: 0; background: rgba(255, 255, 255, 0.2); border: none; color: white; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 24px; display: flex; align-items: center; justify-content: center; transition: background 0.2s;" onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'">×</button>
            <img id="imageModalImg" src="" alt="" style="max-width: 100%; max-height: 80vh; border-radius: 8px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);">
            <div class="image-modal-actions" style="margin-top: 20px; display: flex; gap: 10px;">
                <button id="imageModalDownload" class="image-modal-download" style="padding: 10px 20px; background: hsl(var(--primary)); color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'"><?php _e('Letöltés', 'wheelfy'); ?></button>
            </div>
        </div>
    </div>

<?php
get_footer();
