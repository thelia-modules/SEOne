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
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

/**
 * The SEOne configuration screen of a French back-office is written in French.
 */
final class ConfigurationScreenTranslationTest extends WebIntegrationTestCase
{
    private AdminSessionInjector $injector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->injector = new AdminSessionInjector();
        $this->getContainer()->get(EventDispatcherInterface::class)->addSubscriber($this->injector);

        (new \ReflectionProperty(ParserResolver::class, 'currentParser'))->setValue(null, null);

        $admin = (new FixtureFactory(Propel::getConnection('TheliaMain')))->admin();
        $admin->eraseCredentials();
        $this->injector->setAdmin($admin);
    }

    protected function tearDown(): void
    {
        $this->injector->clear();

        parent::tearDown();
    }

    #[Test]
    public function theSaveButtonsAndTheFieldLabelsAreInFrench(): void
    {
        $crawler = $this->client->request('GET', '/admin/module/SEOne?lang=fr_FR');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $buttons = $this->texts($crawler->filter('form[action*="/admin/module/seone/"] button[type="submit"]'));
        self::assertGreaterThanOrEqual(5, \count($buttons));
        self::assertSame(['Enregistrer'], array_values(array_unique($buttons)));

        $labels = $this->texts($crawler->filter('label'));
        foreach (['Nom de la boutique', 'Description de la boutique', 'Mots-clés', 'Nom de domaine', 'Contenu du fichier robots.txt'] as $label) {
            self::assertContains($label, $labels);
        }

        self::assertContains('Configuration SEO', $this->texts($crawler->filter('.card-title')));
    }

    #[Test]
    public function aRobotsTxtFormSentEmptyIsRefusedInFrench(): void
    {
        $crawler = $this->client->request('GET', '/admin/module/SEOne?lang=fr_FR');
        $form = $crawler->filter('form[action*="/admin/module/seone/edit-robottxt"]')->first()->form();
        $form->setValues([
            'robottxt_configuration[id]' => '',
            'robottxt_configuration[domainName]' => '',
        ]);

        // The errors are kept in the session of the handled request, which the client does not carry.
        $formErrors = [];
        $this->getContainer()->get(EventDispatcherInterface::class)->addListener(
            KernelEvents::RESPONSE,
            static function (ResponseEvent $event) use (&$formErrors): void {
                $formErrors = $event->getRequest()->getSession()->getFormErrorInformation();
            },
        );

        $this->client->submit($form);

        $messages = [];
        foreach ($formErrors as $formError) {
            foreach ($formError['field_errors'] as $field => $errors) {
                $messages[$field] = array_column($errors, 'message');
            }
        }

        self::assertSame(["L'identifiant du fichier robots.txt est obligatoire."], $messages['id'] ?? []);
        self::assertSame(['Le nom de domaine est obligatoire.'], $messages['domainName'] ?? []);
    }

    /**
     * @return list<string>
     */
    private function texts(Crawler $nodes): array
    {
        return $nodes->each(static fn (Crawler $node): string => trim($node->text()));
    }
}
