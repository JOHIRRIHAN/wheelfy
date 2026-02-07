<?php
/**
 * Template Name: Service Book Form
 * 
 * Page template for service book section
 */
// Only call get_header() if not already loaded by page template
if (!isset($wheelfy_headers_already_loaded) || !$wheelfy_headers_already_loaded) {
get_header();
}
?>

<style>
/* CSS Variables - Match Website Branding Colors */
:root {
    --background: 220 20% 10%;
    --foreground: 210 40% 98%;
    --card: 220 18% 13%;
    --primary: 60 96% 79%;
    --primary-foreground: 220 20% 10%;
    --border: 220 15% 22%;
    --muted-foreground: 215 20% 65%;
    --secondary: 220 15% 18%;
    --brand-yellow: 60 96% 79%;
    --brand-green: 186 80% 19%;
}

/* Tailwind Utilities & Custom Styles */
.container { width: 100%; max-width: 1280px; margin: 0 auto; padding: 0 2rem; }
.max-w-4xl { max-width: 56rem; }
.py-20 { padding-top: 5rem; padding-bottom: 5rem; }
.text-center { text-align: center; }
.mb-12 { margin-bottom: 3rem; }
.mb-6 { margin-bottom: 1.5rem; }
.mb-4 { margin-bottom: 1rem; }
.inline-flex { display: inline-flex; }
.items-center { align-items: center; }
.gap-2 { gap: 0.5rem; }
.px-4 { padding-left: 1rem; padding-right: 1rem; }
.py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
.rounded-full { border-radius: 9999px; }
.text-sm { font-size: 0.875rem; }
.font-medium { font-weight: 500; }
.text-3xl { font-size: 1.875rem; }
.sm\:text-4xl { font-size: 2.25rem; }
.font-bold { font-weight: 700; }
.text-lg { font-size: 1.125rem; }
.max-w-2xl { max-width: 42rem; }
.mx-auto { margin-left: auto; margin-right: auto; }
.space-y-8 > * + * { margin-top: 2rem; }
.space-y-6 > * + * { margin-top: 1.5rem; }
.space-y-2 > * + * { margin-top: 0.5rem; }
.w-full { width: 100%; }
.mt-4 { margin-top: 1rem; }
.h-5 { height: 1.25rem; }
.rounded-lg { border-radius: 0.5rem; }

.card { background: hsl(var(--card)); border: 1px solid hsl(var(--border)); border-radius: 0.75rem; padding: 1.5rem; }
.card-header { margin-bottom: 1rem; }
.card-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.25rem; color: hsl(var(--foreground)); display: flex; align-items: center; gap: 0.5rem; }
.card-description { font-size: 0.875rem; color: hsl(var(--muted-foreground)); }

/* Form Styles - Match Website Branding */
input[type="text"], input[type="number"], select, textarea {
    width: 100%; 
    padding: 0.625rem 0.875rem; 
    background: hsl(var(--background)); 
    border: 1px solid hsl(var(--border));
    border-radius: 0.5rem; 
    color: hsl(var(--foreground)); 
    font-size: 0.875rem;
    transition: all 0.2s ease;
}
input:focus, select:focus, textarea:focus {
    outline: none; 
    border-color: hsl(var(--primary)); 
    box-shadow: 0 0 0 3px hsl(var(--primary) / 0.2);
}

.text-primary { color: hsl(var(--primary)); }
.bg-primary\/10 { background-color: hsl(var(--primary) / 0.1); }
.border-primary\/20 { border-color: hsl(var(--primary) / 0.2); }
.text-foreground { color: hsl(var(--foreground)); }
.text-muted-foreground { color: hsl(var(--muted-foreground)); }
.border-border { border-color: hsl(var(--border)); }
textarea { resize: vertical; }
label { display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.5rem; color: hsl(var(--foreground)); }

/* Button Styles - Match Website Branding with Gradient */
.btn { 
    display: inline-flex; 
    align-items: center; 
    justify-content: center; 
    gap: 0.5rem;
    padding: 0.75rem 2rem; 
    font-size: 1rem; 
    font-weight: 600; 
    border-radius: 0.5rem;
    transition: all 0.2s; 
    cursor: pointer; 
    border: none;
    box-shadow: 0 4px 12px hsl(220 40% 4% / 0.4);
}
.btn-hero { 
    background: linear-gradient(135deg, hsl(var(--brand-yellow)), hsl(var(--brand-green))); 
    color: hsl(var(--primary-foreground)); 
}
.btn-hero:hover { 
    background: linear-gradient(135deg, hsl(60 96% 82%), hsl(186 80% 22%)); 
    transform: translateY(-2px); 
    box-shadow: 0 6px 16px hsl(220 40% 4% / 0.5);
}

