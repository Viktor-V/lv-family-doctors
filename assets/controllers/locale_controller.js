import { Controller } from '@hotwired/stimulus';

const SUPPORTED_LOCALES = ['lv', 'ru', 'en'];
const STORAGE_KEY = 'lvd.locale';

export default class extends Controller {
    static values = {
        redirect: Boolean,
        lv: String,
        ru: String,
        en: String,
    };

    connect() {
        this.rememberCurrentLocale();

        if (this.redirectValue) {
            this.maybeRedirect();
        }
    }

    remember(event) {
        const locale = event.currentTarget.dataset.locale;

        if (SUPPORTED_LOCALES.includes(locale)) {
            this.store(locale);
        }
    }

    maybeRedirect() {
        if (this.read()) {
            return;
        }

        const locale = this.detect();
        if (locale === 'lv') {
            return;
        }

        const url = this[`${locale}Value`];
        if (!url) {
            return;
        }

        const target = new URL(url, window.location.origin);
        target.search = window.location.search;
        target.hash = window.location.hash;

        if (target.pathname === window.location.pathname && target.search === window.location.search) {
            return;
        }

        this.store(locale);
        window.location.replace(target.toString());
    }

    rememberCurrentLocale() {
        if (this.read()) {
            return;
        }

        const locale = document.documentElement.lang;
        if (SUPPORTED_LOCALES.includes(locale) && locale !== 'lv') {
            this.store(locale);
        }
    }

    detect() {
        const languages = navigator.languages?.length ? navigator.languages : [navigator.language];

        for (const language of languages) {
            const code = String(language).toLowerCase().split('-')[0];
            if (SUPPORTED_LOCALES.includes(code)) {
                return code;
            }
        }

        return 'lv';
    }

    read() {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch {
            return null;
        }
    }

    store(locale) {
        try {
            localStorage.setItem(STORAGE_KEY, locale);
        } catch {
            // Storage can be unavailable in private browsing; detection still works.
        }
    }
}
