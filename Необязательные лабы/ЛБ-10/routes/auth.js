import { Router } from 'express';
import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';

export async function mongoUsers() {
  const { User } = await import('../models/User.js');
  await User.init();
  return {
    async create(email, passwordHash) {
      try { return await User.create({ email, passwordHash }); }
      catch (error) { if (error.code === 11000) return null; throw error; }
    },
    get(email) { return User.findOne({ email }); },
  };
}

export function auth(users, keys) {
  const router = Router();
  const issuer = 'portfolio-lab';
  const dummyHash = bcrypt.hashSync('optional-invalid-user-password', 12);
  function sign(id, kind) {
    return jwt.sign({ kind }, keys[kind], {
      algorithm: 'HS256', issuer, subject: id, expiresIn: kind === 'access' ? '15m' : '7d',
    });
  }
  function verify(token, kind) {
    try {
      const claims = jwt.verify(token, keys[kind], { algorithms: ['HS256'], issuer });
      return claims.kind === kind && typeof claims.sub === 'string' ? claims.sub : null;
    } catch { return null; }
  }
  function credentials(req) {
    const email = typeof req.body?.email === 'string' ? req.body.email.trim().toLowerCase() : '';
    const password = typeof req.body?.password === 'string' ? req.body.password : '';
    return { email, password };
  }
  router.post('/register', async (req, res) => {
    const { email, password } = credentials(req);
    if (email.length > 200 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ||
      password.length < 8 || Buffer.byteLength(password) > 72) {
      return res.status(400).json({ error: 'Укажите почту и пароль длиной от 8 символов и до 72 байт.' });
    }
    const user = await users.create(email, await bcrypt.hash(password, 12));
    if (!user) return res.status(409).json({ error: 'Такая почта уже зарегистрирована.' });
    res.status(201).json({ id: user.id });
  });
  router.post('/login', async (req, res) => {
    const { email, password } = credentials(req);
    const user = await users.get(email);
    if (Buffer.byteLength(password) > 72 || !await bcrypt.compare(password, user?.passwordHash ?? dummyHash) || !user) {
      return res.status(401).json({ error: 'Неверная почта или пароль.' });
    }
    res.set('Cache-Control', 'no-store').json({ access_token: sign(user.id, 'access'), refresh_token: sign(user.id, 'refresh') });
  });
  router.post('/refresh', (req, res) => {
    const id = verify(req.body?.refresh_token, 'refresh');
    if (!id) return res.status(401).json({ error: 'Сессия истекла. Войдите снова.' });
    res.set('Cache-Control', 'no-store').json({ access_token: sign(id, 'access') });
  });
  function authenticate(req, res, next) {
    const token = req.get('Authorization')?.match(/^Bearer (\S+)$/i)?.[1];
    const id = verify(token, 'access');
    if (!id) return res.status(401).json({ error: 'Требуется вход.' });
    req.userId = id;
    next();
  }
  return { router, authenticate };
}
