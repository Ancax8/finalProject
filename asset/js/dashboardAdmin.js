
// =================================
// SIDEBAR ADMIN
// =================================

const adminSidebar = document.getElementById("adminSidebar");
const sidebarClose = document.getElementById("sidebarClose");
const sidebarOverlay = document.getElementById("sidebarOverlay");

// Membuka sidebar
function openAdminSidebar() {
    adminSidebar?.classList.add("show");
    sidebarOverlay?.classList.add("show");
}

// Menutup sidebar
function closeAdminSidebar() {
    adminSidebar?.classList.remove("show");
    sidebarOverlay?.classList.remove("show");
}

sidebarClose?.addEventListener("click", closeAdminSidebar);
sidebarOverlay?.addEventListener("click", closeAdminSidebar);

// Menghubungkan tombol menu dari navbar jika tersedia.
// Selector disesuaikan dengan tombol menu navbar yang sudah ada.
const menuButtons = document.querySelectorAll(
    ".icon-list, #menuToggle, .menu-toggle, .admin-menu-toggle"
);

menuButtons.forEach(button => {
    button.addEventListener("click", function () {
        if (window.innerWidth <= 850) {
            openAdminSidebar();
        }
    });
});


// =================================
// FILTER KATEGORI PRODUK
// =================================

const filterButtons = document.querySelectorAll(".filter-btn");
const productCards = document.querySelectorAll(".admin-product-card");
const productSearch = document.getElementById("productSearch");
const productEmpty = document.getElementById("productEmpty");

let activeCategory = "Semua";

function filterProducts() {
    const keyword = productSearch.value.toLowerCase().trim();
    let visibleCount = 0;

    productCards.forEach(card => {
        const productName = card.dataset.name;
        const productCategory = card.dataset.category;

        const matchCategory =
            activeCategory === "Semua" ||
            productCategory === activeCategory;

        const matchSearch = productName.includes(keyword);

        const isVisible = matchCategory && matchSearch;

        card.style.display = isVisible ? "" : "none";

        if (isVisible) {
            visibleCount++;
        }
    });

    productEmpty.style.display =
        visibleCount === 0 ? "block" : "none";
}

// Klik filter kategori
filterButtons.forEach(button => {
    button.addEventListener("click", function () {
        filterButtons.forEach(item => {
            item.classList.remove("active");
        });

        this.classList.add("active");

        activeCategory = this.dataset.category;

        filterProducts();
    });
});

// Pencarian produk
productSearch?.addEventListener("input", filterProducts);


// ==========================================
// MODAL TAMBAH PRODUK
// ==========================================

document.addEventListener("DOMContentLoaded", function () {
    const tombolTambah = document.getElementById("addProductBtn");
    const modalProduk = document.getElementById("modalTambahProduk");
    const tombolTutup = document.getElementById("closeModalProduk");

    function tutupModal() {
        modalProduk?.classList.remove("show");
        document.body.style.overflow = "";
    }

    tombolTambah?.addEventListener("click", function () {
        modalProduk?.classList.add("show");
        document.body.style.overflow = "hidden";
    });

    tombolTutup?.addEventListener("click", tutupModal);

    modalProduk?.addEventListener("click", function (event) {
        if (event.target === modalProduk) {
            tutupModal();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            tutupModal();
        }
    });
});

// =================================
// TOMBOL EDIT, STATUS, DAN HAPUS
// =================================

document.querySelectorAll(".edit-product-btn").forEach(button => {
    button.addEventListener("click", function () {
        alert("Fitur edit produk akan kita integrasikan dengan database.");
    });
});

document.querySelectorAll(".product-status-form").forEach(form => {
    form.addEventListener("submit", function (event) {
        if (form.dataset.confirmed === "true") {
            return;
        }

        event.preventDefault();

        const productName = form.dataset.productName || "produk ini";
        const nextStatus = form.dataset.nextStatus === "aktif" ? "aktifkan" : "nonaktifkan";
        const pesan = `Yakin ingin me-${nextStatus} "${productName}"?`;

        if (typeof Swal === "undefined") {
            if (window.confirm(pesan)) {
                form.dataset.confirmed = "true";
                form.submit();
            }
            return;
        }

        Swal.fire({
            icon: "question",
            title: nextStatus === "aktifkan" ? "Aktifkan Produk?" : "Nonaktifkan Produk?",
            text: nextStatus === "aktifkan"
                ? `Produk "${productName}" akan ditampilkan kembali di katalog publik.`
                : `Produk "${productName}" tidak akan tampil atau bisa dibeli di katalog publik.`,
            showCancelButton: true,
            confirmButtonColor: nextStatus === "aktifkan" ? "#16a34a" : "#d97706",
            cancelButtonColor: "#64748b",
            confirmButtonText: nextStatus === "aktifkan" ? "Ya, Aktifkan" : "Ya, Nonaktifkan",
            cancelButtonText: "Batal"
        }).then(result => {
            if (result.isConfirmed) {
                form.dataset.confirmed = "true";
                form.submit();
            }
        });
    });
});

document.querySelectorAll(".product-delete-form").forEach(form => {
    form.addEventListener("submit", function (event) {
        if (form.dataset.confirmed === "true") {
            return;
        }

        event.preventDefault();

        const productName = form.dataset.productName || "produk ini";
        const pesan = `Yakin ingin menghapus permanen "${productName}"?`;

        if (typeof Swal === "undefined") {
            if (window.confirm(pesan)) {
                form.dataset.confirmed = "true";
                form.submit();
            }
            return;
        }

        Swal.fire({
            icon: "warning",
            title: "Hapus Produk Permanen?",
            text: `Produk "${productName}" akan dihapus permanen dari daftar barang, sedangkan riwayat transaksi yang sudah ada tetap tersimpan.`,
            showCancelButton: true,
            confirmButtonColor: "#dc2626",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Ya, Hapus",
            cancelButtonText: "Batal"
        }).then(result => {
            if (result.isConfirmed) {
                form.dataset.confirmed = "true";
                form.submit();
            }
        });
    });
});
