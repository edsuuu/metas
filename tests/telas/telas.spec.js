// Prova de tela: roda só no GitHub Actions (.github/workflows/telas.yml), com os dados do ScreenSeeder.
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const BASE_URL = 'http://127.0.0.1:8000';
const PASSWORD = 'Escalada#2026'; // a mesma do ScreenSeeder
const WIDTHS = [320, 375, 768, 1024, 1440, 1920];
const GOAL_WITH_TASKS = '/metas/show/00000000-0000-4000-8000-000000000001';
const GOAL_WITH_DEADLINE = '/metas/show/00000000-0000-4000-8000-000000000003';

const PUBLIC_SCREENS = {
    inicio: '/',
    planos: '/planos',
    blog: '/blog',
    privacidade: '/privacidade',
    termos: '/termos',
    'termos-introducao': '/termos/introducao',
    'termos-seguranca': '/termos/seguranca',
    'termos-responsabilidades': '/termos/responsabilidades',
    login: '/login',
    cadastro: '/register',
    'esqueci-a-senha': '/esqueci-minha-senha',
    'redefinir-senha': '/redefinir-senha/teste?email=ana_exemplo@example.test',
    suporte: '/suporte',
    'suporte-pedir-acesso': '/suporte/meus-chamados',
};

const USER_SCREENS = {
    painel: '/dashboard',
    metas: '/metas',
    'meta-nova': '/metas/manage',
    'meta-editar': '/metas/manage/00000000-0000-4000-8000-000000000001',
    'meta-com-tarefas': GOAL_WITH_TASKS,
    'meta-com-ofensiva': '/metas/show/00000000-0000-4000-8000-000000000002',
    'meta-com-prazo': GOAL_WITH_DEADLINE,
    feed: '/social/feed',
    explorar: '/social',
    'pedidos-recebidos': '/social?tab=received',
    'perfil-proprio': '/social/perfil',
    'perfil-de-amigo': '/social/perfil/bruno_teste',
    'perfil-sem-amizade': '/social/perfil/davi_sugestao',
    'editar-perfil': '/perfil',
    'verificar-email': '/verificar-email',
    'confirmar-senha': '/confirmar-senha',
    'trocar-senha': '/senha',
    'suporte-chamados': '/suporte/meus-chamados',
    'suporte-chamado': '/suporte/chamado/EV-teste-1',
};

const ADMIN_SCREENS = {
    'admin-painel': '/admin',
    'admin-usuarios': '/admin/usuarios',
    'admin-chamados': '/admin/tickets',
    'admin-chamado': '/admin/tickets/EV-teste-1',
    'admin-denuncias': '/admin/denuncias',
    'admin-notificacoes': '/admin/notificacoes',
};

test.use({ baseURL: BASE_URL, locale: 'pt-BR', timezoneId: 'America/Sao_Paulo', screenshot: 'only-on-failure' });

let consoleErrors;

test.beforeEach(({ page }) => {
    consoleErrors = [];
    page.on('pageerror', (error) => consoleErrors.push(error.message));
    page.on('console', (message) => {
        // Queda de site de terceiro (fonte, avatar) não é defeito do app.
        const url = message.location().url;
        if (message.type() === 'error' && (!url || url.startsWith(BASE_URL))) consoleErrors.push(message.text());
    });
});

async function login(page, nickname) {
    await page.goto('/login');
    await page.locator('#email').fill(`${nickname}@example.test`);
    await page.locator('#password').fill(PASSWORD);
    await page.locator('#password').press('Enter');
    await page.waitForURL('**/dashboard');
}

function overflowingElements() {
    const scrollers = [document.documentElement, ...document.querySelectorAll('main')].filter(
        (element) => element === document.documentElement || getComputedStyle(element).overflowX !== 'visible',
    );
    if (!scrollers.some((element) => element.scrollWidth > element.clientWidth)) return [];

    return [...document.querySelectorAll('body *')]
        .filter((element) => element.getBoundingClientRect().right > document.documentElement.clientWidth + 1)
        .slice(0, 5)
        .map((element) => `<${element.localName} class="${element.getAttribute('class')}">`)
        .concat(`largura ${scrollers.map((element) => element.scrollWidth)}`);
}

