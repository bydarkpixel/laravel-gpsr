<?php

use DarkPixel\Gpsr\Tests\Fixtures\Product;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

function check(string ...$models): array
{
    $status = Artisan::call('gpsr:check', ['models' => $models ?: [Product::class]]);

    return [$status, trim(Artisan::output())];
}

test('complete products end with 0', function () {
    product();
    product();

    expect(check())->toBe([0, 'Product: 0 of 2 with gaps.']);
});

test('gaps are listed and end with 1', function () {
    product();
    $product = product(['type' => null]);

    expect(check())->toBe([1, "Product {$product->id}: type\nProduct: 1 of 2 with gaps."]);
});

test('a wrong class ends with 2 before anything is checked', function (string $class) {
    product(['type' => null]);

    [$status, $output] = check(Product::class, $class);

    expect($status)->toBe(2)
        ->and($output)->toStartWith("{$class} is not a model")
        ->not->toContain('with gaps');
})->with(['App\Models\Missing', stdClass::class]);

test('the number of queries does not grow with the number of products', function () {
    $countQueries = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        check();

        return count(DB::getQueryLog());
    };
    $add = fn () => product([
        'manufacturer_id' => operator(['country' => 'CN'])->id,
        'responsible_person_id' => operator()->id,
        'warnings' => ['en' => 'Hot.'],
    ]);

    $add();
    $few = $countQueries();

    for ($i = 0; $i < 10; $i++) {
        $add();
    }

    expect($countQueries())->toBe($few);
});

test('products are read in chunks', function () {
    Product::insert(array_fill(0, 501, ['created_at' => now()]));
    DB::enableQueryLog();

    [$status, $output] = check();

    $chunks = array_filter(
        DB::getQueryLog(),
        fn (array $query) => str_contains($query['query'], 'from "products"') && str_contains($query['query'], 'limit 500'),
    );

    expect($status)->toBe(1)
        ->and($output)->toEndWith('Product: 501 of 501 with gaps.')
        ->and($chunks)->toHaveCount(2);
});
