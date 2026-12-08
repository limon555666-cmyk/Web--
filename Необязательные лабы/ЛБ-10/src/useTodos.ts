import { useEffect, useReducer, useState } from "react";
import type { Request } from "./request";

export interface Todo {
  id: string;
  title: string;
  description?: string;
  completed: boolean;
}

export interface Stats {
  total: number;
  completed: number;
  active: number;
}

export type FilterType = "all" | "active" | "done";
type Data = { todos: Todo[]; stats: Stats | null };
type State = Data & { loading: boolean; error: string | null };
type Action<T extends string, P> = { type: T; payload: P };
type TodoAction =
  { type: "loading" } | Action<"loaded", Data> | Action<"failed", string>;

const initialState: State = {
  todos: [],
  stats: null,
  loading: true,
  error: null,
};
function reducer(state: State, action: TodoAction): State {
  switch (action.type) {
    case "loading":
      return { ...state, loading: true, error: null };
    case "loaded":
      return { ...action.payload, loading: false, error: null };
    case "failed":
      return { ...state, loading: false, error: action.payload };
  }
}

export interface TodosModel extends State {
  busy: boolean;
  filter: FilterType;
  filteredTodos: Todo[];
  setFilter: (filter: FilterType) => void;
  addTodo: (title: string, description?: string) => Promise<void>;
  toggleTodo: (id: string) => Promise<void>;
  deleteTodo: (id: string) => Promise<void>;
}

const endpoint = "/api/v1/todos";
function params(filter: FilterType, owner?: string) {
  const query = new URLSearchParams();
  if (filter !== "all") query.set("completed", String(filter === "done"));
  if (owner) query.set("owner", owner);
  return query.size ? "?" + query : "";
}

export function useTodos(
  request: Request,
  owner?: string,
  initialFilter: FilterType = "all",
): TodosModel {
  const [filter, setFilter] = useState(initialFilter);
  const [state, dispatch] = useReducer(reducer, initialState);
  const [busy, setBusy] = useState(false);
  const [revision, refresh] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    const options = { signal: controller.signal };
    dispatch({ type: "loading" });
    Promise.all([
      request<Todo[]>(endpoint + params(filter, owner), options),
      request<Stats>(endpoint + "/stats" + params("all", owner), options),
    ])
      .then(([todos, stats]) => {
        if (!options.signal.aborted)
          dispatch({ type: "loaded", payload: { todos, stats } });
      })
      .catch((failure: unknown) => {
        if (!options.signal.aborted)
          dispatch({ type: "failed", payload: message(failure) });
      });
    return () => controller.abort();
  }, [request, owner, filter, revision]);

  async function change(
    method: string,
    id?: string,
    body?: Partial<Todo>,
  ): Promise<void> {
    setBusy(true);
    try {
      await request(
        endpoint +
          (id ? "/" + encodeURIComponent(id) : "") +
          params("all", owner),
        {
          method,
          body: body && JSON.stringify(body),
        },
      );
      refresh((current) => current + 1);
    } catch (failure) {
      dispatch({ type: "failed", payload: message(failure) });
      throw failure;
    } finally {
      setBusy(false);
    }
  }

  function addTodo(title: string, description?: string) {
    return change("POST", undefined, { title, description });
  }
  function toggleTodo(id: string) {
    const todo = state.todos.find((item) => item.id === id);
    return todo
      ? change("PUT", id, { completed: !todo.completed })
      : Promise.resolve();
  }
  function deleteTodo(id: string) {
    return change("DELETE", id);
  }

  return {
    ...state,
    busy,
    filter,
    filteredTodos: state.todos,
    setFilter,
    addTodo,
    toggleTodo,
    deleteTodo,
  };
}

export function message(failure: unknown) {
  return failure instanceof Error ? failure.message : "Запрос не выполнен.";
}
