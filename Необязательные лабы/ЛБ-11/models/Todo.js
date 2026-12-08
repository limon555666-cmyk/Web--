import mongoose from 'mongoose';

const schema = new mongoose.Schema({
  title: { type: String, required: true, trim: true, maxlength: 120 },
  description: { type: String, default: '', maxlength: 400 },
  completed: { type: Boolean, default: false },
  owner: { type: String, required: true, index: true },
}, { timestamps: true });

export const Todo = mongoose.models.Todo || mongoose.model('Todo', schema);
