import { useEffect, useState } from "react";
import { TodoForm } from "./TodoForm.jsx";
import { TodoList } from "./TodoList.jsx";

const endpoint = "/api/v1/todos";
const filters = { all: "Все", active: "Активные", done: "Выполненные" };

function urlFor(filter, mode) {
  const parameters = new URLSearchParams();
  if (filter !== "all") parameters.set("completed", String(filter === "done"));
  if (mode === "mongo") parameters.set("owner", "test-user");
  return parameters.size ? "?" + parameters : "";
}

async function request(path, options = {}) {
  const response = await fetch(path, {
    ...options,
    headers: options.body ? { "Content-Type": "application/json" } : undefined,
  });
  if (response.status === 204) return null;
  const payload = await response.json();
  if (!response.ok) throw new Error(payload.error || "Запрос не выполнен.");
  return payload;
}

export function TodoApp({ mode }) {
  const [items, setItems] = useState([]);
  const [filter, setFilter] = useState("all");
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [revision, setRevision] = useState(0);
  const remote = mode !== "local";

  useEffect(() => {
    if (!remote) return;
    const controller = new AbortController();
    const options = { signal: controller.signal };
    setLoading(true);
    setError("");
    Promise.all([
      request(endpoint + urlFor(filter, mode), options),
      mode === "mongo"
        ? request(endpoint + "/stats" + urlFor("all", mode), options)
        : null,
    ])
      .then(([todos, totals]) => {
        if (options.signal.aborted) return;
        setItems(todos);
        setStats(totals);
      })
      .catch((failure) => {
        if (!options.signal.aborted) setError(failure.message);
      })
      .finally(() => {
        if (!options.signal.aborted) setLoading(false);
      });
    return () => controller.abort();
  }, [filter, mode, remote, revision]);

  async function change(method, id, body) {
    setBusy(true);
    setError("");
    try {
      await request(
        endpoint +
          (id ? "/" + encodeURIComponent(id) : "") +
          urlFor("all", mode),
        {
          method,
          body: body && JSON.stringify(body),
        },
      );
      setRevision((value) => value + 1);
      return true;
    } catch (failure) {
      setError(failure.message);
      return false;
    } finally {
      setBusy(false);
    }
  }

  async function add(title) {
    if (remote) return change("POST", null, { title });
    setItems((current) => [
      ...current,
      { id: crypto.randomUUID(), title, completed: false },
    ]);
    return true;
  }

  function toggle(todo) {
    if (remote) return change("PUT", todo.id, { completed: !todo.completed });
    setItems((current) =>
      current.map((item) =>
        item.id === todo.id ? { ...item, completed: !item.completed } : item,
      ),
    );
  }

  function remove(id) {
    if (remote) return change("DELETE", id);
    setItems((current) => current.filter((item) => item.id !== id));
  }

  const visible =
    remote || filter === "all"
      ? items
      : items.filter((item) => item.completed === (filter === "done"));
  return (
    <section aria-labelledby="todos-title">
      <h2 id="todos-title">Список задач</h2>
      <TodoForm onAdd={add} busy={busy || loading} />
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
        <TodoList
          todos={visible}
          busy={busy}
          onToggle={toggle}
          onDelete={remove}
        />
      )}
    </section>
  );
}
