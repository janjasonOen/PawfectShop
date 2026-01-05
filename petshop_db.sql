-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 04, 2026 at 06:35 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `petshop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(30) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_proof_uploaded_at` datetime DEFAULT NULL,
  `service_datetime` datetime DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `booking_date` datetime DEFAULT current_timestamp(),
  `status` enum('pending','processed','completed','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `notes`, `payment_method`, `payment_proof`, `payment_proof_uploaded_at`, `service_datetime`, `total_amount`, `booking_date`, `status`) VALUES
(1, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', NULL, 'bank_transfer', NULL, NULL, '2026-01-05 08:30:00', 50000.00, '2026-01-05 00:35:15', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `booking_items`
--

CREATE TABLE `booking_items` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_slot_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_items`
--

INSERT INTO `booking_items` (`id`, `booking_id`, `item_id`, `service_slot_id`, `quantity`, `price`) VALUES
(1, 1, 4, 306, 1, 50000.00);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Makanan Anjing'),
(2, 'Makanan Kucing'),
(3, 'Pasir Kucing'),
(4, 'Obat-obatan'),
(5, 'Perlengkapan Grooming'),
(6, 'Jasa Grooming'),
(7, 'Kebersihan Hewan'),
(8, 'Dog Care');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `type` enum('product','service') DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `category_id`, `name`, `type`, `price`, `stock`, `description`, `status`, `image`) VALUES
(2, 1, 'Pedigree mini beef lamb vegetable 1,3kg - Harga Spesial PRODUK TERBATAS! - Freshpack 1,3kg', 'product', 70000.00, 41, 'Makanan anakan anjing Pedigree Mini BEEF Lamb Vegetables 1,3kg. Cocok untuk\r\nanjing ras mini. Ukuran makanan lebih kecil, ideal untuk anjing kecil. Tekstur\r\ndan cita rasa daging asli memberikan hidangan lezat. Isi 1,3kg per bag.\r\n\r\n\r\n• Manfaat Kesehatan: Omega 6 + Zinc untuk bulu dan kulit lebih cerah dalam 6\r\nminggu. Kalsium dan Fosfor untuk tulang & gigi yang kuat. Protein untuk otot\r\nyang kuat. Serat makanan untuk sistem pencernaan yang sehat.\r\n\r\n\r\nMakanan anjing trah kecil. Pedigree Mini 1,3kg. Expired: 2026. Cocok untuk\r\nanjing ras mini. Nikmati cita rasa daging asli dengan manfaat kesehatan yang\r\noptimal.', 'active', '1767284513_fc976489-5d2f-4419-af7f-7ecd8dd18bfe.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(3, 6, 'Pet Grooming', 'service', 150000.00, NULL, 'Grooming hewan kesayangan anda di tangan profesional kami', 'active', '1767368249_Pet Grooming.jpg'),
(4, 8, 'Dog Walking', 'service', 50000.00, NULL, 'Layanan jalan-jalan anjing profesional untuk membantu hewan peliharaan Anda tetap sehat, aktif, dan bahagia. Cocok untuk pemilik yang sibuk atau tidak sempat menemani anjing berolahraga setiap hari.\r\n\r\nDetail Layanan:\r\n\r\nDurasi jalan: 45 Menit\r\n\r\nDilakukan oleh pet walker berpengalaman\r\n\r\nArea jalan aman \r\n\r\nMembantu menjaga kesehatan fisik & mental anjing\r\n\r\nCocok untuk anjing kecil hingga besar\r\n\r\nAnjing akan diajak jalan dengan penuh perhatian dan kasih sayang\r\n\r\nManfaat:\r\n\r\nMengurangi stres dan kebosanan\r\n\r\nMembantu kontrol berat badan\r\n\r\nMeningkatkan perilaku dan mood anjing', 'active', '1767538267_dog-walking-900x600.jpg'),
(5, 1, 'NATURE BRIDGE JOY Adult Dog Food 10Kg / Makanan Anjing Dewasa DogFood', 'product', 400000.00, 10, 'Nature Bridge Joy Adult Dog Food [10 Kg] merupakan makanan anjing yang mengandung bahan yang alami dan aman dikonsumsi untuk anjing Anda. Makanan ini untuk anjing usia 12 bulan keatas.', 'active', '1767541923_531c1bc3-a28f-4cac-9ee5-b4678f2d9c06.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(6, 1, 'Royal Canin Mini Indoor Adult Makanan Anjing Dewasa Dry 3kg', 'product', 300000.00, 10, 'Royal Canin Mini Indoor Adult (3kg) Dry Dog Food - Size Health Nutrition Untuk anjing dewasa ras anjing berukuran kecil (hingga 10 kg) sebagian besar tinggal dalam ruangan- Usia lebih dari 10 bulan Mengandung L-karnitin yang membantu memelihara berat badan ideal dan meningkatkan metabolisme lemak Pengurangan kotoran & bau EPA dan DHA membantu mendukung rambut yang indah dan kulit yang sehat Menciptakan kesehatan gigi yang baikCocok untuk anjing dewasa ras anjing berukuran kecil, dalam ruangan usia lebih dari 10 bulan dengan berat badan mencapai 10kg. ROYAL CANIN Mini Indoor Adult diformulasikan khusus dengan mempertimbangkan kebutuhan nutrisi dari anjing dewasa ras anjing berukuran kecil dalam ruangan anda.ROYAL CANIN Mini Indoor Adult mengandung protein daya cerna tinggi (L.I.P.) dan kandungan serat yang sesuai menyesuaikan dengan kebutuhan nutrisi anjing kecil anda. Nutrien ini berperan mendukung dan memelihara kesehatan pencernaan anjing anda, juga mengurangi volume dan bau kotorannya.Kibble di ROYAL CANIN Mini Indoor Adult dry dog food memiliki desain kibble khusus menyesuaikan rahangnya yang sangat kecil. Cita rasa yang telah ditingkatan dari makanan anjing ini untuk memuaskan nafsu makan bahkan untuk anjing berukuran kecil yang paling rewel sekalipun.Jika anda mempertimbangkan untuk memberikan makanan campuran, mudahnya ikuti panduan pemberian makanan kami untuk memastikan anjing anda mendapatkan jumlah yang akurat dari makanan basah dan kering untuk manfaat yang optimal.', 'active', '1767541978_9e3d96ce-929b-44c9-b2fd-00876e0112cf.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(7, 2, 'whiskas pouch junior tuna 85 gr Bamboo Poultry & Petshop', 'product', 7000.00, 100, 'Whiskas sachet terbuat dari ikan nyata. Dimasak secara lembut untuk memberikan kesempurnaan dan kenyamanan dalam sekali makan.\r\n\r\nGrosir 1 dus isi 24 pcs, boleh campur rasa, dws dan junior. Tolong berikan keterangan pilihan rasa jika pembelian grosir.\r\n\r\nKemasan baru 80 gr. Jika kemasan lama hbs lgsg dikirimkan kemasan baru', 'active', '1767542059_7b4353892ced4f85955b6f58f485bd25~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(8, 2, 'Royal Canin Indoor 27 Makanan Kucing Dewasa Dry 2kg', 'product', 350000.00, 10, 'Royal Canin Indoor 27 (2kg) Adult Dry Cat Food - Feline Health Nutrition Untuk kucing dewasa tinggal dalam ruangan usia dari 1 hingga 7 tahun Meningkatkan pencernaan yang baik Membantu mengurangi bau dan kuantitas kotoran Kandungan lemak menengah untuk menciptakan berat badan yang sehat untuk kucing dalam ruangan Serat meningkatkan transit usus dan mengeluarkan bola rambutKucing dewasa dalam ruangan seperti milik anda cenderung memiliki aktivitas fisik lebih rendah daripada kucing luar ruangan, itulah mengapa makanan seimbang dan lengkap mengandung nutrien bermanfaat penting untuk kesehatan yang optimal. Cocok untuk kucing usia dari 1 hingga 7 tahun, ROYAL CANIN Indoor 27 dry cat food diformulasikan khusus dengan mempertimbangkan seluruh kebutuhan kucing dewasa dalam ruangan anda.PENGURANGAN BAU KOTORANKurangnya aktivitas fisik mungkin mengakibatkan transit usus yang lebih lambat yang dapat mengakibatkan kotoran yang bau. Indoor 27 mengandung protein berdaya cerna tinggi (L.I.P.*), kandungan serat yang sesuai dan nutrien khusus untuk meningkatkan pencernaan yang baik dan membantu mengurangi kuantitas dan bau kotoran. *L.I.P.: protein pilihan dengan daya cerna sangat tinggi.BERAT BADAN IDEALKandungan lemak tingkat menengah, disesuaikan dengan aktivitas rendah dari kucing dalam ruangan, membantu memelihara berat badan yang sehat.PENGURANGAN BOLA RAMBUTIndoor 27 membantu merangsang transit usus dan pengeluaran rambut yang tertelan berkat serat khusus termasuk psyllium.KESEHATAN PERKEMIHANDiformulasikan untuk membantu memelihara kesehatan dari sistem perkemihan kucing dewasa anda.Jika anda mempertimbangkan untuk memberikan makanan campuran, mudahnya ikuti panduan pemberian makanan kami untuk memastikan kucing anda mendapatkan jumlah yang akurat dari makanan basah dan kering untuk manfaat yang optimal.', 'active', '1767542121_9053050c-1369-475e-8559-79d48a047a2c.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(9, 2, 'HAPPY CAT VET WET CAN RECOVERY100GR // Makanan Kucing Kaleng Basah', 'product', 20000.00, 30, 'Happy cat recovery 100gr wetfood kucing penambah immune\r\nUntuk kucing usia > 9 bln ( adult )\r\n\r\n\r\nKandungan energi tinggi\r\nProtein yang sangat mudah dicerna untuk regenerasi dan untuk mendukung sistem kekebalan tubuh\r\nSumber lemak yang mudah didapat\r\n(lemak susu, lemak telur dengan lesitin)\r\nMetode pemberian makan yang larut juga cocok untuk memberi makan tabung (spet)\r\n\r\n\r\nCocok untuk :\r\n- Penyakit dengan kebutuhan energi tinggi, kucing sakit.\r\n- Setelah intervensi bedah atau cedera yang signifikan\r\n- Untuk memberi makan setelah periode kelaparan\r\n- Untuk ketidakmampuan dan penurunan berat badan yang parah\r\n\r\n\r\nINGREDIENTS:\r\nmeat and offal from chicken (50 %) and turkey\r\n(15 %), sweet potato, whole egg powder (2 %),\r\npotato protein*, minerals, salmon oil (0.5 %),\r\ncellulose, chicory root (source of FOS),\r\nmilk thistle seeds.\r\n\r\n\r\nANALYTICAL CONSTITUENTS:\r\ncrude protein 12.8 %, crude fat 7.4 %, crude fibre\r\n0.3 %, crude ash 1.8 %, moisture 75 %.', 'active', '1767542214_727d2fc524bc42ce937e12bbaef25ed1~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(10, 3, 'Pasir Kucing Wangi MAXLIFE 25 Liter Pasir Gumpal MAX LIFE 25L - LAVENDER', 'product', 80000.00, 10, 'Sekarang jadi lebih mudah untuk membersihkan kotoran hewan peliharaan kesayangan di rumah bersama MAXLife Cat Litter Bentonite. Diformulasikan khusus dengan aroma Coffe dan Lavender untuk menetralisir bau di udara dengan cepat dan aman.\r\n\r\nSelain itu, MAXLife Cat Litter Bentonite dirancang untuk langsung menggumpal saat terkena cairan. Penggunaannya juga mudah, cukup ambil gumpalan dan buang.\r\n\r\nMAXLife Cat Litter Bentonite tidak mengandung bahan berbahaya sehingga menjamin keamanan hewan peliharaan dan lingkungan Anda.', 'active', '1767542334_0d5f6402-a494-4546-a311-b15dd214a8f8.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(11, 3, 'Pasir Kucing Gumpal Wangi 12 Liter TOM Cat Sand Anti Bakteri Beraroma sega', 'product', 50000.00, 10, 'Pasir Kucing Gumpal Wangi TOM Cat Sand adalah pasir kucing yang memiliki kelebihan dalam menyerap kotoran kucing dengan baik sehingga kotoran kucing tidak menempel pada lantai. Selain itu, pasir kucing ini juga memiliki aroma segar yang dapat membuat kucing merasa nyaman dan senang saat menggunakan pasir kucing ini.\r\n\r\n\r\nPasir Kucing Gumpal Wangi TOM Cat Sand memiliki kapasitas 12 liter', 'active', '1767542479_a65af41faac54402b0c76936a89e12d8~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(12, 4, 'Virbac Nutri Plus Gel 120 GR NutriPlus Vitamin Supplement Suplemen Penambah Nafsu Makan Anjing Kucing Hewan', 'product', 160000.00, 100, 'Virbac Nutri Plus Gel\r\nIsi : 120.5g Net\r\nDosis : 5ml per 5kg / hari (e.g. 10ml untuk berat 10kg)\r\nSuplemen kucing & anjing\r\nDiformulasi dengan kalori serta mengandung multivitamin dan mineral yang ideal untuk anjing dan kucing\r\nMengandung ekstrak murni dari hewan dan tumbuhan sehingga mudah dan cepat dikonversi menjadi energi\r\nEfektif pada anak anjing dan kucing dalam masa pertumbuhan, anjing pemburu dan induk yang bunting dan menyusui\r\nIdeal untuk mempercepat pemulihan kesehatan setelah sakit atau pasca operasi, meningkatkan nafsu makan, meningkatkan daya tahan tubuh, dan memberikan tambahan energi.', 'active', '1767542636_c30311e6c7a446bc845f5f432c8b7d63~tplv-o3syd03w52-resize-jpeg_1600_1600.jpeg'),
(13, 5, 'Pet Kingdom 800 ml Sampo Hewan Dengan Oatmeal Dan Madu Pembersih Anjing Mandi Kucing Grooming Hewan Sabun Peliharaan Perawatan Bulu', 'product', 70000.00, 10, 'Mengurangi rasa gatal dan bulu yang kasar\r\nMelindungi dan Melembapkan\r\nAroma Pepaya\r\nTidak mengandung paraben\r\nAman untuk anak anjing di atas 6 minggu\r\nVarian : oatmeal dan madu\r\nIsi : 800 ml', 'active', '1767542751_fbaed174-9961-48bb-ae00-9c725f732b42.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(14, 5, 'Shampo Jamur & Kutu 500 ml Mocat Anti Bakterial untuk Kucing dan hewan peliharaan lainnya', 'product', 60000.00, 10, '- Khusus untuk Umur kitten 6 minggu keatas\r\n\r\n-ATURAN PEMAKAIAN Basuh kucing atau anjing dengan air hangat hingga basah seluruh badan Ambil sekitar 5-15ml\r\n\r\nshampo dan balurkan ke tubuh anjing atau kucing merata.\r\n\r\nGosok bagian yang berkutu atau berjamur lebih lama. Diamkan 5-7 menit.', 'active', '1767542796_08432309c52f43e9860d9c1df6279b4d~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(15, 5, 'Sisir Rambut Binatang Peliharaan Hair Removal Grooming Comb', 'product', 30000.00, 4, 'Cleanpet\'s Sisir Rambut Binatang Peliharaan Hair Removal Grooming Comb\r\nWarna Grey\r\n\r\nRawat bulu hewan peliharaan Anda agar tetap rapi dan terawat dengan sisir rambut khusus untuk binatang peliharaan. Didesain secara khusus dengan bahan berkualitas agar binatang peliharaan Anda nyaman saat Anda rapikan bulu halusnya. Sikat ini cocok untuk Anda yang ingin memberikan perawatan lebih ke peliharaan kesayangan Anda.\r\n\r\nFitur\r\nSisir Rambut Hewan Peliharaan\r\nSisir bulu didesain khusus agar Anda dapat mengelus hewan peliharaan dengan lebih aman. Terdapat tombol pendoron di bagian belakang kepala sikat. Tombol ini berfungsi untuk membersihkan bulu-bulu yang tersangkut pada sikat.\r\n\r\nDesain Ergonomis\r\nHadir dengan gagang ergonomis, Anda dapat menyikat anak bulu kesayangan Anda dengan nyaman. Material karet silikon pada handle membuat sikat ini tidak mudah slip saat digunakan.\r\n\r\nBahan Berkualitas Tinggi\r\nSisir ini menggunakan bahan stainless steel berkualitas sehingga tahan lama dan tidak mudah patah saat merapikan bulu halus hewan kesayangan Anda. Pada bagian bodi terbuat dari bahan plastik berkualitas yang ringan namun kokoh sehingga awet untuk penggunaan jangka panjang.\r\n\r\nKelengkapan Produk :\r\n1 x Cleanpet\'s Sisir Rambut Binatang Peliharaan Hair Removal Grooming Comb\r\n\r\nSpesifikasi :\r\nMaterial Bodi: Plastik\r\nSisir: Stainless Steel\r\nHandle: Karet Silikon\r\nDimensi : 10 x 19 cm', 'active', '1767542838_d365164d-1e0b-4085-9a42-98b713d137e7.jpg~tplv-aphluv4xwc-white-pad-v1_1600_1600.jpeg'),
(16, 8, 'Dokter Hewan', 'service', 100000.00, NULL, 'Layanan pemeriksaan dan perawatan kesehatan hewan peliharaan oleh dokter hewan profesional untuk memastikan kondisi hewan tetap sehat, aman, dan terawat dengan baik.\r\n\r\nDetail Layanan:\r\n\r\nPemeriksaan kesehatan umum\r\n\r\nKonsultasi kondisi & perilaku hewan\r\n\r\nDiagnosis penyakit ringan\r\n\r\nPemberian obat sesuai kebutuhan\r\n\r\nPenanganan luka ringan\r\n\r\nEdukasi perawatan hewan kepada pemilik\r\n\r\nCocok untuk:\r\n\r\nAnjing & kucing\r\n\r\nPemeriksaan rutin\r\n\r\nHewan dengan gejala ringan hingga sedang\r\n\r\nKonsultasi sebelum tindakan lanjutan\r\n\r\nManfaat:\r\n\r\nDeteksi dini masalah kesehatan\r\n\r\nPenanganan yang aman & profesional\r\n\r\nMemberikan rasa tenang bagi pemilik hewan\r\n\r\nBooking hanya dilakukan untuk konsultasi', 'active', '1767543054_f9f9c882.jpg'),
(17, 8, 'Pet Hotel', 'service', 200000.00, NULL, 'Pet Hotel', 'active', '1767543286_pethotel.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(30) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_proof_uploaded_at` datetime DEFAULT NULL,
  `service_datetime` datetime DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `order_date` datetime DEFAULT current_timestamp(),
  `status` enum('pending','processed','completed','cancelled') DEFAULT 'pending',
  `shipping_method` varchar(50) DEFAULT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `notes`, `payment_method`, `payment_proof`, `payment_proof_uploaded_at`, `service_datetime`, `total_amount`, `order_date`, `status`, `shipping_method`, `shipping_fee`) VALUES
(1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, '2026-01-03 16:01:50', 'pending', NULL, 0.00),
(2, 5, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, '2026-01-03 16:14:29', 'pending', NULL, 0.00),
(3, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', NULL, NULL, NULL, NULL, NULL, 70000.00, '2026-01-03 16:18:26', 'pending', NULL, 0.00),
(4, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', 'wqe12312', NULL, NULL, NULL, '2026-01-03 17:00:00', 300000.00, '2026-01-03 16:47:22', 'pending', NULL, 0.00),
(5, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', 'Payment Method: Transfer Bank', NULL, NULL, NULL, '2026-01-05 08:30:00', 200000.00, '2026-01-04 22:04:34', 'pending', NULL, 0.00),
(6, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', NULL, 'qris', NULL, NULL, NULL, 140000.00, '2026-01-04 22:12:45', 'pending', NULL, 0.00),
(7, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', NULL, 'bank_transfer', 'uploads/payment_proofs/order_7_1767540533_5c90af6f383b.jpg', '2026-01-04 22:28:53', NULL, 140000.00, '2026-01-04 22:28:35', 'processed', NULL, 0.00),
(8, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', 'Payment Method: Manual Transfer Bank\nShipping: Store Shipping (20000)', NULL, NULL, NULL, NULL, 80000.00, '2026-01-05 00:16:03', 'pending', NULL, 0.00),
(9, 5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', NULL, 'bank_transfer', NULL, NULL, NULL, 80000.00, '2026-01-05 00:34:45', 'pending', 'store_shipping', 20000.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `service_slot_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `item_id`, `service_slot_id`, `quantity`, `price`) VALUES
(1, 1, 2, NULL, 1, 70000.00),
(2, 2, 2, NULL, 3, 70000.00),
(3, 3, 2, NULL, 1, 70000.00),
(4, 4, 3, 2, 2, 150000.00),
(5, 5, 4, 306, 1, 50000.00),
(6, 5, 3, 40, 1, 150000.00),
(7, 6, 2, NULL, 2, 70000.00),
(8, 7, 2, NULL, 2, 70000.00),
(9, 8, 15, NULL, 2, 30000.00),
(10, 9, 15, NULL, 2, 30000.00);

-- --------------------------------------------------------

--
-- Table structure for table `service_slots`
--

CREATE TABLE `service_slots` (
  `id` int(11) NOT NULL,
  `service_item_id` int(11) NOT NULL,
  `starts_at` datetime NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_slots`
--

INSERT INTO `service_slots` (`id`, `service_item_id`, `starts_at`, `capacity`, `is_active`, `created_at`) VALUES
(1, 3, '2026-01-03 10:00:00', 3, 0, '2026-01-03 16:45:07'),
(2, 3, '2026-01-03 17:00:00', 3, 0, '2026-01-03 16:46:44'),
(3, 3, '2026-01-01 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(4, 3, '2026-01-01 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(5, 3, '2026-01-01 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(6, 3, '2026-01-01 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(7, 3, '2026-01-01 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(8, 3, '2026-01-01 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(9, 3, '2026-01-01 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(10, 3, '2026-01-01 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(11, 3, '2026-01-01 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(12, 3, '2026-01-02 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(13, 3, '2026-01-02 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(14, 3, '2026-01-02 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(15, 3, '2026-01-02 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(16, 3, '2026-01-02 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(17, 3, '2026-01-02 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(18, 3, '2026-01-02 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(19, 3, '2026-01-02 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(20, 3, '2026-01-02 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(21, 3, '2026-01-03 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(22, 3, '2026-01-03 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(23, 3, '2026-01-03 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(24, 3, '2026-01-03 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(25, 3, '2026-01-03 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(26, 3, '2026-01-03 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(27, 3, '2026-01-03 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(28, 3, '2026-01-03 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(29, 3, '2026-01-03 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(30, 3, '2026-01-04 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(31, 3, '2026-01-04 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(32, 3, '2026-01-04 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(33, 3, '2026-01-04 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(34, 3, '2026-01-04 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(35, 3, '2026-01-04 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(36, 3, '2026-01-04 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(37, 3, '2026-01-04 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(38, 3, '2026-01-04 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(39, 3, '2026-01-05 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(40, 3, '2026-01-05 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(41, 3, '2026-01-05 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(42, 3, '2026-01-05 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(43, 3, '2026-01-05 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(44, 3, '2026-01-05 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(45, 3, '2026-01-05 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(46, 3, '2026-01-05 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(47, 3, '2026-01-05 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(48, 3, '2026-01-06 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(49, 3, '2026-01-06 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(50, 3, '2026-01-06 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(51, 3, '2026-01-06 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(52, 3, '2026-01-06 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(53, 3, '2026-01-06 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(54, 3, '2026-01-06 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(55, 3, '2026-01-06 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(56, 3, '2026-01-06 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(57, 3, '2026-01-07 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(58, 3, '2026-01-07 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(59, 3, '2026-01-07 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(60, 3, '2026-01-07 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(61, 3, '2026-01-07 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(62, 3, '2026-01-07 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(63, 3, '2026-01-07 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(64, 3, '2026-01-07 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(65, 3, '2026-01-07 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(66, 3, '2026-01-08 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(67, 3, '2026-01-08 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(68, 3, '2026-01-08 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(69, 3, '2026-01-08 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(70, 3, '2026-01-08 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(71, 3, '2026-01-08 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(72, 3, '2026-01-08 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(73, 3, '2026-01-08 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(74, 3, '2026-01-08 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(75, 3, '2026-01-09 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(76, 3, '2026-01-09 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(77, 3, '2026-01-09 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(78, 3, '2026-01-09 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(79, 3, '2026-01-09 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(80, 3, '2026-01-09 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(81, 3, '2026-01-09 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(82, 3, '2026-01-09 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(83, 3, '2026-01-09 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(84, 3, '2026-01-10 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(85, 3, '2026-01-10 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(86, 3, '2026-01-10 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(87, 3, '2026-01-10 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(88, 3, '2026-01-10 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(89, 3, '2026-01-10 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(90, 3, '2026-01-10 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(91, 3, '2026-01-10 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(92, 3, '2026-01-10 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(93, 3, '2026-01-11 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(94, 3, '2026-01-11 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(95, 3, '2026-01-11 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(96, 3, '2026-01-11 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(97, 3, '2026-01-11 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(98, 3, '2026-01-11 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(99, 3, '2026-01-11 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(100, 3, '2026-01-11 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(101, 3, '2026-01-11 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(102, 3, '2026-01-12 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(103, 3, '2026-01-12 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(104, 3, '2026-01-12 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(105, 3, '2026-01-12 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(106, 3, '2026-01-12 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(107, 3, '2026-01-12 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(108, 3, '2026-01-12 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(109, 3, '2026-01-12 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(110, 3, '2026-01-12 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(111, 3, '2026-01-13 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(112, 3, '2026-01-13 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(113, 3, '2026-01-13 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(114, 3, '2026-01-13 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(115, 3, '2026-01-13 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(116, 3, '2026-01-13 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(117, 3, '2026-01-13 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(118, 3, '2026-01-13 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(119, 3, '2026-01-13 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(120, 3, '2026-01-14 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(121, 3, '2026-01-14 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(122, 3, '2026-01-14 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(123, 3, '2026-01-14 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(124, 3, '2026-01-14 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(125, 3, '2026-01-14 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(126, 3, '2026-01-14 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(127, 3, '2026-01-14 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(128, 3, '2026-01-14 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(129, 3, '2026-01-15 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(130, 3, '2026-01-15 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(131, 3, '2026-01-15 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(132, 3, '2026-01-15 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(133, 3, '2026-01-15 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(134, 3, '2026-01-15 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(135, 3, '2026-01-15 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(136, 3, '2026-01-15 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(137, 3, '2026-01-15 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(138, 3, '2026-01-16 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(139, 3, '2026-01-16 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(140, 3, '2026-01-16 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(141, 3, '2026-01-16 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(142, 3, '2026-01-16 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(143, 3, '2026-01-16 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(144, 3, '2026-01-16 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(145, 3, '2026-01-16 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(146, 3, '2026-01-16 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(147, 3, '2026-01-17 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(148, 3, '2026-01-17 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(149, 3, '2026-01-17 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(150, 3, '2026-01-17 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(151, 3, '2026-01-17 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(152, 3, '2026-01-17 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(153, 3, '2026-01-17 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(154, 3, '2026-01-17 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(155, 3, '2026-01-17 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(156, 3, '2026-01-18 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(157, 3, '2026-01-18 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(158, 3, '2026-01-18 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(159, 3, '2026-01-18 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(160, 3, '2026-01-18 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(161, 3, '2026-01-18 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(162, 3, '2026-01-18 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(163, 3, '2026-01-18 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(164, 3, '2026-01-18 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(165, 3, '2026-01-19 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(166, 3, '2026-01-19 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(167, 3, '2026-01-19 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(168, 3, '2026-01-19 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(169, 3, '2026-01-19 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(170, 3, '2026-01-19 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(171, 3, '2026-01-19 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(172, 3, '2026-01-19 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(173, 3, '2026-01-19 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(174, 3, '2026-01-20 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(175, 3, '2026-01-20 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(176, 3, '2026-01-20 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(177, 3, '2026-01-20 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(178, 3, '2026-01-20 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(179, 3, '2026-01-20 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(180, 3, '2026-01-20 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(181, 3, '2026-01-20 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(182, 3, '2026-01-20 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(183, 3, '2026-01-21 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(184, 3, '2026-01-21 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(185, 3, '2026-01-21 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(186, 3, '2026-01-21 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(187, 3, '2026-01-21 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(188, 3, '2026-01-21 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(189, 3, '2026-01-21 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(190, 3, '2026-01-21 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(191, 3, '2026-01-21 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(192, 3, '2026-01-22 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(193, 3, '2026-01-22 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(194, 3, '2026-01-22 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(195, 3, '2026-01-22 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(196, 3, '2026-01-22 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(197, 3, '2026-01-22 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(198, 3, '2026-01-22 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(199, 3, '2026-01-22 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(200, 3, '2026-01-22 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(201, 3, '2026-01-23 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(202, 3, '2026-01-23 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(203, 3, '2026-01-23 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(204, 3, '2026-01-23 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(205, 3, '2026-01-23 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(206, 3, '2026-01-23 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(207, 3, '2026-01-23 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(208, 3, '2026-01-23 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(209, 3, '2026-01-23 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(210, 3, '2026-01-24 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(211, 3, '2026-01-24 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(212, 3, '2026-01-24 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(213, 3, '2026-01-24 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(214, 3, '2026-01-24 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(215, 3, '2026-01-24 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(216, 3, '2026-01-24 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(217, 3, '2026-01-24 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(218, 3, '2026-01-24 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(219, 3, '2026-01-25 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(220, 3, '2026-01-25 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(221, 3, '2026-01-25 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(222, 3, '2026-01-25 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(223, 3, '2026-01-25 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(224, 3, '2026-01-25 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(225, 3, '2026-01-25 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(226, 3, '2026-01-25 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(227, 3, '2026-01-25 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(228, 3, '2026-01-26 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(229, 3, '2026-01-26 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(230, 3, '2026-01-26 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(231, 3, '2026-01-26 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(232, 3, '2026-01-26 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(233, 3, '2026-01-26 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(234, 3, '2026-01-26 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(235, 3, '2026-01-26 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(236, 3, '2026-01-26 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(237, 3, '2026-01-27 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(238, 3, '2026-01-27 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(239, 3, '2026-01-27 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(240, 3, '2026-01-27 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(241, 3, '2026-01-27 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(242, 3, '2026-01-27 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(243, 3, '2026-01-27 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(244, 3, '2026-01-27 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(245, 3, '2026-01-27 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(246, 3, '2026-01-28 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(247, 3, '2026-01-28 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(248, 3, '2026-01-28 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(249, 3, '2026-01-28 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(250, 3, '2026-01-28 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(251, 3, '2026-01-28 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(252, 3, '2026-01-28 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(253, 3, '2026-01-28 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(254, 3, '2026-01-28 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(255, 3, '2026-01-29 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(256, 3, '2026-01-29 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(257, 3, '2026-01-29 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(258, 3, '2026-01-29 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(259, 3, '2026-01-29 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(260, 3, '2026-01-29 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(261, 3, '2026-01-29 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(262, 3, '2026-01-29 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(263, 3, '2026-01-29 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(264, 3, '2026-01-30 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(265, 3, '2026-01-30 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(266, 3, '2026-01-30 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(267, 3, '2026-01-30 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(268, 3, '2026-01-30 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(269, 3, '2026-01-30 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(270, 3, '2026-01-30 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(271, 3, '2026-01-30 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(272, 3, '2026-01-30 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(273, 3, '2026-01-31 08:30:00', 3, 1, '2026-01-04 21:13:26'),
(274, 3, '2026-01-31 09:30:00', 3, 1, '2026-01-04 21:13:26'),
(275, 3, '2026-01-31 10:30:00', 3, 1, '2026-01-04 21:13:26'),
(276, 3, '2026-01-31 11:30:00', 3, 1, '2026-01-04 21:13:26'),
(277, 3, '2026-01-31 12:30:00', 3, 1, '2026-01-04 21:13:26'),
(278, 3, '2026-01-31 13:30:00', 3, 1, '2026-01-04 21:13:26'),
(279, 3, '2026-01-31 14:30:00', 3, 1, '2026-01-04 21:13:26'),
(280, 3, '2026-01-31 15:30:00', 3, 1, '2026-01-04 21:13:26'),
(281, 3, '2026-01-31 16:30:00', 3, 1, '2026-01-04 21:13:26'),
(282, 4, '2026-01-01 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(283, 4, '2026-01-01 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(284, 4, '2026-01-01 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(285, 4, '2026-01-01 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(286, 4, '2026-01-01 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(287, 4, '2026-01-01 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(288, 4, '2026-01-01 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(289, 4, '2026-01-01 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(290, 4, '2026-01-01 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(291, 4, '2026-01-01 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(292, 4, '2026-01-01 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(293, 4, '2026-01-01 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(294, 4, '2026-01-02 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(295, 4, '2026-01-02 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(296, 4, '2026-01-02 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(297, 4, '2026-01-02 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(298, 4, '2026-01-02 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(299, 4, '2026-01-02 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(300, 4, '2026-01-02 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(301, 4, '2026-01-02 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(302, 4, '2026-01-02 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(303, 4, '2026-01-02 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(304, 4, '2026-01-02 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(305, 4, '2026-01-02 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(306, 4, '2026-01-05 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(307, 4, '2026-01-05 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(308, 4, '2026-01-05 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(309, 4, '2026-01-05 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(310, 4, '2026-01-05 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(311, 4, '2026-01-05 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(312, 4, '2026-01-05 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(313, 4, '2026-01-05 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(314, 4, '2026-01-05 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(315, 4, '2026-01-05 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(316, 4, '2026-01-05 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(317, 4, '2026-01-05 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(318, 4, '2026-01-06 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(319, 4, '2026-01-06 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(320, 4, '2026-01-06 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(321, 4, '2026-01-06 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(322, 4, '2026-01-06 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(323, 4, '2026-01-06 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(324, 4, '2026-01-06 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(325, 4, '2026-01-06 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(326, 4, '2026-01-06 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(327, 4, '2026-01-06 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(328, 4, '2026-01-06 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(329, 4, '2026-01-06 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(330, 4, '2026-01-07 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(331, 4, '2026-01-07 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(332, 4, '2026-01-07 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(333, 4, '2026-01-07 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(334, 4, '2026-01-07 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(335, 4, '2026-01-07 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(336, 4, '2026-01-07 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(337, 4, '2026-01-07 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(338, 4, '2026-01-07 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(339, 4, '2026-01-07 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(340, 4, '2026-01-07 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(341, 4, '2026-01-07 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(342, 4, '2026-01-08 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(343, 4, '2026-01-08 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(344, 4, '2026-01-08 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(345, 4, '2026-01-08 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(346, 4, '2026-01-08 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(347, 4, '2026-01-08 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(348, 4, '2026-01-08 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(349, 4, '2026-01-08 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(350, 4, '2026-01-08 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(351, 4, '2026-01-08 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(352, 4, '2026-01-08 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(353, 4, '2026-01-08 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(354, 4, '2026-01-09 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(355, 4, '2026-01-09 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(356, 4, '2026-01-09 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(357, 4, '2026-01-09 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(358, 4, '2026-01-09 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(359, 4, '2026-01-09 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(360, 4, '2026-01-09 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(361, 4, '2026-01-09 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(362, 4, '2026-01-09 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(363, 4, '2026-01-09 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(364, 4, '2026-01-09 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(365, 4, '2026-01-09 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(366, 4, '2026-01-12 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(367, 4, '2026-01-12 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(368, 4, '2026-01-12 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(369, 4, '2026-01-12 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(370, 4, '2026-01-12 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(371, 4, '2026-01-12 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(372, 4, '2026-01-12 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(373, 4, '2026-01-12 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(374, 4, '2026-01-12 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(375, 4, '2026-01-12 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(376, 4, '2026-01-12 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(377, 4, '2026-01-12 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(378, 4, '2026-01-13 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(379, 4, '2026-01-13 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(380, 4, '2026-01-13 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(381, 4, '2026-01-13 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(382, 4, '2026-01-13 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(383, 4, '2026-01-13 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(384, 4, '2026-01-13 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(385, 4, '2026-01-13 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(386, 4, '2026-01-13 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(387, 4, '2026-01-13 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(388, 4, '2026-01-13 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(389, 4, '2026-01-13 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(390, 4, '2026-01-14 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(391, 4, '2026-01-14 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(392, 4, '2026-01-14 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(393, 4, '2026-01-14 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(394, 4, '2026-01-14 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(395, 4, '2026-01-14 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(396, 4, '2026-01-14 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(397, 4, '2026-01-14 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(398, 4, '2026-01-14 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(399, 4, '2026-01-14 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(400, 4, '2026-01-14 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(401, 4, '2026-01-14 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(402, 4, '2026-01-15 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(403, 4, '2026-01-15 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(404, 4, '2026-01-15 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(405, 4, '2026-01-15 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(406, 4, '2026-01-15 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(407, 4, '2026-01-15 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(408, 4, '2026-01-15 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(409, 4, '2026-01-15 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(410, 4, '2026-01-15 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(411, 4, '2026-01-15 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(412, 4, '2026-01-15 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(413, 4, '2026-01-15 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(414, 4, '2026-01-16 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(415, 4, '2026-01-16 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(416, 4, '2026-01-16 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(417, 4, '2026-01-16 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(418, 4, '2026-01-16 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(419, 4, '2026-01-16 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(420, 4, '2026-01-16 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(421, 4, '2026-01-16 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(422, 4, '2026-01-16 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(423, 4, '2026-01-16 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(424, 4, '2026-01-16 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(425, 4, '2026-01-16 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(426, 4, '2026-01-19 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(427, 4, '2026-01-19 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(428, 4, '2026-01-19 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(429, 4, '2026-01-19 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(430, 4, '2026-01-19 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(431, 4, '2026-01-19 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(432, 4, '2026-01-19 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(433, 4, '2026-01-19 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(434, 4, '2026-01-19 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(435, 4, '2026-01-19 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(436, 4, '2026-01-19 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(437, 4, '2026-01-19 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(438, 4, '2026-01-20 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(439, 4, '2026-01-20 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(440, 4, '2026-01-20 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(441, 4, '2026-01-20 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(442, 4, '2026-01-20 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(443, 4, '2026-01-20 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(444, 4, '2026-01-20 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(445, 4, '2026-01-20 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(446, 4, '2026-01-20 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(447, 4, '2026-01-20 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(448, 4, '2026-01-20 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(449, 4, '2026-01-20 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(450, 4, '2026-01-21 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(451, 4, '2026-01-21 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(452, 4, '2026-01-21 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(453, 4, '2026-01-21 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(454, 4, '2026-01-21 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(455, 4, '2026-01-21 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(456, 4, '2026-01-21 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(457, 4, '2026-01-21 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(458, 4, '2026-01-21 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(459, 4, '2026-01-21 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(460, 4, '2026-01-21 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(461, 4, '2026-01-21 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(462, 4, '2026-01-22 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(463, 4, '2026-01-22 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(464, 4, '2026-01-22 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(465, 4, '2026-01-22 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(466, 4, '2026-01-22 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(467, 4, '2026-01-22 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(468, 4, '2026-01-22 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(469, 4, '2026-01-22 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(470, 4, '2026-01-22 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(471, 4, '2026-01-22 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(472, 4, '2026-01-22 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(473, 4, '2026-01-22 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(474, 4, '2026-01-23 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(475, 4, '2026-01-23 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(476, 4, '2026-01-23 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(477, 4, '2026-01-23 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(478, 4, '2026-01-23 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(479, 4, '2026-01-23 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(480, 4, '2026-01-23 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(481, 4, '2026-01-23 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(482, 4, '2026-01-23 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(483, 4, '2026-01-23 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(484, 4, '2026-01-23 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(485, 4, '2026-01-23 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(486, 4, '2026-01-26 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(487, 4, '2026-01-26 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(488, 4, '2026-01-26 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(489, 4, '2026-01-26 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(490, 4, '2026-01-26 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(491, 4, '2026-01-26 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(492, 4, '2026-01-26 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(493, 4, '2026-01-26 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(494, 4, '2026-01-26 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(495, 4, '2026-01-26 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(496, 4, '2026-01-26 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(497, 4, '2026-01-26 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(498, 4, '2026-01-27 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(499, 4, '2026-01-27 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(500, 4, '2026-01-27 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(501, 4, '2026-01-27 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(502, 4, '2026-01-27 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(503, 4, '2026-01-27 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(504, 4, '2026-01-27 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(505, 4, '2026-01-27 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(506, 4, '2026-01-27 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(507, 4, '2026-01-27 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(508, 4, '2026-01-27 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(509, 4, '2026-01-27 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(510, 4, '2026-01-28 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(511, 4, '2026-01-28 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(512, 4, '2026-01-28 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(513, 4, '2026-01-28 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(514, 4, '2026-01-28 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(515, 4, '2026-01-28 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(516, 4, '2026-01-28 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(517, 4, '2026-01-28 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(518, 4, '2026-01-28 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(519, 4, '2026-01-28 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(520, 4, '2026-01-28 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(521, 4, '2026-01-28 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(522, 4, '2026-01-29 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(523, 4, '2026-01-29 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(524, 4, '2026-01-29 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(525, 4, '2026-01-29 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(526, 4, '2026-01-29 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(527, 4, '2026-01-29 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(528, 4, '2026-01-29 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(529, 4, '2026-01-29 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(530, 4, '2026-01-29 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(531, 4, '2026-01-29 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(532, 4, '2026-01-29 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(533, 4, '2026-01-29 16:45:00', 5, 1, '2026-01-04 21:52:13'),
(534, 4, '2026-01-30 08:30:00', 5, 1, '2026-01-04 21:52:13'),
(535, 4, '2026-01-30 09:15:00', 5, 1, '2026-01-04 21:52:13'),
(536, 4, '2026-01-30 10:00:00', 5, 1, '2026-01-04 21:52:13'),
(537, 4, '2026-01-30 10:45:00', 5, 1, '2026-01-04 21:52:13'),
(538, 4, '2026-01-30 11:30:00', 5, 1, '2026-01-04 21:52:13'),
(539, 4, '2026-01-30 12:15:00', 5, 1, '2026-01-04 21:52:13'),
(540, 4, '2026-01-30 13:00:00', 5, 1, '2026-01-04 21:52:13'),
(541, 4, '2026-01-30 13:45:00', 5, 1, '2026-01-04 21:52:13'),
(542, 4, '2026-01-30 14:30:00', 5, 1, '2026-01-04 21:52:13'),
(543, 4, '2026-01-30 15:15:00', 5, 1, '2026-01-04 21:52:13'),
(544, 4, '2026-01-30 16:00:00', 5, 1, '2026-01-04 21:52:13'),
(545, 4, '2026-01-30 16:45:00', 5, 1, '2026-01-04 21:52:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','customer') DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `address`, `password`, `role`) VALUES
(1, 'Admin Petshop', 'admin@petshop.com', NULL, NULL, '$2y$10$42TymItytv6SxBRTh71yBO2ikzqEexkyQ6p6sobcRMuSzUYZNd7rG', 'admin'),
(2, 'Jason PET', 'jason@email.com', NULL, NULL, '$2y$10$h6olsOPM7M/egu9cQMA/ceWnM9.zJ0SaFl2.AyOfoQY3kr3eTlhYK', 'admin'),
(5, 'jason', 'test@email.com', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', '$2y$10$pik1sMvMGSmmR4ZA30m.k.rHGJXR25UzLUQLvNwYeODZbSc59zoMi', 'customer');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `label` varchar(50) DEFAULT NULL,
  `recipient_name` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `label`, `recipient_name`, `phone`, `address`, `is_default`, `is_active`, `created_at`) VALUES
(1, 5, 'Rumah', 'Jason', '0812381238123', 'mamamasdijafijewqfijqgfqwgkloqgqgqg', 1, 0, '2026-01-03 16:11:23'),
(2, 5, 'kantor', 'jason', '123123123123123', 'wjshaoufhaogfhaoeigojgeesga', 1, 0, '2026-01-03 16:11:39'),
(3, 5, 'Rumah', 'jason', '0812381238123', 'Jl. wnwinwqifnawifnanfiawnfniwfwafawfaf', 1, 1, '2026-01-03 16:14:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `service_slot_id` (`service_slot_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `service_slot_id` (`service_slot_id`);

--
-- Indexes for table `service_slots`
--
ALTER TABLE `service_slots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `service_item_starts_unique` (`service_item_id`,`starts_at`),
  ADD KEY `service_item_id` (`service_item_id`),
  ADD KEY `is_active` (`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `service_slots`
--
ALTER TABLE `service_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=546;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD CONSTRAINT `booking_items_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `booking_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `booking_items_ibfk_3` FOREIGN KEY (`service_slot_id`) REFERENCES `service_slots` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`service_slot_id`) REFERENCES `service_slots` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_slots`
--
ALTER TABLE `service_slots`
  ADD CONSTRAINT `service_slots_ibfk_1` FOREIGN KEY (`service_item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
