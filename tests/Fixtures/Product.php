<?php

namespace DarkPixel\Gpsr\Tests\Fixtures;

use DarkPixel\Gpsr\HasProductSafety;
use DarkPixel\Gpsr\KeepsProductSafety;
use Illuminate\Database\Eloquent\Model;

class Product extends Model implements HasProductSafety
{
    use KeepsProductSafety;

    protected $guarded = [];
}
