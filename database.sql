SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `matches`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `teams`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `teams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `teams` (`id`, `name`, `logo_path`) VALUES
(1, 'Team A', NULL),
(2, 'Team B', NULL),
(3, 'Team C', NULL),
(4, 'Team D', NULL),
(5, 'Real Madrid', 'uploads/1794113285_reallogo.jpg');

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('member','admin') DEFAULT 'member',
  `favourite_team_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `favourite_team_id` (`favourite_team_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`favourite_team_id`) REFERENCES `teams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `favourite_team_id`) VALUES
(1, 'adminfiras', 'admin@test.com', '$2y$10$XtpiY/8xwvMdvXXFMtTGSeTmfOwSjMrz5pibz16uWiCCSvMd5csbS', 'admin', 5),
(3, 'member1', 'member1@example.com', '$2y$10$RJX4.osqzB1lQ1iinMX3eug9O4RF/KgnhgPmMO9dGgZbDzjNqEIMy', 'member', 1);

CREATE TABLE `matches` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `home_team_id` int(11) NOT NULL,
  `away_team_id` int(11) NOT NULL,
  `home_score` int(11) DEFAULT NULL,
  `away_score` int(11) DEFAULT NULL,
  `match_date` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `home_team_id` (`home_team_id`),
  KEY `away_team_id` (`away_team_id`),
  CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`home_team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`away_team_id`) REFERENCES `teams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `matches` (`id`, `home_team_id`, `away_team_id`, `home_score`, `away_score`, `match_date`) VALUES
(1, 1, 2, 2, 1, '2026-10-01 15:00:00'),
(2, 3, 4, 1, 1, '2026-10-02 18:00:00'),
(3, 1, 3, 3, 0, '2026-10-08 15:00:00'),
(4, 5, 1, 3, 0, '2026-11-02 08:00:00'),
(5, 3, 4, 2, 1, '2026-11-01 08:00:00'),
(6, 5, 2, 3, 0, '2026-02-22 09:00:00'),
(7, 5, 4, 1, 0, '2026-11-01 14:11:00'),
(8, 1, 5, NULL, NULL, '2026-12-20 19:00:00'),
(9, 2, 4, NULL, NULL, '2026-12-22 20:30:00');
