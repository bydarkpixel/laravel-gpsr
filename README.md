# Laravel GPSR

Keep the product safety information of your products and show it with every offer.

```blade
<x-gpsr-product-safety :product="$product" />
```

![The product safety block on a product page: identification with a picture, manufacturer, responsible person and warnings](docs/product-safety.png)

The block has no styles of its own. The page in the picture adds them, and the data is invented.

Online shops in the EU have to show this information with every offer (General Product Safety Regulation (EU) 2023/988, [Article 19](https://eur-lex.europa.eu/eli/reg/2023/988/oj/eng)). The package stores it, shows it and tells you which products have gaps.

- a manufacturer is entered once and used by many products
- warnings in several languages
- a check for one product and a command for all of them
- a block for the product page in English, Slovak, Czech, Polish and German

**This is not legal advice.** The package helps you to follow the rules, but it does not guarantee that your shop complies with the law. Check your case with a lawyer.

## Install

You need PHP 8.3 or newer with the `intl` extension and Laravel 12 or 13.

The package is not on Packagist yet, so tell Composer where it is:

```sh
composer config repositories.gpsr vcs https://github.com/bydarkpixel/laravel-gpsr
composer require bydarkpixel/laravel-gpsr:^0.1
php artisan migrate
```

Composer writes the exact commit into `composer.lock`. Commit that file, and read the [release notes](https://github.com/bydarkpixel/laravel-gpsr/releases) before you update.

If your products have UUID or ULID keys, read [Product keys](#product-keys) before you migrate.

## Set up

### 1. The model

```php
use DarkPixel\Gpsr\HasProductSafety;
use DarkPixel\Gpsr\KeepsProductSafety;

class Product extends Model implements HasProductSafety
{
    use KeepsProductSafety;
}
```

### 2. Manufacturers and responsible persons

Both are economic operators. Enter each of them once.

```php
use DarkPixel\Gpsr\EconomicOperator;

$manufacturer = EconomicOperator::create([
    'name' => 'Northwind Lighting Co., Ltd.',
    'trade_name' => 'Northwind', // registered trade name or trade mark, optional
    'postal_address' => "88 Sample Road\nShenzhen",
    'electronic_address' => 'https://northwind.example.com/contact', // or an e-mail
    'country' => 'CN', // two letter ISO 3166-1 code
]);

$importer = EconomicOperator::create([
    'name' => 'Example Import s.r.o.',
    'postal_address' => "Example Street 12\n811 01 Bratislava",
    'electronic_address' => 'safety@example.com',
    'country' => 'SK',
]);
```

### 3. The information of a product

```php
$product->saveProductSafety([
    'manufacturer_id' => $manufacturer->id,
    'responsible_person_id' => $importer->id,
    'type' => 'LK-200',
    'batch_number' => '2026-11',   // optional
    'serial_number' => null,       // optional
    'identifier' => 'SKU LK200-W', // any other product identifier, optional
    'picture_url' => 'https://example.com/images/lk-200.jpg',
    'warnings' => [
        'en' => "For indoor use only.\nThe lamp head gets hot.",
        'sk' => "Iba na použitie v interiéri.\nHlava lampy sa zahrieva.",
    ],
]);
```

`saveProductSafety()` creates the record or changes only the fields that you pass. Validate input from users before you pass it on.

If your product already has a picture, return it from the model and leave `picture_url` empty:

```php
public function safetyPictureUrl(): ?string
{
    return $this->image?->url;
}

public function safetyPictureRelations(): array
{
    return ['image']; // loaded ahead when many products are checked
}
```

## Find the gaps

```php
$product->missingSafetyInformation(); // ['manufacturer.postal_address', 'warnings.cs']
$product->missingSafetyInformation(['sk', 'pl']); // for other languages than in the settings
```

An empty array means that nothing is missing. Use it, for example, before you publish a product.

| Entry | Meaning |
| --- | --- |
| `manufacturer`, `responsible_person` | none is linked |
| `manufacturer.name` | no name and no trade name |
| `manufacturer.postal_address` | empty |
| `manufacturer.electronic_address` | no e-mail and no address that starts with `http://` or `https://` |
| `manufacturer.country` | no two letter code; without it the package cannot tell whether you need a responsible person |
| `responsible_person.…` | the same four fields |
| `responsible_person.not_in_union` | the responsible person has to be established in the EU |
| `type`, `picture` | empty |
| `warnings.sk` | the product has warnings, but none in this language |

A responsible person is asked for only when the manufacturer is not established in the EU.

For all products:

```sh
php artisan gpsr:check "App\Models\Product"
```

```
Product 3: manufacturer.postal_address, warnings.cs
Product 8: manufacturer, type, picture
Product: 2 of 120 with gaps.
```

| Exit code | Meaning |
| --- | --- |
| `0` | no gaps |
| `1` | at least one product has gaps |
| `2` | a class is not a model with `HasProductSafety` |

The command reads the products in chunks of 500. You can name several classes.

## Show the information

```blade
<x-gpsr-product-safety :product="$product" heading="h3" :picture="false" class="my-8" />
```

| Attribute | Default | What it does |
| --- | --- | --- |
| `heading` | `h2` | the level of the block title, `h1` to `h5`; the headings inside are one level lower |
| `picture` | `true` | set to `false` when the page already shows the picture of the product next to the block |

The language is the language of your app. The block is a `section` with headings and lists, with the classes `gpsr`, `gpsr-product`, `gpsr-picture`, `gpsr-manufacturer`, `gpsr-responsible-person` and `gpsr-warnings`. The law asks you to show the information clearly and visibly, so do not hide the block.

Empty parts are left out, and a product without information renders nothing. The block does not warn you about gaps; the check does.

A warning is shown in the language of the page. If there is none, it is shown in the fallback language, then in any language, and the `lang` attribute says which. The text is escaped and line breaks are kept. E-mails and `http(s)` addresses become links, everything else stays text.

For a list of products load the information together: `Product::withProductSafety()->get()`.

## Which countries count as the EU

The default list has the 27 EU countries and the parts of the EU with a code of their own (Åland and the French outermost regions).

| Case | State on 28 December 2026 | If it applies to you |
| --- | --- | --- |
| Norway, Iceland, Liechtenstein | The regulation is marked as relevant for the EEA, but it is [not yet part of the EEA Agreement](https://www.efta.int/eea-lex/32023R0988); the decision is still a draft. | add `NO`, `IS`, `LI` when it is in force |
| Northern Ireland | The regulation applies there. UK guidance names a responsible operator [in the EU or Northern Ireland](https://www.gov.uk/government/publications/general-product-safety-regulations-northern-ireland/eu-regulation-2023988-on-general-product-safety-detailed-guidance) for that market. | if you sell there, check your case and add `XI` |

`XI` is the code that the EU uses for Northern Ireland. The list is one setting for the whole shop.

## What it does not cover

The package covers the list in Article 19 for your own product pages, and nothing else.

| Not covered | Note |
| --- | --- |
| Labels on the product, the packaging or documents | Articles 9 and 16 ask for them separately |
| Risk assessment, technical documentation, accident reports, recalls | duties of their own |
| Products with their own EU rules | for example food or medicines are outside this regulation, and others such as toys or electronics have more rules |
| Whether a product needs a warning | a product without warnings is not reported |
| Whether a translation is right, or which language a country asks for | you set `languages` |
| Pictograms and files | warnings are plain text |
| Duties of online marketplaces | Article 22 |
| Offers by phone, catalogue or e-mail | the information has to be in those offers too |

The regulation and the [Commission guidelines for businesses](https://eur-lex.europa.eu/eli/C/2025/6233/oj/eng) tell you more.

It goes well with [laravel-omnibus](https://github.com/bydarkpixel/laravel-omnibus), which shows the lowest price of the last 30 days next to a discount on the same product page.

## Product keys

The table `gpsr_product_safety` links to your product with a [polymorphic relation](https://laravel.com/docs/eloquent-relationships#polymorphic-relationships), so integer, UUID and ULID keys work, also for several product models of the same key type. Its column gets the type that Laravel uses for such relations. For UUID or ULID keys, call one of these in the `boot` method of your `AppServiceProvider` before you migrate:

```php
use Illuminate\Database\Schema\Builder;

Builder::morphUsingUuids(); // or Builder::morphUsingUlids()
```

The setting counts for all migrations that run after it. One table cannot hold integer and UUID keys at the same time.

The record is deleted with its product, but not by a soft delete, and not by `Product::query()->delete()`, which does not fire model events. A manufacturer or responsible person that is still linked cannot be deleted.

## Options

```sh
php artisan vendor:publish --tag=gpsr-config   # or gpsr-lang, gpsr-views
```

| Option | Default | What it does |
| --- | --- | --- |
| `countries` | the EU | where a manufacturer needs no responsible person, and where a responsible person can be |
| `languages` | `null`, the language of your app | the languages that every warning has to exist in, such as `['sk', 'cs']` |
| `fallback_language` | `null`, the fallback language of your app | the warning shown when the language of the page has none |

Set `languages` yourself: with `null` the check follows whatever language the current request or command uses. A text for `de` also counts for `de-AT`, not the other way round.

## Development

```sh
composer install
composer check    # code style, static analysis and tests
composer format   # fix the code style
```

## Help

Questions and bugs: [open an issue](https://github.com/bydarkpixel/laravel-gpsr/issues). If you want somebody to set this up for you, write to [DarkPixel](https://dark-pixel.com).

## License

MIT
