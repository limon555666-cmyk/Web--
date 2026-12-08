import { TodoApp } from "./TodoApp.jsx";
import { Feedback } from "./Feedback.jsx";

export default function App() {
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>Node.js и Express</h1>
      <Feedback />
      <TodoApp />
    </main>
  );
}
