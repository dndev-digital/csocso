export async function apiGet<T>(path: string): Promise<T> {
    const response = await fetch(`/api/${path.replace(/^\/+/, '')}`, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`API request failed (${response.status})`);
    }

    return response.json() as Promise<T>;
}

export interface HealthResponse {
    status: 'ok';
}
