import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { stage } from './stage.js';
import { feedbackRouter } from './routes/feedback.js';

const here = path.dirname(fileURLToPath(import.meta.url));

export async function createApp(env = process.env) {
  const app = express();
  app.disable('x-powered-by');
  app.use((req, _res, next) => {
    console.log(new Date().toISOString(), req.method, req.path);
    next();
  });
  app.use(express.json({ limit: '16kb' }));
  app.use(express.urlencoded({ extended: false, limit: '16kb' }));
  app.get('/hello', (_req, res) => res.type('text').send('Привет, мир!'));
  app.get('/api/health', (_req, res) => res.json({ status: 'ok' }));
  app.use('/api', feedbackRouter(env.FEEDBACK_FILE || path.join(here, 'data', 'feedback.json')));

  const { todosRouter } = await import('./routes/todos.js');
  const repository = env.MONGODB_URI
    ? await (await import('./repositories/mongo.js')).mongoRepository(env.MONGODB_URI)
    : (await import('./repositories/memory.js')).memoryRepository();
  app.use('/api/v1/todos', todosRouter(repository, { stage }));

  app.use('/api', (_req, res) => res.status(404).json({ error: 'Маршрут не найден.' }));
  app.use(express.static(path.join(here, 'dist')));
  app.use(express.static(path.join(here, 'public')));
  app.use((error, _req, res, next) => {
    if (res.headersSent) return next(error);
    if (error.type === 'entity.parse.failed') return res.status(400).json({ error: 'Некорректный JSON.' });
    if (error.type === 'entity.too.large') return res.status(413).json({ error: 'Слишком большой запрос.' });
    console.error(error.name);
    res.status(500).json({ error: 'Ошибка сервера.' });
  });
  return app;
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    const app = await createApp();
    const port = Number(process.env.PORT ?? 5000);
    const host = process.env.HOST ?? (process.env.NODE_ENV === 'production' ? '0.0.0.0' : '127.0.0.1');
    app.listen(port, host, () => console.log('Сервер запущен на порту ' + port));
  } catch {
    console.error('Ошибка запуска. Проверьте конфигурацию окружения и подключение к базе данных.');
    process.exitCode = 1;
  }
}
