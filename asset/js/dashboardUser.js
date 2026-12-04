
/* =========================================
   DASHBOARD USER - E-COMMERCE ATK
========================================= */


/* =========================================
   1. DATA DAN ELEMEN KERANJANG
========================================= */

const cart = [];

const buyButtons = document.querySelectorAll(".buy-btn");
const cartBar = document.querySelector(".cart-bar");
const cartPopup = document.getElementById("cartPopup");

const openCart = document.getElementById("openCart");
const closeCart = document.getElementById("closeCart");

const cartItems = document.getElementById("cartItems");
const cartSubtotal = document.getElementById("cartSubtotal");
const cartCount = document.getElementById("cartCount");

/* =========================================
   2. FUNGSI BAHASA
========================================= */

function bahasaAktif() {
    return localStorage.getItem("bahasa") || "id";
}

function teksBahasa(indonesia, english) {
    return bahasaAktif() === "en" ? english : indonesia;
}


/* =========================================
   3. MEMBUKA DAN MENUTUP KERANJANG
========================================= */

function bukaKeranjang() {
    if (!cartPopup || cart.length === 0) return;

    renderCart();

    cartPopup.classList.add("show");
    cartBar?.classList.add("expanded");
}

function tutupKeranjang() {
    cartPopup?.classList.remove("show");
    cartBar?.classList.remove("expanded");
}

// Klik seluruh area bar
if (cartBar) {
    cartBar.addEventListener("click", function () {
        if (cartPopup?.classList.contains("show")) {
            tutupKeranjang();
        } else {
            bukaKeranjang();
        }
    });
}

// Tombol ikon keranjang
if (openCart) {
    openCart.addEventListener("click", function (event) {
        event.stopPropagation();

        if (cartPopup?.classList.contains("show")) {
            tutupKeranjang();
        } else {
            bukaKeranjang();
        }
    });
}

// Tombol panah
const cartArrow = document.querySelector(".cart-arrow");

if (cartArrow) {
    cartArrow.addEventListener("click", function (event) {
        event.stopPropagation();

        if (cartPopup?.classList.contains("show")) {
            tutupKeranjang();
        } else {
            bukaKeranjang();
        }
    });
}

// Tombol X
if (closeCart) {
    closeCart.addEventListener("click", tutupKeranjang);
}


/* =========================================
   4. MENAMBAHKAN PRODUK KE KERANJANG
========================================= */

buyButtons.forEach(button => {

    button.addEventListener("click", function () {

        const id = Number(this.dataset.id);
        const name = this.dataset.name;
        const category = this.dataset.category;

        const price = Number(
            (this.dataset.price || "0").replace(/\./g, "")
        );

        if (!name || !Number.isFinite(price)) return;

        const existing = cart.find((item) => item.id === id);

        if (existing) {
            existing.quantity++;
        } else {
            cart.push({
                id: id,
                name: name,
                category: category,
                price: price,
                quantity: 1
            });
        }

        renderCart();

        if (cartBar) {
            cartBar.classList.add("show");
        }

    });

});


/* =========================================
   5. MENAMPILKAN ISI KERANJANG
========================================= */

