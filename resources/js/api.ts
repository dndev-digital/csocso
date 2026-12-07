export interface Player {
    id: number;
    name: string;
    team_id: number | null;
}
export interface Team {
    id: number;
    name: string;
    goalkeeper_id: number;
    striker_id: number;
    goalkeeper: string;
    striker: string;
    membership_locked: boolean;
}
export interface Championship {
    id: number;
    name: string;
    teams_count: number;
    games_count: number;
    played_count: number;
}
export interface Game {
    id: number;
    championship_id: number;
    team1_id: number;
    team2_id: number;
    team1: string;
    team2: string;
    played_at: string | null;
    goals1: number | null;
    goals2: number | null;
    winner_id: number | null;
    crawler_id: number | null;
}
export interface Standing {
    rank: number;
    team_id: number;
    name: string;
    played: number;
    wins: number;
    losses: number;
    points: number;
    goals_for: number;
    goals_against: number;
    goal_difference: number;
}
export interface Crawler {
    team_id: number;
    name: string;
    count: number;
}
export interface ChampionshipDetail {
    championship: Championship;
    teams: Team[];
    games: Game[];
    standings: Standing[];
    crawlers: Crawler[];
    today: string;
}
export type FieldErrors = Record<string, string[]>;
export class ApiError extends Error {
    constructor(public errors: FieldErrors) {
        super(Object.values(errors).flat().join(' '));
    }
}
export async function api<T>(
    path: string,
    method = 'GET',
    body?: unknown,
): Promise<T> {
    let response: Response;
    try {
        response = await fetch(`/api/${path.replace(/^\/+/, '')}`, {
            method,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new ApiError({
            general: ['A kapcsolat megszakadt. Próbáld újra.'],
        });
    }
    if (response.status === 204) return undefined as T;
    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new ApiError(
            result.errors ?? {
                general: [
                    response.status === 404
                        ? 'A keresett adat nem található.'
                        : 'A művelet nem sikerült. Próbáld újra.',
                ],
            },
        );
    }
    return result.data as T;
}
export function errorsFrom(error: unknown): FieldErrors {
    return error instanceof ApiError
        ? error.errors
        : { general: ['Váratlan hiba történt. Próbáld újra.'] };
}
export function today(): string {
    return new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Europe/Budapest',
    }).format(new Date());
}
