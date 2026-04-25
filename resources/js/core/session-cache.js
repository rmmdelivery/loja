const DEFAULT_CACHE_MAX_AGE_MS = 10 * 60 * 1000;

export function buildScopedSessionCacheKey(prefix, scope) {
    return `${String(prefix || 'cache')}:${String(scope || '')}`;
}

export function readSessionCache(key, maxAgeMs = DEFAULT_CACHE_MAX_AGE_MS) {
    if (!key) {
        return null;
    }

    try {
        const rawValue = window.sessionStorage.getItem(key);
        if (!rawValue) {
            return null;
        }

        const parsed = JSON.parse(rawValue);
        if (!parsed || typeof parsed !== 'object') {
            window.sessionStorage.removeItem(key);
            return null;
        }

        const updatedAt = Number(parsed.updatedAt || 0);
        if (updatedAt <= 0 || (maxAgeMs > 0 && (Date.now() - updatedAt) > maxAgeMs)) {
            window.sessionStorage.removeItem(key);
            return null;
        }

        return parsed.payload ?? null;
    } catch {
        return null;
    }
}

export function writeSessionCache(key, payload) {
    if (!key) {
        return false;
    }

    try {
        window.sessionStorage.setItem(key, JSON.stringify({
            updatedAt: Date.now(),
            payload,
        }));

        return true;
    } catch {
        return false;
    }
}

export function removeSessionCache(key) {
    if (!key) {
        return false;
    }

    try {
        window.sessionStorage.removeItem(key);
        return true;
    } catch {
        return false;
    }
}
