<?php

declare(strict_types=1);

namespace JDZ\Template\Tests;

use JDZ\Template\Extension\MergeAttributesTwigExtension;
use PHPUnit\Framework\TestCase;

class MergeAttributesTwigExtensionTest extends TestCase
{
    private MergeAttributesTwigExtension $ext;

    protected function setUp(): void
    {
        $this->ext = new MergeAttributesTwigExtension();
    }

    public function testMergeHtmlAttributesFunction(): void
    {
        $functions = $this->ext->getFunctions();
        $callable = $functions[0]->getCallable();

        $result = $callable(['class' => 'btn', 'id' => 'my-btn']);

        $this->assertStringContainsString('class="btn"', $result);
        $this->assertStringContainsString('id="my-btn"', $result);
        // Should start with a space
        $this->assertStringStartsWith(' ', $result);
    }

    public function testMergeHtmlAttributesWithArrayClass(): void
    {
        $functions = $this->ext->getFunctions();
        $callable = $functions[0]->getCallable();

        $result = $callable(['class' => ['btn', 'primary', 'btn']]);

        // Should deduplicate and join
        $this->assertStringContainsString('class="btn primary"', $result);
    }

    /** 2.0.0: a boolean attribute is on when present, whatever its value (they were ="true" and ="false") */
    public function testMergeHtmlAttributesWithBoolValues(): void
    {
        $this->assertSame(' disabled required', MergeAttributesTwigExtension::merge(['disabled' => true, 'hidden' => false, 'required' => true]));
        $this->assertSame('', MergeAttributesTwigExtension::merge(['checked' => false]));
    }

    /** the attributes whose value is the word itself */
    public function testTheWordIsKeptWhereItIsTheValue(): void
    {
        $this->assertSame(
            ' data-x="false" aria-expanded="false" ARIA-busy="true" draggable="false" spellcheck="true" contenteditable="false"',
            MergeAttributesTwigExtension::merge(['data-x' => false, 'aria-expanded' => false, 'ARIA-busy' => true, 'draggable' => false, 'spellcheck' => true, 'contenteditable' => false]),
        );
        $this->assertSame(' data', MergeAttributesTwigExtension::merge(['data' => true, 'draggables' => false]));
    }

    public function testMergeHtmlAttributesEmptyReturnsEmptyString(): void
    {
        $functions = $this->ext->getFunctions();
        $callable = $functions[0]->getCallable();

        $result = $callable([]);
        $this->assertSame('', $result);

        $result = $callable(null);
        $this->assertSame('', $result);
    }

    /**
     * D15 (2026-10-10): a double quote was escaped as \" — not HTML: the
     * attribute ended at the quote and the browser showed a backslash. Every
     * value is HTML-escaped now; entities already in the value are kept (the
     * stored values carry &amp; and the like, and render right today).
     */
    public static function escapedValues(): array
    {
        return [
            'double quotes' => ['He said "hello"', 'He said &quot;hello&quot;'],
            'single quotes' => ["l'été", 'l&#039;été'],
            'an ampersand' => ['Tom & Jerry', 'Tom &amp; Jerry'],
            'angle brackets' => ['a <b> c', 'a &lt;b&gt; c'],
            'an attribute break-out' => ['x" onmouseover="alert(1)', 'x&quot; onmouseover=&quot;alert(1)'],
            'an entity already there' => ['Tom &amp; Jerry', 'Tom &amp; Jerry'],
            'a numeric entity already there' => ['caf&#233;', 'caf&#233;'],
            'invalid utf-8' => ["caf\xE9", "caf\u{FFFD}"],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('escapedValues')]
    public function testMergeHtmlAttributesEscapesEveryValueAsHtml(string $value, string $escaped): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' title="' . $escaped . '"', $callable(['title' => $value]));
    }

    public function testAClassListIsEscapedToo(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' class="a&quot;b c"', $callable(['class' => ['a"b', 'c']]));
    }

    public function testIntegrationWithTwig(): void
    {
        $loader = new \Twig\Loader\ArrayLoader([
            'test' => '<div{{ mergeHtmlAttributes(attrs) }}>Content</div>',
        ]);
        $twig = new \Twig\Environment($loader);
        $twig->addExtension($this->ext);

        $output = $twig->render('test', [
            'attrs' => ['class' => 'container', 'data-id' => '42'],
        ]);

        $this->assertStringContainsString('class="container"', $output);
        $this->assertStringContainsString('data-id="42"', $output);
        $this->assertStringContainsString('>Content</div>', $output);
    }

    /** 1.1.0: an array value is joined for any attribute, not only class (it threw a TypeError) */
    public function testArrayValueForAnyAttribute(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' rel="noopener nofollow"', $callable(['rel' => ['noopener', 'nofollow', 'noopener']]));
    }

    /** 1.1.0: a key that is not a valid attribute name is dropped */
    public function testInvalidAttributeNameIsDropped(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' data-ok="z"', $callable(['on"x><b' => 'y', 'a b' => 'y', '' => 'y', 'data-ok' => 'z']));
    }

    /** int and float values are written as strings */
    public function testScalarValues(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' data-id="5" data-r="1.5"', $callable(['data-id' => 5, 'data-r' => 1.5]));
    }

    /** 1.1.0: a form feed is trimmed on every PHP version (PHP 8.6 trim() strips it, 8.2-8.5 did not) */
    public function testFormFeedIsTrimmed(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' title="x"', $callable(['title' => "\f x \f"]));
    }

    /** 1.1.0: 0 and '0' are written as "0" (they were written as "") */
    public function testZeroValuesAreKept(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' tabindex="0" value="0" data-r="0" title=""', $callable(['tabindex' => 0, 'value' => '0', 'data-r' => 0.0, 'title' => null]));
    }

    /** 1.1.0: an array value joining to '0' is kept (it was dropped); an empty one is still dropped */
    public function testArrayJoiningToZeroIsKept(): void
    {
        $callable = $this->ext->getFunctions()[0]->getCallable();

        $this->assertSame(' class="0"', $callable(['class' => ['0'], 'rel' => []]));
    }
}
