<?php

declare(strict_types=1);

namespace JDZ\Template\Tests;

use JDZ\Template\Extension\NoFollowLinksRendererExtension;
use JDZ\Template\Extension\RendererExtension;
use PHPUnit\Framework\TestCase;

class NoFollowLinksRendererExtensionTest extends TestCase
{
    private NoFollowLinksRendererExtension $ext;

    protected function setUp(): void
    {
        $this->ext = new NoFollowLinksRendererExtension();
    }

    public function testAddsNoFollowToMailtoLinks(): void
    {
        $html = '<a href="mailto:test@example.com">Email us</a>';
        $result = $this->ext->render($html);

        $this->assertStringContainsString('rel="nofollow"', $result);
        $this->assertStringContainsString('target="_blank"', $result);
        $this->assertStringContainsString('Email us', $result);
    }

    public function testAddsNoFollowToTelLinks(): void
    {
        $html = '<a href="tel:+1234567890">Call us</a>';
        $result = $this->ext->render($html);

        $this->assertStringContainsString('rel="nofollow"', $result);
        $this->assertStringContainsString('target="_blank"', $result);
    }

    public function testDoesNotAddNoFollowToRegularLinks(): void
    {
        $html = '<a href="https://example.com">Visit</a>';
        $result = $this->ext->render($html);

        $this->assertStringNotContainsString('rel="nofollow"', $result);
    }

    public function testPreservesExistingAttributes(): void
    {
        $html = '<a href="mailto:test@example.com" class="link primary">Email</a>';
        $result = $this->ext->render($html);

        $this->assertStringContainsString('class="link primary"', $result);
        $this->assertStringContainsString('rel="nofollow"', $result);
    }

    /** 1.1.0: an anchor without href is left as written (it used to get href="#") */
    public function testHandlesLinkWithoutHref(): void
    {
        $html = '<a class="btn">Button</a>';
        $result = $this->ext->render($html);

        $this->assertSame($html, $result);
    }

    public function testHandlesMultipleLinks(): void
    {
        $html = '<a href="mailto:a@b.com">A</a> <a href="https://example.com">B</a> <a href="tel:123">C</a>';
        $result = $this->ext->render($html);

        // Count nofollow occurrences — should be 2 (mailto + tel)
        $this->assertSame(2, substr_count($result, 'rel="nofollow"'));
    }

    public function testHandlesEmptyBody(): void
    {
        $result = $this->ext->render('');
        $this->assertSame('', $result);
    }

    public function testHandlesBodyWithoutLinks(): void
    {
        $html = '<p>No links here</p>';
        $result = $this->ext->render($html);

        $this->assertSame($html, $result);
    }

    /** 1.1.0: anchors other than mailto: / tel: are byte-identical, whatever their quoting */
    public function testOtherLinksAreLeftByteIdentical(): void
    {
        $html = "<a href='/x' download data-id=5>A</a> <a  href=\"https://example.com\"   class=\"x\">B</a> <A HREF='/y'>C</A>";

        $this->assertSame($html, $this->ext->render($html));
    }

    /** pinned 1.0.4 output for a double-quoted mailto: link */
    public function testDoubleQuotedMailtoOutputIsUnchanged(): void
    {
        $this->assertSame(
            '<a href="mailto:a@b.c" class="x" target="_blank" rel="nofollow">A</a>',
            $this->ext->render('<a href="mailto:a@b.c" class="x">A</a>'),
        );
    }

    /** pinned 1.0.4 output: an existing target is replaced in place */
    public function testExistingTargetIsReplacedInPlace(): void
    {
        $this->assertSame(
            '<a target="_blank" href="tel:123" rel="nofollow">C</a>',
            $this->ext->render('<a target="_self" href="tel:123">C</a>'),
        );
    }

    /** 1.1.0: single-quoted, unquoted and boolean attributes of a mailto: link are kept */
    public function testMailtoLinkKeepsEveryAttributeForm(): void
    {
        $this->assertSame(
            '<a href="mailto:a@b.c" download data-id="5" title="say &quot;hi&quot;" target="_blank" rel="nofollow">A</a>',
            $this->ext->render("<a href='mailto:a@b.c' download data-id=5 title='say \"hi\"'>A</a>"),
        );
    }

    /** 1.1.0: the scheme is matched without case, the href without surrounding spaces */
    public function testSchemeIsCaseInsensitive(): void
    {
        $result = $this->ext->render('<a href=" MAILTO:a@b.c ">A</a>');

        $this->assertStringContainsString('rel="nofollow"', $result);
        $this->assertStringContainsString('href=" MAILTO:a@b.c "', $result);
    }

    /** 1.1.0: a link whose text spans lines is handled too */
    public function testMultilineLinkText(): void
    {
        $this->assertSame(
            "<a href=\"tel:123\" target=\"_blank\" rel=\"nofollow\">Call\nus</a>",
            $this->ext->render("<a href=\"tel:123\">Call\nus</a>"),
        );
    }

    /** 1.1.0: a link text of "0" is kept (it used to be emptied) */
    public function testZeroLinkTextIsKept(): void
    {
        $this->assertSame(
            '<a href="tel:0" target="_blank" rel="nofollow">0</a>',
            $this->ext->render('<a href="tel:0">0</a>'),
        );
    }

    /** 1.1.0: a PCRE failure returns the body unchanged instead of a TypeError */
    public function testPcreFailureReturnsTheBody(): void
    {
        $body = '<p>' . str_repeat('<a href="tel:1">x</a> ', 200) . '</p>';
        $limit = ini_get('pcre.backtrack_limit');
        $jit = ini_get('pcre.jit');
        ini_set('pcre.backtrack_limit', '1');
        ini_set('pcre.jit', '0');
        try {
            $result = $this->ext->render($body);
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
            ini_set('pcre.jit', (string) $jit);
        }

        $this->assertSame($body, $result);
    }

    /** 1.1.0: a ">" inside a quoted attribute value does not end the tag */
    public function testGreaterThanInsideQuotedValue(): void
    {
        $this->assertSame(
            '<a href="mailto:a@b.c" title="a>b" data-x="c>d" target="_blank" rel="nofollow">A</a>',
            $this->ext->render("<a href=\"mailto:a@b.c\" title=\"a>b\" data-x='c>d'>A</a>"),
        );
        $other = '<a href="/x" title="a>b">B</a>';
        $this->assertSame($other, $this->ext->render($other));
    }

    /** 2.0.0: the words of an existing rel are kept (they were replaced) */
    public function testNoFollowJoinsTheRel(): void
    {
        foreach ([
            'rel="noopener"' => 'rel="noopener nofollow"',
            "REL='me  noopener'" => 'REL="me  noopener nofollow"',
            'rel="NoFollow me"' => 'rel="NoFollow me"',
            'rel="xnofollow"' => 'rel="xnofollow nofollow"',
            'rel=" "' => 'rel="nofollow"',
            'rel' => 'rel="nofollow"',
        ] as $rel => $expected) {
            $this->assertSame(
                '<a href="tel:1" ' . $expected . ' target="_blank">C</a>',
                $this->ext->render('<a href="tel:1" ' . $rel . '>C</a>'),
            );
        }
    }
}
