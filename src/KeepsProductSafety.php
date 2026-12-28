<?php

namespace DarkPixel\Gpsr;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @property-read ProductSafety|null $productSafety
 *
 * @phpstan-require-extends Model
 *
 * @phpstan-require-implements HasProductSafety
 */
trait KeepsProductSafety
{
    public static function bootKeepsProductSafety(): void
    {
        static::deleted(function (self $model) {
            // A soft deleted product can come back and needs its information then.
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->productSafety()->delete();
        });
    }

    /**
     * @return MorphOne<ProductSafety, $this>
     */
    public function productSafety(): MorphOne
    {
        return $this->morphOne(ProductSafety::class, 'product');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveProductSafety(array $attributes): ProductSafety
    {
        $safety = $this->productSafety()->updateOrCreate([], $attributes);

        $this->setRelation('productSafety', $safety);

        return $safety;
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWithProductSafety(Builder $query): void
    {
        $query->with([
            'productSafety.manufacturer',
            'productSafety.responsiblePerson',
            ...$this->safetyPictureRelations(),
        ]);
    }

    public function safetyPictureUrl(): ?string
    {
        return $this->productSafety?->picture_url;
    }

    public function safetyPictureRelations(): array
    {
        return [];
    }

    public function missingSafetyInformation(?array $languages = null): array
    {
        $safety = $this->productSafety ?? new ProductSafety;
        $missing = $this->missingOperatorInformation($safety);

        if (blank($safety->type)) {
            $missing[] = 'type';
        }

        if (blank($this->safetyPictureUrl())) {
            $missing[] = 'picture';
        }

        // Not every product needs a warning, so only a missing translation is a gap.
        if ($safety->filledWarnings() === []) {
            return $missing;
        }

        foreach ($languages ?? config('gpsr.languages') ?? [app()->getLocale()] as $language) {
            if ($safety->warningLanguage($language) === null) {
                $missing[] = "warnings.{$language}";
            }
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    protected function missingOperatorInformation(ProductSafety $safety): array
    {
        $manufacturer = $safety->manufacturer;

        if (! $manufacturer) {
            return ['manufacturer'];
        }

        $missing = array_map(fn (string $field) => "manufacturer.{$field}", $manufacturer->missingFields());

        if ($manufacturer->isEstablishedInUnion() !== false) {
            return $missing;
        }

        $responsiblePerson = $safety->responsiblePerson;

        if (! $responsiblePerson) {
            return [...$missing, 'responsible_person'];
        }

        foreach ($responsiblePerson->missingFields() as $field) {
            $missing[] = "responsible_person.{$field}";
        }

        if ($responsiblePerson->isEstablishedInUnion() === false) {
            $missing[] = 'responsible_person.not_in_union';
        }

        return $missing;
    }
}
