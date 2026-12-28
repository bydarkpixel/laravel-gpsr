<?php

use DarkPixel\Gpsr\Tests\Fixtures\Product;

test('a complete product misses nothing', function () {
    expect(product()->missingSafetyInformation())->toBe([]);
});

test('a product without any information', function () {
    expect(Product::create()->missingSafetyInformation())->toBe(['manufacturer', 'type', 'picture']);
});

test('every part of the manufacturer is asked for', function () {
    $manufacturer = operator(['name' => null, 'postal_address' => ' ', 'electronic_address' => null, 'country' => null]);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())->toBe([
        'manufacturer.name', 'manufacturer.postal_address', 'manufacturer.electronic_address', 'manufacturer.country',
    ]);
});

test('a trade name can stand for the name', function () {
    $manufacturer = operator(['name' => null, 'trade_name' => 'Lumo']);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())->toBe([]);
});

test('a country that is not a code is reported', function () {
    $manufacturer = operator(['country' => 'Slovakia']);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())
        ->toBe(['manufacturer.country']);
});

test('a manufacturer in the Union needs no responsible person', function (string $country) {
    $manufacturer = operator(['country' => $country]);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())->toBe([]);
})->with(['SK', 'de', ' fr ', 'IE', 'GR', 'RE', 'AX']);

test('a manufacturer outside the Union needs a responsible person', function (string $country) {
    $manufacturer = operator(['country' => $country]);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())
        ->toBe(['responsible_person']);
})->with(['CN', 'GB', 'US', 'CH', 'NO', 'IS', 'LI', 'XI']);

test('the list of countries can be changed', function () {
    config(['gpsr.countries' => ['SK', 'NO']]);
    $manufacturer = operator(['country' => 'NO']);

    expect(product(['manufacturer_id' => $manufacturer->id])->missingSafetyInformation())->toBe([]);
});

test('the responsible person has to be complete and in the Union', function () {
    $attributes = ['manufacturer_id' => operator(['country' => 'CN'])->id];

    $complete = product([...$attributes, 'responsible_person_id' => operator()->id]);
    $incomplete = product([...$attributes, 'responsible_person_id' => operator(['postal_address' => null])->id]);
    $outside = product([...$attributes, 'responsible_person_id' => operator(['country' => 'GB'])->id]);

    expect($complete->missingSafetyInformation())->toBe([])
        ->and($incomplete->missingSafetyInformation())->toBe(['responsible_person.postal_address'])
        ->and($outside->missingSafetyInformation())->toBe(['responsible_person.not_in_union']);
});

test('only an e-mail or a web address is an electronic address', function (string $address, ?string $link) {
    $manufacturer = operator(['electronic_address' => $address]);

    expect($manufacturer->electronicAddressLink())->toBe($link)
        ->and($manufacturer->missingFields())->toBe($link === null ? ['electronic_address'] : []);
})->with([
    ['safety@example.com', 'mailto:safety@example.com'],
    ['a?subject=x&b@example.com', 'mailto:a%3Fsubject%3Dx%26b@example.com'],
    ['info@čajovňa.sk', 'mailto:info@xn--ajova-gya13b.sk'],
    ['"a@b?bcc=x@y.com&c"@example.com', 'mailto:%22a%40b%3Fbcc%3Dx%40y.com%26c%22@example.com'],
    ['safety@', null],
    ['čajovňa.sk', null],
    ['https://example.com/contact', 'https://example.com/contact'],
    ['HTTP://example.com/kontakt-čeština', 'HTTP://example.com/kontakt-čeština'],
    ['javascript:alert(1)', null],
    ['data:text/html,x', null],
    ['//example.com', null],
    ['www.example.com', null],
    ['https://', null],
    ['https://exa mple.com', null],
    ['+421 900 000 000', null],
]);

test('a product without warnings needs no translation', function () {
    config(['gpsr.languages' => ['sk', 'cs']]);

    expect(product(['warnings' => ['en' => '  ', 'sk' => null]])->missingSafetyInformation())->toBe([]);
});

test('warnings have to exist in every required language', function () {
    config(['gpsr.languages' => ['sk', 'cs', 'de-AT']]);
    $product = product(['warnings' => ['sk' => 'Horúce.', 'cs' => '', 'de' => 'Heiß.']]);

    expect($product->missingSafetyInformation())->toBe(['warnings.cs'])
        ->and($product->missingSafetyInformation(['de_AT', 'pl']))->toBe(['warnings.pl']);
});

test('a regional text does not serve the whole language', function () {
    $product = product(['warnings' => ['de_AT' => 'Heiß.']]);

    expect($product->missingSafetyInformation(['de-AT']))->toBe([])
        ->and($product->missingSafetyInformation(['de']))->toBe(['warnings.de']);
});

test('without a setting the language of the app is required', function () {
    app()->setLocale('pl');

    expect(product(['warnings' => ['en' => 'Hot.']])->missingSafetyInformation())->toBe(['warnings.pl']);
});

test('your own picture counts', function () {
    $product = new class extends Product
    {
        protected $table = 'products';

        public function safetyPictureUrl(): string
        {
            return '/images/lamp.jpg';
        }
    };
    $product->save();

    expect($product->missingSafetyInformation())->toBe(['manufacturer', 'type']);
});
