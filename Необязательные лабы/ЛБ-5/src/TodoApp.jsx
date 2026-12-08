import { useState } from "react";
import { TodoForm } from "./TodoForm.jsx";
import { TodoList } from "./TodoList.jsx";

const filters = { all: "Все", active: "Активные", done: "Выполненные" };

export function TodoApp() {
  const [todos, setTodos] = useState([]);
  const [filter, setFilter] = useState("all");

  function add(title) {
    const todo = { id: crypto.randomUUID(), title, completed: false };
    setTodos((current) => [...current, todo]);
    return true;
  }

  function toggle(todo) {
    setTodos((current) =>
      current.map((item) =>
        item.id === todo.id ? { ...item, completed: !item.completed } : item,
      ),
    );
  }

  function remove(id) {
    setTodos((current) => current.filter((item) => item.id !== id));
  }

  const visible =
    filter === "all"
      ? todos
      : todos.filter((item) => item.completed === (filter === "done"));

  return (
    <section aria-labelledby="todos-title">
      <h2 id="todos-title">Список задач</h2>
      <TodoForm onAdd={add} busy={false} />
      <p className="actions">
        <label>
          Показать
          <select
            value={filter}
            onChange={(event) => setFilter(event.target.value)}
          >
            {Object.entries(filters).map(([key, title]) => (
              <option key={key} value={key}>
                {title}
              </option>
            ))}
          </select>
        </label>
      </p>
      <TodoList
        todos={visible}
        busy={false}
        onToggle={toggle}
        onDelete={remove}
      />
    </section>
  );
}
