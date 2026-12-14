-- Preserve order and finance history when a user account is physically deleted.
-- Reports must use LEFT JOIN users and display "Akun dihapus" for NULL owners.
ALTER TABLE pesanan
    DROP FOREIGN KEY fk_pesanan_users,
    MODIFY COLUMN id_pengguna INT NULL;

ALTER TABLE pesanan
    ADD CONSTRAINT fk_pesanan_users
        FOREIGN KEY (id_pengguna) REFERENCES users (id_user)
        ON DELETE SET NULL
        ON UPDATE CASCADE;
