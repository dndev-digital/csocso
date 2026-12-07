import {
    test,
    expect,
    createPlayer,
    createChampionship,
    saveEntity,
} from './fixtures';

test('players can be validated, created, renamed and deleted through the UI', async ({
    page,
}) => {
    await page.goto('/players');
    await page.getByRole('button', { name: '+ Új játékos' }).click();
    await page.getByRole('button', { name: 'Mentés', exact: true }).click();
    await expect(page.getByRole('alert')).toContainText(
        'A név megadása kötelező.',
    );
    await expect(page.getByLabel('Játékos neve')).toHaveClass(/is-invalid/);

    await page.getByLabel('Játékos neve').fill('Anna');
    await saveEntity(page);
    await page.reload();
    await expect(
        page.getByRole('rowheader', { name: 'Anna', exact: true }),
    ).toBeVisible();

    await page.getByRole('button', { name: '+ Új játékos' }).click();
    await page.getByLabel('Játékos neve').fill('Anna');
    await page.getByRole('button', { name: 'Mentés', exact: true }).click();
    await expect(page.getByRole('alert')).toContainText(
        'Ez a név már foglalt.',
    );
    await page.getByRole('button', { name: 'Mégse' }).click();

    await page
        .getByRole('button', { name: 'Anna szerkesztése', exact: true })
        .click();
    await page.getByLabel('Játékos neve').fill('Anna új neve');
    await saveEntity(page);
    await expect(
        page.getByRole('rowheader', { name: 'Anna új neve', exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole('rowheader', { name: 'Anna', exact: true }),
    ).toHaveCount(0);

    page.once('dialog', (dialog) => dialog.dismiss());
    await page
        .getByRole('button', { name: 'Anna új neve törlése', exact: true })
        .click();
    await expect(
        page.getByRole('rowheader', { name: 'Anna új neve', exact: true }),
    ).toBeVisible();

    page.once('dialog', (dialog) => dialog.accept());
    await page
        .getByRole('button', { name: 'Anna új neve törlése', exact: true })
        .click();
    await expect(
        page.getByText('Sikeres törlés.', { exact: true }),
    ).toBeVisible();
    await page.reload();
    await expect(
        page.getByRole('rowheader', { name: 'Anna új neve', exact: true }),
    ).toHaveCount(0);
    await expect(
        page.getByRole('cell', { name: /Még nincs felvitt játékos/ }),
    ).toBeVisible();
});

test('team forms enforce distinct players and exclude players already assigned to another team', async ({
    page,
    request,
}) => {
    for (const name of ['Anna', 'Béla', 'Csilla', 'Dávid']) {
        await createPlayer(request, name);
    }
    await page.goto('/teams');
    await page.getByRole('button', { name: '+ Új csapat' }).click();
    await page.getByLabel('Csapatnév').fill('Alfa');
    await page
        .getByLabel('Kapus', { exact: true })
        .selectOption({ label: 'Anna' });
    await expect(
        page
            .getByLabel('Csatár', { exact: true })
            .getByRole('option', { name: 'Anna', exact: true }),
    ).toBeDisabled();
    await page
        .getByLabel('Csatár', { exact: true })
        .selectOption({ label: 'Béla' });
    await saveEntity(page);
    await page.reload();
    const team = page.getByRole('row').filter({
        has: page.getByRole('rowheader', { name: 'Alfa', exact: true }),
    });
    await expect(team.getByRole('cell').nth(0)).toHaveText('Anna');
    await expect(team.getByRole('cell').nth(1)).toHaveText('Béla');

    await page.getByRole('button', { name: '+ Új csapat' }).click();
    const goalkeeper = page.getByLabel('Kapus', { exact: true });
    await expect(
        goalkeeper.getByRole('option', { name: 'Anna', exact: true }),
    ).toHaveCount(0);
    await expect(
        goalkeeper.getByRole('option', { name: 'Béla', exact: true }),
    ).toHaveCount(0);
    await expect(
        goalkeeper.getByRole('option', { name: 'Csilla', exact: true }),
    ).toBeAttached();
    await page.getByRole('button', { name: 'Mégse' }).click();

    await page
        .getByRole('button', { name: 'Alfa szerkesztése', exact: true })
        .click();
    await page.getByLabel('Csapatnév').fill('Alfa új neve');
    await saveEntity(page);
    await expect(
        page.getByRole('rowheader', { name: 'Alfa új neve', exact: true }),
    ).toBeVisible();

    await page.goto('/players');
    const anna = page.getByRole('row').filter({
        has: page.getByRole('rowheader', { name: 'Anna', exact: true }),
    });
    await expect(anna).toContainText('Csapattag');
    page.once('dialog', (dialog) => dialog.accept());
    await anna
        .getByRole('button', { name: 'Anna törlése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Csapathoz rendelt játékos nem törölhető.',
    );
    await expect(anna).toBeVisible();

    await page.goto('/teams');
    page.once('dialog', (dialog) => dialog.accept());
    await page
        .getByRole('button', { name: 'Alfa új neve törlése', exact: true })
        .click();
    await expect(
        page.getByText('Sikeres törlés.', { exact: true }),
    ).toBeVisible();
    await page.reload();
    await expect(
        page.getByRole('rowheader', { name: 'Alfa új neve', exact: true }),
    ).toHaveCount(0);
    await page.goto('/players');
    await expect(
        page.getByRole('row').filter({
            has: page.getByRole('rowheader', { name: 'Anna', exact: true }),
        }),
    ).toContainText('Szabad játékos');
});

test('championship participants keep their membership while their team can still be renamed', async ({
    page,
    request,
}) => {
    await createChampionship(request, ['Alfa', 'Béta']);
    await page.goto('/teams');
    await page
        .getByRole('button', { name: 'Alfa szerkesztése', exact: true })
        .click();
    await expect(page.getByLabel('Kapus', { exact: true })).toBeDisabled();
    await expect(page.getByLabel('Csatár', { exact: true })).toBeDisabled();
    await expect(
        page.getByText('A csapat már szerepel bajnokságban', { exact: false }),
    ).toBeVisible();
    await page.getByLabel('Csapatnév').fill('Új Alfa');
    await saveEntity(page);
    page.once('dialog', (dialog) => dialog.accept());
    await page
        .getByRole('button', { name: 'Új Alfa törlése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Bajnokságban szereplő csapat nem törölhető.',
    );
    await page.reload();
    await expect(
        page.getByRole('rowheader', { name: 'Új Alfa', exact: true }),
    ).toBeVisible();
});

test('a championship requires at least two teams', async ({ page }) => {
    await page.goto('/championships');
    await page.getByRole('button', { name: '+ Új bajnokság' }).click();
    await page.getByLabel('Bajnokság neve').fill('Korai bajnokság');
    await page.getByRole('button', { name: 'Mentés', exact: true }).click();
    await expect(page.getByRole('alert')).toContainText(
        'Legalább két csapat szükséges egy bajnoksághoz.',
    );
    await page.reload();
    await expect(
        page.getByRole('link', { name: 'Korai bajnokság', exact: true }),
    ).toHaveCount(0);
});

test('an unplayed championship can be renamed and deleted', async ({
    page,
    request,
}) => {
    await createChampionship(request, ['Alfa', 'Béta']);
    await page.goto('/championships');
    await page
        .getByRole('button', {
            name: 'Teszt Bajnokság szerkesztése',
            exact: true,
        })
        .click();
    await page.getByLabel('Bajnokság neve').fill('Átnevezett bajnokság');
    await saveEntity(page);
    await page
        .getByRole('link', { name: 'Átnevezett bajnokság', exact: true })
        .click();
    await expect(
        page.getByRole('heading', {
            name: 'Átnevezett bajnokság',
            exact: true,
        }),
    ).toBeVisible();
    await page.getByRole('link', { name: '← Bajnokságok' }).click();
    page.once('dialog', (dialog) => dialog.accept());
    await page
        .getByRole('button', {
            name: 'Átnevezett bajnokság törlése',
            exact: true,
        })
        .click();
    await expect(
        page.getByText('Sikeres törlés.', { exact: true }),
    ).toBeVisible();
    await page.reload();
    await expect(
        page.getByRole('link', { name: 'Átnevezett bajnokság', exact: true }),
    ).toHaveCount(0);
});
