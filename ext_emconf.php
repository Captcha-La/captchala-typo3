<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

$EM_CONF[$_EXTKEY] = [
    'title' => 'CaptchaLa',
    'description' => 'Protect TYPO3 felogin login forms and form_framework forms with CaptchaLa — a privacy-respecting CAPTCHA service.',
    'category' => 'plugin',
    'author' => 'CaptchaLa',
    'author_email' => 'supply@captcha.la',
    'author_company' => 'CaptchaLa',
    'state' => 'stable',
    'clearCacheOnLoad' => 1,
    'version' => '1.0.1',
    'constraints' => [
        'depends' => [
            'php' => '8.1.0-8.4.99',
            'typo3' => '12.4.0-13.99.99',
            'form' => '12.4.0-13.99.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'felogin' => '12.4.0-13.99.99',
        ],
    ],
];
