<?php

/*
 * This file is part of the captchala/typo3 TYPO3 extension.
 *
 * Copyright (C) CaptchaLa <supply@captcha.la>
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

declare(strict_types=1);

namespace Captchala\Typo3\Middleware;

use Captchala\Cms\Action;
use Captchala\Typo3\Service\ClientFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\Stream;

/**
 * Frontend middleware: widgets with a fresh server token on every response,
 * and the frontend login (felogin) check.
 *
 * Runs before TYPO3's frontend user authentication:
 *   - a login POST (logintype=login) must carry a valid CaptchaLa pass
 *     token; otherwise "logintype" is removed from the request, so TYPO3
 *     does not try to authenticate, and the login form is shown again with
 *     the CAPTCHA message;
 *   - on the way out, the widget is added to every felogin login form in the
 *     page (before its submit button), and each form_framework CaptchaLa
 *     element placeholder is replaced with a widget.
 *
 * Doing this on the response (not in the cached page content) gives every
 * page view its own single-use server token, also on cached pages.
 */
final class CaptchalaMiddleware implements MiddlewareInterface
{
    private const LOGIN_FIELD = '<input type="hidden" name="logintype" value="login"';

    /** Placeholder written by the form element (see CaptchalaFormElement). */
    public const PLACEHOLDER_RE = '/<!--captchala-widget:([a-z_]+)-->/';

    public function __construct(private readonly ClientFactory $factory)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->factory->isConfigured()) {
            return $handler->handle($request);
        }

        $error = null;
        if ($this->isLoginAttempt($request)) {
            $body = $request->getParsedBody();
            $token = is_array($body) && is_string($body['captchala_token'] ?? null) ? $body['captchala_token'] : '';
            $error = $this->factory->validate($token, Action::LOGIN);
            if ($error !== null) {
                $request = $this->withoutLoginAttempt($request);
            }
        }

        $response = $handler->handle($request);
        if (!str_contains($response->getHeaderLine('Content-Type'), 'text/html')) {
            return $response;
        }
        $html = (string)$response->getBody();
        $out = $this->addFormWidgets($html);
        $out = $this->addLoginWidgets($out, $error);
        if ($out === $html) {
            return $response;
        }
        $stream = new Stream('php://temp', 'rw');
        $stream->write($out);
        return $response->withBody($stream)->withoutHeader('Content-Length');
    }

    private function isLoginAttempt(ServerRequestInterface $request): bool
    {
        if ($request->getMethod() !== 'POST') {
            return false;
        }
        $body = $request->getParsedBody();
        $status = (is_array($body) ? ($body['logintype'] ?? null) : null) ?? ($request->getQueryParams()['logintype'] ?? '');
        return $status === 'login';
    }

    private function withoutLoginAttempt(ServerRequestInterface $request): ServerRequestInterface
    {
        $body = $request->getParsedBody();
        if (is_array($body)) {
            unset($body['logintype']);
            $request = $request->withParsedBody($body);
        }
        $query = $request->getQueryParams();
        unset($query['logintype']);
        return $request->withQueryParams($query);
    }

    /** Replace form_framework element placeholders with widgets. */
    private function addFormWidgets(string $html): string
    {
        if (!str_contains($html, '<!--captchala-widget:')) {
            return $html;
        }
        $skip = $this->factory->skipForCurrentUser();
        return (string)preg_replace_callback(self::PLACEHOLDER_RE, function (array $m) use ($skip): string {
            if ($skip || !Action::isValid($m[1])) {
                return '';
            }
            return $this->factory->renderWidget($m[1]) ?? '';
        }, $html);
    }

    /** Add the widget (and a failed check's message) to felogin login forms. */
    private function addLoginWidgets(string $html, ?string $error): string
    {
        $offset = 0;
        while (($field = strpos($html, self::LOGIN_FIELD, $offset)) !== false) {
            $open = strrpos(substr($html, 0, $field), '<form');
            $close = strpos($html, '</form>', $field);
            if ($open === false || $close === false) {
                break;
            }
            $form = substr($html, $open, $close - $open);
            $offset = $close + 7;
            if (str_contains($form, 'data-captchala')) {
                continue;
            }
            $widget = $this->factory->renderWidget(Action::LOGIN);
            if ($widget === null) {
                break;
            }
            $at = preg_match('/<(input|button)\b[^>]*\btype="submit"/i', $form, $m, PREG_OFFSET_CAPTURE)
                ? $open + $m[0][1]
                : $close;
            $insert = $widget;
            if ($error !== null) {
                $insert = '<p class="captchala-error" role="alert" style="color:#b91c1c;font-weight:600">'
                    . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>' . $insert;
                $error = null;
            }
            $html = substr($html, 0, $at) . $insert . substr($html, $at);
            $offset = $close + 7 + strlen($insert);
        }
        return $html;
    }
}
