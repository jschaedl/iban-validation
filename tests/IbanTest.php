<?php

/*
 * This file is part of the iban-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Iban\Validation\Tests;

use Iban\Validation\Iban;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IbanTest extends TestCase
{
    #[DataProvider('ibanProvider')]
    public function test_iban_creation(
        string $iban,
        string $expectedCountryCode,
        string $expectedChecksum,
        string $expectedBban,
        string $expectedBbanBankIdentifier,
        string $expectedFormatElectronic,
        string $expectedFormatPrint,
        string $expectedFormatAnonymized,
    ): void {
        $iban = new Iban($iban);

        self::assertEquals($expectedCountryCode, $iban->countryCode());
        self::assertEquals($expectedChecksum, $iban->checksum());
        self::assertEquals($expectedBban, $iban->bban());
        self::assertEquals($expectedBbanBankIdentifier, $iban->bbanBankIdentifier());

        self::assertEquals($expectedFormatElectronic, $iban->format(Iban::FORMAT_ELECTRONIC));
        self::assertEquals($expectedFormatPrint, $iban->format(Iban::FORMAT_PRINT));
        self::assertEquals($expectedFormatAnonymized, $iban->format(Iban::FORMAT_ANONYMIZED));
    }

    public static function ibanProvider(): iterable
    {
        yield [
            'IBAN DE45 5005 0201 1241 5398 70',
            'DE',
            '45',
            '500502011241539870',
            '50050201',
            'DE45500502011241539870',
            'DE45 5005 0201 1241 5398 70',
            'XXXXXXXXXXXXXXXXXX9870',
        ];

        yield [
            'IBAN CH45 5005 0201 1241 5398 7',
            'CH',
            '45',
            '50050201124153987',
            '50050',
            'CH4550050201124153987',
            'CH45 5005 0201 1241 5398 7',
            'XXXXXXXXXXXXXXXXX3987',
        ];

        yield [
            'ST68000200010192194210112',
            'ST',
            '68',
            '000200010192194210112',
            '0002',
            'ST68000200010192194210112',
            'ST68 0002 0001 0192 1942 1011 2',
            'XXXXXXXXXXXXXXXXXXXXX0112',
        ];

        yield 'bank identifier not at the start of the BBAN' => [
            'IT60X0542811101000000123456',
            'IT',
            '60',
            'X0542811101000000123456',
            '05428',
            'IT60X0542811101000000123456',
            'IT60 X054 2811 1010 0000 0123 456',
            'XXXXXXXXXXXXXXXXXXXXXXX3456',
        ];

        yield [
            'PL61109010140000071219812874',
            'PL',
            '61',
            '109010140000071219812874',
            '10901014',
            'PL61109010140000071219812874',
            'PL61 1090 1014 0000 0712 1981 2874',
            'XXXXXXXXXXXXXXXXXXXXXXXX2874',
        ];

        yield [
            'SC18SSCB11010000000000001497USD',
            'SC',
            '18',
            'SSCB11010000000000001497USD',
            'SSCB11',
            'SC18SSCB11010000000000001497USD',
            'SC18 SSCB 1101 0000 0000 0000 1497 USD',
            'XXXXXXXXXXXXXXXXXXXXXXXXXXX7USD',
        ];
    }

    #[DataProvider('bbanBankIdentifierProvider')]
    public function test_bban_bank_identifier(string $iban, string $expectedBbanBankIdentifier): void
    {
        self::assertSame($expectedBbanBankIdentifier, (new Iban($iban))->bbanBankIdentifier());
    }

    public static function bbanBankIdentifierProvider(): iterable
    {
        yield 'DE, starts at 1' => ['DE89370400440532013000', '37040044'];
        yield 'IT, starts at 2' => ['IT60X0542811101000000123456', '05428'];
        yield 'SM, starts at 2' => ['SM86U0322509800000000270100', '03225'];
        yield 'SK' => ['SK3112000000198742637541', '1200'];
        yield 'JO' => ['JO94CBJO0010000000000131000302', 'CBJO'];
        yield 'TR' => ['TR330006100519786457841326', '00061'];
        yield 'BR, alphanumeric bank identifier (r103)' => ['BR6699999A03000010009795493C1', '99999A03'];
    }

    /**
     * Guards against registry data where the bank identifier position and pattern contradict each other.
     */
    #[DataProvider('registryCountryProvider')]
    public function test_bban_bank_identifier_matches_the_registry_pattern(string $countryCode, string $exampleIban, string $bankIdentifierRegex): void
    {
        self::assertMatchesRegularExpression($bankIdentifierRegex, (new Iban($exampleIban))->bbanBankIdentifier(), $countryCode);
    }

    #[DataProvider('bbanBranchIdentifierProvider')]
    public function test_bban_branch_identifier(string $iban, ?string $expectedBbanBranchIdentifier): void
    {
        self::assertSame($expectedBbanBranchIdentifier, (new Iban($iban))->bbanBranchIdentifier());
    }

    public static function bbanBranchIdentifierProvider(): iterable
    {
        yield 'AD' => ['AD1200012030200359100100', '2030'];
        yield 'IT, after the bank identifier' => ['IT60X0542811101000000123456', '11101'];
        yield 'GB' => ['GB29NWBK60161331926819', '601613'];
        yield 'DE has no branch identifier' => ['DE89370400440532013000', null];
    }

    /**
     * Guards against registry data where the branch identifier position and pattern contradict each other.
     */
    #[DataProvider('registryCountryWithBranchIdentifierProvider')]
    public function test_bban_branch_identifier_matches_the_registry_pattern(string $countryCode, string $exampleIban, string $branchIdentifierRegex): void
    {
        self::assertMatchesRegularExpression($branchIdentifierRegex, (string) (new Iban($exampleIban))->bbanBranchIdentifier(), $countryCode);
    }

    public static function registryCountryWithBranchIdentifierProvider(): iterable
    {
        foreach (require dirname(__DIR__).'/Resource/iban_registry.php' as $countryCode => $country) {
            if ('' !== $country['branch_identifier_position']) {
                yield $countryCode => [$countryCode, $country['iban_electronic_format_example'], $country['branch_identifier_regex']];
            }
        }
    }

    public static function registryCountryProvider(): iterable
    {
        foreach (require dirname(__DIR__).'/Resource/iban_registry.php' as $countryCode => $country) {
            yield $countryCode => [$countryCode, $country['iban_electronic_format_example'], $country['bank_identifier_regex']];
        }
    }
}
