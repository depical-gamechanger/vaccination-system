/* =============================================================
   VaxiCare - Front-end interactions (v2 Final)
   - Light / dark theme toggle (persisted + cross-tab sync)
   - Animated stat counters
   - Scroll reveal animations
   - Sidebar / navbar, tabs, modals, live search, confirms
   - Auto-dismiss flash messages
   No dependencies.
   ============================================================= */
(function () {
    "use strict";

    var root = document.documentElement;

    /* ---------------------------------------------------------
     * 1. THEME TOGGLE (light / dark)
     * ------------------------------------------------------- */
    function applyTheme(theme) {
        root.setAttribute("data-theme", theme);
        try { localStorage.setItem("vms-theme", theme); } catch (e) { /* private mode */ }
        document.querySelectorAll("[data-theme-toggle]").forEach(function (btn) {
            btn.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
            btn.setAttribute("title", theme === "dark" ? "Light theme" : "Dark theme");
        });
    }

    document.querySelectorAll("[data-theme-toggle]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
            applyTheme(next);
        });
    });

    /* Keep every open tab in sync when the theme changes. */
    window.addEventListener("storage", function (e) {
        if (e.key === "vms-theme" && e.newValue) {
            root.setAttribute("data-theme", e.newValue);
        }
    });

    /* ---------------------------------------------------------
     * 2. MOBILE NAVIGATION (public pages)
     * ------------------------------------------------------- */
    var burger = document.getElementById("navBurger");
    var navLinks = document.getElementById("navLinks");
    if (burger && navLinks) {
        burger.addEventListener("click", function () {
            navLinks.classList.toggle("open");
        });
        navLinks.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () { navLinks.classList.remove("open"); });
        });
    }

    /* ---------------------------------------------------------
     * 3. SIDEBAR (dashboard)
     * ------------------------------------------------------- */
    var sideBurger = document.getElementById("sideBurger");
    var sidebar = document.getElementById("sidebar");
    var scrim = document.getElementById("sidebarScrim");

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove("open");
        if (scrim) scrim.classList.remove("show");
    }
    function toggleSidebar() {
        if (!sidebar) return;
        sidebar.classList.toggle("open");
        if (scrim) scrim.classList.toggle("show", sidebar.classList.contains("open"));
    }
    if (sideBurger) sideBurger.addEventListener("click", toggleSidebar);
    if (scrim) scrim.addEventListener("click", closeSidebar);
    window.addEventListener("keydown", function (e) { if (e.key === "Escape") closeSidebar(); });

    /* ---------------------------------------------------------
     * 4. ROLE TABS (login / register)
     * ------------------------------------------------------- */
    document.querySelectorAll("[data-tab]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var group = btn.getAttribute("data-tab-group");
            var target = btn.getAttribute("data-tab");

            document.querySelectorAll('[data-tab-group="' + group + '"]').forEach(function (b) {
                b.classList.toggle("active", b === btn);
            });
            document.querySelectorAll('[data-panel-group="' + group + '"]').forEach(function (p) {
                p.classList.toggle("active", p.getAttribute("data-panel") === target);
            });

            var input = document.getElementById("tab_input_" + group);
            if (input) input.value = target;
        });
    });

    /* ---------------------------------------------------------
     * 5. MODALS
     * ------------------------------------------------------- */
    function openModal(id) {
        var m = document.getElementById(id);
        if (!m) return;
        m.classList.add("open");
        document.body.style.overflow = "hidden";
        var focusable = m.querySelector("input, select, textarea, button");
        if (focusable) setTimeout(function () { focusable.focus(); }, 60);
    }
    function closeModal(id) {
        var m = document.getElementById(id);
        if (!m) return;
        m.classList.remove("open");
        document.body.style.overflow = "";
    }
    function closeAllModals() {
        document.querySelectorAll(".modal.open").forEach(function (m) {
            m.classList.remove("open");
        });
        document.body.style.overflow = "";
    }

    document.querySelectorAll("[data-modal-open]").forEach(function (el) {
        el.addEventListener("click", function (e) {
            e.preventDefault();
            openModal(el.getAttribute("data-modal-open"));
        });
    });
    document.querySelectorAll("[data-modal-close]").forEach(function (el) {
        el.addEventListener("click", function () {
            closeModal(el.getAttribute("data-modal-close"));
        });
    });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") closeAllModals();
    });

    /* ---------------------------------------------------------
     * 6. LIVE SEARCH (filters table rows instantly)
     * ------------------------------------------------------- */
    document.querySelectorAll("[data-search-target]").forEach(function (input) {
        input.addEventListener("input", function () {
            var selector = input.getAttribute("data-search-target");
            var q = input.value.trim().toLowerCase();
            document.querySelectorAll(selector).forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(q) === -1 ? "none" : "";
            });
        });
    });

    /* ---------------------------------------------------------
     * 7. CONFIRM DIALOGS (destructive actions)
     * ------------------------------------------------------- */
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!window.confirm(form.getAttribute("data-confirm"))) e.preventDefault();
        });
    });
    document.querySelectorAll("[data-confirm-click]").forEach(function (el) {
        el.addEventListener("click", function (e) {
            if (!window.confirm(el.getAttribute("data-confirm-click"))) e.preventDefault();
        });
    });

    /* ---------------------------------------------------------
     * 8. AUTO-DISMISS FLASH MESSAGES
     * ------------------------------------------------------- */
    window.setTimeout(function () {
        document.querySelectorAll(".alert").forEach(function (a) {
            a.style.transition = "opacity .4s, transform .4s";
            a.style.opacity = "0";
            a.style.transform = "translateY(-8px)";
            window.setTimeout(function () { a.remove(); }, 430);
        });
    }, 5200);

    /* ---------------------------------------------------------
     * 9. SCROLL REVEAL (public landing sections)
     * ------------------------------------------------------- */
    var revealTargets = document.querySelectorAll(
        ".hero-visual, .stats-strip .stat-box, .feature-card, .step, .hospital-card, .cta-band"
    );
    if (revealTargets.length && "IntersectionObserver" in window) {
        revealTargets.forEach(function (el, i) {
            el.classList.add("reveal");
            el.style.transitionDelay = ((i % 6) * 70) + "ms";
        });
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("in");
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
        revealTargets.forEach(function (el) { revealObserver.observe(el); });
    }

    /* ---------------------------------------------------------
     * 10. ANIMATED STAT COUNTERS
     * ------------------------------------------------------- */
    function animateCount(el) {
        var raw = (el.textContent || "").trim();
        var match = raw.match(/^([^\d]*)(\d+(?:\.\d+)?)(.*)$/);
        if (!match) return;

        var prefix = match[1];
        var target = parseFloat(match[2]);
        var suffix = match[3];
        var decimals = (match[2].split(".")[1] || "").length;
        var duration = 950;
        var start = null;

        function easeOutCubic(t) { return 1 - Math.pow(1 - t, 3); }

        function frame(ts) {
            if (start === null) start = ts;
            var progress = Math.min((ts - start) / duration, 1);
            var value = target * easeOutCubic(progress);
            el.textContent = prefix + value.toFixed(decimals) + suffix;
            if (progress < 1) {
                requestAnimationFrame(frame);
            } else {
                el.textContent = prefix + target.toFixed(decimals) + suffix;
            }
        }
        requestAnimationFrame(frame);
    }

    var counters = document.querySelectorAll(".stat-num");
    if (counters.length && "IntersectionObserver" in window) {
        var countObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCount(entry.target);
                    countObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { countObserver.observe(el); });
    }

    /* ---------------------------------------------------------
     * 11. INLINE EDIT MODAL HELPER
     * ------------------------------------------------------- */
    document.querySelectorAll("[data-edit-json]").forEach(function (el) {
        el.addEventListener("click", function () {
            var data = JSON.parse(el.getAttribute("data-edit-json"));
            var form = document.getElementById(el.getAttribute("data-edit-form"));
            if (!form) return;
            Object.keys(data).forEach(function (key) {
                var field = form.elements.namedItem(key);
                if (field) field.value = data[key];
            });
            var title = form.querySelector("[data-modal-title]");
            if (title) title.textContent = "Edit record";
            openModal(el.getAttribute("data-modal-target"));
        });
    });
})();
