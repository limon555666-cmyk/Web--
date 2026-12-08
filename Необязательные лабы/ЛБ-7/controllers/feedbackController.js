import { mkdir, readFile, rename, writeFile } from 'node:fs/promises';
import { dirname } from 'node:path';
import { randomUUID } from 'node:crypto';

const escape = text => String(text).replace(/[&<>"']/g, char => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);

export function feedbackController(file) {
  let pending = Promise.resolve();

  async function readEntries() {
    try { return JSON.parse(await readFile(file, 'utf8')); }
    catch (error) {
      if (error.code !== 'ENOENT') throw error;
      return [];
    }
  }

  async function persist(entry) {
    await mkdir(dirname(file), { recursive: true });
    const entries = await readEntries();
    const temp = file + '.' + randomUUID() + '.tmp';
    await writeFile(temp, JSON.stringify([...entries, entry], null, 2) + '\n', { mode: 0o600 });
    await rename(temp, file);
  }

  async function create(req, res) {
    const { name, email, message } = Object.fromEntries(
      ['name', 'email', 'message'].map(key => [key, typeof req.body?.[key] === 'string' ? req.body[key].trim() : ''])
    );
    if (!name || name.length > 100 || !message || message.length > 2000 ||
      email.length > 200 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return res.status(400).json({ error: 'Проверьте имя, почту и сообщение.' });
    }
    const entry = { id: randomUUID(), name, email, message, createdAt: new Date().toISOString() };
    const operation = pending.then(() => persist(entry));
    pending = operation.catch(() => {});
    await operation;
    res.status(201).json({ id: entry.id });
  }

  async function list(_req, res) {
    const entries = await readEntries();
    const items = entries.map(({ name, message, createdAt }) =>
      `<li><strong>${escape(name)}</strong><p>${escape(message)}</p><time datetime="${escape(createdAt)}">${escape(new Date(createdAt).toLocaleString('ru-RU'))}</time></li>`
    ).join('');
    res.type('html').send(`<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Отзывы</title><link rel="stylesheet" href="/styles.css"></head>
<body><main><nav><a href="/feedback.html">Форма обратной связи</a></nav>
<h1>Отзывы</h1>${items ? '<ul>' + items + '</ul>' : '<p>Отзывов пока нет.</p>'}
</main></body></html>`);
  }

  return { create, list };
}
