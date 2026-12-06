<?php

require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../functions/helpers.php';
require_once __DIR__ . '/../../functions/data.php';

define('DEFAULT_TEMPLATE_PATH', __DIR__ . '/../template');

// User setup: the session may point at a user that no longer exists
$user = data_get_user_by_email($connection, (string) $_SESSION['email']);
if ($user === null) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Save the page editor form
require __DIR__ . '/query.php';

// Site setup
$debug_status = data_get_settings_value($connection, 'debug_status');

$site_title = 'AtomCMS 2.0';

$page = data_get_page_by_id($connection, (int) ($_GET['page'] ?? 1));

// Page opened in the editor
$opened_page = null;
$opened_page_id = (int) ($_GET['id'] ?? 0);
if ($opened_page_id > 0) {
    $opened_page = data_get_page_by_id($connection, $opened_page_id);
}
