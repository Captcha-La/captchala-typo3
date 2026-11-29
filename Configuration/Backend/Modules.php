<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

use Captchala\Typo3\Backend\Module\SettingsController;

return [
    'tools_captchala' => [
        'parent' => 'tools',
        'access' => 'admin',
        'iconIdentifier' => 'module-captchala',
        'path' => '/module/tools/captchala',
        'labels' => 'LLL:EXT:captchala/Resources/Private/Language/locallang_be.xlf',
        'extensionName' => 'Captchala',
        'controllerActions' => [
            SettingsController::class => [
                'show', 'save', 'testConnection',
            ],
        ],
    ],
];
