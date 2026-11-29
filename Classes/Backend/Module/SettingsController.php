<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Backend\Module;

use Captchala\Cms\Action;
use Captchala\Cms\Errors;
use Captchala\Typo3\Service\ClientFactory;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Backend module for the CaptchaLa extension.
 *
 * Lives under Admin Tools → CaptchaLa. Lets the site admin:
 *   - Inspect the current ExtensionConfiguration (appKey/appSecret/product/
 *     lang/skipFeUsers).
 *   - Edit those values inline (writes back through ExtensionConfiguration).
 *   - Run a "Test Connection" action that issues a server_token against
 *     the CaptchaLa dash backend to verify credentials end-to-end.
 *
 * ExtensionConfiguration is the single source of truth (the same values as
 * Admin Tools → Settings → Extension Configuration → captchala).
 */
class SettingsController extends ActionController
{
    public const EXT_KEY = 'captchala';

    private ModuleTemplateFactory $moduleTemplateFactory;
    private ExtensionConfiguration $extensionConfiguration;
    private ClientFactory $clientFactory;

    public function __construct(
        ModuleTemplateFactory $moduleTemplateFactory,
        ExtensionConfiguration $extensionConfiguration,
        ClientFactory $clientFactory
    ) {
        $this->moduleTemplateFactory = $moduleTemplateFactory;
        $this->extensionConfiguration = $extensionConfiguration;
        $this->clientFactory = $clientFactory;
    }

    /**
     * GET: render the settings form.
     */
    public function showAction(): ResponseInterface
    {
        $module = $this->moduleTemplateFactory->create($this->request);
        $module->assignMultiple([
            'settings' => $this->clientFactory->getSettings(),
            'configured' => $this->clientFactory->isConfigured(),
            'productOptions' => ['bind' => 'bind', 'popup' => 'popup', 'float' => 'float', 'embed' => 'embed'],
        ]);
        return $module->renderResponse('Backend/Settings/Show');
    }

    /**
     * POST: persist the submitted form back to ExtensionConfiguration.
     */
    public function saveAction(): ResponseInterface
    {
        $args = $this->request->getArguments();
        $next = [
            'appKey'      => trim((string)($args['appKey'] ?? '')),
            'appSecret'   => trim((string)($args['appSecret'] ?? '')),
            'product'     => in_array((string)($args['product'] ?? 'bind'), ['popup','float','embed','bind'], true)
                ? (string)$args['product'] : 'bind',
            'lang'        => trim((string)($args['lang'] ?? 'auto')),
            'skipFeUsers' => !empty($args['skipFeUsers']) ? '1' : '0',
        ];
        // The secret box is a password field: an empty value keeps the saved one.
        if ($next['appSecret'] === '') {
            $next['appSecret'] = $this->clientFactory->getSettings()['appSecret'];
        }

        try {
            $this->extensionConfiguration->set(self::EXT_KEY, $next);
            $this->addFlashMessage(
                'Settings saved.',
                '',
                ContextualFeedbackSeverity::OK
            );
        } catch (\Throwable $e) {
            $this->addFlashMessage(
                'Failed to save settings: ' . $e->getMessage(),
                '',
                ContextualFeedbackSeverity::ERROR
            );
        }

        return $this->redirect('show');
    }

    /**
     * POST: live-test against the dash backend by attempting to issue a
     * cheap server_token. We do not validate any token — issuance alone
     * is enough to verify app_key/app_secret, network reachability, and
     * the per-action policy gate.
     */
    public function testConnectionAction(): ResponseInterface
    {
        if (!$this->clientFactory->isConfigured()) {
            $this->addFlashMessage(
                'Set App Key and App Secret first.',
                '',
                ContextualFeedbackSeverity::WARNING
            );
            return $this->redirect('show');
        }

        $client = $this->clientFactory->build();
        if ($client === null) {
            $this->addFlashMessage(
                'Connection failed: client could not be constructed.',
                '',
                ContextualFeedbackSeverity::ERROR
            );
            return $this->redirect('show');
        }

        $issue = $client->issueServerToken(Action::GENERIC_FORM, null, 60);
        if ($issue->isOk()) {
            $this->addFlashMessage(
                'Connection OK — credentials accepted by CaptchaLa.',
                '',
                ContextualFeedbackSeverity::OK
            );
        } else {
            $this->addFlashMessage(
                'Connection failed: ' . Errors::standardize($issue->getError()),
                '',
                ContextualFeedbackSeverity::ERROR
            );
        }

        return $this->redirect('show');
    }
}
