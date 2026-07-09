// Light and Dark Mode dynamic selector
document.addEventListener("DOMContentLoaded", () => {
    const toggleBtn = document.getElementById("themeToggleBtn");
    if (toggleBtn) {
        toggleBtn.addEventListener("click", () => {
            document.body.classList.toggle("dark-mode");
            const isDark = document.body.classList.contains("dark-mode");
            localStorage.setItem("theme_preference", isDark ? "dark" : "light");
            toggleBtn.innerHTML = isDark ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon"></i>';
        });

        if (localStorage.getItem("theme_preference") === "dark") {
            document.body.classList.add("dark-mode");
            toggleBtn.innerHTML = '<i class="bi bi-sun"></i>';
        }
    }
});