// Regras do design system que valem em toda tela (docs/decisoes.md).
function designProblems() {
    const isMobile = innerWidth < 768;
    const problems = [];
    const isVisible = (element) => {
        const { width, height } = element.getBoundingClientRect();
        // 1 px é o sr-only: existe só para o leitor de tela.
        return width > 1 && height > 1 && element.checkVisibility({ visibilityProperty: true, opacityProperty: true });
    };
    const report = (rule, element) =>
        problems.push(`${rule}: <${element.localName} class="${element.getAttribute('class')}"> ${element.textContent.trim().slice(0, 40)}`);
    const readableText = (element) => {
        const copy = element.cloneNode(true);
        copy.querySelectorAll('[aria-hidden="true"]').forEach((hidden) => hidden.remove());
        return copy.textContent.trim() || [...copy.querySelectorAll('img')].map((image) => image.alt).join('');
    };

    for (const element of document.querySelectorAll('body *')) {
        if (!isVisible(element)) continue;
        const hasText = [...element.childNodes].some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
        if (hasText && parseFloat(getComputedStyle(element).fontSize) < 12) report('texto menor que 12 px', element);
        if (element.matches('img:not([alt])')) report('imagem sem alt', element);
        if (element.matches('.icon') && element.scrollWidth > element.clientWidth) report('ícone fora do icon_names', element);
        if (element.matches('a, button') && !element.ariaLabel && !readableText(element)) report('sem nome para leitor de tela', element);
        if (element.matches('input, select, textarea') && !element.ariaLabel && !element.labels.length) report('campo sem rótulo', element);

        // Link no meio de uma frase fica com a altura do texto, como a WCAG 2.5.8 permite.
        const isTarget = element.matches('a, button, input, select, textarea') && getComputedStyle(element).display !== 'inline';
        if (isMobile && isTarget) {
            const { width, height } = (element.closest('label') ?? element).getBoundingClientRect();
            if (width < 43.9 || height < 43.9) report(`alvo de ${Math.round(width)}x${Math.round(height)}`, element);
        }
    }
    const titles = [...document.querySelectorAll('h1')].filter(isVisible).length;
    if (titles !== 1) problems.push(`${titles} h1 na página`);

    return problems;
}

async function checkScreen(page, browserName, name, path) {
    // Mede com a fonte já carregada, não com a reserva.
    const response = await page.goto(path, { waitUntil: 'networkidle' });
    expect(response.status(), 'resposta da página').toBe(200);
    expect(new URL(page.url()).pathname, 'não pode redirecionar').toBe(path.split('?')[0]);

    for (const width of WIDTHS) {
        await page.setViewportSize({ width, height: width < 768 ? 740 : 900 });
        await page.evaluate(() => document.fonts.ready);
        // Mudar a largura dispara transições de tamanho; mede e fotografa depois delas.
        await page.evaluate(() =>
            Promise.allSettled(
                document
                    .getAnimations()
                    .filter((animation) => animation instanceof CSSTransition)
                    .map((transition) => transition.finished),
            ),
        );
        expect.soft(await page.evaluate(overflowingElements), `rolagem lateral em ${width} px`).toEqual([]);
        expect.soft(await page.evaluate(designProblems), `regras de tela em ${width} px`).toEqual([]);

        if (browserName === 'chromium' && (width === 375 || width === 1440)) {
            const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
            const summary = violations.map(({ id, nodes }) => `${id}: ${nodes.map((node) => node.target).join(' | ')}`);
            expect.soft(summary, `acessibilidade em ${width} px`).toEqual([]);
        }

        if (browserName === 'chromium' || width === 375 || width === 1440) {
            await page.screenshot({ path: `fotos/${browserName}/${name}-${width}.png`, animations: 'disabled', fullPage: true });
        }
    }

    expect(consoleErrors, 'erros no console').toEqual([]);
}

test.describe('telas', () => {
    test.setTimeout(90_000);

    for (const [name, path] of Object.entries(PUBLIC_SCREENS)) {
        test(`visitante: ${name}`, ({ page, browserName }) => checkScreen(page, browserName, name, path));
    }

    test('visitante: suporte-codigo', async ({ page, browserName }) => {
        await page.goto('/suporte/meus-chamados');
        await page.getByRole('textbox', { name: 'E-mail' }).fill('visitante@example.test');
        await page.getByRole('button', { name: 'Buscar Chamados' }).click();
        await page.waitForURL('**/suporte/verificar-acesso');
        await page.getByRole('textbox', { name: 'Código de 6 dígitos' }).fill('000000');
        await page.getByRole('button', { name: 'Confirmar Acesso' }).click();
        await expect(page.getByText('Código inválido.')).toBeVisible();
        await checkScreen(page, browserName, 'suporte-codigo', '/suporte/verificar-acesso');
    });

    for (const [name, path] of Object.entries(USER_SCREENS)) {
        test(`usuário: ${name}`, async ({ page, browserName }) => {
            await login(page, 'ana_exemplo');
            // Meus Chamados libera na sessão o e-mail de quem está logado; as outras telas de suporte dependem disso.
            if (path.startsWith('/suporte/')) await page.goto('/suporte/meus-chamados');
            await checkScreen(page, browserName, name, path);
        });
    }

    for (const [name, path] of Object.entries(ADMIN_SCREENS)) {
        test(`administrador: ${name}`, async ({ page, browserName }) => {
            await login(page, 'equipe_everest');
            await checkScreen(page, browserName, name, path);
        });
    }
});

