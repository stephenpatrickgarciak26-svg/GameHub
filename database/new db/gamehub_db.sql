-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 10, 2025 at 07:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gamehub_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf32 COLLATE=utf32_general_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `user_id`, `post_id`, `content`, `created_at`) VALUES
(1, 4, 7, 'asdasda', '2025-08-31 10:28:19'),
(2, 4, 8, 'asdas', '2025-08-31 10:36:15'),
(3, 5, 8, 'amazing', '2025-08-31 10:45:51'),
(25, 8, 8, 'dasdas', '2025-10-11 00:28:42'),
(30, 8, 26, 'asasas', '2025-10-11 01:11:32');

-- --------------------------------------------------------

--
-- Table structure for table `follows`
--

CREATE TABLE `follows` (
  `id` int(11) NOT NULL,
  `follower_id` int(11) NOT NULL,
  `followed_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `likes`
--

CREATE TABLE `likes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf32 COLLATE=utf32_general_ci;

--
-- Dumping data for table `likes`
--

INSERT INTO `likes` (`id`, `user_id`, `post_id`, `created_at`) VALUES
(4, 4, 7, '2025-08-31 10:28:21'),
(7, 5, 8, '2025-08-31 10:45:43'),
(8, 4, 8, '2025-08-31 10:46:22'),
(42, 8, 26, '2025-10-11 01:43:40'),
(43, 8, 28, '2025-10-11 01:43:42');

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(191) NOT NULL,
  `login_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `user_id`, `username`, `login_at`) VALUES
(1, 4, 'Katsu', '2025-08-31 15:05:00'),
(2, 4, 'Katsu', '2025-08-31 15:08:51'),
(3, 4, 'Katsu', '2025-08-31 15:22:30'),
(4, 4, 'Katsu', '2025-08-31 16:00:23'),
(5, 4, 'Katsu', '2025-09-06 13:18:37');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `payload`, `is_read`, `created_at`) VALUES
(1, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:21'),
(2, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:22'),
(3, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:25'),
(4, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:25'),
(5, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:40'),
(6, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 22:29:46'),
(7, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 23:20:05'),
(8, 4, 8, 'like', '{\"post_id\":8}', 0, '2025-10-10 23:20:07'),
(9, 4, 8, 'like', '{\"post_id\":8}', 0, '2025-10-10 23:28:03'),
(10, 4, 8, 'like', '{\"post_id\":8}', 0, '2025-10-10 23:34:11'),
(11, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 23:37:29'),
(12, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-10 23:47:18'),
(13, 4, 8, 'like', '{\"post_id\":8}', 0, '2025-10-11 00:28:36'),
(14, 4, 8, 'share', '{\"post_id\":8}', 0, '2025-10-11 00:28:37');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(50) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `media` text DEFAULT NULL,
  `media_type` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf32 COLLATE=utf32_general_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`id`, `user_id`, `title`, `category`, `content`, `created_at`, `media`, `media_type`) VALUES
(6, 4, 'League of Legends', 'MOBA', 'The T1 2024 World championship skin is finally out', '2025-08-31 01:58:13', NULL, NULL),
(7, 4, 'Valorant', 'FPS', 'Sneek peek of the new agent', '2025-08-31 01:59:18', NULL, NULL),
(8, 4, 'JUst random', 'MMORPG', 'asdas', '2025-08-31 02:31:03', 'uploads/m_68b3b3e75665e.png', 'image'),
(26, 8, 'dada', 'FPS', 'addsdad', '2025-10-10 16:45:04', NULL, NULL),
(28, 8, 'qwerty', 'FPS', 'sd', '2025-10-10 17:29:18', NULL, NULL),
(29, 8, 'SDASDASDASD', 'Battle Royale', 'ASDSD', '2025-10-10 17:49:09', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `post_tags`
--

CREATE TABLE `post_tags` (
  `post_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shares`
--

CREATE TABLE `shares` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `post_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf32 COLLATE=utf32_general_ci;

--
-- Dumping data for table `shares`
--

INSERT INTO `shares` (`id`, `user_id`, `post_id`, `created_at`) VALUES
(1, 4, 7, '2025-08-31 10:28:13'),
(2, 4, 7, '2025-08-31 10:28:14'),
(3, 4, 7, '2025-08-31 10:28:15'),
(4, 8, 8, '2025-10-10 20:46:27'),
(5, 8, 8, '2025-10-10 20:46:27'),
(6, 8, 8, '2025-10-10 22:29:21'),
(7, 8, 8, '2025-10-10 22:29:22'),
(8, 8, 8, '2025-10-10 22:29:25'),
(9, 8, 8, '2025-10-10 22:29:25'),
(10, 8, 8, '2025-10-10 22:29:40'),
(11, 8, 8, '2025-10-10 22:29:46'),
(12, 8, 10, '2025-10-10 22:29:50'),
(14, 8, 8, '2025-10-10 23:20:05'),
(65, 8, 8, '2025-10-10 23:37:29'),
(66, 8, 8, '2025-10-10 23:47:18'),
(68, 8, 8, '2025-10-11 00:28:37'),
(70, 8, 28, '2025-10-11 01:40:43');

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` int(11) NOT NULL,
  `tag` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `bio` text DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` varchar(32) DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf32 COLLATE=utf32_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `bio`, `profile_picture`, `email`, `password`, `avatar`, `created_at`, `role`) VALUES
(4, 'Katsu', NULL, NULL, 'arron2418@gmail.com', '$2y$10$y/tqaEyxeTdYwri2HsVcI.9fXxdwOzHJlRjc89EYkq8eLW2WxLKYS', NULL, '2025-08-31 01:56:15', 'user'),
(5, 'Pikachu', NULL, NULL, 'ron242577@gmail.com', '$2y$10$esdhugX/ceNUBHvyj5/NlejNnhYoNN1LSRBEMCUWDQJZgG85cUp7S', NULL, '2025-08-31 02:45:28', 'user'),
(7, 'Pika', NULL, NULL, 'secret@gmail.com', '12345678', NULL, '2025-09-06 11:16:50', 'user'),
(8, 'maki', 'malaki teethteeth ko', 'uploads/profile_pictures/profile_8.jpg', 'maki@gmail.com', '$2y$10$lza6tDLs7WehsL4IhvxYfenpZe3ScgLTV0gHHmqOiH/Biznse/kgm', NULL, '2025-10-10 12:43:21', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `follows`
--
ALTER TABLE `follows`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_follow` (`follower_id`,`followed_id`),
  ADD KEY `followed_id` (`followed_id`);

--
-- Indexes for table `likes`
--
ALTER TABLE `likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_like` (`user_id`,`post_id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `post_tags`
--
ALTER TABLE `post_tags`
  ADD PRIMARY KEY (`post_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Indexes for table `shares`
--
ALTER TABLE `shares`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tag` (`tag`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `follows`
--
ALTER TABLE `follows`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `likes`
--
ALTER TABLE `likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `shares`
--
ALTER TABLE `shares`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `follows`
--
ALTER TABLE `follows`
  ADD CONSTRAINT `follows_ibfk_1` FOREIGN KEY (`follower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `follows_ibfk_2` FOREIGN KEY (`followed_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_tags`
--
ALTER TABLE `post_tags`
  ADD CONSTRAINT `post_tags_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
