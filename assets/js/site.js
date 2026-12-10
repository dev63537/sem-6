const toggle = document.querySelector(".menu-toggle");
const navigation = document.querySelector(".main-nav");

if (toggle && navigation) {
    document.documentElement.classList.add("has-menu");
    function closeMenu() {
        toggle.setAttribute("aria-expanded", "false");
        navigation.classList.remove("is-open");
    }
    toggle.addEventListener("click", () => {
        if (toggle.getAttribute("aria-expanded") === "true") {
            closeMenu();
        } else {
            toggle.setAttribute("aria-expanded", "true");
            navigation.classList.add("is-open");
        }
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && navigation.classList.contains("is-open")) {
            closeMenu();
            toggle.focus();
        }
    });
}

const lightbox = document.querySelector(".lightbox");
if (lightbox && typeof lightbox.showModal === "function") {
    const lightboxImage = lightbox.querySelector("img");
    document.querySelectorAll("[data-lightbox]").forEach((link) => {
        link.addEventListener("click", (event) => {
            event.preventDefault();
            lightboxImage.src = link.href;
            lightboxImage.alt = link.querySelector("img").alt;
            lightbox.showModal();
        });
    });
    lightbox.querySelector("button").addEventListener("click", () => lightbox.close());
    lightbox.addEventListener("click", (event) => {
        if (event.target === lightbox) lightbox.close();
    });
}
