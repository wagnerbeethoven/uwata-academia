import { readFileSync, writeFileSync, copyFileSync } from 'node:fs';

const root = new URL('../', import.meta.url);
const source = new URL('node_modules/lucide-static/', root);
const actions = JSON.parse(readFileSync(new URL('resources/icons/actions.json', root), 'utf8'));
const { version } = JSON.parse(readFileSync(new URL('package.json', source), 'utf8'));
const icons = {};
for (const name of [...new Set(Object.values(actions).map(action => action.icon))].sort()) {
    if (!/^[a-z0-9-]+$/.test(name)) throw new Error(`Nome de ícone inválido: ${name}`);
    const svg = readFileSync(new URL(`icons/${name}.svg`, source), 'utf8');
    const body = svg.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/)?.[1].trim();
    if (!body || /<script|<foreignObject|\bon\w+=|\b(?:href|style)=/i.test(body)) {
        throw new Error(`SVG inesperado: ${name}`);
    }
    icons[name] = body;
}
writeFileSync(new URL('resources/icons/lucide.json', root), JSON.stringify({ package: 'lucide-static', version, icons }, null, 2) + '\n');
copyFileSync(new URL('LICENSE', source), new URL('resources/icons/LUCIDE-LICENSE', root));
console.log(`${Object.keys(icons).length} ícones Lucide ${version} sincronizados.`);
