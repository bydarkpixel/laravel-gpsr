<?php

namespace DarkPixel\Gpsr\Commands;

use DarkPixel\Gpsr\HasProductSafety;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class CheckCommand extends Command
{
    protected $signature = 'gpsr:check {models* : Model classes of your products}';

    protected $description = 'List products with missing product safety information';

    public function handle(): int
    {
        $classes = (array) $this->argument('models');

        // Check all names first, so that a typo does not end a long run halfway.
        foreach ($classes as $class) {
            if (! is_a($class, Model::class, true) || ! is_a($class, HasProductSafety::class, true)) {
                $this->error("{$class} is not a model that implements ".HasProductSafety::class.'.');

                return self::INVALID;
            }
        }

        $gaps = 0;

        /** @var list<class-string<Model&HasProductSafety>> $classes */
        foreach ($classes as $class) {
            $gaps += $this->checkProducts($class);
        }

        return $gaps === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  class-string<Model&HasProductSafety>  $class
     */
    protected function checkProducts(string $class): int
    {
        $name = class_basename($class);
        $checked = 0;
        $gaps = 0;

        foreach ((new $class)->newQuery()->scopes(['withProductSafety'])->lazyById(500) as $product) {
            /** @var Model&HasProductSafety $product */
            $checked++;
            $missing = $product->missingSafetyInformation();

            if ($missing === []) {
                continue;
            }

            $gaps++;
            $this->line("{$name} {$product->getKey()}: ".implode(', ', $missing));
        }

        $this->info("{$name}: {$gaps} of {$checked} with gaps.");

        return $gaps;
    }
}
