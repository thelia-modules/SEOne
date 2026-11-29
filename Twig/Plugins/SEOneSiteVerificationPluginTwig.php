<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace SEOne\Twig\Plugins;

use SEOne\EventListeners\HomePageListener;
use SEOne\Service\SiteVerification\SiteVerificationCodes;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * The meta tags by which the webmaster tools of the search engines verify the shop. The engines
 * read them on the home page only, so no other page carries them.
 */
final class SEOneSiteVerificationPluginTwig extends AbstractExtension
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly SiteVerificationCodes $siteVerificationCodes,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('SEOneSiteVerification', [$this, 'renderSiteVerification'], ['is_safe' => ['html']]),
        ];
    }

    public function renderSiteVerification(): string
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || !HomePageListener::isHomePage($request)) {
            return '';
        }

        $markup = '';

        foreach ($this->siteVerificationCodes->metaTags() as $name => $code) {
            $markup .= \sprintf(
                '<meta name="%s" content="%s">'."\n",
                htmlspecialchars($name, \ENT_QUOTES | \ENT_HTML5),
                htmlspecialchars($code, \ENT_QUOTES | \ENT_HTML5),
            );
        }

        return $markup;
    }
}
