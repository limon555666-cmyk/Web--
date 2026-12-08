import { useEffect, useState } from "react";

const historyKey = "lab6-image-search";

function Registration() {
  const [form, setForm] = useState({ name: "", email: "", password: "" });
  const [notice, setNotice] = useState("");
  const [checked, setChecked] = useState(false);
  const errors = {
    name: form.name.trim().length < 2 ? "Введите минимум два символа." : "",
    email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)
      ? ""
      : "Проверьте адрес почты.",
    password: form.password.length < 6 ? "Введите минимум шесть символов." : "",
  };
  function submit(event) {
    event.preventDefault();
    setChecked(true);
    if (Object.values(errors).some(Boolean)) return;
    setNotice("Поля заполнены корректно.");
    setForm({ name: "", email: "", password: "" });
    setChecked(false);
  }
  return (
    <section>
      <h2>Учебная форма регистрации</h2>
      <form noValidate onSubmit={submit}>
        {Object.entries({
          name: ["Имя", "text"],
          email: ["Почта", "email"],
          password: ["Пароль", "password"],
        }).map(([key, [title, type]]) => (
          <div key={key}>
            <label>
              {title}
              <input
                type={type}
                required
                value={form[key]}
                onChange={(event) => {
                  setNotice("");
                  setForm({ ...form, [key]: event.target.value });
                }}
                aria-invalid={checked && Boolean(errors[key])}
                aria-describedby={
                  checked && errors[key] ? key + "-error" : undefined
                }
              />
            </label>
            {checked && errors[key] && (
              <span id={key + "-error"} role="alert">
                {errors[key]}
              </span>
            )}
          </div>
        ))}
        <button>Проверить поля</button>
      </form>
      <p role="status">{notice}</p>
    </section>
  );
}

function Posts() {
  const [result, setResult] = useState({ loading: true, posts: [], error: "" });
  useEffect(() => {
    const controller = new AbortController();
    fetch("https://jsonplaceholder.typicode.com/posts?_limit=5", {
      signal: controller.signal,
    })
      .then((response) => {
        if (!response.ok) throw new Error();
        return response.json();
      })
      .then((posts) => setResult({ loading: false, posts, error: "" }))
      .catch(() => {
        if (!controller.signal.aborted)
          setResult({
            loading: false,
            posts: [],
            error: "API публикаций недоступен.",
          });
      });
    return () => controller.abort();
  }, []);
  return (
    <section>
      <h2>Публикации из JSONPlaceholder</h2>
      {result.loading && <p role="status">Загрузка…</p>}
      {result.error && <p role="alert">{result.error}</p>}
      {result.posts.length > 0 && (
        <ul>
          {result.posts.map((post) => (
            <li key={post.id}>{post.title}</li>
          ))}
        </ul>
      )}
    </section>
  );
}

function readHistory() {
  try {
    const value = JSON.parse(localStorage.getItem(historyKey) || "[]");
    return Array.isArray(value)
      ? value.filter((item) => typeof item === "string").slice(0, 5)
      : [];
  } catch {
    return [];
  }
}

const imageKey = import.meta.env.VITE_UNSPLASH_ACCESS_KEY;

async function searchImages(query, signal) {
  const url = imageKey
    ? "https://api.unsplash.com/search/photos?" +
      new URLSearchParams({ query, client_id: imageKey, per_page: "12" })
    : "/image-catalog.json";
  const response = await fetch(url, { signal });
  if (!response.ok) throw new Error("Поиск сейчас недоступен.");
  const data = await response.json();
  if (!imageKey) {
    const words = query.toLowerCase().split(/\s+/);
    return data.filter((item) =>
      words.every((word) => item.tags.includes(word)),
    );
  }
  return data.results.map((item) => ({
    id: item.id,
    image: item.urls.small,
    alt: item.alt_description || "Найденное изображение",
    author: item.user.name,
    source: item.links.html,
  }));
}

function ImageSearch() {
  const [input, setInput] = useState({ value: "", immediate: false });
  const [history, setHistory] = useState(readHistory);
  const [state, setState] = useState({
    loading: false,
    images: [],
    error: "",
    searched: false,
  });

  useEffect(() => {
    const query = input.value.trim();
    if (!query) {
      setState({ loading: false, images: [], error: "", searched: false });
      return;
    }
    const controller = new AbortController();
    const timer = setTimeout(
      async () => {
        setHistory((previous) =>
          [query, ...previous.filter((item) => item !== query)].slice(0, 5),
        );
        setState({ loading: true, images: [], error: "", searched: false });
        try {
          const images = await searchImages(query, controller.signal);
          if (!controller.signal.aborted)
            setState({ loading: false, images, error: "", searched: true });
        } catch (error) {
          if (!controller.signal.aborted)
            setState({
              loading: false,
              images: [],
              error: error.message,
              searched: true,
            });
        }
      },
      input.immediate ? 0 : 500,
    );
    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [input]);

  useEffect(() => {
    try {
      localStorage.setItem(historyKey, JSON.stringify(history));
    } catch {
      /* Хранилище недоступно. */
    }
  }, [history]);

  return (
    <section>
      <h2>Поиск изображений</h2>
      {!imageKey && (
        <p>
          Локальный каталог. Примеры запросов — «визитка», «проекты», «форма».
        </p>
      )}
      <label>
        Поисковый запрос{" "}
        <input
          value={input.value}
          onChange={(event) =>
            setInput({ value: event.target.value, immediate: false })
          }
          type="search"
          maxLength={100}
        />
      </label>
      {history.length > 0 && (
        <ul className="actions">
          {history.map((item) => (
            <li key={item}>
              <button
                type="button"
                onClick={() => setInput({ value: item, immediate: true })}
              >
                {item}
              </button>
            </li>
          ))}
        </ul>
      )}
      {state.loading && <p role="status">Поиск…</p>}
      {state.error && <p role="alert">{state.error}</p>}
      {state.searched && !state.error && !state.images.length && (
        <p>Совпадений нет.</p>
      )}
      <div className="projects">
        {state.images.map((item) => (
          <figure key={item.id}>
            <img src={item.image} alt={item.alt} loading="lazy" />
            {item.source && (
              <figcaption>
                <a href={item.source}>{item.author} на Unsplash</a>
              </figcaption>
            )}
          </figure>
        ))}
      </div>
    </section>
  );
}

export function Exercises() {
  return (
    <>
      <Registration />
      <Posts />
      <ImageSearch />
    </>
  );
}
