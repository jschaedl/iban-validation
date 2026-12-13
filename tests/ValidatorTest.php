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

use Iban\Validation\Exception\InvalidChecksumException;
use Iban\Validation\Exception\InvalidFormatException;
use Iban\Validation\Exception\InvalidLengthException;
use Iban\Validation\Iban;
use Iban\Validation\Swift\Exception\UnsupportedCountryCodeException;
use Iban\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator([
            'violation.unsupported_country' => 'unsupported_country',
            'violation.invalid_length' => 'invalid_length',
            'violation.invalid_format' => 'invalid_format',
            'violation.invalid_checksum' => 'invalid_checksum',
        ]);
    }

    public static function validIbanDataProvider(): iterable
    {
        yield ['AD1200012030200359100100'];
        yield ['AE070331234567890123456'];
        yield ['AL47212110090000000235698741'];
        yield ['AT611904300234573201'];
        yield ['AZ21NABZ00000000137010001944'];
        yield ['BA391290079401028494'];
        yield ['BE68539007547034'];
        yield ['BG80BNBG96611020345678'];
        yield ['BH67BMAG00001299123456'];
        yield ['BI4210000100010000332045181'];
        yield ['BR1800360305000010009795493C1'];
        yield ['BR6699999A03000010009795493C1'];
        yield ['BY13NBRB3600900000002Z00AB00'];
        yield ['CH9300762011623852957'];
        yield ['CR05015202001026284066'];
        yield ['CY17002001280000001200527600'];
        yield ['CZ6508000000192000145399'];
        yield ['DE89370400440532013000'];
        yield ['DJ2100010000000154000100186'];
        yield ['DK5000400440116243'];
        yield ['DO28BAGR00000001212453611324'];
        yield ['EE382200221020145685'];
        yield ['EG380019000500000000263180002'];
        yield ['ES9121000418450200051332'];
        yield ['FI2112345600000785'];
        yield ['FK88SC123456789012'];
        yield ['FO6264600001631634'];
        yield ['FR1420041010050500013M02606'];
        yield ['GB29NWBK60161331926819'];
        yield ['GE29NB0000000101904917'];
        yield ['GI75NWBK000000007099453'];
        yield ['GL8964710001000206'];
        yield ['GR1601101250000000012300695'];
        yield ['GT82TRAJ01020000001210029690'];
        yield ['HN88CABF00000000000250005469'];
        yield ['HR1210010051863000160'];
        yield ['HU42117730161111101800000000'];
        yield ['IE29AIBK93115212345678'];
        yield ['IL620108000000099999999'];
        yield ['IQ98NBIQ850123456789012'];
        yield ['IS140159260076545510730339'];
        yield ['IT60X0542811101000000123456'];
        yield ['JO94CBJO0010000000000131000302'];
        yield ['KW81CBKU0000000000001234560101'];
        yield ['KZ86125KZT5004100100'];
        yield ['LB62099900000001001901229114'];
        yield ['LC55HEMM000100010012001200023015'];
        yield ['LI21088100002324013AA'];
        yield ['LT121000011101001000'];
        yield ['LU280019400644750000'];
        yield ['LV80BANK0000435195001'];
        yield ['LY83002048000020100120361'];
        yield ['MC5811222000010123456789030'];
        yield ['MD24AG000225100013104168'];
        yield ['ME25505000012345678951'];
        yield ['MK07250120000058984'];
        yield ['MN121234123456789123'];
        yield ['MR1300020001010000123456753'];
        yield ['MT84MALT011000012345MTLCAST001S'];
        yield ['MU17BOMM0101101030300200000MUR'];
        yield ['NI45BAPR00000013000003558124'];
        yield ['NL91ABNA0417164300'];
        yield ['NO9386011117947'];
        yield ['OM810180000001299123456'];
        yield ['PK36SCBL0000001123456702'];
        yield ['PL61109010140000071219812874'];
        yield ['PS92PALS000000000400123456702'];
        yield ['PT50000201231234567890154'];
        yield ['QA58DOHB00001234567890ABCDEFG'];
        yield ['RO49AAAA1B31007593840000'];
        yield ['RS35260005601001611379'];
        yield ['RU0304452522540817810538091310419'];
        yield ['SA0380000000608010167519'];
        yield ['SC18SSCB11010000000000001497USD'];
        yield ['SD2129010501234001'];
        yield ['SE4550000000058398257466'];
        yield ['SI56263300012039086'];
        yield ['SK3112000000198742637541'];
        yield ['SM86U0322509800000000270100'];
        yield ['SO211000001001000100141'];
        yield ['ST23000100010051845310146'];
        yield ['SV62CENR00000000000000700025'];
        yield ['TL380080012345678910157'];
        yield ['TN5910006035183598478831'];
        yield ['TR330006100519786457841326'];
        yield ['UA213223130000026007233566001'];
        yield ['VA59001123000012345678'];
        yield ['VG96VPVG0000012345678901'];
        yield ['XK051212012345678906'];
        yield ['YE15CBYE0001018861234567891234'];
    }

    #[DataProvider('validIbanDataProvider')]
    public function test_valid_ibans(string $iban): void
    {
        self::assertTrue(
            $this->validator->validate(new Iban($iban)),
            sprintf('Iban should be valid, violations: %s', implode(' ', $this->validator->getViolations()))
        );
    }

    public static function invalidIbanDataProvider()
    {
        yield ['AD1200012030200359100120'];
        yield ['AT611904300234573221'];
        yield ['BA39129007940028494'];
        yield ['BE685390047034'];
        yield ['VG611904300234573201'];
        yield ['ST68000200010192194210112'];
        yield ['MCBKCWCU25727002'];
    }

    #[DataProvider('invalidIbanDataProvider')]
    public function test_invalid_ibans($iban): void
    {
        self::assertFalse(
            $this->validator->validate(new Iban($iban))
        );
    }

    #[DataProvider('invalidIbanDataProvider')]
    public function test_validate_throws_RuntimeException_on_invalid_ibans($iban): void
    {
        $this->expectException(\RuntimeException::class);

        $this->validator->validate(new Iban($iban), throw: true);
    }

    public function test_it_should_validate_an_iban_by_passing_object_of_instance_Iban(): void
    {
        self::assertTrue(
            $this->validator->validate(new Iban('DE89370400440532013000'))
        );
    }

    public function test_it_should_validate_an_iban_by_passing_an_iban_as_string(): void
    {
        self::assertTrue(
            $this->validator->validate('DE89370400440532013000')
        );
    }

    public function test_iban_validation_results_in_unsupported_country_code(): void
    {
        $isValid = $this->validator->validate(new Iban('ZZ89 3704 0044 0532 0130 00'));
        $violations = $this->validator->getViolations();

        self::assertFalse($isValid);
        self::assertCount(1, $violations);
        self::assertContains('unsupported_country', $violations);
    }

    public function test_iban_validation_results_in_UnsupportedCountryCodeException(): void
    {
        $this->expectException(UnsupportedCountryCodeException::class);

        $this->validator->validate(new Iban('ZZ89 3704 0044 0532 0130 00'), throw: true);
        $violations = $this->validator->getViolations();

        self::assertCount(1, $violations);
        self::assertContains('unsupported_country', $violations);
    }

    public function test_iban_validation_results_in_invalid_length(): void
    {
        $isValid = $this->validator->validate(new Iban('DE89 3704 0044 0530 7877 089'));
        $violations = $this->validator->getViolations();

        self::assertFalse($isValid);
        self::assertCount(3, $violations);
        self::assertContains('invalid_length', $violations);
        self::assertContains('invalid_format', $violations);
        self::assertContains('invalid_checksum', $violations);
    }

    public function test_iban_validation_results_in_InvalidLengthException(): void
    {
        $this->expectException(InvalidLengthException::class);

        $this->validator->validate(new Iban('DE89 3704 0044 0530 7877 089'), throw: true);
    }

    public function test_iban_validation_results_in_invalid_format(): void
    {
        $isValid = $this->validator->validate(new Iban('DE89 3704 0044 053A 013B 00'));
        $violations = $this->validator->getViolations();

        self::assertFalse($isValid);
        self::assertCount(2, $violations);
        self::assertContains('invalid_format', $violations);
        self::assertContains('invalid_checksum', $violations);
    }

    public function test_iban_validation_results_in_InvalidFormatException(): void
    {
        $this->expectException(InvalidFormatException::class);

        $this->validator->validate(new Iban('DE89 3704 0044 053A 013B 00'), throw: true);
    }

    public function test_iban_validation_results_in_invalid_checksum(): void
    {
        $isValid = $this->validator->validate(new Iban('DE90 3704 0044 0532 0130 00'));
        $violations = $this->validator->getViolations();

        self::assertFalse($isValid);
        self::assertCount(1, $violations);
        self::assertContains('invalid_checksum', $violations);
    }

    public function test_iban_validation_results_in_InvalidChecksumException(): void
    {
        $this->expectException(InvalidChecksumException::class);

        $this->validator->validate(new Iban('DE90 3704 0044 0532 0130 00'), throw: true);
    }

    public function test_invalid_checksum_exception_names_the_checksum_that_validates(): void
    {
        try {
            $this->validator->validate(new Iban('DE90 3704 0044 0532 0130 00'), throw: true);
            self::fail('expected InvalidChecksumException');
        } catch (InvalidChecksumException $exception) {
            self::assertSame('89', $exception->getValidChecksum());
        }

        try {
            $this->validator->validate(new Iban('SA0080000000608010167519'), throw: true);
            self::fail('expected InvalidChecksumException');
        } catch (InvalidChecksumException $exception) {
            self::assertSame('03', $exception->getValidChecksum());
        }
    }

    /**
     * Check digits 00, 01 and 99 are congruent mod 97 to 97, 98 and 02, but ISO 13616 only allows 02-98.
     */
    public static function checksumAliasDataProvider(): iterable
    {
        yield 'alias 99 of 02' => ['DE99370400440000000024', 'DE02370400440000000024'];
        yield 'alias 01 of 98' => ['DE01370400440000000042', 'DE98370400440000000042'];
        yield 'alias 00 of 97' => ['DE00370400440000000060', 'DE97370400440000000060'];
    }

    #[DataProvider('checksumAliasDataProvider')]
    public function test_iban_validation_rejects_checksum_aliases(string $aliasIban, string $validIban): void
    {
        self::assertTrue($this->validator->validate(new Iban($validIban)));

        try {
            $this->validator->validate(new Iban($aliasIban), throw: true);
            self::fail('expected InvalidChecksumException');
        } catch (InvalidChecksumException $exception) {
            self::assertSame(substr($validIban, 2, 2), $exception->getValidChecksum());
        }
    }

    public function test_validations_are_cleared_before_next_validation(): void
    {
        $isValid = $this->validator->validate(new Iban('DE89 3704 0044 053A 013B 00'));

        self::assertFalse($isValid);

        $isValid = $this->validator->validate(new Iban('AD1200012030200359100100'));

        self::assertTrue($isValid);
    }
}
