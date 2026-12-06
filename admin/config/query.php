<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page_id = (int) ($_POST['id'] ?? 0);
    $action = $page_id > 0 ? 'updated' : 'added';

    if (!csrf_is_valid($_SESSION, $_POST['csrf_token'] ?? null)) {
        $message = '<p>Page could not be ' . $action . ': the form expired, please submit it again.</p>';
    } else {
        try {
            data_save_page($connection, page_fields_from_input($_POST), $page_id > 0 ? $page_id : null);
            $message = '<p>Page was ' . $action . '!</p>';
        } catch (PDOException $exception) {
            error_log('AtomCMS: could not save page: ' . $exception->getMessage());
            $message = '<p>Page could not be ' . $action . '. Is the slug already used by another page?</p>';
        }
    }
}
