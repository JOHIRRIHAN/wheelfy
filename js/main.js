/**
 * Wheelfy Theme JavaScript
 */

(function() {
    'use strict';

    // Mobile Menu Toggle - Offcanvas
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');
    const mobileMenuClose = document.getElementById('mobile-menu-close');
    const menuIcon = document.getElementById('menu-icon');
    const closeIcon = document.getElementById('close-icon');
    const body = document.body;
    const html = document.documentElement;

    // Store scroll position before locking
    let scrollPosition = 0;
    
    // Initialize: Ensure menu is hidden off-screen on page load
    if (mobileMenu) {
        mobileMenu.classList.add('translate-x-full');
        mobileMenu.classList.remove('translate-x-0');
        mobileMenu.style.transform = 'translateX(100%)';
    }
    
    // Ensure overlay is hidden on page load
    if (mobileMenuOverlay) {
        mobileMenuOverlay.classList.add('hidden');
        mobileMenuOverlay.style.opacity = '0';
        mobileMenuOverlay.style.visibility = 'hidden';
    }
    
    // Prevent horizontal scroll globally
    html.style.overflowX = 'hidden';
    body.style.overflowX = 'hidden';
    html.style.maxWidth = '100vw';
    body.style.maxWidth = '100vw';

    function openMobileMenu() {
        // Prevent body scroll when menu is open - store scroll position first
        scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
        body.classList.add('menu-open');
        body.style.top = '-' + scrollPosition + 'px';
        body.style.width = '100%';
        body.style.maxWidth = '100vw';
        
        // Prevent horizontal scroll
        document.documentElement.style.overflowX = 'hidden';
        body.style.overflowX = 'hidden';
        
        if (mobileMenuOverlay) {
            mobileMenuOverlay.classList.remove('hidden');
            // Use requestAnimationFrame for smooth transition
            requestAnimationFrame(() => {
                mobileMenuOverlay.classList.remove('opacity-0');
                mobileMenuOverlay.classList.add('opacity-100');
            });
        }
        
        if (mobileMenu) {
            // Ensure menu starts off-screen
            mobileMenu.style.transform = 'translateX(100%)';
            // Use requestAnimationFrame for smooth transition
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    mobileMenu.classList.remove('translate-x-full');
                    mobileMenu.classList.add('translate-x-0');
                    mobileMenu.style.transform = 'translateX(0)';
                });
            });
        }
        
        if (menuIcon) menuIcon.classList.add('hidden');
        if (closeIcon) closeIcon.classList.remove('hidden');
    }

    function closeMobileMenu() {
        if (mobileMenu) {
            mobileMenu.classList.remove('translate-x-0');
            mobileMenu.classList.add('translate-x-full');
            mobileMenu.style.transform = 'translateX(100%)';
        }
        if (mobileMenuOverlay) {
            mobileMenuOverlay.classList.add('opacity-0');
            setTimeout(() => {
                if (mobileMenuOverlay) {
                    mobileMenuOverlay.classList.add('hidden');
                }
            }, 300);
        }
        if (menuIcon) menuIcon.classList.remove('hidden');
        if (closeIcon) closeIcon.classList.add('hidden');
        
        // Restore body scroll - restore scroll position after animation
        setTimeout(() => {
            body.classList.remove('menu-open');
            body.style.top = '';
            body.style.width = '';
            body.style.maxWidth = '';
            body.style.overflowX = '';
            document.documentElement.style.overflowX = '';
            window.scrollTo(0, scrollPosition);
        }, 300);
    }

    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            openMobileMenu();
        });
    }

    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', function(e) {
            e.stopPropagation();
            closeMobileMenu();
        });
    }

    // Close menu when clicking overlay
    if (mobileMenuOverlay) {
        mobileMenuOverlay.addEventListener('click', function() {
            closeMobileMenu();
        });
    }

    // Mobile menu submenu accordion (only inside #mobile-menu)
    if (mobileMenu) {
        mobileMenu.addEventListener('click', function(e) {
            const trigger = e.target.closest('.mobile-menu-parent-trigger');
            if (!trigger) return;
            e.preventDefault();
            e.stopPropagation();
            const parentLi = trigger.closest('.menu-item-has-children');
            if (!parentLi) return;
            const isOpen = parentLi.classList.contains('is-open');
            // Accordion: close all other submenus in mobile menu
            mobileMenu.querySelectorAll('.menu-item-has-children').forEach(function(item) {
                if (item !== parentLi) {
                    item.classList.remove('is-open');
                    const btn = item.querySelector('.mobile-menu-parent-trigger');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            });
            parentLi.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        });
    }

    // Dynamic Dropdown Toggle for all menu dropdowns with professional animations
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function(toggle) {
        const dropdownId = toggle.getAttribute('data-dropdown-toggle');
        const dropdownMenu = toggle.closest('.menu-item').querySelector('[data-dropdown]');
        const dropdownArrow = toggle.querySelector('.dropdown-arrow');
        
        if (dropdownMenu) {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Prevent any layout shifts by locking parent position
                const menuItem = toggle.closest('.menu-item-has-children');
                if (menuItem) {
                    // Store current position to prevent any shifts
                    const rect = menuItem.getBoundingClientRect();
                    menuItem.style.position = 'relative';
                    menuItem.style.top = 'auto';
                    menuItem.style.left = 'auto';
                }
                
                const isHidden = dropdownMenu.classList.contains('hidden');
                
                // Close all other dropdowns first
                document.querySelectorAll('[data-dropdown]').forEach(function(dropdown) {
                    if (dropdown !== dropdownMenu) {
                        dropdown.classList.add('hidden');
                        const otherToggle = dropdown.closest('.menu-item').querySelector('[data-dropdown-toggle]');
                        if (otherToggle) {
                            const otherArrow = otherToggle.querySelector('.dropdown-arrow');
                            if (otherArrow) {
                                otherArrow.style.transform = 'rotate(0deg)';
                            }
                        }
                    }
                });
                
                // Toggle current dropdown
                dropdownMenu.classList.toggle('hidden');
                
                // Animate arrow - only transform the arrow, not the parent
                if (dropdownArrow) {
                    if (isHidden) {
                        dropdownArrow.style.transform = 'rotate(180deg)';
                    } else {
                        dropdownArrow.style.transform = 'rotate(0deg)';
                    }
                }
            });
        }
    });

    // Close dropdown when clicking outside with arrow reset
    document.addEventListener('click', function(e) {
        document.querySelectorAll('[data-dropdown]').forEach(function(dropdown) {
            const toggle = dropdown.closest('.menu-item').querySelector('[data-dropdown-toggle]');
            if (dropdown && !dropdown.contains(e.target) && (!toggle || !toggle.contains(e.target))) {
                dropdown.classList.add('hidden');
                if (toggle) {
                    const arrow = toggle.querySelector('.dropdown-arrow');
                    if (arrow) {
                        arrow.style.transform = 'rotate(0deg)';
                    }
                }
            }
        });
    });

    // ============================================================================
    // LANGUAGE SWITCHING (GTranslate + server-side menu labels)
    // ============================================================================
    // Problem we are fixing:
    // - The theme stores language in `wheelfy_lang` (used for menu labels).
    // - GTranslate uses its own state (typically `googtrans` cookie / widget JS).
    // If these fall out of sync, the header can show "Hungarian" while the page stays untranslated.

    function getCookie(name) {
        // Use "last one wins" semantics to avoid issues when both host+domain cookies exist.
        const raw = document.cookie || '';
        if (!raw) return null;
        const parts = raw.split('; ');
        let found = null;
        for (let i = 0; i < parts.length; i++) {
            const part = parts[i];
            const eq = part.indexOf('=');
            const k = eq >= 0 ? part.slice(0, eq) : part;
            const v = eq >= 0 ? part.slice(eq + 1) : '';
            if (decodeURIComponent(k) === name) {
                found = v;
            }
        }
        return found !== null ? decodeURIComponent(found) : null;
    }

    function setCookie(name, value, maxAgeSeconds) {
        const host = window.location.hostname;
        const maxAge = maxAgeSeconds || 31536000;
        const baseParts = [
            `${name}=${encodeURIComponent(value)}`,
            'path=/',
            `max-age=${maxAge}`,
            'SameSite=Lax'
        ];

        // IMPORTANT:
        // Having both host+domain cookies with the same name can make GTranslate behave inconsistently.
        // We store exactly ONE cookie:
        // - If hostname supports a domain cookie → use domain cookie and delete host cookie.
        // - Otherwise → use host cookie only.

        // Clear host cookie
        document.cookie = `${name}=; path=/; max-age=0; SameSite=Lax`;

        if (host && host.indexOf('.') !== -1 && host !== 'localhost') {
            // Clear possible domain cookie first, then set domain cookie
            document.cookie = `${name}=; path=/; max-age=0; SameSite=Lax; domain=.${host}`;
            document.cookie = baseParts.concat([`domain=.${host}`]).join('; ');
        } else {
            document.cookie = baseParts.join('; ');
        }
    }

    function normalizeLang(lang) {
        if (!lang) return 'en';
        const v = String(lang).trim().toLowerCase();
        // Support our known set; otherwise fallback to 'en'
        if (v === 'en' || v === 'hu' || v === 'de') return v;
        return v; // allow other gtranslate languages if used
    }

    function getGoogTransLang() {
        // Typical formats: /en/hu or /auto/hu
        const raw = getCookie('googtrans');
        if (!raw) return null;
        const parts = raw.split('/');
        const last = parts[parts.length - 1];
        return last ? normalizeLang(last) : null;
    }

    function setGoogTransLang(lang) {
        const target = normalizeLang(lang);
        // Base language is English in this site
        const val = `/en/${target}`;
        setCookie('googtrans', val, 31536000);
    }

    function applyGTranslateLang(lang) {
        const target = normalizeLang(lang);

        setCookie('wheelfy_lang', target, 31536000);
        setGoogTransLang(target);

        // Switching back to English: clear GTranslate cookie and reload so translation is removed
        if (target === 'en') {
            setCookie('googtrans', '', -1);
            var html = document.documentElement;
            if (html.classList.contains('translated-ltr') || html.classList.contains('translated-rtl')) {
                window.location.reload();
                return true;
            }
        }

        if (typeof window.doGTranslate === 'function') {
            try {
                window.doGTranslate(`en|${target}`);
                return true;
            } catch (e) {
                // fall through
            }
        }

        // Fallback: set ALL widget selects (desktop + mobile) and trigger change on first
        const gtSelects = document.querySelectorAll('.gt_selector.notranslate');
        const googSelects = document.querySelectorAll('.goog-te-combo');
        const langMap = { 'en': 'en|en', 'hu': 'en|hu', 'de': 'en|de' };
        const gtValue = langMap[target] || `en|${target}`;
        gtSelects.forEach(function(el) { el.value = gtValue; });
        googSelects.forEach(function(el) { el.value = target; });
        const evt = new Event('change', { bubbles: true });
        if (googSelects.length) {
            googSelects[0].dispatchEvent(evt);
            return true;
        }
        if (gtSelects.length) {
            gtSelects[0].dispatchEvent(evt);
            return true;
        }
        return false;
    }

    // EARLY SYNC (no waiting): make sure GTranslate cookie matches theme cookie/URL param
    (function earlyLanguageSync() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const langParam = urlParams.get('lang');
            const cookieLang = getCookie('wheelfy_lang');
            const gtCookieLang = getGoogTransLang();
            const initialLang = normalizeLang(langParam || cookieLang || gtCookieLang || 'en');
            if (langParam) {
                setCookie('wheelfy_lang', initialLang, 31536000);
            }
            if (getGoogTransLang() !== initialLang) {
                setGoogTransLang(initialLang);
            }
        } catch (e) {
            // ignore
        }
    })();

    // Custom language dropdown (if theme uses one)
    const languageSelect = document.getElementById('language-select');
    if (languageSelect) {
        languageSelect.addEventListener('change', function(e) {
            const selectedLang = normalizeLang(e.target.value);
            applyGTranslateLang(selectedLang);
        });
    }

    // Flag to prevent infinite loops between programmatic updates and user changes
    let isUpdatingGTranslate = false;
    let gtSelectHandler = null;
    let googSelectHandler = null;
    let desiredLang = null;
    var lastUserLangTime = 0; // avoid overwriting user's language switch

    // Sync + apply translation on page load (prevents "selected but not translated" state)
    function syncAndApplyGTranslate() {
        if (isUpdatingGTranslate) {
            return;
        }
        // Don't overwrite user's choice for 3s after they switched language
        if (lastUserLangTime && (Date.now() - lastUserLangTime) < 3000) {
            return;
        }
        
        isUpdatingGTranslate = true;

        // Get current language from URL or cookies
        const urlParams = new URLSearchParams(window.location.search);
        const langParam = urlParams.get('lang');
        const cookieLang = getCookie('wheelfy_lang');
        const gtCookieLang = getGoogTransLang();
        desiredLang = normalizeLang(langParam || cookieLang || gtCookieLang || 'en');

        // If URL param is present, persist it in cookie (server-side menu labels use this)
        if (langParam) {
            setCookie('wheelfy_lang', desiredLang, 31536000);
        }

        // Ensure GTranslate cookie matches selected language (fixes intermittent "not translated")
        if (getGoogTransLang() !== desiredLang) {
            setGoogTransLang(desiredLang);
        }

        // Find ALL GTranslate select elements (desktop + mobile)
        const gtSelects = document.querySelectorAll('.gt_selector.notranslate');
        const googSelects = document.querySelectorAll('.goog-te-combo');
        const langMap = { 'en': 'en|en', 'hu': 'en|hu', 'de': 'en|de' };
        const gtValue = langMap[desiredLang] || `en|${desiredLang}`;

        gtSelects.forEach(function(el) {
            if (gtSelectHandler) el.removeEventListener('change', gtSelectHandler);
            el.value = gtValue;
        });
        googSelects.forEach(function(el) {
            if (googSelectHandler) el.removeEventListener('change', googSelectHandler);
            el.value = desiredLang;
        });

        if (desiredLang) {
            applyGTranslateLang(desiredLang);
        }

        setTimeout(function() {
            gtSelects.forEach(function(el) {
                if (gtSelectHandler) el.addEventListener('change', gtSelectHandler);
            });
            googSelects.forEach(function(el) {
                if (googSelectHandler) el.addEventListener('change', googSelectHandler);
            });
        }, 0);

        isUpdatingGTranslate = false;
    }
    
    // Run on page load (only once)
    let hasRunInitialUpdate = false;
    
    function runInitialGTranslateUpdate() {
        if (hasRunInitialUpdate) {
            return;
        }
        hasRunInitialUpdate = true;

        let attempts = 0;
        const maxAttempts = 30; // sync only for ~3s on load, then stop so user switches are not overwritten
        const intervalMs = 100;

        function isPageTranslated() {
            const html = document.documentElement;
            return html.classList.contains('translated-ltr') || html.classList.contains('translated-rtl');
        }

        function tick() {
            attempts += 1;
            if (!isUpdatingGTranslate) {
                syncAndApplyGTranslate();
            }
            var done = (desiredLang === 'en') ? true : isPageTranslated();
            if (done || attempts >= maxAttempts) {
                clearInterval(timer);
            }
        }

        var timer = setInterval(tick, intervalMs);
        tick();
    }
    
    // Only run once on page load
    runInitialGTranslateUpdate();
    
    // Listen for GTranslate language changes (USER INITIATED ONLY) – support desktop + mobile widgets
    document.addEventListener('DOMContentLoaded', function() {
        const gtSelects = document.querySelectorAll('.gt_selector.notranslate');
        const googSelects = document.querySelectorAll('.goog-te-combo');
        
        gtSelectHandler = function(e) {
            if (e && e.isTrusted === false) return;
            if (isUpdatingGTranslate) return;
            const selectedValue = e.target.value;
            if (selectedValue) {
                lastUserLangTime = Date.now();
                const langCode = selectedValue.split('|')[1] || 'en';
                const norm = normalizeLang(langCode);
                setCookie('wheelfy_lang', norm, 31536000);
                setGoogTransLang(norm);
                applyGTranslateLang(norm);
                const langMap = { 'en': 'en|en', 'hu': 'en|hu', 'de': 'en|de' };
                const gtValue = langMap[norm] || `en|${norm}`;
                document.querySelectorAll('.gt_selector.notranslate').forEach(function(el) {
                    if (el !== e.target) { el.value = gtValue; }
                });
                document.querySelectorAll('.goog-te-combo').forEach(function(el) {
                    if (el !== e.target) { el.value = norm; }
                });
            }
        };
        
        googSelectHandler = function(e) {
            if (e && e.isTrusted === false) return;
            if (isUpdatingGTranslate) return;
            const selectedLang = e.target.value;
            if (selectedLang) {
                lastUserLangTime = Date.now();
                const norm = normalizeLang(selectedLang);
                setCookie('wheelfy_lang', norm, 31536000);
                setGoogTransLang(norm);
                const langMap = { 'en': 'en|en', 'hu': 'en|hu', 'de': 'en|de' };
                const gtValue = langMap[norm] || `en|${norm}`;
                document.querySelectorAll('.gt_selector.notranslate').forEach(function(el) {
                    if (gtSelectHandler) el.removeEventListener('change', gtSelectHandler);
                    el.value = gtValue;
                    if (gtSelectHandler) setTimeout(function() { el.addEventListener('change', gtSelectHandler); }, 50);
                });
                document.querySelectorAll('.goog-te-combo').forEach(function(el) {
                    if (el !== e.target) { el.value = norm; }
                });
                applyGTranslateLang(norm);
            }
        };
        
        gtSelects.forEach(function(el) {
            if (gtSelectHandler) el.addEventListener('change', gtSelectHandler);
        });
        googSelects.forEach(function(el) {
            if (googSelectHandler) el.addEventListener('change', googSelectHandler);
        });

        // Link-based language switcher: tap/click on a language triggers translation (not on current-lang – that only opens dropdown)
        document.addEventListener('click', function(e) {
            const link = e.target && e.target.closest ? e.target.closest('.header-language-switcher .gtranslate_wrapper a.glink') : null;
            if (!link || isUpdatingGTranslate) return;
            if (link.classList.contains('gt-current-lang')) {
                e.preventDefault();
                return;
            }
            var lang = (link.getAttribute('data-lang') || '').trim();
            if (!lang && link.getAttribute('href')) {
                var href = (link.getAttribute('href') || '');
                var m = href.match(/googtrans\([^|]+\|([a-z]+)/i) || href.match(/\|([a-z]{2})/i);
                if (m) lang = m[1].toLowerCase();
            }
            if (!lang) {
                var text = (link.textContent || '').trim().toLowerCase();
                if (text === 'en' || text === 'english') lang = 'en';
                else if (text === 'hu' || text === 'hungarian') lang = 'hu';
                else if (text === 'de' || text === 'german') lang = 'de';
            }
            if (lang) {
                e.preventDefault();
                lastUserLangTime = Date.now();
                var norm = normalizeLang(lang.replace(/[)\s#].*$/, ''));
                setCookie('wheelfy_lang', norm, 31536000);
                setGoogTransLang(norm);
                applyGTranslateLang(norm);
                document.querySelectorAll('.header-language-switcher.is-open').forEach(function(s) { s.classList.remove('is-open'); });
            }
        }, true);

        // Mobile: tap on EN/current button or wrapper opens dropdown; tap outside closes it
        document.addEventListener('click', function(e) {
            var switcher = e.target && e.target.closest ? e.target.closest('.header-language-switcher') : null;
            if (!switcher) {
                document.querySelectorAll('.header-language-switcher.is-open').forEach(function(s) { s.classList.remove('is-open'); });
                return;
            }
            var wrapper = e.target.closest('.gtranslate_wrapper');
            var glink = e.target.closest('a.glink');
            if (glink && !glink.classList.contains('gt-current-lang')) return;
            if (wrapper || (glink && glink.classList.contains('gt-current-lang'))) {
                switcher.classList.toggle('is-open');
            }
        }, false);
    });

    // Header Dashboard Dropdown Toggle
    window.toggleHeaderDropdown = function(menuId) {
        const menu = document.getElementById(menuId);
        const icon = document.getElementById(menuId + '-icon');
        if (menu) {
            const isHidden = menu.classList.contains('hidden');
            // Close all other dropdowns first
            document.querySelectorAll('[id$="-menu"]').forEach(function(m) {
                if (m.id !== menuId) {
                    m.classList.add('hidden');
                }
            });
            // Toggle current menu
            if (isHidden) {
                menu.classList.remove('hidden');
                if (icon) {
                    icon.style.transform = 'rotate(180deg)';
                }
            } else {
                menu.classList.add('hidden');
                if (icon) {
                    icon.style.transform = 'rotate(0deg)';
                }
            }
        }
    };

    // Close header dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const headerMenu = document.getElementById('header-menu');
        const headerButton = e.target.closest('button[onclick*="toggleHeaderDropdown"]');
        if (headerMenu && !headerMenu.contains(e.target) && !headerButton) {
            headerMenu.classList.add('hidden');
            const icon = document.getElementById('header-menu-icon');
            if (icon) {
                icon.style.transform = 'rotate(0deg)';
            }
        }
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#' && href.length > 1) {
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });

    // Animate hero section elements immediately on page load
    const heroSection = document.querySelector('.hero-section-sticky, section:first-of-type');
    if (heroSection) {
        const heroElements = heroSection.querySelectorAll('[data-animate]');
        heroElements.forEach((el, index) => {
            setTimeout(() => {
                el.style.opacity = '1';
                el.classList.add('animate-fade-in-up');
            }, index * 200);
        });
    }

    // Add animation classes on scroll (simple intersection observer)
    if ('IntersectionObserver' in window) {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // Skip if already animated (hero section)
                    if (!entry.target.classList.contains('animate-fade-in-up')) {
                        entry.target.classList.add('animate-fade-in-up');
                    }
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Observe elements with data-animate attribute (excluding hero)
        document.querySelectorAll('[data-animate]').forEach(el => {
            // Only observe if not in hero section or already visible
            if (!heroSection || !heroSection.contains(el)) {
                observer.observe(el);
            }
        });

        // Auto-animate sections on scroll
        document.querySelectorAll('section').forEach(section => {
            if (section !== heroSection) {
                observer.observe(section);
            }
        });
    }

    // Close mobile menu when clicking on a link
    if (mobileMenu) {
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                closeMobileMenu();
            });
        });
    }

    // Close menu on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && mobileMenu && !mobileMenu.classList.contains('translate-x-full')) {
            closeMobileMenu();
        }
    });

    // Add smooth scroll behavior for all internal links
    document.querySelectorAll('a[href^="/"], a[href^="#"]').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href.startsWith('#')) {
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    const headerOffset = 80;
                    const elementPosition = target.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });

    // Add loading state to buttons (exclude form submit buttons)
    document.querySelectorAll('.button').forEach(button => {
        // Skip buttons that are form submit buttons or have specific IDs
        if (button.type === 'submit' || button.id === 'login-submit-btn' || button.id === 'register-submit-btn') {
            return;
        }
        
        button.addEventListener('click', function() {
            if (this.tagName === 'BUTTON' && !this.disabled && this.type !== 'submit') {
                const originalText = this.innerHTML;
                this.disabled = true;
                this.style.opacity = '0.7';
                
                setTimeout(() => {
                    this.disabled = false;
                    this.style.opacity = '1';
                }, 1000);
            }
        });
    });

    // Lazy load images
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        observer.unobserve(img);
                    }
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }

    // FAQ Accordion Functionality
    document.querySelectorAll('.faq-question').forEach(function(questionBtn) {
        questionBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const faqItem = this.closest('.faq-item');
            const answer = faqItem.querySelector('.faq-answer');
            const isActive = faqItem.classList.contains('active');
            
            // Close all FAQ items (optional: for accordion behavior where only one is open)
            // Uncomment the next 4 lines if you want accordion behavior (only one open at a time)
            // document.querySelectorAll('.faq-item').forEach(function(item) {
            //     item.classList.remove('active');
            //     item.querySelector('.faq-answer').classList.add('hidden');
            //     item.querySelector('.faq-question').setAttribute('aria-expanded', 'false');
            // });
            
            // Toggle current item
            if (isActive) {
                faqItem.classList.remove('active');
                answer.classList.add('hidden');
                this.setAttribute('aria-expanded', 'false');
            } else {
                faqItem.classList.add('active');
                answer.classList.remove('hidden');
                this.setAttribute('aria-expanded', 'true');
            }
        });
    });

})();

