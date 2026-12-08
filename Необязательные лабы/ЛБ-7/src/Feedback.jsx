import { useState } from "react";

export function Feedback() {
  const [busy, setBusy] = useState(false);
  const [status, setStatus] = useState("");

  async function submit(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = Object.fromEntries(new FormData(form));
    setBusy(true);
    try {
      const response = await fetch("/api/feedback", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data),
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.error);
      setStatus("Сообщение сохранено.");
      form.reset();
    } catch (error) {
      setStatus(error.message || "Сообщение не удалось сохранить.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <section>
      <h2>Обратная связь</h2>
      <form onSubmit={submit}>
        <label>
          Имя <input name="name" required maxLength={100} />
        </label>
        <label>
          Почта <input type="email" name="email" required maxLength={200} />
        </label>
        <label>
          Сообщение{" "}
          <textarea name="message" rows={4} required maxLength={2000} />
        </label>
        <button disabled={busy}>Сохранить сообщение</button>
      </form>
      <p role="status">{status}</p>
      <a href="/feedback">Отзывы</a>
    </section>
  );
}
