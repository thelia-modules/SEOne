<?php

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace SEOne\Service\SeoDefaultModels;

use Propel\Runtime\Util\PropelModelPager;
use SEOne\SEOne;
use SEOne\Service\MetaTemplate\MetaTemplateField;
use SEOne\Service\MetaTemplate\MetaTemplateService;
use SEOne\Service\SeoRequestMemo;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Domain\Localization\Service\LangService;
use Thelia\Model\Category;
use Thelia\Model\CategoryQuery;
use Thelia\Model\ConfigQuery;
use Thelia\Model\Lang;
use Thelia\Model\ProductQuery;
use Thelia\Tools\URL;

readonly class CategorySEO implements SeoElementInterface
{
    use LocalizedValueTrait;
    use SEOneMicroDataTrait;

    /** The microdata lists the products of one page: a larger value is not a page size anyone asked for. */
    private const int MAX_LIMIT = 100;

    /** The page size of the default theme, used when the shop has not set its own limit. */
    private const int DEFAULT_LIMIT = 30;

    public function __construct(
        LangService $langService,
        EventDispatcherInterface $eventDispatcher,
        SeoRequestMemo $seoRequestMemo,
        private RequestStack $requestStack,
        private MetaTemplateService $metaTemplates,
    ) {
        $this->setDependencies(langService: $langService, dispatcher: $eventDispatcher, seoRequestMemo: $seoRequestMemo);
    }

    public function supports(string $view): bool
    {
        return $view === $this->getView();
    }

    public function getIdentifier(): string
    {
        return 'category_id';
    }

    public function getView(): string
    {
        return 'category';
    }

    public function getPriority(): int
    {
        return 0;
    }

    public function getSeoMicroData($id, string $type, array $params = []): string
    {
        $microdata = null;
        if ($id) {
            $request = $this->requestStack->getCurrentRequest();
            $page = $params['page'] ?? $this->queryPositiveInt($request, 'page', \PHP_INT_MAX) ?? 1;
            $limit = $params['limit'] ?? $this->queryPositiveInt($request, 'limit', self::MAX_LIMIT) ?? $this->shopLimit();

            $category = CategoryQuery::create()->findPk($id);

            if (null !== $category) {
                $microdata = $this->getCategoryMicroData($category, $this->langService->getLang(), $page, $limit);
            }
        }

        return $this->getScriptsTag($microdata, $type, $id);
    }

    /**
     * A query string parameter read as an integer from 1 to $max, null when it is absent or malformed
     * (an array, text, zero, a negative number, too large): the visitor sees the default page or limit.
     */
    private function queryPositiveInt(?Request $request, string $name, int $max): ?int
    {
        $value = $request?->query->all()[$name] ?? null;

        if (!\is_string($value)) {
            return null;
        }

        $number = filter_var($value, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);

        return false === $number ? null : $number;
    }

    /**
     * The limit set in the module configuration, or the default one: an empty or malformed value
     * would otherwise list every product of the category.
     */
    private function shopLimit(): int
    {
        $limit = filter_var($this->seoConfigValue(SEOne::BETTER_SE0_LIMIT_CONFIG_KEY), \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return false === $limit ? self::DEFAULT_LIMIT : $limit;
    }

    public function getSeoBreadcrumb($id): array
    {
        $breadcrumb = [];

        if ($id) {
            $breadcrumb = array_reverse($this->getCategoryPath($id));
        }

        return $breadcrumb;
    }

    public function getSeoPageTitle($id): string
    {
        $locale = $this->langService->getLocale();
        $category = CategoryQuery::create()->findPk($id);
        $title = $this->localizedValue($category, 'getMetaTitle', $locale);

        if ('' === $title) {
            $title = $this->metaTemplates->render($this->getView(), MetaTemplateField::Title, (int) $id, $locale);
        }

        if ('' === $title) {
            $title = $this->localizedValue($category, 'getTitle', $locale);
        }

        // The page title falls back on the store name, never on the store description.
        return '' !== $title ? $title : ($this->seoConfigValue('title', ConfigQuery::read('store_name'), $locale) ?? '');
    }

    public function getSeoPageDesc($id): string
    {
        $locale = $this->langService->getLocale();
        $category = CategoryQuery::create()->findPk($id);
        $description = $this->localizedValue($category, 'getMetaDescription', $locale);

        if ('' === $description) {
            $description = $this->metaTemplates->render($this->getView(), MetaTemplateField::Description, (int) $id, $locale);
        }

        return '' !== $description ? $description : ($this->seoConfigValue('description', ConfigQuery::read('store_description'), $locale) ?? '');
    }

    public function getSeoPageH1($id, string $type): string
    {
        $locale = $this->langService->getLocale();
        $query = $this->seoRow($type, $id, $locale);

        if (null !== $query && $query->getVirtualColumn('h1')) {
            return $query->getVirtualColumn('h1');
        }
        $category = CategoryQuery::create()->findPk($id);
        $title = $this->localizedValue($category, 'getTitle', $locale);

        return '' !== $title ? $title : (ConfigQuery::read('store_name') ?? '');
    }

    private function getCategoryMicroData(Category $category, Lang $lang, $page, $limit)
    {
        $locale = $lang->getLocale();
        $category->setLocale($locale);

        $products = $this->getProduct($category, $page, $limit);

        // A freshly hydrated model answers getUrl() in its own default locale, not the
        // page's, so the lookups missed the rewritten urls and each item paid its own
        // query. Resolve them in the page's locale, in one batch where the core offers it.
        $productIds = [];
        foreach ($products as $product) {
            $productIds[] = $product->getId();
        }

        $url = URL::getInstance();
        if ([] !== $productIds && method_exists($url, 'preloadRewrittenUrls')) {
            $url->preloadRewrittenUrls('product', $locale, $productIds);
        }

        $itemListElement = [];

        $i = 1;
        foreach ($products as $product) {
            $itemListElement[] = [
                '@type' => 'ListItem',
                'position' => $i++,
                'url' => $product->getUrl($locale),
            ];
        }

        $microData = [
            '@context' => 'https://schema.org/',
            '@type' => 'ItemList',
            'url' => $category->getUrl($locale),
            'numberOfItems' => \count($products),
            'itemListElement' => $itemListElement,
        ];

        return $microData;
    }

    private function getProduct(Category $category, $page, $limit): PropelModelPager
    {
        return ProductQuery::create()->filterByCategory($category)->filterByVisible(1)->paginate($page, $limit);
    }

    public function getCategoryPath(int $categoryId, ?array $path = []): array
    {
        $locale = $this->langService->getLocale();
        $category = CategoryQuery::create()->findPk($categoryId);

        if (null === $category) {
            return $path;
        }

        $path[] = [
            'url' => $category->setLocale($locale)->getUrl(),
            'title' => $this->localizedValue($category, 'getTitle', $locale),
        ];

        $parent = $category->getParent();

        if (null !== $parent && 0 !== $parent) {
            $path = $this->getCategoryPath($parent, $path);
        }

        return $path;
    }
}
