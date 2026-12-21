<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateConverter;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NepaliDateTest extends TestCase
{
    /** @return array<string, array{string, int, int, int}> */
    public static function conversionProvider(): array
    {
        // Verified against the "nepali-date-converter" reference implementation.
        return [
            'epoch' => ['1943-04-14', 2000, 1, 1],
            'first new year after epoch' => ['1944-04-13', 2001, 1, 1],
            'gregorian leap day' => ['2024-02-29', 2080, 11, 17],
            'nepali new year 2083' => ['2026-04-14', 2083, 1, 1],
            'day before new year 2083' => ['2026-04-13', 2082, 12, 30],
            'brief example date' => ['2026-09-23', 2083, 6, 7],
            'end of supported range' => ['2034-04-13', 2090, 12, 30],
        ];
    }

    #[DataProvider('conversionProvider')]
    public function test_it_converts_gregorian_to_bikram_sambat(string $ad, int $year, int $month, int $day): void
    {
        $bs = NepaliDateConverter::toBs(new DateTimeImmutable($ad, new DateTimeZone('UTC')));

        $this->assertSame([$year, $month, $day], [$bs->year, $bs->month, $bs->day]);
    }

    #[DataProvider('conversionProvider')]
    public function test_it_converts_bikram_sambat_to_gregorian(string $ad, int $year, int $month, int $day): void
    {
        $this->assertSame($ad, NepaliDateConverter::toAd($year, $month, $day)->format('Y-m-d'));
    }

    public function test_conversion_round_trips_across_a_full_bikram_sambat_year(): void
    {
        $date = new DateTimeImmutable('2026-04-14', new DateTimeZone('UTC'));

        for ($i = 0; $i < 365; $i++) {
            $bs = NepaliDateConverter::toBs($date);
            $back = NepaliDateConverter::toAd($bs->year, $bs->month, $bs->day);

            $this->assertSame($date->format('Y-m-d'), $back->format('Y-m-d'));

            $date = $date->modify('+1 day');
        }
    }

    public function test_it_formats_dates_in_devanagari(): void
    {
        $date = new NepaliDate(2083, 6, 7);

        $this->assertSame('असोज ७, २०८३', $date->toNepaliString());
        $this->assertSame('Asoj 7, 2083', $date->toRomanisedString());
        $this->assertSame('2083-06-07', $date->toStorageString());
    }

    public function test_it_formats_amounts_in_devanagari(): void
    {
        $this->assertSame('४५,०००', NepaliDate::toNepaliAmount(45000));
    }

    public function test_it_knows_month_lengths(): void
    {
        // Asoj 2083 has 31 days; Mangsir 2083 has 29.
        $this->assertSame(31, NepaliDateConverter::daysInMonth(2083, 6));
        $this->assertSame(29, NepaliDateConverter::daysInMonth(2083, 8));
    }

    public function test_it_rejects_a_day_beyond_the_end_of_the_month(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NepaliDate(2083, 8, 30);
    }

    public function test_it_rejects_a_year_outside_the_supported_range(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NepaliDate(2099, 1, 1);
    }

    public function test_it_rejects_a_malformed_date_string(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NepaliDate::parse('not-a-date');
    }

    public function test_end_of_month_returns_the_last_day(): void
    {
        $this->assertSame('2083-06-31', (new NepaliDate(2083, 6, 7))->endOfMonth()->toStorageString());
    }
}
