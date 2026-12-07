import { test, expect, navigate } from './fixtures';

test('empty pages explain how to start a championship', async ({ page }) => {
    await page.goto('/');
    await expect(
        page.getByRole('heading', { name: 'Indulhat az első bajnokság!' }),
    ).toBeVisible();
    await expect(page.locator('.stat-number')).toHaveText(['0', '0', '0', '0']);
    await page
        .getByRole('link', { name: 'Bajnokság létrehozása', exact: true })
        .click();
    await expect(
        page.getByRole('heading', { name: 'Bajnokságok', exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole('cell', { name: /Még nincs felvitt bajnokság/ }),
    ).toBeVisible();

    await navigate(page, '+ Eredményrögzítés');
    await expect(
        page.getByRole('heading', { name: 'Előbb hozz létre egy bajnokságot' }),
    ).toBeVisible();
    await navigate(page, 'Mászó toplista');
    await expect(
        page.getByRole('cell', { name: 'Még nincsenek csapatok.' }),
    ).toBeVisible();
});

test('navigation works on desktop and mobile and deep links survive reload', async ({
    page,
    isMobile,
}) => {
    await page.goto('/');
    const menu = page.getByRole('button', { name: 'Menü', exact: true });
    if (isMobile) {
        await expect(menu).toHaveAttribute('aria-expanded', 'false');
        await expect(
            page
                .getByRole('navigation')
                .getByRole('link', { name: 'Játékosok', exact: true }),
        ).toBeHidden();
    } else {
        await expect(menu).toBeHidden();
    }
    for (const [link, heading, path] of [
        ['Játékosok', 'Játékosok', '/players'],
        ['Csapatok', 'Csapatok', '/teams'],
        ['Bajnokságok', 'Bajnokságok', '/championships'],
        ['Mászó toplista', 'Mászó toplista', '/crawlers'],
        ['+ Eredményrögzítés', 'Eredményrögzítés', '/results'],
    ]) {
        await navigate(page, link);
        await expect(page).toHaveURL(new RegExp(`${path}$`));
        await expect(
            page.getByRole('heading', { name: heading, exact: true }),
        ).toBeVisible();
        await page.reload();
        await expect(
            page.getByRole('heading', { name: heading, exact: true }),
        ).toBeVisible();
        if (isMobile) {
            await expect(menu).toHaveAttribute('aria-expanded', 'false');
        }
    }
});

test('unknown pages and missing championships offer a way back', async ({
    page,
}) => {
    await page.goto('/missing-page');
    await expect(
        page.getByRole('heading', { name: 'Az oldal nem található' }),
    ).toBeVisible();
    await page.getByRole('link', { name: 'Vissza a főoldalra' }).click();
    await expect(page).toHaveURL('/');
    await page.goto('/championships/999999');
    await expect(page.getByRole('alert')).toContainText(
        'A keresett adat nem található.',
    );
    await expect(
        page.getByRole('button', { name: 'Újrapróbálás' }),
    ).toBeVisible();
    await page.getByRole('link', { name: '← Bajnokságok' }).click();
    await expect(
        page.getByRole('heading', { name: 'Bajnokságok', exact: true }),
    ).toBeVisible();
});

test('a failed list request shows an error and can be retried', async ({
    page,
}) => {
    await page.route('**/api/players', (route) => route.abort(), { times: 1 });
    await page.goto('/players');
    await expect(page.getByRole('alert')).toContainText(
        'A kapcsolat megszakadt. Próbáld újra.',
    );
    await page.getByRole('button', { name: 'Lista újratöltése' }).click();
    await expect(page.getByRole('alert')).toHaveCount(0);
    await expect(
        page.getByRole('cell', { name: /Még nincs felvitt játékos/ }),
    ).toBeVisible();
});
