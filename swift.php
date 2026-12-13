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
 * Usage: php swift.php path/to/iban_registry.txt > Resource/iban_registry.php
 *
 * Errors are written to STDERR, so they never end up in the generated file, and the script exits with status 1.
 *
 * @author Jan Schädlich <mail@janschaedlich.de>
 */
function fail(string $message): void
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

if (2 !== $argc) {
    fail('Please provide the path to the iban_registry file provided by SWIFT!'.PHP_EOL.'Use: php swift.php iban_registry.txt > Resource/iban_registry.php');
}

// Accept paths relative to the working directory, absolute paths, and (for backwards compatibility) paths relative to this script.
$filename = is_file($argv[1]) ? $argv[1] : __DIR__.'/'.$argv[1];

if (!is_file($filename) || false === $lines = file($filename, FILE_IGNORE_NEW_LINES)) {
    fail(sprintf('Given iban_registry file "%s" does not exist or can not be read!', $argv[1]));
}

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
];

$rows = [];

foreach ($lines as $line) {
    $cells = explode("\t", rtrim($line, "\r\n"));

    foreach ($labels as $field => $label) {
        if (str_contains($cells[0], $label)) {
            $rows[$field] = $cells;
        }
    }
}

if ([] !== $missing = array_diff_key($labels, $rows)) {
    fail('The iban_registry file is missing these rows: "'.implode('", "', $missing).'"');
}

// Returns the trimmed cell of a row for a country column, or '' if the cell is missing or "N/A".
$cell = static function (string $field, int $column) use ($rows): string {
    $value = trim($rows[$field][$column] ?? '');

    return 'N/A' === $value ? '' : $value;
};

$regexConverter = new RegexConverter();
$regex = static fn (string $structure): string => '' === $structure ? '' : '/^'.$regexConverter->convert($structure).'$/';

$registry = [];

foreach (array_keys($rows['country_code']) as $column) {
    $countryCode = $cell('country_code', $column);

    if (0 === $column || '' === $countryCode) {
        continue;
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
    ];
}

echo '<?php '.PHP_EOL.PHP_EOL;
echo sprintf('# %s', basename($filename)).PHP_EOL.PHP_EOL;
echo 'return '.PHP_EOL;
echo var_export($registry, true);
echo ';'.PHP_EOL;
