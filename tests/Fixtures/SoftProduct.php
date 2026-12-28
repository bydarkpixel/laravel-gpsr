<?php

namespace DarkPixel\Gpsr\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;

class SoftProduct extends Product
{
    use SoftDeletes;

    protected $table = 'products';
}