function renderCart() {

    if (!cartItems || !cartCount || !cartSubtotal) return;

    cartItems.innerHTML = "";

    let subtotal = 0;
    let totalItems = 0;

    cart.forEach((item, index) => {

        subtotal += item.price * item.quantity;
        totalItems += item.quantity;

        const cartItem = document.createElement("div");
        cartItem.className = "cart-item";

        // Informasi produk
        const productInfo = document.createElement("div");
        productInfo.className = "cart-product-info";

        const productName = document.createElement("strong");
        productName.textContent = item.name;

        const productCategory = document.createElement("p");
        productCategory.textContent = item.category;

        const productPrice = document.createElement("strong");
        productPrice.textContent =
            "Rp " + item.price.toLocaleString("id-ID");

        productInfo.append(
            productName,
            productCategory,
            productPrice
        );

        // Kontrol jumlah
        const quantityControl = document.createElement("div");
        quantityControl.className = "quantity-control";

        const minusButton = document.createElement("button");
        minusButton.type = "button";
        minusButton.textContent = "-";
        minusButton.dataset.index = index;
        minusButton.className = "quantity-btn minus-btn";
        minusButton.disabled = item.quantity <= 1;

        const quantityNumber = document.createElement("span");
        quantityNumber.textContent = item.quantity;

        const plusButton = document.createElement("button");
        plusButton.type = "button";
        plusButton.textContent = "+";
        plusButton.dataset.index = index;
        plusButton.className = "quantity-btn plus-btn";

        quantityControl.append(
            minusButton,
            quantityNumber,
            plusButton
        );

        // Tombol hapus
        const deleteButton = document.createElement("button");
        deleteButton.type = "button";
        deleteButton.textContent = "🗑";
        deleteButton.className = "delete-cart-btn";
        deleteButton.dataset.index = index;
        deleteButton.title = "Hapus produk";

        cartItem.append(
            productInfo,
            quantityControl,
            deleteButton
        );

        cartItems.appendChild(cartItem);

    });

    cartCount.textContent = totalItems + " Produk";

    cartSubtotal.textContent =
        "Rp " + subtotal.toLocaleString("id-ID");

}


/* =========================================
   6. TAMBAH, KURANG, DAN HAPUS KERANJANG
========================================= */

if (cartItems) {

    cartItems.addEventListener("click", function (event) {

        const button = event.target.closest("button");

        if (!button) return;

        const index = Number(button.dataset.index);

        if (!Number.isInteger(index) || !cart[index]) return;

        if (button.classList.contains("plus-btn")) {

            cart[index].quantity++;

        } else if (button.classList.contains("minus-btn")) {

            if (cart[index].quantity > 1) {
                cart[index].quantity--;
            }

        } else if (button.classList.contains("delete-cart-btn")) {

            cart.splice(index, 1);

        } else {
            return;
        }

        renderCart();

        if (cart.length === 0) {
            tutupKeranjang();
            cartBar?.classList.remove("show");
        }

    });

}
// ==================================================
// CHECKOUT MELALUI POPUP MODAL
// ==================================================

const checkoutButton = document.querySelector(".checkout-btn");
const paymentModal = document.getElementById("paymentModal");
const closePaymentModal = document.getElementById("closePaymentModal");
const paymentFrame = document.getElementById("paymentFrame");

if (checkoutButton && paymentModal && paymentFrame) {
    checkoutButton.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (cart.length === 0) {
            alert("Keranjang belanja masih kosong.");
            return;
        }

        const cartData = cart.map(item => ({
            id: item.id,
            quantity: item.quantity
        }));

        const form = document.createElement("form");

        form.method = "POST";
        form.action = "pembayaran.php";
        form.target = "paymentFrame";

        const actionInput = document.createElement("input");
        actionInput.type = "hidden";
        actionInput.name = "action";
        actionInput.value = "prepare_checkout";

        const cartInput = document.createElement("input");
        cartInput.type = "hidden";
        cartInput.name = "cart";
        cartInput.value = JSON.stringify(cartData);

        form.append(actionInput, cartInput);
        document.body.appendChild(form);

        // Tampilkan modal
        paymentModal.classList.add("show");

        // Tutup popup keranjang
        cartPopup?.classList.remove("show");
        cartBar?.classList.remove("expanded");

        // Kirim data ke pembayaran.php dalam iframe
        form.submit();

        form.remove();
    });
}

