import Alpine from 'alpinejs';

import { nepaliDatePicker, toNepaliDigits } from './nepali-date-picker';

window.Alpine = Alpine;

Alpine.data('nepaliDatePicker', nepaliDatePicker);
Alpine.magic('nepaliDigits', () => toNepaliDigits);

Alpine.start();
