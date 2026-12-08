import { TodoApp } from "./TodoApp.jsx";
import { Basics } from "./Basics.jsx";

export default function App() {
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>React — основы</h1>
      <Basics />
      <TodoApp />
    </main>
  );
}
