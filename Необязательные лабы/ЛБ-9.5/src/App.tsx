import { request } from "./request";
import { Todos, TodosProvider } from "./Todos";

export default function App() {
  return (
    <main>
      <nav className="actions">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>Типизированный список задач</h1>
      <TodosProvider request={request} owner="test-user">
        <Todos />
      </TodosProvider>
    </main>
  );
}
