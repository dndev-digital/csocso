import {
    test,
    expect,
    createChampionship,
    navigate,
    saveEntity,
    section,
} from './fixtures';

test('a tournament can be created through the UI and results and corrections update every table', async ({
    page,
}, testInfo) => {
    const players = ['Anna', 'Béla', 'Csilla', 'Dávid', 'Eszter', 'Ferenc'];
    await page.goto('/players');
    for (const name of players) {
        await page.getByRole('button', { name: '+ Új játékos' }).click();
        await page.getByLabel('Játékos neve').fill(name);
        await saveEntity(page);
    }
    await navigate(page, 'Csapatok');
    for (const [name, goalkeeper, striker] of [
        ['Alfa', 'Anna', 'Béla'],
        ['Béta', 'Csilla', 'Dávid'],
        ['Gamma', 'Eszter', 'Ferenc'],
    ]) {
        await page.getByRole('button', { name: '+ Új csapat' }).click();
        await page.getByLabel('Csapatnév').fill(name);
        await page
            .getByLabel('Kapus', { exact: true })
            .selectOption({ label: goalkeeper });
        await page
            .getByLabel('Csatár', { exact: true })
            .selectOption({ label: striker });
        await saveEntity(page);
    }
    await navigate(page, 'Bajnokságok');
    await page.getByRole('button', { name: '+ Új bajnokság' }).click();
    await page.getByLabel('Bajnokság neve').fill('Téli Kupa');
    await saveEntity(page);
    const championshipRow = page.getByRole('row').filter({
        has: page.getByRole('link', { name: 'Téli Kupa', exact: true }),
    });
    await expect(championshipRow.getByRole('cell').nth(0)).toHaveText('3');
    await expect(championshipRow).toContainText('0 / 3 lejátszva');
    await page.getByRole('link', { name: 'Téli Kupa', exact: true }).click();
    await expect(
        page.getByRole('heading', { name: 'Téli Kupa', exact: true }),
    ).toBeVisible();
    const championshipUrl = page.url();
    await expect(section(page, 'Tabella').locator('tbody tr')).toHaveCount(3);
    await expect(
        section(page, 'Tabella').locator('tbody tr').first().getByRole('cell'),
    ).toHaveText(['1', '0', '0', '0', '0 : 0', '0', '0']);
    const pending = section(page, 'Lejátszandó meccsek');
    await expect(
        pending.getByRole('link', { name: 'Rögzítés', exact: true }),
    ).toHaveCount(3);
    await pending
        .getByRole('link', { name: 'Rögzítés', exact: true })
        .first()
        .click();
    await expect(
        page.getByLabel('Csapat 1', { exact: true }).locator('option:checked'),
    ).toHaveText('Alfa');
    await expect(
        page.getByLabel('Csapat 2', { exact: true }).locator('option:checked'),
    ).toHaveText('Béta');
    await page.getByLabel('Dátum', { exact: true }).fill('2026-12-01');
    await page
        .getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true })
        .fill('0:10');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();

    await expect(page.getByRole('status')).toContainText('Az eredmény mentve.');
    await expect(
        section(page, 'Tabella')
            .locator('tbody tr')
            .first()
            .getByRole('rowheader'),
    ).toHaveText('Béta');
    await expect(
        section(page, 'Tabella').locator('tbody tr').first().getByRole('cell'),
    ).toHaveText(['1', '1', '1', '0', '10 : 0', '+10', '1']);
    await expect(
        pending.getByRole('link', { name: 'Rögzítés', exact: true }),
    ).toHaveCount(2);
    const played = section(page, 'Lejátszott meccsek');
    await expect(played.locator('tbody tr')).toHaveCount(1);
    await expect(played.locator('tbody tr')).toContainText('2026-12-01');
    await expect(played.getByText('0 : 10', { exact: true })).toBeVisible();
    await expect(played.getByText('Mászás', { exact: true })).toBeVisible();
    const crawlers = section(page, 'Mászó toplista');
    await expect(crawlers.locator('tbody tr').first()).toHaveText('Alfa1');
    await page.reload();
    await expect(played.getByText('0 : 10', { exact: true })).toBeVisible();

    await navigate(page, 'Mászó toplista');
    await expect(
        page
            .getByRole('row')
            .filter({
                has: page.getByRole('rowheader', { name: 'Alfa', exact: true }),
            })
            .getByRole('cell'),
    ).toHaveText('1');
    await page.goto(championshipUrl);
    await played
        .getByRole('link', {
            name: 'Alfa – Béta eredményének javítása',
            exact: true,
        })
        .click();
    await expect(
        page.getByRole('heading', { name: 'Eredmény javítása', exact: true }),
    ).toBeVisible();
    await expect(page.getByLabel('Bajnokság', { exact: true })).toBeDisabled();
    await expect(page.getByLabel('Csapat 1', { exact: true })).toBeDisabled();
    await expect(page.getByLabel('Csapat 2', { exact: true })).toBeDisabled();
    await expect(page.getByLabel('Dátum', { exact: true })).toHaveValue(
        '2026-12-01',
    );
    await expect(
        page.getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true }),
    ).toHaveValue('0:10');
    await page.getByLabel('Dátum', { exact: true }).fill('2026-12-02');
    await page
        .getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true })
        .fill('10:2');
    await page
        .getByRole('button', { name: 'Javítás mentése', exact: true })
        .click();
    await expect(page.getByRole('status')).toContainText('Az eredmény mentve.');
    await expect(
        section(page, 'Tabella')
            .locator('tbody tr')
            .first()
            .getByRole('rowheader'),
    ).toHaveText('Alfa');
    await expect(
        section(page, 'Tabella').locator('tbody tr').first().getByRole('cell'),
    ).toHaveText(['1', '1', '1', '0', '10 : 2', '+8', '1']);
    await expect(played.getByText('10 : 2', { exact: true })).toBeVisible();
    await expect(played.locator('tbody tr')).toContainText('2026-12-02');
    await expect(played.getByText('Mászás', { exact: true })).toHaveCount(0);
    await expect(
        crawlers.locator('tbody tr').first().getByRole('cell'),
    ).toHaveText('0');
    await page.reload();
    await expect(played.getByText('10 : 2', { exact: true })).toBeVisible();
    const screenshot = testInfo.outputPath('championship-after-correction.png');
    await page.screenshot({ path: screenshot, fullPage: true });
    await testInfo.attach('Championship after correction', {
        path: screenshot,
        contentType: 'image/png',
    });
    await navigate(page, 'Mászó toplista');
    await expect(
        page
            .getByRole('row')
            .filter({
                has: page.getByRole('rowheader', { name: 'Alfa', exact: true }),
            })
            .getByRole('cell'),
    ).toHaveText('0');

    await navigate(page, 'Bajnokságok');
    page.once('dialog', (dialog) => dialog.accept());
    await page
        .getByRole('button', { name: 'Téli Kupa törlése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Lejátszott meccsel rendelkező bajnokság nem törölhető.',
    );
    await navigate(page, 'Áttekintés');
    await expect(page.locator('.stat-number')).toHaveText(['1', '3', '6', '1']);
    await expect(
        page.getByRole('progressbar', { name: 'Bajnokság haladása' }),
    ).toHaveAttribute('aria-valuenow', '1');
});

