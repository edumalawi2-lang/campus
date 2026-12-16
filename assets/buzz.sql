-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 12:00 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `buzz`
--

-- --------------------------------------------------------

--
-- Table structure for table `articles`
--

CREATE TABLE `articles` (
  `id` char(32) NOT NULL,
  `author_id` char(16) NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(190) NOT NULL,
  `title` varchar(180) NOT NULL,
  `excerpt` varchar(500) NOT NULL,
  `body` mediumtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','review','approved','published') NOT NULL DEFAULT 'draft',
  `review_note` varchar(1000) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `published_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_pages`
--

CREATE TABLE `custom_pages` (
  `id` char(32) NOT NULL,
  `title` varchar(160) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `body` mediumtext NOT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `created_by` char(16) DEFAULT NULL,
  `updated_by` char(16) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `published_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `news_categories`
--

CREATE TABLE `news_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_categories`
--

INSERT INTO `news_categories` (`id`, `slug`, `name`, `description`) VALUES
(1, 'campus', 'Campus', 'Ideas, questions and conversations from around Mzuzu University.'),
(2, 'student-life', 'Student Life', 'Perspectives on learning, community and everyday campus life.'),
(3, 'voices', 'Voices', 'Opinion, reflection and ideas from the campus community.');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` char(16) NOT NULL,
  `name` varchar(80) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','reporter','writer','editor','publisher') NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `profile_bio` varchar(300) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `profile_image`, `profile_bio`, `created_at`) VALUES
('6c3031275f9ba147', 'God Tech', 'godtech@gmail.com', '$2y$12$jowaJVXLgnb4IgQfsXDJcem3QkMyl1nYSKGCwQXSEe57E31nDnHuG', 'admin', NULL, '', '2026-11-21 19:36:27'),
('f6ed84e524522bc6', 'godwin kumwenda', 'dairegodwin@gmail.com', '$2y$12$iEudrWI7/HWF2mQ8J2nrbek1YqbBhRKtBPDEYB3Um32GZa1PVT3lW', 'publisher', 'f6ed84e524522bc6-ba80e917b24a6fe734828eb5e7ed4bbd.jpg', '', '2026-12-05 10:18:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `articles_slug_unique` (`slug`),
  ADD KEY `articles_status_published_at_index` (`status`,`published_at`),
  ADD KEY `articles_author_updated_index` (`author_id`,`updated_at`),
  ADD KEY `articles_category_fk` (`category_id`);

--
-- Indexes for table `custom_pages`
--
ALTER TABLE `custom_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `custom_pages_slug_unique` (`slug`),
  ADD KEY `custom_pages_status_updated_at_index` (`status`,`updated_at`),
  ADD KEY `custom_pages_created_by_fk` (`created_by`),
  ADD KEY `custom_pages_updated_by_fk` (`updated_by`);

--
-- Indexes for table `news_categories`
--
ALTER TABLE `news_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `news_categories_slug_unique` (`slug`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `news_categories`
--
ALTER TABLE `news_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=633;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_author_fk` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `articles_category_fk` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`);

--
-- Constraints for table `custom_pages`
--
ALTER TABLE `custom_pages`
  ADD CONSTRAINT `custom_pages_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `custom_pages_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
