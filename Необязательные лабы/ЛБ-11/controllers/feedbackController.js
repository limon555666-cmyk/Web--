import { mkdir, readFile, rename, writeFile } from 'node:fs/promises';
import { dirname } from 'node:path';
import { randomUUID } from 'node:crypto';

export function feedbackController(file) {
  let pending = Promise.resolve();

  async function persist(entry) {
    await mkdir(dirname(file), { recursive: true });
    let entries;
    try { entries = JSON.parse(await readFile(file, 'utf8')); }
    catch (error) {
      if (error.code !== 'ENOENT') throw error;
      entries = [];
    }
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

  return { create };
}
