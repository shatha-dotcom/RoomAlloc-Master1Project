-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 10, 2026 at 03:09 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lu_scheduler`
--

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(10) UNSIGNED NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `title` varchar(180) NOT NULL,
  `credit_hours` tinyint(3) UNSIGNED NOT NULL DEFAULT 3,
  `semester` varchar(20) NOT NULL DEFAULT 'Fall',
  `academic_year` varchar(12) NOT NULL DEFAULT '2025-2026',
  `expected_students` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_lab` tinyint(1) NOT NULL DEFAULT 0,
  `department_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_code`, `title`, `credit_hours`, `semester`, `academic_year`, `expected_students`, `is_lab`, `department_id`) VALUES
(26, 'cs250', 'java1', 3, 'Fall', '2025-2026', 120, 1, 6),
(27, 'cs300', 'java2', 3, 'Fall', '2025-2026', 120, 1, 6),
(31, 'cs401', 'os', 3, 'Fall', '2025-2026', 45, 0, 6),
(33, 'cs201', 'cs-ovserview', 3, 'Fall', '2025-2026', 120, 0, 6),
(35, 'cs451', 'IDK', 3, 'Spring', '2025-2026', 80, 0, 6),
(37, 'cs234', 'sdf', 3, 'Summer', '2025-2026', 120, 0, 6);

-- --------------------------------------------------------

--
-- Table structure for table `course_enrollments`
--

