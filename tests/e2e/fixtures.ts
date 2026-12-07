import { execFileSync } from 'node:child_process';
import { resolve } from 'node:path';
import {
    test as base,
    expect,
    type APIRequestContext,
    type Page,
} from '@playwright/test';
import type { ChampionshipDetail, Player, Team } from '../../resources/js/api';

export const test = base.extend<{
    resetDatabase: void;
    browserErrors: void;
}>({
    resetDatabase: [
        async ({}, use) => {
            execFileSync(
                'docker',
                [
                    'compose',
                    'exec',
                    '-T',
                    'e2e-app',
                    'php',
                    'artisan',
                    'migrate:fresh',
                    '--force',
                    '--no-interaction',
                ],
                {
                    cwd: resolve(import.meta.dirname, '../..'),
                    encoding: 'utf8',
                    timeout: 30_000,
                },
            );
            await use();
        },
        { auto: true },
    ],
    browserErrors: [
        async ({ page }, use) => {
            const errors: string[] = [];
            page.on('pageerror', (error) => errors.push(error.message));
            page.on('response', (response) => {
                if (
                    response.status() >= 400 &&
                    ['script', 'stylesheet'].includes(
                        response.request().resourceType(),
                    )
                ) {
                    errors.push(`${response.status()} ${response.url()}`);
                }
            });
            await use();
            expect(errors, 'Browser runtime and asset errors').toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };

export async function createPlayer(
    request: APIRequestContext,
    name: string,
): Promise<Player> {
    const response = await request.post('/api/players', { data: { name } });
    await expect(response).toBeOK();
    return (await response.json()).data;
}

export async function createTeam(
    request: APIRequestContext,
    name: string,
): Promise<Team> {
    const goalkeeper = await createPlayer(request, `${name} kapusa`);
    const striker = await createPlayer(request, `${name} csatára`);
    const response = await request.post('/api/teams', {
        data: {
            name,
            goalkeeper_id: goalkeeper.id,
            striker_id: striker.id,
        },
    });
    await expect(response).toBeOK();
    return (await response.json()).data;
}

export async function createChampionship(
    request: APIRequestContext,
    teamNames = ['Alfa', 'Béta', 'Gamma'],
): Promise<ChampionshipDetail> {
    for (const name of teamNames) {
        await createTeam(request, name);
    }
    const response = await request.post('/api/championships', {
        data: { name: 'Teszt Bajnokság' },
    });
    await expect(response).toBeOK();
    const championship = (await response.json()).data;
    const detail = await request.get(`/api/championships/${championship.id}`);
    await expect(detail).toBeOK();
    return (await detail.json()).data;
}

export async function navigate(page: Page, name: string): Promise<void> {
    const navigation = page.getByRole('navigation', { name: 'Fő navigáció' });
    const menu = navigation.getByRole('button', { name: 'Menü', exact: true });
    if (await menu.isVisible()) {
        await menu.click();
    }
    await navigation.getByRole('link', { name, exact: true }).click();
}

export function section(page: Page, heading: string) {
    return page.locator('section').filter({
        has: page.getByRole('heading', { name: heading, exact: true }),
    });
}

export async function saveEntity(page: Page): Promise<void> {
    await page.getByRole('button', { name: 'Mentés', exact: true }).click();
    await expect(
        page.getByText('Sikeres mentés.', { exact: true }),
    ).toBeVisible();
}
