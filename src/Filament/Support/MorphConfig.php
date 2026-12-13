<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Support;

use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use Filament\Forms\Components\MorphToSelect\Type;
use Illuminate\Database\Eloquent\Model;

final class MorphConfig
{
    /**
     * @return list<Type>
     */
    public static function customerTypes(): array
    {
        return self::buildTypes('b2b-pricing.customers');
    }

    /**
     * @return list<Type>
     */
    public static function priceableTypes(): array
    {
        return self::buildTypes('b2b-pricing.priceables');
    }

    /**
     * @return array<string, string>
     */
    public static function searchEntries(string $configKey, ?string $search = null, int $limit = 50): array
    {
        /** @var array<class-string<Model>, array{label?: string, title_attribute?: string, search?: list<string>}> $entries */
        $entries = config($configKey, []);
        $results = [];

        foreach ($entries as $modelClass => $meta) {
            if (! class_exists($modelClass)) {
                continue;
            }

            $titleAttr = $meta['title_attribute'] ?? 'name';
            $searchCols = $meta['search'] ?? [$titleAttr];
            $typeLabel = $meta['label'] ?? class_basename($modelClass);

            $query = $modelClass::query();

            if (filled($search)) {
                $query->where(function ($q) use ($searchCols, $search): void {
                    foreach ($searchCols as $index => $col) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $q->{$method}($col, 'like', "%{$search}%");
                    }
                });
            }

            foreach ($query->limit($limit)->get() as $record) {
                $results[self::encodeKey($record)] = "{$typeLabel}: ".self::labelFor($record, $titleAttr);
            }
        }

        return $results;
    }

    public static function encodeKey(Model $record): string
    {
        return $record->getMorphClass().'::'.$record->getKey();
    }

    public static function resolveModel(?string $encoded): ?Model
    {
        if (blank($encoded) || ! str_contains($encoded, '::')) {
            return null;
        }

        [$morphType, $id] = explode('::', $encoded, 2);
        $modelClass = Model::getActualClassNameForMorph($morphType);

        if (! class_exists($modelClass)) {
            return null;
        }

        /** @var Model|null $record */
        $record = $modelClass::query()->find($id);

        return $record;
    }

    public static function labelFor(?Model $record, string $fallbackAttr = 'name'): string
    {
        if ($record === null) {
            $deleted = __('b2b-pricing::b2b-pricing.labels.deleted_record');

            return is_string($deleted) ? $deleted : '(deleted)';
        }

        if ($record instanceof Priceable) {
            return $record->getB2BLabel();
        }

        if ($record instanceof B2BCustomer) {
            return $record->getB2BCustomerLabel();
        }

        $attr = $record->getAttribute($fallbackAttr);

        return is_scalar($attr) ? (string) $attr : (string) $record->getKey();
    }

    public static function typeLabelFor(string $configKey, ?string $morphType): string
    {
        if ($morphType === null) {
            return '';
        }

        $modelClass = Model::getActualClassNameForMorph($morphType);
        /** @var array<class-string<Model>, array{label?: string}> $entries */
        $entries = config($configKey, []);

        return $entries[$modelClass]['label'] ?? class_basename($modelClass);
    }

    /**
     * @return list<Type>
     */
    private static function buildTypes(string $configKey): array
    {
        /** @var array<class-string<Model>, array{label?: string, title_attribute?: string, search?: list<string>}> $entries */
        $entries = config($configKey, []);
        $types = [];

        foreach ($entries as $modelClass => $meta) {
            if (! class_exists($modelClass)) {
                continue;
            }

            $titleAttr = $meta['title_attribute'] ?? 'name';
            $searchCols = $meta['search'] ?? [$titleAttr];
            $label = $meta['label'] ?? class_basename($modelClass);

            $types[] = Type::make($modelClass)
                ->label($label)
                ->titleAttribute($titleAttr)
                ->searchColumns($searchCols);
        }

        return $types;
    }
}
