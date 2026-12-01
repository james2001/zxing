# Bundled ZXing libraries

The JAR files in this directory are third-party software, downloaded unmodified
from Maven Central. They are not covered by the MIT license of this package.

| File | Maven artifact | Version | SHA-1 | License |
|---|---|---|---|---|
| `core.jar` | `com.google.zxing:core` ([ZXing](https://github.com/zxing/zxing)) | 3.5.4 | `955fcd6bcd0723ddfb8ee6ed502d5fdf0e9676a9` | Apache License 2.0 |
| `javase.jar` | `com.google.zxing:javase` ([ZXing](https://github.com/zxing/zxing)) | 3.5.4 | `5393a868b60694a181a8470a85f89a4bec3dce2e` | Apache License 2.0 |
| `jcommander.jar` | `org.jcommander:jcommander` ([JCommander](https://github.com/cbeust/jcommander)) | 1.85 | `c6a75d1d1720c69a4cbb5409adee506bd5421f38` | Apache License 2.0 |

ZXing is Copyright ZXing authors. JCommander is Copyright Cedric Beust. Both are
distributed under the Apache License, Version 2.0, a copy of which is provided in
`LICENSE-APACHE-2.0.txt`.

They require Java 8 or later. `javase` also lists `jai-imageio-core` as an
optional runtime dependency, used to read extra image formats such as TIFF: it
is not bundled, JPEG, PNG, GIF and BMP images are read by Java itself.
