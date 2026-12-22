export async function fetchCurrentUser() {
    const response = await fetch('/api/me', {
        method: 'GET',
        headers: { Accept: 'application/json' },
        credentials: 'include',
    });

    if (response.status === 401) {
        return null;
    }

    if (!response.ok) {
        throw new Error(`Erreur /api/me (${response.status})`);
    }

    const data = await response.json();
    return data.user ?? null;
}

export async function apiFetch(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.headers || {}),
        },
        credentials: 'include',
    });

    if (response.status === 401 && window.location.pathname !== '/login') {
        window.location.replace('/login');
        return null;
    }

    return response;
}