-- Who won. NULL = not finished.

ALTER TABLE `games`
  ADD COLUMN `winner` int unsigned DEFAULT NULL,
  ADD CONSTRAINT `games_winner` FOREIGN KEY (`winner`) REFERENCES `users` (`id`);
