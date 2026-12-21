<?php

declare(strict_types=1);

namespace App\Support\NepaliDate;

use Stringable;

/**
 * Nepal's fiscal year (आर्थिक वर्ष): Shrawan 1 to the last day of Asar.
 *
 * Deliberately not the Bikram Sambat calendar year. Anyone filing taxes or
 * running a small business thinks in this window, so yearly totals that used
 * Baisakh–Chaitra would be answering a question nobody asked.
 */
final class NepaliFiscalYear implements Stringable
{
    /** Shrawan — the month a fiscal year opens. */
    public const START_MONTH = 4;

    /** Asar — the month it closes. */
    public const END_MONTH = 3;

    public function __construct(public readonly int $startYear)
    {
    }

    public function endYear(): int
    {
        return $this->startYear + 1;
    }

    /** The fiscal year a given Nepali date falls in. */
    public static function containing(NepaliDate $date): self
    {
        return new self(
            $date->month >= self::START_MONTH ? $date->year : $date->year - 1,
        );
    }

    public static function current(): self
    {
        return self::containing(NepaliDate::today());
    }

    public function start(): NepaliDate
    {
        return new NepaliDate($this->startYear, self::START_MONTH, 1);
    }

    public function end(): NepaliDate
    {
        return (new NepaliDate($this->endYear(), self::END_MONTH, 1))->endOfMonth();
    }

    public function contains(NepaliDate $date): bool
    {
        return self::containing($date)->startYear === $this->startYear;
    }

    public function previous(): self
    {
        return new self($this->startYear - 1);
    }

    public function next(): self
    {
        return new self($this->startYear + 1);
    }

    /** "2083/84" — the form used on tax papers and bank statements. */
    public function label(): string
    {
        return sprintf('%d/%02d', $this->startYear, $this->endYear() % 100);
    }

    public function labelNepali(): string
    {
        return sprintf(
            '%s/%s',
            NepaliDate::toNepaliDigits($this->startYear),
            NepaliDate::toNepaliDigits(sprintf('%02d', $this->endYear() % 100)),
        );
    }

    /**
     * The twelve Nepali months of this fiscal year, Shrawan first.
     *
     * @return array<int, NepaliDate> First day of each month, in order.
     */
    public function months(): array
    {
        $months = [];

        for ($offset = 0; $offset < 12; $offset++) {
            $month = self::START_MONTH + $offset;
            $year = $this->startYear;

            if ($month > 12) {
                $month -= 12;
                $year++;
            }

            $months[] = new NepaliDate($year, $month, 1);
        }

        return $months;
    }

    /**
     * Recent fiscal years, newest first, for a picker.
     *
     * @return array<int, self>
     */
    public static function recent(int $count = 6): array
    {
        $current = self::current();

        return array_map(
            static fn (int $offset): self => new self($current->startYear - $offset),
            range(0, $count - 1),
        );
    }

    public function __toString(): string
    {
        return $this->label();
    }
}
