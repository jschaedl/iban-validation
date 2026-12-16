<?php

/*
 * This file is part of the iban-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * This script reads the iban_registry.txt provided by SWIFT and converts it into the PHP array used by
 * Resource/iban_registry.php. An up to date iban registry file can be found here: https://www.swift.com/taxonomy/term/3876.
 *
 * Usage: php swift.php path/to/iban_registry_202609r103.txt
 *
 * The release (e.g. "202609r103") is read from the file name, because the SWIFT file does not contain it. The script writes:
 *  - Resource/iban_registry_<release>.php, the converted registry kept for reference,
 *  - Resource/iban_registry.php, the converted registry used by the library,
 *  - Resource/iban_registry_release.php, the release used by the library.
 *
 * Errors are written to STDERR and the script exits with status 1. Nothing is written if the input can not be converted.
 *
 * @author Jan Schädlich <mail@janschaedlich.de>
 */
function fail(string $message): void
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

if (2 !== $argc) {
    fail('Please provide the path to the iban_registry file provided by SWIFT!'.PHP_EOL.'Use: php swift.php path/to/iban_registry_202609r103.txt');
}

// Accept paths relative to the working directory, absolute paths, and (for backwards compatibility) paths relative to this script.
$filename = is_file($argv[1]) ? $argv[1] : __DIR__.'/'.$argv[1];

if (!is_file($filename) || false === $lines = file($filename, FILE_IGNORE_NEW_LINES)) {
    fail(sprintf('Given iban_registry file "%s" does not exist or can not be read!', $argv[1]));
}

// The release is only part of the file name, e.g. "iban_registry_202609r103.txt" (year, month, "r" and the release number).
if (1 !== preg_match('/(\d{6}r\d+)/', basename($filename), $matches)) {
    fail(sprintf('Can not find the release (e.g. "202609r103") in the file name "%s"! Please rename the file to iban_registry_<release>.txt.', basename($filename)));
}

$release = $matches[1];

require_once __DIR__.'/vendor/autoload.php';

use Iban\Validation\Swift\RegexConverter;

// Registry rows that are read, keyed by the label in the first column of the SWIFT file.
$labels = [
    'country_code' => 'IBAN prefix country code (ISO 3166)',
    'country_name' => 'Name of country',
    'iban_structure' => 'IBAN structure',
    'bban_structure' => 'BBAN structure',
    'iban_length' => 'IBAN length',
    'bban_length' => 'BBAN length',
    'iban_electronic_format_example' => 'IBAN electronic format example',
    'iban_print_format_example' => 'IBAN print format example',
    'bank_identifier_position' => 'Bank identifier position within the BBAN',
    'bank_identifier_structure' => 'Bank identifier pattern',
    'branch_identifier_position' => 'Branch identifier position within the BBAN',
    'branch_identifier_structure' => 'Branch identifier pattern',
    'sepa_country' => 'SEPA country',
    'sepa_country_also_includes' => 'SEPA country also includes',
    'country_code_includes' => 'Country code includes other countries/territories',
];

// Labels are compared exactly ("SEPA country" is also the start of "SEPA country also includes"), after removing
// what a release might add around them: non-breaking spaces (UTF-8 or Windows-1252), repeated whitespace and a trailing
// footnote marker. The labels are ASCII, so replacing the single \xA0 byte is safe.
$normalizeLabel = static fn (string $label): string => rtrim(trim((string) preg_replace('/\s+/', ' ', str_replace(["\xC2\xA0", "\xA0"], ' ', $label))), '* ');

$rows = [];

foreach ($lines as $line) {
    $cells = explode("\t", rtrim($line, "\r\n"));

    foreach ($labels as $field => $label) {
        if ($normalizeLabel($cells[0]) === $label) {
            $rows[$field] = $cells;
        }
    }
}

if ([] !== $missing = array_diff_key($labels, $rows)) {
    fail('The iban_registry file is missing these rows: "'.implode('", "', $missing).'"');
}

// The file is read line by line. A quoted cell with a line break would cut its row short and shift the values of all
// following countries, so stop instead of writing empty or wrong values.
foreach ($rows as $field => $cells) {
    if (count($cells) < count($rows['country_code'])) {
        fail(sprintf('The row "%s" has %d columns, but there are %d country columns. Does a cell contain a line break?', $labels[$field], count($cells) - 1, count($rows['country_code']) - 1));
    }
}

