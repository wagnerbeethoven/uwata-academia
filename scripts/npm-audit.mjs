// npm audit com lista de alertas aceitos. npm não tem "ignore" nativo.
// Cada exceção precisa de motivo e data de revisão; apague quando sair a correção.
import { execSync } from 'node:child_process';

const accepted = {};

let raw;
try {
    raw = execSync('npm audit --json', { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
} catch (error) {
    raw = error.stdout; // npm audit sai com código 1 quando acha alerta
}

const report = JSON.parse(raw);
const advisories = new Map();
for (const vulnerability of Object.values(report.vulnerabilities ?? {})) {
    for (const via of vulnerability.via) {
        if (typeof via === 'object') advisories.set(via.url, `${via.name}: ${via.title} (${via.severity})`);
    }
}

const blocking = [...advisories].filter(([url]) => !accepted[url]);
for (const [url, label] of advisories) {
    if (accepted[url]) console.log(`aceito: ${label} ${url}`);
}
if (blocking.length) {
    for (const [url, label] of blocking) console.error(`bloqueia: ${label} ${url}`);
    process.exit(1);
}
console.log('npm audit: nenhum alerta fora da lista de aceitos.');
