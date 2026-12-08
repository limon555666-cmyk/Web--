import { spawn } from "node:child_process";
import { readFile } from "node:fs/promises";
import path from "node:path";
import { setTimeout as delay } from "node:timers/promises";
import { fileURLToPath } from "node:url";

const project = path.dirname(fileURLToPath(import.meta.url));

export async function ensureServer(port = 5000) {
  const [major, minor] = process.versions.node.split(".").map(Number);
  if (major < 22 || (major === 22 && minor < 12)) {
    throw new Error("Для запуска нужен Node.js 22.12 или новее.");
  }

  const files = ["/index.html", "/profile.html"];
  const expectedPages = await Promise.all(
    files.map((name) => readFile(path.join(project, "dist", name.slice(1)), "utf8")),
  ).catch(() => {
    throw new Error("Сборка отсутствует. Выполни pnpm run build в папке ЛБ-11.");
  });
  const origin = "http://127.0.0.1:" + port;

  async function checkServer() {
    const options = { signal: AbortSignal.timeout(1500) };
    let response;
    try {
      response = await fetch(origin + "/api/health", options);
    } catch (error) {
      if (error.cause?.code === "ECONNREFUSED") return false;
      throw new Error(`Локальный сервер на порту ${port} не ответил.`);
    }

    const health = await response.json().catch(() => null);
    if (response.ok && health?.status === "ok") {
      const actualPages = await Promise.all(
        files.map(async (name) => {
          const page = await fetch(origin + name, options);
          return page.ok ? await page.text() : null;
        }),
      );
      if (actualPages.every((page, index) => page === expectedPages[index])) return true;
    }
    throw new Error(`Порт ${port} уже занят другим приложением.`);
  }

  if (await checkServer()) return null;

  const child = spawn(
    process.execPath,
    ["--env-file-if-exists=.env", "server.js"],
    {
      cwd: project,
      env: { ...process.env, HOST: "127.0.0.1", PORT: String(port), NODE_ENV: "development" },
      detached: true,
      windowsHide: true,
      stdio: "ignore",
    },
  );
  let spawnError;
  child.once("error", (error) => { spawnError = error; });
  child.unref();

  try {
    for (let attempt = 0; attempt < 50; attempt++) {
      await delay(250);
      if (await checkServer()) return child;
      if (spawnError || child.exitCode !== null) break;
    }
    throw new Error("Сервер визитки не запустился. Проверь зависимости в папке ЛБ-11.");
  } catch (error) {
    if (child.exitCode === null && !spawnError) child.kill();
    throw error;
  }
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    await ensureServer();
  } catch (error) {
    console.error(error.message);
    process.exitCode = 1;
  }
}
