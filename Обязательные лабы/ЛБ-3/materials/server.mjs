import { spawn } from 'node:child_process';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createApp } from '../../../Необязательные лабы/ЛБ-11/server.js';

const lab = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const previous = path.resolve(lab, '../../Необязательные лабы/ЛБ-11');
const port = Number(process.env.LAB3_PORT || 5001);

try {
    try {
        process.loadEnvFile(path.join(previous, '.env'));
    } catch (error) {
        if (error.code !== 'ENOENT') throw error;
    }

    const builtAccount = await readFile(path.join(previous, 'dist/index.html'), 'utf8');
    const account = builtAccount
        .replace('<title>Деплой и окружения — Мисюра Дмитрий</title>',
            '<title>Личный кабинет — Дмитрий Мисюра</title>')
        .replace('href="/styles.css"', 'href="/lab/materials/styles.css"');
    const app = await createApp(process.env);
    app.get('/lab/account.html', (_request, response) => response.type('html').send(account));
    app.get('/lab/', (_request, response) => response.redirect('/lab/index.html'));
    app.get('/lab/materials/account.html', (_request, response) => response.redirect('/lab/account.html'));
    app.get('/lab/projects.html', (_request, response) => response.redirect('/lab/materials/projects.html'));
    for (const file of [
        'index.html', 'work.html', 'materials/projects.html', 'materials/exercises.html',
        'materials/styles.css', 'materials/contact.js', 'materials/script.js', 'materials/images/photo.jpg',
    ]) {
        app.get('/lab/' + file, (_request, response) => response.sendFile(path.join(lab, file)));
    }

    const server = app.listen(port, '127.0.0.1', () => {
        const url = 'http://vizitka.localhost:' + port + '/lab/index.html';
        console.log('Визитка открывается по адресу ' + url);
        if (process.argv.includes('--open') && process.platform === 'win32') {
            const browser = spawn('rundll32.exe', ['url.dll,FileProtocolHandler', url], {
                stdio: 'ignore',
                windowsHide: true,
            });
            browser.on('error', () => console.error('Открой адрес визитки вручную.'));
            browser.unref();
        }
    });
    server.on('error', (error) => {
        console.error(error.code === 'EADDRINUSE'
            ? 'Сервер уже запущен или порт ' + port + ' занят. Проверь адрес визитки.'
            : 'Не удалось запустить локальный сервер. Код: ' + error.code);
        process.exitCode = 1;
    });
} catch (error) {
    console.error(error.code === 'ENOENT'
        ? 'Сначала собери личный кабинет командой pnpm run build в папке ЛБ-11.'
        : 'Не удалось запустить визитку. Проверь зависимости ЛБ-11 и настройки окружения.');
    process.exitCode = 1;
}
