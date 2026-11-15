-- =====================================================================
--  RakitKu - database.sql
--  Cara pakai: phpMyAdmin -> tab "Import" -> pilih file ini -> Go.
--  PERHATIAN: file ini menghapus lalu membuat ulang semua tabel,
--  jadi data lama di database `pcstore` akan hilang.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pcstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pcstore;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- USERS  (role: 'user' atau 'admin')
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  phone       VARCHAR(30)  DEFAULT NULL,
  address     TEXT         DEFAULT NULL,
  role        ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CATEGORIES  (slug dipakai di URL dan sebagai nama "slot" di PC Builder)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(80) NOT NULL,
  slug  VARCHAR(80) NOT NULL UNIQUE,
  sort  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PRODUCTS
--   price             : harga normal (sebelum diskon)
--   discount_percent  : 0-90. Harga jual = price - diskon
--   image             : nama file di assets/img/products/ (boleh banyak, pisah koma)
--   specs             : JSON  {"Nama spesifikasi":"nilai", ...}
--   socket / ram_type / wattage / tdp : dipakai cek kompatibilitas PC Builder
-- ---------------------------------------------------------------------
CREATE TABLE products (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id       INT UNSIGNED NOT NULL,
  name              VARCHAR(180) NOT NULL,
  slug              VARCHAR(200) NOT NULL UNIQUE,
  brand             VARCHAR(60)  NOT NULL,
  price             INT UNSIGNED NOT NULL,
  discount_percent  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  stock             INT UNSIGNED NOT NULL DEFAULT 0,
  image             VARCHAR(500) DEFAULT NULL,
  description       TEXT,
  specs             TEXT,
  socket            VARCHAR(20) DEFAULT NULL,
  ram_type          VARCHAR(10) DEFAULT NULL,
  wattage           SMALLINT UNSIGNED DEFAULT NULL,
  tdp               SMALLINT UNSIGNED DEFAULT NULL,
  is_new            TINYINT(1) NOT NULL DEFAULT 0,
  is_bestseller     TINYINT(1) NOT NULL DEFAULT 0,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX idx_products_category (category_id),
  INDEX idx_products_brand (brand)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ORDERS & ORDER_ITEMS  (nama + harga produk disalin supaya riwayat tetap utuh)
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  order_code      VARCHAR(30) NOT NULL UNIQUE,
  recipient_name  VARCHAR(100) NOT NULL,
  phone           VARCHAR(30)  NOT NULL,
  address         TEXT NOT NULL,
  city            VARCHAR(80)  NOT NULL,
  postal_code     VARCHAR(10)  NOT NULL,
  courier         VARCHAR(40)  NOT NULL,
  shipping_cost   INT UNSIGNED NOT NULL DEFAULT 0,
  payment_method  VARCHAR(40)  NOT NULL,
  subtotal        INT UNSIGNED NOT NULL,
  total           INT UNSIGNED NOT NULL,
  status          ENUM('pending','paid','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  note            VARCHAR(255) DEFAULT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED DEFAULT NULL,
  product_name  VARCHAR(180) NOT NULL,
  price         INT UNSIGNED NOT NULL,
  qty           INT UNSIGNED NOT NULL,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CONTACT MESSAGES (form di halaman Kontak)
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  subject     VARCHAR(150) NOT NULL,
  message     TEXT NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
--  DATA DUMMY
-- =====================================================================

-- Akun demo:  admin@rakitku.test / admin123   |   user@rakitku.test / user123
INSERT INTO users (name, email, password, phone, address, role) VALUES
('Admin RakitKu', 'admin@rakitku.test', '$2y$10$.kOFP/BXT76erVa1jrdv8O9kDn0GTx5VDaGwEGsQs1kiwMCtnF5Ee', '081200000001', 'Jl. Slamet Riyadi No. 1, Surakarta', 'admin'),
('Pengguna Demo',  'user@rakitku.test',  '$2y$10$qYo1.ut2c9t10.HTNTgddOJKwhSQOfm3SFw3Cs2MsyQ2tywOE1jxW', '081200000002', 'Jl. Contoh No. 10, Surakarta', 'user');

INSERT INTO categories (id, name, slug, sort) VALUES
(1,  'Processor',   'processor',   1),
(2,  'Motherboard', 'motherboard', 2),
(3,  'RAM',         'ram',         3),
(4,  'VGA / GPU',   'vga',         4),
(5,  'Storage',     'storage',     5),
(6,  'Power Supply','psu',         6),
(7,  'Casing',      'casing',      7),
(8,  'Cooler',      'cooler',      8),
(9,  'Monitor',     'monitor',     9),
(10, 'Periferal',   'periferal',   10);

-- Urutan kolom:
-- (category_id, name, slug, brand, price, discount_percent, stock, image, description, specs, socket, ram_type, wattage, tdp, is_new, is_bestseller)
-- Gambar: simpan file bernama sama dengan slug (mis. ryzen-5-5600.jpg) di assets/img/products/
INSERT INTO products (category_id, name, slug, brand, price, discount_percent, stock, image, description, specs, socket, ram_type, wattage, tdp, is_new, is_bestseller) VALUES

-- PROCESSOR (id 1-8)
(1, 'AMD Ryzen 5 5600', 'ryzen-5-5600', 'AMD', 1650000, 0, 25, 'ryzen-5-5600.jpg',
 'Prosesor 6 core untuk platform AM4. Pilihan paling masuk akal untuk rakitan gaming 1080p dengan budget terbatas.',
 '{"Core / Thread":"6 / 12","Clock":"3.5 - 4.4 GHz","Cache":"35 MB","TDP":"65 W","Cooler":"Wraith Stealth"}', 'AM4', NULL, NULL, 65, 0, 1),
(1, 'AMD Ryzen 5 7600', 'ryzen-5-7600', 'AMD', 3150000, 0, 18, 'ryzen-5-7600.jpg',
 'Prosesor 6 core generasi Zen 4 di platform AM5 yang mendukung DDR5 dan bisa di-upgrade beberapa tahun ke depan.',
 '{"Core / Thread":"6 / 12","Clock":"3.8 - 5.1 GHz","Cache":"38 MB","TDP":"65 W","Memori":"DDR5"}', 'AM5', NULL, NULL, 65, 0, 0),
(1, 'AMD Ryzen 7 7700', 'ryzen-7-7700', 'AMD', 4400000, 5, 12, 'ryzen-7-7700.jpg',
 'Delapan core untuk gaming sekaligus kerja kreatif seperti editing video dan streaming.',
 '{"Core / Thread":"8 / 16","Clock":"3.8 - 5.3 GHz","Cache":"40 MB","TDP":"65 W","Memori":"DDR5"}', 'AM5', NULL, NULL, 65, 0, 0),
(1, 'AMD Ryzen 7 7800X3D', 'ryzen-7-7800x3d', 'AMD', 6300000, 0, 8, 'ryzen-7-7800x3d.jpg',
 'Prosesor gaming dengan 3D V-Cache. Sangat kuat untuk game yang berat di CPU.',
 '{"Core / Thread":"8 / 16","Clock":"4.2 - 5.0 GHz","Cache":"104 MB (termasuk 3D V-Cache)","TDP":"120 W","Memori":"DDR5"}', 'AM5', NULL, NULL, 120, 1, 0),
(1, 'Intel Core i3-12100F', 'core-i3-12100f', 'Intel', 1350000, 0, 30, 'core-i3-12100f.jpg',
 'Prosesor 4 core yang hemat untuk rakitan entry level. Tidak punya grafis bawaan, jadi butuh VGA.',
 '{"Core / Thread":"4 / 8","Clock":"3.3 - 4.3 GHz","Cache":"12 MB","TDP":"58 W","Grafis bawaan":"Tidak ada"}', 'LGA1700', NULL, NULL, 58, 0, 1),
(1, 'Intel Core i5-12400F', 'core-i5-12400f', 'Intel', 2250000, 10, 20, 'core-i5-12400f.jpg',
 'Enam core dengan performa gaming yang konsisten dan harga bersahabat. Butuh VGA terpisah.',
 '{"Core / Thread":"6 / 12","Clock":"2.5 - 4.4 GHz","Cache":"18 MB","TDP":"65 W","Grafis bawaan":"Tidak ada"}', 'LGA1700', NULL, NULL, 65, 0, 0),
(1, 'Intel Core i5-14400F', 'core-i5-14400f', 'Intel', 3350000, 0, 15, 'core-i5-14400f.jpg',
 'Generasi ke-14 dengan 10 core (6 performa + 4 efisiensi) untuk multitasking yang lebih lega.',
 '{"Core / Thread":"10 / 16","Clock":"2.5 - 4.7 GHz","Cache":"20 MB","TDP":"65 W","Grafis bawaan":"Tidak ada"}', 'LGA1700', NULL, NULL, 65, 1, 0),
(1, 'Intel Core i7-14700K', 'core-i7-14700k', 'Intel', 6900000, 12, 6, 'core-i7-14700k.jpg',
 'Prosesor unlocked 20 core untuk gaming kelas atas, rendering, dan multitasking berat.',
 '{"Core / Thread":"20 / 28","Clock":"3.4 - 5.6 GHz","Cache":"33 MB","TDP":"125 W","Unlocked":"Ya"}', 'LGA1700', NULL, NULL, 125, 0, 0),

-- MOTHERBOARD (id 9-16)
(2, 'ASUS PRIME B450M-K II', 'asus-prime-b450m-k-ii', 'ASUS', 1050000, 0, 14, 'asus-prime-b450m-k-ii.jpg',
 'Motherboard micro-ATX AM4 yang simpel dan awet untuk rakitan hemat.',
 '{"Chipset":"B450","Form factor":"Micro-ATX","Slot RAM":"2 x DDR4","M.2":"1 slot"}', 'AM4', 'DDR4', NULL, NULL, 0, 0),
(2, 'MSI B550M PRO-VDH WIFI', 'msi-b550m-pro-vdh-wifi', 'MSI', 1650000, 8, 12, 'msi-b550m-pro-vdh-wifi.jpg',
 'Motherboard AM4 dengan WiFi bawaan dan slot M.2 untuk SSD NVMe.',
 '{"Chipset":"B550","Form factor":"Micro-ATX","Slot RAM":"4 x DDR4","M.2":"1 slot","WiFi":"Ya"}', 'AM4', 'DDR4', NULL, NULL, 0, 1),
(2, 'Gigabyte B650M DS3H', 'gigabyte-b650m-ds3h', 'Gigabyte', 2350000, 0, 10, 'gigabyte-b650m-ds3h.jpg',
 'Motherboard AM5 DDR5 yang solid untuk Ryzen 7000 series.',
 '{"Chipset":"B650","Form factor":"Micro-ATX","Slot RAM":"4 x DDR5","M.2":"2 slot"}', 'AM5', 'DDR5', NULL, NULL, 0, 1),
(2, 'ASUS TUF GAMING B650-PLUS WIFI', 'asus-tuf-b650-plus-wifi', 'ASUS', 3650000, 0, 7, 'asus-tuf-b650-plus-wifi.jpg',
 'Motherboard ATX AM5 dengan VRM kokoh, WiFi 6, dan banyak slot M.2.',
 '{"Chipset":"B650","Form factor":"ATX","Slot RAM":"4 x DDR5","M.2":"2 slot","WiFi":"WiFi 6"}', 'AM5', 'DDR5', NULL, NULL, 1, 0),
(2, 'MSI PRO H610M-E DDR4', 'msi-pro-h610m-e-ddr4', 'MSI', 1100000, 0, 22, 'msi-pro-h610m-e-ddr4.jpg',
 'Motherboard LGA1700 paling terjangkau dengan dukungan RAM DDR4.',
 '{"Chipset":"H610","Form factor":"Micro-ATX","Slot RAM":"2 x DDR4","M.2":"1 slot"}', 'LGA1700', 'DDR4', NULL, NULL, 0, 1),
(2, 'ASRock B760M-HDV/M.2 D4', 'asrock-b760m-hdv-m2-d4', 'ASRock', 1750000, 0, 11, 'asrock-b760m-hdv-m2-d4.jpg',
 'Motherboard B760 DDR4 untuk Intel generasi 12 sampai 14.',
 '{"Chipset":"B760","Form factor":"Micro-ATX","Slot RAM":"2 x DDR4","M.2":"1 slot"}', 'LGA1700', 'DDR4', NULL, NULL, 0, 0),
(2, 'MSI MAG B760M Mortar WIFI', 'msi-mag-b760m-mortar-wifi', 'MSI', 3000000, 10, 9, 'msi-mag-b760m-mortar-wifi.jpg',
 'Motherboard B760 DDR5 dengan WiFi dan pendinginan VRM yang baik.',
 '{"Chipset":"B760","Form factor":"Micro-ATX","Slot RAM":"4 x DDR5","M.2":"2 slot","WiFi":"WiFi 6E"}', 'LGA1700', 'DDR5', NULL, NULL, 0, 0),
(2, 'Gigabyte Z790 AORUS Elite AX', 'gigabyte-z790-aorus-elite-ax', 'Gigabyte', 4900000, 0, 5, 'gigabyte-z790-aorus-elite-ax.jpg',
 'Motherboard Z790 untuk overclock prosesor seri K dengan fitur lengkap.',
 '{"Chipset":"Z790","Form factor":"ATX","Slot RAM":"4 x DDR5","M.2":"3 slot","WiFi":"WiFi 6E"}', 'LGA1700', 'DDR5', NULL, NULL, 1, 0),

-- RAM (id 17-22)
(3, 'Team T-Force Vulcan Z 16GB (2x8GB) DDR4 3200', 'tforce-vulcan-z-16gb-ddr4', 'Team', 580000, 0, 40, 'tforce-vulcan-z-16gb-ddr4.jpg',
 'Kit RAM dual channel 16GB dengan heatsink untuk upgrade yang ekonomis.',
 '{"Kapasitas":"16 GB (2 x 8 GB)","Tipe":"DDR4","Kecepatan":"3200 MHz","Latency":"CL16"}', NULL, 'DDR4', NULL, NULL, 0, 0),
(3, 'Kingston Fury Beast 16GB (2x8GB) DDR4 3200', 'kingston-fury-beast-16gb-ddr4', 'Kingston', 650000, 0, 50, 'kingston-fury-beast-16gb-ddr4.jpg',
 'RAM DDR4 dual channel yang stabil dan mudah ditemukan, cocok untuk kebanyakan rakitan.',
 '{"Kapasitas":"16 GB (2 x 8 GB)","Tipe":"DDR4","Kecepatan":"3200 MHz","Latency":"CL16"}', NULL, 'DDR4', NULL, NULL, 0, 1),
(3, 'Corsair Vengeance LPX 32GB (2x16GB) DDR4 3600', 'corsair-vengeance-lpx-32gb-ddr4', 'Corsair', 1150000, 5, 20, 'corsair-vengeance-lpx-32gb-ddr4.jpg',
 'Kapasitas 32GB untuk editing, streaming, dan multitasking dalam format low profile.',
 '{"Kapasitas":"32 GB (2 x 16 GB)","Tipe":"DDR4","Kecepatan":"3600 MHz","Latency":"CL18"}', NULL, 'DDR4', NULL, NULL, 0, 0),
(3, 'Kingston Fury Beast 16GB (2x8GB) DDR5 5600', 'kingston-fury-beast-16gb-ddr5', 'Kingston', 1050000, 0, 28, 'kingston-fury-beast-16gb-ddr5.jpg',
 'Kit DDR5 pertama yang pas untuk platform AM5 maupun Intel DDR5.',
 '{"Kapasitas":"16 GB (2 x 8 GB)","Tipe":"DDR5","Kecepatan":"5600 MHz","Latency":"CL40"}', NULL, 'DDR5', NULL, NULL, 0, 1),
(3, 'G.Skill Ripjaws S5 32GB (2x16GB) DDR5 6000', 'gskill-ripjaws-s5-32gb-ddr5', 'G.Skill', 2100000, 10, 14, 'gskill-ripjaws-s5-32gb-ddr5.jpg',
 'DDR5 6000 MHz dengan kapasitas 32GB, kecepatan yang ideal untuk Ryzen 7000.',
 '{"Kapasitas":"32 GB (2 x 16 GB)","Tipe":"DDR5","Kecepatan":"6000 MHz","Latency":"CL30"}', NULL, 'DDR5', NULL, NULL, 0, 0),
(3, 'Corsair Vengeance RGB 32GB (2x16GB) DDR5 6000', 'corsair-vengeance-rgb-32gb-ddr5', 'Corsair', 2500000, 0, 10, 'corsair-vengeance-rgb-32gb-ddr5.jpg',
 'DDR5 dengan lampu RGB yang bisa diatur lewat software.',
 '{"Kapasitas":"32 GB (2 x 16 GB)","Tipe":"DDR5","Kecepatan":"6000 MHz","Latency":"CL36","RGB":"Ya"}', NULL, 'DDR5', NULL, NULL, 1, 0),

-- VGA (id 23-29)
(4, 'ASUS Dual GeForce RTX 3050 6GB', 'asus-dual-rtx-3050-6gb', 'ASUS', 2350000, 0, 12, 'asus-dual-rtx-3050-6gb.jpg',
 'Kartu grafis entry level untuk main game populer di 1080p dengan setelan menengah.',
 '{"Chip":"GeForce RTX 3050","VRAM":"6 GB GDDR6","Konsumsi daya":"70 W","Output":"HDMI, DisplayPort"}', NULL, NULL, NULL, 70, 0, 0),
(4, 'MSI GeForce RTX 4060 Ventus 2X 8GB', 'msi-rtx-4060-ventus-2x-8gb', 'MSI', 4650000, 0, 16, 'msi-rtx-4060-ventus-2x-8gb.jpg',
 'Kartu grafis 1080p yang efisien dengan DLSS 3 dan ray tracing.',
 '{"Chip":"GeForce RTX 4060","VRAM":"8 GB GDDR6","Konsumsi daya":"115 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 115, 0, 1),
(4, 'Gigabyte GeForce RTX 4060 Ti Eagle 8GB', 'gigabyte-rtx-4060-ti-eagle-8gb', 'Gigabyte', 6100000, 0, 8, 'gigabyte-rtx-4060-ti-eagle-8gb.jpg',
 'Performa lebih tinggi untuk 1080p refresh rate tinggi dan 1440p.',
 '{"Chip":"GeForce RTX 4060 Ti","VRAM":"8 GB GDDR6","Konsumsi daya":"160 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 160, 0, 0),
(4, 'ASUS Dual GeForce RTX 4070 Super 12GB', 'asus-dual-rtx-4070-super-12gb', 'ASUS', 9800000, 0, 4, 'asus-dual-rtx-4070-super-12gb.jpg',
 'Kartu grafis kelas atas untuk 1440p dengan setelan tinggi dan kerja kreatif.',
 '{"Chip":"GeForce RTX 4070 Super","VRAM":"12 GB GDDR6X","Konsumsi daya":"220 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 220, 1, 0),
(4, 'Sapphire Pulse Radeon RX 7600 8GB', 'sapphire-pulse-rx-7600-8gb', 'Sapphire', 4100000, 15, 9, 'sapphire-pulse-rx-7600-8gb.jpg',
 'Alternatif AMD untuk gaming 1080p dengan harga kompetitif.',
 '{"Chip":"Radeon RX 7600","VRAM":"8 GB GDDR6","Konsumsi daya":"165 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 165, 0, 0),
(4, 'XFX Speedster Radeon RX 7700 XT 12GB', 'xfx-speedster-rx-7700-xt-12gb', 'XFX', 6900000, 0, 6, 'xfx-speedster-rx-7700-xt-12gb.jpg',
 'VRAM 12GB yang lega untuk gaming 1440p.',
 '{"Chip":"Radeon RX 7700 XT","VRAM":"12 GB GDDR6","Konsumsi daya":"245 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 245, 0, 0),
(4, 'PowerColor Hellhound Radeon RX 7800 XT 16GB', 'powercolor-hellhound-rx-7800-xt-16gb', 'PowerColor', 8300000, 8, 5, 'powercolor-hellhound-rx-7800-xt-16gb.jpg',
 'VRAM 16GB untuk gaming 1440p yang mulus dan tekstur resolusi tinggi.',
 '{"Chip":"Radeon RX 7800 XT","VRAM":"16 GB GDDR6","Konsumsi daya":"263 W","Output":"HDMI, 3 x DisplayPort"}', NULL, NULL, NULL, 263, 0, 0),

-- STORAGE (id 30-34)
(5, 'WD Blue SN580 500GB NVMe', 'wd-blue-sn580-500gb', 'WD', 650000, 0, 35, 'wd-blue-sn580-500gb.jpg',
 'SSD NVMe PCIe 4.0 untuk sistem operasi dan beberapa game.',
 '{"Kapasitas":"500 GB","Antarmuka":"NVMe PCIe 4.0 x4","Baca":"hingga 4000 MB/s","Form factor":"M.2 2280"}', NULL, NULL, NULL, NULL, 0, 0),
(5, 'Kingston NV2 1TB NVMe', 'kingston-nv2-1tb', 'Kingston', 950000, 0, 45, 'kingston-nv2-1tb.jpg',
 'SSD 1TB yang lega untuk Windows dan perpustakaan game, dengan harga yang ramah.',
 '{"Kapasitas":"1 TB","Antarmuka":"NVMe PCIe 4.0 x4","Baca":"hingga 3500 MB/s","Form factor":"M.2 2280"}', NULL, NULL, NULL, NULL, 0, 1),
(5, 'Samsung 990 EVO 1TB NVMe', 'samsung-990-evo-1tb', 'Samsung', 1450000, 0, 20, 'samsung-990-evo-1tb.jpg',
 'SSD NVMe dengan performa tinggi dan efisiensi daya yang baik.',
 '{"Kapasitas":"1 TB","Antarmuka":"NVMe PCIe 4.0 x4 / 5.0 x2","Baca":"hingga 5000 MB/s","Form factor":"M.2 2280"}', NULL, NULL, NULL, NULL, 1, 0),
(5, 'Crucial P3 Plus 2TB NVMe', 'crucial-p3-plus-2tb', 'Crucial', 2100000, 12, 10, 'crucial-p3-plus-2tb.jpg',
 'Kapasitas 2TB untuk penyimpanan project video dan koleksi game besar.',
 '{"Kapasitas":"2 TB","Antarmuka":"NVMe PCIe 4.0 x4","Baca":"hingga 5000 MB/s","Form factor":"M.2 2280"}', NULL, NULL, NULL, NULL, 0, 0),
(5, 'Seagate Barracuda 2TB HDD', 'seagate-barracuda-2tb-hdd', 'Seagate', 950000, 0, 18, 'seagate-barracuda-2tb-hdd.jpg',
 'Harddisk 2TB untuk arsip dan data besar yang jarang diakses.',
 '{"Kapasitas":"2 TB","Antarmuka":"SATA III","Putaran":"7200 RPM","Cache":"256 MB"}', NULL, NULL, NULL, NULL, 0, 0),

-- POWER SUPPLY (id 35-39)
(6, 'Cooler Master MWE 450 V2 80+ White', 'cooler-master-mwe-450-v2', 'Cooler Master', 550000, 0, 25, 'cooler-master-mwe-450-v2.jpg',
 'PSU 450W untuk rakitan hemat dengan VGA level menengah ke bawah.',
 '{"Daya":"450 W","Sertifikasi":"80+ White","Kabel":"Non-modular","Garansi":"3 tahun"}', NULL, NULL, 450, NULL, 0, 0),
(6, 'Corsair CV550 80+ Bronze', 'corsair-cv550', 'Corsair', 650000, 0, 30, 'corsair-cv550.jpg',
 'PSU 550W bersertifikat Bronze yang jadi pilihan umum rakitan gaming 1080p.',
 '{"Daya":"550 W","Sertifikasi":"80+ Bronze","Kabel":"Non-modular","Garansi":"3 tahun"}', NULL, NULL, 550, NULL, 0, 1),
(6, 'Seasonic S12III 650 80+ Bronze', 'seasonic-s12iii-650', 'Seasonic', 850000, 0, 15, 'seasonic-s12iii-650.jpg',
 'PSU 650W dari brand yang dikenal awet dengan ruang daya yang lega.',
 '{"Daya":"650 W","Sertifikasi":"80+ Bronze","Kabel":"Non-modular","Garansi":"3 tahun"}', NULL, NULL, 650, NULL, 0, 0),
(6, 'Corsair RM750e 80+ Gold', 'corsair-rm750e', 'Corsair', 1750000, 0, 12, 'corsair-rm750e.jpg',
 'PSU 750W Gold full modular dengan kabel rapi dan efisiensi tinggi.',
 '{"Daya":"750 W","Sertifikasi":"80+ Gold","Kabel":"Full modular","Garansi":"7 tahun"}', NULL, NULL, 750, NULL, 0, 0),
(6, 'MSI MAG A850GL PCIe 5', 'msi-mag-a850gl', 'MSI', 2150000, 0, 8, 'msi-mag-a850gl.jpg',
 'PSU 850W Gold dengan konektor PCIe 5 untuk kartu grafis terbaru.',
 '{"Daya":"850 W","Sertifikasi":"80+ Gold","Kabel":"Full modular","Konektor":"12VHPWR"}', NULL, NULL, 850, NULL, 1, 0),

-- CASING (id 40-43)
(7, 'Cooler Master MasterBox Q300L', 'cooler-master-masterbox-q300l', 'Cooler Master', 650000, 0, 14, 'cooler-master-masterbox-q300l.jpg',
 'Casing micro-ATX yang ringkas dengan panel samping akrilik.',
 '{"Ukuran":"Micro-ATX","Mendukung":"Micro-ATX, Mini-ITX","Panel samping":"Akrilik","Kipas bawaan":"1 buah"}', NULL, NULL, NULL, NULL, 0, 0),
(7, 'NZXT H5 Flow', 'nzxt-h5-flow', 'NZXT', 1450000, 0, 9, 'nzxt-h5-flow.jpg',
 'Casing ATX dengan panel depan perforasi untuk aliran udara maksimal.',
 '{"Ukuran":"Mid Tower","Mendukung":"ATX, Micro-ATX, Mini-ITX","Panel samping":"Kaca tempered","Kipas bawaan":"2 buah"}', NULL, NULL, NULL, NULL, 1, 0),
(7, 'Lian Li Lancool 216', 'lian-li-lancool-216', 'Lian Li', 1850000, 0, 7, 'lian-li-lancool-216.jpg',
 'Casing dengan dua kipas besar 160mm dan ruang luas untuk VGA panjang.',
 '{"Ukuran":"Mid Tower","Mendukung":"ATX, Micro-ATX, Mini-ITX","Panel samping":"Kaca tempered","Kipas bawaan":"2 x 160 mm"}', NULL, NULL, NULL, NULL, 0, 0),
(7, 'Deepcool CC560', 'deepcool-cc560', 'Deepcool', 700000, 10, 20, 'deepcool-cc560.jpg',
 'Casing ATX ekonomis dengan 4 kipas bawaan dan panel kaca.',
 '{"Ukuran":"Mid Tower","Mendukung":"ATX, Micro-ATX, Mini-ITX","Panel samping":"Kaca tempered","Kipas bawaan":"4 buah"}', NULL, NULL, NULL, NULL, 0, 1),

-- COOLER (id 44-47)
(8, 'Deepcool AG400', 'deepcool-ag400', 'Deepcool', 340000, 0, 40, 'deepcool-ag400.jpg',
 'Air cooler single tower dengan 4 heatpipe yang jauh lebih sejuk dari cooler bawaan.',
 '{"Tipe":"Air cooler","Heatpipe":"4","Kipas":"120 mm","Dukungan":"AM4, AM5, LGA1700"}', NULL, NULL, NULL, NULL, 0, 1),
(8, 'Thermalright Peerless Assassin 120 SE', 'thermalright-peerless-assassin-120-se', 'Thermalright', 520000, 0, 25, 'thermalright-peerless-assassin-120-se.jpg',
 'Air cooler twin tower dengan performa pendinginan setara cooler yang jauh lebih mahal.',
 '{"Tipe":"Air cooler","Heatpipe":"5","Kipas":"2 x 120 mm","Dukungan":"AM4, AM5, LGA1700"}', NULL, NULL, NULL, NULL, 0, 0),
(8, 'Cooler Master Hyper 212 Black', 'cooler-master-hyper-212-black', 'Cooler Master', 480000, 0, 18, 'cooler-master-hyper-212-black.jpg',
 'Air cooler klasik yang awet dengan tampilan serba hitam.',
 '{"Tipe":"Air cooler","Heatpipe":"4","Kipas":"120 mm","Dukungan":"AM4, AM5, LGA1700"}', NULL, NULL, NULL, NULL, 0, 0),
(8, 'DeepCool LS520 SE 240mm AIO', 'deepcool-ls520-se', 'Deepcool', 1350000, 0, 10, 'deepcool-ls520-se.jpg',
 'Liquid cooler 240mm untuk prosesor yang panas dengan ruang casing yang tetap rapi.',
 '{"Tipe":"Liquid cooler (AIO)","Radiator":"240 mm","Kipas":"2 x 120 mm","Dukungan":"AM4, AM5, LGA1700"}', NULL, NULL, NULL, NULL, 1, 0),

-- MONITOR (id 48-50)
(9, 'AOC 24G2 24 inch 144Hz IPS', 'aoc-24g2-144hz', 'AOC', 1850000, 0, 15, 'aoc-24g2-144hz.jpg',
 'Monitor gaming 24 inch panel IPS dengan refresh rate 144Hz.',
 '{"Ukuran":"24 inch","Resolusi":"1920 x 1080","Refresh rate":"144 Hz","Panel":"IPS","Respon":"1 ms"}', NULL, NULL, NULL, NULL, 0, 1),
(9, 'LG UltraGear 27GS60F 27 inch 180Hz', 'lg-ultragear-27gs60f', 'LG', 2800000, 8, 9, 'lg-ultragear-27gs60f.jpg',
 'Monitor 27 inch Full HD dengan 180Hz dan warna IPS yang akurat.',
 '{"Ukuran":"27 inch","Resolusi":"1920 x 1080","Refresh rate":"180 Hz","Panel":"IPS","Respon":"1 ms"}', NULL, NULL, NULL, NULL, 0, 0),
(9, 'Samsung Odyssey G5 27 inch QHD 165Hz', 'samsung-odyssey-g5-27', 'Samsung', 3600000, 0, 6, 'samsung-odyssey-g5-27.jpg',
 'Monitor lengkung QHD dengan refresh rate 165Hz.',
 '{"Ukuran":"27 inch","Resolusi":"2560 x 1440","Refresh rate":"165 Hz","Panel":"VA lengkung","Respon":"1 ms"}', NULL, NULL, NULL, NULL, 1, 0),

-- PERIFERAL (id 51-53)
(10, 'Logitech G102 Lightsync', 'logitech-g102-lightsync', 'Logitech', 250000, 0, 60, 'logitech-g102-lightsync.jpg',
 'Mouse gaming ringan dengan sensor 8000 DPI dan lampu RGB.',
 '{"Sensor":"8000 DPI","Koneksi":"Kabel USB","Tombol":"6","RGB":"Ya"}', NULL, NULL, NULL, NULL, 0, 1),
(10, 'Redragon K552 Kumara', 'redragon-k552-kumara', 'Redragon', 450000, 0, 35, 'redragon-k552-kumara.jpg',
 'Keyboard mekanikal tenkeyless dengan switch tactile yang awet.',
 '{"Layout":"TKL (87 tombol)","Switch":"Mekanikal","Koneksi":"Kabel USB","Backlight":"LED"}', NULL, NULL, NULL, NULL, 0, 0),
(10, 'HyperX Cloud Stinger Core', 'hyperx-cloud-stinger-core', 'HyperX', 600000, 15, 20, 'hyperx-cloud-stinger-core.jpg',
 'Headset gaming ringan dengan bantalan telinga yang empuk.',
 '{"Driver":"40 mm","Koneksi":"Jack 3.5 mm","Mikrofon":"Bisa diputar ke atas untuk mute","Berat":"275 g"}', NULL, NULL, NULL, NULL, 0, 0);
