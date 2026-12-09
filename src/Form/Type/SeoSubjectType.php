<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Form\Type;

use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** One SeoMetadataType per enabled locale, keyed by locale code; `images` are the media paths of the subject. */
final class SeoSubjectType extends AbstractType
{
    public function __construct(private readonly RepositoryInterface $localeRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var LocaleInterface $locale */
        foreach ($this->localeRepository->findAll() as $locale) {
            $code = (string) $locale->getCode();
            /** @var array<string, array<string, mixed>> $data */
            $data = is_array($options['data']) ? $options['data'] : [];
            $stored = $data[$code]['ogImage'] ?? null;
            /** @var list<string> $images */
            $images = $options['images'];
            // An image stored before the media selector existed (a URL) stays selectable, so that saving the form does not lose it.
            if (is_string($stored) && '' !== $stored && !in_array($stored, $images, true)) {
                $images[] = $stored;
            }

            $builder->add($code, SeoMetadataType::class, ['label' => $locale->getName(), 'og_images' => $images]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // The admin forms validate with the `sylius` group, which would skip the constraints of these unmapped fields.
        $resolver->setDefaults(['validation_groups' => ['Default'], 'images' => []]);
        $resolver->setAllowedTypes('images', 'string[]');
    }
}