@media (max-width: 640px) {
    .container { padding: 0 1rem; }
}
</style>

<section class="py-20">
    <div class="container max-w-4xl">
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary/10 border border-primary/20 mb-6">
                <i data-lucide="book-open" class="h-4 w-4 text-primary"></i>
                <span class="text-sm font-medium text-primary"><?php _e('Szervizkönyv', 'wheelfy'); ?></span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-bold text-foreground mb-4">
                <?php _e('Szervizkönyv', 'wheelfy'); ?>
            </h1>
            <p class="text-muted-foreground text-lg max-w-2xl mx-auto">
                <?php _e('Adja meg járműve szerviztörténeti adatait', 'wheelfy'); ?>
            </p>
        </div>

        <form class="car-sales-form space-y-8" method="post" action="<?php echo esc_url(home_url('/service-book-form')); ?>">
            <?php wp_nonce_field('service_book_form', 'service_book_form_nonce'); ?>
            <!-- Car Information -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?php _e('Jármű adatai', 'wheelfy'); ?></h3>
                    <p class="card-description"><?php _e('Alapvető adatok a járművéről', 'wheelfy'); ?></p>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <label for="make"><?php _e('Márka', 'wheelfy'); ?></label>
                        <input type="text" id="make" name="make" placeholder="<?php esc_attr_e('pl. BMW', 'wheelfy'); ?>" required />
                    </div>
                    <div class="space-y-2">
                        <label for="model"><?php _e('Modell', 'wheelfy'); ?></label>
                        <input type="text" id="model" name="model" placeholder="<?php esc_attr_e('pl. 3-as sorozat', 'wheelfy'); ?>" required />
                    </div>
                    <div class="space-y-2">
                        <label for="year"><?php _e('Évjárat', 'wheelfy'); ?></label>
                        <input type="text" id="year" name="year" placeholder="<?php esc_attr_e('pl. 2021', 'wheelfy'); ?>" required />
                    </div>
                    <div class="space-y-2">
                        <label for="mileage"><?php _e('Futásteljesítmény (km)', 'wheelfy'); ?></label>
                        <input type="number" id="mileage" name="mileage" placeholder="<?php esc_attr_e('pl. 35000', 'wheelfy'); ?>" required />
                    </div>
                </div>
            </div>

            <!-- Service Book Section -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title flex items-center gap-2">
                        <i data-lucide="book-open" class="h-5 w-5 text-primary"></i>
                        <?php _e('Szervizkönyv adatai', 'wheelfy'); ?>
                    </h3>
                    <p class="card-description"><?php _e('Információk a szervizbejegyzésekről', 'wheelfy'); ?></p>
                </div>
                <div class="space-y-6">
                    <div class="space-y-2">
                        <label><?php _e('Rendelkezik az autó szervizkönyvvel?', 'wheelfy'); ?></label>
                        <select name="service_book" class="w-full">
                            <option value=""><?php _e('Válasszon egy opciót', 'wheelfy'); ?></option>
                            <option value="yes-complete"><?php _e('Igen, vezetett szervizkönyv', 'wheelfy'); ?></option>
                            <option value="yes-partial"><?php _e('Igen, részleges bejegyzések', 'wheelfy'); ?></option>
                            <option value="no"><?php _e('Nincs szervizkönyv', 'wheelfy'); ?></option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label for="serviceBookNotes"><?php _e('Szervizkönyv megjegyzések', 'wheelfy'); ?></label>
                        <textarea id="serviceBookNotes" name="additional_notes" rows="4" placeholder="<?php esc_attr_e('Bármilyen további részlet a szervizkönyvvel kapcsolatban...', 'wheelfy'); ?>"></textarea>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-hero w-full group">
                <?php _e('Beküldés', 'wheelfy'); ?>
                <i data-lucide="chevron-right" class="h-5 w-5 group-hover:translate-x-1 transition-transform"></i>
            </button>
        </form>
    </div>
</section>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
    // Initialize Lucide icons after DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

<?php
// Only call get_footer() if not already loaded by page template
if (!isset($wheelfy_headers_already_loaded) || !$wheelfy_headers_already_loaded) {
get_footer();
}
?>

