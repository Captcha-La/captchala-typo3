<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Form\Validator;

use Captchala\Cms\Action;
use Captchala\Typo3\Service\ClientFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

/**
 * Validates the CaptchaLa pass token posted with a form_framework form.
 *
 * The widget writes the token to the plain `captchala_token` field of the
 * form, so the validator reads it from the request body rather than from
 * the element value. Empty values are validated too (a missing token is an
 * error).
 */
final class CaptchalaValidator extends AbstractValidator
{
    protected $acceptsEmptyValues = false;

    protected $supportedOptions = [
        'action' => [Action::CONTACT_FORM, 'CaptchaLa action of the form', 'string'],
    ];

    protected function isValid(mixed $value): void
    {
        $factory = GeneralUtility::makeInstance(ClientFactory::class);
        if (!$factory->isConfigured()) {
            $this->addError('CAPTCHA is not configured for this site.', 1738900110);
            return;
        }
        if ($factory->skipForCurrentUser()) {
            return;
        }
        $action = (string)($this->options['action'] ?? Action::CONTACT_FORM);
        $error = $factory->validate($this->postedToken(), Action::isValid($action) ? $action : Action::CONTACT_FORM);
        if ($error !== null) {
            $this->addError($error, 1738900111);
        }
    }

    private function postedToken(): string
    {
        $request = $this->getRequest() ?? ($GLOBALS['TYPO3_REQUEST'] ?? null);
        $body = $request !== null ? $request->getParsedBody() : $_POST;
        $token = is_array($body) ? ($body['captchala_token'] ?? '') : '';
        return is_string($token) ? $token : '';
    }
}
