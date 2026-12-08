import { Todos, TodosProvider } from "./Todos";
import { SessionForm, useSession } from "./Session";

export default function App() {
  const session = useSession();
  return (
    <main>
      <nav className="actions">
        <a href="/profile.html">Визитка</a>
        <a href="/projects.html">Мои проекты</a>
      </nav>
      <h1>Личный кабинет</h1>
      {session.signedIn ? (
        <>
          <button type="button" onClick={session.logout}>
            Выйти
          </button>
          <TodosProvider request={session.authorized}>
            <Todos />
          </TodosProvider>
        </>
      ) : (
        <SessionForm onLogin={session.login} onRegister={session.register} />
      )}
    </main>
  );
}
