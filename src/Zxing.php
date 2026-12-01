<?php

declare(strict_types=1);

namespace James2001;

/**
 * Reads QR codes and barcodes by running the ZXing command line runner.
 *
 * Java is started without a shell: neither the image path nor the options can
 * inject a command.
 */
class Zxing
{
    private const RUNNER = 'com.google.zxing.client.j2se.CommandLineRunner';

    /**
     * Jars added to the class path, looked up in the lib bin path.
     */
    private const JARS = ['javase.jar', 'core.jar', 'jcommander.jar'];

    private string $key;

    /**
     * @var string|list<string>
     */
    private string|array $options;

    private string $libBinPath;

    /**
     * @param string              $key        only the codes containing this key are returned, without the key
     * @param string|list<string> $options    extra options for the ZXing command line runner
     * @param string              $libBinPath directory of the ZXing jars, the bundled ones by default
     */
    public function __construct(string $key = '', string|array $options = '', string $libBinPath = '')
    {
        $this->key = $key;
        $this->options = $options;
        $this->libBinPath = '' !== $libBinPath ? $libBinPath : \dirname(__DIR__).\DIRECTORY_SEPARATOR.'bin_lib';
    }

    /**
     * The key the codes must contain.
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * The key the codes must contain. It is removed from the returned values.
     */
    public function setKey(string $key): void
    {
        $this->key = $key;
    }

    /**
     * @return string|list<string>
     */
    public function getOptions(): string|array
    {
        return $this->options;
    }

    /**
     * Extra options for the ZXing command line runner, as a string (split on
     * whitespace) or as a list of arguments. "--multi" is always passed.
     *
     * --try_harder: Use the TRY_HARDER hint, default is normal mode
     * --pure_barcode: Input image is a pure monochrome barcode image, not a photo
     * --products_only: Only decode the UPC and EAN families of barcodes
     * --dump_results: Write the decoded contents to input.txt
     * --dump_black_point: Compare black point algorithms with dump as input.mono.png
     * --brief: Only output one line per file, omitting the contents
     * --raw: Output raw bitstream, before decoding symbols
     * --recursive: Descend into subdirectories
     * --crop left top width height: Only examine cropped region of input image(s)
     * --possible_formats format[,format...] where format is any of: AZTEC, CODABAR,
     * CODE_39, CODE_93, CODE_128, DATA_MATRIX, EAN_8, EAN_13, ITF, MAXICODE, PDF_417,
     * QR_CODE, RSS_14, RSS_EXPANDED, UPC_A, UPC_E, UPC_EAN_EXTENSION.
     *
     * ex: "--try_harder --possible_formats QR_CODE"
     * or ['--try_harder', '--possible_formats', 'QR_CODE']
     *
     * @param string|list<string> $options
     */
    public function setOptions(string|array $options): void
    {
        $this->options = $options;
    }

    /**
     * The directory that contains javase.jar, core.jar and jcommander.jar.
     */
    public function getLibBinPath(): string
    {
        return $this->libBinPath;
    }

    public function setLibBinPath(string $libBinPath): void
    {
        $this->libBinPath = $libBinPath;
    }

    /**
     * Finds all the codes, or only the first one, that contain the key.
     *
     * @param string $imagePath the path of the image to scan
     * @param bool   $firstOnly only return the first code
     *
     * @return string|list<string>|false false when no matching code is found, or when java cannot be run
     */
    public function find(string $imagePath, bool $firstOnly = false): string|array|false
    {
        $output = $this->run($imagePath);
        if (null === $output) {
            return false;
        }

        $lines = array_map('rtrim', preg_split('/\R/', $output) ?: []);
        $return = [];
        foreach ($lines as $index => $line) {
            if ('Parsed result:' !== $line || !isset($lines[$index + 1])) {
                continue;
            }

            $value = $lines[$index + 1];
            if ('' !== $this->key && !str_contains($value, $this->key)) {
                continue;
            }

            if ('' !== $this->key) {
                $value = str_replace($this->key, '', $value);
            }

            if ($firstOnly) {
                return $value;
            }
            $return[] = $value;
        }

        return [] !== $return ? $return : false;
    }

    /**
     * Finds the first code that contains the key.
     *
     * @return string|false false when no matching code is found
     */
    public function findFirst(string $imagePath): string|false
    {
        /** @var string|false */
        return $this->find($imagePath, true);
    }

    /**
     * Finds all the codes that contain the key.
     *
     * @author halfred
     *
     * @return list<string>|false false when no matching code is found
     */
    public function findMulti(string $imagePath): array|false
    {
        /** @var list<string>|false */
        return $this->find($imagePath);
    }

    /**
     * Runs ZXing and returns its standard output, or null when it fails.
     */
    private function run(string $imagePath): ?string
    {
        $classPath = implode(\PATH_SEPARATOR, array_map(
            fn (string $jar): string => $this->libBinPath.\DIRECTORY_SEPARATOR.$jar,
            self::JARS
        ));

        // "--multi" comes after the user options: it also ends the options that take a
        // variable number of values, such as "--possible_formats". Then "--" ends the
        // options, so that an image path starting with "-" is not read as an option.
        $command = ['java', '-cp', $classPath, self::RUNNER, ...$this->getOptionList(), '--multi', '--', $imagePath];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', '\\' === \DIRECTORY_SEPARATOR ? 'NUL' : '/dev/null', 'w'],
        ];

        // The working directory is passed explicitly: with a thread-safe PHP (FrankenPHP,
        // for instance) the process would not inherit the one set by chdir(), and a
        // relative image path would not be found.
        // Same as 1.x: a missing java executable makes find() return false.
        $process = @proc_open($command, $descriptors, $pipes, getcwd() ?: null);
        if (!\is_resource($process)) {
            return null;
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        if (0 !== proc_close($process) || false === $output) {
            return null;
        }

        return $output;
    }

    /**
     * @return list<string>
     */
    private function getOptionList(): array
    {
        if (\is_array($this->options)) {
            return array_values(array_map('strval', $this->options));
        }

        return preg_split('/\s+/', trim($this->options), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
