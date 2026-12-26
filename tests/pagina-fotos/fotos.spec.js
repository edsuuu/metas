// Fotos da página do projeto (page/media). Roda só no GitHub Actions, com o banco recém-criado pelo ScreenSeeder.
import { expect, test } from '@playwright/test';

const PASSWORD = 'Escalada#2026'; // a mesma do ScreenSeeder
const GOAL_WITH_TASKS = '/metas/show/00000000-0000-4000-8000-000000000001';
const GOAL_WITH_STREAK = '/metas/show/00000000-0000-4000-8000-000000000002';
const DESKTOP = { width: 1280, height: 880 };
const PHONE = { width: 390, height: 844 };

test.use({
    baseURL: 'http://127.0.0.1:8000',
    locale: 'pt-BR',
    timezoneId: 'America/Sao_Paulo',
    deviceScaleFactor: 2,
    viewport: DESKTOP,
});

async function photograph(target, name) {
    await (target.page?.() ?? target).evaluate(() => document.fonts.ready);
    await target.screenshot({ path: `fotos/chromium/pagina/${name}.png`, animations: 'disabled' });
}

async function open(page, path, viewport = DESKTOP) {
    await page.setViewportSize(viewport);
    await page.goto(path, { waitUntil: 'networkidle' });
}

async function photographBothSizes(page, path, name) {
    await open(page, path);
    await photograph(page, `${name}-1280`);
    await open(page, path, PHONE);
    await photograph(page, `${name}-390`);
}

async function login(page, nickname) {
    await page.goto('/login');
    await page.locator('#email').fill(`${nickname}@example.test`);
    await page.locator('#password').fill(PASSWORD);
    await page.locator('#password').press('Enter');
    await page.waitForURL('**/dashboard');
}

// Um teste só: cada passo muda o banco que o passo seguinte fotografa.
test('fotos da página do projeto', async ({ page, browser }) => {
    test.setTimeout(180_000);

    await open(page, '/login', PHONE);
    await page.locator('#email').fill('ninguem@example.test');
    await page.locator('#password').fill('errada');
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await expect(page.getByRole('alert')).toBeVisible();
    await page.evaluate(() => scrollTo(0, 0));
    await photograph(page, 'login-erro-390');

    await login(page, 'ana_exemplo');
    await photographBothSizes(page, '/dashboard', 'painel');
    await open(page, '/dashboard');
    await photograph(page.locator('aside', { hasText: 'Ranking entre amigos' }), 'ranking');

    for (const [suffix, viewport] of [['1280', DESKTOP], ['390', PHONE]]) {
        const task = page.getByRole('checkbox', { name: 'Correr 1 km' });
        await open(page, GOAL_WITH_TASKS, viewport);
        await expect(task).toHaveAttribute('aria-checked', 'false');
        await photograph(page, `meta-antes-${suffix}`);
        await task.click();
        await expect(page.getByText('Tarefa atualizada!')).toBeVisible();
        await expect(page.getByText('75%')).toBeVisible();
        await photograph(page, `meta-depois-${suffix}`);
        await task.click();
        await expect(page.getByText('50%')).toBeVisible();
    }

    await open(page, GOAL_WITH_STREAK, PHONE);
    await photograph(page, 'ofensiva-antes-390');
    await page.getByRole('button', { name: 'Confirmar hoje' }).click();
    await expect(page.getByText('Confirmada hoje')).toBeVisible();
    await photograph(page, 'ofensiva-aviso-390');
    await open(page, GOAL_WITH_STREAK, PHONE);
    await photograph(page, 'ofensiva-depois-390');

    for (const [suffix, viewport] of [['1280', DESKTOP], ['390', PHONE]]) {
        await open(page, '/social/feed', viewport);
        const post = page.locator('article', { hasText: 'Acabou de bater sua ofensiva de 4 dias' });
        await photograph(post, `post-ofensiva-${suffix}`);
    }

    await open(page, '/suporte');
    await page.locator('#name').fill('Ana Exemplo');
    await page.locator('#email').fill('ana_exemplo@example.test');
    await page.locator('#message').fill('Não encontrei onde mudar o prazo da meta.');
    await page.getByRole('button', { name: 'Enviar Mensagem' }).click();
    await expect(page.locator('strong', { hasText: /^EV-/ })).toBeVisible();
    await page.evaluate(() => scrollTo(0, 0));
    await photograph(page, 'suporte-enviado-1280');
    await page.setViewportSize(PHONE);
    await page.evaluate(() => scrollTo(0, 0));
    await photograph(page, 'suporte-enviado-390');

    // Meus Chamados libera na sessão o e-mail de quem está logado.
    await page.goto('/suporte/meus-chamados');
    await photographBothSizes(page, '/suporte/chamado/EV-teste-1', 'suporte-chamado');

    const staffPage = await browser.newPage({
        baseURL: 'http://127.0.0.1:8000',
        locale: 'pt-BR',
        timezoneId: 'America/Sao_Paulo',
        deviceScaleFactor: 2,
    });
    await login(staffPage, 'equipe_everest');
    await photographBothSizes(staffPage, '/admin', 'admin-painel');
    await staffPage.close();
});
