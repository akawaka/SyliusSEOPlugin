<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Form\Type;

use Akawaka\SyliusSEOPlugin\Enum\ReturnFees;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\UX\LiveComponent\Form\Type\LiveCollectionType;

/** Return policy and shipping rates of a channel, edited as an array (see ChannelSeoSettingsManager). */
final class ChannelSeoSettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('return_days', IntegerType::class, [
                'label' => 'akawaka_seo.channel_settings.return_days',
                'help' => 'akawaka_seo.channel_settings.return_days_help',
                'required' => false,
                'constraints' => [new PositiveOrZero()],
            ])
            ->add('return_countries', CountryType::class, [
                'label' => 'akawaka_seo.channel_settings.return_countries',
                'multiple' => true,
                'required' => false,
            ])
            ->add('return_fees', EnumType::class, [
                'label' => 'akawaka_seo.channel_settings.return_fees.label',
                'class' => ReturnFees::class,
                'choice_label' => static fn (ReturnFees $fees): string => $fees->label(),
                'placeholder' => false,
                'required' => false,
                'empty_data' => null,
            ])
            ->add('shipping_rates', LiveCollectionType::class, [
                'label' => 'akawaka_seo.channel_settings.shipping.label',
                'help' => 'akawaka_seo.channel_settings.shipping.help',
                'entry_type' => ShippingRateType::class,
                'entry_options' => ['currency' => $options['currency'], 'label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => static fn (mixed $rate): bool => !is_array($rate) || [] === array_filter($rate, static fn (mixed $value): bool => null !== $value && '' !== $value),
                'by_reference' => false,
                'required' => false,
                'button_add_options' => ['label' => 'akawaka_seo.channel_settings.shipping.add'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'currency' => 'EUR',
            // The admin forms validate with the `sylius` group, which would skip the constraints of this unmapped field.
            'validation_groups' => ['Default'],
        ]);
        $resolver->setAllowedTypes('currency', 'string');
    }
}