// Tutup modal
if (closePaymentModal) {
    closePaymentModal.addEventListener("click", function () {
        paymentModal.classList.remove("show");
        paymentFrame.src = "about:blank";
    });
}
// Klik area luar modal
if (paymentModal) {
    paymentModal.addEventListener("click", function (event) {
        if (event.target === paymentModal) {
            paymentModal.classList.remove("show");
            paymentFrame.src = "about:blank";
        }
    });
}
// ==================================================
// MENERIMA PERINTAH TUTUP CHECKOUT DARI IFRAME
// ==================================================


// ==================================================
// MENERIMA PERINTAH DARI IFRAME PEMBAYARAN
// ==================================================

window.addEventListener("message", function (event) {

    // Pastikan pesan berasal dari domain yang sama
    if (event.origin !== window.location.origin) {
        return;
    }

    // Pastikan pesan berasal dari iframe pembayaran
    if (event.source !== paymentFrame.contentWindow) {
        return;
    }

    // Pesanan berhasil dibuat
    if (event.data?.type === "orderCreated") {

        // Kosongkan data keranjang di JavaScript
        cart.length = 0;

        // Perbarui tampilan keranjang
        renderCart();

        // Tutup popup keranjang
        tutupKeranjang();

        // Sembunyikan bar keranjang
        cartBar?.classList.remove("show");
        cartBar?.classList.remove("expanded");

    }

    // Perintah menutup popup checkout
    if (event.data?.type === "closeCheckoutModal") {

        paymentModal.classList.remove("show");
        paymentFrame.src = "about:blank";

    }

});

/* =========================================
   7. DATA DAN ELEMEN FAVORIT
========================================= */

let favorites = [];

const favoriteButtons = document.querySelectorAll(".favorite-btn");

const favoriteMenu = document.getElementById("favoritMenu");
const favoritePage = document.getElementById("favoritePage");
const closeFavorite = document.getElementById("closeFavorite");

const favoriteList = document.getElementById("favoriteList");
const favoriteSearch = document.getElementById("favoriteSearch");
const favoriteInfo = document.getElementById("favoriteInfo");
const favoritePagination = document.getElementById("favoritePagination");

let favoriteCurrentPage = 1;
const favoritePerPage = 8;

const favoriteApi = "favorit.php";


/* =========================================
   8. KOMUNIKASI DENGAN DATABASE
========================================= */

// Mengambil daftar favorit dari database
async function ambilDataFavorit() {
    try {
        const response = await fetch(
            `${favoriteApi}?action=list`,
            {
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            }
        );

        const teks = await response.text();

        let hasil;

        try {
            hasil = JSON.parse(teks);
        } catch (error) {
            console.error("Respons dari PHP bukan JSON:", teks);
            throw new Error("PHP tidak mengirim respons JSON. Periksa alamat API atau error PHP.");
        }

        if (!response.ok) {
            throw new Error(hasil.pesan || "Terjadi kesalahan pada server.");
        }

        if (!hasil.status) {
            throw new Error(hasil.pesan);
        }

        favorites = hasil.data || [];

        perbaruiTombolFavorit();
        renderFavorites();

    } catch (error) {
        console.error("Gagal mengambil favorit:", error);
    }
}


// Menambah atau menghapus favorit melalui database
async function ubahFavorit(idBarang, button) {
    try {
        button.disabled = true;

        const formData = new FormData();
        formData.append("action", "toggle");
        formData.append("id_barang", idBarang);

        const response = await fetch(favoriteApi, {
            method: "POST",
            body: formData,
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            }
        });

        const hasil = await response.json();

        if (!hasil.status) {
            throw new Error(hasil.pesan);
        }

        favorites = hasil.data.favorit || [];

        perbaruiTombolFavorit();
        renderFavorites();

    } catch (error) {
        alert(error.message || "Gagal memperbarui favorit.");
        console.error(error);

    } finally {
        button.disabled = false;
    }
}


/* =========================================
   9. MEMPERBARUI IKON BINTANG
========================================= */

