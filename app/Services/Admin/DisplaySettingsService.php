<?php

namespace App\Services\Admin;

use App\Models\Currency;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisplaySettingsService
{
    public function __construct(private CurrencyService $currencies) {}

    public function payload(): array
    {
        $languages = Language::query()->active()->ordered()->get();
        $currencies = Currency::query()->active()->orderBy('id')->get();
        $defaultLanguage = $languages->firstWhere('is_default', true);
        $defaultCurrency = $currencies->firstWhere('is_default', true);

        return [
            'language_id' => $defaultLanguage?->id,
            'currency_id' => $defaultCurrency?->id,
            'language' => $defaultLanguage ? $this->languageOption($defaultLanguage) : null,
            'currency' => $defaultCurrency ? $this->currencyOption($defaultCurrency) : null,
            'languages' => $languages->map(fn (Language $language) => $this->languageOption($language))->values(),
            'currencies' => $currencies->map(fn (Currency $currency) => $this->currencyOption($currency))->values(),
        ];
    }

    public function update(int $languageId, int $currencyId): array
    {
        return DB::transaction(function () use ($languageId, $currencyId) {
            $this->setDefaultLanguage($languageId);
            $this->currencies->update($currencyId, ['is_default' => true]);

            return $this->payload();
        }, 3);
    }

    private function setDefaultLanguage(int $languageId): void
    {
        Language::query()->orderBy('id')->lockForUpdate()->get();
        $language = Language::query()->find($languageId);

        if (! $language || ! $language->is_active) {
            throw ValidationException::withMessages([
                'language_id' => __('validation.exists', ['attribute' => 'language_id']),
            ]);
        }

        if (! $language->is_default) {
            Language::query()->where('is_default', true)->update(['is_default' => false]);
            $language->update(['is_default' => true]);
        }

        Language::forgetLocaleCache();
    }

    private function languageOption(Language $language): array
    {
        return [
            'id' => $language->id,
            'code' => $language->code,
            'native_name' => $language->native_name,
            'direction' => $language->direction,
            'flag_icon' => $language->flag_icon,
            'is_default' => (bool) $language->is_default,
        ];
    }

    private function currencyOption(Currency $currency): array
    {
        return [
            'id' => $currency->id,
            'code' => $currency->code,
            'name' => $currency->localized_name,
            'symbol' => $currency->symbol,
            'exchange_rate' => $currency->exchange_rate,
            'is_default' => (bool) $currency->is_default,
        ];
    }
}
