<?php

declare(strict_types=1);

namespace AtomCms\Tests;

final class TemplateTest extends DatabaseTestCase
{
    public function testNavigationListsPagesAndMarksCurrentOne(): void
    {
        $html = nav_main($this->db, 'about');

        $this->assertSame(3, substr_count($html, '<li'));
        $this->assertStringContainsString('<li><a href="?page=home">Home</a></li>', $html);
        $this->assertStringContainsString('<li class="active"><a href="?page=about">About</a></li>', $html);
    }

    public function testNavigationEscapesLabelsAndSlugs(): void
    {
        data_save_page(
            $this->db,
            [
                'title' => 'x',
                'slug' => 'a b"&c',
                'user_id' => 0,
                'label' => '<script>alert(1)</script>',
                'header' => '',
                'body' => '',
            ],
            null
        );

        $html = nav_main($this->db, 'home');

        $this->assertStringContainsString(
            '<a href="?page=a%20b%22%26c">&lt;script&gt;alert(1)&lt;/script&gt;</a>',
            $html
        );
        $this->assertStringNotContainsString('<script>', $html);
    }
}
