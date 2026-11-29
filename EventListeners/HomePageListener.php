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

namespace SEOne\EventListeners;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Remembers, on the request, that the page served is the home page of the shop.
 *
 * The home page is the `index` view, but a module may serve another page in its place and put
 * that page's view on the request: TheliaCMS does, at priority 5 of the same event, when a CMS
 * page is set as the home page. This listener runs before it.
 */
final readonly class HomePageListener implements EventSubscriberInterface
{
    public const string HOME_VIEW = 'index';

    private const string HOME_PAGE_ATTRIBUTE = '_seone_home_page';

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::VIEW => ['rememberTheHomePage', 64],
        ];
    }

    public function rememberTheHomePage(ViewEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (self::HOME_VIEW === $request->attributes->get('_view')) {
            $request->attributes->set(self::HOME_PAGE_ATTRIBUTE, true);
        }
    }

    public static function isHomePage(Request $request): bool
    {
        return true === $request->attributes->get(self::HOME_PAGE_ATTRIBUTE)
            || self::HOME_VIEW === $request->attributes->get('_view');
    }
}
