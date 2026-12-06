<?php

declare(strict_types=1);

/**
 * Escape a value for HTML text or a quoted attribute.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Add the derived body fields used by the templates.
 *
 * Bodies written with the editor are HTML and are shown as-is (only signed-in
 * admins can write them). Plain-text bodies are escaped and wrapped in a paragraph.
 *
 * @param array<string, mixed> $page
 * @return array<string, mixed>
 */
function page_prepare(array $page): array
{
    $body = (string) ($page['body'] ?? '');

    $page['body_no_html'] = strip_tags($body);

    if ($body === $page['body_no_html']) {
        $page['body_formatted'] = '<p>' . htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</p>';
    } else {
        $page['body_formatted'] = $body;
    }

    return $page;
}

/**
 * Plain-text preview of a page body for the admin page list.
 */
function page_excerpt(?string $body, int $length = 140): string
{
    $text = trim(strip_tags((string) $body));

    if (preg_match('/^.{0,' . $length . '}/su', $text, $match) === 1) {
        return $match[0];
    }

    return substr($text, 0, $length);
}

/**
 * Normalise the page editor form fields.
 *
 * @param array<string, mixed> $input
 * @return array{title: string, slug: string, user_id: int, label: string, header: string, body: string}
 */
function page_fields_from_input(array $input): array
{
    $text = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

    return [
        'title' => $text('title'),
        'slug' => $text('slug'),
        'user_id' => max(0, (int) ($input['user_id'] ?? 0)),
        'label' => $text('label'),
        'header' => $text('header'),
        'body' => $text('body'),
    ];
}

/**
 * @param array<string, mixed> $user
 */
function user_full_name(array $user): string
{
    return trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
}

/**
 * Check a password against a stored hash.
 *
 * Accepts password_hash() hashes and, for databases created by the original
 * version of AtomCMS, unsalted SHA1 hex digests (rehash those after login).
 */
function auth_verify_password(string $password, string $hash): bool
{
    if ($hash === '') {
        return false;
    }

    if (preg_match('/^[0-9a-f]{40}$/i', $hash) === 1) {
        return hash_equals(strtolower($hash), sha1($password));
    }

    return password_verify($password, $hash);
}

/**
 * Return the CSRF token stored in the session, creating it on first use.
 *
 * @param array<string, mixed> $session
 */
function csrf_token(array &$session): string
{
    if (!isset($session['csrf_token']) || !is_string($session['csrf_token'])) {
        $session['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $session['csrf_token'];
}

/**
 * @param array<string, mixed> $session
 */
function csrf_is_valid(array $session, mixed $token): bool
{
    return isset($session['csrf_token'])
        && is_string($session['csrf_token'])
        && is_string($token)
        && hash_equals($session['csrf_token'], $token);
}
