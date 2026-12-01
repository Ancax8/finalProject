
document.addEventListener("DOMContentLoaded", function () {

    // =========================================
    // ELEMEN DASHBOARD SUPER ADMIN
    // =========================================
    const menuToggle = document.getElementById("superMenuToggle");
    const menu = document.getElementById("superMenu");
    const welcome = document.getElementById("superDashboardWelcome");

    const tabs = document.querySelectorAll(".super-feature-tab");
    const menuItems = document.querySelectorAll(".super-menu-item");
    const panels = document.querySelectorAll(".super-feature-panel");


    // =========================================
    // SIDEBAR
    // =========================================
    function bukaMenuSuper() {
        if (!menu || !menuToggle) return;

        menu.classList.add("show");
        menuToggle.setAttribute("aria-expanded", "true");
    }

    function tutupMenuSuper() {
        if (!menu || !menuToggle) return;

        menu.classList.remove("show");
        menuToggle.setAttribute("aria-expanded", "false");
    }


    // =========================================
    // PERGANTIAN KONTEN FITUR
    // =========================================
    function aktifkanFitur(target) {

        // Jika dashboard dipilih, tampilkan halaman sambutan.
        const diDashboard = target === "dashboard";

        if (welcome) {
            welcome.hidden = !diDashboard;
        }

        // Atur kartu menu fitur.
        tabs.forEach(function (tab) {

            const aktif = tab.dataset.target === target;

            tab.classList.toggle("active", aktif);
            tab.setAttribute(
                "aria-selected",
                aktif ? "true" : "false"
            );

        });

        // Atur menu sidebar.
        menuItems.forEach(function (item) {

            const aktif = item.dataset.target === target;

            item.classList.toggle("active", aktif);
            item.setAttribute(
                "aria-current",
                aktif ? "page" : "false"
            );

        });

        // Tampilkan HANYA panel yang dipilih.
        panels.forEach(function (panel) {

            const aktif =
                !diDashboard &&
                panel.dataset.panel === target;

            panel.hidden = !aktif;
            panel.classList.toggle("active", aktif);

        });

        // Tutup sidebar setelah memilih menu.
        tutupMenuSuper();
    }


    // =========================================
    // KLIK KARTU FITUR
    // =========================================
    tabs.forEach(function (tab) {

        tab.addEventListener("click", function () {

            const target = tab.dataset.target;

            aktifkanFitur(target);

        });

    });


    // =========================================
    // KLIK MENU SIDEBAR
    // =========================================
    menuItems.forEach(function (item) {

        item.addEventListener("click", function (event) {

            event.preventDefault();

            const target = item.dataset.target;

            aktifkanFitur(target);

        });

    });


    // =========================================
    // TOMBOL HAMBURGER
    // =========================================
    if (menuToggle) {

        menuToggle.addEventListener("click", function () {

            if (menu && menu.classList.contains("show")) {
                tutupMenuSuper();
            } else {
                bukaMenuSuper();
            }

        });

    }


    // Klik di luar sidebar untuk menutupnya.
    document.addEventListener("click", function (event) {

        if (
            menu &&
            menuToggle &&
            !menu.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {
            tutupMenuSuper();
        }

    });


    // =========================================
    // TOMBOL ESCAPE
    // =========================================
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {

            tutupMenuSuper();

            document.querySelectorAll(".modal.active").forEach(function (modal) {
                window.closeModal(modal.id);
            });

        }

    });


    // =========================================
    // PENCARIAN BARANG
    // =========================================
    const searchProduk = document.getElementById("searchProduk");
    const barisProduk = document.querySelectorAll(
        "#bodyProduk .baris-produk"
    );

    if (searchProduk) {

        searchProduk.addEventListener("input", function () {

            const kataKunci = this.value
                .trim()
                .toLocaleLowerCase("id");

            barisProduk.forEach(function (baris) {

                const nama = baris.querySelector(".nama-produk");

                const cocok = nama &&
                    nama.textContent
                        .toLocaleLowerCase("id")
                        .includes(kataKunci);

                baris.hidden = !cocok;

            });

        });

    }


    // =========================================
    // PENCARIAN PENGGUNA
    // =========================================
    const searchPengguna = document.getElementById("searchPengguna");

    if (searchPengguna) {

        searchPengguna.addEventListener("input", function () {

            const kata = this.value.toLowerCase().trim();

            document.querySelectorAll(".baris-pengguna").forEach(function (baris) {

                const nama = baris.cells[1]?.textContent.toLowerCase() || "";
                const email = baris.cells[2]?.textContent.toLowerCase() || "";
                const username = baris.cells[3]?.textContent.toLowerCase() || "";
                const role = baris.cells[4]?.textContent.toLowerCase() || "";

                const cocok =
                    nama.includes(kata) ||
                    email.includes(kata) ||
                    username.includes(kata) ||
                    role.includes(kata);

                baris.style.display = cocok ? "" : "none";

            });

        });

    }


    // =========================================
    // MODAL TAMBAH PRODUK / TAMBAH USER / EDIT
    // =========================================
    window.openModal = function (id) {

        const modal = document.getElementById(id);

        if (!modal) return;

        modal.classList.add("active");
        document.body.style.overflow = "hidden";

    };


    window.closeModal = function (id) {

        const modal = document.getElementById(id);

        if (!modal) return;

        modal.classList.remove("active");

        if (!document.querySelector(".modal.active")) {
            document.body.style.overflow = "";
        }

    };


    window.switchModalContent = function (type) {

        const produk = document.getElementById("kontenAddProduk");
        const user = document.getElementById("kontenAddUser");

        if (produk) {
            produk.style.display = type === "produk" ? "block" : "none";
        }

        if (user) {
            user.style.display = type === "user" ? "block" : "none";
        }

        window.openModal("modalForm");

    };


    window.tutupModal = function () {
        window.closeModal("modalForm");
    };


    // Klik area luar modal untuk menutup.
    document.querySelectorAll(".modal").forEach(function (modal) {

        modal.addEventListener("click", function (event) {

            if (event.target === modal) {
                window.closeModal(modal.id);
            }

        });

    });


    // =========================================
    // TAMPILAN AWAL DASHBOARD
    // =========================================
    // CRUD Barang ditampilkan saat halaman pertama dibuka.
    aktifkanFitur("barang");

});


// =========================================
// FORM EDIT BARANG
// =========================================
function bukaEditBarang(button) {

    document.getElementById("edit_id_barang").value =
        button.dataset.id;

    document.getElementById("edit_barang").value =
        button.dataset.nama;

    document.getElementById("edit_jumlah").value =
        button.dataset.stok;

    document.getElementById("edit_harga").value =
        button.dataset.harga;

    document.getElementById("edit_id_kategori").value =
        button.dataset.kategori;

    document.getElementById("edit_deskripsi").value =
        button.dataset.deskripsi;

    openModal("modalEditBarang");

}
