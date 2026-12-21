<?php

declare(strict_types=1);

namespace App\Support\NepaliDate;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Converts between Bikram Sambat (BS) and Gregorian (AD) dates.
 *
 * The BS side uses the day-count-per-month reference table in
 * NepaliCalendarData (sourced from the "nepali-date-converter" package).
 * The AD side is computed with PHP's own UTC-anchored DateTimeImmutable,
 * so Gregorian arithmetic (leap years, month lengths) is never re-implemented.
 * Both sides meet at a single epoch: BS 2000-01-01 = AD 1943-04-14.
 */
final class NepaliDateConverter
{
    private const EPOCH_AD = '1943-04-14';

    /** @var array<int, int> BS year => cumulative days in all years before it */
    private static array $yearDaysBefore = [];

    /** @var array<int, array<int, int>> BS year => [month index (0-based) => cumulative days in months before it] */
    private static array $monthDaysBefore = [];

    private static bool $booted = false;

    public static function toAd(int $year, int $month, int $day): DateTimeImmutable
    {
        self::boot();
        $days = self::bsDaysSinceEpoch($year, $month, $day);

        return self::epoch()->modify(sprintf('+%d days', $days - 1));
    }

    public static function toBs(DateTimeInterface $adDate): NepaliDate
    {
        self::boot();

        $ad = new DateTimeImmutable($adDate->format('Y-m-d'), new DateTimeZone('UTC'));
        $epoch = self::epoch();

        if ($ad < $epoch) {
            throw new InvalidArgumentException('Date is earlier than the supported Nepali calendar range (BS 2000-01-01 / AD 1943-04-14).');
        }

        $days = (int) $epoch->diff($ad)->days + 1;

        return self::mapDaysToBs($days);
    }

    public static function daysInMonth(int $year, int $month): int
    {
        self::boot();
        self::assertValidYear($year);
        self::assertValidMonth($month);

        return NepaliCalendarData::MONTH_DAYS[$year][$month - 1];
    }

    public static function minYear(): int
    {
        return NepaliCalendarData::MIN_BS_YEAR;
    }

    public static function maxYear(): int
    {
        return NepaliCalendarData::MAX_BS_YEAR;
    }

    /**
     * The month-length table and epoch, for the browser-side date picker.
     *
     * @return array{epoch: string, minYear: int, maxYear: int, monthDays: array<int, array<int, int>>}
     */
    public static function calendarTable(): array
    {
        return [
            'epoch' => self::EPOCH_AD,
            'minYear' => NepaliCalendarData::MIN_BS_YEAR,
            'maxYear' => NepaliCalendarData::MAX_BS_YEAR,
            'monthDays' => NepaliCalendarData::MONTH_DAYS,
        ];
    }

    private static function boot(): void
    {
        if (self::$booted) {
            return;
        }

        $cumulativeYearDays = 0;

        foreach (NepaliCalendarData::MONTH_DAYS as $year => $months) {
            self::$yearDaysBefore[$year] = $cumulativeYearDays;

            $cumulativeMonthDays = 0;
            $monthMap = [];

            foreach ($months as $index => $days) {
                $monthMap[$index] = $cumulativeMonthDays;
                $cumulativeMonthDays += $days;
            }

            self::$monthDaysBefore[$year] = $monthMap;
            $cumulativeYearDays += $cumulativeMonthDays;
        }

        self::$booted = true;
    }

    private static function epoch(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::EPOCH_AD, new DateTimeZone('UTC'));
    }

    private static function bsDaysSinceEpoch(int $year, int $month, int $day): int
    {
        self::assertValidYear($year);
        self::assertValidMonth($month);

        $daysInMonth = NepaliCalendarData::MONTH_DAYS[$year][$month - 1];

        if ($day < 1 || $day > $daysInMonth) {
            throw new InvalidArgumentException("Invalid day {$day} for BS {$year}-{$month} (has {$daysInMonth} days).");
        }

        return self::$yearDaysBefore[$year] + self::$monthDaysBefore[$year][$month - 1] + $day;
    }

    private static function mapDaysToBs(int $days): NepaliDate
    {
        foreach (self::$yearDaysBefore as $year => $daysBeforeYear) {
            $daysInYear = array_sum(NepaliCalendarData::MONTH_DAYS[$year]);

            if ($days > $daysBeforeYear && $days <= $daysBeforeYear + $daysInYear) {
                $monthRemainder = $days - $daysBeforeYear;

                foreach (self::$monthDaysBefore[$year] as $monthIndex => $daysBeforeMonth) {
                    $monthDays = NepaliCalendarData::MONTH_DAYS[$year][$monthIndex];

                    if ($monthRemainder > $daysBeforeMonth && $monthRemainder <= $daysBeforeMonth + $monthDays) {
                        return new NepaliDate($year, $monthIndex + 1, $monthRemainder - $daysBeforeMonth);
                    }
                }
            }
        }

        throw new InvalidArgumentException('Date is outside the supported Nepali calendar range (BS 2000-01-01 to 2090-12-30).');
    }

    private static function assertValidYear(int $year): void
    {
        if (! array_key_exists($year, NepaliCalendarData::MONTH_DAYS)) {
            throw new InvalidArgumentException("BS year {$year} is outside the supported range (2000-2090).");
        }
    }

    private static function assertValidMonth(int $month): void
    {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Invalid BS month {$month}, expected 1-12.");
        }
    }
}
