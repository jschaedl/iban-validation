<?php

/*
 * This file is part of the iban-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Iban\Validation\Tests\Swift;

use Iban\Validation\Swift\Exception\UnsupportedCountryCodeException;
use Iban\Validation\Swift\Registry;
use Iban\Validation\Swift\RegistryLoaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RegistryTest extends TestCase
{
    public function test_it_should_throw_UnsupportedCountryCodeException_for_unsupported_country_code(): void
    {
        $this->expectException(UnsupportedCountryCodeException::class);

        (new Registry())->getIbanRegex('AA');
    }

    public function test_it_should_give_correct_values_for_country_code(): void
    {
        $expectedData = require dirname(__DIR__, 2).'/Resource/iban_registry.php';

        $registry = new Registry();

        self::assertEquals($expectedData['DE']['country_name'], $registry->getCountryName('DE'));
        self::assertEquals($expectedData['DE']['iban_structure'], $registry->getIbanStructure('DE'));
        self::assertEquals($expectedData['DE']['bban_structure'], $registry->getBbanStructure('DE'));
        self::assertEquals($expectedData['DE']['iban_regex'], $registry->getIbanRegex('DE'));
        self::assertEquals($expectedData['DE']['bban_regex'], $registry->getBbanRegex('DE'));
        self::assertEquals($expectedData['DE']['iban_length'], $registry->getIbanLength('DE'));
        self::assertEquals($expectedData['DE']['bban_length'], $registry->getBbanLength('DE'));
        self::assertEquals($expectedData['DE']['iban_electronic_format_example'], $registry->getIbanElectronicFormatExample('DE'));
        self::assertEquals($expectedData['DE']['iban_print_format_example'], $registry->getIbanPrintFormatExample('DE'));
        self::assertEquals(0, $registry->getBbanBankIdentifierStartPos('DE'));
        self::assertEquals(8, $registry->getBbanBankIdentifierEndPos('DE'));
    }

    #[DataProvider('bankIdentifierPositionProvider')]
    public function test_it_should_parse_the_bank_identifier_position(string $position, int $expectedStartPos, int $expectedEndPos): void
    {
        $registry = new Registry(new class($position) implements RegistryLoaderInterface {
            public function __construct(private string $position)
            {
            }

            public function load(): array
            {
                return ['XX' => ['bank_identifier_position' => $this->position, 'iban_length' => 30]];
            }
        });

        self::assertSame($expectedStartPos, $registry->getBbanBankIdentifierStartPos('XX'));
        self::assertSame($expectedEndPos, $registry->getBbanBankIdentifierEndPos('XX'));
    }

    public static function bankIdentifierPositionProvider(): iterable
    {
        yield 'single-digit range' => ['1-8', 0, 8];
        yield 'range not starting at 1' => ['2-6', 1, 6];
        yield 'two-digit end' => ['1-10', 0, 10];
        yield 'two-digit start and end' => ['11-15', 10, 15];
        yield 'multiple ranges, first one wins' => ['1-5 1-4', 0, 5];
        yield 'no position falls back to whole BBAN' => ['', 0, 30];
    }
}
