import { TodoApp } from "./TodoApp.jsx";

export default function App() {
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>REST API</h1>

      <TodoApp mode="rest" />
    </main>
  );
}
