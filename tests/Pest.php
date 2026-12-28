<?php

use DarkPixel\Gpsr\EconomicOperator;
use DarkPixel\Gpsr\Tests\Fixtures\Product;
use DarkPixel\Gpsr\Tests\TestCase;

pest()->extend(TestCase::class)->in(__DIR__);

/**
 * @param  array<string, mixed>  $attributes
 */
function operator(array $attributes = []): EconomicOperator
{
    return EconomicOperator::create([
        'name' => 'Example Lamps s.r.o.',
        'postal_address' => "Example Street 1\n811 01 Bratislava",
        'electronic_address' => 'safety@example.com',
        'country' => 'SK',
        ...$attributes,
    ]);
}

/**
 * A product with everything Article 19 asks for, unless you change it.
 *
 * @param  array<string, mixed>  $attributes
 */
function product(array $attributes = []): Product
{
    $product = Product::create();

    $product->saveProductSafety([
        'manufacturer_id' => operator()->id,
        'type' => 'LK-200',
        'picture_url' => 'https://example.com/lamp.jpg',
        ...$attributes,
    ]);

    return $product->fresh();
}
