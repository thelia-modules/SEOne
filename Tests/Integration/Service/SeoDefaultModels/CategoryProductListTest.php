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

namespace SEOne\Tests\Integration\Service\SeoDefaultModels;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SEOne\SEOne;
use SEOne\Service\SeoDefaultModels\CategorySEO;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Model\Category;
use Thelia\Model\Currency;
use Thelia\Model\Product;
use Thelia\Test\FixtureFactory;
use Thelia\Test\IntegrationTestCase;

/**
 * The structured data of a category lists one page of its visible products, never the whole
 * category: on a large catalogue the list would weigh more than the page itself.
 */
final class CategoryProductListTest extends IntegrationTestCase
{
    private const int DEFAULT_LIMIT = 30;

    private FixtureFactory $fixtures;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtures = $this->createFixtureFactory();
        $this->category = $this->fixtures->category();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function limitsThatAreNotSet(): iterable
    {
        yield 'empty' => [''];
        yield 'not a number' => ['abc'];
        yield 'zero' => ['0'];
    }

    #[Test]
    #[DataProvider('limitsThatAreNotSet')]
    public function withoutALimitOfTheShopTheListStopsAtOnePage(string $shopLimit): void
    {
        for ($i = 0; $i <= self::DEFAULT_LIMIT; ++$i) {
            $this->product();
        }
        SEOne::setConfigValue(SEOne::BETTER_SE0_LIMIT_CONFIG_KEY, $shopLimit);

        $itemList = $this->itemList();

        self::assertCount(self::DEFAULT_LIMIT, $itemList['itemListElement']);
        self::assertSame(self::DEFAULT_LIMIT, $itemList['numberOfItems']);
    }

    #[Test]
    public function aHiddenProductIsNeverListed(): void
    {
        $shown = $this->product();
        $hidden = $this->product(['visible' => 0]);
        SEOne::setConfigValue(SEOne::BETTER_SE0_LIMIT_CONFIG_KEY, '10');

        $urls = array_column($this->itemList()['itemListElement'], 'url');

        self::assertSame([$shown->getUrl('en_US')], $urls);
        self::assertNotContains($hidden->getUrl('en_US'), $urls);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function product(array $overrides = []): Product
    {
        return $this->fixtures->product($this->category, $this->fixtures->taxRule(), Currency::getDefaultCurrency(), $overrides + [
            'locale' => 'en_US',
            'basePrice' => 10.0,
            'baseQuantity' => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function itemList(): array
    {
        $requestStack = $this->getService(RequestStack::class);
        $requestStack->push(Request::create('/'));

        try {
            $script = $this->getService(CategorySEO::class)->getSeoMicroData($this->category->getId(), 'category');
        } finally {
            $requestStack->pop();
        }

        self::assertGreaterThan(0, preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $script, $blocks), $script);

        foreach ($blocks[1] as $json) {
            $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

            if ('ItemList' === ($data['@type'] ?? null)) {
                return $data;
            }
        }

        self::fail('No ItemList in '.$script);
    }
}
