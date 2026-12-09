<?php

declare(strict_types=1);

namespace Akawaka\SyliusSEOPlugin\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** One shipping rate of the channel: destination, price (stored in minor units) and delivery time. */
final class ShippingRateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('country', CountryType::class, [
                'label' => 'akawaka_seo.channel_settings.shipping.country',
                'placeholder' => '',
                'constraints' => [new NotBlank(message: 'akawaka_seo.channel_settings.country_required')],
            ])
            ->add('cost', MoneyType::class, [
                'label' => 'akawaka_seo.channel_settings.shipping.cost',
                'currency' => $options['currency'],
                'divisor' => 100,
                'constraints' => [new NotBlank(), new PositiveOrZero()],
            ])
            ->add('min_days', IntegerType::class, [
                'label' => 'akawaka_seo.channel_settings.shipping.min_days',
                'required' => false,
                'constraints' => [new PositiveOrZero()],
            ])
            ->add('max_days', IntegerType::class, [
                'label' => 'akawaka_seo.channel_settings.shipping.max_days',
                'required' => false,
                'constraints' => [new PositiveOrZero()],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'currency' => 'EUR',
            'validation_groups' => ['Default'],
            'constraints' => [new Callback(static function (mixed $rate, ExecutionContextInterface $context): void {
                if (is_array($rate) && null !== ($rate['min_days'] ?? null) && null !== ($rate['max_days'] ?? null) && $rate['min_days'] > $rate['max_days']) {
                    $context->buildViolation('akawaka_seo.channel_settings.days_order')->atPath('[max_days]')->addViolation();
                }
            })],
        ]);
        $resolver->setAllowedTypes('currency', 'string');
    }
}
