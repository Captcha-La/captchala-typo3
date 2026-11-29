<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Service;

use Captchala\Client;
use Captchala\Cms\Errors;
use Captchala\Cms\Widget;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reads the extension settings (Admin Tools → Settings → Extension
 * Configuration → captchala, or the CaptchaLa backend module) and wraps the
 * SDK calls every integration needs: issuing a server token, rendering the
 * widget and validating a pass token.
 *
 * Every widget uses a server token; there is no off switch.
 */
final class ClientFactory implements SingletonInterface
{
    public const EXT_KEY = 'captchala';

    private ExtensionConfiguration $extensionConfiguration;
    private ?array $cache = null;

    /** @var array<string,?string> token => result of this request's validation */
    private array $validated = [];

    public function __construct(ExtensionConfiguration $extensionConfiguration)
    {
        $this->extensionConfiguration = $extensionConfiguration;
    }

    /**
     * @return array{appKey:string,appSecret:string,product:string,lang:string,skipFeUsers:bool}
     */
    public function getSettings(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        try {
            $raw = $this->extensionConfiguration->get(self::EXT_KEY) ?? [];
        } catch (\Throwable $e) {
            $raw = [];
        }

        $product = (string)($raw['product'] ?? 'bind');
        $this->cache = [
            'appKey'      => trim((string)($raw['appKey'] ?? '')),
            'appSecret'   => trim((string)($raw['appSecret'] ?? '')),
            'product'     => in_array($product, ['popup', 'float', 'embed', 'bind'], true) ? $product : 'bind',
            'lang'        => trim((string)($raw['lang'] ?? 'auto')),
            'skipFeUsers' => (bool)($raw['skipFeUsers'] ?? true),
        ];

        return $this->cache;
    }

    public function isConfigured(): bool
    {
        $s = $this->getSettings();
        return $s['appKey'] !== '' && $s['appSecret'] !== '' && class_exists(Client::class);
    }

    /**
     * Whether a signed-in frontend user skips the form_framework CAPTCHA
     * ("Skip CAPTCHA for logged-in fe_users" setting).
     */
    public function skipForCurrentUser(): bool
    {
        if (!$this->getSettings()['skipFeUsers']) {
            return false;
        }
        try {
            $aspect = GeneralUtility::makeInstance(Context::class)->getAspect('frontend.user');
            return (bool)$aspect->get('isLoggedIn');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function build(): ?Client
    {
        if (!$this->isConfigured()) {
            return null;
        }
        $s = $this->getSettings();
        return new Client($s['appKey'], $s['appSecret']);
    }

    /**
     * Widget markup (with loader and boot script) for one action, or null
     * when the extension is not configured or the server token could not be
     * issued.
     *
     * @param array<string,mixed> $opts Extra Cms\Widget options (e.g. bind_to).
     */
    public function renderWidget(string $action, array $opts = []): ?string
    {
        $client = $this->build();
        if ($client === null) {
            return null;
        }
        try {
            $issue = $client->issueServerToken($action, null, 900);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$issue->isOk() || (string)$issue->getToken() === '') {
            return null;
        }
        $s = $this->getSettings();
        $opts['product'] = $s['product'];
        if ($s['lang'] !== '' && $s['lang'] !== 'auto') {
            $opts['lang'] = $s['lang'];
        }
        // Keep the verification bar at a form-field width instead of the full column.
        return '<div class="captchala-widget" data-captchala-size="compact" style="max-width: 240px;">'
            . Widget::renderHtml($s['appKey'], (string)$issue->getToken(), $action, $opts)
            . '</div>';
    }

    /**
     * Validate a pass token for the expected action. A token is checked at
     * most once per request (it is single-use).
     *
     * @return string|null Message for the visitor, or null when the token is valid.
     */
    public function validate(string $token, string $action): ?string
    {
        $token = trim($token);
        if ($token === '') {
            return 'Please complete the CAPTCHA verification.';
        }
        if (array_key_exists($token, $this->validated)) {
            return $this->validated[$token];
        }
        return $this->validated[$token] = $this->runValidation($token, $action);
    }

    private function runValidation(string $token, string $action): ?string
    {
        $client = $this->build();
        if ($client === null) {
            return Errors::standardize('request_failed');
        }
        try {
            // The visitor IP is not sent: behind a proxy or CDN the address
            // seen here can differ from the one the browser used.
            $result = $client->validate($token, false, null);
        } catch (\Throwable $e) {
            return Errors::standardize('request_failed');
        }
        if (!$result->isValid()) {
            return Errors::standardize($result->getError());
        }
        // The token must have been solved for this form. The public test
        // keys answer with the action "test" for their pt_test_ tokens.
        $solvedFor = (string)$result->getAction();
        $isTestToken = $solvedFor === 'test' && str_starts_with($token, 'pt_test_');
        if ($solvedFor !== '' && $solvedFor !== $action && !$isTestToken) {
            return Errors::standardize('token_action_mismatch');
        }
        return null;
    }
}
