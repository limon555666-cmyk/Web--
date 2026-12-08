import { TodoApp } from "./TodoApp.jsx";

export default function App() {
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>MongoDB</h1>

      <TodoApp mode="mongo" />
    </main>
  );
}