test('invalid scores stay editable and a valid result completes the championship', async ({
    page,
    request,
}) => {
    const detail = await createChampionship(request, ['Alfa', 'Béta']);
    await page.goto(`/championships/${detail.championship.id}`);
    await section(page, 'Lejátszandó meccsek')
        .getByRole('link', { name: 'Rögzítés', exact: true })
        .click();
    const score = page.getByLabel('Eredmény (csapat 1 : csapat 2)', {
        exact: true,
    });
    await score.fill('10:10');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Döntetlen eredmény nem rögzíthető.',
    );
    await expect(score).toHaveValue('10:10');
    await expect(score).toHaveClass(/is-invalid/);
    await page
        .getByRole('link', { name: 'Vissza a bajnoksághoz', exact: true })
        .click();
    await expect(
        section(page, 'Lejátszandó meccsek').getByRole('link', {
            name: 'Rögzítés',
            exact: true,
        }),
    ).toHaveCount(1);
    await expect(
        section(page, 'Tabella')
            .locator('tbody tr')
            .first()
            .getByRole('cell')
            .last(),
    ).toHaveText('0');

    await section(page, 'Lejátszandó meccsek')
        .getByRole('link', { name: 'Rögzítés', exact: true })
        .click();
    await score.fill('9:2');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'A győztesnek 10, a vesztesnek 0–9 gólt kell elérnie.',
    );
    await score.fill('10:2');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    await expect(section(page, 'Lejátszandó meccsek')).toContainText(
        'Minden meccs lejátszva. A bajnokság véget ért!',
    );
    await page
        .getByRole('main')
        .getByRole('link', { name: '+ Eredményrögzítés', exact: true })
        .click();
    await expect(
        page.getByText('Minden párosításnak van eredménye.', { exact: false }),
    ).toBeVisible();
    await expect(
        page.getByRole('button', { name: 'Eredmény mentése', exact: true }),
    ).toBeDisabled();
    await navigate(page, 'Áttekintés');
    await expect(page.getByText('Befejezett', { exact: true })).toBeVisible();
});

