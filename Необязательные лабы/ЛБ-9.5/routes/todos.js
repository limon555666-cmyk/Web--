import { Router } from 'express';

export function todosRouter(repository, { stage, authenticate }) {
  const router = Router();
  if (authenticate) router.use(authenticate);
  router.use((req, res, next) => {
    const owner = authenticate ? req.userId : stage >= 5 ? (req.query.owner ?? 'test-user') : 'demo';
    if (typeof owner !== 'string' || !owner.trim() || owner.length > 100) {
      return res.status(400).json({ error: 'Некорректный владелец.' });
    }
    res.locals.owner = owner;
    next();
  });

  if (stage >= 5) router.get('/stats', async (_req, res) => res.json(await repository.stats(res.locals.owner)));
  router.get('/', async (req, res) => {
    const { completed } = req.query;
    if (completed !== undefined && completed !== 'true' && completed !== 'false') {
      return res.status(400).json({ error: 'Значение completed должно быть true или false.' });
    }
    res.json(await repository.list(res.locals.owner, completed === undefined ? undefined : completed === 'true'));
  });
  router.post('/', async (req, res) => {
    const body = req.body ?? {};
    const title = typeof body.title === 'string' ? body.title.trim() : '';
    const description = typeof body.description === 'string' ? body.description.trim() : '';
    if (!title || title.length > 120 || description.length > 400 ||
      (body.description !== undefined && typeof body.description !== 'string')) {
      return res.status(400).json({ error: 'Введите название до 120 символов и описание до 400 символов.' });
    }
    const item = await repository.create(res.locals.owner, { title, description });
    res.location(req.baseUrl + '/' + item.id).status(201).json(item);
  });
  router.put('/:id', async (req, res) => {
    const body = req.body ?? {};
    const changes = {};
    if (Object.hasOwn(body, 'completed')) {
      if (typeof body.completed !== 'boolean') return res.status(400).json({ error: 'Некорректный статус задачи.' });
      changes.completed = body.completed;
    }
    if (Object.hasOwn(body, 'title')) {
      const title = typeof body.title === 'string' ? body.title.trim() : '';
      if (!title || title.length > 120) return res.status(400).json({ error: 'Введите название до 120 символов.' });
      changes.title = title;
    }
    if (!Object.keys(changes).length) return res.status(400).json({ error: 'Нет полей для обновления.' });
    const item = await repository.update(res.locals.owner, req.params.id, changes);
    if (!item) return res.status(404).json({ error: 'Задача не найдена.' });
    res.json(item);
  });
  router.delete('/:id', async (req, res) => {
    const deleted = await repository.remove(res.locals.owner, req.params.id);
    if (!deleted) return res.status(404).json({ error: 'Задача не найдена.' });
    res.sendStatus(204);
  });
  return router;
}
