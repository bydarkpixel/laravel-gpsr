<?php

namespace DarkPixel\Gpsr\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

class UlidProduct extends Product
{
    use HasUlids;

    protected $table = 'string_key_products';
}
