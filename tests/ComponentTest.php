<?php

use DarkPixel\Gpsr\Labels;
use DarkPixel\Gpsr\Tests\Fixtures\Product;
use Illuminate\Support\Facades\Blade;

function block(Product $product, string $attributes = ''): string
{
    return Blade::render("<x-gpsr-product-safety :product=\"\$product\" {$attributes} />", ['product' => $product]);
}

function text(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))));
}

test('the block shows what Article 19 lists', function () {
    $product = product([
        'manufacturer_id' => operator(['name' => 'Far East Lighting Ltd.', 'trade_name' => 'Lumo', 'country' => 'CN'])->id,
        'responsible_person_id' => operator(['name' => 'Example Import s.r.o.'])->id,
        'batch_number' => 'B-7',
        'serial_number' => 'S-9',
        'identifier' => 'GTIN 04012345000009',
        'warnings' => ['en' => "Indoor use only.\nHot surface."],
    ]);
    $html = block($product);

    expect(text($html))->toBe(
        'Product safety Product identification Type LK-200 Batch number B-7 Serial number S-9 Product identifier GTIN 04012345000009 '
        .'Manufacturer Far East Lighting Ltd. Lumo Postal address Example Street 1 811 01 BratislavaChina Electronic address safety@example.com '
        .'Responsible person Example Import s.r.o. Postal address Example Street 1 811 01 BratislavaSlovakia Electronic address safety@example.com '
        .'Warnings and safety information Indoor use only. Hot surface.'
    )
        ->and($html)->toContain('src="https://example.com/lamp.jpg"')
        ->toContain('alt="Picture of the product LK-200"')
        ->toContain('<a href="mailto:safety@example.com">')
        ->toContain('<p lang="en">Indoor use only.<br />');
});

test('the block speaks five languages', function (string $locale, string $manufacturer, string $responsiblePerson, string $country) {
    app()->setLocale($locale);

    $product = product([
        'manufacturer_id' => operator(['country' => 'CN'])->id,
        'responsible_person_id' => operator(['country' => 'DE'])->id,
    ]);

    expect(text(block($product)))->toContain($manufacturer, $responsiblePerson, $country);
})->with([
    ['en', 'Manufacturer', 'Responsible person', 'Germany'],
    ['sk', 'Výrobca', 'Zodpovedná osoba', 'Nemecko'],
    ['cs', 'Výrobce', 'Odpovědná osoba', 'Německo'],
    ['pl', 'Producent', 'Osoba odpowiedzialna', 'Niemcy'],
    ['de', 'Hersteller', 'Verantwortliche Person', 'Deutschland'],
]);

test('a regional language uses the texts of its language', function (string $locale, string $title) {
    app()->setLocale($locale);

    expect(text(block(product())))->toStartWith($title);
})->with([
    ['de_AT', 'Produktsicherheit'],
    ['de-CH', 'Produktsicherheit'],
    ['sk_SK', 'Bezpečnosť'],
    ['fr_FR', 'Product safety'],
]);

test('batch and serial numbers have their own words', function (string $locale, string $batch, string $serial) {
    expect(Labels::get('batch_number', $locale))->toBe($batch)
        ->and(Labels::get('serial_number', $locale))->toBe($serial);
})->with([
    ['cs', 'Číslo šarže', 'Sériové číslo'],
    ['pl', 'Numer partii', 'Numer seryjny'],
]);

test('every language has the same texts', function (string $locale) {
    $english = require __DIR__.'/../lang/en/product-safety.php';
    $translated = require __DIR__."/../lang/{$locale}/product-safety.php";

    expect(array_keys($translated))->toBe(array_keys($english))
        ->and(array_filter($translated, blank(...)))->toBe([]);
})->with(['sk', 'cs', 'pl', 'de']);

test('Northern Ireland has a name', function () {
    expect(operator(['country' => 'XI'])->countryName('sk'))->toBe('Severné Írsko');
});

test('stored text cannot add markup or scripts', function () {
    $attack = '"><script>alert(1)</script>';
    $product = product([
        'manufacturer_id' => operator([
            'name' => $attack, 'trade_name' => $attack, 'postal_address' => $attack,
            'electronic_address' => 'javascript:alert(1)',
        ])->id,
        'type' => $attack,
        'batch_number' => $attack,
        'picture_url' => $attack,
        'warnings' => ['en' => $attack],
    ]);

    expect(block($product))
        ->not->toContain('<script>')
        ->not->toContain('href=')
        ->toContain('javascript:alert(1)');
});

test('a warning falls back to another language and says which', function () {
    config(['gpsr.fallback_language' => 'cs']);
    app()->setLocale('pl');

    expect(block(product(['warnings' => ['de' => 'Heiß.', 'cs' => 'Horké.']])))->toContain('<p lang="cs">Horké.</p>')
        ->and(block(product(['warnings' => ['de' => 'Heiß.']])))->toContain('<p lang="de">Heiß.</p>');
});

test('the warning in the language of the page wins', function () {
    app()->setLocale('de_AT');

    expect(block(product(['warnings' => ['en' => 'Hot.', 'de' => 'Heiß.']])))->toContain('<p lang="de">Heiß.</p>');
});

test('the heading is linked to the section and its level can be chosen', function () {
    $html = block(product(), 'heading="h3" class="mt-8"');

    preg_match('/aria-labelledby="([^"]+)"/', $html, $section);

    expect($html)->toContain('class="gpsr mt-8"')
        ->toContain("<h3 id=\"{$section[1]}\">")
        ->toContain('<h4>Manufacturer</h4>')
        ->and(block(product(), 'heading="h9"'))->toContain('<h2 id=');
});

test('the picture can be left out', function () {
    expect(block(product(), ':picture="false"'))->not->toContain('<img');
});

test('empty parts are left out', function () {
    $product = Product::create();
    $product->saveProductSafety(['type' => 'LK-200']);

    expect(text(block($product)))->toBe('Product safety Product identification Type LK-200');
});

test('a product without information renders nothing', function () {
    $empty = Product::create();
    $empty->saveProductSafety(['type' => ' ', 'warnings' => ['en' => '']]);

    expect(trim(block(Product::create())))->toBe('')
        ->and(trim(block($empty)))->toBe('');
});
