// Prova da página do projeto (page/). Roda só no GitHub Actions (.github/workflows/pagina.yml), servida em /metas/ como no GitHub Pages.
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const ORIGIN = 'http://127.0.0.1:8080';
const PAGE_URL = `${ORIGIN}/metas/`;
const REPOSITORY = 'https://github.com/edsuuu/metas';
const SIZES = [[320, 640], [375, 812], [768, 1024], [1440, 900]];

test.use({ locale: 'pt-BR', viewport: { width: 1440, height: 900 } });

let problems;

test.beforeEach(async ({ page }) => {
    problems = [];
    page.on('pageerror', (error) => problems.push(error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') problems.push(message.text());
    });
    page.on('request', (request) => {
        if (!request.url().startsWith(PAGE_URL)) problems.push(`pedido para fora: ${request.url()}`);
    });
    page.on('response', (response) => {
        if (response.status() >= 400) problems.push(`${response.status()} ${response.url()}`);
    });
});

test.afterEach(() => expect(problems).toEqual([]));

async function open(page) {
    await page.goto(PAGE_URL);
    await page.evaluate(() => document.fonts.ready);
}

// Passa pela página inteira para as seções aparecerem e carrega as fotos adiadas.
async function scrollThrough(page) {
    await page.evaluate(async () => {
        document.documentElement.style.scrollBehavior = 'auto';
        for (const image of document.images) image.loading = 'eager';
        for (let top = 0; top < document.body.scrollHeight; top += innerHeight / 2) {
            scrollTo(0, top);
            await new Promise((resolve) => setTimeout(resolve, 60));
        }
        scrollTo(0, 0);
    });
    await page.waitForFunction(() => [...document.images].every((image) => image.complete));
    await page.waitForTimeout(800);
}

const readNumber = (page, id) => page.locator(`#${id} .digit`).evaluateAll((cells) => Number(cells.map((cell) => cell.dataset.digit).join('')));

async function expectScore(page, day, xp, level) {
    expect(await readNumber(page, 'streak-day'), 'dia').toBe(day);
    expect(await readNumber(page, 'streak-xp'), 'xp').toBe(xp);
    expect(await readNumber(page, 'streak-level'), 'nível').toBe(level);
}

for (const [width, height] of SIZES) {
    test(`cabe em ${width} px, com imagens e sem rolagem lateral`, async ({ page, browserName }) => {
        await page.setViewportSize({ width, height });
        await open(page);
        await page.waitForTimeout(1200);
        await page.screenshot({ path: `fotos/${browserName}/dobra-${width}.png` });

        const fold = await page.evaluate(() => ({
            shot: innerHeight - document.querySelector('.hero-shot img').getBoundingClientRect().top,
            title: [...document.querySelectorAll('.mask > span')].filter((span) => {
                const range = document.createRange();
                range.selectNodeContents(span);
                const { left, right } = range.getBoundingClientRect();
                return left < 0 || right > document.documentElement.clientWidth;
            }).length,
        }));
        expect(fold.title, 'palavras do título cortadas').toBe(0);
        if (width === 1440) expect(fold.shot).toBeGreaterThanOrEqual(300);
        if (width === 375) expect(fold.shot).toBeGreaterThanOrEqual(200);

        await scrollThrough(page);
        const report = await page.evaluate(() => ({
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            emptyImages: [...document.images].filter((image) => image.naturalWidth === 0).map((image) => image.src),
            smallText: [...document.querySelectorAll('body *')]
                .filter((element) => [...element.childNodes].some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim()))
                .filter((element) => parseFloat(getComputedStyle(element).fontSize) < 12)
                .map((element) => element.outerHTML.slice(0, 80)),
            smallTargets: [...document.querySelectorAll('.top a, button, .button, label')]
                .map((element) => [element.textContent.trim(), element.getBoundingClientRect()])
                .filter(([, box]) => box.height < 43.9 || box.width < 43.9)
                .map(([text]) => text),
        }));
        expect(report).toEqual({ overflow: 0, emptyImages: [], smallText: [], smallTargets: [] });
        await page.screenshot({ path: `fotos/${browserName}/inteira-${width}.png`, fullPage: true, animations: 'disabled' });
    });
}

test('arquivos, âncoras e links', async ({ page, request }) => {
    await open(page);
    const found = await page.evaluate(() => ({
        files: [...document.querySelectorAll('img[src], script[src], link[href], source[srcset], a[href]')]
            .map((element) => element.getAttribute('srcset') ?? element.getAttribute('src') ?? element.getAttribute('href'))
            .filter((path) => !path.startsWith('#') && !path.startsWith('http')),
        brokenAnchors: [...document.querySelectorAll('a[href^="#"]')].map((link) => link.hash.slice(1)).filter((id) => !document.getElementById(id)),
        external: [...document.querySelectorAll('a[href^="http"]')].map((link) => link.href),
        text: document.documentElement.textContent,
    }));
    expect(found.files.length).toBeGreaterThan(20);
    for (const path of new Set(found.files)) {
        expect((await request.get(new URL(path, PAGE_URL).href)).status(), path).toBe(200);
    }
    expect(found.brokenAnchors).toEqual([]);
    expect(found.external.filter((url) => url !== REPOSITORY && !url.startsWith(`${REPOSITORY}/`))).toEqual([]);
    expect(found.text).not.toMatch(/ISO|SOC|99,9|15 minutos/);
});

