<?php

namespace DarkPixel\Gpsr;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The safety information of one product.
 *
 * @property int $id
 * @property string|null $type
 * @property string|null $batch_number
 * @property string|null $serial_number
 * @property string|null $identifier
 * @property string|null $picture_url
 * @property array<string, string|null>|null $warnings language => text
 * @property-read EconomicOperator|null $manufacturer
 * @property-read EconomicOperator|null $responsiblePerson
 */
class ProductSafety extends Model
{
    protected $table = 'gpsr_product_safety';

    protected $guarded = [];

    protected $casts = [
        'warnings' => 'array',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function product(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<EconomicOperator, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(EconomicOperator::class, 'manufacturer_id');
    }

    /**
     * @return BelongsTo<EconomicOperator, $this>
     */
    public function responsiblePerson(): BelongsTo
    {
        return $this->belongsTo(EconomicOperator::class, 'responsible_person_id');
    }

    /**
     * The warnings without empty texts, keyed like "sk" or "de-at".
     *
     * @return array<string, string>
     */
    public function filledWarnings(): array
    {
        $warnings = [];

        foreach ($this->warnings ?? [] as $language => $text) {
            if (filled($text)) {
                $warnings[$this->normalizeLanguage($language)] = $text;
            }
        }

        return $warnings;
    }

    /**
     * A text for "de" also serves "de-AT", not the other way round.
     */
    public function warningLanguage(string $language): ?string
    {
        $language = $this->normalizeLanguage($language);
        $warnings = $this->filledWarnings();

        foreach ([$language, explode('-', $language)[0]] as $candidate) {
            if (isset($warnings[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The warning to show: in the asked language, else in the fallback language, else in any
     * language, because a warning in another language is better than none.
     *
     * @return array{language: string, text: string}|null
     */
    public function warningFor(string $language): ?array
    {
        $warnings = $this->filledWarnings();

        if ($warnings === []) {
            return null;
        }

        $fallback = config('gpsr.fallback_language') ?? config('app.fallback_locale');

        $found = $this->warningLanguage($language)
            ?? $this->warningLanguage((string) $fallback)
            ?? array_key_first($warnings);

        return ['language' => $found, 'text' => $warnings[$found]];
    }

    protected function normalizeLanguage(string $language): string
    {
        return str_replace('_', '-', strtolower($language));
    }
}
