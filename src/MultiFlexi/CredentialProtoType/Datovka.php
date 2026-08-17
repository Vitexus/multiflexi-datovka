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

namespace MultiFlexi\CredentialProtoType;

/**
 * Czech Data Box (datová schránka / ISDS) credential prototype.
 *
 * @no-named-arguments
 */
class Datovka extends \MultiFlexi\CredentialProtoType implements \MultiFlexi\credentialTypeInterface, \MultiFlexi\checkableCredentialInterface
{
    public static string $logo = 'Datovka.svg';

    public function __construct()
    {
        parent::__construct();

        $loginField = new \MultiFlexi\ConfigField('LOGIN', 'string', _('Login'), _('Data box login name'));
        $loginField->setHint('abc123x')->setValue('');

        $passwordField = new \MultiFlexi\ConfigField('PASSWORD', 'password', _('Password'), _('Data box password, or certificate passphrase when Certificate File is set'));
        $passwordField->setValue('');

        $certFileField = new \MultiFlexi\ConfigField('CERT_FILE', 'string', _('Certificate File Path'), _('Path to a PEM client certificate + key for certificate-based login'));
        $certFileField->setHint('/etc/multiflexi/datovka.pem')->setValue('');

        $productionField = new \MultiFlexi\ConfigField('PRODUCTION', 'bool', _('Production Environment'), _('true = mojedatovaschranka.cz (live), false = czebox.cz (test)'));
        $productionField->setHint('false')->setValue('false');

        $databoxIdField = new \MultiFlexi\ConfigField('DATABOX_ID', 'string', _('Expected Data Box ID'), _('Optional: verify credentials authenticate as this data box ID'));
        $databoxIdField->setHint('wucb4dd')->setValue('');

        $this->configFieldsInternal->addField($loginField);
        $this->configFieldsInternal->addField($passwordField);
        $this->configFieldsInternal->addField($certFileField);
        $this->configFieldsInternal->addField($productionField);
        $this->configFieldsInternal->addField($databoxIdField);
    }

    public function load(int $credTypeId)
    {
        $loaded = parent::load($credTypeId);

        foreach ($this->configFieldsInternal->getFields() as $field) {
            $this->configFieldsProvided->addField($field);
        }

        return $loaded;
    }

    #[\Override]
    public function prepareConfigForm(): void
    {
    }

    public function name(): string
    {
        return _('Czech Data Box');
    }

    public function description(): string
    {
        return _('Credential type for connecting to the Czech Data Box (datová schránka / ISDS) information system');
    }

    public function uuid(): string
    {
        return '10dd640f-65fd-4b3d-bf0e-9b446bc28d65';
    }

    #[\Override]
    public function logo(): string
    {
        return self::$logo;
    }

    #[\Override]
    public function checkAvailability(): \MultiFlexi\CredentialCheckResult
    {
        if (!extension_loaded('soap')) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                _('PHP soap extension is not installed'),
                time(),
            );
        }

        $f = fn (string $c) => (string) ($this->configFieldsInternal->getFieldByCode($c)?->getValue() ?? '');
        $login      = $f('LOGIN');
        $password   = $f('PASSWORD');
        $certFile   = $f('CERT_FILE');
        $production = filter_var($f('PRODUCTION'), \FILTER_VALIDATE_BOOLEAN);
        $expectedId = $f('DATABOX_ID');
        $useCert    = $certFile !== '';

        if ($useCert && !is_readable($certFile)) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                sprintf(_('Certificate file not readable: %s'), $certFile),
                time(),
            );
        }

        if (!$useCert && ($login === '' || $password === '')) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                _('Set either Login+Password or Certificate File+Password'),
                time(),
            );
        }

        $dataBox = new \Defr\CzechDataBox\DataBox();

        if ($useCert) {
            $dataBox->loginWithCertificateAndPassword($certFile, $password, $production);
        } else {
            $dataBox->loginWithUsernameAndPassword($login, $password, $production);
        }

        // The library has no built-in timeout for its SOAP calls; bound the
        // socket ourselves so a dead/unreachable ISDS endpoint can't hang
        // this check indefinitely.
        $previousTimeout = ini_get('default_socket_timeout');
        ini_set('default_socket_timeout', '10');

        try {
            $ownerInfo = $dataBox->getSimpleApi()->getDataBoxInfo();
        } catch (\Defr\CzechDataBox\DataBoxException|\SoapFault $e) {
            return self::fromError($e->getMessage());
        } finally {
            ini_set('default_socket_timeout', $previousTimeout);
        }

        // getDbID() is documented as returning the WSDL `tIdDb` type, but the
        // library has no such class and the SOAP client deserializes it as a
        // plain scalar; cast defensively rather than trust the docblock.
        $dbId = (string) $ownerInfo->getDbID();

        if ($expectedId !== '' && $dbId !== $expectedId) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                sprintf(_('Credentials authenticate as data box %s, expected %s'), $dbId, $expectedId),
                time(),
                0,
                ['dbID' => $dbId],
            );
        }

        return new \MultiFlexi\CredentialCheckResult(
            \MultiFlexi\CredentialState::Available,
            '',
            time(),
            300,
            [
                _('Data box ID') => $dbId,
                _('Owner') => (string) ($ownerInfo->getFirmName() ?: trim($ownerInfo->getPnFirstName().' '.$ownerInfo->getPnLastName())),
            ],
        );
    }

    private static function fromError(string $message): \MultiFlexi\CredentialCheckResult
    {
        $msg = mb_strtolower($message);

        if (str_contains($msg, 'authentication required')) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                _('Authentication failed — check Login/Password or Certificate File/Password'),
                time(),
            );
        }

        if (str_contains($msg, 'no xml document') || str_contains($msg, 'ssl') || str_contains($msg, 'certificate')) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Misconfigured,
                sprintf(_('Data box login rejected: %s'), $message),
                time(),
            );
        }

        if (str_contains($msg, 'could not connect') || str_contains($msg, 'connection refused')
            || str_contains($msg, 'timed out') || str_contains($msg, 'could not resolve')
            || str_contains($msg, 'getaddrinfo') || str_contains($msg, 'error fetching http headers')) {
            return new \MultiFlexi\CredentialCheckResult(
                \MultiFlexi\CredentialState::Unavailable,
                sprintf(_('Cannot reach ISDS service: %s'), $message),
                time(),
                60,
            );
        }

        return new \MultiFlexi\CredentialCheckResult(
            \MultiFlexi\CredentialState::Unavailable,
            sprintf(_('Data box connection failed: %s'), $message),
            time(),
            60,
        );
    }
}
