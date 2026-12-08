import { TodoItem } from "./TodoItem.jsx";

export function TodoList({ todos, busy, onToggle, onDelete }) {
  if (!todos.length) return <p>Задач пока нет.</p>;
  return (
    <ul className="task-list">
      {todos.map((todo) => (
        <TodoItem
          key={todo.id}
          todo={todo}
          busy={busy}
          onToggle={onToggle}
          onDelete={onDelete}
        />
      ))}
    </ul>
  );
}