// Returns the trimmed cell of a row for a country column, or '' if the cell is missing or "N/A".
$cell = static function (string $field, int $column) use ($rows): string {
    $value = trim($rows[$field][$column] ?? '');

    return 'N/A' === $value ? '' : $value;
};

$regexConverter = new RegexConverter();
$regex = static fn (string $structure): string => '' === $structure ? '' : '/^'.$regexConverter->convert($structure).'$/';

// Splits a comma-separated cell like "GF, GP, MQ" (quoted in the SWIFT file) into a list. Quotes are removed before
// "N/A" is recognized, empty entries are dropped, and a code with a note ("MF (French part)") becomes the code ("MF"),
// so both territory lists use the same codes. Names without an ISO 3166 code of their own (e.g. "Azores") stay as they
// are.
$list = static function (string $value): array {
    $value = trim($value, ' "');
    if ('' === $value || 'N/A' === $value) {
        return [];
    }

    $entries = array_map(
        static fn (string $entry): string => (string) preg_replace('/^([A-Z]{2}) \(.*\)$/', '$1', trim($entry, ' "')),
        explode(',', $value),
    );

    return array_values(array_filter($entries, static fn (string $entry): bool => '' !== $entry));
};

$registry = [];

foreach (array_keys($rows['country_code']) as $column) {
    $countryCode = $cell('country_code', $column);

    if (0 === $column || '' === $countryCode) {
        continue;
    }

    $sepaCountry = $cell('sepa_country', $column);
    if (!in_array($sepaCountry, ['Yes', 'No'], true)) {
        fail(sprintf('Unexpected "SEPA country" value "%s" for %s, expected "Yes" or "No".', $sepaCountry, $countryCode));
    }

    $registry[$countryCode] = [
        'country_name' => $cell('country_name', $column),

        'iban_structure' => $cell('iban_structure', $column),
        'bban_structure' => $cell('bban_structure', $column),

        'iban_regex' => $regex($cell('iban_structure', $column)),
        'bban_regex' => $regex($cell('bban_structure', $column)),

        'iban_length' => (int) $cell('iban_length', $column),
        'bban_length' => (int) $cell('bban_length', $column),

        'iban_electronic_format_example' => $cell('iban_electronic_format_example', $column),
        'iban_print_format_example' => $cell('iban_print_format_example', $column),

        'bank_identifier_position' => $cell('bank_identifier_position', $column),
        'bank_identifier_structure' => $cell('bank_identifier_structure', $column),
        'bank_identifier_regex' => $regex($cell('bank_identifier_structure', $column)),

        'branch_identifier_position' => $cell('branch_identifier_position', $column),
        'branch_identifier_structure' => $cell('branch_identifier_structure', $column),
        'branch_identifier_regex' => $regex($cell('branch_identifier_structure', $column)),

        'sepa_country' => 'Yes' === $sepaCountry,
        'sepa_country_also_includes' => $list($cell('sepa_country_also_includes', $column)),
        'country_code_includes' => $list($cell('country_code_includes', $column)),
    ];
}

$registryFile = '<?php'.PHP_EOL.PHP_EOL
    .sprintf('// %s', basename($filename)).PHP_EOL.PHP_EOL
    .'return '.PHP_EOL
    .var_export($registry, true).';'.PHP_EOL;

$releaseFile = '<?php'.PHP_EOL.PHP_EOL
    .sprintf('return %s;', var_export($release, true)).PHP_EOL;

$files = [
    __DIR__.sprintf('/Resource/iban_registry_%s.php', $release) => $registryFile,
    __DIR__.'/Resource/iban_registry.php' => $registryFile,
    __DIR__.'/Resource/iban_registry_release.php' => $releaseFile,
];

foreach ($files as $path => $content) {
    if (false === file_put_contents($path, $content)) {
        fail(sprintf('Can not write "%s"!', $path));
    }

    echo sprintf('Wrote %s', substr($path, strlen(__DIR__) + 1)).PHP_EOL;
}
