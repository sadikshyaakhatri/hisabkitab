const MONTHS_NP = [
    'बैशाख', 'जेठ', 'असार', 'श्रावण', 'भदौ', 'असोज',
    'कार्तिक', 'मंसिर', 'पुष', 'माघ', 'फागुन', 'चैत',
];

const MONTHS_EN = [
    'Baisakh', 'Jestha', 'Asar', 'Shrawan', 'Bhadra', 'Asoj',
    'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra',
];

const DIGITS_NP = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

const AD_MONTHS = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];

export function toNepaliDigits(value) {
    return String(value).replace(/\d/g, (digit) => DIGITS_NP[Number(digit)]);
}

/**
 * Mirrors App\Support\NepaliDate\NepaliDateConverter so the form can show the
 * English equivalent as the user picks, without a round trip to the server.
 */
export function createNepaliCalendar(table) {
    const { epoch, minYear, maxYear, monthDays } = table;

    const yearDaysBefore = {};
    let runningTotal = 0;

    for (let year = minYear; year <= maxYear; year += 1) {
        yearDaysBefore[year] = runningTotal;
        runningTotal += monthDays[year].reduce((sum, days) => sum + days, 0);
    }

    const epochUtc = Date.UTC(
        Number(epoch.slice(0, 4)),
        Number(epoch.slice(5, 7)) - 1,
        Number(epoch.slice(8, 10)),
    );

    function daysInMonth(year, month) {
        return monthDays[year]?.[month - 1] ?? 30;
    }

    function toAd(year, month, day) {
        if (!monthDays[year]) {
            return null;
        }

        let passed = yearDaysBefore[year] + day;

        for (let index = 0; index < month - 1; index += 1) {
            passed += monthDays[year][index];
        }

        return new Date(epochUtc + (passed - 1) * 86400000);
    }

    function formatAd(date) {
        if (!date) {
            return '';
        }

        return `${AD_MONTHS[date.getUTCMonth()]} ${date.getUTCDate()}, ${date.getUTCFullYear()}`;
    }

    return { minYear, maxYear, daysInMonth, toAd, formatAd };
}

/**
 * Alpine component backing the Nepali date picker.
 */
export function nepaliDatePicker(table, initialValue, todayValue) {
    const calendar = createNepaliCalendar(table);
    const parse = (value) => {
        const [year, month, day] = String(value).split('-').map(Number);

        return { year, month, day };
    };

    return {
        calendar,
        monthsNp: MONTHS_NP,
        monthsEn: MONTHS_EN,
        ...parse(initialValue || todayValue),

        get years() {
            const years = [];

            for (let year = calendar.maxYear; year >= calendar.minYear; year -= 1) {
                years.push(year);
            }

            return years;
        },

        get days() {
            const total = calendar.daysInMonth(this.year, this.month);
            const days = [];

            for (let day = 1; day <= total; day += 1) {
                days.push(day);
            }

            return days;
        },

        get value() {
            return `${this.year}-${String(this.month).padStart(2, '0')}-${String(this.day).padStart(2, '0')}`;
        },

        get nepaliLabel() {
            return `${MONTHS_NP[this.month - 1]} ${toNepaliDigits(this.day)}, ${toNepaliDigits(this.year)}`;
        },

        get englishLabel() {
            return calendar.formatAd(calendar.toAd(this.year, this.month, this.day));
        },

        get isToday() {
            return this.value === todayValue;
        },

        // Shorter months must not leave the day stranded past their last date.
        clampDay() {
            const total = calendar.daysInMonth(this.year, this.month);

            if (this.day > total) {
                this.day = total;
            }
        },

        goToToday() {
            Object.assign(this, parse(todayValue));
        },

        toNepaliDigits,
    };
}
