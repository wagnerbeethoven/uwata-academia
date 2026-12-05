import { test, expect } from '@playwright/test';
import { CSP_ERROR, e2eEnv, seedAcademia } from './support.js';

// Varredura de largura: cada tela abre em 390, 1024, 1280 e 1536 px sem rolagem lateral e sem erro de
// console de CSP. Tela nova entra na lista que o seu módulo criar: SCREENS.public, SCREENS.authenticated.
const VIEWPORTS = [[390, 800], [1024, 800], [1280, 900], [1536, 900]];

const SCREENS = {
    public: ['/'],
    // Caminhos relativos à academia de teste; {filial}, {plano}, {servico}, {professor} e {matricula} vêm do seed.
    authenticated: [
        '', 'matriculas', 'matriculas/nova', 'matriculas/{matricula}', 'alunos', 'frequencia', 'cobrancas', 'caixa', 'retencao', 'relatorios', 'equipe', 'configuracoes',
        'planos', 'planos/novo', 'planos/{plano}',
        'servicos', 'servicos/novo', 'servicos/{servico}',
        'professores', 'professores/novo', 'professores/{professor}',
        'filiais', 'filiais/nova', 'filiais/{filial}',
    ],
};

test('public screens fit every viewport without CSP errors @smoke', async ({ page }) => {
    const failures = [];
    let current = '';
    page.on('console', message => {
        if (CSP_ERROR.test(message.text())) failures.push(`${current}: ${message.text().slice(0, 200)}`);
    });
    page.on('pageerror', error => failures.push(`${current}: ${error.message.slice(0, 200)}`));

    for (const [width, height] of VIEWPORTS) {
        await page.setViewportSize({ width, height });
        for (const route of SCREENS.public) {
            current = `${route} @${width}`;
            const response = await page.goto(route);
            expect(response.status(), current).toBeLessThan(400);
            await page.waitForLoadState('networkidle');
            expect(await page.evaluate(() => document.documentElement.scrollWidth), `${current}: rolagem lateral`).toBeLessThanOrEqual(width);
        }
    }

    expect(failures).toEqual([]);
});

test('academy screens fit every viewport without CSP errors', async ({ page, context }) => {
    // 24 telas em 4 larguras passam dos 30 s padrão.
    test.setTimeout(120_000);
    const seed = seedAcademia();
    await context.addCookies([{ ...seed.cookie, url: e2eEnv.APP_URL }]);
    const failures = [];
    let current = '';
    page.on('console', message => {
        if (CSP_ERROR.test(message.text())) failures.push(`${current}: ${message.text().slice(0, 200)}`);
    });
    page.on('pageerror', error => failures.push(`${current}: ${error.message.slice(0, 200)}`));

    for (const [width, height] of VIEWPORTS) {
        await page.setViewportSize({ width, height });
        for (const template of SCREENS.authenticated) {
            const route = `/academia/${seed.slug}/` + template.replace(/\{(\w+)\}/g, (_, key) => seed.ids[key]);
            current = `${route} @${width}`;
            const response = await page.goto(route);
            expect(response.status(), current).toBeLessThan(400);
            await page.waitForLoadState('networkidle');
            expect(await page.evaluate(() => document.documentElement.scrollWidth), `${current}: rolagem lateral`).toBeLessThanOrEqual(width);
        }
    }

    expect(failures).toEqual([]);
});

test('response carries a nonce-based CSP and no unsafe-eval @smoke', async ({ request }) => {
    const csp = (await request.get('/')).headers()['content-security-policy'] ?? '';

    expect(csp).toMatch(/script-src[^;]*'nonce-/);
    expect(csp).not.toContain('unsafe-eval');
});
