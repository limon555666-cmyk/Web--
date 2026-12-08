import { useState } from "react";

export function TodoForm({ onAdd, busy }) {
  const [title, setTitle] = useState("");

  async function submit(event) {
    event.preventDefault();
    const text = title.trim();
    if (text && (await onAdd(text))) setTitle("");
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
      <button disabled={busy || !title.trim()}>Добавить задачу</button>
    </form>
  );
}
