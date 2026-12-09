<?php

declare(strict_types=1);

namespace Tests\Akawaka\SyliusSEOPlugin\Functional;

use Akawaka\SyliusSEOPlugin\Entity\SeoMetadata;
use Sylius\Component\Core\Model\ProductImage;

final class AdminSeoFormTest extends FunctionalTestCase
{
    public function testProductEditFormExposesSeoFields(): void
    {
        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $this->firstProduct()->getId() . '/edit');

        self::assertResponseIsSuccessful();
        self::assertGreaterThan(0, $crawler->filter('input[name$="[akawaka_seo][en_US][metaTitle]"]')->count());
        self::assertGreaterThan(0, $crawler->filter('textarea[name$="[akawaka_seo][en_US][metaDescription]"]')->count());
        self::assertGreaterThan(0, $crawler->filter('.accordion .accordion-item .accordion-collapse.show input[name$="[akawaka_seo][en_US][metaTitle]"]')->count());
    }

    public function testSerpPreviewShowsTheStorefrontUrlOfTheProduct(): void
    {
        $product = $this->firstProduct();
        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $product->getId() . '/edit');

        self::assertStringEndsWith($this->productUrl($product), trim($crawler->filter('.collapse.show [data-seo-serp-url]')->text()));
    }

    public function testSubmittingTheProductFormStoresSeoMetadata(): void
    {
        $this->logInAsAdministrator();
        $product = $this->firstProduct();
        $productId = (int) $product->getId();
        $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');

        $form = $crawler->filter('form[name="sylius_admin_product"]')->form();
        $form['sylius_admin_product[akawaka_seo][en_US][metaTitle]'] = 'Stored title';
        $form['sylius_admin_product[akawaka_seo][en_US][metaDescription]'] = 'Stored description';
        $form['sylius_admin_product[akawaka_seo][en_US][robotsIndex]']->untick();
        $this->client->submit($form);

        self::assertResponseRedirects();

        $this->entityManager()->clear();
        $stored = $this->entityManager()->getRepository(SeoMetadata::class)->findOneBy(['subjectType' => 'product', 'subjectId' => $productId, 'locale' => 'en_US']);

        self::assertInstanceOf(SeoMetadata::class, $stored);
        self::assertSame('Stored title', $stored->getMetaTitle());
        self::assertSame('Stored description', $stored->getMetaDescription());
        self::assertFalse($stored->isRobotsIndex());

        $crawler = $this->client->request('GET', $this->productUrl($this->firstProduct()));
        self::assertSame('Stored title', $crawler->filter('title')->text());
    }

    public function testSubmittingTheTaxonFormStoresSeoMetadata(): void
    {
        $this->logInAsAdministrator();
        $taxon = static::getContainer()->get('sylius.repository.taxon')->findOneBy(['code' => 't_shirts']);
        \assert(null !== $taxon);
        $taxonId = (int) $taxon->getId();

        $crawler = $this->client->request('GET', '/admin/taxons/' . $taxonId . '/edit');
        self::assertResponseIsSuccessful();

        self::assertStringContainsString('/en_US/taxons/' . $taxon->getTranslation('en_US')->getSlug(), $crawler->filter('.collapse.show [data-seo-serp-url]')->text());

        $form = $crawler->filter('form[name="sylius_admin_taxon"]')->form();
        $form['sylius_admin_taxon[akawaka_seo][en_US][metaTitle]'] = 'Taxon SEO title';
        $this->client->submit($form);

        $this->entityManager()->clear();
        $stored = $this->entityManager()->getRepository(SeoMetadata::class)->findOneBy(['subjectType' => 'taxon', 'subjectId' => $taxonId, 'locale' => 'en_US']);

        self::assertInstanceOf(SeoMetadata::class, $stored);
        self::assertSame('Taxon SEO title', $stored->getMetaTitle());
    }

    public function testInvalidUrlsAreRejectedAndNothingIsStored(): void
    {
        $this->logInAsAdministrator();
        $productId = (int) $this->firstProduct()->getId();
        $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');

        $form = $crawler->filter('form[name="sylius_admin_product"]')->form();
        $form['sylius_admin_product[akawaka_seo][en_US][canonicalUrl]'] = 'javascript:alert(1)';
        $crawler = $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The URL must start with', $crawler->text());
        self::assertSame(0, $this->entityManager()->getRepository(SeoMetadata::class)->count([]));
    }

    public function testDeletingASubjectRemovesItsSeoRows(): void
    {
        $product = $this->firstProduct();
        $this->createSeoMetadata($product);
        $this->createSeoMetadata($product, 'fr_FR');
        $this->entityManager()->flush();

        $dispatcher = static::getContainer()->get('event_dispatcher');
        $dispatcher->dispatch(new \Sylius\Resource\Symfony\EventDispatcher\GenericEvent($product), 'sylius.product.pre_delete');
        $dispatcher->dispatch(new \Sylius\Resource\Symfony\EventDispatcher\GenericEvent($product), 'sylius.product.post_delete');

        self::assertSame(0, $this->entityManager()->getRepository(SeoMetadata::class)->count([]));
    }

    public function testRobotsCheckboxesAreTickedByDefaultAndSavingUntouchedStoresNothing(): void
    {
        $this->logInAsAdministrator();
        $productId = (int) $this->firstProduct()->getId();
        $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');

        self::assertCount(1, $crawler->filter('input[name$="[akawaka_seo][en_US][robotsIndex]"][checked]'));
        self::assertCount(1, $crawler->filter('input[name$="[akawaka_seo][en_US][robotsFollow]"][checked]'));

        $this->client->submit($crawler->filter('form[name="sylius_admin_product"]')->form());
        self::assertResponseRedirects();

        $this->entityManager()->clear();
        self::assertCount(0, $this->entityManager()->getRepository(SeoMetadata::class)->findBy(['subjectId' => $productId]), 'The defaults are not stored.');
    }

    public function testAStoredLocaleDoesNotChangeTheDefaultsOfTheOthers(): void
    {
        $product = $this->firstProduct();
        $productId = (int) $product->getId();
        $metadata = $this->createSeoMetadata($product, 'de_DE');
        $metadata->setRobotsIndex(false);
        $this->entityManager()->flush();

        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');

        self::assertCount(0, $crawler->filter('input[name$="[akawaka_seo][de_DE][robotsIndex]"][checked]'));
        self::assertCount(1, $crawler->filter('input[name$="[akawaka_seo][en_US][robotsIndex]"][checked]'));
    }

    public function testEmptyFieldsShowTheRealDefaultsAsPlaceholder(): void
    {
        $product = $this->firstProduct();
        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $product->getId() . '/edit');

        $expected = $product->getTranslation('en_US')->getName() . ' | ' . $product->getChannels()->first()->getName();
        self::assertSame($expected, $crawler->filter('input[name$="[akawaka_seo][en_US][metaTitle]"]')->attr('placeholder'));
        self::assertSame($expected, $crawler->filter('input[name$="[akawaka_seo][en_US][ogTitle]"]')->attr('placeholder'));
        self::assertStringNotContainsString('Default template', $crawler->filter('.collapse.show [data-seo-block]')->html());
    }

    public function testTheSocialPreviewIsRenderedNextToTheSerpPreview(): void
    {
        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $this->firstProduct()->getId() . '/edit');

        self::assertCount(1, $crawler->filter('.collapse.show [data-seo-serp-title]'));
        self::assertCount(1, $crawler->filter('.collapse.show [data-seo-social]'));
        self::assertCount(1, $crawler->filter('.collapse.show [data-seo-social-title]'));
    }

    public function testTheOpenGraphImageIsChosenAmongTheMediaOfTheProduct(): void
    {
        $product = $this->firstProduct();
        $productId = (int) $product->getId();
        $image = new ProductImage();
        $image->setType('main');
        $image->setPath('test/og-choice.jpg');
        $product->addImage($image);
        $this->entityManager()->flush();

        try {
            $this->logInAsAdministrator();
            $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');
            $radios = $crawler->filter('.collapse.show input[type="radio"][name$="[akawaka_seo][en_US][ogImage]"]');
            self::assertGreaterThanOrEqual(2, $radios->count(), 'The automatic choice and the media of the product.');
            self::assertCount(0, $crawler->filter('input[type="text"][name$="[akawaka_seo][en_US][ogImage]"]'));

            $form = $crawler->filter('form[name="sylius_admin_product"]')->form();
            $form['sylius_admin_product[akawaka_seo][en_US][ogImage]']->select('test/og-choice.jpg');
            $this->client->submit($form);
            self::assertResponseRedirects();

            $this->entityManager()->clear();
            $stored = $this->entityManager()->getRepository(SeoMetadata::class)->findOneBy(['subjectType' => 'product', 'subjectId' => $productId, 'locale' => 'en_US']);
            self::assertSame('test/og-choice.jpg', $stored?->getOgImage());

            $crawler = $this->client->request('GET', $this->productUrl($this->firstProduct()));
            self::assertStringContainsString('test/og-choice.jpg', (string) $crawler->filter('meta[property="og:image"]')->attr('content'));
        } finally {
            $this->entityManager()->clear();
            $product = $this->firstProduct();
            foreach ($product->getImages() as $productImage) {
                if ('test/og-choice.jpg' === $productImage->getPath()) {
                    $product->removeImage($productImage);
                }
            }
            $this->entityManager()->flush();
        }
    }

    public function testAnOpenGraphUrlStoredBeforeTheMediaSelectorSurvivesASave(): void
    {
        $product = $this->firstProduct();
        $productId = (int) $product->getId();
        $metadata = $this->createSeoMetadata($product);
        $metadata->setOgImage('https://example.com/legacy.png');
        $this->entityManager()->flush();

        $this->logInAsAdministrator();
        $crawler = $this->client->request('GET', '/admin/products/' . $productId . '/edit');
        self::assertCount(1, $crawler->filter('.collapse.show input[type="radio"][value="https://example.com/legacy.png"][checked]'));

        $form = $crawler->filter('form[name="sylius_admin_product"]')->form();
        $form['sylius_admin_product[akawaka_seo][en_US][metaTitle]'] = 'Another title';
        $this->client->submit($form);
        self::assertResponseRedirects();

        $this->entityManager()->clear();
        $stored = $this->entityManager()->getRepository(SeoMetadata::class)->findOneBy(['subjectType' => 'product', 'subjectId' => $productId, 'locale' => 'en_US']);
        self::assertSame('https://example.com/legacy.png', $stored?->getOgImage());
        self::assertSame('Another title', $stored->getMetaTitle());
    }
}
