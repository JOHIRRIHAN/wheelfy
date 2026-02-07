# Wheelfy WordPress Theme

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL%20v2%2B-green.svg)](http://www.gnu.org/licenses/gpl-2.0.html)

**Live Website:** [https://wheelfy.hu](https://wheelfy.hu)

A premium WordPress theme for an automotive services marketplace platform that connects customers with verified partners (garages and dealerships) for car maintenance, repairs, and car sales services.

---

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Technology Stack](#technology-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Theme Structure](#theme-structure)
- [Key Functionalities](#key-functionalities)
- [Multi-language Support](#multi-language-support)
- [Payment Integration](#payment-integration)
- [Subscription System](#subscription-system)
- [Development](#development)
- [License](#license)
- [Support](#support)

---

## 🚗 Overview

Wheelfy is a comprehensive WordPress theme designed for an automotive marketplace that enables:

- **Car Maintenance Services**: Customers can request quotes for car repairs, servicing, and accessories from multiple verified partners
- **Car Sales Platform**: Customers can sell their vehicles to multiple dealerships and receive competitive offers
- **Partner Management**: Complete dashboard for service providers to manage their services, offers, and subscriptions
- **Customer Dashboard**: Full-featured customer portal to track service requests, reviews, and communications

The theme provides a complete ecosystem for connecting automotive service providers with customers, featuring real-time messaging, subscription management, payment processing, and comprehensive admin controls.

---

## ✨ Features

### Core Features

- 🎯 **Service Request System**: Multiple service types (maintenance, repairs, accessories, car sales)
- 💼 **Partner Dashboard**: Complete management interface for service providers
- 👤 **Customer Dashboard**: User-friendly portal for tracking requests and services
- 💬 **Real-time Messaging**: Built-in chat system for customer-partner communication
- ⭐ **Review & Rating System**: Comprehensive review management with ratings
- 💳 **Payment Gateway Integration**: Stripe and PayPal support with bank transfer options
- 📊 **Subscription Plans**: Tiered subscription system (Basic, Premium, Exclusive)
- 📈 **Admin Dashboard**: Comprehensive admin panel with analytics and reporting
- 🌍 **Multi-language Support**: Hungarian (hu_HU) and English (en_GB) with GTranslate integration
- 📱 **Responsive Design**: Modern, mobile-first design approach
- 🔒 **Security Features**: Nonce verification, input sanitization, and secure file uploads

### Business Features

- **Offer Management**: Partners can submit offers with pricing and details
- **Commission System**: Automated commission calculation and payout tracking
- **Subscription Tiers**: Different subscription levels with varying offer limits
- **Bidding Restrictions**: Top 3 bidding system for competitive pricing
- **Lead Management**: Complete lead tracking and management system
- **Payment Tracking**: Transaction history and payment status management
- **Reports & Analytics**: Comprehensive reporting system for business insights
- **Notification System**: Real-time notifications for users and partners

---

## 🛠 Technology Stack

### Core Technologies

- **WordPress**: 6.0+ (Native WordPress theme development)
- **PHP**: 7.4+ (Modern PHP features and best practices)
- **CMB2 Framework**: Custom meta boxes for content management
- **TGM Plugin Activation**: Required/recommended plugin management
- **Tailwind CSS**: Utility-first CSS framework
- **Vanilla JavaScript**: Modern JavaScript without jQuery dependency

### Key Dependencies

- **dompdf/dompdf**: ^2.0 (PDF generation for invoices and documents)
- **CMB2 Plugin**: Required for theme options and custom fields
- **GTranslate Plugin**: Optional for enhanced multi-language support

### Third-party Integrations

- **Stripe**: Payment processing
- **PayPal**: Payment gateway
- **GTranslate**: Multi-language translation service

---

## 📦 Requirements

### Server Requirements

- **WordPress**: 6.0 or higher
- **PHP**: 7.4 or higher
- **MySQL**: 5.6 or higher
- **Apache/Nginx**: Standard WordPress hosting

### Required Plugins

- **CMB2**: Custom Meta Boxes 2 (included in theme)
- **GTranslate**: Optional (for multi-language support)

### Recommended Plugins

- **WooCommerce**: Optional (if e-commerce features are needed)
- **WordPress SEO**: For better SEO optimization

---

## 🚀 Installation

### Step 1: Download Theme

Clone or download the theme to your WordPress themes directory:

```bash
cd wp-content/themes/
git clone [repository-url] wheelfy
```

### Step 2: Install Dependencies

Navigate to the theme directory and install Composer dependencies:

```bash
cd wheelfy
composer install
```

### Step 3: Activate Theme

1. Log in to your WordPress admin panel
2. Navigate to **Appearance > Themes**
3. Find **Wheelfy** theme and click **Activate**

### Step 4: Install Required Plugins

The theme will prompt you to install required plugins:
- **CMB2**: Custom Meta Boxes 2

### Step 5: Configure Theme Options

1. Navigate to **Wheelfy Settings** in the WordPress admin
2. Configure payment gateways (Stripe, PayPal)
3. Set up subscription plans
4. Configure email settings
5. Set up multi-language options (if using GTranslate)

### Step 6: Database Setup

The theme will automatically create necessary custom tables on activation:
- `wheelfy_subscription_plans`
- `wheelfy_partner_subscriptions`
- `wheelfy_payment_transactions`
- `wheelfy_commissions`
- `wheelfy_payouts`
- `wheelfy_audit_logs`
- Messaging/conversation tables

---

## 📁 Theme Structure

```
wheelfy/
├── admin/                          # Admin dashboard pages
│   ├── admin-dashboard.php         # Main admin dashboard
│   ├── admin-users.php             # User management
│   ├── admin-leads.php             # Service requests management
│   ├── admin-payments.php          # Payment tracking
│   ├── admin-subscriptions.php     # Partner subscriptions
│   ├── admin-reviews.php           # Review management
│   ├── admin-reports.php           # Analytics & reports
│   ├── admin-chat.php              # Messaging system
│   ├── admin-request.php           # Request management
│   └── admin-functions.php         # Admin helper functions
│
├── assets/                         # Static assets
│   ├── logo-main.png
│   ├── hero-maintenance.jpg
│   ├── hero-sales.jpg
│   └── admin-header-settings.css
│
├── dist/                           # Compiled CSS
│   └── style.css
│
├── form/                           # Form templates
│   ├── all-services-form.php
│   ├── car-accessories-form.php
│   ├── previous-service-form.php
│   ├── sell-car-form.php
│   └── service-book-form.php
│
├── includes/                       # Core functionality
│   ├── cmb2-init.php              # CMB2 initialization
│   ├── cmb2-fields.php            # CMB2 field definitions
│   ├── cmb2-helpers.php           # CMB2 helper functions
│   ├── payment-gateway.php        # Payment processing
│   ├── subscription-management.php # Subscription system
│   ├── chat-security.php          # Messaging security
│   └── tgm-config.php             # TGM configuration
│
├── js/                             # JavaScript files
│   └── main.js                     # Main theme JavaScript
│
├── languages/                       # Translation files
│   ├── wheelfy-hu_HU.po
│   └── wheelfy-en_GB.po
│
├── template-parts/                  # Reusable template components
│   ├── home/                       # Homepage sections
│   ├── how-it-works/               # How it works sections
│   └── services/                   # Service-related templates
│
├── functions.php                    # Main theme functions (~19k lines)
├── header.php                       # Header template
├── footer.php                       # Footer template
├── front-page.php                   # Front page template
├── style.css                        # Theme stylesheet (header info)
├── composer.json                    # Composer dependencies
└── [page templates]                 # Various page templates
```

---

## 🔑 Key Functionalities

### Service Request System

The theme supports multiple service request types:

1. **Car Maintenance**: General car repair and maintenance services
2. **Car Accessories**: Accessory installation and purchase
3. **Previous Service**: Follow-up on previous services
4. **Service Book**: Service history management
5. **All Services**: Comprehensive service request form
6. **Sell Car**: Vehicle sales to multiple dealerships

### Partner Subscription System

Three-tier subscription model:

- **Basic Plan**: Limited offers (3 active offers)
- **Premium Plan**: Unlimited offers with enhanced features
- **Exclusive Plan**: Top-tier with premium badge and priority placement

### Payment Processing

- **Stripe Integration**: Credit card payments
- **PayPal Integration**: PayPal account payments
- **Bank Transfer**: Manual payment processing
- **Commission Calculation**: Automatic commission deduction
- **Payout Management**: Partner payout tracking

### Messaging System

- Real-time customer-partner communication
- File attachment support
- Conversation threading
- Notification system
- Secure message validation

### Review & Rating System

- Customer reviews for partners
- Rating calculation and display
- Review moderation (admin approval)
- Partner rating aggregation

---

## 🌍 Multi-language Support

The theme supports multiple languages:

- **Hungarian (hu_HU)**: Primary language
- **English (en_GB)**: Secondary language
- **German (de_DE)**: Optional support

### Language Switching

- Cookie-based language detection (`wheelfy_lang`)
- GTranslate integration for automatic translation
- URL parameter support (`?lang=en` or `?lang=hu`)
- Synchronized language state between theme and GTranslate

### Translation Files

Translation files are located in the `languages/` directory:
- `wheelfy-hu_HU.po` / `.mo`
- `wheelfy-en_GB.po` / `.mo`

---

## 💳 Payment Integration

### Supported Payment Methods

1. **Stripe**
   - Credit/Debit cards
   - Secure payment processing
   - Automatic transaction recording

2. **PayPal**
   - PayPal account payments
   - Payment verification system
   - Transaction tracking

3. **Bank Transfer**
   - Manual payment processing
   - Admin approval workflow
   - Payment confirmation system

### Payment Flow

1. Customer selects subscription plan
2. Redirects to checkout page
3. Payment processing via selected gateway
4. Transaction recorded in database
5. Commission calculated and deducted
6. Subscription activated
7. Confirmation email sent

---

## 📊 Subscription System

### Subscription Plans

Plans are managed through the admin dashboard with the following features:

- **Plan Configuration**: Name, slug, price, features
- **Offer Limits**: Basic (3), Premium/Exclusive (unlimited)
- **Commission Rates**: Configurable per plan
- **Bidding Restrictions**: Top 3 bidding system
- **Badge Display**: Premium/Exclusive badges

### Subscription Management

- Automatic expiration checking (daily cron)
- Grace period handling
- Downgrade to basic on expiration
- Renewal reminders
- Payment retry system

---

## 🛠 Development

### Code Standards

- WordPress Coding Standards
- PHP 7.4+ features
- Modern JavaScript (ES6+)
- Semantic HTML5
- CSS best practices

### Customization

The theme is built with extensibility in mind:

- **Hooks & Filters**: Extensive WordPress hooks for customization
- **Template Hierarchy**: Standard WordPress template system
- **Custom Functions**: Well-documented helper functions
- **AJAX Handlers**: Comprehensive AJAX system for dynamic features

### Building Assets

CSS is compiled to `dist/style.css`. For development:

1. Modify source CSS files
2. Compile using your preferred build tool
3. Output to `dist/style.css`

### Database Schema

The theme creates custom tables for:
- Subscription plans and partner subscriptions
- Payment transactions
- Commissions and payouts
- Audit logs
- Messaging/conversations

---

## 📄 License

This theme is licensed under the **GNU General Public License v2 or later**.

```
Copyright (C) 2025 Wheelfy Team

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
```

---

## 📞 Support

### Website

- **Live Site**: [https://wheelfy.hu](https://wheelfy.hu)
- **Admin Panel**: [https://wheelfy.hu/wp-admin/](https://wheelfy.hu/wp-admin/)

### Documentation

For detailed documentation, refer to the following files in the theme:

- `THEME_ANALYSIS.md` - Comprehensive theme analysis
- `PHASE1_FULL_THEME_SCAN_SUMMARY.md` - Technical scan summary
- `PHASE1_PHASE2_THEME_ARCHITECTURE_AND_BUSINESS_LOGIC.md` - Architecture details

### Issues & Contributions

For bug reports, feature requests, or contributions:

1. Check existing issues in the repository
2. Create a new issue with detailed information
3. Follow WordPress coding standards for contributions
4. Submit pull requests for review

---

## 📝 Changelog

### Version 1.0.3

- Current stable version
- WordPress 6.4 compatibility
- Enhanced security features
- Improved multi-language support
- Payment gateway updates

---

## 👥 Credits

**Theme Name**: Wheelfy  
**Author**: Wheelfy Team  
**Author URI**: https://wheelfy.com  
**Theme URI**: https://wheelfy.com  
**Version**: 1.0.3  
**Text Domain**: wheelfy

---

## 🔗 Links

- [Live Website](https://wheelfy.hu)
- [WordPress Repository](https://wordpress.org/)
- [CMB2 Framework](https://cmb2.io/)
- [Stripe Documentation](https://stripe.com/docs)
- [PayPal Developer](https://developer.paypal.com/)

---

**Made with ❤️ for the automotive services marketplace**
