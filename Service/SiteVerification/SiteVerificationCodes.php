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

use SEOne\SEOne;

/**
 * The verification codes the webmaster tools of the search engines gave the shop, one per engine,
 * for the whole shop.
 */
final readonly class SiteVerificationCodes
{
    /** What the engines hand out: letters, digits and the few signs of their tokens. */
    public const string CODE_PATTERN = '/^[A-Za-z0-9_\-.:=+\/]{1,255}$/';

    /**
     * The code typed, or the code inside the meta tag pasted whole as the engine shows it.
     */
    public static function normalize(?string $input): string
    {
        $input = trim((string) $input);

        if (1 === preg_match('/content\s*=\s*(["\'])(.*?)\1/i', $input, $matches)) {
            return trim($matches[2]);
        }

        return $input;
    }

    public static function isValid(string $code): bool
    {
        return '' === $code || 1 === preg_match(self::CODE_PATTERN, $code);
    }

    public function find(SearchEngine $engine): string
    {
        return (string) SEOne::getConfigValue($engine->configKey(), '');
    }

    public function save(SearchEngine $engine, ?string $input): void
    {
        $code = self::normalize($input);

        if (!self::isValid($code)) {
            throw new \InvalidArgumentException(\sprintf('Invalid %s verification code', $engine->label()));
        }

        SEOne::setConfigValue($engine->configKey(), $code);
    }

    /**
     * The codes set, keyed by the name of the meta tag that carries them, in the order of the engines.
     *
     * @return array<string, string>
     */
    public function metaTags(): array
    {
        $tags = [];

        foreach (SearchEngine::cases() as $engine) {
            $code = $this->find($engine);

            if ('' !== $code && self::isValid($code)) {
                $tags[$engine->metaName()] = $code;
            }
        }

        return $tags;
    }
}