CREATE TABLE `course_enrollments` (
  `course_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_enrollments`
--

INSERT INTO `course_enrollments` (`course_id`, `student_id`) VALUES
(26, 24),
(26, 25),
(26, 26),
(26, 27),
(26, 28),
(26, 29),
(26, 30),
(26, 31),
(26, 32),
(26, 33),
(26, 34),
(26, 35),
(26, 36),
(26, 37),
(26, 38),
(26, 39),
(26, 40),
(26, 41),
(26, 42),
(26, 43),
(26, 44),
(26, 45),
(26, 46),
(26, 47),
(26, 48),
(26, 49),
(26, 50),
(26, 51),
(26, 52),
(26, 53),
(26, 54),
(26, 55),
(26, 56),
(26, 57),
(26, 58),
(26, 59),
(26, 60),
(26, 61),
(26, 62),
(26, 63),
(26, 64),
(26, 65),
(26, 66),
(26, 67),
(26, 68),
(26, 69),
(26, 70),
(26, 71),
(26, 72),
(26, 73),
(26, 74),
(26, 75),
(26, 76),
(26, 77),
(26, 78),
(26, 79),
(26, 80),
(26, 81),
(26, 82),
(26, 83),
(26, 84),
(26, 85),
(26, 86),
(26, 87),
(26, 88),
(26, 89),
(26, 90),
(26, 91),
(26, 92),
(26, 93),
(26, 94),
(26, 95),
(26, 96),
(26, 97),
(26, 98),
(26, 99),
(26, 100),
(26, 101),
(26, 102),
(26, 103),
(26, 104),
(26, 105),
(26, 106),
(26, 107),
(26, 108),
(26, 109),
(26, 110),
(26, 111),
(26, 112),
(26, 113),
(26, 114),
(26, 115),
(26, 116),
(26, 117),
(26, 118),
(26, 119),
(26, 120),
(26, 121),
(26, 122),
(26, 123),
(26, 124),
(26, 125),
(26, 126),
(26, 127),
(26, 128),
(26, 129),
(26, 130),
(26, 131),
(26, 132),
(26, 133),
(26, 134),
(26, 135),
(26, 136),
(26, 137),
(26, 138),
(26, 139),
(26, 140),
(26, 141),
(26, 142),
(26, 143),
(27, 24),
(27, 25),
(27, 26),
(27, 27),
(27, 28),
(27, 29),
(27, 30),
(27, 31),
(27, 32),
(27, 33),
(27, 34),
(27, 35),
(27, 36),
(27, 37),
(27, 38),
(27, 39),
(27, 40),
(27, 41),
(27, 42),
(27, 43),
(27, 44),
(27, 45),
(27, 46),
(27, 47),
(27, 48),
(27, 49),
(27, 50),
(27, 51),
(27, 52),
(27, 53),
(27, 54),
(27, 55),
(27, 56),
(27, 57),
(27, 58),
(27, 59),
(27, 60),
(27, 61),
(27, 62),
(27, 63),
(27, 64),
(27, 65),
(27, 66),
(27, 67),
(27, 68),
(27, 69),
(27, 70),
(27, 71),
(27, 72),
(27, 73),
(27, 74),
(27, 75),
(27, 76),
(27, 77),
(27, 78),
(27, 79),
(27, 80),
(27, 81),
(27, 82),
(27, 83),
(27, 84),
(27, 85),
(27, 86),
(27, 87),
(27, 88),
(27, 89),
(27, 90),
(27, 91),
(27, 92),
(27, 93),
(27, 94),
(27, 95),
(27, 96),
(27, 97),
(27, 98),
(27, 99),
(27, 100),
(27, 101),
(27, 102),
(27, 103),
(27, 104),
(27, 105),
(27, 106),
(27, 107),
(27, 108),
(27, 109),
(27, 110),
(27, 111),
(27, 112),
(27, 113),
(27, 114),
(27, 115),
(27, 116),
(27, 117),
(27, 118),
(27, 119),
(27, 120),
(27, 121),
(27, 122),
(27, 123),
(27, 124),
(27, 125),
(27, 126),
(27, 127),
(27, 128),
(27, 129),
(27, 130),
(27, 131),
(27, 132),
(27, 133),
(27, 134),
(27, 135),
(27, 136),
(27, 137),
(27, 138),
(27, 139),
(27, 140),
(27, 141),
(27, 142),
(27, 143),
(31, 24),
(31, 25),
(31, 26),
(31, 27),
(31, 28),
(31, 29),
(31, 30),
(31, 31),
(31, 32),
(31, 33),
(31, 34),
(31, 35),
(31, 36),
(31, 37),
(31, 38),
(31, 39),
(31, 40),
(31, 41),
(31, 42),
(31, 43),
(31, 44),
(31, 45),
(31, 46),
(31, 47),
(31, 48),
(31, 49),
(31, 50),
(31, 51),
(31, 52),
(31, 53),
(31, 54),
(31, 55),
(31, 56),
(31, 57),
(31, 58),
(31, 59),
(31, 60),
(31, 61),
(31, 62),
(31, 63),
(31, 64),
(31, 65),
(31, 66),
(31, 67),
(31, 68),
(33, 24),
(33, 25),
(33, 26),
(33, 27),
(33, 28),
(33, 29),
(33, 30),
(33, 31),
(33, 32),
(33, 33),
(33, 34),
(33, 35),
(33, 36),
(33, 37),
(33, 38),
(33, 39),
(33, 40),
(33, 41),
(33, 42),
(33, 43),
(33, 44),
(33, 45),
(33, 46),
(33, 47),
(33, 48),
(33, 49),
(33, 50),
(33, 51),
(33, 52),
(33, 53),
(33, 54),
(33, 55),
(33, 56),
(33, 57),
(33, 58),
(33, 59),
(33, 60),
(33, 61),
(33, 62),
(33, 63),
(33, 64),
(33, 65),
(33, 66),
(33, 67),
(33, 68),
(33, 69),
(33, 70),
(33, 71),
(33, 72),
(33, 73),
(33, 74),
(33, 75),
(33, 76),
(33, 77),
(33, 78),
(33, 79),
(33, 80),
(33, 81),
(33, 82),
(33, 83),
(33, 84),
(33, 85),
(33, 86),
(33, 87),
(33, 88),
(33, 89),
(33, 90),
(33, 91),
(33, 92),
(33, 93),
(33, 94),
(33, 95),
(33, 96),
(33, 97),
(33, 98),
(33, 99),
(33, 100),
(33, 101),
(33, 102),
(33, 103),
(33, 104),
(33, 105),
(33, 106),
(33, 107),
(33, 108),
(33, 109),
(33, 110),
(33, 111),
(33, 112),
(33, 113),
(33, 114),
(33, 115),
(33, 116),
(33, 117),
(33, 118),
(33, 119),
(33, 120),
(33, 121),
(33, 122),
(33, 123),
(33, 124),
(33, 125),
(33, 126),
(33, 127),
(33, 128),
(33, 129),
(33, 130),
(33, 131),
(33, 132),
(33, 133),
(33, 134),
(33, 135),
(33, 136),
(33, 137),
(33, 138),
(33, 139),
(33, 140),
(33, 141),
(33, 142),
(33, 143),
(35, 24),
(35, 25),
(35, 26),
(35, 27),
(35, 28),
(35, 29),
(35, 30),
(35, 31),
(35, 32),
(35, 33),
(35, 34),
(35, 35),
(35, 36),
(35, 37),
(35, 38),
(35, 39),
(35, 40),
(35, 41),
(35, 42),
(35, 43),
(35, 44),
(35, 45),
(35, 46),
(35, 47),
(35, 48),
(35, 49),
(35, 50),
(35, 51),
(35, 52),
(35, 53),
(35, 54),
(35, 55),
(35, 56),
(35, 57),
(35, 58),
(35, 59),
(35, 60),
(35, 61),
(35, 62),
(35, 63),
(35, 64),
(35, 65),
(35, 66),
(35, 67),
(35, 68),
(35, 69),
(35, 70),
(35, 71),
(35, 72),
(35, 73),
(35, 74),
(35, 75),
(35, 76),
(35, 77),
(35, 78),
(35, 79),
(35, 80),
(35, 81),
(35, 82),
(35, 83),
(35, 84),
(35, 85),
(35, 86),
(35, 87),
(35, 88),
(35, 89),
(35, 90),
(35, 91),
(35, 92),
(35, 93),
(35, 94),
(35, 95),
(35, 96),
(35, 97),
(35, 98),
(35, 99),
(35, 100),
(35, 101),
(35, 102),
(35, 103),
(37, 24),
(37, 25),
(37, 26),
(37, 27),
(37, 28),
(37, 29),
(37, 30),
(37, 31),
(37, 32),
(37, 33),
(37, 34),
(37, 35),
(37, 36),
(37, 37),
(37, 38),
(37, 39),
(37, 40),
(37, 41),
(37, 42),
(37, 43),
(37, 44),
(37, 45),
(37, 46),
(37, 47),
(37, 48),
(37, 49),
(37, 50),
(37, 51),
(37, 52),
(37, 53),
(37, 54),
(37, 55),
(37, 56),
(37, 57),
(37, 58),
(37, 59),
(37, 60),
(37, 61),
(37, 62),
(37, 63),
(37, 64),
(37, 65),
(37, 66),
(37, 67),
(37, 68),
(37, 69),
(37, 70),
(37, 71),
(37, 72),
(37, 73),
(37, 74),
(37, 75),
(37, 76),
(37, 77),
(37, 78),
(37, 79),
(37, 80),
(37, 81),
(37, 82),
(37, 83),
(37, 84),
(37, 85),
(37, 86),
(37, 87),
(37, 88),
(37, 89),
(37, 90),
(37, 91),
(37, 92),
(37, 93),
(37, 94),
(37, 95),
(37, 96),
(37, 97),
(37, 98),
(37, 99),
(37, 100),
(37, 101),
(37, 102),
(37, 103),
(37, 104),
(37, 105),
(37, 106),
(37, 107),
(37, 108),
(37, 109),
(37, 110),
(37, 111),
(37, 112),
(37, 113),
(37, 114),
(37, 115),
(37, 116),
(37, 117),
(37, 118),
(37, 119),
(37, 120),
(37, 121),
(37, 122),
(37, 123),
(37, 124),
(37, 125),
(37, 126),
(37, 127),
(37, 128),
(37, 129),
(37, 130),
(37, 131),
(37, 132),
(37, 133),
(37, 134),
(37, 135),
(37, 136),
(37, 137),
(37, 138),
(37, 139),
(37, 140),
(37, 141),
(37, 142),
(37, 143);

-- --------------------------------------------------------

--
-- Table structure for table `course_professors`
--

CREATE TABLE `course_professors` (
  `course_id` int(10) UNSIGNED NOT NULL,
  `professor_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_professors`
--

INSERT INTO `course_professors` (`course_id`, `professor_id`) VALUES
(26, 7),
(27, 7),
(31, 12),
(33, 7),
(35, 22),
(37, 17);

-- --------------------------------------------------------

--
-- Table structure for table `course_requirements`
--

CREATE TABLE `course_requirements` (
  `course_id` int(10) UNSIGNED NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_requirements`
--

INSERT INTO `course_requirements` (`course_id`, `equipment_id`) VALUES
(26, 16),
(27, 16),
(31, 17),
(35, 17),
(37, 16),
(37, 17);

-- --------------------------------------------------------

--
-- Table structure for table `course_sections`
--

CREATE TABLE `course_sections` (
  `id` int(10) UNSIGNED NOT NULL,
  `course_id` int(10) UNSIGNED NOT NULL,
  `professor_id` int(10) UNSIGNED DEFAULT NULL,
  `section_name` varchar(20) NOT NULL DEFAULT 'A',
  `semester` varchar(20) NOT NULL DEFAULT 'Fall',
  `academic_year` varchar(12) NOT NULL DEFAULT '2025-2026',
  `registered_students` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `preferred_time` varchar(40) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_sections`
--

INSERT INTO `course_sections` (`id`, `course_id`, `professor_id`, `section_name`, `semester`, `academic_year`, `registered_students`, `preferred_time`) VALUES
(31, 26, 7, 'A', 'Fall', '2025-2026', 30, ''),
(32, 26, 7, 'B', 'Fall', '2025-2026', 30, ''),
(33, 26, 7, 'C', 'Fall', '2025-2026', 30, ''),
(34, 26, 7, 'D', 'Fall', '2025-2026', 30, ''),
(35, 27, 7, 'A', 'Fall', '2025-2026', 30, ''),
(36, 27, 7, 'B', 'Fall', '2025-2026', 30, ''),
(37, 27, 7, 'C', 'Fall', '2025-2026', 30, ''),
(38, 27, 7, 'D', 'Fall', '2025-2026', 30, ''),
(42, 31, 12, 'A', 'Fall', '2025-2026', 30, ''),
(43, 31, 12, 'B', 'Fall', '2025-2026', 15, ''),
(44, 33, 7, 'A', 'Fall', '2025-2026', 30, ''),
(45, 33, 7, 'B', 'Fall', '2025-2026', 30, ''),
(46, 33, 7, 'C', 'Fall', '2025-2026', 30, ''),
(47, 33, 7, 'D', 'Fall', '2025-2026', 30, ''),
(49, 35, 22, 'A', 'Spring', '2025-2026', 30, ''),
(50, 35, 22, 'B', 'Spring', '2025-2026', 30, ''),
(51, 35, 22, 'C', 'Spring', '2025-2026', 20, ''),
(53, 37, 17, 'A', 'Summer', '2025-2026', 30, ''),
(54, 37, 17, 'B', 'Summer', '2025-2026', 30, ''),
(55, 37, 17, 'C', 'Summer', '2025-2026', 30, ''),
(56, 37, 17, 'D', 'Summer', '2025-2026', 30, '');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `building` varchar(120) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `building`) VALUES
(6, 'Computer Science', 'Block A'),
(7, 'Engineering', 'Block B');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `quantity_total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity_in_use` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `min_stock` int(10) UNSIGNED NOT NULL DEFAULT 2,
  `purchase_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `name`, `quantity_total`, `quantity_in_use`, `min_stock`, `purchase_date`) VALUES
(16, 'Computer', 600, 2, 1, '2026-07-10'),
(17, 'lcd', 200, 2, 3, '2026-07-10');

-- --------------------------------------------------------

--
-- Table structure for table `registrations`
--

CREATE TABLE `registrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registrations`
--

INSERT INTO `registrations` (`id`, `student_id`, `section_id`) VALUES
(1081, 24, 31),
(1201, 24, 35),
(1412, 24, 42),
(1457, 24, 44),
(1612, 24, 49),
(1693, 24, 53),
(1082, 25, 31),
(1202, 25, 35),
(1413, 25, 42),
(1458, 25, 44),
(1613, 25, 49),
(1694, 25, 53),
(1083, 26, 31),
(1203, 26, 35),
(1414, 26, 42),
(1459, 26, 44),
(1614, 26, 49),
(1695, 26, 53),
(1084, 27, 31),
(1204, 27, 35),
(1415, 27, 42),
(1460, 27, 44),
(1615, 27, 49),
(1696, 27, 53),
(1085, 28, 31),
(1205, 28, 35),
(1416, 28, 42),
(1461, 28, 44),
(1616, 28, 49),
(1697, 28, 53),
(1086, 29, 31),
(1206, 29, 35),
(1417, 29, 42),
(1462, 29, 44),
(1617, 29, 49),
(1698, 29, 53),
(1087, 30, 31),
(1207, 30, 35),
(1418, 30, 42),
(1463, 30, 44),
(1618, 30, 49),
(1699, 30, 53),
(1088, 31, 31),
(1208, 31, 35),
(1419, 31, 42),
(1464, 31, 44),
(1619, 31, 49),
(1700, 31, 53),
(1089, 32, 31),
(1209, 32, 35),
(1420, 32, 42),
(1465, 32, 44),
(1620, 32, 49),
(1701, 32, 53),
(1090, 33, 31),
(1210, 33, 35),
(1421, 33, 42),
(1466, 33, 44),
(1621, 33, 49),
(1702, 33, 53),
(1091, 34, 31),
(1211, 34, 35),
(1422, 34, 42),
(1467, 34, 44),
(1622, 34, 49),
(1703, 34, 53),
(1092, 35, 31),
(1212, 35, 35),
(1423, 35, 42),
(1468, 35, 44),
(1623, 35, 49),
(1704, 35, 53),
(1093, 36, 31),
(1213, 36, 35),
(1424, 36, 42),
(1469, 36, 44),
(1624, 36, 49),
(1705, 36, 53),
(1094, 37, 31),
(1214, 37, 35),
(1425, 37, 42),
(1470, 37, 44),
(1625, 37, 49),
(1706, 37, 53),
(1095, 38, 31),
(1215, 38, 35),
(1426, 38, 42),
(1471, 38, 44),
(1626, 38, 49),
(1707, 38, 53),
(1096, 39, 31),
(1216, 39, 35),
(1427, 39, 42),
(1472, 39, 44),
(1627, 39, 49),
(1708, 39, 53),
(1097, 40, 31),
(1217, 40, 35),
(1428, 40, 42),
(1473, 40, 44),
(1628, 40, 49),
(1709, 40, 53),
(1098, 41, 31),
(1218, 41, 35),
(1429, 41, 42),
(1474, 41, 44),
(1629, 41, 49),
(1710, 41, 53),
(1099, 42, 31),
(1219, 42, 35),
(1430, 42, 42),
(1475, 42, 44),
(1630, 42, 49),
(1711, 42, 53),
(1100, 43, 31),
(1220, 43, 35),
(1431, 43, 42),
(1476, 43, 44),
(1631, 43, 49),
(1712, 43, 53),
(1101, 44, 31),
(1221, 44, 35),
(1432, 44, 42),
(1477, 44, 44),
(1632, 44, 49),
(1713, 44, 53),
(1102, 45, 31),
(1222, 45, 35),
(1433, 45, 42),
(1478, 45, 44),
(1633, 45, 49),
(1714, 45, 53),
(1103, 46, 31),
(1223, 46, 35),
(1434, 46, 42),
(1479, 46, 44),
(1634, 46, 49),
(1715, 46, 53),
(1104, 47, 31),
(1224, 47, 35),
(1435, 47, 42),
(1480, 47, 44),
(1635, 47, 49),
(1716, 47, 53),
(1105, 48, 31),
(1225, 48, 35),
(1436, 48, 42),
(1481, 48, 44),
(1636, 48, 49),
(1717, 48, 53),
(1106, 49, 31),
(1226, 49, 35),
(1437, 49, 42),
(1482, 49, 44),
(1637, 49, 49),
(1718, 49, 53),
(1107, 50, 31),
(1227, 50, 35),
(1438, 50, 42),
(1483, 50, 44),
(1638, 50, 49),
(1719, 50, 53),
(1108, 51, 31),
(1228, 51, 35),
(1439, 51, 42),
(1484, 51, 44),
(1639, 51, 49),
(1720, 51, 53),
(1109, 52, 31),
(1229, 52, 35),
(1440, 52, 42),
(1485, 52, 44),
(1640, 52, 49),
(1721, 52, 53),
(1110, 53, 31),
(1230, 53, 35),
(1441, 53, 42),
(1486, 53, 44),
(1641, 53, 49),
(1722, 53, 53),
(1111, 54, 32),
(1231, 54, 36),
(1442, 54, 43),
(1487, 54, 45),
(1642, 54, 50),
(1723, 54, 54),
(1112, 55, 32),
(1232, 55, 36),
(1443, 55, 43),
(1488, 55, 45),
(1643, 55, 50),
(1724, 55, 54),
(1113, 56, 32),
(1233, 56, 36),
(1444, 56, 43),
(1489, 56, 45),
(1644, 56, 50),
(1725, 56, 54),
(1114, 57, 32),
(1234, 57, 36),
(1445, 57, 43),
(1490, 57, 45),
(1645, 57, 50),
(1726, 57, 54),
(1115, 58, 32),
(1235, 58, 36),
(1446, 58, 43),
(1491, 58, 45),
(1646, 58, 50),
(1727, 58, 54),
(1116, 59, 32),
(1236, 59, 36),
(1447, 59, 43),
(1492, 59, 45),
(1647, 59, 50),
(1728, 59, 54),
(1117, 60, 32),
(1237, 60, 36),
(1448, 60, 43),
(1493, 60, 45),
(1648, 60, 50),
(1729, 60, 54),
(1118, 61, 32),
(1238, 61, 36),
(1449, 61, 43),
(1494, 61, 45),
(1649, 61, 50),
(1730, 61, 54),
(1119, 62, 32),
(1239, 62, 36),
(1450, 62, 43),
(1495, 62, 45),
(1650, 62, 50),
(1731, 62, 54),
(1120, 63, 32),
(1240, 63, 36),
(1451, 63, 43),
(1496, 63, 45),
(1651, 63, 50),
(1732, 63, 54),
(1121, 64, 32),
(1241, 64, 36),
(1452, 64, 43),
(1497, 64, 45),
(1652, 64, 50),
(1733, 64, 54),
(1122, 65, 32),
(1242, 65, 36),
(1453, 65, 43),
(1498, 65, 45),
(1653, 65, 50),
(1734, 65, 54),
(1123, 66, 32),
(1243, 66, 36),
(1454, 66, 43),
(1499, 66, 45),
(1654, 66, 50),
(1735, 66, 54),
(1124, 67, 32),
(1244, 67, 36),
(1455, 67, 43),
(1500, 67, 45),
(1655, 67, 50),
(1736, 67, 54),
(1125, 68, 32),
(1245, 68, 36),
(1456, 68, 43),
(1501, 68, 45),
(1656, 68, 50),
(1737, 68, 54),
(1126, 69, 32),
(1246, 69, 36),
(1502, 69, 45),
(1657, 69, 50),
(1738, 69, 54),
(1127, 70, 32),
(1247, 70, 36),
(1503, 70, 45),
(1658, 70, 50),
(1739, 70, 54),
(1128, 71, 32),
(1248, 71, 36),
(1504, 71, 45),
(1659, 71, 50),
(1740, 71, 54),
(1129, 72, 32),
(1249, 72, 36),
(1505, 72, 45),
(1660, 72, 50),
(1741, 72, 54),
(1130, 73, 32),
(1250, 73, 36),
(1506, 73, 45),
(1661, 73, 50),
(1742, 73, 54),
(1131, 74, 32),
(1251, 74, 36),
(1507, 74, 45),
(1662, 74, 50),
(1743, 74, 54),
(1132, 75, 32),
(1252, 75, 36),
(1508, 75, 45),
(1663, 75, 50),
(1744, 75, 54),
(1133, 76, 32),
(1253, 76, 36),
(1509, 76, 45),
(1664, 76, 50),
(1745, 76, 54),
(1134, 77, 32),
(1254, 77, 36),
(1510, 77, 45),
(1665, 77, 50),
(1746, 77, 54),
(1135, 78, 32),
(1255, 78, 36),
(1511, 78, 45),
(1666, 78, 50),
(1747, 78, 54),
(1136, 79, 32),
(1256, 79, 36),
(1512, 79, 45),
(1667, 79, 50),
(1748, 79, 54),
(1137, 80, 32),
(1257, 80, 36),
(1513, 80, 45),
(1668, 80, 50),
(1749, 80, 54),
(1138, 81, 32),
(1258, 81, 36),
(1514, 81, 45),
(1669, 81, 50),
(1750, 81, 54),
(1139, 82, 32),
(1259, 82, 36),
(1515, 82, 45),
(1670, 82, 50),
(1751, 82, 54),
(1140, 83, 32),
(1260, 83, 36),
(1516, 83, 45),
(1671, 83, 50),
(1752, 83, 54),
(1141, 84, 33),
(1261, 84, 37),
(1517, 84, 46),
(1672, 84, 51),
(1753, 84, 55),
(1142, 85, 33),
(1262, 85, 37),
(1518, 85, 46),
(1673, 85, 51),
(1754, 85, 55),
(1143, 86, 33),
(1263, 86, 37),
(1519, 86, 46),
(1674, 86, 51),
(1755, 86, 55),
(1144, 87, 33),
(1264, 87, 37),
(1520, 87, 46),
(1675, 87, 51),
(1756, 87, 55),
(1145, 88, 33),
(1265, 88, 37),
(1521, 88, 46),
(1676, 88, 51),
(1757, 88, 55),
(1146, 89, 33),
(1266, 89, 37),
(1522, 89, 46),
(1677, 89, 51),
(1758, 89, 55),
(1147, 90, 33),
(1267, 90, 37),
(1523, 90, 46),
(1678, 90, 51),
(1759, 90, 55),
(1148, 91, 33),
(1268, 91, 37),
(1524, 91, 46),
(1679, 91, 51),
(1760, 91, 55),
(1149, 92, 33),
(1269, 92, 37),
(1525, 92, 46),
(1680, 92, 51),
(1761, 92, 55),
(1150, 93, 33),
(1270, 93, 37),
(1526, 93, 46),
(1681, 93, 51),
(1762, 93, 55),
(1151, 94, 33),
(1271, 94, 37),
(1527, 94, 46),
(1682, 94, 51),
(1763, 94, 55),
(1152, 95, 33),
(1272, 95, 37),
(1528, 95, 46),
(1683, 95, 51),
(1764, 95, 55),
(1153, 96, 33),
(1273, 96, 37),
(1529, 96, 46),
(1684, 96, 51),
(1765, 96, 55),
(1154, 97, 33),
(1274, 97, 37),
(1530, 97, 46),
(1685, 97, 51),
(1766, 97, 55),
(1155, 98, 33),
(1275, 98, 37),
(1531, 98, 46),
(1686, 98, 51),
(1767, 98, 55),
(1156, 99, 33),
(1276, 99, 37),
(1532, 99, 46),
(1687, 99, 51),
(1768, 99, 55),
(1157, 100, 33),
(1277, 100, 37),
(1533, 100, 46),
(1688, 100, 51),
(1769, 100, 55),
(1158, 101, 33),
(1278, 101, 37),
(1534, 101, 46),
(1689, 101, 51),
(1770, 101, 55),
(1159, 102, 33),
(1279, 102, 37),
(1535, 102, 46),
(1690, 102, 51),
(1771, 102, 55),
(1160, 103, 33),
(1280, 103, 37),
(1536, 103, 46),
(1691, 103, 51),
(1772, 103, 55),
(1161, 104, 33),
(1281, 104, 37),
(1537, 104, 46),
(1773, 104, 55),
(1162, 105, 33),
(1282, 105, 37),
(1538, 105, 46),
(1774, 105, 55),
(1163, 106, 33),
(1283, 106, 37),
(1539, 106, 46),
(1775, 106, 55),
(1164, 107, 33),
(1284, 107, 37),
(1540, 107, 46),
(1776, 107, 55),
(1165, 108, 33),
(1285, 108, 37),
(1541, 108, 46),
(1777, 108, 55),
(1166, 109, 33),
(1286, 109, 37),
(1542, 109, 46),
(1778, 109, 55),
(1167, 110, 33),
(1287, 110, 37),
(1543, 110, 46),
(1779, 110, 55),
(1168, 111, 33),
(1288, 111, 37),
(1544, 111, 46),
(1780, 111, 55),
(1169, 112, 33),
(1289, 112, 37),
(1545, 112, 46),
(1781, 112, 55),
(1170, 113, 33),
(1290, 113, 37),
(1546, 113, 46),
(1782, 113, 55),
(1171, 114, 34),
(1291, 114, 38),
(1547, 114, 47),
(1783, 114, 56),
(1172, 115, 34),
(1292, 115, 38),
(1548, 115, 47),
(1784, 115, 56),
(1173, 116, 34),
(1293, 116, 38),
(1549, 116, 47),
(1785, 116, 56),
(1174, 117, 34),
(1294, 117, 38),
(1550, 117, 47),
(1786, 117, 56),
(1175, 118, 34),
(1295, 118, 38),
(1551, 118, 47),
(1787, 118, 56),
(1176, 119, 34),
(1296, 119, 38),
(1552, 119, 47),
(1788, 119, 56),
(1177, 120, 34),
(1297, 120, 38),
(1553, 120, 47),
(1789, 120, 56),
(1178, 121, 34),
(1298, 121, 38),
(1554, 121, 47),
(1790, 121, 56),
(1179, 122, 34),
(1299, 122, 38),
(1555, 122, 47),
(1791, 122, 56),
(1180, 123, 34),
(1300, 123, 38),
(1556, 123, 47),
(1792, 123, 56),
(1181, 124, 34),
(1301, 124, 38),
(1557, 124, 47),
(1793, 124, 56),
(1182, 125, 34),
(1302, 125, 38),
(1558, 125, 47),
(1794, 125, 56),
(1183, 126, 34),
(1303, 126, 38),
(1559, 126, 47),
(1795, 126, 56),
(1184, 127, 34),
(1304, 127, 38),
(1560, 127, 47),
(1796, 127, 56),
(1185, 128, 34),
(1305, 128, 38),
(1561, 128, 47),
(1797, 128, 56),
(1186, 129, 34),
(1306, 129, 38),
(1562, 129, 47),
(1798, 129, 56),
(1187, 130, 34),
(1307, 130, 38),
(1563, 130, 47),
(1799, 130, 56),
(1188, 131, 34),
(1308, 131, 38),
(1564, 131, 47),
(1800, 131, 56),
(1189, 132, 34),
(1309, 132, 38),
(1565, 132, 47),
(1801, 132, 56),
(1190, 133, 34),
(1310, 133, 38),
(1566, 133, 47),
(1802, 133, 56),
(1191, 134, 34),
(1311, 134, 38),
(1567, 134, 47),
(1803, 134, 56),
(1192, 135, 34),
(1312, 135, 38),
(1568, 135, 47),
(1804, 135, 56),
(1193, 136, 34),
(1313, 136, 38),
(1569, 136, 47),
(1805, 136, 56),
(1194, 137, 34),
(1314, 137, 38),
(1570, 137, 47),
(1806, 137, 56),
(1195, 138, 34),
(1315, 138, 38),
(1571, 138, 47),
(1807, 138, 56),
(1196, 139, 34),
(1316, 139, 38),
(1572, 139, 47),
(1808, 139, 56),
(1197, 140, 34),
(1317, 140, 38),
(1573, 140, 47),
(1809, 140, 56),
(1198, 141, 34),
(1318, 141, 38),
(1574, 141, 47),
(1810, 141, 56),
(1199, 142, 34),
(1319, 142, 38),
(1575, 142, 47),
(1811, 142, 56),
(1200, 143, 34),
(1320, 143, 38),
(1576, 143, 47),
(1812, 143, 56);

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_number` varchar(20) NOT NULL,
  `building` varchar(120) NOT NULL,
  `floor` tinyint(4) NOT NULL DEFAULT 0,
  `capacity` smallint(5) UNSIGNED NOT NULL,
  `room_type` varchar(60) NOT NULL DEFAULT 'Classroom',
  `campus` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_number`, `building`, `floor`, `capacity`, `room_type`, `campus`) VALUES
(35, 'A101', 'Block A', 0, 30, 'Classroom', 'Nabatieh'),
(36, 'A102', 'Block A', 0, 30, 'Classroom', 'Nabatieh');

-- --------------------------------------------------------

--
-- Table structure for table `room_equipment`
--

CREATE TABLE `room_equipment` (
  `room_id` int(10) UNSIGNED NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_equipment`
--

INSERT INTO `room_equipment` (`room_id`, `equipment_id`) VALUES
(35, 16),
(35, 17),
(36, 16),
(36, 17);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('Pending','Approved','Cancelled') NOT NULL DEFAULT 'Approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `section_id`, `room_id`, `day_of_week`, `start_time`, `end_time`, `status`) VALUES
(28, 31, 35, 'Monday', '08:00:00', '09:30:00', 'Approved'),
(29, 32, 35, 'Monday', '09:30:00', '11:00:00', 'Approved'),
(30, 33, 35, 'Monday', '11:00:00', '12:30:00', 'Approved'),
(31, 34, 35, 'Monday', '12:30:00', '14:00:00', 'Approved'),
(32, 35, 35, 'Monday', '14:00:00', '15:30:00', 'Approved'),
(33, 36, 35, 'Monday', '15:30:00', '17:00:00', 'Approved'),
(34, 37, 35, 'Tuesday', '08:00:00', '09:30:00', 'Approved'),
(35, 38, 35, 'Tuesday', '09:30:00', '11:00:00', 'Approved'),
(39, 42, 35, 'Tuesday', '11:00:00', '12:30:00', 'Approved'),
(40, 43, 36, 'Tuesday', '12:30:00', '14:00:00', 'Approved'),
(41, 44, 35, 'Tuesday', '12:30:00', '14:00:00', 'Approved'),
(42, 45, 35, 'Tuesday', '14:00:00', '15:30:00', 'Approved'),
(43, 46, 35, 'Tuesday', '15:30:00', '17:00:00', 'Approved'),
(44, 47, 35, 'Wednesday', '08:00:00', '09:30:00', 'Approved'),
(46, 49, 35, 'Wednesday', '09:30:00', '11:00:00', 'Approved'),
(47, 50, 35, 'Wednesday', '11:00:00', '12:30:00', 'Approved'),
(48, 51, 35, 'Wednesday', '12:30:00', '14:00:00', 'Approved'),
(50, 53, 35, 'Wednesday', '14:00:00', '15:30:00', 'Approved'),
(51, 54, 35, 'Wednesday', '15:30:00', '17:00:00', 'Approved'),
(52, 55, 35, 'Thursday', '08:00:00', '09:30:00', 'Approved'),
(53, 56, 35, 'Thursday', '09:30:00', '11:00:00', 'Approved');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Professor','Student') NOT NULL,
  `department_id` int(10) UNSIGNED DEFAULT NULL,
  `campus` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `department_id`, `campus`, `created_at`) VALUES
(1, 'Super Admin', 'admin@ul.edu.lb', 'admin123', 'Admin', NULL, NULL, '2026-07-09 19:49:24'),
(4, 'Dr. Farah Gemayel', 'farah.gemayel0@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(5, 'Dr. Nadia Nassar', 'nadia.nassar1@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(6, 'Dr. Zeina Sleiman', 'zeina.sleiman1@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(7, 'Dr. Omar Ghanem', 'omar.ghanem1@ul.edu.lb', 'omar123', 'Professor', 6, 'Hadath Campus', '2026-07-09 19:49:24'),
(8, 'Dr. Omar Assaf', 'omar.assaf1@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(9, 'Dr. Elie Rizk', 'elie.rizk2@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(10, 'Dr. Dana Haddad', 'dana.haddad2@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(11, 'Dr. Zeina Nassar', 'zeina.nassar2@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(12, 'Dr. Tarek Rizk', 'tarek.rizk2@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(13, 'Dr. Carla Sfeir', 'carla.sfeir3@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(14, 'Dr. Fadi Gemayel', 'fadi.gemayel3@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(15, 'Dr. Bilal Mansour', 'bilal.mansour3@ul.edu.lb', 'prof123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(16, 'Dr. Georges Karam', 'georges.karam3@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(17, 'Dr. Dana Saab', 'dana.saab4@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(18, 'Dr. Hassan Rizk', 'hassan.rizk4@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(19, 'Dr. Rania Chidiac', 'rania.chidiac4@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(20, 'Dr. Hassan Khoury', 'hassan.khoury4@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(21, 'Dr. Wael Ghanem', 'wael.ghanem5@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(22, 'Dr. Yara Sfeir', 'yara.sfeir5@ul.edu.lb', 'yara123', 'Professor', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(23, 'Dr. Elie Traboulsi', 'elie.traboulsi5@ul.edu.lb', 'prof123', 'Professor', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(24, 'Georges Haddad', 'student1@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(25, 'Maya Khoury', 'student2@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(26, 'Wael Younes', 'student3@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(27, 'Maya Assaf', 'student4@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(28, 'Sami Rizk', 'student5@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(29, 'Wael Saab', 'student6@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(30, 'Tarek Younes', 'student7@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(31, 'Elie Sleiman', 'student8@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(32, 'Rania Baydoun', 'student9@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(33, 'Tarek Gemayel', 'student10@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(34, 'Sami Fares', 'student11@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(35, 'Elie Sleiman', 'student12@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(36, 'Tarek Traboulsi', 'student13@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(37, 'Yara Rizk', 'student14@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(38, 'Karim Gemayel', 'student15@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(39, 'Elie Assaf', 'student16@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(40, 'Farah Daher', 'student17@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(41, 'Hassan Nassar', 'student18@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(42, 'Sami Sfeir', 'student19@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(43, 'Farah Saab', 'student20@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(44, 'Ali Karam', 'student21@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(45, 'Dana Karam', 'student22@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(46, 'Farah Saab', 'student23@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(47, 'Hassan Chidiac', 'student24@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(48, 'Karim Ghanem', 'student25@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(49, 'Farah Nassar', 'student26@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(50, 'Karim Traboulsi', 'student27@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(51, 'Rami Karam', 'student28@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(52, 'Maya Karam', 'student29@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(53, 'Hassan Saab', 'student30@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(54, 'Lina Sleiman', 'student31@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(55, 'Ali Fares', 'student32@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(56, 'Omar Daher', 'student33@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(57, 'Tarek Baydoun', 'student34@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(58, 'Maya Gemayel', 'student35@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(59, 'Bilal Gemayel', 'student36@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(60, 'Tarek Aoun', 'student37@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(61, 'Nadia Younes', 'student38@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(62, 'Dana Assaf', 'student39@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(63, 'Bilal Gemayel', 'student40@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(64, 'Rami Sleiman', 'student41@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(65, 'Elie Daher', 'student42@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(66, 'Omar Sleiman', 'student43@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(67, 'Ali Haddad', 'student44@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(68, 'Omar Assaf', 'student45@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(69, 'Georges Haddad', 'student46@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(70, 'Dana Sleiman', 'student47@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(71, 'Maya Saab', 'student48@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(72, 'Bilal Haddad', 'student49@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(73, 'Sami Fares', 'student50@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(74, 'Maya Daher', 'student51@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(75, 'Farah Aoun', 'student52@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(76, 'Layla Ghanem', 'student53@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(77, 'Farah Younes', 'student54@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(78, 'Nour Ghanem', 'student55@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(79, 'Bilal Khoury', 'student56@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(80, 'Lina Traboulsi', 'student57@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(81, 'Nadia Chidiac', 'student58@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(82, 'Dana Rizk', 'student59@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(83, 'Dana Saab', 'student60@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(84, 'Nour Khoury', 'student61@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(85, 'Yara Younes', 'student62@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(86, 'Sami Gemayel', 'student63@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(87, 'Tarek Chidiac', 'student64@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(88, 'Carla Mansour', 'student65@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(89, 'Lina Karam', 'student66@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(90, 'Maya Khoury', 'student67@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(91, 'Wael Gemayel', 'student68@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(92, 'Wael Sfeir', 'student69@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(93, 'Farah Daher', 'student70@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(94, 'Nadia Gemayel', 'student71@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(95, 'Omar Nassar', 'student72@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(96, 'Ali Sleiman', 'student73@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(97, 'Rania Daher', 'student74@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(98, 'Maya Younes', 'student75@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(99, 'Ali Hariri', 'student76@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(100, 'Nadia Nassar', 'student77@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(101, 'Reem Sfeir', 'student78@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(102, 'Omar Sleiman', 'student79@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(103, 'Dana Khoury', 'student80@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(104, 'Nadia Aoun', 'student81@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(105, 'Bilal Traboulsi', 'student82@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(106, 'Rami Saab', 'student83@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(107, 'Lina Karam', 'student84@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(108, 'Lina Saab', 'student85@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(109, 'Fadi Nassar', 'student86@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(110, 'Wael Nassar', 'student87@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(111, 'Hassan Nassar', 'student88@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(112, 'Dana Chidiac', 'student89@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(113, 'Lina Haddad', 'student90@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(114, 'Wael Daher', 'student91@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(115, 'Karim Nassar', 'student92@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(116, 'Wael Baydoun', 'student93@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(117, 'Layla Gemayel', 'student94@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(118, 'Carla Nassar', 'student95@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(119, 'Tarek Chidiac', 'student96@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(120, 'Wael Aoun', 'student97@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(121, 'Omar Traboulsi', 'student98@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(122, 'Omar Fares', 'student99@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(123, 'Ali Nassar', 'student100@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(124, 'Tarek Sleiman', 'student101@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(125, 'Georges Haddad', 'student102@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(126, 'Fadi Mansour', 'student103@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(127, 'Wael Fares', 'student104@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(128, 'Fadi Nassar', 'student105@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(129, 'Carla Sfeir', 'student106@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(130, 'Hassan Mansour', 'student107@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(131, 'Maya Traboulsi', 'student108@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(132, 'Carla Baydoun', 'student109@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(133, 'Carla Younes', 'student110@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(134, 'Omar Khoury', 'student111@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(135, 'Karim Saab', 'student112@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(136, 'Tarek Sleiman', 'student113@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(137, 'Yara Gemayel', 'student114@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(138, 'Lina Younes', 'student115@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(139, 'Elie Nassar', 'student116@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(140, 'Dana Fares', 'student117@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(141, 'Omar Baydoun', 'student118@st.ul.edu.lb', 'student123', 'Student', NULL, 'Nabatieh Campus', '2026-07-09 19:49:24'),
(142, 'Sami Mansour', 'student119@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24'),
(143, 'Rania Baydoun', 'student120@st.ul.edu.lb', 'student123', 'Student', NULL, 'Hadath Campus', '2026-07-09 19:49:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_courses_code` (`course_code`),
  ADD KEY `ix_courses_department` (`department_id`);

--
-- Indexes for table `course_enrollments`
--
ALTER TABLE `course_enrollments`
  ADD PRIMARY KEY (`course_id`,`student_id`),
  ADD KEY `ix_ce_student` (`student_id`);

--
-- Indexes for table `course_professors`
--
ALTER TABLE `course_professors`
  ADD PRIMARY KEY (`course_id`,`professor_id`),
  ADD KEY `ix_cp_professor` (`professor_id`);

--
-- Indexes for table `course_requirements`
--
ALTER TABLE `course_requirements`
  ADD PRIMARY KEY (`course_id`,`equipment_id`),
  ADD KEY `ix_cr_equipment` (`equipment_id`);

--
-- Indexes for table `course_sections`
--
ALTER TABLE `course_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_section` (`course_id`,`section_name`,`semester`,`academic_year`),
  ADD KEY `ix_sections_professor` (`professor_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_departments_name` (`name`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_equipment_name` (`name`);

--
-- Indexes for table `registrations`
--
ALTER TABLE `registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_registration` (`student_id`,`section_id`),
  ADD KEY `ix_reg_section` (`section_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rooms_number_building` (`room_number`,`building`),
  ADD KEY `ix_rooms_capacity` (`capacity`),
  ADD KEY `ix_rooms_type` (`room_type`);

--
-- Indexes for table `room_equipment`
--
ALTER TABLE `room_equipment`
  ADD PRIMARY KEY (`room_id`,`equipment_id`),
  ADD KEY `ix_re_equipment` (`equipment_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_sessions_section` (`section_id`),
  ADD KEY `ix_sessions_room_slot` (`room_id`,`day_of_week`,`start_time`,`end_time`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `ix_users_role` (`role`),
  ADD KEY `ix_users_department` (`department_id`),
  ADD KEY `ix_users_campus` (`campus`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `course_sections`
--
ALTER TABLE `course_sections`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `registrations`
--
ALTER TABLE `registrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1813;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=144;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `fk_courses_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `course_enrollments`
--
ALTER TABLE `course_enrollments`
  ADD CONSTRAINT `fk_ce_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ce_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `course_professors`
--
ALTER TABLE `course_professors`
  ADD CONSTRAINT `fk_cp_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cp_professor` FOREIGN KEY (`professor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `course_requirements`
--
ALTER TABLE `course_requirements`
  ADD CONSTRAINT `fk_cr_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cr_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `course_sections`
--
ALTER TABLE `course_sections`
  ADD CONSTRAINT `fk_sections_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sections_professor` FOREIGN KEY (`professor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `registrations`
--
ALTER TABLE `registrations`
  ADD CONSTRAINT `fk_reg_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reg_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `room_equipment`
--
ALTER TABLE `room_equipment`
  ADD CONSTRAINT `fk_re_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_re_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sessions_section` FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
