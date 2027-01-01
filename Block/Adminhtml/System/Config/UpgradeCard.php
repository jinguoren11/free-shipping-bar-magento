<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Block\Adminhtml\System\Config;

use GetDropFlow\FreeShippingBar\Model\Upgrade\ReleaseKey;
use GetDropFlow\FreeShippingBar\Model\Upgrade\ServiceFactory;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStatus;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * The "Updates" card on the settings page (download edition only): current version, "Check for updates",
 * "Upgrade now", progress and result. It contacts nobody when the page opens; only the button does.
 */
class UpgradeCard extends Field
{
    public const UPGRADE_RESOURCE = 'GetDropFlow_FreeShippingBar::upgrade';

    /** @var ServiceFactory */
    private $factory;

    /**
     * @param Context $context
     * @param ServiceFactory $factory
     * @param array $data
     */
    public function __construct(Context $context, ServiceFactory $factory, array $data = [])
    {
        parent::__construct($context, $data);
        $this->factory = $factory;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element): string
    {
        // A role without the separate "upgrade" permission sees no upgrade card and no button at all.
        if (!$this->_authorization->isAllowed(self::UPGRADE_RESOURCE)) {
            return '';
        }
        $texts = $this->texts();
        $config = [
            'checkUrl' => $this->getUrl('getdropflow_fsb/upgrade/check'),
            'startUrl' => $this->getUrl('getdropflow_fsb/upgrade/start'),
            'statusUrl' => $this->getUrl('getdropflow_fsb/upgrade/status'),
            'formKey' => $this->getFormKey(),
            'enabled' => ReleaseKey::PUBLIC_KEY_BASE64 !== '',
            'current' => $this->currentVersion(),
            'texts' => $texts,
        ];
        return '<tr id="row_' . $this->escapeHtmlAttr($element->getHtmlId()) . '"><td colspan="4">'
            . '<div id="gdf-fsb-upgrade" class="gdf-fsb-upgrade" aria-live="polite">' . $this->serverSide($texts) . '</div>'
            . '<script type="text/x-magento-init">' . (string) json_encode([
                '#gdf-fsb-upgrade' => ['GetDropFlow_FreeShippingBar/js/upgrade-card-v120' => $config],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . '</script>'
            . '</td></tr>';
    }

    /**
     * What the card shows before (or without) its script. UPG-4: in "needs_manual" the explanation is written here,
     * by PHP from the i18n files, because that is exactly the state in which the module's static files (the card
     * script and its language) may be missing; the script replaces it as soon as it runs. In every other state the
     * "script could not be loaded" notice stays as before.
     *
     * @param array $texts
     * @return string
     */
    private function serverSide(array $texts): string
    {
        try {
            $state = (string) ($this->factory->create()->statusSummary()['state'] ?? '');
        } catch (\Throwable $e) {
            $state = '';
        }
        if ($state !== UpgradeStatus::NEEDS_MANUAL) {
            return CardFallback::html();
        }
        return '<p class="gdf-fsb-card-needs-manual"><strong>' . $this->escapeHtml($texts['title']) . '</strong></p>'
            . '<p class="gdf-fsb-card-needs-manual">' . $this->escapeHtml($texts['needsManual']) . '</p>'
            . '<p class="gdf-fsb-card-needs-manual">' . $this->escapeHtml($texts['logHint']) . '</p>';
    }

    /**
     * Installed version, read from the module's own composer.json (no network).
     *
     * @return string
     */
    private function currentVersion(): string
    {
        try {
            return $this->factory->create()->currentVersion();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * All texts the card shows, translated here so the browser code holds no language of its own.
     * Every reason code the engine can give has a sentence (UpgradeTextsTest checks this against the source).
     *
     * @return array
     */
    private function texts(): array
    {
        // phpcs:disable Generic.Files.LineLength -- a translatable sentence must stay in one piece
        return [
            'title' => (string) __('Plugin updates'),
            'current' => (string) __('Installed version:'),
            'latest' => (string) __('Newest version:'),
            'check' => (string) __('Check for updates'),
            'checking' => (string) __('Checking...'),
            'upgrade' => (string) __('Upgrade now (one click)'),
            'upToDate' => (string) __('You have the newest version.'),
            'notChecked' => (string) __('Nothing is contacted until you press "Check for updates".'),
            'notes' => (string) __('What is new:'),
            'off' => (string) __('One-click upgrade is not switched on in this version. See the user guide to upgrade by hand.'),
            'working' => (string) __('Upgrading. Please keep this page open and do not switch anything off.'),
            'step' => (string) __('Step %1 of %2:'),
            'maintenanceWait' => (string) __('The shop is in maintenance mode while the new version is installed, so this page cannot get an answer for a few minutes. It will continue by itself.'),
            'done' => (string) __('Done. The module was upgraded to version %1. Reload this page.'),
            'failed' => (string) __('The upgrade stopped before anything on your shop was changed. Your current version is untouched.'),
            'rolledBack' => (string) __('The upgrade did not work. Your previous version was put back.'),
            'needsManual' => (string) __('The upgrade stopped. The previous files were put back, but rebuilding the shop failed, so the shop may not work correctly yet. The shop is NOT in maintenance mode. Fix the cause shown in upgrade.log, then run "php bin/magento getdropflow:fsb:upgrade --recover" on the server to try the rebuild again.'),
            'recovered' => (string) __('The shop was rebuilt on your previous version and works again. The new version was not installed.'),
            'logHint' => (string) __('Technical details of what went wrong (for support) are in the file var/getdropflow_fsb_upgrade/upgrade.log on the server.'),
            'manual' => (string) __('You can still upgrade by hand: see "Updating the module" in the user guide.'),
            'confirm' => (string) __('Upgrade now? The current version is backed up and put back automatically if anything fails. The shop is in maintenance mode for a few minutes.'),
            'steps' => [
                'Starting' => (string) __('Starting'),
                'Download and check the new version' => (string) __('Download and check the new version'),
                'Unpack the new version' => (string) __('Unpack the new version'),
                'Switch the shop to maintenance mode' => (string) __('Switch the shop to maintenance mode'),
                'Back up the old version and put the new files in place' => (string) __('Back up the old version and put the new files in place'),
                'Install the new version' => (string) __('Install the new version'),
                'Clear old static files' => (string) __('Clear old static files'),
                'Check the result' => (string) __('Check the result'),
                'Restoring the previous version' => (string) __('Restoring the previous version'),
            ],
            'errors' => [
                'NO_PUBLIC_KEY' => (string) __('One-click upgrade is not switched on in this version.'),
                'BAD_SIGNATURE' => (string) __('The version information is not signed by the author. Nothing was changed.'),
                'BAD_MANIFEST' => (string) __('The version information could not be read.'),
                'BAD_URL' => (string) __('The download address is not an allowed address.'),
                'SHOP_IN_MAINTENANCE' => (string) __('The shop is in maintenance mode right now, so the update check could not run. Nothing was changed. Wait until maintenance mode is over and try again, or add your IP address to the maintenance mode exemption list.'),
                'UNEXPECTED_RESPONSE' => (string) __('The shop did not give a normal answer. Nothing was changed. Try again in a few minutes.'),
                'DOWNLOAD_FAILED' => (string) __('The download did not work. Try again later.'),
                'BAD_SIZE' => (string) __('The downloaded file has the wrong size. Nothing was changed.'),
                'BAD_CHECKSUM' => (string) __('The downloaded file does not match its checksum, so it was not used. Nothing was changed.'),
                'BAD_ZIP' => (string) __('The downloaded file is not a valid package. Nothing was changed.'),
                'UNSAFE_PATH' => (string) __('The downloaded package holds files that are not allowed. Nothing was changed.'),
                'VERSION_MISMATCH' => (string) __('The version inside the downloaded package is not the announced version. Nothing was changed.'),
                'EXTRACT_FAILED' => (string) __('The new version could not be unpacked (check the free disk space and the folder permissions).'),
                'SWAP_FAILED' => (string) __('The new files could not be put in place (check the folder permissions).'),
                'RESTORE_FAILED' => (string) __('The old version could not be put back automatically.'),
                'START_TIMEOUT' => (string) __('The upgrade process did not start within 30 seconds. Nothing was changed. Ask your hosting provider whether commands can run in the background, or upgrade by hand.'),
                'NOT_IN_APP_CODE' => (string) __('This module was installed with Composer: upgrade it with Composer.'),
                'NOT_WRITABLE' => (string) __('The module folder is not writable by the web server.'),
                'NO_ZIP' => (string) __('The PHP zip extension is missing on this server.'),
                'CANNOT_RUN_COMMANDS' => (string) __('This server does not allow the upgrade to run commands.'),
                'PHP_NOT_FOUND' => (string) __('No PHP program with the same version as this website was found for the background upgrade.'),
                'LOW_DISK' => (string) __('There is not enough free disk space (200 MB needed).'),
                'ALREADY_RUNNING' => (string) __('An upgrade is already running.'),
                'NOT_NEWER' => (string) __('The newest version is not newer than yours.'),
                'TOO_OLD' => (string) __('Your version is too old for a one-click upgrade. Upgrade by hand.'),
                'STEP_FAILED' => (string) __('A step of the upgrade failed.'),
                'COMMAND_FAILED' => (string) __('A Magento command failed during the upgrade.'),
                'VERIFY_FAILED' => (string) __('The check after the upgrade failed.'),
                'INTERRUPTED' => (string) __('The upgrade was interrupted.'),
            ],
        ];
        // phpcs:enable Generic.Files.LineLength
    }
}
