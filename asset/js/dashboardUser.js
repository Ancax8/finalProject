/* =========================================
   AKSES TAMU: AKSI BELANJA MEMERLUKAN LOGIN
========================================= */
(function () {
    const isAuthenticated = document.body?.dataset.authenticated === "true";
    if (isAuthenticated) return;

    function tampilkanPeringatanLogin() {
        const lanjutLogin = window.confirm(
            "Anda harus login atau register terlebih dahulu untuk menggunakan fitur ini.\n\nTekan OK untuk menuju halaman Login/Register."
        );
        if (lanjutLogin) {
            window.location.href = "../form.php";
        }
    }

    // Gunakan capture agar aksi utama dihentikan sebelum handler keranjang/favorit berjalan.
    document.addEventListener("click", function (event) {
        const protectedAction = event.target.closest(
            ".buy-btn, .favorite-btn, .checkout-btn, .favorite-buy"
        );
        if (!protectedAction) return;

        event.preventDefault();
        event.stopPropagation();
        if (typeof event.stopImmediatePropagation === "function") {
            event.stopImmediatePropagation();
        }
        if (!protectedAction.disabled) tampilkanPeringatanLogin();
    }, true);
})();


/* =========================================
   DASHBOARD USER - E-COMMERCE ATK
========================================= */


/* =========================================
   1. DATA DAN ELEMEN KERANJANG
========================================= */

const cart = [];

const productList = document.querySelector(".product-list");
const productPagination = document.getElementById("productPagination");
const productFilterStatus = document.getElementById("productFilterStatus");
const isGuest = document.body.dataset.guest === "1";
const guestPurchaseModal = document.getElementById("guestPurchaseModal");
const closeGuestPurchaseModal = document.getElementById("closeGuestPurchaseModal");
let guestPurchaseTrigger = null;
const cartBar = document.querySelector(".cart-bar");
const cartPopup = document.getElementById("cartPopup");

const openCart = document.getElementById("openCart");
const closeCart = document.getElementById("closeCart");

const cartItems = document.getElementById("cartItems");
const cartSubtotal = document.getElementById("cartSubtotal");
const cartCount = document.getElementById("cartCount");

function bukaModalGuest(trigger = null) {
    if (!isGuest || !guestPurchaseModal) return;
    guestPurchaseTrigger = trigger;
    guestPurchaseModal.classList.add("show");
    guestPurchaseModal.setAttribute("aria-hidden", "false");
    document.body.classList.add("guest-purchase-open");
    closeGuestPurchaseModal?.focus();
}

function tutupModalGuest() {
    if (!guestPurchaseModal) return;
    guestPurchaseModal.classList.remove("show");
    guestPurchaseModal.setAttribute("aria-hidden", "true");
    document.body.classList.remove("guest-purchase-open");
    guestPurchaseTrigger?.focus();
}

closeGuestPurchaseModal?.addEventListener("click", tutupModalGuest);
guestPurchaseModal?.addEventListener("click", event => {
    if (event.target === guestPurchaseModal) tutupModalGuest();
});
document.addEventListener("keydown", event => {
    if (event.key === "Escape" && guestPurchaseModal?.classList.contains("show")) {
        tutupModalGuest();
    }
});

function tambahProdukKeKeranjang(dataProduk) {
    if (isGuest) {
        bukaModalGuest();
        return;
    }
    const source = dataProduk.dataset || dataProduk;
    const id = Number(source.id);
    const name = source.name;
    const category = source.category;
    const price = Number(source.price || 0);
    if (!id || !name || !Number.isFinite(price)) return;

    const existing = cart.find(item => item.id === id);
    if (existing) {
        existing.quantity++;
    } else {
        cart.push({ id, name, category, price, quantity: 1 });
    }
    renderCart();
    cartBar?.classList.add("show");
}

/* =========================================
   DETAIL PRODUK
========================================= */
const productDetailModal = document.getElementById("productDetailModal");
const closeProductDetail = document.getElementById("closeProductDetail");
const productDetailImage = document.getElementById("productDetailImage");
const productDetailName = document.getElementById("productDetailName");
const productDetailPrice = document.getElementById("productDetailPrice");
const productDetailStock = document.getElementById("productDetailStock");
const productDetailDescription = document.getElementById("productDetailDescription");
let detailFocusReturn = null;

