/**
 * Código de navegador não pode (nem indiretamente) importar módulos de servidor.
 *
 * Um `import "node:crypto"` alcançável por um componente `"use client"` faz o bundler incluir um
 * polyfill no JavaScript do navegador, e esse polyfill usa `eval`, que a CSP do projeto bloqueia
 * (o sintoma é uma violação `script-src` em todas as telas que carregam o componente). O `tsc` e o
 * lint não enxergam isso; por isso a conferência é feita aqui, seguindo os imports.
 */
import { existsSync, readdirSync, readFileSync, statSync } from "node:fs";
import { dirname, join, relative, resolve } from "node:path";

import { describe, expect, it } from "vitest";

const RAIZ = resolve(__dirname, "../..");
const PASTAS = ["app", "components", "features", "domains", "hooks", "lib"];
const EXTENSOES = [".ts", ".tsx"];

/** Módulos que só existem no servidor (Node) ou que o projeto reserva ao servidor. */
const PROIBIDOS_NO_NAVEGADOR = [
  /^node:/,
  /^(fs|path|os|crypto|child_process|net|tls|http|https|zlib|stream|dns|cluster|worker_threads)$/,
  /^next\/headers$/,
  /^server-only$/,
  /^ioredis$/,
];

const MODULOS_DE_SERVIDOR = [
  "lib/social/social.ts",
  "lib/social/handlers.ts",
  "lib/session/sessao.ts",
  "lib/session/store.ts",
];

function listar(pasta: string): string[] {
  return readdirSync(pasta).flatMap((nome) => {
    const caminho = join(pasta, nome);

    if (nome === "node_modules" || nome === ".next") return [];

    return statSync(caminho).isDirectory()
      ? listar(caminho)
      : EXTENSOES.some((e) => caminho.endsWith(e)) ? [caminho] : [];
  });
}

/** Imports de VALOR (`import type` some do bundle e não conta). */
function importsDeValor(arquivo: string): string[] {
  const fonte = readFileSync(arquivo, "utf-8");
  const especificadores: string[] = [];
  const regex = /(?:^|\n)\s*(import|export)\s+(type\s+)?([^;'"]*?\sfrom\s+)?["']([^"']+)["']|import\(\s*["']([^"']+)["']\s*\)/g;

  for (const m of fonte.matchAll(regex)) {
    if (m[2]) continue; // import type / export type
    especificadores.push(m[4] ?? m[5]);
  }

  return especificadores;
}

function resolver(especificador: string, origem: string): string | null {
  const base = especificador.startsWith("@/")
    ? join(RAIZ, especificador.slice(2))
    : especificador.startsWith(".") ? resolve(dirname(origem), especificador) : null;

  if (!base) return null;

  const candidatos = [base, ...EXTENSOES.map((e) => base + e), ...EXTENSOES.map((e) => join(base, "index" + e))];

  return candidatos.find((c) => existsSync(c) && statSync(c).isFile()) ?? null;
}

function ehClient(arquivo: string): boolean {
  const inicio = readFileSync(arquivo, "utf-8").slice(0, 300);

  return /^\s*(\/\*[\s\S]*?\*\/\s*|\/\/[^\n]*\n\s*)*["']use client["']/.test(inicio);
}

/** Percorre os imports de valor a partir de um componente de navegador e devolve as violações. */
function violacoes(entrada: string): string[] {
  const achados: string[] = [];
  const visitados = new Set<string>();
  const fila: { arquivo: string; caminho: string[] }[] = [{ arquivo: entrada, caminho: [relative(RAIZ, entrada)] }];

  while (fila.length > 0) {
    const { arquivo, caminho } = fila.shift()!;

    if (visitados.has(arquivo)) continue;
    visitados.add(arquivo);

    for (const esp of importsDeValor(arquivo)) {
      if (PROIBIDOS_NO_NAVEGADOR.some((r) => r.test(esp))) {
        achados.push(`${caminho.join(" -> ")} -> ${esp}`);
        continue;
      }

      const destino = resolver(esp, arquivo);

      if (!destino) continue;

      if (MODULOS_DE_SERVIDOR.includes(relative(RAIZ, destino))) {
        achados.push(`${caminho.join(" -> ")} -> ${relative(RAIZ, destino)}`);
        continue;
      }

      // Rotas de API e quem tem o próprio "use server" nunca fazem parte do bundle de navegador.
      fila.push({ arquivo: destino, caminho: [...caminho, relative(RAIZ, destino)] });
    }
  }

  return achados;
}

describe("código de navegador não importa módulos de servidor", () => {
  const componentes = PASTAS.flatMap((p) => listar(join(RAIZ, p)))
    .filter((a) => !a.includes(`${join("app", "api")}`) && ehClient(a));

  it("encontra os componentes de navegador do projeto (a varredura está funcionando)", () => {
    expect(componentes.length).toBeGreaterThan(50);
  });

  it("nenhum componente 'use client' alcança node:*, next/headers ou os módulos de servidor", () => {
    const todas = componentes.flatMap(violacoes);

    expect(todas).toEqual([]);
  });

  it("as telas de login e as abas do perfil usam só o módulo seguro (lib/social/mensagens)", () => {
    for (const arquivo of [
      "app/admin/page.tsx",
      "app/(private)/page.tsx",
      "features/admin/perfil/components/PerfilTabs.tsx",
      "features/private/perfil/components/PerfilTabs.tsx",
    ]) {
      const fonte = readFileSync(join(RAIZ, arquivo), "utf-8");

      expect(fonte, arquivo).toContain("@/lib/social/mensagens");
      expect(fonte, arquivo).not.toContain("@/lib/social/social");
    }
  });

  it("o módulo de mensagens não importa nada de node:*", () => {
    expect(readFileSync(join(RAIZ, "lib/social/mensagens.ts"), "utf-8")).not.toMatch(/from\s+["']node:/);
  });
});
