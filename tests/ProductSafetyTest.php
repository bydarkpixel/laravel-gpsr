<?php

use DarkPixel\Gpsr\ProductSafety;
use DarkPixel\Gpsr\Tests\Fixtures\Product;
use DarkPixel\Gpsr\Tests\Fixtures\SoftProduct;
use DarkPixel\Gpsr\Tests\Fixtures\UlidProduct;
use DarkPixel\Gpsr\Tests\Fixtures\UuidProduct;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

test('saving twice keeps one record', function () {
    $product = Product::create();

    $product->saveProductSafety(['type' => 'A']);
    $product->saveProductSafety(['batch_number' => '1']);

    expect(ProductSafety::count())->toBe(1)
        ->and($product->productSafety->only('type', 'batch_number'))->toBe(['type' => 'A', 'batch_number' => '1']);
});

test('one manufacturer serves many products', function () {
    $manufacturer = operator();
    $first = product(['manufacturer_id' => $manufacturer->id]);
    $second = product(['manufacturer_id' => $manufacturer->id]);

    $manufacturer->update(['postal_address' => 'New Street 2']);

    expect($first->productSafety->manufacturer->postal_address)->toBe('New Street 2')
        ->and($second->productSafety->manufacturer->is($manufacturer))->toBeTrue()
        ->and($first->productSafety->product->is($first))->toBeTrue();
});

test('a manufacturer in use cannot be deleted', function () {
    product()->productSafety->manufacturer->delete();
})->throws(QueryException::class);

test('the information goes when the product goes', function () {
    product()->delete();

    expect(ProductSafety::count())->toBe(0);
});

test('a soft deleted product keeps its information', function () {
    $product = SoftProduct::create();
    $product->saveProductSafety(['type' => 'A']);

    $product->delete();
    expect(ProductSafety::count())->toBe(1);

    $product->forceDelete();
    expect(ProductSafety::count())->toBe(0);
});

test('products with UUID and ULID keys', function (string $class, string $useKeys) {
    Schema::create('string_key_products', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->timestamps();
    });
    Schema::drop('gpsr_product_safety');
    Schema::drop('gpsr_economic_operators');

    Builder::$useKeys();

    try {
        (require __DIR__.'/../database/migrations/2026_12_28_000000_create_gpsr_tables.php')->up();

        $product = $class::create();
        $product->saveProductSafety([
            'manufacturer_id' => operator()->id,
            'type' => 'A',
            'picture_url' => '/a.jpg',
        ]);

        expect(Schema::getColumnType('gpsr_product_safety', 'product_id'))->toBe('varchar')
            ->and($class::query()->withProductSafety()->sole()->missingSafetyInformation())->toBe([]);

        $this->artisan('gpsr:check', ['models' => [$class]])->assertExitCode(0);
    } finally {
        Builder::$defaultMorphKeyType = 'int';
    }
})->with([
    'UUID' => [UuidProduct::class, 'morphUsingUuids'],
    'ULID' => [UlidProduct::class, 'morphUsingUlids'],
]);