async function bukaDetailProduk(idProduk, trigger) {
    if (!productDetailModal || !idProduk) return;
    detailFocusReturn = trigger;
    productDetailName.textContent = "Memuat detail produk…";
    productDetailImage.removeAttribute("src");
    productDetailPrice.textContent = "";
    productDetailStock.textContent = "";
    productDetailDescription.textContent = "";
    productDetailModal.classList.add("show");
    productDetailModal.setAttribute("aria-hidden", "false");
    document.body.classList.add("product-detail-open");
    closeProductDetail?.focus();

    try {
        const response = await fetch(`dashboardUser.php?detail_produk=${encodeURIComponent(idProduk)}`, {
            headers: { "Accept": "application/json" }
        });
        const produk = await response.json();
        if (!response.ok) throw new Error(produk.error || "Detail produk gagal dimuat.");

        productDetailImage.src = produk.gambar;
        productDetailImage.alt = produk.nama;
        productDetailName.textContent = produk.nama;
        productDetailPrice.textContent = "Rp " + Number(produk.harga).toLocaleString("id-ID");
        productDetailStock.textContent = Number(produk.stok) > 0
            ? `Stok tersedia: ${Number(produk.stok)}`
            : "Stok habis";
        productDetailDescription.textContent = produk.deskripsi || "Belum ada deskripsi produk.";
    } catch (error) {
        productDetailName.textContent = "Detail produk tidak tersedia";
        productDetailDescription.textContent = error.message;
    }
}

function tutupDetailProduk() {
    if (!productDetailModal) return;
    productDetailModal.classList.remove("show");
    productDetailModal.setAttribute("aria-hidden", "true");
    document.body.classList.remove("product-detail-open");
    detailFocusReturn?.focus();
}

document.querySelector(".product-list")?.addEventListener("click", function (event) {
    if (event.target.closest("button, a, input, select, textarea")) return;
    const card = event.target.closest(".product-card");
    if (card) bukaDetailProduk(card.dataset.id, card);
});

closeProductDetail?.addEventListener("click", tutupDetailProduk);
productDetailModal?.addEventListener("click", function (event) {
    if (event.target === productDetailModal) tutupDetailProduk();
});
document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && productDetailModal?.classList.contains("show")) {
        tutupDetailProduk();
    }
});

/* =========================================
   PENCARIAN PRODUK PADA NAVBAR
========================================= */
const productSearchInput = document.getElementById("pencarian");
const productSearchBox = document.getElementById("productSearchBox");
const productSearchResults = document.getElementById("productSearchResults");
const productSearchIcon = document.getElementById("productSearchIcon");
let productSearchTimer = null;
let productSearchController = null;
let productSearchSequence = 0;

function tutupHasilPencarian() {
    if (!productSearchResults || !productSearchInput) return;
    productSearchResults.hidden = true;
    productSearchInput.setAttribute("aria-expanded", "false");
}

function tampilkanHasilPencarian() {
    if (!productSearchResults || !productSearchInput) return;
    productSearchResults.hidden = false;
    productSearchInput.setAttribute("aria-expanded", "true");
}

function setPesanPencarian(pesan) {
    if (!productSearchResults) return;
    productSearchResults.replaceChildren();
    const message = document.createElement("div");
    message.className = "product-search-message";
    message.setAttribute("role", "status");
    message.textContent = pesan;
    productSearchResults.appendChild(message);
    tampilkanHasilPencarian();
}

function bukaProdukHasilPencarian(idProduk) {
    const card = [...document.querySelectorAll(".product-card")]
        .find(item => Number(item.dataset.id) === Number(idProduk));
    if (!card) {
        window.location.href = `dashboardUser.php?produk=${encodeURIComponent(idProduk)}`;
        return;
    }

    const semuaKategori = document.querySelector('.category-btn[data-category="Semua"]');
    document.querySelectorAll(".category-btn").forEach(button => button.classList.remove("active"));
    semuaKategori?.classList.add("active");
    card.style.display = "";
    card.scrollIntoView({ behavior: "smooth", block: "center" });
    bukaDetailProduk(idProduk, card);
}

