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

namespace SEOne\Form;

use SEOne\SEOne;
use SEOne\Service\SiteVerification\SearchEngine;
use SEOne\Service\SiteVerification\SiteVerificationCodes;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Thelia\Core\Translation\Translator;
use Thelia\Form\BaseForm;

class SiteVerificationForm extends BaseForm
{
    public function __construct(private readonly SiteVerificationCodes $siteVerificationCodes)
    {
    }

    public static function getName(): string
    {
        return 'seone_site_verification_form';
    }

    protected function buildForm(): void
    {
        $translator = Translator::getInstance();

        foreach (SearchEngine::cases() as $engine) {
            $this->formBuilder->add(
                $engine->value,
                TextType::class,
                [
                    'required' => false,
                    'label' => $translator?->trans('site_verification.code', ['%engine%' => $engine->label()], SEOne::DOMAIN_NAME),
                    'data' => $this->siteVerificationCodes->find($engine),
                    'constraints' => [
                        new Callback(static function (?string $value, ExecutionContextInterface $context) use ($translator): void {
                            if (!SiteVerificationCodes::isValid(SiteVerificationCodes::normalize($value))) {
                                $context->addViolation((string) $translator?->trans('site_verification.invalid', [], SEOne::DOMAIN_NAME));
                            }
                        }),
                    ],
                ]
            );
        }
    }
}
