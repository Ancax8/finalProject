
document.addEventListener("DOMContentLoaded", function () {

    // =================================
    // NAVBAR USER
    // =================================

    const userMenu = document.querySelector(".user-navbar #menu");
    const userMain = document.querySelector(".user-navbar .main");
    const userSidebar = document.getElementById("userSidebar");
    const userSidebarOverlay = document.getElementById("userSidebarOverlay");
    const userSidebarClose = document.getElementById("userSidebarClose");

    const favoritMenu = document.getElementById("favoritMenu");
    const languageMenu = document.getElementById("userLanguageMenu")
        || document.getElementById("languageMenu");
    const helpMenu = document.getElementById("userHelpMenu")
        || document.getElementById("helpMenu");
    const languagePage = document.getElementById("languagePage");
    const closeLanguage = document.getElementById("closeLanguage");
    const languageStatus = document.getElementById("languageStatus");
    const languageChoices = document.querySelectorAll(".language-choice");
// DROPDOWN PROFILE USER
const profileTrigger = document.getElementById("profileTrigger");
const profileDropdown = document.getElementById("profileDropdown");
const profileMenuDropdown = document.getElementById("profileMenuDropdown");

if (profileTrigger && profileMenuDropdown) {
    profileTrigger.addEventListener("click", function (e) {
        e.stopPropagation();

        const sedangTerbuka = profileMenuDropdown.classList.toggle("show");

        profileTrigger.setAttribute(
            "aria-expanded",
            sedangTerbuka ? "true" : "false"
        );
    });

    // Tutup dropdown ketika klik di luar area profile
    document.addEventListener("click", function (e) {
        if (profileDropdown && !profileDropdown.contains(e.target)) {
            profileMenuDropdown.classList.remove("show");
            profileTrigger.setAttribute("aria-expanded", "false");
        }
    });

    // Tutup dropdown menggunakan tombol Escape
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            profileMenuDropdown.classList.remove("show");
            profileTrigger.setAttribute("aria-expanded", "false");
        }
    });
}
    // HAMBURGER USER: gunakan sidebar jika tersedia, dropdown hanya untuk navbar guest.
    if (userMenu && userSidebar && userSidebarOverlay) {
        let previousUserOverflow = "";

        function bukaSidebarUser() {
            previousUserOverflow = document.body.style.overflow;
            userMain?.classList.remove("show");
            userSidebar.classList.add("show");
            userSidebarOverlay.classList.add("show");
            userSidebar.setAttribute("aria-hidden", "false");
            userMenu.setAttribute("aria-expanded", "true");
            document.body.style.overflow = "hidden";
        }

        function tutupSidebarUser() {
            userSidebar.classList.remove("show");
            userSidebarOverlay.classList.remove("show");
            userSidebar.setAttribute("aria-hidden", "true");
            userMenu.setAttribute("aria-expanded", "false");
            document.body.style.overflow = previousUserOverflow;
        }

        userMenu.addEventListener("click", function () {
            if (userSidebar.classList.contains("show")) {
                tutupSidebarUser();
            } else {
                bukaSidebarUser();
            }
        });

        userSidebarClose?.addEventListener("click", tutupSidebarUser);
        userSidebarOverlay.addEventListener("click", tutupSidebarUser);
        document.getElementById("userFavoriteMenu")?.addEventListener("click", tutupSidebarUser);
        document.getElementById("userHelpMenu")?.addEventListener("click", tutupSidebarUser);
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && userSidebar.classList.contains("show")) {
                tutupSidebarUser();
            }
        });
    } else if (userMenu && userMain) {
        // Navbar guest belum memiliki sidebar; pertahankan dropdown yang sudah ada.
        userMenu.addEventListener("click", function () {
            userMain.classList.toggle("show");
        });
    }

    // MENU FAVORIT
    if (favoritMenu) {
        favoritMenu.addEventListener("click", function (e) {
            e.preventDefault();

            document.dispatchEvent(
                new CustomEvent("bukaFavorite")
            );
        });
    }

    // MENU HELP
    if (helpMenu) {
        helpMenu.addEventListener("click", function (e) {
            e.preventDefault();

            document.dispatchEvent(
                new CustomEvent("bukaHelp")
            );
        });
    }

    
