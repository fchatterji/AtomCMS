<?php

declare(strict_types=1);

namespace AtomCms\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapesHtmlAndQuotes(): void
    {
        $this->assertSame('&lt;a href=&quot;x&quot;&gt;it&#039;s&lt;/a&gt;', e('<a href="x">it\'s</a>'));
        $this->assertSame('', e(null));
        $this->assertSame('42', e(42));
    }

    public function testEscapeReplacesInvalidUtf8InsteadOfReturningEmpty(): void
    {
        $this->assertSame("ab\u{FFFD}", e("ab\xC3"));
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function bodies(): array
    {
        return [
            'html is kept' => ['<p>Hello <b>world</b></p>', '<p>Hello <b>world</b></p>'],
            'plain text is wrapped' => ['Hello world', '<p>Hello world</p>'],
            'plain text is escaped' => ['Fish & "chips"', '<p>Fish &amp; &quot;chips&quot;</p>'],
            'existing entities are not double encoded' => ['Tom &amp; Jerry', '<p>Tom &amp; Jerry</p>'],
            'missing body' => [null, '<p></p>'],
        ];
    }

    #[DataProvider('bodies')]
    public function testPreparesFormattedBody(?string $body, string $expected): void
    {
        $page = page_prepare(['title' => 'T', 'body' => $body]);

        $this->assertSame($expected, $page['body_formatted']);
        $this->assertSame('T', $page['title']);
    }

    public function testBodyWithoutHtml(): void
    {
        $this->assertSame('Hello world', page_prepare(['body' => '<p>Hello <i>world</i></p>'])['body_no_html']);
    }

    public function testExcerptStripsTagsAndLimitsLength(): void
    {
        $this->assertSame('Hello world', page_excerpt('<p>Hello <b>world</b></p>'));
        $this->assertSame(str_repeat('a', 140), page_excerpt(str_repeat('a', 300)));
        $this->assertSame('abc', page_excerpt('abcdef', 3));
        $this->assertSame('', page_excerpt(null));
    }

    public function testExcerptDoesNotCutMultibyteCharacters(): void
    {
        $excerpt = page_excerpt(str_repeat('é', 200));

        $this->assertSame(str_repeat('é', 140), $excerpt);
        $this->assertTrue(mb_check_encoding($excerpt, 'UTF-8'));
    }

    public function testPageFieldsFromInput(): void
    {
        $fields = page_fields_from_input([
            'title' => '  About  ',
            'slug' => 'about',
            'user_id' => '3',
            'label' => ['not', 'a', 'string'],
            'body' => '<p>Body</p>',
            'unexpected' => 'ignored',
        ]);

        $this->assertSame(
            [
                'title' => 'About',
                'slug' => 'about',
                'user_id' => 3,
                'label' => '',
                'header' => '',
                'body' => '<p>Body</p>',
            ],
            $fields
        );
    }

    public function testNegativeUserIdBecomesNoUser(): void
    {
        $this->assertSame(0, page_fields_from_input(['user_id' => '-5'])['user_id']);
    }

    public function testUserFullName(): void
    {
        $this->assertSame('Ada Lovelace', user_full_name(['first_name' => 'Ada', 'last_name' => 'Lovelace']));
        $this->assertSame('Ada', user_full_name(['first_name' => 'Ada', 'last_name' => '']));
    }

    public function testVerifiesPasswordHash(): void
    {
        $hash = password_hash('correct horse', PASSWORD_DEFAULT);

        $this->assertTrue(auth_verify_password('correct horse', $hash));
        $this->assertFalse(auth_verify_password('wrong', $hash));
        $this->assertFalse(auth_verify_password('', ''));
    }

    public function testVerifiesLegacySha1HashFromOriginalSchema(): void
    {
        $this->assertTrue(auth_verify_password('secret', sha1('secret')));
        $this->assertTrue(auth_verify_password('secret', strtoupper(sha1('secret'))));
        $this->assertFalse(auth_verify_password('Secret', sha1('secret')));
        $this->assertTrue(password_needs_rehash(sha1('secret'), PASSWORD_DEFAULT));
    }

    public function testCsrfTokenIsCreatedOnceAndValidated(): void
    {
        $session = [];
        $token = csrf_token($session);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, csrf_token($session));
        $this->assertTrue(csrf_is_valid($session, $token));
        $this->assertFalse(csrf_is_valid($session, 'forged'));
        $this->assertFalse(csrf_is_valid($session, null));
        $this->assertFalse(csrf_is_valid($session, [$token]));
        $this->assertFalse(csrf_is_valid([], $token));
    }
}
