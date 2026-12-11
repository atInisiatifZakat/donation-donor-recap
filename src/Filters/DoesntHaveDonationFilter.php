<?php

declare(strict_types=1);

namespace Inisiatif\DonationRecap\Filters;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Spatie\QueryBuilder\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Inisiatif\DonationRecap\Enums\DonationStatus;
use Spatie\QueryBuilder\Exceptions\InvalidFilterValue;

/**
 * @template-implements Filter<Model>
 */
final class DoesntHaveDonationFilter implements Filter
{
    /**
     * Laravel 10 declares no template on Eloquent Builder, while the Filter contract passes Builder<TModel>.
     *
     * @psalm-param Builder $query
     */
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        try {
            if (\is_array($value) && \count($value) === 2) {
                $query->whereDoesntHave('donations', static function (Builder $builder) use ($value): Builder {
                    $startDate = Carbon::parse(
                        Arr::first($value)
                    )->startOfDay();

                    $endDate = Carbon::parse(
                        Arr::last($value)
                    )->endOfDay();

                    return $builder
                        ->select('id')
                        ->where('transaction_status', DonationStatus::verified->value)
                        ->whereBetween('transaction_date', [$startDate, $endDate]);
                });
            }
        } catch (\Throwable $exception) {
            throw InvalidFilterValue::make($value);
        }
    }
}
