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

namespace SEOne\Tests\Unit\Service\SiteVerification;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SEOne\Service\SiteVerification\SiteVerificationCodes;

final class SiteVerificationCodesTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function inputProvider(): iterable
    {
        yield 'a code' => ['abcDEF123-_xyz', 'abcDEF123-_xyz'];
        yield 'a code with spaces around' => ["  1A2B3C4D5E6F\n", '1A2B3C4D5E6F'];
        yield 'nothing' => [null, ''];
        yield 'the google tag pasted whole' => ['<meta name="google-site-verification" content="Xy_12-ab" />', 'Xy_12-ab'];
        yield 'the bing tag pasted whole' => ['<meta name="msvalidate.01" content="0123456789ABCDEF0123456789ABCDEF" />', '0123456789ABCDEF0123456789ABCDEF'];
        yield 'a tag with single quotes' => ["<meta name='p:domain_verify' content='a1b2c3'>", 'a1b2c3'];
        yield 'a tag with the content first' => ['<meta content="codeva-AbC123" name="baidu-site-verification">', 'codeva-AbC123'];
    }

    #[Test]
    #[DataProvider('inputProvider')]
    public function theCodeIsReadFromWhatTheAdministratorPastes(?string $input, string $code): void
    {
        self::assertSame($code, SiteVerificationCodes::normalize($input));
    }

    #[Test]
    public function anEmptyCodeIsValid(): void
    {
        self::assertTrue(SiteVerificationCodes::isValid(''));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodeProvider(): iterable
    {
        yield 'a quote' => ['abc"def'];
        yield 'markup' => ['<script>'];
        yield 'a space inside' => ['abc def'];
        yield 'too long' => [str_repeat('a', 256)];
    }

    #[Test]
    #[DataProvider('invalidCodeProvider')]
    public function aCodeNoEngineGivesIsRefused(string $code): void
    {
        self::assertFalse(SiteVerificationCodes::isValid($code));
    }
}
