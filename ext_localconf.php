<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

defined('TYPO3') or die();

call_user_func(static function (): void {
    // Classic (non-Composer) installations: load the SDK bundled in vendor/.
    // In Composer mode the SDK is a regular dependency and already loaded.
    // (ext_localconf.php runs from TYPO3's code cache, so __DIR__ is not the
    // extension folder.)
    if (!class_exists(\Captchala\Client::class)) {
        $autoload = \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::extPath('captchala') . 'vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
    }

    // form_framework: add the CaptchaLa element (Configuration/Yaml) to the
    // frontend and to the backend form editor.
    \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScriptSetup('
plugin.tx_form.settings.yamlConfigurations.1738900000 = EXT:captchala/Configuration/Yaml/CaptchalaSetup.form.yaml
module.tx_form.settings.yamlConfigurations.1738900000 = EXT:captchala/Configuration/Yaml/CaptchalaSetup.form.yaml
');

    // felogin is protected by the frontend middleware in
    // Configuration/RequestMiddlewares.php.
});
