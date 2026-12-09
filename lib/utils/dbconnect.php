<?php

require_once __DIR__ . '/../../private/db_upass.php';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, null, $DB_SOCKET);
