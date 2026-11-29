<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Form\Element;

use Captchala\Cms\Action;
use TYPO3\CMS\Form\Domain\Model\FormElements\AbstractFormElement;

/**
 * form_framework element "CaptchaLa".
 *
 * Renders the widget (a fresh server token for the element's action on every
 * page view) and carries the "Captchala" validator, which checks the pass token on the
 * server when the form page is submitted (before any finisher runs). A
 * failed check shows the message at the element, like any field error.
 */
class CaptchalaFormElement extends AbstractFormElement
{
    public function initializeFormElement()
    {
        parent::initializeFormElement();
        $this->createValidator('Captchala', ['action' => $this->getCaptchalaAction()]);
    }

    /**
     * Resolve the action from element properties; fall back to contact_form.
     */
    public function getCaptchalaAction(): string
    {
        $properties = $this->getProperties();
        $action = (string)($properties['captchalaAction'] ?? Action::CONTACT_FORM);
        return Action::isValid($action) ? $action : Action::CONTACT_FORM;
    }

    /**
     * Placeholder for the widget. The form plugin output may be cached, so
     * the widget (with its single-use server token) is put in by
     * CaptchalaMiddleware on every response.
     */
    public function getWidgetHtml(): string
    {
        return '<!--captchala-widget:' . $this->getCaptchalaAction() . '-->';
    }
}
