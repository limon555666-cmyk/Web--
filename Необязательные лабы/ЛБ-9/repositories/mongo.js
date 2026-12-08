import mongoose from 'mongoose';
import { Todo } from '../models/Todo.js';

const view = (doc) => ({ id: String(doc._id), title: doc.title, description: doc.description, completed: doc.completed, owner: doc.owner });

export async function mongoRepository(uri) {
  await mongoose.connect(uri, { serverSelectionTimeoutMS: 8000 });
  const query = (owner, id) => ({ _id: id, owner });
  async function list(owner, completed) {
    const filter = completed === undefined ? { owner } : { owner, completed };
    return (await Todo.find(filter).sort({ createdAt: 1, _id: 1 }).lean()).map(view);
  }
  async function create(owner, data) {
    return view(await Todo.create({ ...data, owner }));
  }
  async function update(owner, id, changes) {
    if (!mongoose.isObjectIdOrHexString(id)) return null;
    const todo = await Todo.findOneAndUpdate(query(owner, id), { $set: changes }, { new: true, runValidators: true }).lean();
    return todo ? view(todo) : null;
  }
  async function remove(owner, id) {
    if (!mongoose.isObjectIdOrHexString(id)) return false;
    return (await Todo.deleteOne(query(owner, id))).deletedCount === 1;
  }
  async function stats(owner) {
    const [row] = await Todo.aggregate([
      { $match: { owner } },
      { $group: { _id: null, total: { $sum: 1 }, completed: { $sum: { $cond: ['$completed', 1, 0] } } } },
      { $project: { _id: 0, total: 1, completed: 1, active: { $subtract: ['$total', '$completed'] } } },
    ]);
    return row ?? { total: 0, completed: 0, active: 0 };
  }
  return { list, create, update, remove, stats };
}
