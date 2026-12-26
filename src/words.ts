import { apart, short } from './texts';
import { useExtensionTranslation } from './spoken';

/** The words of resources/lang/<language>/ui.php, from the build. Text for people never stands in the code. Nothing is said until they are here. */
export function useWords() {
    const { t: say, locale, ready } = useExtensionTranslation('ui');
    const rtl = short(locale) === 'ar';
    // Names, folders and sizes keep their own direction inside an Arabic sentence.
    const t: Say = rtl ? (key, values = {}) => say(key, Object.fromEntries(Object.entries(values).map(([name, value]) => [name, typeof value === 'string' && value ? apart(value) : value]))) : (key, values) => say(key, values);
    return { locale, t, silent: !ready, dir: rtl ? ('rtl' as const) : undefined };
}
export type Say = (key: string, values?: Record<string, string | number>) => string;

/** "24 hours", which stays on one line. */
export const hours = (count: number, locale: string) => new Intl.NumberFormat(locale, { style: 'unit', unit: 'hour', unitDisplay: 'long' }).format(count).replace(/ /g, '\u00a0');

export const number = (value: number, locale: string) => value.toLocaleString(locale);

/** "3 min": rough on purpose, the speed changes all the time. */
export function lasts(seconds: number, locale: string): string {
    const [value, unit] = seconds < 60 ? [Math.max(5, Math.ceil(seconds / 5) * 5), 'second'] : seconds < 5400 ? [Math.round(seconds / 60), 'minute'] : [Math.round(seconds / 3600), 'hour'];
    return new Intl.NumberFormat(locale, { style: 'unit', unit, unitDisplay: 'long' }).format(value);
}