test.describe('visitante', () => {
    test('cartão de exemplo sobe a montanha', async ({ page }) => {
        await page.goto('/');
        const task = page.getByRole('checkbox', { name: 'Correr 2 km' });
        await expect(task).toHaveAttribute('aria-checked', 'false');
        await task.press('Space');
        await expect(task).toHaveAttribute('aria-checked', 'true');
        await expect(page.getByText('75%')).toBeVisible();
    });

    test('menu do celular abre, diz que abriu e fecha com Esc', async ({ page, browserName }) => {
        await page.setViewportSize({ width: 320, height: 740 });
        await page.goto('/');
        const menu = page.getByRole('button', { name: 'Menu' });
        await expect(page.getByRole('link', { name: 'Planos' })).toBeHidden();
        await menu.click();
        await expect(menu).toHaveAttribute('aria-expanded', 'true');
        await expect(page.getByRole('link', { name: 'Planos' })).toBeVisible();
        expect(await page.evaluate(designProblems)).toEqual([]);
        await page.screenshot({ path: `fotos/${browserName}/menu-visitante.png`, animations: 'disabled' });
        await page.keyboard.press('Escape');
        await expect(menu).toHaveAttribute('aria-expanded', 'false');
        await expect(menu).toBeFocused();
    });

    test('login errado mostra o erro', async ({ page, browserName }) => {
        await page.setViewportSize({ width: 375, height: 740 });
        await page.goto('/login');
        await page.locator('#email').fill('ninguem@example.test');
        await page.locator('#password').fill('errada');
        await page.getByRole('button', { name: 'Entrar', exact: true }).click();
        await expect(page.getByRole('alert')).toBeVisible();
        await page.screenshot({ path: `fotos/${browserName}/login-erro.png`, animations: 'disabled', fullPage: true });
    });
});

