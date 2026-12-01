
document.addEventListener("DOMContentLoaded", () => {
    const saveAddressButton = document.getElementById("saveAddressButton");
    const addressFeedback = document.getElementById("addressFeedback");
    const nameInput = document.getElementById("nama_penerima");
    const addressInput = document.getElementById("alamat_penerima");
    const orderForm = document.getElementById("orderForm");
    const payButton = document.getElementById("payButton");

    // Simpan kondisi awal alamat yang sudah tersimpan.
    let savedName = nameInput?.value.trim() || "";
    let savedAddress = addressInput?.value.trim() || "";

    // Periksa apakah pengguna mengubah nama atau alamat.
    function hasChanges() {
        const currentName = nameInput?.value.trim() || "";
        const currentAddress = addressInput?.value.trim() || "";

        return currentName !== savedName ||
               currentAddress !== savedAddress;
    }

    // Berikan informasi jika ada perubahan alamat.
    function checkAddressChanges() {
        if (!saveAddressButton) return;

        saveAddressButton.textContent = hasChanges()
            ? "Simpan perubahan"
            : "Simpan alamat";
    }

    // Pantau perubahan input.
    [nameInput, addressInput].forEach((input) => {
        if (input) {
            input.addEventListener("input", () => {
                if (addressFeedback) {
                    addressFeedback.textContent = "";
                    addressFeedback.className = "field-feedback";
                }

                checkAddressChanges();
            });
        }
    });

    // Simpan alamat ke database melalui PHP.
    if (saveAddressButton) {
        saveAddressButton.addEventListener("click", () => {
            const name = nameInput?.value.trim() || "";
            const address = addressInput?.value.trim() || "";

            if (!name || !address) {
                addressFeedback.textContent =
                    "Nama penerima dan alamat harus diisi.";
                addressFeedback.className = "field-feedback error";
                return;
            }

            if (address.length > 255) {
                addressFeedback.textContent =
                    "Alamat maksimal 255 karakter.";
                addressFeedback.className = "field-feedback error";
                return;
            }

            const saveForm = document.createElement("form");
            saveForm.method = "POST";
            saveForm.action = "pembayaran.php";

            const fields = {
                action: "save_address",
                nama_penerima: name,
                alamat_penerima: address
            };

            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = key;
                input.value = value;
                saveForm.appendChild(input);
            });

            document.body.appendChild(saveForm);

            saveAddressButton.disabled = true;
            saveAddressButton.textContent = "Menyimpan...";

            saveForm.submit();
        });
    }

    // Pastikan perubahan alamat disimpan sebelum membuat pesanan.
    if (orderForm) {
        orderForm.addEventListener("submit", (event) => {
            const name = nameInput?.value.trim() || "";
            const address = addressInput?.value.trim() || "";

            if (!name || !address) {
                event.preventDefault();

                addressFeedback.textContent =
                    "Isi nama penerima dan alamat terlebih dahulu.";
                addressFeedback.className = "field-feedback error";

                return;
            }

            if (address.length > 255) {
                event.preventDefault();

                addressFeedback.textContent =
                    "Alamat maksimal 255 karakter.";
                addressFeedback.className = "field-feedback error";

                return;
            }

            if (hasChanges()) {
                event.preventDefault();

                addressFeedback.textContent =
                    "Alamat mengalami perubahan. Klik Simpan alamat terlebih dahulu.";
                addressFeedback.className = "field-feedback error";

                return;
            }

            if (payButton) {
                payButton.disabled = true;
                payButton.textContent = "Memproses pesanan...";
            }
        });
    }
});
// ==================================================
// KEMBALI KE DASHBOARD USER
// ==================================================

document.addEventListener("click", function (event) {

    const button = event.target.closest("[data-close-checkout]");

    if (!button) return;

    event.preventDefault();

    try {

        // Ambil elemen modal dari halaman Dashboard User
        const parentDocument = window.parent.document;

        const modal = parentDocument.getElementById("paymentModal");
        const frame = parentDocument.getElementById("paymentFrame");

        if (!modal || !frame) {
            console.error("Modal checkout atau iframe tidak ditemukan.");
            return;
        }

        // Tutup popup checkout
        modal.classList.remove("show");

        // Bersihkan iframe
        frame.src = "about:blank";

    } catch (error) {

        console.error("Gagal menutup popup checkout:", error);

    }

});