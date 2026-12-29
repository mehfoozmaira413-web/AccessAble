/* =====================================================
   ABILITYHUB — INTERACTIVE EXPERIENCE
   Door Transitions | Custom Cursor | 3D Cards
   Changing Backgrounds | Animated Navigation
===================================================== */

document.addEventListener("DOMContentLoaded", () => {

    /* =========================================
       1. THEME SYSTEM
    ========================================= */

    const themeToggle = document.getElementById("themeToggle");
    const themeIcon = document.getElementById("themeIcon");
    const html = document.documentElement;

    const savedTheme = localStorage.getItem("abilityhub-theme") || "dark";

    html.setAttribute("data-theme", savedTheme);

    function updateThemeIcon() {
        if (!themeIcon) return;

        const currentTheme = html.getAttribute("data-theme");

        themeIcon.textContent =
            currentTheme === "dark" ? "☀" : "☾";
    }

    updateThemeIcon();

    if (themeToggle) {
        themeToggle.addEventListener("click", () => {

            const currentTheme = html.getAttribute("data-theme");

            const newTheme =
                currentTheme === "dark" ? "light" : "dark";

            html.setAttribute("data-theme", newTheme);

            localStorage.setItem("abilityhub-theme", newTheme);

            updateThemeIcon();

        });
    }


    /* =========================================
       2. SECTION BACKGROUND IMAGES
    ========================================= */

    const backgroundLayer = document.getElementById("backgroundLayer");

    const backgrounds = {

        home: [
            "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=2000&q=85"
        ],

        about: [
            "https://images.unsplash.com/photo-1521737711867-e3b97375f902?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=2000&q=85"
        ],

        experience: [
            "https://images.unsplash.com/photo-1587560699334-cc4ff634909a?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=2000&q=85"
        ],

        lab: [
            "https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=2000&q=85"
        ],

        learning: [
            "https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=2000&q=85"
        ],

        final: [
            "https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=2000&q=85",
            "https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=2000&q=85"
        ]

    };

    const backgroundIndexes = {};

    Object.keys(backgrounds).forEach(section => {
        backgroundIndexes[section] = 0;
    });

    let currentBackgroundSection = "home";
    let backgroundTimer;

    function changeBackground(section) {

        if (!backgroundLayer || !backgrounds[section]) return;

        currentBackgroundSection = section;

        const images = backgrounds[section];

        const imageIndex = backgroundIndexes[section];

        backgroundLayer.classList.add("background-changing");

        setTimeout(() => {

            backgroundLayer.style.setProperty(
                "--section-bg",
                `url("${images[imageIndex]}")`
            );

            backgroundLayer.classList.remove("background-changing");

        }, 350);

    }

    function rotateBackground() {

        const images = backgrounds[currentBackgroundSection];

        if (!images || images.length < 2) return;

        backgroundIndexes[currentBackgroundSection] =
            (backgroundIndexes[currentBackgroundSection] + 1) % images.length;

        changeBackground(currentBackgroundSection);

    }

    if (backgroundLayer) {

        changeBackground("home");

        backgroundTimer = setInterval(rotateBackground, 4500);

    }


    /* =========================================
       3. SECTION DETECTION
    ========================================= */

    const sections = document.querySelectorAll(
        "main section[id], section[id]"
    );

    const navLinks = document.querySelectorAll(
        ".nav-link"
    );

    function activateSection(sectionId) {

        if (!backgrounds[sectionId]) return;

        changeBackground(sectionId);

        navLinks.forEach(link => {

            const linkId = link.getAttribute("href");

            link.classList.toggle(
                "active",
                linkId === `#${sectionId}`
            );

        });

    }

    const sectionObserver = new IntersectionObserver(entries => {

        entries.forEach(entry => {

            if (entry.isIntersecting) {

                activateSection(entry.target.id);

            }

        });

    }, {
        threshold: 0.35
    });

    sections.forEach(section => {

        sectionObserver.observe(section);

    });


    /* =========================================
       4. DECORATIVE NAVIGATION ICONS
    ========================================= */

    const navigationIcons = {

        home: "⌂",
        about: "✧",
        assistive: "◈",
        experience: "◈",
        tools: "◈",
        lab: "⌘",
        accessibility: "⌘",
        learning: "✎"

    };

    navLinks.forEach(link => {

        const label = link.textContent.trim().toLowerCase();

        let icon = "✦";

        if (label.includes("home")) icon = navigationIcons.home;
        else if (label.includes("about")) icon = navigationIcons.about;
        else if (label.includes("assistive")) icon = navigationIcons.assistive;
        else if (label.includes("tool")) icon = navigationIcons.tools;
        else if (label.includes("lab")) icon = navigationIcons.lab;
        else if (label.includes("learning")) icon = navigationIcons.learning;

        if (!link.querySelector(".nav-icon")) {

            const iconElement = document.createElement("span");

            iconElement.className = "nav-icon";

            iconElement.textContent = icon;

            iconElement.setAttribute("aria-hidden", "true");

            link.prepend(iconElement);

        }

    });


    /* =========================================
       5. DECORATIVE ABILITYHUB BRAND
    ========================================= */

    const brand = document.querySelector(".brand");

    if (brand && !brand.querySelector(".brand-symbol")) {

        const existingText = brand.textContent.trim();

        brand.innerHTML = "";

        const symbol = document.createElement("span");

        symbol.className = "brand-symbol";

        symbol.textContent = "A";

        symbol.setAttribute("aria-hidden", "true");

        const name = document.createElement("span");

        name.className = "brand-name";

        name.innerHTML = 'Ability<span>Hub</span>';

        brand.appendChild(symbol);

        brand.appendChild(name);

    }


    /* =========================================
       6. 3D DOOR TRANSITION
    ========================================= */

    const door = document.createElement("div");

    door.className = "door-transition";

    door.setAttribute("aria-hidden", "true");

    door.innerHTML = `
        <div class="door-panel"></div>
        <div class="door-panel"></div>
    `;

    document.body.appendChild(door);

    let navigationLocked = false;

    function openDoor(callback) {

        if (navigationLocked) return;

        navigationLocked = true;

        door.classList.add("active");

        setTimeout(() => {

            if (callback) callback();

            door.classList.remove("active");

            setTimeout(() => {

                navigationLocked = false;

            }, 300);

        }, 650);

    }

    document.querySelectorAll("a[href]").forEach(link => {

        link.addEventListener("click", event => {

            const href = link.getAttribute("href");

            if (
                !href ||
                href.startsWith("javascript:") ||
                href.startsWith("mailto:") ||
                href.startsWith("tel:") ||
                link.target === "_blank" ||
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            let destination;

            try {

                destination = new URL(href, window.location.href);

            } catch {

                return;

            }

            if (destination.origin !== window.location.origin) return;

            const samePage =
                destination.pathname === window.location.pathname &&
                destination.search === window.location.search;

            event.preventDefault();

            openDoor(() => {

                if (samePage && destination.hash) {

                    const target = document.querySelector(destination.hash);

                    if (target) {

                        target.scrollIntoView({
                            behavior: "smooth",
                            block: "start"
                        });

                        history.pushState(null, "", destination.hash);

                    }

                } else {

                    window.location.href = destination.href;

                }

            });

        });

    });


    /* =========================================
       7. CUSTOM ANIMATED CURSOR
    ========================================= */

    const canUseCustomCursor =
        window.matchMedia("(pointer: fine)").matches;

    if (canUseCustomCursor) {

        document.body.classList.add("custom-cursor");

        const cursorDot = document.createElement("div");

        cursorDot.className = "cursor-dot";

        const cursorRing = document.createElement("div");

        cursorRing.className = "cursor-ring";

        document.body.appendChild(cursorDot);

        document.body.appendChild(cursorRing);

        let mouseX = 0;
        let mouseY = 0;

        let ringX = 0;
        let ringY = 0;

        document.addEventListener("mousemove", event => {

            mouseX = event.clientX;

            mouseY = event.clientY;

            cursorDot.style.left = `${mouseX}px`;

            cursorDot.style.top = `${mouseY}px`;

        });

        function animateCursor() {

            ringX += (mouseX - ringX) * 0.15;

            ringY += (mouseY - ringY) * 0.15;

            cursorRing.style.left = `${ringX}px`;

            cursorRing.style.top = `${ringY}px`;

            requestAnimationFrame(animateCursor);

        }

        animateCursor();

        document.addEventListener("mouseover", event => {

            const interactive = event.target.closest(
                "a, button, .experience-panel, .monitor-data > div, .learning-symbol"
            );

            cursorRing.classList.toggle(
                "cursor-hover",
                Boolean(interactive)
            );

        });

        document.addEventListener("mousedown", () => {

            cursorRing.classList.add("cursor-click");

        });

        document.addEventListener("mouseup", () => {

            cursorRing.classList.remove("cursor-click");

        });

    }


    /* =========================================
       8. EXPANDING ASSISTIVE TOOL PANELS
    ========================================= */

    const panels = document.querySelectorAll(".experience-panel");

    panels.forEach(panel => {

        panel.setAttribute("tabindex", "0");

        panel.setAttribute("role", "button");

        panel.setAttribute("aria-pressed", "false");

        function activatePanel() {

            panels.forEach(otherPanel => {

                const isActive = otherPanel === panel;

                otherPanel.classList.toggle("active", isActive);

                otherPanel.setAttribute(
                    "aria-pressed",
                    String(isActive)
                );

            });

        }

        panel.addEventListener("mouseenter", activatePanel);

        panel.addEventListener("focus", activatePanel);

        panel.addEventListener("click", activatePanel);

        panel.addEventListener("keydown", event => {

            if (event.key === "Enter" || event.key === " ") {

                event.preventDefault();

                activatePanel();

            }

        });

    });


    /* =========================================
       9. SCROLL REVEAL ANIMATIONS
    ========================================= */

    const revealElements = document.querySelectorAll(".reveal");

    const revealObserver = new IntersectionObserver(entries => {

        entries.forEach(entry => {

            if (entry.isIntersecting) {

                entry.target.classList.add("visible");

                revealObserver.unobserve(entry.target);

            }

        });

    }, {
        threshold: 0.12
    });

    revealElements.forEach(element => {

        revealObserver.observe(element);

    });


    /* =========================================
       10. MOBILE NAVIGATION
    ========================================= */

    const mobileMenu = document.getElementById("mobileMenu");

    const navLinksContainer = document.getElementById("navLinks");

    if (mobileMenu && navLinksContainer) {

        mobileMenu.setAttribute("aria-expanded", "false");

        mobileMenu.addEventListener("click", () => {

            const isOpen =
                navLinksContainer.classList.toggle("mobile-open");

            mobileMenu.setAttribute(
                "aria-expanded",
                String(isOpen)
            );

            mobileMenu.textContent = isOpen ? "✕" : "☰";

        });

        navLinksContainer.querySelectorAll("a").forEach(link => {

            link.addEventListener("click", () => {

                navLinksContainer.classList.remove("mobile-open");

                mobileMenu.setAttribute("aria-expanded", "false");

                mobileMenu.textContent = "☰";

            });

        });

    }


    /* =========================================
       11. NAVBAR SCROLL EFFECT
    ========================================= */

    const navigation = document.getElementById("navigation");

    function updateNavbar() {

        if (!navigation) return;

        navigation.classList.toggle(
            "scrolled",
            window.scrollY > 40
        );

    }

    window.addEventListener("scroll", updateNavbar);

    updateNavbar();


    /* =========================================
       12. 3D HERO INTERACTION
    ========================================= */

    const heroVisual = document.querySelector(".hero-right");

    const visualObject = document.querySelector(".visual-object");

    if (heroVisual && visualObject && canUseCustomCursor) {

        heroVisual.addEventListener("mousemove", event => {

            const rect = heroVisual.getBoundingClientRect();

            const x = (event.clientX - rect.left) / rect.width;

            const y = (event.clientY - rect.top) / rect.height;

            const rotateY = (x - 0.5) * 15;

            const rotateX = (0.5 - y) * 15;

            visualObject.style.transform = `
                perspective(1000px)
                rotateX(${rotateX}deg)
                rotateY(${rotateY}deg)
                translateZ(15px)
            `;

        });

        heroVisual.addEventListener("mouseleave", () => {

            visualObject.style.transform = "";

        });

    }


    /* =========================================
       13. CURRENT YEAR
    ========================================= */

    const currentYear = document.getElementById("currentYear");

    if (currentYear) {

        currentYear.textContent = new Date().getFullYear();

    }


    /* =========================================
       14. SMOOTH SECTION LINKS
    ========================================= */

    document.querySelectorAll('a[href^="#"]').forEach(link => {

        link.addEventListener("click", () => {

            const targetId = link.getAttribute("href");

            if (targetId === "#") return;

            const target = document.querySelector(targetId);

            if (target) {

                target.classList.remove("section-enter");

                void target.offsetWidth;

                target.classList.add("section-enter");

            }

        });

    });


    console.log("AbilityHub interactive experience loaded successfully!");

}); 
