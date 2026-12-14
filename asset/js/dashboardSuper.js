document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("superMenuToggle");
    const menu = document.getElementById("superMenu");
    const menuClose = document.getElementById("superSidebarClose");
    const menuOverlay = document.getElementById("superSidebarOverlay");
    const welcome = document.getElementById("superDashboardWelcome");
    const tabs = document.querySelectorAll(".super-feature-tab");
    const menuItems = document.querySelectorAll(".super-sidebar-item");
    const panels = document.querySelectorAll(".super-feature-panel");
    let previousBodyOverflow = "";

    menuItems.forEach(function (item) {
        item.setAttribute("aria-current", item.classList.contains("active") ? "page" : "false");
    });

    function bukaMenuSuper() {
        if (!menu || !menuToggle) return;
        menu.classList.add("show");
        menu.inert = false;
        menu.setAttribute("aria-hidden", "false");
        if (menuOverlay) {
            menuOverlay.classList.add("show");
            menuOverlay.setAttribute("aria-hidden", "false");
        }
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = "hidden";
        menuToggle.setAttribute("aria-expanded", "true");
    }

    function tutupMenuSuper() {
        if (!menu || !menuToggle) return;
        menu.classList.remove("show");
        menu.inert = true;
        menu.setAttribute("aria-hidden", "true");
        if (menuOverlay) {
            menuOverlay.classList.remove("show");
            menuOverlay.setAttribute("aria-hidden", "true");
        }
        document.body.style.overflow = previousBodyOverflow;
        menuToggle.setAttribute("aria-expanded", "false");
    }

    function aktifkanFitur(target) {
        const diDashboard = target === "dashboard";
        if (welcome) welcome.hidden = !diDashboard;

        tabs.forEach(function (tab) {
            const aktif = tab.dataset.target === target;
            tab.classList.toggle("active", aktif);
            tab.setAttribute("aria-selected", aktif ? "true" : "false");
        });

        menuItems.forEach(function (item) {
            const aktif = item.dataset.target === target;
            item.classList.toggle("active", aktif);
            item.setAttribute("aria-current", aktif ? "page" : "false");
        });

        panels.forEach(function (panel) {
            const aktif = !diDashboard && panel.dataset.panel === target;
            panel.hidden = !aktif;
            panel.classList.toggle("active", aktif);
        });

        tutupMenuSuper();
    }

    // Semua fitur, termasuk transaksi, tetap ditampilkan di dashboard yang sama.
    function navigasiFitur(target) {
        aktifkanFitur(target);
    }

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            navigasiFitur(this.dataset.target);
        });
    });

    menuItems.forEach(function (item) {
        item.addEventListener("click", function (event) {
            event.preventDefault();
            navigasiFitur(this.dataset.target);
        });
    });

    if (menuToggle) {
        menuToggle.addEventListener("click", function () {
            if (menu && menu.classList.contains("show")) tutupMenuSuper();
            else bukaMenuSuper();
        });
    }

    if (menuClose) menuClose.addEventListener("click", tutupMenuSuper);
    if (menuOverlay) menuOverlay.addEventListener("click", tutupMenuSuper);

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            tutupMenuSuper();
            document.querySelectorAll(".modal.active").forEach(function (modal) {
                window.closeModal(modal.id);
            });
        }
    });

    const searchProduk = document.getElementById("searchProduk");
    const barisProduk = document.querySelectorAll("#bodyProduk .baris-produk");
    if (searchProduk) {
        searchProduk.addEventListener("input", function () {
            const kataKunci = this.value.trim().toLocaleLowerCase("id");
            barisProduk.forEach(function (baris) {
                const nama = baris.querySelector(".nama-produk");
                const cocok = nama && nama.textContent.toLocaleLowerCase("id").includes(kataKunci);
                baris.hidden = !cocok;
            });
        });
    }

    const searchPengguna = document.getElementById("searchPengguna");
    if (searchPengguna) {
        searchPengguna.addEventListener("input", function () {
            const kata = this.value.toLowerCase().trim();
            document.querySelectorAll(".baris-pengguna").forEach(function (baris) {
                const nama = baris.cells[1]?.textContent.toLowerCase() || "";
                const email = baris.cells[2]?.textContent.toLowerCase() || "";
                const username = baris.cells[3]?.textContent.toLowerCase() || "";
                const role = baris.cells[4]?.textContent.toLowerCase() || "";
                const cocok = nama.includes(kata) || email.includes(kata) || username.includes(kata) || role.includes(kata);
                baris.style.display = cocok ? "" : "none";
            });
        });
    }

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
        if (!document.querySelector(".modal.active")) document.body.style.overflow = "";
    };

    const formProduk = document.getElementById("formProdukSuper");
    const tombolSimpanProduk = document.getElementById("tombolSimpanProdukSuper");
    const pilihKategoriProduk = document.getElementById("kategori");
    const inputGambarProduk = document.getElementById("gambar");
    const gambarProdukSaatIni = document.getElementById("gambarProdukSaatIni");
    const previewGambarProduk = document.getElementById("previewGambarProduk");
    const namaGambarProdukSaatIni = document.getElementById("namaGambarProdukSaatIni");
    const bantuanGambarProduk = document.getElementById("bantuanGambarProduk");
    const idProdukEdit = document.getElementById("edit_id_barang");
    const judulFormProduk = document.getElementById("judulFormProdukSuper");
    const deskripsiFormProduk = document.getElementById("deskripsiFormProdukSuper");
    const fieldProduk = [
        { id: "nama_barang", tambah: "nama_barang", edit: "edit_barang" },
        { id: "stok_barang", tambah: "stok_barang", edit: "edit_jumlah" },
        { id: "harga_barang", tambah: "harga_barang", edit: "edit_harga" },
        { id: "kategori", tambah: "kategori", edit: "edit_id_kategori" },
        { id: "deskripsi", tambah: "deskripsi", edit: "edit_deskripsi" },
        { id: "gambar", tambah: "gambar", edit: "edit_gambar" }
    ];

    // Peringatkan pengguna tepat saat panjang teks melampaui batas kolom DB.
    // Batas dibaca dari data-maxlength yang diisi berdasarkan metadata database.
    ["nama_barang", "deskripsi"].forEach(function (id) {
        const input = document.getElementById(id);
        const penghitung = document.getElementById(id === "nama_barang" ? "hitungNamaBarang" : "hitungDeskripsiProduk");
        if (!input) return;

        const batas = Number(input.dataset.maxlength);
        if (!Number.isFinite(batas) || batas <= 0) return;

        function perbaruiHitungan() {
            const panjang = Array.from(input.value).length;
            if (penghitung) penghitung.textContent = panjang + "/" + batas + " karakter";
            if (panjang > batas && input.dataset.peringatanBatas !== "1") {
                input.dataset.peringatanBatas = "1";
                const pesan = (id === "nama_barang" ? "Nama barang" : "Deskripsi") +
                    " melebihi batas maksimal " + batas + " karakter.";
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

    function aturModeFormProduk(mode, data = {}) {
        const sedangEdit = mode === "edit";
        pilihKategoriProduk?.querySelectorAll("option[data-current-only]").forEach(option => option.remove());
        formProduk?.reset();
        fieldProduk.forEach(function (field) {
            const input = document.getElementById(field.id);
            if (input) input.name = sedangEdit ? field.edit : field.tambah;
        });

        if (idProdukEdit) idProdukEdit.value = sedangEdit ? data.id : "";
        if (judulFormProduk) judulFormProduk.textContent = sedangEdit ? "Edit Produk" : "Tambah Produk";
        if (deskripsiFormProduk) {
            deskripsiFormProduk.textContent = sedangEdit
                ? "Perbarui informasi produk yang dipilih."
                : "Masukkan informasi produk baru ke dalam katalog.";
        }
        if (tombolSimpanProduk) {
            tombolSimpanProduk.name = sedangEdit ? "edit_produk" : "tambah";
            tombolSimpanProduk.innerHTML = sedangEdit
                ? '<i class="ph ph-floppy-disk"></i> Simpan Perubahan'
                : '<i class="ph ph-floppy-disk"></i> Simpan Produk';
        }
        if (inputGambarProduk) inputGambarProduk.required = !sedangEdit;
        if (bantuanGambarProduk) {
            bantuanGambarProduk.textContent = sedangEdit
                ? "Pilih gambar baru jika ingin mengganti gambar saat ini. Maksimal 2 MB."
                : "Format gambar JPG, JPEG, PNG, atau WEBP.";
        }
        if (gambarProdukSaatIni) gambarProdukSaatIni.hidden = true;

        if (!sedangEdit) return;

        document.getElementById("nama_barang").value = data.nama || "";
        document.getElementById("stok_barang").value = data.stok || "0";
        document.getElementById("harga_barang").value = data.harga || "0";
        document.getElementById("deskripsi").value = data.deskripsi || "";

        if (pilihKategoriProduk && data.kategori) {
            let optionKategori = Array.from(pilihKategoriProduk.options).find(option => option.value === String(data.kategori));
            if (!optionKategori) {
                optionKategori = new Option((data.namaKategori || "Kategori saat ini") + " (kategori saat ini)", data.kategori);
                optionKategori.dataset.currentOnly = "true";
                pilihKategoriProduk.add(optionKategori);
            }
            pilihKategoriProduk.value = String(data.kategori);
        }

        if (data.gambar && gambarProdukSaatIni && previewGambarProduk) {
            previewGambarProduk.src = "asset/gambar/produk/" + encodeURIComponent(data.gambar);
            previewGambarProduk.onerror = function () { gambarProdukSaatIni.hidden = true; };
            if (namaGambarProdukSaatIni) namaGambarProdukSaatIni.textContent = data.gambar;
            gambarProdukSaatIni.hidden = false;
        }
    }

    window.setModeProdukSuper = aturModeFormProduk;
    window.bukaEditBarang = function (button) {
        aturModeFormProduk("edit", {
            id: button.dataset.id,
            nama: button.dataset.nama,
            stok: button.dataset.stok,
            harga: button.dataset.harga,
            kategori: button.dataset.kategori,
            namaKategori: button.dataset.namaKategori,
            deskripsi: button.dataset.deskripsi,
            gambar: button.dataset.gambar
        });
        const kontenProduk = document.getElementById("kontenAddProduk");
        const kontenUser = document.getElementById("kontenAddUser");
        if (kontenProduk) kontenProduk.style.display = "block";
        if (kontenUser) kontenUser.style.display = "none";
        window.openModal("modalForm");
    };

    window.switchModalContent = function (type) {
        const produk = document.getElementById("kontenAddProduk");
        const user = document.getElementById("kontenAddUser");
        if (type === "produk") aturModeFormProduk("tambah");
        if (produk) produk.style.display = type === "produk" ? "block" : "none";
        if (user) user.style.display = type === "user" ? "block" : "none";
        window.openModal("modalForm");
    };

    window.tutupModal = function () { window.closeModal("modalForm"); };

    document.querySelectorAll(".modal").forEach(function (modal) {
        modal.addEventListener("click", function (event) {
            if (event.target === modal) window.closeModal(modal.id);
        });
    });

    const parameterFitur = new URLSearchParams(window.location.search).get("fitur");
    const fiturAwal = ["dashboard", "barang", "pengguna", "laporan", "transaksi"].includes(parameterFitur)
        ? parameterFitur
        : "barang";
    aktifkanFitur(fiturAwal);
});
