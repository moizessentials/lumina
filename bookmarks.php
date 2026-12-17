<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
header("Location: " . BASE_URL . "/dashboard.php?tab=bookmarks");
exit;
