<?php

/*
 * This file is part of the iban-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Iban\Validation\Swift;

use Iban\Validation\Swift\Exception\UnsupportedCountryCodeException;

/**
 * Provides access to the loaded data from the iban_registry text file provided by SWIFT.
 *
 * @author Jan Schädlich <mail@janschaedlich.de>
 *
 * @phpstan-import-type RegistryData from RegistryLoaderInterface
 */
final class Registry
{
    /**
     * @var RegistryData
     */
    private array $registry;

    private ?string $release;

    public function __construct(?RegistryLoaderInterface $registryLoader = null)
    {
        $registryLoader ??= new PhpRegistryLoader();

        $this->registry = $registryLoader->load();
        $this->release = $registryLoader instanceof ReleaseAwareRegistryLoaderInterface ? $registryLoader->release() : null;
    }

    /**
     * Returns the release of the SWIFT IBAN Registry the data comes from, e.g. "202609r103".
     *
     * Returns null if the registry loader does not implement ReleaseAwareRegistryLoaderInterface.
     */
    public function release(): ?string
    {
        return $this->release;
    }

    /**
     * Returns the country codes in the registry, in alphabetical order.
     *
     * @return list<string>
     */
    public function getCountryCodes(): array
    {
        // PHP turns numeric-string keys (e.g. from a custom loader) into integers.
        $countryCodes = array_map('strval', array_keys($this->registry));
        sort($countryCodes, \SORT_STRING);

        return $countryCodes;
    }

    public function isCountryAvailable(string $countryCode): bool
    {
        return array_key_exists($countryCode, $this->registry);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getCountryName(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['country_name']);
    }

    public function getIbanStructure(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['iban_structure']);
    }

    public function getBbanStructure(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['bban_structure']);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getIbanRegex(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['iban_regex']);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanRegex(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['bban_regex']);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanLength(string $countryCode): int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return intval($this->registry[$countryCode]['bban_length']);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getIbanLength(string $countryCode): int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return intval($this->registry[$countryCode]['iban_length']);
    }

    /**
     * Returns the 0-based offset of the bank identifier within the BBAN.
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanBankIdentifierStartPos(string $countryCode): int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        $position = $this->parsePosition($this->registry[$countryCode]['bank_identifier_position']);

        return null === $position ? 0 : $position[0] - 1;
    }

    /**
     * Returns the 1-based, inclusive end position of the bank identifier within the BBAN.
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanBankIdentifierEndPos(string $countryCode): int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        $position = $this->parsePosition($this->registry[$countryCode]['bank_identifier_position']);

        return null === $position ? $this->registry[$countryCode]['iban_length'] : $position[1];
    }

    /**
     * Returns the 0-based offset of the branch identifier within the BBAN, or null if the country has none.
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanBranchIdentifierStartPos(string $countryCode): ?int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        $position = $this->parsePosition($this->registry[$countryCode]['branch_identifier_position']);

        return null === $position ? null : $position[0] - 1;
    }

    /**
     * Returns the 1-based, inclusive end position of the branch identifier within the BBAN, or null if the country has none.
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getBbanBranchIdentifierEndPos(string $countryCode): ?int
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        $position = $this->parsePosition($this->registry[$countryCode]['branch_identifier_position']);

        return null === $position ? null : $position[1];
    }

    /**
     * Returns whether the registry marks the country's IBANs as part of SEPA, or null if the loaded data doesn't say.
     *
     * The flag is maintained by SWIFT on request of national bodies and can lag behind the European Payments Council,
     * which decides SEPA membership. It applies to the IBAN prefix; see getCountryCodeIncludes() for territories that
     * use it without being part of SEPA.
     *
     * @throws UnsupportedCountryCodeException
     */
    public function isSepaCountry(string $countryCode): ?bool
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return $this->registry[$countryCode]['sepa_country'] ?? null;
    }

    /**
     * Returns the territories that are part of SEPA under the country's IBAN prefix, as written in the registry
     * (e.g. "AX" for Finland, "Azores" and "Madeira" for Portugal), or null if the loaded data doesn't say.
     *
     * @return list<string>|null
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getSepaCountryAlsoIncludes(string $countryCode): ?array
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return $this->registry[$countryCode]['sepa_country_also_includes'] ?? null;
    }

    /**
     * Returns the other countries and territories that use the country's IBAN prefix, as written in the registry
     * (e.g. "IM", "JE", "GG" for the United Kingdom), or null if the loaded data doesn't say.
     *
     * @return list<string>|null
     *
     * @throws UnsupportedCountryCodeException
     */
    public function getCountryCodeIncludes(string $countryCode): ?array
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return $this->registry[$countryCode]['country_code_includes'] ?? null;
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getIbanElectronicFormatExample(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['iban_electronic_format_example']);
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    public function getIbanPrintFormatExample(string $countryCode): string
    {
        $this->guardAgainstUnsupportedCountryCode($countryCode);

        return strval($this->registry[$countryCode]['iban_print_format_example']);
    }

    /**
     * Parses a position like "2-6" into its 1-based start and end. Only the first range is used if there are several (e.g. "1-5 1-4").
     *
     * @return array{int, int}|null
     */
    private function parsePosition(string $position): ?array
    {
        if (1 !== preg_match('/^(\d+)-(\d+)/', $position, $matches)) {
            return null;
        }

        return [(int) $matches[1], (int) $matches[2]];
    }

    /**
     * @throws UnsupportedCountryCodeException
     */
    private function guardAgainstUnsupportedCountryCode(string $countryCode): void
    {
        if (!$this->isCountryAvailable($countryCode)) {
            throw new UnsupportedCountryCodeException($countryCode);
        }
    }
}
