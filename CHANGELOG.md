# CHANGELOG

## [Version 3.2.0](https://github.com/jschaedl/iban-validation/releases/tag/v3.2.0)

Released on December 16th 2026

3.2.0 lists the countries of the SWIFT IBAN Registry and adds its SEPA information. It is backwards compatible with 3.1.0; custom registry loaders keep working, the new methods return `null` for data they don't provide.

### Added

* `Registry::isSepaCountry()`, `Registry::getSepaCountryAlsoIncludes()` and `Registry::getCountryCodeIncludes()`, and the same on `CountryInfo`, return the SEPA information of the SWIFT IBAN Registry: whether a country's IBANs are part of SEPA, the territories that are part of SEPA under its IBAN prefix, and the territories that use its IBAN prefix. Entries are ISO 3166 codes (a note like "MF (French part)" becomes "MF"), except for territories without a code of their own, which the registry names (e.g. "Azores"). They return `null` for custom registry loaders that don't provide this data, or provide it with the wrong type. The flag follows the registry, which can lag behind the European Payments Council (see the README). In https://github.com/jschaedl/iban-validation/pull/162. Thanks to [@jschaedl](https://github.com/jschaedl)!
* `Registry::getCountryCodes()` returns the country codes in the registry, in alphabetical order, in https://github.com/jschaedl/iban-validation/pull/161. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Changed

* `swift.php` also reads the rows "SEPA country", "SEPA country also includes" and "Country code includes other countries/territories", and now matches row labels exactly instead of by substring ("SEPA country" is also the start of "SEPA country also includes"), ignoring non-breaking spaces, repeated whitespace and a trailing footnote marker. It stops with an error if a row has fewer columns than there are countries, e.g. because a cell contains a line break. The registry data for 202609r103 is regenerated with the new fields; all existing values are unchanged. In https://github.com/jschaedl/iban-validation/pull/162. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 3.1.0](https://github.com/jschaedl/iban-validation/releases/tag/v3.1.0)

Released on December 15th 2026

3.1.0 adds access to the branch identifier and to the release of the SWIFT IBAN Registry. It is backwards compatible with 3.0.0; the only change in usage is to `swift.php`, which is not part of the installed package.

### Added

* `Iban::bbanBranchIdentifier()` returns the branch identifier, or `null` if the country's IBANs have none. `Registry::getBbanBranchIdentifierStartPos()` and `Registry::getBbanBranchIdentifierEndPos()` return its position within the BBAN, in https://github.com/jschaedl/iban-validation/pull/157. Thanks to [@jschaedl](https://github.com/jschaedl)!
* `Registry::release()` returns the release of the SWIFT IBAN Registry in use, e.g. `202609r103`. Custom registry loaders can provide it by implementing the new `ReleaseAwareRegistryLoaderInterface`; otherwise `release()` returns `null`. In https://github.com/jschaedl/iban-validation/pull/157. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Changed

* `swift.php`, the script that generates the registry data, reads the release from the name of the SWIFT file (`iban_registry_<release>.txt`) and writes `Resource/iban_registry.php`, `Resource/iban_registry_<release>.php` and `Resource/iban_registry_release.php` itself instead of printing to stdout. Usage: `php swift.php path/to/iban_registry_<release>.txt`, or `make VERSION=<release> iban-registry-update`. In https://github.com/jschaedl/iban-validation/pull/157. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 3.0.0](https://github.com/jschaedl/iban-validation/releases/tag/v3.0.0)

Released on December 13th 2026

