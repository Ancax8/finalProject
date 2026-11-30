document.addEventListener("DOMContentLoaded", () => {
    const saveAddressButton = document.getElementById("saveAddressButton");
    const addressFeedback = document.getElementById("addressFeedback");
    const nameInput = document.getElementById("nama_penerima");
    const addressInput = document.getElementById("alamat_penerima");
    const orderForm = document.getElementById("orderForm");
    const payButton = document.getElementById("payButton");

    // Simpan alamat ke session PHP agar bisa digunakan saat pesanan dibuat.
    if (saveAddressButton) {
        saveAddressButton.addEventListener("click", () => {
            const name = nameInput.value.trim();
            const address = addressInput.value.trim();

            if (!name || !address) {
                addressFeedback.textContent = "Nama penerima dan alamat harus diisi.";
                addressFeedback.className = "field-feedback error";
                return;
            }

            const saveForm = document.createElement("form");
            saveForm.method = "post";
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

    // Cegah pesanan dikirim jika alamat belum diisi.
    if (orderForm) {
        orderForm.addEventListener("submit", (event) => {
            const name = nameInput?.value.trim() || "";
            const address = addressInput?.value.trim() || "";

            if (!name || !address) {
                event.preventDefault();
                addressFeedback.textContent = "Isi nama penerima dan alamat terlebih dahulu, lalu simpan.";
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
