<?php

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/data.php';
require_once __DIR__ . '/../functions/template.php';

define('DEFAULT_TEMPLATE_PATH', __DIR__ . '/../template');

$debug_status = data_get_settings_value($connection, 'debug_status');

$site_title = 'AtomCMS 2.0';

$slug = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'home';

$page = data_get_page_by_slug($connection, $slug);

if ($page === null) {
    http_response_code(404);
    $page = [
        'title' => 'Page not found',
        'header' => 'Page not found',
        'body_formatted' => '<p>The page you are looking for does not exist.</p>',
    ];
}
