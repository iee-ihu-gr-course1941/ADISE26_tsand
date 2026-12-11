-- Games + the players sitting in them

CREATE TABLE IF NOT EXISTS `games` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `turn_seat` tinyint unsigned NOT NULL DEFAULT 1, -- seat that plays next
  `version` int unsigned NOT NULL DEFAULT 0, -- +1 on every change
  `started_at` datetime DEFAULT NULL, -- NULL = waiting for players
  `ended_at` datetime DEFAULT NULL, -- NULL = not finished
  `expires_at` datetime DEFAULT NULL, -- NULL = empty room, else inactivity deadline
  PRIMARY KEY (`id`)
) DEFAULT CHARSET=utf8mb4;

-- An empty seat has no row
CREATE TABLE IF NOT EXISTS `game_players` (
  `game_id` int unsigned NOT NULL,
  `seat` tinyint unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `pawn_row` tinyint unsigned NOT NULL,
  `pawn_col` tinyint unsigned NOT NULL,
  `walls_left` tinyint unsigned NOT NULL,
  PRIMARY KEY (`game_id`, `seat`),
  UNIQUE KEY `game_user` (`game_id`, `user_id`),
  CONSTRAINT `game_players_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_players_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) DEFAULT CHARSET=utf8mb4;
