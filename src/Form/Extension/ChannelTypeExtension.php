<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Form\Extension;

use AKAWAKA\SyliusSEOPlugin\Form\Type\ChannelSeoSettingsType;
use AKAWAKA\SyliusSEOPlugin\Robots\RobotsTxtManager;
use AKAWAKA\SyliusSEOPlugin\Settings\ChannelSeoSettingsManager;
use Sylius\Bundle\ChannelBundle\Form\Type\ChannelType;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/** Adds the unmapped `akawaka_robots_txt` and `akawaka_seo_settings` (return policy, shipping rates) fields to the channel admin form. */
final class ChannelTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly RobotsTxtManager $robotsTxt,
        private readonly ChannelSeoSettingsManager $settings,
    ) {
    }

    public static function getExtendedTypes(): iterable
    {
        return [ChannelType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
            $channel = $event->getData();
            if (!$channel instanceof ChannelInterface) {
                return;
            }

            $event->getForm()->add('akawaka_robots_txt', TextareaType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'akawaka_seo.form.robots_txt',
                'help' => 'akawaka_seo.form.robots_txt_help',
                'data' => $this->robotsTxt->stored($channel->getCode()),
                'attr' => ['rows' => 10, 'placeholder' => $this->robotsTxt->defaultContent()],
            ]);

            $event->getForm()->add('akawaka_seo_settings', ChannelSeoSettingsType::class, [
                'mapped' => false,
                'required' => false,
                'label' => false,
                'currency' => $channel->getBaseCurrency()?->getCode() ?? 'EUR',
                'default_site_name' => (string) $channel->getName(),
                'data' => $this->settings->formData($channel->getCode()),
            ]);
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $channel = $event->getData();
            $form = $event->getForm();

            if ($channel instanceof ChannelInterface && $form->has('akawaka_robots_txt')) {
                $value = $form->get('akawaka_robots_txt')->getData();
                $this->robotsTxt->stash($channel, is_string($value) ? $value : '');
            }

            if ($channel instanceof ChannelInterface && $form->has('akawaka_seo_settings')) {
                $data = $form->get('akawaka_seo_settings')->getData();
                $this->settings->stash($channel, is_array($data) ? $data : null);
            }
        });
    }
}
