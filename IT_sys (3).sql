-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 01, 2026 at 10:48 AM
-- Server version: 8.0.41-0ubuntu0.24.04.1
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `IT_sys`
--

-- --------------------------------------------------------

--
-- Table structure for table `Bilietas`
--

CREATE TABLE `Bilietas` (
  `Pirkimo_data` date DEFAULT NULL,
  `Kaina` float DEFAULT NULL,
  `Busena` varchar(20) NOT NULL DEFAULT 'Uzsakytas',
  `id_Bilietas` int NOT NULL,
  `fk_Reiso_ivykisid_Reiso_ivykis` int NOT NULL,
  `fk_Vartotojasid_Vartotojas` int NOT NULL
) ;

--
-- Dumping data for table `Bilietas`
--

INSERT INTO `Bilietas` (`Pirkimo_data`, `Kaina`, `Busena`, `id_Bilietas`, `fk_Reiso_ivykisid_Reiso_ivykis`, `fk_Vartotojasid_Vartotojas`) VALUES
('2026-11-27', 19, 'Uzsakytas', 7, 8, 1),
('2026-11-27', 19, 'Atsauktas', 9, 9, 1),
('2026-11-27', 19, 'Uzsakytas', 13, 26, 1),
('2026-11-27', 13, 'Uzsakytas', 14, 29, 1),
('2026-11-27', 11, 'Uzsakytas', 15, 24, 1),
('2026-11-27', 19, 'Uzsakytas', 16, 36, 1),
('2026-11-27', 19, 'Atsauktas', 17, 36, 1),
('2026-11-28', 19, 'Uzsakytas', 18, 27, 1),
('2026-11-28', 13, 'Uzsakytas', 19, 31, 11),
('2026-11-28', 11, 'Uzsakytas', 20, 87, 12),
('2026-11-28', 13, 'Uzsakytas', 21, 40, 12),
('2026-11-28', 13, 'Uzsakytas', 22, 31, 1),
('2026-11-28', 11, 'Uzsakytas', 23, 25, 1),
('2026-11-28', 11, 'Atsauktas', 24, 87, 12),
('2026-11-30', 11, 'Uzsakytas', 25, 93, 13),
('2026-11-30', 5, 'Atsauktas', 26, 56, 13),
('2026-11-30', 11, 'Uzsakytas', 27, 93, 12),
('2026-11-30', 11, 'Uzsakytas', 28, 96, 12),
('2026-11-30', 11, 'Atsauktas', 29, 96, 15),
('2026-11-30', 11, 'Uzsakytas', 30, 93, 15),
('2026-11-30', 11, 'Uzsakytas', 31, 93, 16),
('2026-11-30', 11, 'Uzsakytas', 32, 96, 16),
('2026-11-30', 11, 'Uzsakytas', 33, 93, 12);

-- --------------------------------------------------------

--
-- Table structure for table `Marsrutas`
--

