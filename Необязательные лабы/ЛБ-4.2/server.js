import express from 'express';
import { readFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const app = express();
const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(import.meta.url);
const htmxScript = await readFile(require.resolve('htmx.org/dist/htmx.min.js'));
const fragments = Object.fromEntries(await Promise.all(
  ['pagination', 'new-message', 'search-results'].map(async name =>
    [name, await readFile(path.join(here, 'fragments', name + '.html'), 'utf8')])
));
const archive = ['Создана страница проектов.', 'Добавлена форма обратной связи.', 'Создана визитка.'];
const messages = [];
const escape = text => String(text).replace(/[&<>"']/g, char => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);
const fill = (name, value) => fragments[name].replace('{{content}}', () => value);

app.use(express.urlencoded({ extended: false, limit: '8kb' }));
app.get('/vendor/htmx.min.js', (_req, res) => res.type('js').send(htmxScript));
app.get('/fragments/pagination.html', (req, res) => {
  const page = req.query.page === '2' ? 2 : 1;
  const items = page === 1 ? archive.slice(0, 2) : archive.slice(2);
  const next = page === 1
    ? '<button hx-get="/fragments/pagination.html?page=2" hx-target="#history" hx-swap="beforeend" hx-indicator="#loading-history">Последнее сообщение</button>'
    : '';
  res.type('html').send(fill('pagination', items.map(text => '<li>' + escape(text) + '</li>').join(''))
    + '<div id="history-next" hx-swap-oob="innerHTML">' + next + '</div>');
});
function post(req, res) {
  const text = typeof req.body?.message === 'string' ? req.body.message.trim() : '';
  if (!text || text.length > 200) return res.status(422).send('Введите сообщение длиной от 1 до 200 символов.');
  messages.push(text);
  if (messages.length > 200) messages.shift();
  res.type('html').send(fill('new-message', escape(text)));
}
app.post(['/fragments/new-message.html', '/fragments/new-comment.html'], post);
app.get('/fragments/search-results.html', (req, res) => {
  const query = typeof req.query.q === 'string' ? req.query.q.trim().toLowerCase().slice(0, 100) : '';
  const matches = query ? [...archive, ...messages].filter(text => text.toLowerCase().includes(query)) : [];
  const content = matches.length ? matches.map(text => '<li>' + escape(text) + '</li>').join('')
    : (query ? '<li>Совпадений нет.</li>' : '');
  res.type('html').send(fill('search-results', content));
});

for (const name of ['index.html', 'projects.html', 'work.html', 'chat.html', 'chat.js', 'script.js', 'styles.css']) {
  app.get(name === 'index.html' ? ['/', '/index.html'] : '/' + name, (_req, res) => res.sendFile(path.join(here, name)));
}
app.use('/images', express.static(path.join(here, 'images')));
export { app };
if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  app.listen(Number(process.env.PORT ?? 5000), '127.0.0.1', () => console.log('Чат запущен.'));
}