test('teclado alcança todos os controles, em ordem e com foco visível', async ({ page, browserName }) => {
    // No WebKit do Playwright os links só entram na ordem com Option+Tab, como no Safari.
    const key = browserName === 'webkit' ? 'Alt+Tab' : 'Tab';
    await open(page);
    const expected = await page.evaluate(() =>
        [...document.querySelectorAll('a[href], button, input, pre[tabindex="0"]')].map((element, index) => {
            element.dataset.order = String(index);
            return index;
        }),
    );
    const reached = [];
    for (const index of expected) {
        await page.keyboard.press(key);
        const focused = await page.evaluate(() => {
            const style = getComputedStyle(document.activeElement);
            return { order: Number(document.activeElement.dataset.order), outline: style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2 };
        });
        reached.push(focused.order);
        expect(focused.outline, `foco visível no controle ${index}`).toBe(true);
    }
    expect(reached).toEqual(expected);
});

test('contador segue a conta do aplicativo e bate com a tabela', async ({ page, browserName }) => {
    await open(page);
    const confirmDay = page.getByRole('button', { name: 'Confirmar o dia' });
    const result = page.locator('#streak-result');

    await expectScore(page, 15, 194, 1);
    await page.locator('#streak-band').scrollIntoViewIfNeeded();
    await confirmDay.click();
    await page.waitForTimeout(400);
    await page.locator('#streak-band').screenshot({ path: `fotos/${browserName}/ofensiva-nivel.png` });
    await expectScore(page, 16, 208, 2);
    await expect(result).toHaveText('Dia 16: +14 XP. Total 208 XP, nível 2.');

    await page.getByRole('button', { name: 'Pular um dia' }).click();
    await expectScore(page, 0, 208, 2);
    await expect(result).toHaveText('Dia pulado: a ofensiva volta a zero. Os 208 XP continuam.');
    await page.waitForTimeout(700);
    await page.locator('#streak-band').screenshot({ path: `fotos/${browserName}/ofensiva-pulada.png` });
    await confirmDay.click();
    await expectScore(page, 1, 220, 2);

    await page.getByRole('button', { name: 'Recomeçar do zero' }).click();
    await expectScore(page, 0, 0, 1);
    const rows = await page.locator('#streak-table tr').evaluateAll((items) => items.map((row) => [...row.cells].map((cell) => parseInt(cell.textContent, 10))));
    expect(rows.map(([day]) => day)).toEqual([1, 7, 16, 30, 60]);
    for (let day = 1; day <= 60; day++) {
        await confirmDay.evaluate((button) => button.click());
        const row = rows.find(([rowDay]) => rowDay === day);
        if (!row) continue;
        await expect(result).toContainText(`Dia ${day}: +${row[1]} XP. Total ${row[2]} XP`);
        expect(await readNumber(page, 'streak-xp')).toBe(row[2]);
    }
});

test('marcar a tarefa troca a foto e a porcentagem, pelo teclado também', async ({ page, browserName }) => {
    await open(page);
    const task = page.getByRole('checkbox', { name: 'Correr 1 km' });
    const after = page.locator('.after img');

    await expect(after).toBeHidden();
    await task.click();
    await expect(after).toBeVisible();
    await expect(after).toHaveCSS('clip-path', 'inset(0px)');
    expect(await readNumber(page, 'task-percent')).toBe(75);
    await page.waitForTimeout(400);
    await page.locator('#tarefa').screenshot({ path: `fotos/${browserName}/tarefa-marcada.png` });
    await task.press('Space');
    await expect(after).toBeHidden();
    expect(await readNumber(page, 'task-percent')).toBe(50);
});

test('copiar avisa o resultado', async ({ page }) => {
    await open(page);
    await page.getByRole('button', { name: 'Copiar' }).click();
    await expect(page.locator('#copy-status')).toHaveText(/Copiado|Ctrl\+C/);
});

test.describe('sem JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('todo o conteúdo aparece', async ({ page, browserName }) => {
        await page.goto(PAGE_URL);
        await page.waitForTimeout(1500);
        for (const heading of await page.locator('h2').all()) await expect(heading).toBeVisible();
        await expect(page.locator('#streak-table')).toBeVisible();
        await expect(page.locator('.before img')).toBeVisible();
        await expect(page.locator('.after img')).toBeVisible();
        await expect(page.locator('#commands')).toBeVisible();
        await expect(page.locator('button, input')).toHaveCount(0);
        for (const figure of await page.locator('figure').all()) await expect(figure).toHaveCSS('opacity', '1');
        await page.screenshot({ path: `fotos/${browserName}/sem-javascript.png`, fullPage: true });
    });
});

test.describe('movimento reduzido', () => {
    test.use({ contextOptions: { reducedMotion: 'reduce' } });

    test('nada se mexe e nada fica escondido', async ({ page }) => {
        await open(page);
        const running = () => page.evaluate(() => document.getAnimations().length);
        expect(await running()).toBe(0);
        await page.getByRole('button', { name: 'Confirmar o dia' }).click();
        await page.getByRole('checkbox', { name: 'Correr 1 km' }).click();
        expect(await running()).toBe(0);
        for (const figure of await page.locator('.reveal').all()) await expect(figure).toHaveCSS('opacity', '1');
    });
});

test('acessibilidade', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'o axe roda uma vez, no Chromium');
    for (const width of [375, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        await open(page);
        await scrollThrough(page);
        const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
        expect(violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target).join(' | ')}`), `${width} px`).toEqual([]);
    }
});
