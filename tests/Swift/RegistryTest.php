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
use Iban\Validation\Swift\ReleaseAwareRegistryLoaderInterface;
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

    public function test_it_should_list_the_country_codes_of_the_bundled_registry(): void
    {
        $expected = array_keys(require dirname(__DIR__, 2).'/Resource/iban_registry.php');
        sort($expected);

        $countryCodes = (new Registry())->getCountryCodes();

        self::assertSame($expected, $countryCodes);
        self::assertCount(89, $countryCodes);
        self::assertSame('AD', $countryCodes[0]);
    }

    public function test_it_should_list_the_country_codes_of_a_custom_loader_in_alphabetical_order(): void
    {
        $registry = new Registry(new class implements RegistryLoaderInterface {
            public function load(): array
            {
                return ['XY' => [], 'AB' => [], 'MN' => []];
            }
        });

        self::assertSame(['AB', 'MN', 'XY'], $registry->getCountryCodes());
    }

    public function test_it_should_list_numeric_country_codes_as_strings(): void
    {
        $registry = new Registry(new class implements RegistryLoaderInterface {
            public function load(): array
            {
                return ['XX' => [], '12' => []];
            }
        });

        self::assertSame(['12', 'XX'], $registry->getCountryCodes());
    }

    #[DataProvider('sepaProvider')]
    public function test_it_should_give_the_sepa_information_of_the_bundled_registry(string $countryCode, bool $sepaCountry, array $alsoIncludes, array $countryCodeIncludes): void
    {
        $registry = new Registry();

        self::assertSame($sepaCountry, $registry->isSepaCountry($countryCode));
        self::assertSame($alsoIncludes, $registry->getSepaCountryAlsoIncludes($countryCode));
        self::assertSame($countryCodeIncludes, $registry->getCountryCodeIncludes($countryCode));
    }

    public static function sepaProvider(): iterable
    {
        yield 'SEPA country' => ['DE', true, [], []];
        yield 'not a SEPA country' => ['BR', false, [], []];
        yield 'territory with its own code' => ['FI', true, ['AX'], ['AX']];
        yield 'territories without a code of their own' => ['PT', true, ['Azores', 'Madeira'], []];
        yield 'territories that use the prefix without being SEPA' => ['FR', true, ['GF', 'GP', 'MQ', 'YT', 'RE', 'PM', 'BL', 'MF'], ['GF', 'GP', 'MQ', 'RE', 'PF', 'TF', 'YT', 'NC', 'BL', 'MF', 'PM', 'WF']];
        yield 'crown dependencies' => ['GB', true, [], ['IM', 'JE', 'GG']];
    }

    public function test_the_bundled_registry_has_sepa_information_for_every_country(): void
    {
        $registry = new Registry();
        $sepaCountries = array_filter($registry->getCountryCodes(), $registry->isSepaCountry(...));

        foreach ($registry->getCountryCodes() as $countryCode) {
            self::assertIsBool($registry->isSepaCountry($countryCode), $countryCode);
            self::assertIsList($registry->getSepaCountryAlsoIncludes($countryCode), $countryCode);
            self::assertIsList($registry->getCountryCodeIncludes($countryCode), $countryCode);
        }

        // 202609r103: 37 IBAN prefixes are marked as SEPA.
        self::assertCount(37, $sepaCountries);
    }

    public function test_it_should_return_null_when_a_custom_loader_has_no_sepa_information(): void
    {
        $registry = new Registry(new class implements RegistryLoaderInterface {
            public function load(): array
            {
                return ['XX' => ['country_name' => 'Somewhere']];
            }
        });

        self::assertNull($registry->isSepaCountry('XX'));
        self::assertNull($registry->getSepaCountryAlsoIncludes('XX'));
        self::assertNull($registry->getCountryCodeIncludes('XX'));
    }

    /**
     * A custom loader with values of the wrong type, e.g. the SWIFT text "No" instead of false, must not be misread.
     */
    #[DataProvider('wrongSepaTypeProvider')]
    public function test_it_should_return_null_for_sepa_information_of_the_wrong_type(mixed $sepaCountry, mixed $list): void
    {
        $registry = new Registry(new class($sepaCountry, $list) implements RegistryLoaderInterface {
            public function __construct(private mixed $sepaCountry, private mixed $list)
            {
            }

            public function load(): array
            {
                return ['XX' => ['sepa_country' => $this->sepaCountry, 'sepa_country_also_includes' => $this->list, 'country_code_includes' => $this->list]];
            }
        });

        self::assertNull($registry->isSepaCountry('XX'));
        self::assertNull($registry->getSepaCountryAlsoIncludes('XX'));
        self::assertNull($registry->getCountryCodeIncludes('XX'));
    }

    public static function wrongSepaTypeProvider(): iterable
    {
        yield 'strings' => ['No', 'AX'];
        yield 'integer and map' => [0, ['a' => 'AX']];
        yield 'list with a non-string' => ['Yes', ['AX', 1]];
    }

    public function test_the_territory_lists_use_iso_codes_where_there_are_any(): void
    {
        $registry = new Registry();

        foreach ($registry->getCountryCodes() as $countryCode) {
            foreach ([...$registry->getSepaCountryAlsoIncludes($countryCode) ?? [], ...$registry->getCountryCodeIncludes($countryCode) ?? []] as $entry) {
                // ISO 3166 codes, or names of territories without a code of their own (Azores, Madeira).
                self::assertMatchesRegularExpression('/^([A-Z]{2}|[A-Z][a-z]+)$/', $entry, $countryCode);
            }
        }
    }

    public function test_it_should_throw_UnsupportedCountryCodeException_for_the_sepa_information_of_an_unsupported_country_code(): void
    {
        $this->expectException(UnsupportedCountryCodeException::class);

        (new Registry())->isSepaCountry('AA');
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

    #[DataProvider('branchIdentifierPositionProvider')]
    public function test_it_should_parse_the_branch_identifier_position(string $position, ?int $expectedStartPos, ?int $expectedEndPos): void
    {
        $registry = new Registry(new class($position) implements RegistryLoaderInterface {
            public function __construct(private string $position)
            {
            }

            public function load(): array
            {
                return ['XX' => ['branch_identifier_position' => $this->position, 'iban_length' => 30]];
            }
        });

        self::assertSame($expectedStartPos, $registry->getBbanBranchIdentifierStartPos('XX'));
        self::assertSame($expectedEndPos, $registry->getBbanBranchIdentifierEndPos('XX'));
    }

    public static function branchIdentifierPositionProvider(): iterable
    {
        yield 'single-digit range' => ['5-8', 4, 8];
        yield 'two-digit start and end' => ['10-14', 9, 14];
        yield 'no position' => ['', null, null];
    }

    public function test_it_should_throw_UnsupportedCountryCodeException_for_the_branch_identifier_of_an_unsupported_country_code(): void
    {
        $this->expectException(UnsupportedCountryCodeException::class);

        (new Registry())->getBbanBranchIdentifierStartPos('AA');
    }

    public function test_it_should_return_the_release_of_the_bundled_registry(): void
    {
        self::assertSame(require dirname(__DIR__, 2).'/Resource/iban_registry_release.php', (new Registry())->release());
    }

    public function test_it_should_return_the_release_of_a_release_aware_loader(): void
    {
        $registry = new Registry(new class implements ReleaseAwareRegistryLoaderInterface {
            public function load(): array
            {
                return [];
            }

            public function release(): string
            {
                return '202001r86';
            }
        });

        self::assertSame('202001r86', $registry->release());
    }

    public function test_it_should_return_no_release_for_a_loader_that_is_not_release_aware(): void
    {
        $registry = new Registry(new class implements RegistryLoaderInterface {
            public function load(): array
            {
                return [];
            }
        });

        self::assertNull($registry->release());
    }
}