test('manual reversed team selection saves the correct winner and head-to-head order', async ({
    page,
    request,
}) => {
    const detail = await createChampionship(request);
    await page.goto('/results');
    await page
        .getByLabel('Bajnokság', { exact: true })
        .selectOption({ label: 'Teszt Bajnokság' });
    await page
        .getByLabel('Gyors párosításválasztás', { exact: true })
        .selectOption({ label: 'Alfa – Gamma' });
    await page
        .getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true })
        .fill('10:0');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    await expect(page.getByRole('status')).toContainText('Az eredmény mentve.');
    await page
        .getByRole('main')
        .getByRole('link', { name: '+ Eredményrögzítés', exact: true })
        .click();
    await page
        .getByLabel('Csapat 1', { exact: true })
        .selectOption({ label: 'Béta' });
    await page
        .getByLabel('Csapat 2', { exact: true })
        .selectOption({ label: 'Alfa' });
    await page
        .getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true })
        .fill('10:9');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    const standings = section(page, 'Tabella');
    await expect(
        standings.locator('tbody tr').getByRole('rowheader'),
    ).toHaveText(['Béta', 'Alfa', 'Gamma']);
    await expect(
        standings.locator('tbody tr').nth(0).getByRole('cell').last(),
    ).toHaveText('1');
    await expect(
        standings.locator('tbody tr').nth(1).getByRole('cell').last(),
    ).toHaveText('1');
    await page.reload();
    await expect(
        standings.locator('tbody tr').getByRole('rowheader'),
    ).toHaveText(['Béta', 'Alfa', 'Gamma']);
    const played = section(page, 'Lejátszott meccsek');
    await expect(played.getByText('9 : 10', { exact: true })).toBeVisible();

    await page.goto(`/results?championship=${detail.championship.id}`);
    await page
        .getByLabel('Csapat 1', { exact: true })
        .selectOption({ label: 'Alfa' });
    await page
        .getByLabel('Csapat 2', { exact: true })
        .selectOption({ label: 'Béta' });
    await page
        .getByLabel('Eredmény (csapat 1 : csapat 2)', { exact: true })
        .fill('10:0');
    await page
        .getByRole('button', { name: 'Eredmény mentése', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Ehhez a párosításhoz már van eredmény. Használd a javítást.',
    );
    await page.goto(`/championships/${detail.championship.id}`);
    await expect(
        standings.locator('tbody tr').getByRole('rowheader'),
    ).toHaveText(['Béta', 'Alfa', 'Gamma']);
    await expect(
        section(page, 'Lejátszott meccsek').locator('tbody tr'),
    ).toHaveCount(2);
});