function renderHasilPencarian(produkList) {
    if (!productSearchResults) return;
    productSearchResults.replaceChildren();

    if (produkList.length === 0) {
        setPesanPencarian("Produk tidak ditemukan");
        return;
    }

    produkList.forEach(produk => {
        const item = document.createElement("button");
        item.type = "button";
        item.className = "product-search-item";
        item.setAttribute("role", "option");
        item.dataset.productId = String(produk.id);

        const image = document.createElement("img");
        image.src = produk.gambar;
        image.alt = "";
        image.loading = "lazy";

        const copy = document.createElement("span");
        copy.className = "product-search-copy";
        const name = document.createElement("span");
        name.className = "product-search-name";
        name.textContent = produk.nama;
        const price = document.createElement("span");
        price.className = "product-search-price";
        price.textContent = "Rp " + Number(produk.harga).toLocaleString("id-ID");
        copy.append(name, price);

        const stock = document.createElement("span");
        stock.className = "product-search-stock" + (Number(produk.stok) > 0 ? "" : " out-of-stock");
        stock.textContent = Number(produk.stok) > 0
            ? `Stok: ${Number(produk.stok)}`
            : "Stok habis";

        item.append(image, copy, stock);
        productSearchResults.appendChild(item);
    });

    tampilkanHasilPencarian();
}

async function cariProdukNavbar(kataKunci) {
    const endpoint = productSearchInput?.dataset.searchEndpoint;
    if (!endpoint) return;

    productSearchController?.abort();
    productSearchController = new AbortController();
    const sequence = ++productSearchSequence;
    setPesanPencarian("Mencari produk…");

    try {
        const url = new URL(endpoint, window.location.href);
        url.searchParams.set("search_products", kataKunci);
        url.searchParams.set("category_id", document.querySelector(".category-btn.active")?.dataset.categoryId || "all");
        const response = await fetch(url, {
            headers: { "Accept": "application/json" },
            signal: productSearchController.signal
        });
        const hasil = await response.json();
        if (!response.ok) throw new Error(hasil.error || "Pencarian produk gagal.");
        if (sequence !== productSearchSequence || productSearchInput.value.trim() !== kataKunci) return;
        renderHasilPencarian(Array.isArray(hasil) ? hasil : []);
    } catch (error) {
        if (error.name === "AbortError") return;
        if (sequence === productSearchSequence) setPesanPencarian("Pencarian produk tidak dapat dimuat.");
    }
}

if (productSearchInput && productSearchResults) {
    productSearchInput.addEventListener("input", function () {
        const kataKunci = this.value.trim();
        clearTimeout(productSearchTimer);
        clearTimeout(catalogFilterTimer);
        productSearchController?.abort();
        catalogFilterController?.abort();
        catalogFilterSequence++;

        if (!kataKunci) {
            productSearchSequence++;
            productSearchResults.replaceChildren();
            tutupHasilPencarian();
            refreshProductCatalog();
            return;
        }

        productSearchTimer = setTimeout(() => cariProdukNavbar(kataKunci), 400);
        catalogFilterTimer = setTimeout(() => refreshProductCatalog(), 400);
    });

    productSearchInput.addEventListener("focus", function () {
        if (this.value.trim() && productSearchResults.childElementCount) tampilkanHasilPencarian();
    });

    productSearchResults.addEventListener("click", function (event) {
        const item = event.target.closest("[data-product-id]");
        if (!item) return;
        const idProduk = item.dataset.productId;
        clearTimeout(productSearchTimer);
        clearTimeout(catalogFilterTimer);
        productSearchResults.replaceChildren();
        tutupHasilPencarian();
        bukaProdukHasilPencarian(idProduk);
    });

    productSearchIcon?.addEventListener("click", () => productSearchInput.focus());

    document.addEventListener("click", function (event) {
        if (productSearchBox && !productSearchBox.contains(event.target)) tutupHasilPencarian();
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") tutupHasilPencarian();
    });

    const selectedProductId = new URLSearchParams(window.location.search).get("produk");
    if (selectedProductId && /^\d+$/.test(selectedProductId)) {
        window.setTimeout(() => bukaProdukHasilPencarian(selectedProductId), 0);
    }
}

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