function perbaruiTombolFavorit() {
    const daftarId = favorites.map(item =>
        Number(item.id_barang)
    );

    document.querySelectorAll(".favorite-btn").forEach(button => {
        const id = Number(button.dataset.id);
        const aktif = daftarId.includes(id);

        button.textContent = aktif ? "★" : "☆";
        button.classList.toggle("active", aktif);
    });
}


/* =========================================
   10. EVENT TOMBOL FAVORIT PRODUK
========================================= */

favoriteButtons.forEach(button => {
    button.addEventListener("click", function () {
        const idBarang = Number(this.dataset.id);

        if (!idBarang) return;

        ubahFavorit(idBarang, this);
    });
});


/* =========================================
   11. MENAMPILKAN PRODUK FAVORIT
========================================= */

function renderFavorites() {
    if (!favoriteList || !favoriteSearch ||
        !favoriteInfo || !favoritePagination) return;

    favoriteList.innerHTML = "";

    const keyword = favoriteSearch.value.trim().toLowerCase();

    const filteredFavorites = favorites.filter(item =>
        item.nama.toLowerCase().includes(keyword)
    );

    const totalPages = Math.ceil(
        filteredFavorites.length / favoritePerPage
    );

    if (totalPages === 0) {
        favoriteCurrentPage = 1;
    } else if (favoriteCurrentPage > totalPages) {
        favoriteCurrentPage = totalPages;
    }

    const startIndex =
        (favoriteCurrentPage - 1) * favoritePerPage;

    const displayedFavorites = filteredFavorites.slice(
        startIndex,
        startIndex + favoritePerPage
    );

    if (filteredFavorites.length === 0) {
        const emptyState = document.createElement("div");
        emptyState.className = "favorite-empty";

        const emptyIcon = document.createElement("div");
        emptyIcon.className = "favorite-empty-icon";
        emptyIcon.textContent = favorites.length === 0 ? "♡" : "⌕";

        const emptyTitle = document.createElement("h3");
        emptyTitle.textContent = favorites.length === 0
            ? "Belum Ada Produk Favorit"
            : "Produk Tidak Ditemukan";

        const emptyDescription = document.createElement("p");
        emptyDescription.textContent = favorites.length === 0
            ? "Simpan produk yang kamu sukai dengan menekan ikon bintang."
            : "Coba gunakan kata kunci pencarian yang berbeda.";

        emptyState.append(
            emptyIcon,
            emptyTitle,
            emptyDescription
        );

        favoriteList.appendChild(emptyState);
    }

    displayedFavorites.forEach(item => {
        const card = document.createElement("div");
        card.className = "favorite-card";

        // Gambar produk
        const image = document.createElement("div");
        image.className = "favorite-image";

        const img = document.createElement("img");
        img.src = item.gambar
            ? "../asset/gambar/produk/" + encodeURIComponent(item.gambar)
            : "../asset/gambar/bahan/profile.png";

        img.alt = item.nama;
        img.onerror = function () {
            this.src = "../asset/gambar/bahan/profile.png";
        };

        image.appendChild(img);

        // Tombol hapus favorit
        const starButton = document.createElement("button");
        starButton.type = "button";
        starButton.className = "favorite-star";
        starButton.textContent = "★";
        starButton.dataset.id = item.id_barang;
        starButton.title = "Hapus dari favorit";

        image.appendChild(starButton);

        // Nama produk
        const name = document.createElement("p");
        name.textContent = item.nama;

        // Kategori
        const category = document.createElement("small");
        category.textContent = item.kategori;

        // Harga
        const price = document.createElement("strong");
        price.textContent =
            "Rp " + Number(item.harga).toLocaleString("id-ID");

        // Tombol beli
        const buyButton = document.createElement("button");
        buyButton.type = "button";
        buyButton.className = "favorite-buy";
        buyButton.textContent = "Beli";
        buyButton.dataset.id = item.id_barang;

        card.append(
            image,
            name,
            category,
            price,
            buyButton
        );

        favoriteList.appendChild(card);
    });

    favoriteInfo.textContent =
        filteredFavorites.length === 0
            ? "Menampilkan 0 data"
            : `Menampilkan ${startIndex + 1}–${Math.min(
                startIndex + favoritePerPage,
                filteredFavorites.length
            )} dari ${filteredFavorites.length} data`;

    renderFavoritePagination(totalPages);
}


