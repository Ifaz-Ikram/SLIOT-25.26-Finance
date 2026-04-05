import { watch } from 'vue';

const DRAFT_PREFIX = 'draft:';
const canUseStorage = () => typeof window !== 'undefined' && typeof window.localStorage !== 'undefined';

const safeParse = (value) => {
    if (!value) return null;
    try {
        return JSON.parse(value);
    } catch {
        return null;
    }
};

const clone = (value) => JSON.parse(JSON.stringify(value));

const cleanData = (data, exclude) => {
    const cloned = clone(data);
    exclude.forEach((key) => {
        if (key in cloned) {
            delete cloned[key];
        }
    });
    return cloned;
};

const isEqual = (a, b) => JSON.stringify(a) === JSON.stringify(b);

export const useLocalDraft = ({ key, form, exclude = [], extra = [] }) => {
    const storageKey = `${DRAFT_PREFIX}${key}`;

    if (!canUseStorage()) {
        return {
            clearDraft: () => {},
            storageKey,
        };
    }

    const defaults = cleanData(form.data(), exclude);
    const extraDefaults = extra.reduce((acc, item) => {
        acc[item.key] = clone(typeof item.default !== 'undefined' ? item.default : item.get());
        return acc;
    }, {});

    const restore = () => {
        const stored = safeParse(window.localStorage.getItem(storageKey));
        if (!stored || typeof stored !== 'object') return;

        if (stored.data && typeof stored.data === 'object') {
            Object.keys(stored.data).forEach((key) => {
                if (key in form) {
                    form[key] = stored.data[key];
                }
            });
        }

        if (stored.extra && typeof stored.extra === 'object') {
            extra.forEach((item) => {
                if (item.key in stored.extra) {
                    item.set(clone(stored.extra[item.key]));
                }
            });
        }
    };

    const save = () => {
        const data = cleanData(form.data(), exclude);
        const extraPayload = extra.reduce((acc, item) => {
            acc[item.key] = clone(item.get());
            return acc;
        }, {});

        if (isEqual(data, defaults) && isEqual(extraPayload, extraDefaults)) {
            window.localStorage.removeItem(storageKey);
            return;
        }

        window.localStorage.setItem(
            storageKey,
            JSON.stringify({
                data,
                extra: extraPayload,
            }),
        );
    };

    restore();

    watch(() => form.data(), save, { deep: true });
    extra.forEach((item) => {
        watch(item.get, save, { deep: true });
    });

    const clearDraft = () => {
        window.localStorage.removeItem(storageKey);
    };

    return { clearDraft, storageKey };
};

export const clearAllDrafts = () => {
    if (!canUseStorage()) return;

    Object.keys(window.localStorage).forEach((key) => {
        if (key.startsWith(DRAFT_PREFIX)) {
            window.localStorage.removeItem(key);
        }
    });
};
