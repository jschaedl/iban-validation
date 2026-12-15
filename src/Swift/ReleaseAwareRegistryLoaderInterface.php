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

/**
 * A registry loader that knows which release of the SWIFT IBAN Registry its data comes from.
 *
 * @author Jan Schädlich <mail@janschaedlich.de>
 */
interface ReleaseAwareRegistryLoaderInterface extends RegistryLoaderInterface
{
    /**
     * Returns the release of the SWIFT IBAN Registry, e.g. "202609r103".
     */
    public function release(): string;
}
