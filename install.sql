
-- Buat database (jalankan di phpMyAdmin jika DB belum ada):
-- CREATE DATABASE mini_bimbel CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

DROP TABLE IF EXISTS wallet_transactions;
DROP TABLE IF EXISTS wallets;
DROP TABLE IF EXISTS attendances;
DROP TABLE IF EXISTS teaching_schedules;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20),
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','kepala_akademik','kepala_keuangan','walas','guru','siswa') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20),
  name VARCHAR(120) NOT NULL,
  class_name VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE teaching_schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(100) NOT NULL,
  class_name VARCHAR(100) NOT NULL,
  teacher_id INT NOT NULL,
  date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  hourly_fee DECIMAL(12,2) DEFAULT 0,
  status ENUM('draft','submitted','approved','rejected') DEFAULT 'draft',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (teacher_id) REFERENCES users(id)
);

CREATE TABLE attendances (
  id INT AUTO_INCREMENT PRIMARY KEY,
  schedule_id INT NOT NULL,
  who_type ENUM('teacher','student') NOT NULL,
  who_name VARCHAR(120) NOT NULL,
  status ENUM('present','late','absent') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (schedule_id) REFERENCES teaching_schedules(id)
);

CREATE TABLE wallets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  balance_general BIGINT DEFAULT 0,  -- gunakan satuan rupiah
  balance_teaching BIGINT DEFAULT 0,
  points INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE wallet_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  wallet_id INT NOT NULL,
  type ENUM('credit','debit') NOT NULL,
  category VARCHAR(50) NOT NULL,
  amount BIGINT NOT NULL,
  before_balance BIGINT NOT NULL,
  after_balance BIGINT NOT NULL,
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (wallet_id) REFERENCES wallets(id)
);

-- Seed akun demo (password: 123456)
INSERT INTO users(code,name,email,password,role) VALUES
('JETG001','Admin','admin@bimbel.local',  '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','admin'),
('JETG002','Kepala Akademik','akademik@bimbel.local', '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','kepala_akademik'),
('JETG003','Kepala Keuangan','keuangan@bimbel.local', '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','kepala_keuangan'),
('JETG004','Walas','walas@bimbel.local', '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','walas'),
('JETG101','Guru A','guruA@bimbel.local', '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','guru'),
('JETG102','Guru B','guruB@bimbel.local', '$2y$10$9jT07wF9nM8eR4jCw0P6Vek1w8e7B4c3b7J4r0wzFojHxy1uKzN4i','guru');

INSERT INTO students(code,name,class_name) VALUES
('JETS001','Siswa 1','Kelas Reguler 6'),
('JETS002','Siswa 2','Kelas Reguler 6'),
('JETS003','Siswa 3','SMP 7');

-- Buat dompet awal untuk semua user guru/keuangan/akademik/admin
INSERT INTO wallets(user_id) SELECT id FROM users;
