import { useCallback, useRef, useState } from "react";
import type { FormEvent } from "react";
import { request, RequestError } from "./request";
import type { Request } from "./request";
import { message } from "./useTodos";

type Tokens = { access_token: string; refresh_token: string };
const storage = "portfolio-lab-session";

function load(): Tokens | null {
  try {
    const value = JSON.parse(localStorage.getItem(storage) ?? "null");
    return typeof value?.access_token === "string" &&
      typeof value?.refresh_token === "string"
      ? value
      : null;
  } catch {
    return null;
  }
}

export function useSession() {
  const [tokens, setTokens] = useState(load);
  const current = useRef(tokens);
  const refresh = useRef<{ key: string; pending: Promise<string> } | null>(
    null,
  );

  const change = useCallback((value: Tokens | null) => {
    current.current = value;
    setTokens(value);
    try {
      if (value) localStorage.setItem(storage, JSON.stringify(value));
      else localStorage.removeItem(storage);
    } catch {
      /* Сессия остаётся доступной до закрытия страницы. */
    }
  }, []);

  const authorized = useCallback<Request>(
    async <T,>(path: string, options: RequestInit = {}) => {
      const original = current.current;
      if (!original) throw new RequestError(401, "Требуется вход.");
      function withToken(token: string) {
        const headers = new Headers(options.headers);
        headers.set("Authorization", "Bearer " + token);
        return request<T>(path, { ...options, headers });
      }
      try {
        return await withToken(original.access_token);
      } catch (failure) {
        if (
          !(failure instanceof RequestError) ||
          failure.status !== 401 ||
          options.signal?.aborted
        )
          throw failure;
        if (current.current?.refresh_token !== original.refresh_token)
          throw failure;
        if (current.current.access_token !== original.access_token)
          return withToken(current.current.access_token);
        if (refresh.current?.key !== original.refresh_token) {
          const key = original.refresh_token;
          const pending = request<{ access_token: string }>("/api/refresh", {
            method: "POST",
            body: JSON.stringify({ refresh_token: key }),
          })
            .then(({ access_token }) => {
              if (current.current?.refresh_token !== key)
                throw new RequestError(401, "Сессия завершена.");
              change({ ...original, access_token });
              return access_token;
            })
            .catch((error: unknown) => {
              if (
                error instanceof RequestError &&
                error.status === 401 &&
                current.current?.refresh_token === key
              )
                change(null);
              throw error;
            })
            .finally(() => {
              if (refresh.current?.key === key) refresh.current = null;
            });
          refresh.current = { key, pending };
        }
        return withToken(await refresh.current.pending);
      }
    },
    [change],
  );

  const login = async (email: string, password: string) => {
    change(
      await request<Tokens>("/api/login", {
        method: "POST",
        body: JSON.stringify({ email, password }),
      }),
    );
  };
  const register = async (email: string, password: string) => {
    await request("/api/register", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });
    await login(email, password);
  };
  return {
    signedIn: tokens !== null,
    authorized,
    login,
    register,
    logout: () => change(null),
  };
}

export function SessionForm({
  onLogin,
  onRegister,
}: {
  onLogin: (email: string, password: string) => Promise<void>;
  onRegister: (email: string, password: string) => Promise<void>;
}) {
  const [registering, setRegistering] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [passwordVisible, setPasswordVisible] = useState(false);
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const data = new FormData(event.currentTarget);
    setPasswordVisible(false);
    setBusy(true);
    setError("");
    try {
      await (registering ? onRegister : onLogin)(
        String(data.get("email")),
        String(data.get("password")),
      );
    } catch (failure) {
      setError(message(failure));
    } finally {
      setBusy(false);
    }
  }
  return (
    <section>
      <h2>{registering ? "Регистрация" : "Вход"}</h2>
      <form onSubmit={submit}>
        <label>
          Почта{" "}
          <input
            type="email"
            name="email"
            autoComplete="email"
            maxLength={200}
            required
          />
        </label>
        <div className="password-control">
          <label>
            Пароль{" "}
            <input
              id="account-password"
              type={passwordVisible ? "text" : "password"}
              name="password"
              minLength={8}
              autoComplete={registering ? "new-password" : "current-password"}
              spellCheck={false}
              autoCapitalize="none"
              required
            />
          </label>
          <button
            type="button"
            aria-controls="account-password"
            onClick={() => setPasswordVisible((visible) => !visible)}
          >
            {passwordVisible ? "Скрыть пароль" : "Показать пароль"}
          </button>
        </div>
        <div className="actions">
          <button disabled={busy}>
            {registering ? "Создать аккаунт" : "Войти"}
          </button>
          <button
            type="button"
            disabled={busy}
            onClick={() => {
              setRegistering(!registering);
              setPasswordVisible(false);
              setError("");
            }}
          >
            {registering ? "Уже есть аккаунт" : "Создать аккаунт"}
          </button>
        </div>
      </form>
      {error && <p role="alert">{error}</p>}
    </section>
  );
}