// =================================
// NAVBAR ADMIN
// =================================

const adminMenu = document.getElementById("adminMenu");
const adminSidebar = document.getElementById("adminSidebar");
const sidebarOverlay = document.getElementById("sidebarOverlay");
const sidebarClose = document.getElementById("sidebarClose");

let previousAdminOverflow = "";

function bukaSidebarAdmin() {
    if (!adminMenu || !adminSidebar || !sidebarOverlay) return;

    previousAdminOverflow = document.body.style.overflow;

    adminSidebar.classList.add("show");
    sidebarOverlay.classList.add("show");

    document.body.style.overflow = "hidden";

    adminSidebar.setAttribute("aria-hidden", "false");
    adminMenu.setAttribute("aria-expanded", "true");
}

function tutupSidebarAdmin() {
    if (!adminSidebar || !sidebarOverlay) return;

    adminSidebar.classList.remove("show");
    sidebarOverlay.classList.remove("show");

    document.body.style.overflow = previousAdminOverflow;

    adminSidebar.setAttribute("aria-hidden", "true");
    adminMenu?.setAttribute("aria-expanded", "false");
}

// HAMBURGER
adminMenu?.addEventListener("click", function () {
    if (adminSidebar.classList.contains("show")) {
        tutupSidebarAdmin();
    } else {
        bukaSidebarAdmin();
    }
});

// TOMBOL X
sidebarClose?.addEventListener("click", tutupSidebarAdmin);

// OVERLAY
sidebarOverlay?.addEventListener("click", tutupSidebarAdmin);

// ESCAPE
document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
        tutupSidebarAdmin();
    }
});

    // =================================
    // SISTEM BAHASA USER
    // =================================

    function terapkanBahasa(bahasa) {
        bahasa = bahasa === "en" ? "en" : "id";
        document.documentElement.lang = bahasa;

        document.querySelectorAll("[data-id][data-en]").forEach(function (element) {
            element.textContent = element.getAttribute(
                bahasa === "en" ? "data-en" : "data-id"
            );
        });

        const pencarian = document.getElementById("pencarian");

        if (pencarian) {
            pencarian.placeholder = pencarian.getAttribute(
                bahasa === "en" ? "data-en" : "data-id"
            );
        }

        document.dispatchEvent(
            new CustomEvent("bahasaDiubah")
        );

        languageChoices.forEach(function (choice) {
            const selected = choice.dataset.language === bahasa;
            choice.setAttribute("aria-pressed", selected ? "true" : "false");
            choice.classList.toggle("selected", selected);
        });

        if (languageStatus) {
            languageStatus.textContent = bahasa === "en"
                ? "Language set to English."
                : "Bahasa diatur ke Bahasa Indonesia.";
        }
    }

    // MEMUAT BAHASA TERSIMPAN
    const bahasaTersimpan = localStorage.getItem("bahasa") || "id";

    terapkanBahasa(bahasaTersimpan);

    // MENU LANGUAGE
    if (languageMenu) {
        languageMenu.addEventListener("click", function (e) {
            e.preventDefault();
            if (!languagePage) {
                const bahasaBaru = (localStorage.getItem("bahasa") || "id") === "id" ? "en" : "id";
                localStorage.setItem("bahasa", bahasaBaru);
                terapkanBahasa(bahasaBaru);
                return;
            }
            languagePage.classList.add("show");
            languagePage.setAttribute("aria-hidden", "false");
            languagePage.querySelector(".language-choice.selected")?.focus();
        });
    }

    languageChoices.forEach(function (choice) {
        choice.addEventListener("click", function () {
            const bahasa = choice.dataset.language === "en" ? "en" : "id";
            localStorage.setItem("bahasa", bahasa);
            terapkanBahasa(bahasa);
        });
    });

    function tutupPemilihBahasa() {
        languagePage?.classList.remove("show");
        languagePage?.setAttribute("aria-hidden", "true");
    }

    closeLanguage?.addEventListener("click", tutupPemilihBahasa);
    languagePage?.addEventListener("click", function (event) {
        if (event.target === languagePage) tutupPemilihBahasa();
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && languagePage?.classList.contains("show")) {
            tutupPemilihBahasa();
        }
    });

});
