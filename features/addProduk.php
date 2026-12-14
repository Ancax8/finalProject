
<?php
// Ambil kategori yang berstatus aktif
$dataKategori = $db->query("
    SELECT id_kategori, nama_kategori
    FROM kategori
    WHERE status = 'aktif'
    ORDER BY nama_kategori ASC
");
?>

<!-- ==========================================
     FORM TAMBAH PRODUK
========================================== -->

<div class="form-produk">

    <div class="form-header">
        <h2 id="judulFormProdukSuper">Tambah Produk</h2>
        <p id="deskripsiFormProdukSuper">Masukkan informasi produk baru ke dalam katalog.</p>
    </div>

    <form
        id="formProdukSuper"
        action="dashboardSuper.php"
        method="POST"
        enctype="multipart/form-data">

        <input type="hidden" id="edit_id_barang" name="edit_id_barang" value="">

        <div class="form-group">
            <label for="nama_barang">Nama Barang</label>
            <input
                type="text"
                id="nama_barang"
                name="nama_barang"
                data-maxlength="<?= (int) $batasNamaProduk ?>"
                placeholder="Masukkan nama barang"
                required>
            <small id="hitungNamaBarang">0/<?= (int) $batasNamaProduk ?> karakter</small>
        </div>

        <div class="form-group">
            <label for="gambar">Gambar Produk</label>
            <input
                type="file"
                id="gambar"
                name="gambar"
                accept=".jpg,.jpeg,.png,.webp"
                required>
            <div id="gambarProdukSaatIni" hidden style="margin-top:8px;">
                <img id="previewGambarProduk" src="" alt="Gambar produk saat ini"
                    style="width:72px;height:72px;object-fit:cover;border-radius:8px;">
                <span id="namaGambarProdukSaatIni" style="margin-left:8px;"></span>
            </div>
            <small id="bantuanGambarProduk">Format gambar JPG, JPEG, PNG, atau WEBP.</small>
        </div>

        <div class="form-group">
            <label for="stok_barang">Jumlah Stok</label>
            <input
                type="number"
                id="stok_barang"
                name="stok_barang"
                placeholder="Masukkan jumlah stok"
                min="0"
                required>
        </div>

        <div class="form-group">
            <label for="harga_barang">Harga Barang</label>
            <input
                type="number"
                id="harga_barang"
                name="harga_barang"
                placeholder="Masukkan harga barang"
                min="0"
                step="1"
                required>
        </div>

        <div class="form-group">
            <label for="kategori">Kategori Barang</label>

            <select
                id="kategori"
                name="kategori"
                required>

                <option value="">-- Pilih Kategori --</option>

                <?php if ($dataKategori): ?>
                    <?php while ($kategori = $dataKategori->fetch_assoc()): ?>
                        <option value="<?= (int) $kategori['id_kategori'] ?>">
                            <?= htmlspecialchars($kategori['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>

            </select>
        </div>

        <div class="form-group">
            <label for="deskripsi">Deskripsi Produk</label>
            <textarea
                id="deskripsi"
                name="deskripsi"
                <?php if ($batasDeskripsiProduk !== null): ?>data-maxlength="<?= (int) $batasDeskripsiProduk ?>"<?php endif; ?>
                placeholder="Masukkan deskripsi produk"
                required></textarea>
            <?php if ($batasDeskripsiProduk !== null): ?>
                <small id="hitungDeskripsiProduk">0/<?= (int) $batasDeskripsiProduk ?> karakter</small>
            <?php endif; ?>
        </div>

        <button
            type="submit"
            id="tombolSimpanProdukSuper"
            name="tambah"
            class="btn-simpan">

            <i class="ph ph-floppy-disk"></i>
            Simpan Produk

        </button>

    </form>

</div>
