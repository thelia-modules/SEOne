<?php

namespace SEOne\Hook;

use SEOne\Controller\ConfigurationController;
use SEOne\Form\CategoryLimitForm;
use SEOne\Form\EditRobotTxtForm;
use SEOne\Form\MetaTemplateForm;
use SEOne\Form\SiteVerificationForm;
use SEOne\Form\StoreSeoForm;
use SEOne\Model\Robots;
use SEOne\Model\RobotsQuery;
use SEOne\SEOne;
use SEOne\Service\MetaTemplate\EditionLanguageResolver;
use SEOne\Service\MetaTemplate\MetaTemplateService;
use SEOne\Service\SiteVerification\SearchEngine;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Form\TheliaFormFactory;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Model\ConfigQuery;
use Thelia\Model\LangQuery;
use Thelia\Tools\URL;

class ConfigurationHook extends BaseHook
{
    /** Records offered for the preview of each page kind; any other one is reachable by its identifier. */
    private const int PREVIEW_RECORD_LIMIT = 50;

    public function __construct(
        private readonly TheliaFormFactory $formFactory,
        private readonly MetaTemplateService $metaTemplateService,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly EditionLanguageResolver $editionLanguageResolver,
        ?EventDispatcherInterface $dispatcher = null,
        ?ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    public function onModuleConfiguration(HookRenderEvent $event): void
    {
        $configRobotTxt = $this->getRobotTxtConfiguration();

        $storeForm = $this->formFactory->createForm(StoreSeoForm::getName());
        $storeForm->createView();

        $categoryForm = $this->formFactory->createForm(CategoryLimitForm::getName());
        $categoryForm->createView();

        $robotForms = [];
        foreach ($configRobotTxt as $robotId => $robot) {
            $robotForm = $this->formFactory->createForm(EditRobotTxtForm::getName(), data: [
                'id' => $robotId,
                'domainName' => $robot[0],
                'robotContent' => $robot[1],
            ]);
            $robotForm->createView();
            $robotForms[] = $robotForm->getView();
        }

        $metaTemplateForm = $this->formFactory->createForm(MetaTemplateForm::getName());
        $metaTemplateForm->createView();

        $siteVerificationForm = $this->formFactory->createForm(SiteVerificationForm::getName());
        $siteVerificationForm->createView();

        // The language the store card and the templates are shown in is the one their forms fill
        // and the controller saves into.
        $editLanguage = $this->editionLanguageResolver->resolve();

        $event->add(
            $this->render('SEOne/module_configuration.html.twig', [
                'store_form' => $storeForm->getView(),
                'category_form' => $categoryForm->getView(),
                'robot_forms' => $robotForms,
                'meta_template_form' => $metaTemplateForm->getView(),
                'store_edit_language_id' => (int) $editLanguage->getId(),
                'meta_template_views' => $this->getMetaTemplateViews((string) $editLanguage->getLocale()),
                'meta_template_edit_language_id' => (int) $editLanguage->getId(),
                'site_verification_form' => $siteVerificationForm->getView(),
                'search_engines' => SearchEngine::cases(),
                'meta_template_preview_token' => $this->csrfTokenManager
                    ->getToken(ConfigurationController::META_TEMPLATE_PREVIEW_TOKEN_ID)
                    ->getValue(),
            ])
        );
    }

    /**
     * One entry per view served by a resolver, in declaration order, each carrying the
     * variables its templates may use, the records offered for the preview, and the values
     * of the variables on the first of them as an example.
     *
     * @return list<array{view: string, variables: list<string>, records: array<int, string>, example_id: int|null, example_values: array<string, string>}>
     */
    protected function getMetaTemplateViews(string $locale): array
    {
        $views = [];

        foreach (array_keys($this->metaTemplateService->getResolvers()) as $view) {
            $records = $this->metaTemplateService->listPreviewRecords($view, $locale, self::PREVIEW_RECORD_LIMIT);
            $exampleId = array_key_first($records);

            $views[] = [
                'view' => $view,
                'variables' => $this->metaTemplateService->getVariableNames($view),
                'records' => $records,
                'example_id' => $exampleId,
                'example_values' => null === $exampleId ? [] : $this->metaTemplateService->getVariableValues($view, $exampleId, $locale),
            ];
        }

        return $views;
    }

    public static function getSubscribedHooks(): array
    {
        return [
            'module.configuration' => [
                [
                    'type' => 'back',
                    'method' => 'onModuleConfiguration',
                ],
            ],
        ];
    }

    protected function getRobotTxtConfiguration(): array
    {
        $config = [];

        $robots = RobotsQuery::create()->find();

        if (0 >= $robots->count()) {
            if (!ConfigQuery::read('one_domain_foreach_lang')) {
                $domain = URL::getInstance()->getBaseUrl();
                $robot = (new Robots())
                    ->setDomainName($domain)
                    ->setRobotsContent(SEOne::getDefaultRobotsContent($domain));
                $robot->save();
                $robots[] = $robot;
            } else {
                $langs = LangQuery::create()->filterByActive(true)->find();
                foreach ($langs as $lang) {
                    if ($url = $lang->getUrl()) {
                        $robot = (new Robots())
                            ->setDomainName($url)
                            ->setRobotsContent(SEOne::getDefaultRobotsContent($url));
                        $robot->save();
                        $robots[] = $robot;
                    }
                }
            }
        }

        foreach ($robots as $robot) {
            $config[$robot->getId()][0] = $robot->getDomainName();
            $config[$robot->getId()][1] = $robot->getRobotsContent();
        }

        return $config;
    }
}
