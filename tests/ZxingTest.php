<?php

namespace James2001\Test;

use James2001\Zxing;
use PHPUnit\Framework\TestCase;

/**
 * These tests need a "java" executable in the PATH.
 *
 * No setUp() on purpose: its signature differs between PHPUnit versions,
 * and this branch is tested from PHPUnit 4.8 (PHP 5.4) to PHPUnit 12.
 */
class ZxingTest extends TestCase
{
    private function getImagePath()
    {
        return __DIR__.DIRECTORY_SEPARATOR.'test.jpg';
    }

    public function testConstruct()
    {
        $zxing = new Zxing();
        $this->assertInstanceOf('James2001\Zxing', $zxing);
        $this->assertSame('', $zxing->getKey());
        $this->assertSame('', $zxing->getOptions());
    }

    public function testFindFirstCode()
    {
        $zxing = new Zxing('test;');
        $this->assertEquals('my_first_info', $zxing->findFirst($this->getImagePath()));
        $zxing->setKey('test');
        $this->assertEquals(';my_first_info', $zxing->findFirst($this->getImagePath()));
        $zxing->setKey('');
        $this->assertEquals('test;my_first_info', $zxing->findFirst($this->getImagePath()));
    }

    public function testFindMultiCode()
    {
        $zxing = new Zxing('test;');
        $this->assertEquals(
            array('my_first_info', 'my_second_info', 'my_third_info'),
            $zxing->findMulti($this->getImagePath())
        );

        $zxing->setKey('test');
        $this->assertEquals(
            array(';my_first_info', ';my_second_info', ';my_third_info'),
            $zxing->findMulti($this->getImagePath())
        );

        $zxing->setKey('');
        $this->assertEquals(
            array('test;my_first_info', 'test;my_second_info', 'test;my_third_info'),
            $zxing->findMulti($this->getImagePath())
        );
    }

    public function testUnknownKeyReturnsFalse()
    {
        $zxing = new Zxing('unknown-prefix');
        $this->assertFalse($zxing->findFirst($this->getImagePath()));
        $this->assertFalse($zxing->findMulti($this->getImagePath()));
    }

    public function testPathWithSpaces()
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zxing test '.uniqid();
        mkdir($dir);
        $image = $dir.DIRECTORY_SEPARATOR.'my image.jpg';
        copy($this->getImagePath(), $image);

        $zxing = new Zxing('test;');
        $result = $zxing->findFirst($image);

        unlink($image);
        rmdir($dir);

        $this->assertEquals('my_first_info', $result);
    }

    public function testImagePathIsNotInterpretedByTheShell()
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('POSIX shell only.');
        }

        $marker = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zxing_injection_'.uniqid();
        $zxing = new Zxing();

        $this->assertFalse($zxing->findFirst($this->getImagePath().'; touch '.$marker.' #'));
        $this->assertFalse($zxing->findFirst('$(touch '.$marker.')'));
        // assertFileNotExists() was renamed in PHPUnit 9, hence file_exists().
        $this->assertFalse(file_exists($marker), 'The shell executed the injected command.');
    }
}
