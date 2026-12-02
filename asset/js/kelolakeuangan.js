
document.addEventListener("DOMContentLoaded", function () {
    const tanggalAwal = document.getElementById("tanggal_awal");
    const tanggalAkhir = document.getElementById("tanggal_akhir");
    const filterForm = document.getElementById("filterLaporan");
    const tombolExport = document.getElementById("btnExportExcel");
    const tombolCetak = document.getElementById("btnCetakLaporan");

    // Validasi rentang tanggal sebelum menampilkan laporan.
    if (filterForm) {
        filterForm.addEventListener("submit", function (event) {
            if (
                tanggalAwal &&
                tanggalAkhir &&
                tanggalAwal.value &&
                tanggalAkhir.value &&
                tanggalAwal.value > tanggalAkhir.value
            ) {
                event.preventDefault();
                alert("Tanggal awal tidak boleh melebihi tanggal akhir.");
            }
        });
    }

    // Export laporan sesuai tanggal yang dipilih.
    if (tombolExport) {
        tombolExport.addEventListener("click", function () {
            if (!tanggalAwal.value || !tanggalAkhir.value) {
                alert("Silakan pilih tanggal awal dan tanggal akhir.");
                return;
            }

            if (tanggalAwal.value > tanggalAkhir.value) {
                alert("Tanggal awal tidak boleh melebihi tanggal akhir.");
                return;
            }

            const url = new URL(
                tombolExport.dataset.exportUrl,
                window.location.href
            );

            url.searchParams.set("tanggal_awal", tanggalAwal.value);
            url.searchParams.set("tanggal_akhir", tanggalAkhir.value);

            window.location.href = url.toString();
        });
    }

    // Cetak laporan.
    if (tombolCetak) {
        tombolCetak.addEventListener("click", function () {
            window.print();
        });
    }
});
