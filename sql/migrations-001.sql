-- Initial schema: users + login sessions

CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL, -- display name, starts as school cn, user can change it
  `school_id` varchar(64) DEFAULT NULL, -- `id` from school /profile, NULL for password users
  `login` varchar(64) DEFAULT NULL, -- unique login name for password users, NULL for school users
  `password_hash` varchar(255) DEFAULT NULL, -- password_hash(), NULL for school users
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_id` (`school_id`),
  UNIQUE KEY `login` (`login`)
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sessions` (
  `token` char(32) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`token`),
  CONSTRAINT `sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) DEFAULT CHARSET=utf8mb4;
