import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useState,
    type ReactNode,
} from 'react';
import en from './locales/en.json';
import et from './locales/et.json';
import uk from './locales/uk.json';

export type Locale = 'en' | 'uk' | 'et';

export const SUPPORTED_LOCALES: ReadonlyArray<{
    code: Locale;
    label: string;
    nativeName: string;
}> = [
    { code: 'en', label: 'EN', nativeName: 'English' },
    { code: 'uk', label: 'UK', nativeName: 'Українська' },
    { code: 'et', label: 'ET', nativeName: 'Eesti' },
];

type TranslationMessages = typeof en;

type NestedKeyOf<T> = {
    [K in keyof T & string]: T[K] extends Record<string, unknown>
        ? `${K}.${NestedKeyOf<T[K]>}`
        : K;
}[keyof T & string];

export type TranslationKey = NestedKeyOf<TranslationMessages>;

const MESSAGES: Record<Locale, TranslationMessages> = {
    en,
    uk,
    et,
};

const STORAGE_KEY = 'app_locale';
const DEFAULT_LOCALE: Locale = 'en';

function isSupportedLocale(value: string | null): value is Locale {
    return value === 'en' || value === 'uk' || value === 'et';
}

function getInitialLocale(): Locale {
    if (typeof window === 'undefined') {
        return DEFAULT_LOCALE;
    }

    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);

        if (isSupportedLocale(saved)) {
            return saved;
        }
    } catch {
        // Ignore storage access errors in restricted environments.
    }

    return DEFAULT_LOCALE;
}

function resolveMessage(
    dictionary: TranslationMessages,
    key: TranslationKey,
): string | undefined {
    let current: unknown = dictionary;

    for (const segment of key.split('.')) {
        if (typeof current !== 'object' || current === null) {
            return undefined;
        }

        current = (current as Record<string, unknown>)[segment];
    }

    return typeof current === 'string' ? current : undefined;
}

interface I18nContextValue {
    locale: Locale;
    setLocale: (locale: Locale) => void;
    t: (key: TranslationKey) => string;
}

const I18nContext = createContext<I18nContextValue | null>(null);

export function I18nProvider({ children }: { children: ReactNode }) {
    const [locale, setLocaleState] = useState<Locale>(getInitialLocale);

    useEffect(() => {
        document.documentElement.lang = locale;

        try {
            window.localStorage.setItem(STORAGE_KEY, locale);
        } catch {
            // Ignore storage access errors in restricted environments.
        }
    }, [locale]);

    const setLocale = useCallback((nextLocale: Locale) => {
        setLocaleState(nextLocale);
    }, []);

    const t = useCallback(
        (key: TranslationKey): string => {
            return (
                resolveMessage(MESSAGES[locale], key) ??
                resolveMessage(MESSAGES[DEFAULT_LOCALE], key) ??
                key
            );
        },
        [locale],
    );

    const value = useMemo(
        () => ({
            locale,
            setLocale,
            t,
        }),
        [locale, setLocale, t],
    );

    return (
        <I18nContext.Provider value={value}>{children}</I18nContext.Provider>
    );
}

export function useTranslation(): I18nContextValue {
    const context = useContext(I18nContext);

    if (!context) {
        throw new Error('useTranslation must be used within an I18nProvider');
    }

    return context;
}
