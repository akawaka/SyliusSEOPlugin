<p align="center">
    <img src="docs/logo-akawaka.png" width="500" alt="AKAWAKA">
</p>

<p align="center">
AKAWAKA is a software development company specializing in e-commerce platforms and custom web applications.
We help businesses evolve or rebuild their platforms with a pragmatic approach: improving existing solutions or starting from scratch, notably with Sylius.
Our team also handles data migration, SEO preservation, and business continuity.
With strong expertise in PHP and Symfony, Akawaka builds web solutions tailored to our clients’ business needs.
</p>

<h1 align="center">Akawaka Sylius SEO Plugin</h1>

<p align="center">Meta tags, canonical, <code>hreflang</code>, Open Graph for <strong>Sylius 2.x</strong>, with per-entity overrides and configurable default templates.</p>

## Features

- **Meta title and description** per product and taxon, translated per locale, edited in an **SEO tab** of the admin forms with a search result (SERP) preview, a social network (Open Graph) preview and character counters. An empty field shows, as placeholder and in both previews, what is actually published (the default template rendered for the item and the locale).
- **Default templates** per subject type (`{name} | {channel}`), used whenever a field is empty; the description is stripped of HTML and truncated.
- **Canonical URL** (current URL by default, overridable) and **robots** (`index`/`noindex`, `follow`/`nofollow`).
- **`hreflang` alternates** for every locale enabled in the channel, plus `x-default` (the channel default locale).
- **Category listings**: a paginated page (`?page=N`) is its own canonical with a « Page N » title suffix; any filtered or sorted listing (any other query parameter, whatever the search plugin) is `noindex,follow` and canonicalised to the bare category.
- **Open Graph** tags (no `twitter:*` tag: social networks fall back on Open Graph). The picture is chosen in the SEO tab among the media of the product or category, the first one by default; images stored as a URL by earlier versions keep working.
- **JSON-LD** structured data: `Organization` and `WebSite` on the home page, `BreadcrumbList`, `Product` with `Offer` / `AggregateOffer` (with `itemCondition`) and `AggregateRating`; optional `brand`, `gtin`, `mpn`, `Review`, and the return policy and shipping rates of each channel (see [Structured data](#structured-data)).
- **XML sitemap** (`/sitemap.xml`): paginated product and taxon sections with `hreflang` alternates and images; `noindex` pages are left out.
- **`robots.txt`** per channel (`/robots.txt`), editable in the channel form, with a default content and an automatic `Sitemap:` line.
- **Redirections** 301/302 managed in **SEO → Redirections**, applied when a URL answers 404, with hit counters. A 301 is created automatically when the slug of a product or taxon changes (existing chains are collapsed).
- **SEO audit** (**SEO → SEO audit**): missing, too short or too long titles and descriptions, duplicated titles, `noindex` pages, products without image, per channel and locale. Product and taxon images lacking an alt text are listed one by one with an input and a button suggesting the name of the product or taxon. Titles, descriptions and `noindex` issues of products and taxons are editable in place too (a character counter shows the recommended length), and the **Save** button of the header writes every edited field. Alt texts are applied to the storefront `<img>` tags whatever the theme, by matching the image file, so no Sylius template is overridden.
- **Akawaka CMS plugin integration** (optional, see [CMS pages](#cms-pages)).
- **Akawaka OpenSearch plugin integration** (optional, see [Site search](#site-search)).
- Rendered automatically in the `<head>` of the Sylius shop through a twig hook. Translations: English and French.


## Requirements

- PHP 8.2+
- Sylius 2.0+

## Installation

Add the [Akawaka Flex recipes](https://github.com/akawaka/symfony-recipes) endpoint to your project, then require the plugin:

```bash
composer config --json extra.symfony.endpoint '["https://api.github.com/repos/akawaka/symfony-recipes/contents/index.json?ref=flex/main","flex://defaults"]'
composer require akawaka/sylius-seo-plugin
```

Symfony Flex registers the bundle and creates `config/packages/akawaka_seo.yaml` and `config/routes/akawaka_seo.yaml` (see [Manual installation](#manual-installation-without-flex) for their content).

If `public/robots.txt` or `public/sitemap.xml` exist, the web server serves them instead of the plugin: remove them.

Then update the database:

```bash
bin/console doctrine:migrations:migrate
```

### Manual installation (without Flex)

Replace the first step above with:

```bash
composer require akawaka/sylius-seo-plugin
```

Register the bundle and import the configuration:

```php
// config/bundles.php
return [
    // ...
    AKAWAKA\SyliusSEOPlugin\AKAWAKASyliusSEOPlugin::class => ['all' => true],
];
```

```yaml
# config/packages/akawaka_seo.yaml
imports:
    - { resource: '@AKAWAKASyliusSEOPlugin/config/config.yaml' }
```

```yaml
# config/routes/akawaka_seo.yaml
akawaka_seo_admin:
    resource: '@AKAWAKASyliusSEOPlugin/config/routes/admin.yaml'

akawaka_seo_shop:
    resource: '@AKAWAKASyliusSEOPlugin/config/routes/shop.yaml'
```

## Configuration

```yaml
# config/packages/akawaka_seo.yaml
akawaka_sylius_seo:
    description_max_length: 160
    sitemap:
        page_size: 5000   # URLs per sitemap section (max 50000)
    subjects:
        product:
            class: Sylius\Component\Core\Model\ProductInterface
            title_template: '{name} | {channel}'
            description_template: '{description}'
        taxon:
            class: Sylius\Component\Core\Model\TaxonInterface
            title_template: '{name} | {channel}'
            description_template: '{description}'
```

Available placeholders: `{name}`, `{description}`, `{channel}` and any property of the entity through `{subject.code}`; unknown placeholders render empty.

## Structured data

Sylius has no brand or GTIN field: point the plugin to the product attributes holding them. Accepted reviews are printed by default (5 at most, `reviews_limit: 0` disables them).

```yaml
akawaka_sylius_seo:
    structured_data:
        brand_attribute: brand      # product attribute code
        gtin_attribute: ean
        mpn_attribute: ~
        reviews_limit: 5
```

The **organization** and, for Google Merchant listings, the **return policy** and the **shipping rates** are edited by the administrators in **Configuration → Channels**, in the *Organization, return policy and shipping* card of the channel form:

- site name (defaults to the channel name, which the field shows as its placeholder), used by `Organization`, `WebSite` and `og:site_name`;
- logo (absolute URL, or a path starting with a slash) and official profiles, one URL per line, printed as `logo` and `sameAs` in the `Organization`;
- return window in days, countries where returns are accepted, and who pays the return shipping;
- one line per shipping rate: destination country, cost (in the channel base currency) and delivery time in days. Add several lines for several carriers or countries; every line is printed as an `OfferShippingDetails` on the offers of the products of that channel.

The rates are entered by hand: they are not computed from the Sylius shipping methods. A policy needs both a window and at least one country, otherwise it is not printed.

## CMS pages

If the [Akawaka Sylius CMS plugin](https://github.com/akawaka/sylius-cms-plugin) is installed, this plugin covers its pages too. Nothing is required: the integration is enabled when the CMS bundle is registered, and the SEO plugin never depends on it.

- the published pages are listed in the sitemap (`/sitemap-page-N.xml`) with their `hreflang` alternates;
- the audit checks their meta title and description (the CMS fields) and links to the CMS page editor;
- changing the slug of a page creates a 301 redirect;
- `Organization` and `BreadcrumbList` JSON-LD are added to the page.

The SEO fields of a page (meta title, description, Open Graph image) stay edited in the CMS plugin, which also prints the meta tags, canonical and `hreflang` of its pages: this plugin does not duplicate them.

## Site search

If the [Akawaka Sylius OpenSearch plugin](https://github.com/akawaka/sylius-open-search-plugin) is installed, the `WebSite` JSON-LD of the home page declares its search page as a `SearchAction` (sitelinks search box): `/{locale}/search?q={search_term_string}`. Nothing is required: the integration is enabled when the OpenSearch bundle is registered, the route is read from it and the SEO plugin never depends on it. Without it the home page still prints `Organization` and `WebSite`, without the search action.

## Theming

The tags are rendered by `templates/shop/head.html.twig`. Override it in your application:

```
templates/bundles/AKAWAKASyliusSEOPlugin/shop/head.html.twig
```

## Development

```bash
make init            # start the containers (PHP, MySQL, nginx, mailhog) and install dependencies
make database-init   # create the test application database, run migrations and load the Sylius fixtures
make frontend        # build the assets of the test application (only to browse it)
make test            # ECS, PHPStan (level max), PHPUnit
```

Project run at [http://plugin.localhost](http://plugin.localhost)

Project conventions are listed in [`AGENTS.md`](AGENTS.md).

## License

MIT.
