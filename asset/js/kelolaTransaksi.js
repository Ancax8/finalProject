/*
 * Kelola Transaksi - shared JavaScript for Admin and Super Admin.
 * The first initializer serves kelolaTransaksi.php; the second serves dashboardSuper.php.
 */

(() => {
    'use strict';

    const dataElement = document.getElementById('transaction-data');
    if (!dataElement) return;
    const transactions = JSON.parse(dataElement.textContent || '[]');

    const listElement = document.getElementById('transaction-list');
    const emptyElement = document.getElementById('transaction-empty');
    const searchElement = document.getElementById('transaction-search');
    const totalElement = document.getElementById('transaction-total');
    const paginationInfo = document.getElementById('pagination-info');
    const pageCurrent = document.getElementById('page-current');
    const prevButton = document.getElementById('page-prev');
    const nextButton = document.getElementById('page-next');
    const tabs = [...document.querySelectorAll('.transaction-tab')];

    const perPage = 20;
    let activeFilter = 'semua';
    let currentPage = 1;
    let filteredTransactions = [];

    const statusLabels = {
        menunggu_pembayaran: 'Menunggu Pembayaran',
        diproses: 'Diproses',
        dikirim: 'Dikirim',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
        berhasil: 'Berhasil',
        pending: 'Pending',
        kedaluwarsa: 'Kedaluwarsa',
        gagal: 'Gagal',
        belum_ada: 'Belum Ada'
    };

    const formatRupiah = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(Number(value) || 0);

    const labelStatus = value => statusLabels[value] ||
        String(value || '-').replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase());

    const isWaitingPayment = order =>
        order.status_pembayaran === 'pending' ||
        !order.status_pembayaran;

    const matchesFilter = (order, filter) => {
        switch (filter) {
            case 'menunggu_pembayaran':
                return isWaitingPayment(order) && order.status_pesanan !== 'dibatalkan';
            case 'perlu_dikirim':
                return order.status_pesanan === 'diproses' && order.status_pembayaran === 'berhasil';
            case 'dikirim':
                return order.status_pesanan === 'dikirim';
            case 'selesai':
                return order.status_pesanan === 'selesai';
            case 'dibatalkan':
                return order.status_pesanan === 'dibatalkan';
            default:
                return true;
        }
    };

    const searchableText = order => [
        order.kode_pesanan,
        order.id_pesanan,
        order.id_pengguna ?? 'Akun dihapus',
        order.tanggal_pesanan,
        order.status_pesanan,
        order.status_pembayaran,
        order.metode_pembayaran
    ].join(' ').toLocaleLowerCase('id-ID');

    function updateTabCounts() {
        const counts = {
            semua: transactions.length,
            menunggu_pembayaran: transactions.filter(order => matchesFilter(order, 'menunggu_pembayaran')).length,
            perlu_dikirim: transactions.filter(order => matchesFilter(order, 'perlu_dikirim')).length,
            dikirim: transactions.filter(order => matchesFilter(order, 'dikirim')).length,
            selesai: transactions.filter(order => matchesFilter(order, 'selesai')).length,
            dibatalkan: transactions.filter(order => matchesFilter(order, 'dibatalkan')).length
        };

        Object.entries(counts).forEach(([key, value]) => {
            const countElement = document.querySelector(`[data-count="${key}"]`);
            if (countElement) countElement.textContent = value;
        });
    }

    function createInfoLine(label, value) {
        const paragraph = document.createElement('p');
        paragraph.append(`${label}: `);
        const strong = document.createElement('strong');
        strong.textContent = value;
        paragraph.appendChild(strong);
        return paragraph;
    }

    function createDetailSection(order) {
        const details = document.createElement('details');
        details.className = 'transaction-detail';

        const summary = document.createElement('summary');
        summary.textContent = 'Lihat Detail Barang';
        details.appendChild(summary);

        const detailList = document.createElement('div');
        detailList.className = 'detail-list';
        detailList.textContent = 'Detail barang belum dimuat.';
        details.appendChild(detailList);

        let loaded = false;
        let loading = false;

        details.addEventListener('toggle', async () => {
            if (!details.open || loaded || loading) return;

            loading = true;
            detailList.textContent = 'Memuat detail barang...';

            try {
                const response = await fetch(
                    `getDetailPesanan.php?id_pesanan=${encodeURIComponent(order.id_pesanan)}`,
                    { headers: { 'Accept': 'application/json' } }
                );
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Gagal memuat detail barang.');
                }

                detailList.replaceChildren();

                if (!result.items.length) {
                    detailList.textContent = 'Detail barang tidak ditemukan.';
                } else {
                    result.items.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'detail-item';

                        const name = document.createElement('span');
                        name.textContent = `${item.nama_barang} × ${item.jumlah}`;

                        const subtotal = document.createElement('strong');
                        subtotal.textContent = formatRupiah(item.subtotal);

                        row.append(name, subtotal);
                        detailList.appendChild(row);
                    });
                }

                loaded = true;
            } catch (error) {
                detailList.textContent = 'Gagal memuat detail barang. Tutup lalu buka kembali untuk mencoba lagi.';
                console.error(error);
            } finally {
                loading = false;
            }
        });

        return details;
    }

    function createTransactionCard(order) {
        const card = document.createElement('article');
        card.className = 'transaction-card';

        const header = document.createElement('div');
        header.className = 'transaction-header';

        const headingInfo = document.createElement('div');
        const code = document.createElement('strong');
        code.textContent = order.kode_pesanan || `Pesanan #${order.id_pesanan}`;
        const date = document.createElement('small');
        date.textContent = order.tanggal_pesanan || '-';
        headingInfo.append(code, date);

        const status = document.createElement('span');
        status.className = 'status';
        status.textContent = labelStatus(order.status_pesanan);
        header.append(headingInfo, status);

        const info = document.createElement('div');
        info.className = 'transaction-info';
        info.append(
            createInfoLine('ID Pengguna', order.id_pengguna !== null ? order.id_pengguna : 'Akun dihapus'),
            createInfoLine('Total', formatRupiah(order.total_harga)),
            createInfoLine('Metode pembayaran', order.metode_pembayaran || '-'),
            createInfoLine('Status pembayaran', labelStatus(order.status_pembayaran || 'belum_ada'))
        );

        card.append(header, info, createDetailSection(order));

        let nextStatus = null;
        if (order.status_pesanan === 'diproses' && order.status_pembayaran === 'berhasil') {
            nextStatus = 'dikirim';
        } else if (order.status_pesanan === 'dikirim' && order.status_pembayaran === 'berhasil') {
            nextStatus = 'selesai';
        }

        if (nextStatus) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.className = 'status-form';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id_pesanan';
            idInput.value = order.id_pesanan;

            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status_pesanan';
            statusInput.value = nextStatus;

            const button = document.createElement('button');
            button.type = 'submit';
            button.name = 'ubah_status';
            button.textContent = `Tandai ${labelStatus(nextStatus)}`;

            form.append(idInput, statusInput, button);
            card.appendChild(form);
        }

        return card;
    }

    function render() {
        const query = searchElement.value.trim().toLocaleLowerCase('id-ID');

        filteredTransactions = transactions.filter(order =>
            matchesFilter(order, activeFilter) &&
            (!query || searchableText(order).includes(query))
        );

        const totalPages = Math.max(1, Math.ceil(filteredTransactions.length / perPage));
        currentPage = Math.min(currentPage, totalPages);

        const startIndex = (currentPage - 1) * perPage;
        const visibleTransactions = filteredTransactions.slice(startIndex, startIndex + perPage);

        listElement.replaceChildren();
        visibleTransactions.forEach(order => listElement.appendChild(createTransactionCard(order)));

        emptyElement.hidden = filteredTransactions.length !== 0;
        totalElement.textContent = `${filteredTransactions.length} Transaksi`;
        paginationInfo.textContent = filteredTransactions.length
            ? `Menampilkan ${startIndex + 1}–${startIndex + visibleTransactions.length} dari ${filteredTransactions.length} transaksi`
            : 'Menampilkan 0 transaksi';

        pageCurrent.textContent = `${currentPage} / ${totalPages}`;
        prevButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= totalPages;
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            activeFilter = tab.dataset.filter;
            currentPage = 1;

            tabs.forEach(item => {
                const active = item === tab;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            render();
        });
    });

    searchElement.addEventListener('input', () => {
        currentPage = 1;
        render();
    });

    prevButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            render();
        }
    });

    nextButton.addEventListener('click', () => {
        const totalPages = Math.ceil(filteredTransactions.length / perPage);
        if (currentPage < totalPages) {
            currentPage++;
            render();
        }
    });

    updateTabCounts();
    render();
})();

