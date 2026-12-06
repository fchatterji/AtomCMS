<?php

declare(strict_types=1);

/**
 * Main navigation links, one <li> per page, with the current page marked active.
 */
function nav_main(PDO $db, string $current_slug): string
{
    $html = '';

    foreach (data_list_pages($db) as $nav) {
        $active = $current_slug === (string) $nav['slug'] ? ' class="active"' : '';
        $html .= '<li' . $active . '><a href="?page=' . e(rawurlencode((string) $nav['slug'])) . '">'
            . e($nav['label']) . '</a></li>' . "\n";
    }

    return $html;
}
