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

    public function __construct(?RegistryLoaderInterface $registryLoader = null)
    {
        $this->registry = $registryLoader ? $registryLoader->load() : (new PhpRegistryLoader())->load();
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

        $position = $this->parseBankIdentifierPosition($countryCode);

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

        $position = $this->parseBankIdentifierPosition($countryCode);

        return null === $position ? $this->registry[$countryCode]['iban_length'] : $position[1];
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
    private function parseBankIdentifierPosition(string $countryCode): ?array
    {
        if (1 !== preg_match('/^(\d+)-(\d+)/', $this->registry[$countryCode]['bank_identifier_position'], $matches)) {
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