productList?.addEventListener("click", function (event) {
    const buyButton = event.target.closest(".buy-btn");
    if (!buyButton || buyButton.disabled) return;

    if (isGuest) {
        event.preventDefault();
        event.stopPropagation();
        bukaModalGuest(buyButton);
        return;
    }

    tambahProdukKeKeranjang({
        id: buyButton.dataset.id,
        name: buyButton.dataset.name,
        category: buyButton.dataset.category,
        price: buyButton.dataset.price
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
        form.action = new URL("pembayaran.php", window.location.href).href;
        form.target = paymentFrame.name || "paymentFrame";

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

        // Kirim data ke halaman pembayaran di dalam iframe.
        // Jangan langsung menghapus form: browser masih memproses navigasi POST.
        try {
            form.submit();
            window.setTimeout(() => {
                if (form.isConnected) form.remove();
            }, 2000);
        } catch (error) {
            form.remove();
            paymentModal.classList.remove("show");
            console.error("Gagal mengirim checkout:", error);
            alert("Checkout gagal dikirim. Silakan muat ulang halaman dan coba kembali.");
        }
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
    if (!paymentFrame || event.source !== paymentFrame.contentWindow) {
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

const favoriteMenus = document.querySelectorAll("#favoritMenu, #userFavoriteMenu");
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
    if (isGuest) return;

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
    if (isGuest) {
        bukaModalGuest(button);
        return;
    }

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

productList?.addEventListener("click", function (event) {
    const favoriteButton = event.target.closest(".favorite-btn");
    if (!favoriteButton) return;

    const idBarang = Number(favoriteButton.dataset.id);
    if (idBarang) ubahFavorit(idBarang, favoriteButton);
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
        buyButton.dataset.name = item.nama;
        buyButton.dataset.category = item.kategori;
        buyButton.dataset.price = item.harga;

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
            favoritePage?.classList.remove("show");
            tambahProdukKeKeranjang(buyButton);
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

if (favoriteMenus.length && favoritePage) {
    favoriteMenus.forEach(function (favoriteMenu) {
        favoriteMenu.addEventListener("click", function (event) {
            event.preventDefault();

            favoritePage.classList.add("show");
            favoriteCurrentPage = 1;

            if (favoriteSearch) {
                favoriteSearch.value = "";
            }

            ambilDataFavorit();
        });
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
   FILTER KATEGORI DAN KATALOG PRODUK
========================================= */
const categoryButtons = [...document.querySelectorAll(".category-btn")];
const productPerPage = 12;
let categoryFilterActiveId = document.querySelector(".category-btn.active")?.dataset.categoryId || "all";
let catalogProducts = productList
    ? [...productList.querySelectorAll(".product-card")].map(card => ({
        id: Number(card.dataset.id),
        category_id: Number(card.dataset.categoryId || 0),
        nama: card.dataset.productName || card.querySelector(".product-info h4")?.textContent || "",
        kategori: card.dataset.category || "Tanpa Kategori",
        gambar: card.dataset.image || card.querySelector(".product-image img")?.src || "",
        harga: Number(card.dataset.price || 0),
        stok: Number(card.dataset.stock || 0)
    }))
    : [];
let productCurrentPage = 1;
let catalogFilterTimer = null;
let catalogFilterController = null;
let catalogFilterSequence = 0;

function buatCardProduk(produk) {
    const card = document.createElement("div");
    card.className = "product-card";
    card.dataset.id = String(produk.id);
    card.dataset.name = String(produk.nama).toLowerCase();
    card.dataset.category = produk.kategori;
    card.dataset.categoryId = String(produk.category_id || 0);
    card.dataset.productName = produk.nama;
    card.dataset.price = String(produk.harga);
    card.dataset.stock = String(produk.stok);
    card.dataset.image = produk.gambar;

    let favoriteButton = null;
    if (!isGuest) {
        favoriteButton = document.createElement("button");
        favoriteButton.className = "favorite-btn";
        favoriteButton.type = "button";
        favoriteButton.dataset.id = String(produk.id);
        favoriteButton.dataset.name = produk.nama;
        favoriteButton.dataset.category = produk.kategori;
        favoriteButton.dataset.price = String(produk.harga);
        favoriteButton.dataset.image = produk.gambar;
        favoriteButton.textContent = "☆";
        favoriteButton.setAttribute("aria-label", "Tambahkan ke favorit");
    }

    const imageWrap = document.createElement("div");
    imageWrap.className = "product-image";
    const image = document.createElement("img");
    image.src = produk.gambar;
    image.alt = produk.nama;
    imageWrap.appendChild(image);

    const info = document.createElement("div");
    info.className = "product-info";
    const category = document.createElement("p");
    category.textContent = produk.kategori;
    const name = document.createElement("h4");
    name.textContent = produk.nama;
    const price = document.createElement("span");
    price.textContent = "Rp " + Number(produk.harga).toLocaleString("id-ID");
    const stock = document.createElement("small");
    stock.textContent = "Stok: " + Number(produk.stok).toLocaleString("id-ID");
    info.append(category, name, price, stock);

    const buyButton = document.createElement("button");
    buyButton.type = "button";
    buyButton.className = "buy-btn";
    buyButton.dataset.id = String(produk.id);
    buyButton.dataset.name = produk.nama;
    buyButton.dataset.category = produk.kategori;
    buyButton.dataset.price = String(produk.harga);
    buyButton.textContent = Number(produk.stok) > 0 ? "Beli" : "Stok Habis";
    buyButton.disabled = Number(produk.stok) <= 0;

    card.append(imageWrap, info, buyButton);
    if (favoriteButton) card.prepend(favoriteButton);
    return card;
}

function renderProductPagination() {
    if (!productPagination) return;
    productPagination.replaceChildren();
    const totalPages = Math.ceil(catalogProducts.length / productPerPage);
    if (totalPages <= 1) return;

    const addPageButton = (label, page, disabled = false, active = false) => {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = label;
        button.disabled = disabled;
        button.className = active ? "page-number active" : "page-number";
        button.addEventListener("click", () => {
            productCurrentPage = page;
            renderProductPage();
        });
        productPagination.appendChild(button);
    };

    addPageButton("Sebelumnya", Math.max(1, productCurrentPage - 1), productCurrentPage === 1);
    for (let page = 1; page <= totalPages; page++) {
        addPageButton(String(page), page, false, page === productCurrentPage);
    }
    addPageButton("Berikutnya", Math.min(totalPages, productCurrentPage + 1), productCurrentPage === totalPages);
}

function renderProductPage() {
    if (!productList) return;
    const totalPages = Math.ceil(catalogProducts.length / productPerPage);
    productCurrentPage = totalPages ? Math.min(Math.max(1, productCurrentPage), totalPages) : 1;
    productList.replaceChildren();

    if (catalogProducts.length === 0) {
        const empty = document.createElement("p");
        empty.className = "empty-product";
        empty.textContent = categoryFilterActiveId !== "all"
            ? "Belum ada produk dalam kategori ini."
            : (productSearchInput?.value.trim() ? "Belum ada produk dalam kategori ini." : "Belum ada produk yang tersedia.");
        productList.appendChild(empty);
        productPagination?.replaceChildren();
        productFilterStatus && (productFilterStatus.hidden = true);
        return;
    }

    const start = (productCurrentPage - 1) * productPerPage;
    const visibleProducts = catalogProducts.slice(start, start + productPerPage);
    const fragment = document.createDocumentFragment();
    visibleProducts.forEach(produk => fragment.appendChild(buatCardProduk(produk)));
    productList.appendChild(fragment);
    perbaruiTombolFavorit();
    renderProductPagination();
}

async function refreshProductCatalog() {
    if (!productList || !productSearchInput) return [];
    catalogFilterController?.abort();
    catalogFilterController = new AbortController();
    const sequence = ++catalogFilterSequence;
    const keyword = productSearchInput.value.trim();
    const endpoint = productSearchInput.dataset.searchEndpoint;
    const url = new URL(endpoint, window.location.href);
    url.searchParams.set("filter_products", "1");
    url.searchParams.set("category_id", categoryFilterActiveId);
    url.searchParams.set("keyword", keyword);
    productFilterStatus.textContent = "Memuat produk…";
    productFilterStatus.hidden = false;
    productList.classList.add("is-updating");

    try {
        const response = await fetch(url, {
            headers: { "Accept": "application/json" },
            signal: catalogFilterController.signal
        });
        const products = await response.json();
        if (!response.ok) throw new Error(products.error || "Daftar produk gagal dimuat.");
        if (sequence !== catalogFilterSequence) return catalogProducts;
        catalogProducts = Array.isArray(products) ? products : [];
        productCurrentPage = 1;
        productFilterStatus.hidden = true;
        renderProductPage();
        return catalogProducts;
    } catch (error) {
        if (error.name === "AbortError") return catalogProducts;
        if (sequence === catalogFilterSequence) {
            productFilterStatus.textContent = "Produk gagal dimuat. Silakan coba lagi.";
            productList.replaceChildren();
            productPagination?.replaceChildren();
        }
        return [];
    } finally {
        if (sequence === catalogFilterSequence) productList.classList.remove("is-updating");
    }
}

async function bukaProdukHasilPencarian(idProduk) {
    await refreshProductCatalog();
    const index = catalogProducts.findIndex(item => Number(item.id) === Number(idProduk));

    if (index >= 0) {
        productCurrentPage = Math.floor(index / productPerPage) + 1;
        renderProductPage();
        const card = [...(productList?.querySelectorAll(".product-card") || [])]
            .find(item => Number(item.dataset.id) === Number(idProduk));
        card?.scrollIntoView({ behavior: "smooth", block: "center" });
        bukaDetailProduk(idProduk, card || productSearchInput);
    } else {
        bukaDetailProduk(idProduk, productSearchInput);
    }
}

categoryButtons.forEach(button => {
    button.addEventListener("click", function () {
        categoryFilterActiveId = this.dataset.categoryId || "all";
        categoryButtons.forEach(item => item.classList.toggle("active", item === this));
        clearTimeout(catalogFilterTimer);
        refreshProductCatalog();

        const keyword = productSearchInput?.value.trim() || "";
        if (keyword) {
            clearTimeout(productSearchTimer);
            cariProdukNavbar(keyword);
        }
    });
});

catalogProducts = catalogProducts.map(product => ({
    ...product,
    category_id: Number(product.category_id || 0),
    harga: Number(product.harga || 0),
    stok: Number(product.stok || 0)
}));
renderProductPage();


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
    if (!helpPage) return;
    helpPage.classList.add("show");
    helpPage.setAttribute("aria-hidden", "false");
    closeHelp?.focus();
});

function tutupBantuan() {
    helpPage?.classList.remove("show");
    helpPage?.setAttribute("aria-hidden", "true");
}

if (closeHelp && helpPage) {
    closeHelp.addEventListener("click", tutupBantuan);
}

if (helpPage) {

    helpPage.addEventListener("click", function (event) {

        if (event.target === helpPage) {
            tutupBantuan();
        }

    });

}

document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && helpPage?.classList.contains("show")) {
        tutupBantuan();
    }
});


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


/* =========================================
   21. PARALLAX RINGAN PADA BANNER PROMOSI
   Hanya menggeser gambar sedikit saat scroll;
   tidak mengubah posisi track atau slide carousel.
========================================= */
(() => {
    const carousel = document.getElementById("bannerCarousel");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const lowPowerDevice =
        (navigator.hardwareConcurrency > 0 && navigator.hardwareConcurrency <= 2) ||
        Boolean(navigator.connection?.saveData);

    if (!carousel || reduceMotion.matches || lowPowerDevice) return;

    const images = carousel.querySelectorAll(
        ".banner-slide > img, .banner-slide-link > img"
    );
    if (!images.length) return;

    let frameId = 0;

    function updateBannerParallax() {
        frameId = 0;

        if (window.innerWidth < 768 || reduceMotion.matches) {
            images.forEach((image) => image.style.setProperty("--banner-scroll-shift", "0px"));
            return;
        }

        const bounds = carousel.getBoundingClientRect();
        const travel = Math.max(1, (window.innerHeight + bounds.height) / 2);
        const position = (bounds.top + bounds.height / 2 - window.innerHeight / 2) / travel;
        const shift = Math.round(Math.max(-1, Math.min(1, position)) * -4);

        images.forEach((image) => {
            image.style.setProperty("--banner-scroll-shift", `${shift}px`);
        });
    }

    function scheduleBannerParallax() {
        if (!frameId) frameId = window.requestAnimationFrame(updateBannerParallax);
    }

    window.addEventListener("scroll", scheduleBannerParallax, { passive: true });
    window.addEventListener("resize", scheduleBannerParallax, { passive: true });
    reduceMotion.addEventListener?.("change", scheduleBannerParallax);
    scheduleBannerParallax();
})();
