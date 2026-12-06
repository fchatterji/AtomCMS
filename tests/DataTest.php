<?php

declare(strict_types=1);

namespace AtomCms\Tests;

use PDOException;

final class DataTest extends DatabaseTestCase
{
    public function testReadsSettingsValue(): void
    {
        $this->assertSame('inactive', data_get_settings_value($this->db, 'debug_status'));
        $this->assertNull(data_get_settings_value($this->db, 'missing'));
    }

    public function testGetsPageBySlugWithFormattedBody(): void
    {
        $page = data_get_page_by_slug($this->db, 'home');

        $this->assertNotNull($page);
        $this->assertSame('Welcome to AtomCMS', $page['header']);
        $this->assertStringStartsWith('<p>This page is stored', $page['body_formatted']);

        $contact = data_get_page_by_slug($this->db, 'contact');
        $this->assertNotNull($contact);
        $this->assertSame(
            '<p>Plain-text bodies are wrapped in a paragraph automatically.</p>',
            $contact['body_formatted']
        );
    }

    public function testSlugIsNotInterpretedAsSql(): void
    {
        $this->assertNull(data_get_page_by_slug($this->db, "' OR '1'='1"));
        $this->assertNull(data_get_page_by_slug($this->db, "home' -- "));
    }

    public function testGetsPageById(): void
    {
        $this->assertSame('about', data_get_page_by_id($this->db, 2)['slug'] ?? null);
        $this->assertNull(data_get_page_by_id($this->db, 999));
    }

    public function testListsPagesByIdOrTitle(): void
    {
        $this->assertSame(['Home', 'About', 'Contact'], array_column(data_list_pages($this->db), 'title'));
        $this->assertSame(['About', 'Contact', 'Home'], array_column(data_list_pages($this->db, 'title'), 'title'));
        $this->assertSame(
            ['Home', 'About', 'Contact'],
            array_column(data_list_pages($this->db, 'title; DROP TABLE pages'), 'title')
        );
    }

    public function testInsertsAndUpdatesPage(): void
    {
        $fields = [
            'title' => 'News',
            'slug' => 'news',
            'user_id' => 1,
            'label' => 'News',
            'header' => "It's <new>",
            'body' => '<p>Fresh</p>',
        ];

        $id = data_save_page($this->db, $fields, null);
        $this->assertSame(4, $id);
        $this->assertSame("It's <new>", data_get_page_by_slug($this->db, 'news')['header'] ?? null);

        $this->assertSame($id, data_save_page($this->db, ['title' => 'Latest news'] + $fields, $id));
        $this->assertSame('Latest news', data_get_page_by_id($this->db, $id)['title'] ?? null);
        $this->assertCount(4, data_list_pages($this->db));
    }

    public function testDuplicateSlugIsRejected(): void
    {
        $this->expectException(PDOException::class);

        data_save_page(
            $this->db,
            ['title' => 'Copy', 'slug' => 'home', 'user_id' => 0, 'label' => '', 'header' => '', 'body' => ''],
            null
        );
    }

    public function testGetsUserByEmailWithFullName(): void
    {
        $user = data_get_user_by_email($this->db, 'ada@example.com');

        $this->assertNotNull($user);
        $this->assertSame('Ada Lovelace', $user['full_name']);
        $this->assertTrue(auth_verify_password('secret', $user['password']));
        $this->assertNull(data_get_user_by_email($this->db, "' OR 1=1 --"));
    }

    public function testListsUsersByFirstName(): void
    {
        $this->assertSame(['Ada Lovelace', 'Zed Last'], array_column(data_list_users($this->db), 'full_name'));
    }

    public function testUpdatesUserPassword(): void
    {
        $user = data_get_user_by_email($this->db, 'zed@example.com');
        $this->assertNotNull($user);

        data_update_user_password($this->db, (int) $user['id'], password_hash('new password', PASSWORD_DEFAULT));

        $updated = data_get_user_by_email($this->db, 'zed@example.com');
        $this->assertTrue(auth_verify_password('new password', $updated['password'] ?? ''));
    }
}
