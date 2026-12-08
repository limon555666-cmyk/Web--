import { useState } from "react";

export function Basics() {
  const [count, setCount] = useState(0);
  const [text, setText] = useState("");
  const [notes, setNotes] = useState([]);

  function addNote(event) {
    event.preventDefault();
    if (!text.trim()) return;
    const note = { id: crypto.randomUUID(), text: text.trim() };
    setNotes((current) => [...current, note]);
    setText("");
  }

  return (
    <>
      <section>
        <h2>Счётчик</h2>
        <div className="actions">
          <button
            type="button"
            aria-label="Уменьшить"
            onClick={() => setCount((value) => value - 1)}
          >
            −
          </button>
          <output aria-live="polite">{count}</output>
          <button
            type="button"
            aria-label="Увеличить"
            onClick={() => setCount((value) => value + 1)}
          >
            +
          </button>
        </div>
      </section>
      <section>
        <h2>Заметки</h2>
        <form onSubmit={addNote}>
          <label>
            Заметка{" "}
            <input
              value={text}
              onChange={(event) => setText(event.target.value)}
              maxLength={160}
              required
            />
          </label>
          <button>Добавить заметку</button>
        </form>
        <ul>
          {notes.map((note) => (
            <li key={note.id}>{note.text}</li>
          ))}
        </ul>
      </section>
    </>
  );
}
