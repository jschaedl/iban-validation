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

use Iban\Validation\Swift\PhpRegistryLoader;
use PHPUnit\Framework\TestCase;

final class PhpRegistryLoaderTest extends TestCase
{
    public function test_it_loads_the_registry_file(): void
    {
        $expected = require dirname(__DIR__, 2).'/Resource/iban_registry.php';

        self::assertSame($expected, (new PhpRegistryLoader())->load());
    }

    public function test_it_loads_the_release_file(): void
    {
        self::assertSame('202609r103', (new PhpRegistryLoader())->release());
    }

    public function test_the_release_matches_the_registry_file(): void
    {
        $registryFile = (string) file_get_contents(dirname(__DIR__, 2).'/Resource/iban_registry.php');

        self::assertStringContainsString(sprintf('iban_registry_%s.txt', (new PhpRegistryLoader())->release()), $registryFile);
    }

    public function test_it_returns_the_same_data_for_every_instance(): void
    {
        self::assertSame((new PhpRegistryLoader())->load(), (new PhpRegistryLoader())->load());
    }
}
