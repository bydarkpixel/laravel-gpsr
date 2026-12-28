<?php

namespace DarkPixel\Gpsr;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Locale;

/**
 * A manufacturer or a responsible person, entered once and used by many products.
 *
 * @property int $id
 * @property string|null $name
 * @property string|null $trade_name
 * @property string|null $postal_address
 * @property string|null $electronic_address
 * @property string|null $country
 */
class EconomicOperator extends Model
{
    protected $table = 'gpsr_economic_operators';

    protected $guarded = [];

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function country(): Attribute
    {
        return Attribute::set(fn (?string $value) => blank($value) ? null : strtoupper(trim($value)));
    }

    /**
     * Null when the country is unknown.
     */
    public function isEstablishedInUnion(): ?bool
    {
        if (! $this->hasCountryCode()) {
            return null;
        }

        return in_array($this->country, (array) config('gpsr.countries'), true);
    }

    /**
     * @return list<string>
     */
    public function missingFields(): array
    {
        $missing = [];

        if (blank($this->name) && blank($this->trade_name)) {
            $missing[] = 'name';
        }

        if (blank($this->postal_address)) {
            $missing[] = 'postal_address';
        }

        if ($this->electronicAddressLink() === null) {
            $missing[] = 'electronic_address';
        }

        if (! $this->hasCountryCode()) {
            $missing[] = 'country';
        }

        return $missing;
    }

    /**
     * Only mailto and http(s) links, so that stored text can never run a script.
     */
    public function electronicAddressLink(): ?string
    {
        $address = trim((string) $this->electronic_address);

        if (filter_var($address, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
            [$user, $domain] = explode('@', $address, 2);

            // "?" and "&" are allowed before the @ and would otherwise add mail headers.
            return 'mailto:'.rawurlencode($user).'@'.$domain;
        }

        return preg_match('~^https?://[^\s/?#]+\S*$~iu', $address) === 1 ? $address : null;
    }

    public function countryName(?string $locale = null): ?string
    {
        if (! $this->hasCountryCode()) {
            return $this->country;
        }

        $locale ??= app()->getLocale();

        // The EU code for Northern Ireland is not a country in the list of the intl extension.
        if ($this->country === 'XI') {
            return trans('gpsr::product-safety.northern_ireland', locale: $locale);
        }

        return Locale::getDisplayRegion('-'.$this->country, $locale) ?: $this->country;
    }

    protected function hasCountryCode(): bool
    {
        return preg_match('/^[A-Z]{2}$/', (string) $this->country) === 1;
    }
}