/* =========================================
   12. PAGINATION FAVORIT
========================================= */

function renderFavoritePagination(totalPages) {
    if (!favoritePagination) return;

    favoritePagination.innerHTML = "";

    if (totalPages <= 1) return;

    const previousButton = document.createElement("button");
    previousButton.textContent = "‹";
    previousButton.disabled = favoriteCurrentPage === 1;

    previousButton.addEventListener("click", function () {
        favoriteCurrentPage--;
        renderFavorites();
    });

    favoritePagination.appendChild(previousButton);

    for (let page = 1; page <= totalPages; page++) {
        const pageButton = document.createElement("button");
        pageButton.textContent = page;

        if (page === favoriteCurrentPage) {
            pageButton.classList.add("active");
        }

        pageButton.addEventListener("click", function () {
            favoriteCurrentPage = page;
            renderFavorites();
        });

        favoritePagination.appendChild(pageButton);
    }

    const nextButton = document.createElement("button");
    nextButton.textContent = "›";
    nextButton.disabled = favoriteCurrentPage === totalPages;

    nextButton.addEventListener("click", function () {
        favoriteCurrentPage++;
        renderFavorites();
    });

    favoritePagination.appendChild(nextButton);
}


/* =========================================
   13. AKSI DI DALAM POPUP FAVORIT
========================================= */

if (favoriteList) {
    favoriteList.addEventListener("click", function (event) {

        const starButton = event.target.closest(".favorite-star");

        if (starButton) {
            const idBarang = Number(starButton.dataset.id);

            if (idBarang) {
                ubahFavorit(idBarang, starButton);
            }

            return;
        }

        const buyButton = event.target.closest(".favorite-buy");

        if (buyButton) {
            const idBarang = Number(buyButton.dataset.id);

            const originalButton = [...buyButtons].find(button =>
                Number(button.dataset.id) === idBarang
            );

            if (originalButton) {
                favoritePage?.classList.remove("show");
                originalButton.click();
            }
        }
    });
}


/* =========================================
   14. PENCARIAN FAVORIT
========================================= */

if (favoriteSearch) {
    favoriteSearch.addEventListener("input", function () {
        favoriteCurrentPage = 1;
        renderFavorites();
    });
}


/* =========================================
   15. MEMBUKA POPUP FAVORIT
========================================= */

if (favoriteMenu && favoritePage) {
    favoriteMenu.addEventListener("click", function (event) {
        event.preventDefault();

        favoritePage.classList.add("show");
        favoriteCurrentPage = 1;

        if (favoriteSearch) {
            favoriteSearch.value = "";
        }

        ambilDataFavorit();
    });
}


/* =========================================
   16. MENUTUP POPUP FAVORIT
========================================= */

if (closeFavorite && favoritePage) {
    closeFavorite.addEventListener("click", function () {
        favoritePage.classList.remove("show");
    });
}


// Ambil status favorit saat halaman pertama kali dibuka
ambilDataFavorit();


/* =========================================
   17. UPDATE KETIKA BAHASA BERUBAH
========================================= */

document.addEventListener("bahasaDiubah", function () {
    renderCart();
    renderFavorites();
    renderProductPagination();
});



/* =========================================
   15. EVENT KLIK KATEGORI
========================================= */

categoryButtons.forEach(button => {

    button.addEventListener("click", function () {

        kategoriAktif = this.dataset.category || "Semua";

        categoryButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        this.classList.add("active");

        terapkanFilterProduk();

    });

});


