-- migrate_2025_09_16_add_withdrawals.sql
-- Menambahkan tabel withdrawals untuk fitur penarikan saldo umum (guru)
-- Kompatibel MariaDB 10.4+

CREATE TABLE IF NOT EXISTS withdrawals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  amount BIGINT NOT NULL,
  fee BIGINT DEFAULT 0,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  note VARCHAR(200),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Index tambahan untuk performa panel approval
CREATE INDEX IF NOT EXISTS idx_withdrawals_status ON withdrawals(status);
CREATE INDEX IF NOT EXISTS idx_withdrawals_user_created ON withdrawals(user_id, created_at);