CREATE TABLE `Marsrutas` (
  `Pradine_stotele` varchar(255) DEFAULT NULL,
  `Galutine_stotele` varchar(255) DEFAULT NULL,
  `id_Marsrutas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

--
-- Dumping data for table `Marsrutas`
--

INSERT INTO `Marsrutas` (`Pradine_stotele`, `Galutine_stotele`, `id_Marsrutas`) VALUES
('Vilnius', 'Ignalina', 4),
('Kaunas', 'Klaipėda', 5),
('Vilnius', 'Panevėžys', 6),
('Ignalina', 'Daugpilis', 11),
('Ignalina', 'Visaginas', 12),
('Kaunas', 'Klaipėda', 13),
('Vilniaus', 'Siauliai', 14),
('Kaunas', 'Siauliai', 15);

-- --------------------------------------------------------

--
-- Table structure for table `Pranesimas`
--

CREATE TABLE `Pranesimas` (
  `id_Pranesimas` int NOT NULL,
  `Tekstas` varchar(255) DEFAULT NULL,
  `Data` date DEFAULT NULL,
  `fk_Vartotojasid_Vartotojas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

--
-- Dumping data for table `Pranesimas`
--

INSERT INTO `Pranesimas` (`id_Pranesimas`, `Tekstas`, `Data`, `fk_Vartotojasid_Vartotojas`) VALUES
(7, 'Reiso Vilnius → Panevėžys laikas pakeistas: 08:47–10:10 -> 08:20–10:10', '2026-11-28', 12),
(8, 'Reiso Kaunas → Klaipėda (20:40) vietų skaičius pakeistas: 55 → 50', '2026-11-28', 12),
(9, 'Pridėtas naujas reisas: Kaunas → Klaipėda, 07:20–09:30, kaina 7 €', '2026-11-28', 12),
(10, 'Reiso Vilnius → Ignalina (07:20–09:05) kaina pakeista: 11 € → 5 €', '2026-11-28', 12),
(11, 'Sukurtas naujas maršrutas: Ignalina → Visaginas', '2026-11-28', 12),
(12, 'Sukurtas naujas maršrutas: Kaunas → Klaipėda', '2026-11-28', 12),
(13, 'Reiso Vilnius → Ignalina (09:05) vietų skaičius pakeistas: 45 → 100', '2026-11-30', 12),
(14, 'Sukurtas naujas maršrutas: Vilniaus → Siauliai', '2026-11-30', 12),
(15, 'Pridėtas naujas reisas: Ignalina → Visaginas, 07:20–13:30, kaina 10 €', '2026-11-30', 12),
(16, 'Sukurtas naujas maršrutas: Kaunas → Siauliai', '2026-11-30', 12),
(17, 'Sukurtas naujas maršrutas: Kaunas → Siauliai', '2026-11-30', 13),
(19, 'Pridėtas naujas reisas: Kaunas → Siauliai, 07:20–09:30, kaina 10 €', '2026-11-30', 12),
(20, 'Pridėtas naujas reisas: Kaunas → Siauliai, 07:20–09:30, kaina 10 €', '2026-11-30', 13);

-- --------------------------------------------------------

--
-- Table structure for table `Reisas`
--

CREATE TABLE `Reisas` (
  `Isvykimo_laikas` time DEFAULT NULL,
  `Atvykimo_laikas` time DEFAULT NULL,
  `Vietu_skaicius` int DEFAULT NULL,
  `Bazine_kaina` decimal(10,0) DEFAULT NULL,
  `id_Reisas` int NOT NULL,
  `fk_Marsrutasid_Marsrutas` int NOT NULL,
  `Patvirtintas` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

--
-- Dumping data for table `Reisas`
--

INSERT INTO `Reisas` (`Isvykimo_laikas`, `Atvykimo_laikas`, `Vietu_skaicius`, `Bazine_kaina`, `id_Reisas`, `fk_Marsrutasid_Marsrutas`, `Patvirtintas`) VALUES
('07:20:00', '09:05:00', 100, 5, 5, 4, 1),
('13:30:00', '15:20:00', 45, 11, 6, 4, 1),
('18:45:00', '20:35:00', 45, 11, 7, 4, 1),
('06:45:00', '09:30:00', 55, 19, 8, 5, 1),
('12:15:00', '15:05:00', 55, 19, 9, 5, 1),
('17:50:00', '20:40:00', 50, 18, 10, 5, 1),
('08:20:00', '10:10:00', 50, 13, 11, 6, 1),
('14:10:00', '16:00:00', 50, 13, 12, 6, 1),
('19:00:00', '20:50:00', 50, 13, 13, 6, 1),
('12:30:00', '13:30:00', 30, 15, 14, 4, 1),
('22:30:00', '23:30:00', 100, 11, 15, 11, 1),
('07:20:00', '09:30:00', 30, 7, 16, 5, 1),
('07:20:00', '13:30:00', 100, 10, 17, 12, 1),
('07:20:00', '09:30:00', 200, 10, 18, 15, 1);

-- --------------------------------------------------------

--
-- Table structure for table `Reiso_ivykis`
--

CREATE TABLE `Reiso_ivykis` (
  `Isvykimo_data` date DEFAULT NULL,
  `Atvykimo_data` date DEFAULT NULL,
  `Vietu_skaicius` int DEFAULT NULL,
  `Bazine_kaina` decimal(10,0) DEFAULT NULL,
  `id_Reiso_ivykis` int NOT NULL,
  `fk_Reisasid_Reisas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

--
-- Dumping data for table `Reiso_ivykis`
--

INSERT INTO `Reiso_ivykis` (`Isvykimo_data`, `Atvykimo_data`, `Vietu_skaicius`, `Bazine_kaina`, `id_Reiso_ivykis`, `fk_Reisasid_Reisas`) VALUES
('2026-12-01', '2026-12-01', 101, 5, 5, 5),
('2026-12-01', '2026-12-01', 45, 11, 6, 6),
('2026-12-01', '2026-12-01', 45, 11, 7, 7),
('2026-12-02', '2026-12-02', 55, 19, 8, 8),
('2026-12-02', '2026-12-02', 55, 19, 9, 9),
('2026-12-02', '2026-12-02', 50, 19, 10, 10),
('2026-12-03', '2026-12-03', 50, 13, 11, 11),
('2026-12-03', '2026-12-03', 50, 13, 12, 12),
('2026-12-03', '2026-12-03', 50, 13, 13, 13),
('2026-11-27', '2026-11-27', 45, 11, 14, 5),
('2026-11-27', '2026-11-27', 45, 11, 15, 6),
('2026-11-27', '2026-11-27', 45, 11, 16, 7),
('2026-11-27', '2026-11-27', 55, 19, 17, 8),
('2026-11-27', '2026-11-27', 55, 19, 18, 9),
('2026-11-27', '2026-11-27', 55, 19, 19, 10),
('2026-11-27', '2026-11-27', 50, 13, 20, 11),
('2026-11-27', '2026-11-27', 50, 13, 21, 12),
('2026-11-27', '2026-11-27', 50, 13, 22, 13),
('2026-11-28', '2026-11-28', 45, 5, 23, 5),
('2026-11-28', '2026-11-28', 44, 11, 24, 6),
('2026-11-28', '2026-11-28', 44, 11, 25, 7),
('2026-11-28', '2026-11-28', 54, 19, 26, 8),
('2026-11-28', '2026-11-28', 54, 19, 27, 9),
('2026-11-28', '2026-11-28', 50, 19, 28, 10),
('2026-11-28', '2026-11-28', 49, 13, 29, 11),
('2026-11-28', '2026-11-28', 50, 13, 30, 12),
('2026-11-28', '2026-11-28', 48, 13, 31, 13),
('2026-11-29', '2026-11-29', 45, 5, 32, 5),
('2026-11-29', '2026-11-29', 45, 11, 33, 6),
('2026-11-29', '2026-11-29', 45, 11, 34, 7),
('2026-11-29', '2026-11-29', 55, 19, 35, 8),
('2026-11-29', '2026-11-29', 54, 19, 36, 9),
('2026-11-29', '2026-11-29', 50, 19, 37, 10),
('2026-11-29', '2026-11-29', 46, 13, 38, 11),
('2026-11-29', '2026-11-29', 50, 13, 39, 12),
('2026-11-29', '2026-11-29', 49, 13, 40, 13),
('2026-11-30', '2026-11-30', 100, 5, 41, 5),
('2026-11-30', '2026-11-30', 45, 11, 42, 6),
('2026-11-30', '2026-11-30', 45, 11, 43, 7),
('2026-11-30', '2026-11-30', 55, 19, 44, 8),
('2026-11-30', '2026-11-30', 55, 19, 45, 9),
('2026-11-30', '2026-11-30', 50, 19, 46, 10),
('2026-11-30', '2026-11-30', 50, 13, 47, 11),
('2026-11-30', '2026-11-30', 50, 13, 48, 12),
('2026-11-30', '2026-11-30', 50, 13, 49, 13),
('2026-12-01', '2026-12-01', 55, 19, 50, 8),
('2026-12-01', '2026-12-01', 55, 19, 51, 9),
('2026-12-01', '2026-12-01', 50, 19, 52, 10),
('2026-12-01', '2026-12-01', 50, 13, 53, 11),
('2026-12-01', '2026-12-01', 50, 13, 54, 12),
('2026-12-01', '2026-12-01', 50, 13, 55, 13),
('2026-12-02', '2026-12-02', 100, 5, 56, 5),
('2026-12-02', '2026-12-02', 45, 11, 57, 6),
('2026-12-02', '2026-12-02', 45, 11, 58, 7),
('2026-12-02', '2026-12-02', 50, 13, 59, 11),
('2026-12-02', '2026-12-02', 50, 13, 60, 12),
('2026-12-02', '2026-12-02', 50, 13, 61, 13),
('2026-12-03', '2026-12-03', 100, 5, 62, 5),
('2026-12-03', '2026-12-03', 45, 11, 63, 6),
('2026-12-03', '2026-12-03', 45, 11, 64, 7),
('2026-12-03', '2026-12-03', 55, 19, 65, 8),
('2026-12-03', '2026-12-03', 55, 19, 66, 9),
('2026-12-03', '2026-12-03', 50, 19, 67, 10),
('2026-12-04', '2026-12-04', 100, 5, 68, 5),
('2026-12-04', '2026-12-04', 45, 11, 69, 6),
('2026-12-04', '2026-12-04', 45, 11, 70, 7),
('2026-12-04', '2026-12-04', 55, 19, 71, 8),
('2026-12-04', '2026-12-04', 55, 19, 72, 9),
('2026-12-04', '2026-12-04', 50, 19, 73, 10),
('2026-12-04', '2026-12-04', 50, 13, 74, 11),
('2026-12-04', '2026-12-04', 50, 13, 75, 12),
('2026-12-04', '2026-12-04', 50, 13, 76, 13),
('2026-12-05', '2026-12-05', 100, 5, 77, 5),
('2026-12-05', '2026-12-05', 45, 11, 78, 6),
('2026-12-05', '2026-12-05', 45, 11, 79, 7),
('2026-12-05', '2026-12-05', 55, 19, 80, 8),
('2026-12-05', '2026-12-05', 55, 19, 81, 9),
('2026-12-05', '2026-12-05', 50, 19, 82, 10),
('2026-12-05', '2026-12-05', 50, 13, 83, 11),
('2026-12-05', '2026-12-05', 50, 13, 84, 12),
('2026-12-05', '2026-12-05', 50, 13, 85, 13),
('2026-11-28', '2026-11-28', 30, 15, 86, 14),
('2026-11-28', '2026-11-28', 99, 11, 87, 15),
('2026-11-28', '2026-11-28', 30, 7, 88, 16),
('2026-11-29', '2026-11-29', 30, 15, 89, 14),
('2026-11-29', '2026-11-29', 100, 11, 90, 15),
('2026-11-29', '2026-11-29', 30, 7, 91, 16),
('2026-11-30', '2026-11-30', 30, 15, 92, 14),
('2026-11-30', '2026-11-30', 95, 11, 93, 15),
('2026-11-30', '2026-11-30', 30, 7, 94, 16),
('2026-12-01', '2026-12-01', 30, 15, 95, 14),
('2026-12-01', '2026-12-01', 98, 11, 96, 15),
('2026-12-01', '2026-12-01', 30, 7, 97, 16),
('2026-12-02', '2026-12-02', 30, 15, 98, 14),
('2026-12-02', '2026-12-02', 100, 11, 99, 15),
('2026-12-02', '2026-12-02', 30, 7, 100, 16),
('2026-11-30', '2026-11-30', 100, 10, 101, 17),
('2026-12-01', '2026-12-01', 100, 10, 102, 17),
('2026-11-30', '2026-11-30', 200, 10, 103, 18);

-- --------------------------------------------------------

--
-- Table structure for table `Vartotojas`
--

CREATE TABLE `Vartotojas` (
  `El_pastas` varchar(255) DEFAULT NULL,
  `Slaptazodis` varchar(255) DEFAULT NULL,
  `Aktyvus` tinyint(1) DEFAULT NULL,
  `Role` enum('user','manager','admin','vipuser') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'user',
  `Vip` tinyint(1) NOT NULL DEFAULT '0',
  `Vardas` varchar(255) DEFAULT NULL,
  `Pavarde` varchar(255) DEFAULT NULL,
  `Tel_numeris` varchar(255) DEFAULT NULL,
  `id_Vartotojas` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

--
-- Dumping data for table `Vartotojas`
--

INSERT INTO `Vartotojas` (`El_pastas`, `Slaptazodis`, `Aktyvus`, `Role`, `Vip`, `Vardas`, `Pavarde`, `Tel_numeris`, `id_Vartotojas`) VALUES
('vaitkevicius@gmail.com', '$2y$10$SwDuXHOqlzUmI5TvzSV4KuEndG58E8aAxVuoa00/SS2dGtnoYHlye', 1, 'user', 0, 'Dovyda', 'Vaitkevicius', '+37062111134', 1),
('admin@gmail.com', '$2y$10$pjPGfqpQZGG473OIMGSYGuIUvu5MpNq/fZr2aoo1AY9uU8M4lG6/i', 1, 'admin', 0, 'admina', 'admin', '+37062111134', 2),
('vad@gmail.com', '$2y$10$UiCmo/v7572pzbGZSa98sOv006Omnm/eHq0TjuGGCN5jjxaMUpiQm', 1, 'manager', 0, 'vadybininkas', 'vad', '+37062111134', 3),
('vart@gmail.com', '$2y$10$EimHI0h.DW0uuJFnEmRPeeoRYQH4SuGPJ4iQEUe3MYFfumFejd4kq', 1, 'user', 0, 'Dovydas', 'Vaitkevicius', '+37062111134', 11),
('vip@gmail.com', '$2y$10$zUqhUcIjQ2J/zznpyc18redrb/B3b/ifrq4YebBPbJa56bffFW2Ti', 1, 'vipuser', 0, 'vip', 'vip', '+37062111134', 12),
('test@gmail.com', '$2y$10$NDYc/Ha0G4q3sgjGZ9/efOCi2efCP7bJsW2PyLb6cE9pJG7V0ZJfS', 1, 'vipuser', 0, 'test', 'test', '+37062111134', 13),
('vartotojas@gmail.com', '$2y$10$SNAYmrQlqmsTj./gX1GUKOM6Qn63vGziUKvJUzsWQ95AFTx5DQcFq', 1, 'manager', 0, 'Dovydas', 'Vartotojas', '+37062111134', 14),
('test1@gmail.com', '$2y$10$Cp0DqFHntwcPEynFcNop.eHxwYFEdd6saU88FXNsLHVNI63tTMbk6', 1, 'user', 0, 'test1', 'test1', '+37062111134', 15),
('test2@gmail.com', '$2y$10$IA0nFhXlLX8LNaB6OGtsTOViXKdV5FgcmrQoo6TURNaUVIHV2Q8e6', 1, 'vipuser', 0, 'test3', 'test2', '+37062111134', 16),
('dovyda@gmail.com', '$2y$10$v4BOHgYANvFjd1PFlyO6MuzG3J1D/j0wMSHz3Fh2V6WcBZzZRvw3a', 1, 'user', 0, 'Dovyda', 'Vaitkevicius', '+37062111134', 17);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Bilietas`
--
ALTER TABLE `Bilietas`
  ADD PRIMARY KEY (`id_Bilietas`),
  ADD KEY `Priklauso` (`fk_Reiso_ivykisid_Reiso_ivykis`),
  ADD KEY `FK_Bilietas_Vartotojas` (`fk_Vartotojasid_Vartotojas`);

--
-- Indexes for table `Marsrutas`
--
ALTER TABLE `Marsrutas`
  ADD PRIMARY KEY (`id_Marsrutas`);

--
-- Indexes for table `Pranesimas`
--
ALTER TABLE `Pranesimas`
  ADD PRIMARY KEY (`id_Pranesimas`),
  ADD KEY `FK_Pranesimas_Vartotojas` (`fk_Vartotojasid_Vartotojas`);

--
-- Indexes for table `Reisas`
--
ALTER TABLE `Reisas`
  ADD PRIMARY KEY (`id_Reisas`),
  ADD KEY `Turi` (`fk_Marsrutasid_Marsrutas`);

--
-- Indexes for table `Reiso_ivykis`
--
ALTER TABLE `Reiso_ivykis`
  ADD PRIMARY KEY (`id_Reiso_ivykis`),
  ADD UNIQUE KEY `unikalus_reisas_diena` (`fk_Reisasid_Reisas`,`Isvykimo_data`);

--
-- Indexes for table `Vartotojas`
--
ALTER TABLE `Vartotojas`
  ADD PRIMARY KEY (`id_Vartotojas`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Bilietas`
--
ALTER TABLE `Bilietas`
  MODIFY `id_Bilietas` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `Marsrutas`
--
ALTER TABLE `Marsrutas`
  MODIFY `id_Marsrutas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `Pranesimas`
--
ALTER TABLE `Pranesimas`
  MODIFY `id_Pranesimas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `Reisas`
--
ALTER TABLE `Reisas`
  MODIFY `id_Reisas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `Reiso_ivykis`
--
ALTER TABLE `Reiso_ivykis`
  MODIFY `id_Reiso_ivykis` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `Vartotojas`
--
ALTER TABLE `Vartotojas`
  MODIFY `id_Vartotojas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Bilietas`
--
ALTER TABLE `Bilietas`
  ADD CONSTRAINT `FK_Bilietas_Vartotojas` FOREIGN KEY (`fk_Vartotojasid_Vartotojas`) REFERENCES `Vartotojas` (`id_Vartotojas`),
  ADD CONSTRAINT `Priklauso` FOREIGN KEY (`fk_Reiso_ivykisid_Reiso_ivykis`) REFERENCES `Reiso_ivykis` (`id_Reiso_ivykis`);

--
-- Constraints for table `Pranesimas`
--
ALTER TABLE `Pranesimas`
  ADD CONSTRAINT `FK_Pranesimas_Vartotojas` FOREIGN KEY (`fk_Vartotojasid_Vartotojas`) REFERENCES `Vartotojas` (`id_Vartotojas`);

--
-- Constraints for table `Reisas`
--
ALTER TABLE `Reisas`
  ADD CONSTRAINT `Turi` FOREIGN KEY (`fk_Marsrutasid_Marsrutas`) REFERENCES `Marsrutas` (`id_Marsrutas`);

--
-- Constraints for table `Reiso_ivykis`
--
ALTER TABLE `Reiso_ivykis`
  ADD CONSTRAINT `Generuoja` FOREIGN KEY (`fk_Reisasid_Reisas`) REFERENCES `Reisas` (`id_Reisas`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
