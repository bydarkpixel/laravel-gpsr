<?php

namespace DarkPixel\Gpsr\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class UuidProduct extends Product
{
    use HasUuids;

    protected $table = 'string_key_products';
}
