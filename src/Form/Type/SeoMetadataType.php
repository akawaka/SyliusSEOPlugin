<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

/**
 * SEO overrides of one locale, edited as an array (the entity is created by the persister).
 * The Open Graph image is chosen among the media of the subject (`og_images`, their paths).
 */
final class SeoMetadataType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Without a stored row the robots checkboxes must start ticked (index, follow are the defaults), otherwise saving the
        // form untouched would store noindex,nofollow.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $data = $event->getData();
            $event->setData((is_array($data) ? $data : []) + ['robotsIndex' => true, 'robotsFollow' => true]);
        });

        /** @var list<string> $ogImages */
        $ogImages = $options['og_images'];

        $builder
            ->add('metaTitle', TextType::class, [
                'label' => 'akawaka_seo.form.meta_title',
                'required' => false,
                'constraints' => [new Length(max: 255)],
            ])
            ->add('metaDescription', TextareaType::class, [
                'label' => 'akawaka_seo.form.meta_description',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('canonicalUrl', TextType::class, [
                'label' => 'akawaka_seo.form.canonical_url',
                'required' => false,
                'constraints' => [new Length(max: 2048), new Regex(pattern: '#^(https?://|/)#', message: 'akawaka_seo.form.url_format')],
            ])
            ->add('robotsIndex', CheckboxType::class, [
                'label' => 'akawaka_seo.form.robots_index',
                'required' => false,
            ])
            ->add('robotsFollow', CheckboxType::class, [
                'label' => 'akawaka_seo.form.robots_follow',
                'required' => false,
            ])
            ->add('ogTitle', TextType::class, [
                'label' => 'akawaka_seo.form.og_title',
                'required' => false,
                'constraints' => [new Length(max: 255)],
            ])
            ->add('ogDescription', TextareaType::class, [
                'label' => 'akawaka_seo.form.og_description',
                'required' => false,
                'attr' => ['rows' => 2],
            ])
            ->add('ogImage', ChoiceType::class, [
                'label' => 'akawaka_seo.form.og_image',
                'help' => 'akawaka_seo.form.og_image_help',
                'required' => false,
                'expanded' => true,
                'multiple' => false,
                'choices' => array_combine($ogImages, $ogImages),
                'placeholder' => 'akawaka_seo.form.og_image_default',
                'empty_data' => null,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['label' => false, 'og_images' => []]);
        $resolver->setAllowedTypes('og_images', 'string[]');
    }
}
