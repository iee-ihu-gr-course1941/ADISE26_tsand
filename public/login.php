<?php

require_once __DIR__ . '/../lib/utils/dbconnect.php';
require_once __DIR__ . '/../lib/controllers/auth.controller.php';

handle_school_login_controller($_SERVER['REQUEST_METHOD'], $_GET);
