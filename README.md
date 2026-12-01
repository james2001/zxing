PHP QR code reader (ZXing)
==========================

[![CI](https://github.com/james2001/zxing/actions/workflows/ci.yml/badge.svg?branch=1.x)](https://github.com/james2001/zxing/actions/workflows/ci.yml)
[![Latest Stable Version](https://img.shields.io/packagist/v/james2001/zxing)](https://packagist.org/packages/james2001/zxing)
[![Total Downloads](https://img.shields.io/packagist/dt/james2001/zxing)](https://packagist.org/packages/james2001/zxing)
[![License](https://img.shields.io/packagist/l/james2001/zxing)](LICENSE)

Read QR codes and barcodes from PHP by calling [ZXing](https://github.com/zxing/zxing/),
the Java barcode reader. The ZXing JAR files are bundled with the package: you only
need a `java` executable in the `PATH`.

Versions
--------

| Version | Branch | PHP          | Bundled ZXing             | Java |
|---------|--------|--------------|---------------------------|------|
| 2.x     | `2.x`  | 8.1 or later | 3.5.4 (core, javase, jcommander) | 8 or later |
| 1.x     | `1.x`  | 5.4 to 8.x   | 2.3 (core, javase)        | 6 or later |

Composer picks the right version for your PHP version. This branch is 1.x: it
only receives bug and security fixes.

For Symfony, see [james2001/zxing-bundle](https://github.com/james2001/zxingbundle).

Security
--------

Versions before 1.1.1 let a crafted image path run shell commands
([GHSA-9wpj-79hw-46mx](https://github.com/james2001/zxing/security/advisories/GHSA-9wpj-79hw-46mx)). Update with `composer update james2001/zxing`.

Installation
------------

```shell
composer require james2001/zxing
```

Usage
-----

```php
use James2001\Zxing;

$zxing = new Zxing();

// First code found in the image, or false
$value = $zxing->findFirst('/path/to/image.jpg');

// All the codes found in the image, or false
$values = $zxing->findMulti('/path/to/image.jpg');
```

### Prefix (key)

When a key is given, only the codes that contain it are returned, and the key is
removed from the returned value:

```php
$zxing = new Zxing('invoice;');
// QR code "invoice;F2014-001" => "F2014-001"
$zxing->findFirst('/path/to/scan.jpg');
```

### ZXing options

The second constructor argument (or `setOptions()`) holds extra options for the
ZXing command line runner, for example `--try_harder` or
`--possibleFormats=QR_CODE`. `--multi` is always passed.

**Security:** the options are appended as-is to the `java` command line. Never
build them from user input. The image path, on the other hand, is escaped.

### Custom ZXing build

The third constructor argument (or `setLibBinPath()`) is the directory that
contains `core.jar` and `javase.jar`. It defaults to the bundled `bin_lib/`.

Tests
-----

The test suite needs Java:

```shell
composer install
vendor/bin/phpunit
```

License
-------

MIT, see [LICENSE](LICENSE). The bundled ZXing JAR files are distributed under the
Apache License 2.0, see [bin_lib/NOTICE.md](bin_lib/NOTICE.md).
