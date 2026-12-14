-- Walls placed on a board. No rows = fresh board.

CREATE TABLE IF NOT EXISTS `game_walls` (
  `game_id` int unsigned NOT NULL,
  `row` tinyint unsigned NOT NULL, -- 0-7, wall centre (corner between 4 squares)
  `col` tinyint unsigned NOT NULL, -- 0-7
  `orientation` enum('h','v') NOT NULL, -- h = horizontal, v = vertical
  `user_id` int unsigned NOT NULL,
  PRIMARY KEY (`game_id`, `row`, `col`),
  CONSTRAINT `game_walls_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_walls_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) DEFAULT CHARSET=utf8mb4;
