<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Form\Finisher;

use TYPO3\CMS\Form\Domain\Finishers\AbstractFinisher;

/**
 * Kept so form definitions that list the "Captchala" finisher still load.
 *
 * The CAPTCHA is checked by the CaptchaLa form element's validator when the
 * form is submitted, before finishers run; a pass token is single-use, so
 * this finisher does not check it again.
 */
class CaptchalaFinisher extends AbstractFinisher
{
    protected function executeInternal()
    {
        return null;
    }
}
