import path from 'node:path';
import { spawnSync } from 'node:child_process';

export const databasePath = path.resolve(process.env.E2E_DB_PATH || 'database/e2e.sqlite');

/** Ambiente do servidor e2e: o mesmo usado pelo playwright.config.js e pelo setup. */
export const e2eEnv = {
    APP_ENV: 'e2e',
    APP_URL: process.env.E2E_APP_URL || 'http://127.0.0.1:8002',
    CACHE_STORE: 'array',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: databasePath,
    MAIL_MAILER: 'array',
    QUEUE_CONNECTION: 'sync',
    SESSION_DRIVER: 'database',
    // O servidor e2e não disputa os arquivos Blade com hooks, Herd ou view:cache.
    VIEW_COMPILED_PATH: path.resolve('storage/framework/views-e2e'),
};

/** Roda um comando artisan contra o banco e2e e devolve a saída. */
export function artisan(...args) {
    const result = spawnSync('php', ['artisan', ...args], {
        env: { ...process.env, ...e2eEnv },
        encoding: 'utf8',
        // No Windows o PHP costuma vir pelo shim php.bat do Herd.
        shell: process.platform === 'win32',
    });

    if (result.error) throw result.error;
    if (result.status !== 0) throw new Error(`php artisan ${args.join(' ')} falhou:\n${result.stdout}\n${result.stderr}`);

    return result.stdout;
}

/** Erros de console que indicam CSP quebrada ou Alpine avaliando código proibido. */
export const CSP_ERROR = /Alpine Expression Error|CSP Parser Error|prohibited in the CSP build|unsafe-eval|Content Security Policy/i;
