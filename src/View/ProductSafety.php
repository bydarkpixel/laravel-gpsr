<?php

namespace DarkPixel\Gpsr\View;

use DarkPixel\Gpsr\HasProductSafety;
use DarkPixel\Gpsr\Labels;
use DarkPixel\Gpsr\ProductSafety as ProductSafetyRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;

class ProductSafety extends Component
{
    public ?ProductSafetyRecord $safety;

    public ?string $pictureUrl;

    /** @var array{language: string, text: string}|null */
    public ?array $warning;

    public string $headingId;

    public int $level;

    public function __construct(HasProductSafety&Model $product, bool $picture = true, string $heading = 'h2')
    {
        $this->safety = $product->loadMissing(['productSafety.manufacturer', 'productSafety.responsiblePerson'])
            ->getRelation('productSafety');
        $this->pictureUrl = $picture ? $product->safetyPictureUrl() : null;
        $this->warning = $this->safety?->warningFor(app()->getLocale());
        $this->headingId = 'gpsr-'.substr(md5($product->getMorphClass().'|'.$product->getKey()), 0, 8);

        // The headings inside are one level lower, and HTML ends at h6.
        $this->level = preg_match('/^h[1-5]$/', $heading) === 1 ? (int) $heading[1] : 2;
    }

    public function shouldRender(): bool
    {
        return $this->safety !== null && $this->hasContent($this->safety);
    }

    public function label(string $key): string
    {
        return Labels::get($key);
    }

    protected function hasContent(ProductSafetyRecord $safety): bool
    {
        $parts = [
            $safety->type,
            $safety->batch_number,
            $safety->serial_number,
            $safety->identifier,
            $safety->manufacturer,
            $safety->responsiblePerson,
            $this->pictureUrl,
            $this->warning,
        ];

        return array_filter($parts, filled(...)) !== [];
    }

    public function render(): View
    {
        return view('gpsr::product-safety'); // @phpstan-ignore argument.type
    }
}
