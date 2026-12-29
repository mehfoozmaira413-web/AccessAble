/* =====================================
   ACCESSABLE - AUTH INTERACTIONS
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    // DARK / LIGHT MODE
    const themeButton = document.getElementById("themeToggle");

    function applyTheme(theme) {
        document.body.classList.toggle("dark-mode", theme === "dark");

        if (themeButton) {
            themeButton.textContent = theme === "dark" ? "☀️" : "🌙";
            themeButton.setAttribute(
                "aria-label",
                theme === "dark" ? "Switch to light mode" : "Switch to dark mode"
            );
        }
    }

    const savedTheme = localStorage.getItem("accessable-auth-theme") || "light";
    applyTheme(savedTheme);

    if (themeButton) {
        themeButton.addEventListener("click", function () {
            const isDark = document.body.classList.contains("dark-mode");
            const newTheme = isDark ? "light" : "dark";

            localStorage.setItem("accessable-auth-theme", newTheme);
            applyTheme(newTheme);
        });
    }

    // SHOW / HIDE PASSWORD
    document.querySelectorAll(".password-toggle").forEach(function (button) {

        button.addEventListener("click", function () {

            const input = button.parentElement.querySelector("input");

            if (!input) return;

            if (input.type === "password") {
                input.type = "text";
                button.textContent = "Hide";
            } else {
                input.type = "password";
                button.textContent = "Show";
            }

        });

    });

    // PAGE TRANSITION
    document.querySelectorAll("[data-auth-link]").forEach(function (link) {

        link.addEventListener("click", function (event) {

            const destination = link.getAttribute("href");

            if (!destination || destination.startsWith("#")) return;

            event.preventDefault();

            const wrapper = document.querySelector(".auth-wrapper");

            if (!wrapper) {
                window.location.href = destination;
                return;
            }

            wrapper.classList.add("page-leaving");

            setTimeout(function () {
                window.location.href = destination;
            }, 550);

        });

    });

    // FORM SUBMIT BUTTON FEEDBACK
    document.querySelectorAll(".auth-form").forEach(function (form) {

        form.addEventListener("submit", function () {

            const button = form.querySelector(".auth-submit");

            if (button) {
                button.style.opacity = "0.8";
                button.style.cursor = "wait";
            }

        });

    });

});