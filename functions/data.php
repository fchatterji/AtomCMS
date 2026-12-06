<?php

declare(strict_types=1);

/*
 * Database access for the site and the admin. Every query uses prepared
 * statements; never build SQL from request data.
 */

function data_get_settings_value(PDO $db, string $settings_id): ?string
{
    $statement = $db->prepare('SELECT value FROM settings WHERE id = ?');
    $statement->execute([$settings_id]);
    $value = $statement->fetchColumn();

    return $value === false ? null : (string) $value;
}

/**
 * @return array<string, mixed>|null
 */
function data_get_page_by_slug(PDO $db, string $slug): ?array
{
    $statement = $db->prepare('SELECT * FROM pages WHERE slug = ?');
    $statement->execute([$slug]);
    $page = $statement->fetch();

    return $page === false ? null : page_prepare($page);
}

/**
 * @return array<string, mixed>|null
 */
function data_get_page_by_id(PDO $db, int $page_id): ?array
{
    $statement = $db->prepare('SELECT * FROM pages WHERE id = ?');
    $statement->execute([$page_id]);
    $page = $statement->fetch();

    return $page === false ? null : page_prepare($page);
}

/**
 * @return list<array<string, mixed>>
 */
function data_list_pages(PDO $db, string $order_by = 'id'): array
{
    $column = $order_by === 'title' ? 'title' : 'id';

    return $db->query('SELECT * FROM pages ORDER BY ' . $column . ' ASC')->fetchAll();
}

/**
 * Insert a page (when $page_id is null) or update an existing one.
 *
 * @param array{title: string, slug: string, user_id: int, label: string, header: string, body: string} $fields
 * @return int the page id
 */
function data_save_page(PDO $db, array $fields, ?int $page_id): int
{
    $values = [
        $fields['title'],
        $fields['slug'],
        $fields['user_id'],
        $fields['label'],
        $fields['header'],
        $fields['body'],
    ];

    if ($page_id === null) {
        $statement = $db->prepare(
            'INSERT INTO pages (title, slug, user_id, label, header, body) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute($values);

        return (int) $db->lastInsertId();
    }

    $statement = $db->prepare(
        'UPDATE pages SET title = ?, slug = ?, user_id = ?, label = ?, header = ?, body = ? WHERE id = ?'
    );
    $statement->execute([...$values, $page_id]);

    return $page_id;
}

/**
 * @return array<string, mixed>|null
 */
function data_get_user_by_email(PDO $db, string $email): ?array
{
    $statement = $db->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();

    if ($user === false) {
        return null;
    }

    $user['full_name'] = user_full_name($user);

    return $user;
}

/**
 * @return list<array<string, mixed>>
 */
function data_list_users(PDO $db): array
{
    $users = $db->query('SELECT * FROM users ORDER BY first_name ASC')->fetchAll();

    foreach ($users as &$user) {
        $user['full_name'] = user_full_name($user);
    }
    unset($user);

    return $users;
}

function data_update_user_password(PDO $db, int $user_id, string $password_hash): void
{
    $statement = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
    $statement->execute([$password_hash, $user_id]);
}
