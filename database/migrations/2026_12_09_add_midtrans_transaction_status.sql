-- Track the latest authenticated Midtrans transaction status for reconciliation.
-- This does not alter the internal payment/order status enums.
ALTER TABLE pembayaran
    ADD COLUMN status_transaksi_midtrans VARCHAR(32) NULL
    AFTER status_pembayaran;
