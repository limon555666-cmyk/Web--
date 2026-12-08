const apiBase = (import.meta.env.VITE_API_BASE ?? "").replace(/\/$/, "");

export class RequestError extends Error {
  constructor(
    readonly status: number,
    message: string,
  ) {
    super(message);
  }
}

export type Request = <T>(path: string, options?: RequestInit) => Promise<T>;

export const request: Request = async <T>(
  path: string,
  options: RequestInit = {},
) => {
  const headers = new Headers(options.headers);
  if (options.body) headers.set("Content-Type", "application/json");
  const response = await fetch(apiBase + path, { ...options, headers });
  if (response.status === 204) return undefined as T;
  const payload = await response.json().catch(() => null);
  if (!response.ok)
    throw new RequestError(
      response.status,
      payload?.error ?? "Запрос не выполнен.",
    );
  if (payload === null)
    throw new RequestError(response.status, "Ответ сервера не содержит JSON.");
  return payload as T;
};
