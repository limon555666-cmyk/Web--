import { createContext, useContext, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import type { Request } from "./request";
import { useTodos } from "./useTodos";
import type { FilterType, Todo, TodosModel } from "./useTodos";

const TodosContext = createContext<TodosModel | null>(null);
export function TodosProvider({
  request,
  owner,
  children,
}: {
  request: Request;
  owner?: string;
  children: ReactNode;
}) {
  const model = useTodos(request, owner);
  return (
    <TodosContext.Provider value={model}>{children}</TodosContext.Provider>
  );
}

function useTodosContext(): TodosModel {
  const model = useContext(TodosContext);
  if (!model) throw new Error("Требуется TodosProvider.");
  return model;
}

function TodoForm() {
  const { addTodo, loading, busy } = useTodosContext();
  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!title.trim()) return;
    try {
      await addTodo(title.trim(), description.trim());
      setTitle("");
      setDescription("");
    } catch {
      /* Сообщение отображается в разделе задач. */
    }
  }

  return (
    <form onSubmit={submit}>
      <label>
        Новая задача{" "}
        <input
          value={title}
          onChange={(event) => setTitle(event.target.value)}
          maxLength={120}
          required
        />
      </label>
      <label>
        Описание{" "}
        <textarea
          value={description}
          onChange={(event) => setDescription(event.target.value)}
          maxLength={400}
          rows={2}
        />
      </label>
      <button disabled={busy || loading || !title.trim()}>
        Добавить задачу
      </button>
    </form>
  );
}

function TodoRow({ todo }: { todo: Todo }) {
  const { busy, toggleTodo, deleteTodo } = useTodosContext();
  return (
    <li>
      <div className="actions">
        <label>
          <input
            type="checkbox"
            checked={todo.completed}
            disabled={busy}
            onChange={() => {
              void toggleTodo(todo.id).catch(() => {});
            }}
          />
          {todo.title}
        </label>
        <button
          type="button"
          disabled={busy}
          aria-label={"Удалить задачу " + todo.title}
          onClick={() => {
            void deleteTodo(todo.id).catch(() => {});
          }}
        >
          Удалить
        </button>
      </div>
      {todo.description && <p>{todo.description}</p>}
    </li>
  );
}

const options: Record<FilterType, string> = {
  all: "Все",
  active: "Активные",
  done: "Выполненные",
};
function isFilter(value: string): value is FilterType {
  return Object.hasOwn(options, value);
}

function TodoColumn({ title, todos }: { title: string; todos: Todo[] }) {
  return (
    <section className="todo-column" aria-label={title}>
      <h3>{title}</h3>
      {todos.length ? (
        <ul className="task-list">
          {todos.map((todo) => (
            <TodoRow key={todo.id} todo={todo} />
          ))}
        </ul>
      ) : (
        <p>Задач пока нет.</p>
      )}
    </section>
  );
}

export function Todos() {
  const { stats, filter, setFilter, filteredTodos, loading, error } =
    useTodosContext();
  return (
    <section>
      <h2>Список задач</h2>
      <TodoForm />
      <p className="actions">
        <label>
          Показать{" "}
          <select
            value={filter}
            onChange={(event) => {
              if (isFilter(event.target.value)) setFilter(event.target.value);
            }}
          >
            {Object.entries(options).map(([key, title]) => (
              <option key={key} value={key}>
                {title}
              </option>
            ))}
          </select>
        </label>
      </p>
      {stats && (
        <p>
          Всего: {stats.total}. Выполнено: {stats.completed}. Активно:{" "}
          {stats.active}.
        </p>
      )}
      {error && <p role="alert">{error}</p>}
      {loading ? (
        <p role="status">Загрузка задач…</p>
      ) : (
        <div className="todo-columns">
          {filter !== "done" && (
            <TodoColumn
              title={options.active}
              todos={filteredTodos.filter((todo) => !todo.completed)}
            />
          )}
          {filter !== "active" && (
            <TodoColumn
              title={options.done}
              todos={filteredTodos.filter((todo) => todo.completed)}
            />
          )}
        </div>
      )}
    </section>
  );
}
