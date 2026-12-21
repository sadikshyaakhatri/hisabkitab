<?php

declare(strict_types=1);

namespace App\Domain\Transactions\DTOs;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateConverter;
use App\Support\NepaliDate\NepaliFiscalYear;
use Illuminate\Http\Request;
use Throwable;

/**
 * The filters applied on the transactions listing.
 *
 * Values arrive straight from query strings, so anything unrecognised is
 * dropped rather than treated as an error.
 */
final readonly class TransactionFilters
{
    public function __construct(
        public ?TransactionType $type = null,
        public ?TransactionCategory $category = null,
        public ?int $year = null,
        public ?int $month = null,
        public ?string $search = null,
        public ?PaymentMethod $paymentMethod = null,
        public ?NepaliFiscalYear $fiscalYear = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return new self(
            type: TransactionType::tryFrom((string) $request->query('type', '')),
            category: TransactionCategory::tryFrom((string) $request->query('category', '')),
            year: self::validYear($request->query('year')),
            month: self::validMonth($request->query('month')),
            search: self::search($request->query('search')),
            paymentMethod: PaymentMethod::tryFrom((string) $request->query('payment_method', '')),
            fiscalYear: self::validFiscalYear($request->query('fiscal_year')),
        );
    }

    public function hasAny(): bool
    {
        return $this->type !== null
            || $this->category !== null
            || $this->hasMonth()
            || $this->search !== null
            || $this->paymentMethod !== null
            || $this->fiscalYear !== null;
    }

    public function hasMonth(): bool
    {
        return $this->year !== null && $this->month !== null;
    }

    /**
     * The English date range to filter by.
     *
     * A chosen month wins over a fiscal year, since it is the narrower ask.
     */
    public function englishDateRange(): ?array
    {
        if ($this->hasMonth()) {
            try {
                $start = new NepaliDate($this->year, $this->month, 1);
            } catch (Throwable) {
                return null;
            }

            return [
                $start->toAd()->format('Y-m-d'),
                $start->endOfMonth()->toAd()->format('Y-m-d'),
            ];
        }

        if ($this->fiscalYear !== null) {
            return [
                $this->fiscalYear->start()->toAd()->format('Y-m-d'),
                $this->fiscalYear->end()->toAd()->format('Y-m-d'),
            ];
        }

        return null;
    }

    /** @return array<string, string> Query string for preserving filters across links. */
    public function toQuery(): array
    {
        return array_filter([
            'type' => $this->type?->value,
            'category' => $this->category?->value,
            'year' => $this->year !== null ? (string) $this->year : null,
            'month' => $this->month !== null ? (string) $this->month : null,
            'search' => $this->search,
            'payment_method' => $this->paymentMethod?->value,
            'fiscal_year' => $this->fiscalYear !== null ? (string) $this->fiscalYear->startYear : null,
        ], static fn (?string $value): bool => $value !== null);
    }

    private static function validFiscalYear(mixed $value): ?NepaliFiscalYear
    {
        $startYear = self::validYear($value);

        // A fiscal year runs into the following year, so its start year has
        // to leave room for one more.
        if ($startYear === null || $startYear >= NepaliDateConverter::maxYear()) {
            return null;
        }

        return new NepaliFiscalYear($startYear);
    }

    private static function validYear(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $year = (int) $value;

        return $year >= NepaliDateConverter::minYear() && $year <= NepaliDateConverter::maxYear()
            ? $year
            : null;
    }

    private static function validMonth(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $month = (int) $value;

        return $month >= 1 && $month <= 12 ? $month : null;
    }

    private static function search(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : mb_substr($trimmed, 0, 100);
    }
}
