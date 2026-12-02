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

namespace SEOne\Service\SiteVerification;

/**
 * A search engine whose webmaster tools verify the ownership of the shop by a meta tag of its
 * home page.
 */
enum SearchEngine: string
{
    case Ahrefs = 'ahrefs';
    case Baidu = 'baidu';
    case Bing = 'bing';
    case Google = 'google';
    case Pinterest = 'pinterest';
    case Yandex = 'yandex';

    public function label(): string
    {
        return match ($this) {
            self::Ahrefs => 'Ahrefs',
            self::Baidu => 'Baidu',
            self::Bing => 'Bing',
            self::Google => 'Google',
            self::Pinterest => 'Pinterest',
            self::Yandex => 'Yandex',
        };
    }

    /** The name attribute of the meta tag the engine looks for. */
    public function metaName(): string
    {
        return match ($this) {
            self::Ahrefs => 'ahrefs-site-verification',
            self::Baidu => 'baidu-site-verification',
            self::Bing => 'msvalidate.01',
            self::Google => 'google-site-verification',
            self::Pinterest => 'p:domain_verify',
            self::Yandex => 'yandex-verification',
        };
    }

    /** Where the administrator gets the code. */
    public function toolUrl(): string
    {
        return match ($this) {
            self::Ahrefs => 'https://ahrefs.com/webmaster-tools',
            self::Baidu => 'https://ziyuan.baidu.com/site/index',
            self::Bing => 'https://www.bing.com/webmasters',
            self::Google => 'https://search.google.com/search-console',
            self::Pinterest => 'https://www.pinterest.com/settings/claim',
            self::Yandex => 'https://webmaster.yandex.com/sites/add',
        };
    }

    public function configKey(): string
    {
        return 'site_verification_'.$this->value;
    }
}
