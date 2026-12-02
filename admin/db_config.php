<?php
// Old admin/db_config.php now delegates to central config/db_connect.php
// Keep this file to avoid breaking includes that reference it.
require_once __DIR__ . '/../config/db_connect.php';
?>