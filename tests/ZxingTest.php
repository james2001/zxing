<?php

declare(strict_types=1);

namespace James2001\Test;

use James2001\Zxing;
use PHPUnit\Framework\TestCase;

/**
 * These tests need a "java" executable (Java 8 or later) in the PATH.
 */
class ZxingTest extends TestCase
{
    private Zxing $zxing;

    /**
     * @var list<string>
     */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->zxing = new Zxing('test;');
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->tempFiles) as $path) {
            is_dir($path) ? rmdir($path) : @unlink($path);
        }
    }

    private function getImagePath(): string
    {
        return __DIR__.\DIRECTORY_SEPARATOR.'test.jpg';
    }

    public function testConstruct(): void
    {
        $zxing = new Zxing();
        $this->assertSame('', $zxing->getKey());
        $this->assertSame('', $zxing->getOptions());
        $this->assertFileExists($zxing->getLibBinPath().\DIRECTORY_SEPARATOR.'core.jar');
        $this->assertFileExists($zxing->getLibBinPath().\DIRECTORY_SEPARATOR.'javase.jar');
        $this->assertFileExists($zxing->getLibBinPath().\DIRECTORY_SEPARATOR.'jcommander.jar');
    }

    public function testFindFirstCode(): void
    {
        $this->assertSame('my_first_info', $this->zxing->findFirst($this->getImagePath()));
        $this->zxing->setKey('test');
        $this->assertSame(';my_first_info', $this->zxing->findFirst($this->getImagePath()));
        $this->zxing->setKey('');
        $this->assertSame('test;my_first_info', $this->zxing->findFirst($this->getImagePath()));
    }

    public function testFindMultiCode(): void
    {
        $this->assertSame(
            ['my_first_info', 'my_second_info', 'my_third_info'],
            $this->zxing->findMulti($this->getImagePath())
        );

        $this->zxing->setKey('test');
        $this->assertSame(
            [';my_first_info', ';my_second_info', ';my_third_info'],
            $this->zxing->findMulti($this->getImagePath())
        );

        $this->zxing->setKey('');
        $this->assertSame(
            ['test;my_first_info', 'test;my_second_info', 'test;my_third_info'],
            $this->zxing->findMulti($this->getImagePath())
        );
    }

    public function testUnknownKeyReturnsFalse(): void
    {
        $this->zxing->setKey('unknown-prefix');
        $this->assertFalse($this->zxing->findFirst($this->getImagePath()));
        $this->assertFalse($this->zxing->findMulti($this->getImagePath()));
    }

    public function testOptionsAsStringOrArray(): void
    {
        $expected = ['my_first_info', 'my_second_info', 'my_third_info'];

        $this->zxing->setOptions('  --try_harder   --possible_formats QR_CODE ');
        $this->assertSame($expected, $this->zxing->findMulti($this->getImagePath()));

        $this->zxing->setOptions(['--try_harder', '--possible_formats', 'QR_CODE']);
        $this->assertSame($expected, $this->zxing->findMulti($this->getImagePath()));

        // Options taking several values must not swallow the image path.
        $this->zxing->setOptions(['--possible_formats', 'QR_CODE', 'DATA_MATRIX']);
        $this->assertSame($expected, $this->zxing->findMulti($this->getImagePath()));

        // Only the codes of the requested format are returned.
        $this->zxing->setOptions(['--possible_formats', 'EAN_13']);
        $this->assertFalse($this->zxing->findMulti($this->getImagePath()));
    }

    public function testPathWithSpacesAndShellCharacters(): void
    {
        $dir = sys_get_temp_dir().\DIRECTORY_SEPARATOR.'zxing test '.uniqid();
        mkdir($dir);
        $this->tempFiles[] = $dir;
        $image = $dir.\DIRECTORY_SEPARATOR.'my $(image) & "co"; \'1\'.jpg';
        copy($this->getImagePath(), $image);
        $this->tempFiles[] = $image;

        $this->assertSame('my_first_info', $this->zxing->findFirst($image));
    }

    public function testImagePathIsNotInterpretedByAShell(): void
    {
        $marker = sys_get_temp_dir().\DIRECTORY_SEPARATOR.'zxing_injection_'.uniqid();
        $this->tempFiles[] = $marker;

        $this->assertFalse($this->zxing->findFirst($this->getImagePath().'; touch '.$marker.' #'));
        $this->assertFalse($this->zxing->findFirst('$(touch '.$marker.')'));
        $this->assertFileDoesNotExist($marker);
    }

    public function testImagePathIsNotReadAsAnOption(): void
    {
        // Without the "--" separator, ZXing would read this file name as an option.
        $dir = sys_get_temp_dir().\DIRECTORY_SEPARATOR.'zxing_'.uniqid();
        mkdir($dir);
        $this->tempFiles[] = $dir;
        copy($this->getImagePath(), $dir.\DIRECTORY_SEPARATOR.'--try_harder');
        $this->tempFiles[] = $dir.\DIRECTORY_SEPARATOR.'--try_harder';

        $cwd = getcwd();
        chdir($dir);
        try {
            $this->assertSame('my_first_info', $this->zxing->findFirst('--try_harder'));
        } finally {
            chdir($cwd);
        }
    }

    public function testWrongLibBinPathReturnsFalse(): void
    {
        $zxing = new Zxing('', '', sys_get_temp_dir().\DIRECTORY_SEPARATOR.'no-zxing-here');
        $this->assertFalse($zxing->findFirst($this->getImagePath()));
    }
}