(() => {
    'use strict';

    const dataElement = document.getElementById('super-transaction-data');
    if (!dataElement) return;
    const transactions = JSON.parse(dataElement.textContent || '[]');

    const listElement = document.getElementById('super-transaction-list');
    const emptyElement = document.getElementById('super-transaction-empty');
    const searchElement = document.getElementById('super-transaction-search');
    const totalElement = document.getElementById('super-transaction-total');
    const paginationInfo = document.getElementById('super-pagination-info');
    const pageCurrent = document.getElementById('super-page-current');
    const prevButton = document.getElementById('super-page-prev');
    const nextButton = document.getElementById('super-page-next');
    const tabs = [...document.querySelectorAll('.super-transaction-tab')];

    const perPage = 20;
    let activeFilter = 'semua';
    let currentPage = 1;
    let filteredTransactions = [];

    const statusLabels = {
        menunggu_pembayaran: 'Menunggu Pembayaran',
        diproses: 'Diproses',
        dikirim: 'Dikirim',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
        berhasil: 'Berhasil',
        pending: 'Pending',
        kedaluwarsa: 'Kedaluwarsa',
        gagal: 'Gagal',
        belum_ada: 'Belum Ada'
    };

    const formatRupiah = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(Number(value) || 0);

    const labelStatus = value => statusLabels[value] ||
        String(value || '-').replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase());

    const isWaitingPayment = order =>
        order.status_pembayaran === 'pending' ||
        !order.status_pembayaran;

    const matchesFilter = (order, filter) => {
        switch (filter) {
            case 'menunggu_pembayaran':
                return isWaitingPayment(order) && order.status_pesanan !== 'dibatalkan';
            case 'perlu_dikirim':
                return order.status_pesanan === 'diproses' && order.status_pembayaran === 'berhasil';
            case 'dikirim':
                return order.status_pesanan === 'dikirim';
            case 'selesai':
                return order.status_pesanan === 'selesai';
            case 'dibatalkan':
                return order.status_pesanan === 'dibatalkan';
            default:
                return true;
        }
    };

    const searchableText = order => [
        order.kode_pesanan,
        order.id_pesanan,
        order.id_pengguna ?? 'Akun dihapus',
        order.tanggal_pesanan,
        order.status_pesanan,
        order.status_pembayaran,
        order.metode_pembayaran
    ].join(' ').toLocaleLowerCase('id-ID');

    function updateTabCounts() {
        const counts = {
            semua: transactions.length,
            menunggu_pembayaran: transactions.filter(order => matchesFilter(order, 'menunggu_pembayaran')).length,
            perlu_dikirim: transactions.filter(order => matchesFilter(order, 'perlu_dikirim')).length,
            dikirim: transactions.filter(order => matchesFilter(order, 'dikirim')).length,
            selesai: transactions.filter(order => matchesFilter(order, 'selesai')).length,
            dibatalkan: transactions.filter(order => matchesFilter(order, 'dibatalkan')).length
        };

        Object.entries(counts).forEach(([key, value]) => {
            const countElement = document.querySelector(`[data-super-count="${key}"]`);
            if (countElement) countElement.textContent = value;
        });
    }

    function createInfoLine(label, value) {
        const paragraph = document.createElement('p');
        paragraph.append(`${label}: `);
        const strong = document.createElement('strong');
        strong.textContent = value;
        paragraph.appendChild(strong);
        return paragraph;
    }

    function createDetailSection(order) {
        const details = document.createElement('details');
        details.className = 'super-transaction-detail';

        const summary = document.createElement('summary');
        summary.textContent = 'Lihat Detail Barang';
        details.appendChild(summary);

        const detailList = document.createElement('div');
        detailList.className = 'super-transaction-detail-list';
        detailList.textContent = 'Detail barang belum dimuat.';
        details.appendChild(detailList);

        let loaded = false;
        let loading = false;

        details.addEventListener('toggle', async () => {
            if (!details.open || loaded || loading) return;

            loading = true;
            detailList.textContent = 'Memuat detail barang...';

            try {
                const response = await fetch(
                    `getDetailPesanan.php?id_pesanan=${encodeURIComponent(order.id_pesanan)}`,
                    { headers: { 'Accept': 'application/json' } }
                );
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Gagal memuat detail barang.');
                }

                detailList.replaceChildren();

                if (!result.items.length) {
                    detailList.textContent = 'Detail barang tidak ditemukan.';
                } else {
                    result.items.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'super-transaction-detail-row';

                        const name = document.createElement('span');
                        name.textContent = `${item.nama_barang} × ${item.jumlah}`;

                        const subtotal = document.createElement('strong');
                        subtotal.textContent = formatRupiah(item.subtotal);

                        row.append(name, subtotal);
                        detailList.appendChild(row);
                    });
                }

                loaded = true;
            } catch (error) {
                detailList.textContent = 'Gagal memuat detail barang. Tutup lalu buka kembali untuk mencoba lagi.';
                console.error(error);
            } finally {
                loading = false;
            }
        });

        return details;
    }

    function createTransactionCard(order) {
        const card = document.createElement('article');
        card.className = 'super-transaction-card';

        const header = document.createElement('div');
        header.className = 'super-transaction-card-head';

        const headingInfo = document.createElement('div');
        const code = document.createElement('strong');
        code.textContent = order.kode_pesanan || `Pesanan #${order.id_pesanan}`;
        const date = document.createElement('small');
        date.textContent = order.tanggal_pesanan || '-';
        headingInfo.append(code, date);

        const status = document.createElement('span');
        status.className = 'super-transaction-status';
        status.textContent = labelStatus(order.status_pesanan);
        header.append(headingInfo, status);

        const info = document.createElement('div');
        info.className = 'super-transaction-info';
        info.append(
            createInfoLine('ID Pengguna', order.id_pengguna !== null ? order.id_pengguna : 'Akun dihapus'),
            createInfoLine('Total', formatRupiah(order.total_harga)),
            createInfoLine('Metode pembayaran', order.metode_pembayaran || '-'),
            createInfoLine('Status pembayaran', labelStatus(order.status_pembayaran || 'belum_ada'))
        );

        card.append(header, info, createDetailSection(order));

        let nextStatus = null;
        if (order.status_pesanan === 'diproses' && order.status_pembayaran === 'berhasil') {
            nextStatus = 'dikirim';
        } else if (order.status_pesanan === 'dikirim' && order.status_pembayaran === 'berhasil') {
            nextStatus = 'selesai';
        }

        if (nextStatus) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'dashboardSuper.php?fitur=transaksi#panel-transaksi';
            form.className = 'super-transaction-form';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id_pesanan';
            idInput.value = order.id_pesanan;

            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status_pesanan';
            statusInput.value = nextStatus;

            const button = document.createElement('button');
            button.type = 'submit';
            button.name = 'ubah_status';
            button.textContent = `Tandai ${labelStatus(nextStatus)}`;

            form.append(idInput, statusInput, button);
            card.appendChild(form);
        }

        return card;
    }

    function render() {
        const query = searchElement.value.trim().toLocaleLowerCase('id-ID');

        filteredTransactions = transactions.filter(order =>
            matchesFilter(order, activeFilter) &&
            (!query || searchableText(order).includes(query))
        );

        const totalPages = Math.max(1, Math.ceil(filteredTransactions.length / perPage));
        currentPage = Math.min(currentPage, totalPages);

        const startIndex = (currentPage - 1) * perPage;
        const visibleTransactions = filteredTransactions.slice(startIndex, startIndex + perPage);

        listElement.replaceChildren();
        visibleTransactions.forEach(order => listElement.appendChild(createTransactionCard(order)));

        emptyElement.hidden = filteredTransactions.length !== 0;
        totalElement.textContent = `${filteredTransactions.length} Transaksi`;
        paginationInfo.textContent = filteredTransactions.length
            ? `Menampilkan ${startIndex + 1}–${startIndex + visibleTransactions.length} dari ${filteredTransactions.length} transaksi`
            : 'Menampilkan 0 transaksi';

        pageCurrent.textContent = `${currentPage} / ${totalPages}`;
        prevButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= totalPages;
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            activeFilter = tab.dataset.superFilter;
            currentPage = 1;

            tabs.forEach(item => {
                const active = item === tab;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            render();
        });
    });

    searchElement.addEventListener('input', () => {
        currentPage = 1;
        render();
    });

    prevButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            render();
        }
    });

    nextButton.addEventListener('click', () => {
        const totalPages = Math.ceil(filteredTransactions.length / perPage);
        if (currentPage < totalPages) {
            currentPage++;
            render();
        }
    });

    updateTabCounts();
    render();
})();
