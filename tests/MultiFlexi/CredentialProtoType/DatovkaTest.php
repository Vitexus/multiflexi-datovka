<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Test\MultiFlexi\CredentialProtoType;

use MultiFlexi\CredentialProtoType\Datovka;
use MultiFlexi\CredentialState;
use PHPUnit\Framework\TestCase;

class DatovkaTest extends TestCase
{
    public function testName(): void
    {
        $this->assertNotEmpty((new Datovka())->name());
    }

    public function testDescription(): void
    {
        $this->assertNotEmpty((new Datovka())->description());
    }

    public function testUuid(): void
    {
        $uuid = (new Datovka())->uuid();
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $uuid,
        );
    }

    public function testLogo(): void
    {
        $this->assertSame('Datovka.svg', (new Datovka())->logo());
    }

    public function testCheckAvailabilityWithoutCredentialsIsMisconfigured(): void
    {
        $prototype = new Datovka();
        $result    = $prototype->checkAvailability();

        $this->assertSame(CredentialState::Misconfigured, $result->state);
    }

    public function testCheckAvailabilityWithUnreadableCertificateIsMisconfigured(): void
    {
        $prototype = new Datovka();
        $prototype->fieldsInternal()->getFieldByCode('CERT_FILE')->setValue('/nonexistent/datovka.pem');

        $result = $prototype->checkAvailability();

        $this->assertSame(CredentialState::Misconfigured, $result->state);
    }
}
