export type CurrencyOption = {
    code: string;
    label: string;
};

/** Curated list — covers the common cases (regional + global) without bloat. */
export const CURRENCIES: CurrencyOption[] = [
    { code: 'USD', label: 'USD — US Dollar' },
    { code: 'EUR', label: 'EUR — Euro' },
    { code: 'GBP', label: 'GBP — British Pound' },
    { code: 'SYP', label: 'SYP — Syrian Pound' },
    { code: 'JOD', label: 'JOD — Jordanian Dinar' },
    { code: 'SAR', label: 'SAR — Saudi Riyal' },
    { code: 'AED', label: 'AED — UAE Dirham' },
    { code: 'EGP', label: 'EGP — Egyptian Pound' },
    { code: 'TRY', label: 'TRY — Turkish Lira' },
    { code: 'ILS', label: 'ILS — Israeli Shekel' },
    { code: 'QAR', label: 'QAR — Qatari Riyal' },
    { code: 'KWD', label: 'KWD — Kuwaiti Dinar' },
    { code: 'CAD', label: 'CAD — Canadian Dollar' },
    { code: 'AUD', label: 'AUD — Australian Dollar' },
];

export const CURRENCY_CODES = CURRENCIES.map((c) => c.code);
