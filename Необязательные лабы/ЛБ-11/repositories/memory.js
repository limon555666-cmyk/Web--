import { randomUUID } from 'node:crypto';

export function memoryRepository() {
  const tasks = new Map();
  const accounts = new Map();
  function get(owner, id) {
    const item = tasks.get(id);
    return item?.owner === owner ? item : null;
  }
  function list(owner, completed) {
    return [...tasks.values()].filter(item => item.owner === owner && (completed === undefined || item.completed === completed));
  }
  function create(owner, data) {
    const item = { id: randomUUID(), ...data, owner, completed: false };
    tasks.set(item.id, item);
    return item;
  }
  function update(owner, id, changes) {
    const item = get(owner, id);
    if (!item) return null;
    Object.assign(item, changes);
    return item;
  }
  function remove(owner, id) {
    return Boolean(get(owner, id)) && tasks.delete(id);
  }
  function stats(owner) {
    const total = list(owner).length;
    const completed = list(owner, true).length;
    return { total, completed, active: total - completed };
  }
  const users = {
    create(email, passwordHash) {
      if (accounts.has(email)) return null;
      const user = { id: randomUUID(), email, passwordHash };
      accounts.set(email, user);
      return user;
    },
    get(email) { return accounts.get(email) ?? null; },
  };
  return { list, create, update, remove, stats, users };
}
