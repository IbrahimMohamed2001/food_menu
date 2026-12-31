<?php

namespace App\Filament\Tables;

use App\Support\HotelDay;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filters a table by the date of the time column it is named after, on the hotel's clock (M15).
 * Both dates are included, and either may be left empty.
 */
class DateRangeFilter extends Filter
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->schema(fn (): array => [
                DatePicker::make('from')
                    ->label("{$this->getLabel()} from"),
                DatePicker::make('until')
                    ->label("{$this->getLabel()} until"),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where($this->getName(), '>=', HotelDay::startOf($date)))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->where($this->getName(), '<', HotelDay::endOf($date))))
            ->indicateUsing(fn (array $data): array => collect(['from', 'until'])
                ->filter(fn (string $field): bool => filled($data[$field] ?? null))
                ->map(fn (string $field): Indicator => Indicator::make(sprintf('%s %s %s', $this->getLabel(), $field, CarbonImmutable::parse($data[$field])->format('j M Y')))
                    ->removeField($field))
                ->values()
                ->all());
    }
}