3.0.0 includes all changes from [2.8.0](#version-280). Compared to 2.8.0, only the supported PHP versions change: 3.0.0 supports PHP 8.2 to 8.6. 2.8.0 is the last release of the 2.x series.

### Removed

* Dropped support for PHP 8.0, in https://github.com/jschaedl/iban-validation/pull/120. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Dropped support for PHP 8.1, which reached end of life on December 31st 2025, in https://github.com/jschaedl/iban-validation/pull/146. Thanks to [@joostdebruijn](https://github.com/joostdebruijn)!

### Added

* Added support for PHP 8.6, in https://github.com/jschaedl/iban-validation/pull/147. Thanks to [@joostdebruijn](https://github.com/joostdebruijn) and [@tlamy](https://github.com/tlamy)!

### Updated

* Updated PHPUnit to 11.5, in https://github.com/jschaedl/iban-validation/pull/143 and https://github.com/jschaedl/iban-validation/pull/146. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Added the missing types to `Validator`, so static analysis runs at level max without ignore rules, and moved the coding standards and static analysis CI jobs to PHP 8.5, in https://github.com/jschaedl/iban-validation/pull/148. Thanks to [@jschaedl](https://github.com/jschaedl) and [@joostdebruijn](https://github.com/joostdebruijn)!

---

## [Version 2.8.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.8.0)

Released on December 13th 2026

This is the last release of the 2.x series. Future development continues in 3.x.

### Changed

* IBANs with the check digits `00`, `01` or `99` are now rejected. They are congruent mod 97 to `97`, `98` and `02` and were accepted before, but ISO 13616 only allows check digits from `02` to `98`. Backported from 3.x in https://github.com/jschaedl/iban-validation/pull/141. Thanks to [@SashaMIT](https://github.com/SashaMIT)!
* The registry file is loaded only once per process instead of once per `Iban`, `Validator` and `CountryInfo` object. This mainly speeds up CLI usage without opcache, in https://github.com/jschaedl/iban-validation/pull/138. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Fixed

* `InvalidChecksumException::getValidChecksum()` now returns the checksum that makes the IBAN valid, zero-padded to two digits, in https://github.com/jschaedl/iban-validation/pull/141. Thanks to [@SashaMIT](https://github.com/SashaMIT)!
* `Iban::bbanBankIdentifier()` returned too many characters when the bank identifier does not start at the beginning of the BBAN (e.g. Italy, San Marino), in https://github.com/jschaedl/iban-validation/pull/136. Reported in https://github.com/jschaedl/iban-validation/issues/130. Thanks to [@absolutoffice](https://github.com/absolutoffice)!
* Fixed error handling and parsing in `swift.php`, the script that generates the registry data, in https://github.com/jschaedl/iban-validation/pull/139. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Updated

* Updated iban registry to version 101: added Honduras and Yemen and corrected the bank identifier data of many countries, in https://github.com/jschaedl/iban-validation/pull/126. Thanks to [@kiesiu](https://github.com/kiesiu)!
* Updated iban registry to version 103: Brazilian bank identifiers and account types can now be alphanumeric, in https://github.com/jschaedl/iban-validation/pull/144. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Updated PHPStan to 2.x, GitHub Actions and the development tools, in https://github.com/jschaedl/iban-validation/pull/133 and https://github.com/jschaedl/iban-validation/pull/140. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.7.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.7.0)

Released on December 2nd 2025

### Added

* Added support for Symfony 8. Thanks to [@Vincentv92](https://github.com/Vincentv92)!

---

## [Version 2.6.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.6.0)

Released on July 29th 2025

### Added

* Added support for PHP 8.5 in pipeline. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.5.1](https://github.com/jschaedl/iban-validation/releases/tag/v2.5.1)

Released on December 2nd 2024

### Updated

* Upgraded dependencies and fixed code style. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.5.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.5.0)

Released on November 24th 2024

### Added

* Added support for PHP 8.4. Thanks to [@joostdebruijn](https://github.com/joostdebruijn)!

---

## [Version 2.4.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.4.0)

Released on March 3rd 2024

### Updated

* Updated iban registry to version 96. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.3.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.3.0)

Released on November 30th 2023

### Added

* Added support for symfony/option-resolver version `^7`. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.2.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.2.0)

Released on November 23rd 2023

### Added

* Added support for PHP 8.3. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.1.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.1.0)

Released on October 21st 2023

### Updated

