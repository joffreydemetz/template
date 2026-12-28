<?php

declare(strict_types=1);

namespace JDZ\Template\Tests;

use JDZ\Template\TemplateData;
use PHPUnit\Framework\TestCase;

class TemplateDataTest extends TestCase
{
    private TemplateData $data;

    protected function setUp(): void
    {
        $this->data = new TemplateData();
    }

    public function testConstructorInitializesTypeClass(): void
    {
        $all = $this->data->all();
        $this->assertArrayHasKey('typeClass', $all);
        $this->assertIsArray($all['typeClass']);
        $this->assertEmpty($all['typeClass']);
    }

    public function testAppendRecursiveMerge(): void
    {
        $this->data->append(['nested' => ['a' => 1, 'b' => 2]]);
        $this->data->append(['nested' => ['b' => 3, 'c' => 4]]);

        $all = $this->data->all();
        $this->assertSame(1, $all['nested']['a']);
        $this->assertSame(3, $all['nested']['b']);
        $this->assertSame(4, $all['nested']['c']);
    }

    public function testPushToArrayCreatesNewArray(): void
    {
        $this->data->pushToArray('items', 'value1', 'key1');

        $all = $this->data->all();
        $this->assertArrayHasKey('items', $all);
        $this->assertSame('value1', $all['items']['key1']);
    }

    public function testPushToArrayAppendsToExistingArray(): void
    {
        $this->data->pushToArray('items', 'value1', 'key1');
        $this->data->pushToArray('items', 'value2', 'key2');

        $all = $this->data->all();
        $this->assertSame('value1', $all['items']['key1']);
        $this->assertSame('value2', $all['items']['key2']);
    }

    public function testPushToArrayThrowsWhenNotArray(): void
    {
        $this->data->set('scalar', 'string_value');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('TemplateData::pushToArray needs data[var] to be an array');

        $this->data->pushToArray('scalar', 'value', 'key');
    }

    public function testAddTypeClass(): void
    {
        $this->data->addTypeClass('page-home');

        $all = $this->data->all();
        $this->assertContains('page-home', $all['typeClass']);
    }

    public function testAddTypeClassPreventsDuplicates(): void
    {
        $this->data->addTypeClass('page-home');
        $this->data->addTypeClass('page-home');
        $this->data->addTypeClass('page-about');

        $all = $this->data->all();
        $this->assertCount(2, $all['typeClass']);
        $this->assertContains('page-home', $all['typeClass']);
        $this->assertContains('page-about', $all['typeClass']);
    }

    public function testPushToArrayWithoutAKeyAppends(): void
    {
        $data = new TemplateData();

        $data->pushToArray('scripts', 'a.js');
        $data->pushToArray('scripts', 'b.js');

        $this->assertSame(['a.js', 'b.js'], $data['scripts']);
    }

    public function testArrayAccess(): void
    {
        $data = new TemplateData();

        $data['title'] = 'Home';
        $this->assertTrue(isset($data['title']));
        $this->assertSame('Home', $data['title']);

        unset($data['title']);
        $this->assertFalse(isset($data['title']));
        $this->assertNull($data['title']);
    }

    /** 1.1.0: addTypeClass() after the list was erased (Template::load() does) starts a new list (it was a TypeError) */
    public function testAddTypeClassAfterErase(): void
    {
        $this->data->erase('typeClass');
        $this->data->addTypeClass('page');

        $this->assertSame(['page'], $this->data->get('typeClass'));
    }

    /** 1.1.0: $data[] = $x throws an InvalidArgumentException that says why (it was a TypeError) */
    public function testAppendFormThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('$data[]');

        $this->data[] = 'x';
    }

    /** strict_types: a template may read any key */
    public function testAnOffsetThatIsNoString(): void
    {
        $this->data[7] = 'seven';

        $this->assertTrue(isset($this->data[7]));
        $this->assertSame(['seven', 'seven'], [$this->data[7], $this->data['7']]);
        $this->assertFalse(isset($this->data[null]));
        $this->assertNull($this->data[1.5]);

        unset($this->data[7]);
        $this->assertFalse(isset($this->data['7']));
    }

    public function testTheTypeClassesAreComparedAsTheyAre(): void
    {
        $this->data->addTypeClass('1e1')->addTypeClass('10')->addTypeClass('10');

        $this->assertSame(['1e1', '10'], $this->data->get('typeClass'));
    }
}
