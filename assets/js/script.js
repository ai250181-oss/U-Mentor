/**
 * U-Mentor Shared Client Interactions
 * Accessible navigation toggles and inline edit helpers.
 */

document.addEventListener("DOMContentLoaded", function () {
    // Public mobile navbar toggle
    const publicToggle = document.getElementById("publicNavToggle");
    const publicLinks = document.getElementById("publicNavLinks");
    if (publicToggle && publicLinks) {
        publicToggle.addEventListener("click", function () {
            const expanded = publicToggle.getAttribute("aria-expanded") === "true";
            publicToggle.setAttribute("aria-expanded", String(!expanded));
            publicLinks.classList.toggle("open", !expanded);
        });
    }

    // Authenticated sidebar drawer toggle (mobile/tablet)
    const sidebarToggle = document.getElementById("sidebarToggle");
    const appSidebar = document.getElementById("appSidebar");
    const backdrop = document.getElementById("sidebarBackdrop");

    function closeSidebar() {
        if (!appSidebar || !sidebarToggle) return;
        appSidebar.classList.remove("open");
        sidebarToggle.setAttribute("aria-expanded", "false");
        if (backdrop) backdrop.hidden = true;
    }

    if (sidebarToggle && appSidebar) {
        sidebarToggle.addEventListener("click", function () {
            const isOpen = appSidebar.classList.contains("open");
            if (isOpen) {
                closeSidebar();
            } else {
                appSidebar.classList.add("open");
                sidebarToggle.setAttribute("aria-expanded", "true");
                if (backdrop) backdrop.hidden = false;
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener("click", closeSidebar);
    }

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSidebar();
        }
    });
});

/**
 * Toggle inline edit panel on Materials / Planner items
 */
function toggleEditPanel(panelId) {
    const el = document.getElementById(panelId);
    if (!el) return;
    const isHidden = el.hasAttribute("hidden");
    if (isHidden) {
        el.removeAttribute("hidden");
    } else {
        el.setAttribute("hidden", "");
    }
}
