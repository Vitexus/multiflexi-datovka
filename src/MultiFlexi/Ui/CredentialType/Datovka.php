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

namespace MultiFlexi\Ui\CredentialType;

/**
 * Czech Data Box credential UI form with live connection test.
 *
 * Uses Defr\CzechDataBox\DataBox (dfridrich/czech-data-box) so that the
 * credential check exercises exactly the same code path the applications
 * will use.
 *
 * @author Vitex <info@vitexsoftware.cz>
 */
class Datovka extends \MultiFlexi\Ui\CredentialFormHelperPrototype
{
    public function finalize(): void
    {
        $fields     = $this->credential->getFields();
        $login      = (string) ($fields->getFieldByCode('LOGIN')?->getValue()      ?? '');
        $certFile   = (string) ($fields->getFieldByCode('CERT_FILE')?->getValue()  ?? '');
        $production = filter_var($fields->getFieldByCode('PRODUCTION')?->getValue() ?? false, \FILTER_VALIDATE_BOOLEAN);

        $infoPanel = new \Ease\TWB4\Panel(_('Data Box Connection'), 'default');
        $infoList  = new \Ease\Html\DlTag(null, ['class' => 'row']);

        $infoList->addItem(new \Ease\Html\DtTag(_('Environment'), ['class' => 'col-sm-4']));
        $infoList->addItem(new \Ease\Html\DdTag(
            $production ? _('production (mojedatovaschranka.cz)') : _('test (czebox.cz)'),
            ['class' => 'col-sm-8'],
        ));

        $infoList->addItem(new \Ease\Html\DtTag(_('Auth mode'), ['class' => 'col-sm-4']));
        $infoList->addItem(new \Ease\Html\DdTag(
            $certFile !== '' ? _('certificate') : _('login/password'),
            ['class' => 'col-sm-8'],
        ));

        if ($login !== '') {
            $infoList->addItem(new \Ease\Html\DtTag(_('Login'), ['class' => 'col-sm-4']));
            $infoList->addItem(new \Ease\Html\DdTag($login, ['class' => 'col-sm-8']));
        }

        $infoPanel->addItem($infoList);
        $this->addItem($infoPanel);

        /** @var \MultiFlexi\CredentialProtoType\Datovka $prototype */
        $prototype = $this->credential->getCredentialType()->getPrototype();
        $result    = $prototype->checkAvailability();

        $styleMap = [
            \MultiFlexi\CredentialState::Available->value     => 'success',
            \MultiFlexi\CredentialState::Degraded->value      => 'warning',
            \MultiFlexi\CredentialState::Unavailable->value   => 'danger',
            \MultiFlexi\CredentialState::Misconfigured->value => 'danger',
            \MultiFlexi\CredentialState::Unknown->value       => 'info',
        ];
        $style = $styleMap[$result->state->value] ?? 'info';

        $alertText = $result->message !== '' ? $result->message : _('Data box connection successful');
        $this->addItem(new \Ease\TWB4\Alert($style, $alertText));

        if ($result->details) {
            $detailsPanel = new \Ease\TWB4\Panel(_('Data Box Info'), $style);
            $detailsList  = new \Ease\Html\DlTag(null, ['class' => 'row']);

            foreach ($result->details as $key => $value) {
                $detailsList->addItem(new \Ease\Html\DtTag((string) $key, ['class' => 'col-sm-4']));
                $detailsList->addItem(new \Ease\Html\DdTag((string) $value, ['class' => 'col-sm-8']));
            }

            $detailsPanel->addItem($detailsList);
            $this->addItem($detailsPanel);
        }

        parent::finalize();
    }
}