test.describe('interação', () => {
    test.beforeEach(({ page }) => login(page, 'ana_exemplo'));

    const openPostMenu = async (page, text) => {
        await page.locator('article', { hasText: text }).getByText('more_horiz').click();
    };

    test('marcar tarefa mostra aviso', async ({ page }) => {
        await page.goto(GOAL_WITH_TASKS);
        await page.getByText('Correr 1 km').click();
        await expect(page.getByText('Tarefa atualizada!')).toBeVisible();
    });

    test('confirmar ofensiva no painel mostra aviso', async ({ page }) => {
        await page.goto('/dashboard');
        await page.getByRole('button', { name: /Confirmar ofensiva/ }).click();
        await expect(page.getByText(/Ofensiva atualizada!/)).toBeVisible();
    });

    test('Excluir meta abre o modal, Esc fecha, e confirmar exclui', async ({ page }) => {
        const title = page.getByRole('heading', { name: 'Excluir Meta' });
        const openModal = page.getByRole('button', { name: /Excluir meta/ });

        await page.goto(GOAL_WITH_DEADLINE);
        await openModal.click();
        await expect(title).toBeVisible();

        for (let press = 0; press < 5; press++) await page.keyboard.press('Tab');
        await expect(page.getByRole('dialog').locator(':focus')).toHaveCount(1);

        await page.keyboard.press('Escape');
        await expect(title).toBeHidden();

        await openModal.click();
        await expect(title).toBeVisible();
        await page.getByRole('button', { name: 'Excluir Permanentemente' }).click();
        await page.waitForURL('**/metas');
        await expect(page.getByText('Meta excluída com sucesso!')).toBeVisible();
        await expect(page.getByText('Guardar dinheiro para a viagem')).toHaveCount(0);
    });

    test('barra do celular leva aos cinco destinos e o foco aparece', async ({ page, browserName }) => {
        await page.setViewportSize({ width: 375, height: 740 });
        await page.goto('/dashboard');
        const bar = page.getByRole('navigation', { name: 'Principal' });
        await expect(bar.getByRole('link')).toHaveText([/Início/, /Metas/, /Social/, /Explorar/, /Perfil/]);
        expect((await bar.boundingBox()).y + (await bar.boundingBox()).height).toBeCloseTo(740, 0);

        await page.getByRole('button', { name: 'Menu da conta' }).focus();
        await page.keyboard.press('Enter');
        await expect(page.getByRole('link', { name: 'Editar perfil' })).toBeVisible();
        await page.screenshot({ path: `fotos/${browserName}/menu-da-conta.png`, animations: 'disabled' });
        await page.keyboard.press('Escape');
        const trigger = page.getByRole('button', { name: 'Menu da conta' });
        await expect(trigger).toBeFocused();
        expect(await trigger.evaluate((element) => getComputedStyle(element).outlineWidth)).toBe('2px');

        await bar.getByRole('link', { name: 'Metas' }).click();
        await page.waitForURL('**/metas');
        await expect(bar.locator('[aria-current="page"]')).toContainText('Metas');
    });

    test('formulário da meta: Enter adiciona a tarefa sem salvar', async ({ page, browserName }) => {
        await page.setViewportSize({ width: 375, height: 740 });
        await page.goto('/metas/manage');
        await page.locator('#title').fill('Subir a serra a pé');
        await page.getByRole('button', { name: 'Continuar' }).click();
        await page.locator('#new-task').fill('Escolher a trilha');
        await page.locator('#new-task').press('Enter');
        await expect(page.getByRole('button', { name: 'Remover Escolher a trilha' })).toBeVisible();
        expect(new URL(page.url()).pathname).toBe('/metas/manage');
        expect(await page.evaluate(designProblems)).toEqual([]);
        await page.screenshot({ path: `fotos/${browserName}/meta-tarefas.png`, animations: 'disabled', fullPage: true });
    });

    for (const [name, path] of [['feed', '/social/feed'], ['perfil', '/social/perfil']]) {
        test(`editar post de duas linhas no ${name}`, async ({ page }) => {
            const field = page.locator('textarea[wire\\:model="editContent"]');

            await page.goto(path);
            await openPostMenu(page, 'Treino de hoje feito.');
            await page.getByRole('button', { name: 'Editar', exact: true }).click();
            await expect(field).toBeVisible();
            await expect(field).toHaveValue('Treino de hoje feito.\nAmanhã tem "subida" d\'água.');

            await page.keyboard.press('Escape');
            await expect(field).toBeHidden();

            await openPostMenu(page, 'Treino de hoje feito.');
            await page.getByRole('button', { name: 'Editar', exact: true }).click();
            await expect(field).toBeVisible();
            await page.getByRole('button', { name: 'Salvar' }).click();
            await expect(page.getByText('Post atualizado!')).toBeVisible();
            await expect(field).toBeHidden();
            expect(consoleErrors).toEqual([]);
        });
    }

    test('Explorar abre nas sugestões', async ({ page }) => {
        await page.goto('/social');
        await expect(page.getByRole('heading', { name: /Sugestões para você/ })).toBeVisible();
        await expect(page.getByText('Davi Sugestão')).toBeVisible();
    });

    test('denunciar post abre o modal e Cancelar fecha', async ({ page, browserName }) => {
        const title = page.getByRole('heading', { name: 'Denunciar Postagem' });

        await page.goto('/social/feed');
        await openPostMenu(page, 'Primeira trilha');
        await page.getByRole('button', { name: 'Denunciar Postagem' }).click();
        await expect(title).toBeVisible();
        // O modal entra com transição de opacidade; sem esperar, a foto do WebKit sai sem ele.
        await expect(page.getByRole('dialog').filter({ has: title })).toHaveCSS('opacity', '1');
        await page.screenshot({ path: `fotos/${browserName}/denunciar.png`, animations: 'disabled' });
        await page.getByRole('button', { name: 'Cancelar' }).click();
        await expect(title).toBeHidden();
    });

    test('foto do post abre em um só visualizador e Esc fecha', async ({ page, browserName }) => {
        await page.goto('/social/feed');
        await page.locator('article', { hasText: 'Primeira trilha' }).locator('img[src*="/files/"]').click();
        await expect(page.getByRole('dialog', { name: 'Foto da postagem' })).toBeVisible();
        await expect(page.locator('img[src*="/files/"]:visible')).toHaveCount(2);
        await page.screenshot({ path: `fotos/${browserName}/visualizador.png`, animations: 'disabled' });
        await page.keyboard.press('Escape');
        await expect(page.getByRole('dialog', { name: 'Foto da postagem' })).toHaveCount(0);
    });

    test('botão de comentários responde no perfil', async ({ page }) => {
        const post = page.locator('article', { hasText: 'Primeira trilha' });
        const comment = post.getByText('Boa! Na próxima eu vou junto.');

        await page.goto('/social/perfil/bruno_teste');
        await expect(comment).toBeVisible();
        await post.getByRole('button', { name: /\d\s*comentários?$/ }).click();
        await expect(comment).toBeHidden();
        expect(consoleErrors).toEqual([]);
    });

    test('comentar em post de amigo', async ({ page }) => {
        const post = page.locator('article', { hasText: 'Primeira trilha' });

        await page.goto('/social/feed');
        await post.getByRole('textbox', { name: 'Comentário' }).fill('Parabéns pela subida!');
        await post.getByRole('textbox', { name: 'Comentário' }).press('Enter');
        await expect(page.getByText('Incentivo enviado!')).toBeVisible();
        await expect(post.getByText('Parabéns pela subida!')).toBeVisible();
    });

    test('digitar post e comentário não chama o servidor e libera o botão', async ({ page }) => {
        const comment = page.locator('article', { hasText: 'Primeira trilha' }).getByRole('textbox', { name: 'Comentário' });
        const send = page.locator('article', { hasText: 'Primeira trilha' }).getByRole('button', { name: 'Enviar comentário' });
        const publish = page.getByRole('button', { name: 'Postar' });

        await page.goto('/social/feed', { waitUntil: 'networkidle' });
        await expect(publish).toBeDisabled();
        await expect(send).toBeDisabled();

        let updates = 0;
        page.on('request', (request) => {
            if (request.url().endsWith('/livewire/update')) updates++;
        });
        await page.getByRole('textbox', { name: 'Texto da postagem' }).pressSequentially('Subi mais um trecho.');
        await comment.pressSequentially('Muito bom!');
        await expect(publish).toBeEnabled();
        await expect(send).toBeEnabled();
        await page.waitForTimeout(500);
        expect(updates).toBe(0);

        await publish.click();
        await expect(page.getByText('Postagem publicada!')).toBeVisible();
        await expect(page.locator('article', { hasText: 'Subi mais um trecho.' })).toBeVisible();
        await expect(publish).toBeDisabled();
        expect(consoleErrors).toEqual([]);
    });

    test('perfil carrega mais posts ao rolar', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 740 });
        await page.goto('/social/perfil/davi_sugestao');
        await expect(page.locator('article')).toHaveCount(10);
        await page.locator('article').last().scrollIntoViewIfNeeded();
        await expect(page.locator('article')).toHaveCount(12);
        await expect(page.getByText('Dia 12 de treino para a serra.')).toBeAttached();
    });

    test('suporte mostra o protocolo depois do envio', async ({ page, browserName }) => {
        await page.goto('/suporte');
        await page.locator('#name').fill('Ana Exemplo');
        await page.locator('#email').fill('ana_exemplo@example.test');
        await page.locator('#message').fill('Não encontrei onde mudar o prazo da meta.');
        await page.getByRole('button', { name: 'Enviar Mensagem' }).click();
        await expect(page.locator('strong', { hasText: /^EV-[a-z0-9]{8}-\d+$/ })).toBeVisible();
        await page.screenshot({ path: `fotos/${browserName}/suporte-enviado.png`, animations: 'disabled', fullPage: true });
    });

    test('Sair funciona na tela de confirmar senha', async ({ page }) => {
        await page.goto('/confirmar-senha');
        await page.locator('form').getByRole('button', { name: 'Sair' }).click();
        await page.waitForURL(BASE_URL + '/');
        await expect(page.getByRole('link', { name: 'Criar conta grátis' }).first()).toBeVisible();
    });
});

test('administrador: menu do celular e paginação dos chamados', async ({ page, browserName }) => {
    await login(page, 'equipe_everest');
    await page.setViewportSize({ width: 375, height: 740 });
    await page.goto('/admin/tickets');
    await page.getByRole('button', { name: 'Próxima' }).click();
    await expect(page.getByText('Página 2 de 2')).toBeVisible();
    await expect(page.getByRole('link', { name: /EV-teste-/ }).first()).toBeVisible();

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    await expect(page.getByRole('link', { name: 'Denúncias' })).toBeInViewport({ ratio: 1 });
    await page.screenshot({ path: `fotos/${browserName}/menu-admin.png`, animations: 'disabled' });
    await page.keyboard.press('Escape');
    await expect(page.getByRole('link', { name: 'Denúncias' })).toBeHidden();
});