* Updated iban registry to version 95. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 2.0.1](https://github.com/jschaedl/iban-validation/releases/tag/v2.0.1)

Released on June 5th 2023

### Fixed

* Fixed https://github.com/jschaedl/iban-validation/issues/103. Thanks to [@jacekkarczmarczyk](https://github.com/jacekkarczmarczyk)!

---

## [Version 2.0.0](https://github.com/jschaedl/iban-validation/releases/tag/v2.0.0)

Released on December 12th 2022

### Updated

* Updated iban registry to version 92 in https://github.com/jschaedl/iban-validation/issues/79. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Changed

* Made `RegexConverter` final. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Made `Registry` final. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Made `CountryInfo` final. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Made `Validator` final. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Made `Iban` final. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Introduced second argument to `Validator::validate(string|Iban $iban, bool $throw = false)`. Thanks to [@jschaedl](https://github.com/jschaedl)!
```php
$validator = new Validator();

try {
    $validator->validate(new Iban('DE89 3704 0044 0532 0130 00'), throw: true);
} catch (Exception $exception) {
    // ...
}
```

### Removed

* Removed class `RegistryLoader`, you should implement the `RegistryLoaderInterface` for custom Loaders instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `Iban::getCountryCode()`, use `Iban::countryCode()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `Iban::getChecksum()`, use `Iban::checksum()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `Iban::getBban()`, use `Iban::bban()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `Iban::getBbanBankIdentifier()`, use `Iban::bbanBankIdentifier()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `CountryInfo::getBbanBankIdentifierStartPos()`. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed method `CountryInfo::getBbanBankIdentifierEndPos()`. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Dropped support for PHP `<8`. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed all composer dev dependencies. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Removed symfony/yaml dependency. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Dropped support for symfony/options-resolver `3.4`. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.8.4](https://github.com/jschaedl/iban-validation/releases/tag/v1.8.4)

Released on December 12th 2022

This is the last bugfix version of major version `1`. Please upgrade to version `2.0.0`.

---

## [Version 1.8.3](https://github.com/jschaedl/iban-validation/releases/tag/v1.8.3)

Released on December 9th 2022

### Fixed

* Fixed https://github.com/jschaedl/iban-validation/issues/77. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.8.2](https://github.com/jschaedl/iban-validation/releases/tag/v1.8.2)

Released on March 7th 2022

[![StandWithUkraine](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/badges/StandWithUkraine.svg)](https://github.com/vshymanskyy/StandWithUkraine/blob/main/docs/README.md)

[![SWUbanner](https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/banner2-direct.svg)](https://github.com/vshymanskyy/StandWithUkraine/blob/main/docs/README.md)

---

## [Version 1.8.1](https://github.com/jschaedl/iban-validation/releases/tag/v1.8.1)

Released on December 8th 2021

### Changed

* Deprecated the usage of class `RegistryLoader`, you should implement the `RegistryLoaderInterface` for custom Loaders. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Fixed

* Fixed https://github.com/jschaedl/iban-validation/issues/67. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.8.0](https://github.com/jschaedl/iban-validation/releases/tag/v1.8.0)

Released on December 6th 2021

### Changed

* Removed symfony/yaml dependency and loaded Swift registry data as PHP array to improve performance. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Added support for symfony/option-resolver version `^6`. Thanks to [@Philipp91](https://github.com/Philipp91)!

### Updated

* Updated iban registry to version 88. Thanks to [@jschaedl](https://github.com/jschaedl)!
    * IBANs for Libya can now be validated.

### Fixed

* Fixed README.md. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.7.0](https://github.com/jschaedl/iban-validation/releases/tag/v1.7.0)

Released on December 3rd 2020

### Changed

* `Registry::isCountryAvailable()` is supposed to be private, you should not rely on it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* `Iban::getNormalizedIban()` is supposed to be private, use `Iban::format()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `RegexConverter` as `@internal`, you should not rely on it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `RegexConverter` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `Registry` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `RegistryLoader` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `CountryInfo` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `Validator` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Marked `Iban` as `@final`, you should not extend it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Changed the PHP version constraint to `>=7.1` to allow PHP 8. Thanks to [@chris-doehring](https://github.com/chris-doehring)!

### Deprecated

* Deprecated method `Iban::getCountryCode()`, use `Iban::countryCode()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Deprecated method `Iban::getChecksum()`, use `Iban::checksum()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Deprecated method `Iban::getBban()`, use `Iban::bban()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Deprecated method `Iban::getBbanBankIdentifier()`, use `Iban::bbanBankIdentifier()` instead. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Deprecated method `CountryInfo::getBbanBankIdentifierStartPos()`, you should not rely on it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!
* Deprecated method `CountryInfo::getBbanBankIdentifierEndPos()`, you should not rely on it anymore. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.6](https://github.com/jschaedl/iban-validation/releases/tag/v1.6)

Released on May 5th 2020

### Added

* Added checksum reporting in `InvalidChecksumException`. Thanks to [@tugrul](https://github.com/tugrul)!

### Updated

* Updated iban registry to version 86. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.5](https://github.com/jschaedl/iban-validation/releases/tag/v1.5)

Released on February 5th 2020

### Fixed

* Properly fail on non-numeric country codes. Thanks to [@xabbuh](https://github.com/xabbuh)!

---

## [Version 1.4](https://github.com/jschaedl/iban-validation/releases/tag/v1.4)

Release on November 25th 2019

### Added

* Added Symfony 5.0 support. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.3](https://github.com/jschaedl/iban-validation/releases/tag/v1.3)

Release on April 27th 2019

### Fixed

* Set correct scale for bcmod function. Thanks to [@CodeDuck42](https://github.com/CodeDuck42)!

### Updated

* Updated iban registry. Thanks to [@jschaedl](https://github.com/jschaedl)

---

## [Version 1.2](https://github.com/jschaedl/iban-validation/releases/tag/v1.2)

Released on December 14th 2018

### Changed

* Changed minimum version for yaml and option-resolver component to ^3.4|^4.1. Thanks to [@jschaedl](https://github.com/jschaedl)!

### Updated

* Updated iban registry file to version 80. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.1](https://github.com/jschaedl/iban-validation/releases/tag/v1.1)

Released on September 14th 2018

### Added

* Added `FORMAT_ANONYMIZED` IBAN format: `$iban->format(Iban::FORMAT_ANONYMIZED)`. Thanks to [@jschaedl](https://github.com/jschaedl)!

---

## [Version 1.0](https://github.com/jschaedl/iban-validation/releases/tag/v1.0)

Initial release on August 19th 2018
