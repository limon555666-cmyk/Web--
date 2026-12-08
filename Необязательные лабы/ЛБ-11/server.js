import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { randomBytes } from 'node:crypto';
import { stage } from './stage.js';
import { feedbackRouter } from './routes/feedback.js';

const here = path.dirname(fileURLToPath(import.meta.url));

export async function createApp(env = process.env) {
  const app = express();
  app.disable('x-powered-by');
  app.use((req, _res, next) => {
    console.log(new Date().toISOString(), req.method, req.path);
    if (env.CLIENT_ORIGIN && req.get('Origin') === env.CLIENT_ORIGIN) {
      _res.set('Access-Control-Allow-Origin', env.CLIENT_ORIGIN).vary('Origin');
      _res.set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
      _res.set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
      if (req.method === 'OPTIONS') return _res.sendStatus(204);
    }
    next();
  });
  app.use(express.json({ limit: '16kb' }));
  app.use(express.urlencoded({ extended: false, limit: '16kb' }));
  app.get('/hello', (_req, res) => res.type('text').send('Привет, мир!'));
  app.get('/api/health', (_req, res) => res.json({ status: 'ok' }));
  app.use('/api', feedbackRouter(env.FEEDBACK_FILE || path.join(here, 'data', 'feedback.json')));

  if (stage >= 4) {
    const { todosRouter } = await import('./routes/todos.js');
    let repository;
    if (stage >= 5 && env.MONGODB_URI) {
      const { mongoRepository } = await import('./repositories/mongo.js');
      repository = await mongoRepository(env.MONGODB_URI);
    } else {
      const { memoryRepository } = await import('./repositories/memory.js');
      repository = memoryRepository();
    }

    let authenticate;
    if (stage >= 7) {
      const { auth, mongoUsers } = await import('./routes/auth.js');
      const production = env.NODE_ENV === 'production';
      const access = env.JWT_ACCESS_SECRET || (!production && randomBytes(32).toString('hex'));
      const refresh = env.JWT_REFRESH_SECRET || (!production && randomBytes(32).toString('hex'));
      if (production && !env.MONGODB_URI) throw new Error('В production требуется MONGODB_URI.');
      if (!access || !refresh || access === refresh || Buffer.byteLength(access) < 32 || Buffer.byteLength(refresh) < 32) {
        throw new Error('Задайте два разных JWT-секрета длиной от 32 байт.');
      }
      const session = auth(env.MONGODB_URI ? await mongoUsers() : repository.users, { access, refresh });
      app.use(['/api/auth', '/api'], session.router);
      authenticate = session.authenticate;
    }
    const routes = todosRouter(repository, { stage, authenticate });
    app.use(stage >= 7 ? ['/api/v1/todos', '/api/todos'] : '/api/v1/todos', routes);
  }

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
