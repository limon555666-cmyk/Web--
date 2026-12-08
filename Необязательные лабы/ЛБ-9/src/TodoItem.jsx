export function TodoItem({ todo, busy, onToggle, onDelete }) {
  return (
    <li className="actions">
      <label>
        <input
          type="checkbox"
          checked={todo.completed}
          disabled={busy}
          onChange={() => onToggle(todo)}
        />
        {todo.title}
      </label>
      <button
        type="button"
        disabled={busy}
        onClick={() => onDelete(todo.id)}
        aria-label={"Удалить задачу " + todo.title}
      >
        Удалить
      </button>
    </li>
  );
}