/* =========================================
   16. PAGINATION PRODUK
========================================= */

function renderProductPagination() {

    if (!productPagination) return;

    const totalPages = Math.ceil(
        produkTerfilter.length / productPerPage
    );

    if (totalPages === 0) {
        productCurrentPage = 1;
    } else if (productCurrentPage > totalPages) {
        productCurrentPage = totalPages;
    }

    const startIndex =
        (productCurrentPage - 1) * productPerPage;

    const endIndex = startIndex + productPerPage;

    productCards.forEach(card => {
        card.style.display = "none";
    });

    produkTerfilter.forEach((card, index) => {

        card.style.display =
            index >= startIndex && index < endIndex
                ? ""
                : "none";

    });

    productPagination.innerHTML = "";

    if (totalPages <= 1) return;

    const previousButton = document.createElement("button");
    previousButton.type = "button";
    previousButton.textContent = "Sebelumnya";
    previousButton.disabled = productCurrentPage === 1;

    previousButton.addEventListener("click", function () {

        if (productCurrentPage > 1) {
            productCurrentPage--;
            renderProductPagination();
        }

    });

    productPagination.appendChild(previousButton);

    for (let page = 1; page <= totalPages; page++) {

        const pageButton = document.createElement("button");
        pageButton.type = "button";
        pageButton.textContent = page;
        pageButton.className = "page-number";

        if (page === productCurrentPage) {
            pageButton.classList.add("active");
        }

        pageButton.addEventListener("click", function () {

            productCurrentPage = page;
            renderProductPagination();

        });

        productPagination.appendChild(pageButton);

    }

    const nextButton = document.createElement("button");
    nextButton.type = "button";
    nextButton.textContent = "Berikutnya";
    nextButton.disabled = productCurrentPage === totalPages;

    nextButton.addEventListener("click", function () {

        if (productCurrentPage < totalPages) {
            productCurrentPage++;
            renderProductPagination();
        }

    });

    productPagination.appendChild(nextButton);

}

// Jalankan pagination ketika halaman dibuka
renderProductPagination();


/* =========================================
   17. MENUTUP POPUP FAVORIT
========================================= */

if (closeFavorite && favoritePage) {

    closeFavorite.addEventListener("click", function () {
        favoritePage.classList.remove("show");
    });

}


/* =========================================
   18. UPDATE KETIKA BAHASA BERUBAH
========================================= */

document.addEventListener("bahasaDiubah", function () {

    renderCart();
    renderFavorites();
    renderProductPagination();

});


/* =========================================
   19. POPUP HELP
========================================= */

const helpPage = document.getElementById("helpPage");
const closeHelp = document.getElementById("closeHelp");

document.addEventListener("bukaHelp", function () {

    helpPage?.classList.add("show");

});

if (closeHelp && helpPage) {

    closeHelp.addEventListener("click", function () {
        helpPage.classList.remove("show");
    });

}

if (helpPage) {

    helpPage.addEventListener("click", function (event) {

        if (event.target === helpPage) {
            helpPage.classList.remove("show");
        }

    });

}


/* =========================================
   20. DROPDOWN PROFILE USER
========================================= */

const profileTrigger = document.getElementById("profileTrigger");
const profileMenuDropdown = document.getElementById("profileMenuDropdown");

if (profileTrigger && profileMenuDropdown) {

    profileTrigger.addEventListener("click", function (event) {

        event.stopPropagation();

        profileMenuDropdown.classList.toggle("active");

        const isOpen =
            profileMenuDropdown.classList.contains("active");

        profileTrigger.setAttribute("aria-expanded", isOpen);

    });

    document.addEventListener("click", function (event) {

        if (!profileMenuDropdown.contains(event.target) &&
            !profileTrigger.contains(event.target)) {

            profileMenuDropdown.classList.remove("active");

            profileTrigger.setAttribute("aria-expanded", "false");

        }

    });

}
