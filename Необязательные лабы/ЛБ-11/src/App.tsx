import { Todos, TodosProvider } from "./Todos";
import { SessionForm, useSession } from "./Session";

export default function App() {
  const session = useSession();
  const htmlLab = window.location.pathname === "/lab/account.html";
  return (
    <main>
      <nav className="actions" aria-label="Навигация">
        <a href={htmlLab ? "/lab/index.html" : "/profile.html"}>Визитка</a>
        <a href={htmlLab ? "/lab/projects.html" : "/projects.html"}>Мои проекты</a>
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
