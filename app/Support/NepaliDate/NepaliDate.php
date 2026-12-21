<?php

declare(strict_types=1);

namespace App\Support\NepaliDate;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An immutable Bikram Sambat date.
 */
final class NepaliDate implements JsonSerializable, Stringable
{
    public const MONTHS_NP = [
        1 => 'बैशाख',
        2 => 'जेठ',
        3 => 'असार',
        4 => 'श्रावण',
        5 => 'भदौ',
        6 => 'असोज',
        7 => 'कार्तिक',
        8 => 'मंसिर',
        9 => 'पुष',
        10 => 'माघ',
        11 => 'फागुन',
        12 => 'चैत',
    ];

    public const MONTHS_EN = [
        1 => 'Baisakh',
        2 => 'Jestha',
        3 => 'Asar',
        4 => 'Shrawan',
        5 => 'Bhadra',
        6 => 'Asoj',
        7 => 'Kartik',
        8 => 'Mangsir',
        9 => 'Poush',
        10 => 'Magh',
        11 => 'Falgun',
        12 => 'Chaitra',
    ];

    private const DIGITS_NP = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $day,
    ) {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Invalid BS month {$month}, expected 1-12.");
        }

        $daysInMonth = NepaliDateConverter::daysInMonth($year, $month);

        if ($day < 1 || $day > $daysInMonth) {
            throw new InvalidArgumentException("Invalid day {$day} for BS {$year}-{$month} (has {$daysInMonth} days).");
        }
    }

    public static function fromAd(DateTimeInterface $date): self
    {
        return NepaliDateConverter::toBs($date);
    }

    public static function today(): self
    {
        return self::fromAd(new DateTimeImmutable('now', new \DateTimeZone('Asia/Kathmandu')));
    }

    /** Parses the "YYYY-MM-DD" form used by forms and storage. */
    public static function parse(string $value): self
    {
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($value), $matches) !== 1) {
            throw new InvalidArgumentException("Invalid Nepali date '{$value}', expected YYYY-MM-DD.");
        }

        return new self((int) $matches[1], (int) $matches[2], (int) $matches[3]);
    }

    public function toAd(): DateTimeImmutable
    {
        return NepaliDateConverter::toAd($this->year, $this->month, $this->day);
    }

    /** Storage/form format, e.g. "2083-06-07". */
    public function toStorageString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    /** Display format in Devanagari, e.g. "असोज ७, २०८३". */
    public function toNepaliString(): string
    {
        return sprintf(
            '%s %s, %s',
            self::MONTHS_NP[$this->month],
            self::toNepaliDigits($this->day),
            self::toNepaliDigits($this->year),
        );
    }

    /** Romanised display format, e.g. "Asoj 7, 2083". */
    public function toRomanisedString(): string
    {
        return sprintf('%s %d, %d', self::MONTHS_EN[$this->month], $this->day, $this->year);
    }

    /** Month and year only, e.g. "असोज २०८३". */
    public function toNepaliMonthYear(): string
    {
        return sprintf('%s %s', self::MONTHS_NP[$this->month], self::toNepaliDigits($this->year));
    }

    public function startOfMonth(): self
    {
        return new self($this->year, $this->month, 1);
    }

    public function endOfMonth(): self
    {
        return new self($this->year, $this->month, NepaliDateConverter::daysInMonth($this->year, $this->month));
    }

    /**
     * Whole Nepali months from this date to another, counting the current one.
     * Never less than 1, so "this month" still divides by something.
     */
    public function monthsUntil(self $other): int
    {
        $months = ($other->year - $this->year) * 12 + ($other->month - $this->month);

        return max(1, $months + 1);
    }

    /** Whole days from this date to another; negative once it has passed. */
    public function daysUntil(self $other): int
    {
        return (int) $this->toAd()->diff($other->toAd())->format('%r%a');
    }

    /** First day of the previous Nepali month, wrapping back a year at Baisakh. */
    public function previousMonth(): self
    {
        return $this->month === 1
            ? new self($this->year - 1, 12, 1)
            : new self($this->year, $this->month - 1, 1);
    }

    /** Days left in the month, counting today. Always at least 1. */
    public function daysRemainingInMonth(): int
    {
        return NepaliDateConverter::daysInMonth($this->year, $this->month) - $this->day + 1;
    }

    public function isSameMonthAs(self $other): bool
    {
        return $this->year === $other->year && $this->month === $other->month;
    }

    public static function toNepaliDigits(int|string $number): string
    {
        return str_replace(range(0, 9), self::DIGITS_NP, (string) $number);
    }

    /** Formats a rupee amount with Nepali digits, e.g. "१,२३४". */
    public static function toNepaliAmount(float|int|string $amount): string
    {
        return self::toNepaliDigits(number_format((float) $amount, 0, '.', ','));
    }

    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'formatted' => $this->toNepaliString(),
            'storage' => $this->toStorageString(),
        ];
    }

    public function __toString(): string
    {
        return $this->toStorageString();
    }
}
