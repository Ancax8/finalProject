
document.addEventListener("DOMContentLoaded", function () {



    // =================================
    // FILTER KATEGORI PRODUK
    // =================================

    const filterButtons = document.querySelectorAll(".filter-btn");
    const productCards = document.querySelectorAll(".admin-product-card");
    const productSearch = document.getElementById("productSearch");
    const productEmpty = document.getElementById("productEmpty");

    let activeCategory = "Semua";

    function filterProducts() {
        const keyword = (productSearch?.value || "").toLowerCase().trim();
        let visibleCount = 0;

        productCards.forEach(card => {
            const productName = (card.dataset.name || "").toLowerCase();
            const productCategory = card.dataset.category || "";

            const matchCategory =
                activeCategory === "Semua" ||
                productCategory === activeCategory;

            const matchSearch = productName.includes(keyword);
            const isVisible = matchCategory && matchSearch;

            card.style.display = isVisible ? "" : "none";

            if (isVisible) visibleCount++;
        });

        if (productEmpty) {
            productEmpty.style.display =
                visibleCount === 0 ? "block" : "none";
        }
    }

    filterButtons.forEach(button => {
        button.addEventListener("click", function () {
            filterButtons.forEach(item => item.classList.remove("active"));

            this.classList.add("active");
            activeCategory = this.dataset.category || "Semua";

            filterProducts();
        });
    });

    productSearch?.addEventListener("input", filterProducts);


    // =================================
    // MODAL TAMBAH DAN EDIT PRODUK
    // =================================

    const tombolTambah = document.getElementById("addProductBtn");
    const tombolTutup = document.getElementById("closeModalProduk");
    const modalProduk = document.getElementById("modalTambahProduk");
    const adminSidebar = document.getElementById("adminSidebar");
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

    function updateBodyScroll() {
        document.body.style.overflow = modalProduk?.classList.contains("show") ? "hidden" : "";
    }

    ["nama_barang", "deskripsi"].forEach(function (id) {
        const input = document.getElementById(id);
        const penghitung = document.getElementById(id === "nama_barang" ? "hitungNamaBarangAdmin" : "hitungDeskripsiProdukAdmin");
        if (!input) return;

        const batas = Number(input.dataset.maxlength);
        if (!Number.isFinite(batas) || batas <= 0) return;

        function perbaruiHitungan() {
            const panjang = Array.from(input.value).length;
            if (penghitung) penghitung.textContent = panjang + "/" + batas + " karakter";
            if (panjang > batas && input.dataset.peringatanBatas !== "1") {
                input.dataset.peringatanBatas = "1";
                const namaField = id === "nama_barang" ? "Nama barang" : "Deskripsi";
                const pesan = namaField + " melebihi batas maksimal " + batas + " karakter.";
                if (window.Swal) {
                    Swal.fire({ icon: "warning", title: "Batas karakter terlampaui", text: pesan });
                } else {
                    window.alert(pesan);
                }
            } else if (panjang <= batas) {
                input.dataset.peringatanBatas = "0";
            }
        }

        input.addEventListener("input", perbaruiHitungan);
        input.addEventListener("change", perbaruiHitungan);
        perbaruiHitungan();
    });

    formProduk?.addEventListener("submit", function (event) {
        const inputTerlaluPanjang = ["nama_barang", "deskripsi"].find(function (id) {
            const input = document.getElementById(id);
            const batas = Number(input?.dataset.maxlength);
            return input && Number.isFinite(batas) && batas > 0 && Array.from(input.value).length > batas;
        });
        if (!inputTerlaluPanjang) return;

        event.preventDefault();
        const input = document.getElementById(inputTerlaluPanjang);
        const namaField = inputTerlaluPanjang === "nama_barang" ? "Nama barang" : "Deskripsi";
        const pesan = namaField + " melebihi batas maksimal " + input.dataset.maxlength + " karakter.";
        if (window.Swal) {
            Swal.fire({ icon: "warning", title: "Batas karakter terlampaui", text: pesan });
        } else {
            window.alert(pesan);
        }
        input.focus();
    });

    function aturModeForm(mode, data = {}) {
        if (!formProduk) return;

        const sedangEdit = mode === "edit";

        pilihKategori?.querySelectorAll("option[data-current-only]")
            .forEach(option => option.remove());

        formProduk.reset();
        ["nama_barang", "deskripsi"].forEach(function (id) {
            document.getElementById(id)?.dispatchEvent(new Event("input", { bubbles: true }));
        });

        fieldProduk.forEach(field => {
            const input = document.getElementById(field.id);
            if (input) {
                input.name = sedangEdit ? field.edit : field.tambah;
            }
        });

        if (idProdukEdit) {
            idProdukEdit.value = sedangEdit ? data.id || "" : "";
        }

        if (judulModal) {
            judulModal.textContent = sedangEdit ? "Edit Produk" : "Tambah Produk";
        }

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
        ["nama_barang", "deskripsi"].forEach(function (id) {
            document.getElementById(id)?.dispatchEvent(new Event("input", { bubbles: true }));
        });

        if (pilihKategori && data.kategori) {
            let optionKategori = Array.from(pilihKategori.options)
                .find(option => option.value === String(data.kategori));

            if (!optionKategori) {
                optionKategori = new Option(
                    (data.namaKategori || "Kategori saat ini") + " (kategori saat ini)",
                    data.kategori
                );

                optionKategori.dataset.currentOnly = "true";
                pilihKategori.add(optionKategori);
            }

            pilihKategori.value = String(data.kategori);
        }

        if (data.gambar && gambarSaatIni && previewGambar) {
            previewGambar.src =
                "asset/gambar/produk/" + encodeURIComponent(data.gambar);

            previewGambar.onerror = function () {
                gambarSaatIni.hidden = true;
            };

            if (namaGambarSaatIni) {
                namaGambarSaatIni.textContent = data.gambar;
            }

            gambarSaatIni.hidden = false;
        }
    }

    function bukaModal() {
        modalProduk?.classList.add("show");
        updateBodyScroll();
    }

    function tutupModal() {
        modalProduk?.classList.remove("show");
        updateBodyScroll();
    }

    tombolTambah?.addEventListener("click", function () {
        aturModeForm("tambah");
        bukaModal();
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

            bukaModal();
        });
    });

    tombolTutup?.addEventListener("click", tutupModal);

    modalProduk?.addEventListener("click", function (event) {
        if (event.target === modalProduk) tutupModal();
    });


    // =================================
    // ESCAPE: TUTUP KOMPONEN TERATAS
    // =================================

    document.addEventListener("keydown", function (event) {
        if (event.key !== "Escape") return;

        if (modalProduk?.classList.contains("show")) {
            tutupModal();
            return;
        }

        if (adminSidebar?.classList.contains("show")) {
            closeAdminSidebar();
        }
    });

    filterProducts();
});

