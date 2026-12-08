import { TodoApp } from "./TodoApp.jsx";
import { Exercises } from "./Exercises.jsx";

export default function App() {
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>React — формы и эффекты</h1>
      <Exercises />
      <TodoApp />
    </main>
  );
}
