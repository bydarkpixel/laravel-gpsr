<?php

namespace DarkPixel\Gpsr;

use Illuminate\Database\Eloquent\Relations\MorphOne;

interface HasProductSafety
{
    /**
     * @return MorphOne<ProductSafety, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function productSafety(): MorphOne;

    /**
     * @param  list<string>|null  $languages
     * @return list<string>
     */
    public function missingSafetyInformation(?array $languages = null): array;

    public function safetyPictureUrl(): ?string;

    /**
     * Relations that safetyPictureUrl() reads, loaded ahead when many products are checked.
     *
     * @return list<string>
     */
    public function safetyPictureRelations(): array;
}
