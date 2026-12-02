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

namespace SEOne\Tests\Http;

use PHPUnit\Framework\Attributes\Test;
use Propel\Runtime\Propel;
use SEOne\SEOne;
use SEOne\Service\SiteVerification\SearchEngine;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Form;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Model\Admin;
use Thelia\Model\ModuleConfigQuery;
use Thelia\Model\ModuleQuery;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

/**
 * The verification codes of the search engines are typed on the SEOne configuration screen and
 * printed, as the meta tag each engine reads, on the home page only.
 */
final class SiteVerificationTest extends WebIntegrationTestCase
{
    private const string SCREEN = '/admin/module/SEOne';

    private AdminSessionInjector $injector;

    private FixtureFactory $fixtures;

    protected function setUp(): void
    {
        parent::setUp();

        $this->injector = new AdminSessionInjector();
        $this->getContainer()->get(EventDispatcherInterface::class)->addSubscriber($this->injector);

        // Built on the connection, not through createFixtureFactory(): no synthetic request
        // must become the main request of the client's calls.
        $this->fixtures = new FixtureFactory(Propel::getConnection('TheliaMain'));

        (new \ReflectionProperty(ParserResolver::class, 'currentParser'))->setValue(null, null);
    }

    protected function tearDown(): void
    {
        $this->injector->clear();

        parent::tearDown();
    }

    #[Test]
    public function theHomePageCarriesTheTagOfEachEngineWithACode(): void
    {
        SEOne::setConfigValue(SearchEngine::Google->configKey(), 'google-code_1');
        SEOne::setConfigValue(SearchEngine::Bing->configKey(), '0123456789ABCDEF');
        SEOne::setConfigValue(SearchEngine::Pinterest->configKey(), '');
        ModuleConfigQuery::resetConfigCache();

        $head = $this->head('/');

        self::assertStringContainsString('<meta name="google-site-verification" content="google-code_1">', $head);
        self::assertStringContainsString('<meta name="msvalidate.01" content="0123456789ABCDEF">', $head);
        self::assertStringNotContainsString('p:domain_verify', $head);
        self::assertSame(1, substr_count($head, 'google-site-verification'));
    }

    /**
     * The home page is the index view itself when no module serves another page in its place,
     * and the page TheliaCMS serves when a CMS page is set as the home page (the case above on
     * a shop with TheliaCMS).
     */
    #[Test]
    public function theIndexViewServedAsItselfCarriesTheTags(): void
    {
        if (class_exists(\TheliaCMS\TheliaCMS::class) && ModuleQuery::create()->filterByCode('TheliaCMS')->filterByActivate(1)->exists()) {
            \TheliaCMS\TheliaCMS::setConfigValue('home_page_id', '0');
        }

        SEOne::setConfigValue(SearchEngine::Yandex->configKey(), 'yandex-code');
        ModuleConfigQuery::resetConfigCache();

        self::assertStringContainsString('<meta name="yandex-verification" content="yandex-code">', $this->head('/'));
    }

    #[Test]
    public function anotherPageCarriesNoVerificationTag(): void
    {
        SEOne::setConfigValue(SearchEngine::Google->configKey(), 'google-code_1');
        ModuleConfigQuery::resetConfigCache();

        $head = $this->head('/?view=contact');

        self::assertStringNotContainsString('google-site-verification', $head);
    }

    #[Test]
    public function theScreenSavesTheCodeOfAPastedTag(): void
    {
        $this->logIn($this->fixtures->admin());
        $form = $this->siteVerificationForm();
        $form->setValues([
            'seone_site_verification_form[yandex]' => '<meta name="yandex-verification" content="a1b2c3d4e5f6" />',
            'seone_site_verification_form[ahrefs]' => '  ahrefs-code  ',
        ]);
        $this->client->submit($form);

        self::assertLessThan(400, $this->client->getResponse()->getStatusCode());
        ModuleConfigQuery::resetConfigCache();
        self::assertSame('a1b2c3d4e5f6', SEOne::getConfigValue(SearchEngine::Yandex->configKey()));
        self::assertSame('ahrefs-code', SEOne::getConfigValue(SearchEngine::Ahrefs->configKey()));
    }

    #[Test]
    public function theScreenRefusesACodeNoEngineGivesAndKeepsTheStoredOnes(): void
    {
        SEOne::setConfigValue(SearchEngine::Baidu->configKey(), 'codeva-kept');
        SEOne::setConfigValue(SearchEngine::Google->configKey(), 'google-kept');
        ModuleConfigQuery::resetConfigCache();

        $this->logIn($this->fixtures->admin());
        $form = $this->siteVerificationForm();
        $form->setValues([
            'seone_site_verification_form[baidu]' => 'codeva-changed',
            'seone_site_verification_form[google]' => '"><script>alert(1)</script>',
        ]);
        $this->client->submit($form);

        ModuleConfigQuery::resetConfigCache();
        self::assertSame('codeva-kept', SEOne::getConfigValue(SearchEngine::Baidu->configKey()));
        self::assertSame('google-kept', SEOne::getConfigValue(SearchEngine::Google->configKey()));
    }

    private function head(string $url): string
    {
        $this->client->request('GET', $url);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), $url);

        $content = (string) $this->client->getResponse()->getContent();
        $end = strpos($content, '</head>');
        self::assertNotFalse($end, $url.' has a head');

        return substr($content, 0, $end);
    }

    private function siteVerificationForm(): Form
    {
        $crawler = $this->client->request('GET', self::SCREEN);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $action = $this->getContainer()->get('router')->generate('seone_config_site_verification_configuration');

        return $crawler
            ->filter('form')
            ->reduce(static fn (Crawler $candidate): bool => parse_url($candidate->attr('action') ?? '', \PHP_URL_PATH) === $action)
            ->first()
            ->form();
    }

    private function logIn(Admin $admin): void
    {
        $admin->eraseCredentials();
        $this->injector->setAdmin($admin);
    }
}
