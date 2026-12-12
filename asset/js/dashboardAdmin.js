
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
    const formProduk = document.getElementById("formProdukAdmin");
    const tombolSimpan = document.getElementById("tombolSimpanProduk");
    const pilihKategori = document.getElementById("kategori");
    const inputGambar = document.getElementById("gambar");
    const gambarSaatIni = document.getElementById("gambarProdukSaatIni");
    const previewGambar = document.getElementById("previewGambarProduk");
    const namaGambarSaatIni = document.getElementById("namaGambarProdukSaatIni");
    const bantuanGambar = document.getElementById("bantuanGambarProduk");
    const idProdukEdit = document.getElementById("edit_id_barang");
    const judulModal = document.getElementById("judulModalProduk");
    const deskripsiModal = document.getElementById("deskripsiModalProduk");

    const fieldProduk = [
        { id: "nama_barang", tambah: "nama_barang", edit: "edit_barang" },
        { id: "stok_barang", tambah: "stok_barang", edit: "edit_jumlah" },
        { id: "harga_barang", tambah: "harga_barang", edit: "edit_harga" },
        { id: "kategori", tambah: "kategori", edit: "edit_id_kategori" },
        { id: "deskripsi", tambah: "deskripsi", edit: "edit_deskripsi" },
        { id: "gambar", tambah: "gambar", edit: "edit_gambar" }
    ];

    function aturModeForm(mode, data = {}) {
        const sedangEdit = mode === "edit";
        pilihKategori?.querySelectorAll("option[data-current-only]").forEach(option => option.remove());
        formProduk?.reset();
        fieldProduk.forEach(field => {
            const input = document.getElementById(field.id);
            if (input) input.name = sedangEdit ? field.edit : field.tambah;
        });

        if (idProdukEdit) idProdukEdit.value = sedangEdit ? data.id : "";
        if (judulModal) judulModal.textContent = sedangEdit ? "Edit Produk" : "Tambah Produk";
        if (deskripsiModal) {
            deskripsiModal.textContent = sedangEdit
                ? "Perbarui informasi produk yang dipilih."
                : "Masukkan informasi produk baru ke dalam katalog.";
        }
        if (tombolSimpan) {
            tombolSimpan.name = sedangEdit ? "edit_produk" : "tambah";
            tombolSimpan.innerHTML = sedangEdit
                ? '<i class="ph ph-floppy-disk"></i> Simpan Perubahan'
                : '<i class="ph ph-floppy-disk"></i> Simpan Produk';
        }
        if (inputGambar) inputGambar.required = !sedangEdit;
        if (bantuanGambar) {
            bantuanGambar.textContent = sedangEdit
                ? "Pilih gambar baru jika ingin mengganti gambar saat ini. Maksimal 2 MB."
                : "Format JPG, JPEG, PNG, atau WEBP.";
        }
        if (gambarSaatIni) gambarSaatIni.hidden = true;

        if (!sedangEdit) return;

        document.getElementById("nama_barang").value = data.nama || "";
        document.getElementById("stok_barang").value = data.stok || "0";
        document.getElementById("harga_barang").value = data.harga || "0";
        document.getElementById("deskripsi").value = data.deskripsi || "";

        if (pilihKategori && data.kategori) {
            let optionKategori = Array.from(pilihKategori.options).find(option => option.value === String(data.kategori));
            if (!optionKategori) {
                optionKategori = new Option((data.namaKategori || "Kategori saat ini") + " (kategori saat ini)", data.kategori);
                optionKategori.dataset.currentOnly = "true";
                pilihKategori.add(optionKategori);
            }
            pilihKategori.value = String(data.kategori);
        }

        if (data.gambar && gambarSaatIni && previewGambar) {
            previewGambar.src = "asset/gambar/produk/" + encodeURIComponent(data.gambar);
            previewGambar.onerror = function () { gambarSaatIni.hidden = true; };
            if (namaGambarSaatIni) namaGambarSaatIni.textContent = data.gambar;
            gambarSaatIni.hidden = false;
        }
    }

    function tutupModal() {
        modalProduk?.classList.remove("show");
        document.body.style.overflow = "";
    }

    tombolTambah?.addEventListener("click", function () {
        aturModeForm("tambah");
        modalProduk?.classList.add("show");
        document.body.style.overflow = "hidden";
    });

    document.querySelectorAll(".edit-product-btn").forEach(button => {
        button.addEventListener("click", function () {
            aturModeForm("edit", {
                id: button.dataset.id,
                nama: button.dataset.nama,
                stok: button.dataset.stok,
                harga: button.dataset.harga,
                kategori: button.dataset.kategori,
                namaKategori: button.dataset.namaKategori,
                deskripsi: button.dataset.deskripsi,
                gambar: button.dataset.gambar
            });
            modalProduk?.classList.add("show");
            document.body.style.overflow = "hidden";
        });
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
