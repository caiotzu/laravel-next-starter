import { NextResponse } from "next/server";

import { clsx, type ClassValue } from "clsx"
import { twMerge } from "tailwind-merge"


export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}

export function formatDate(date?: string | null, includeTime: boolean = true): string {
  if (!date) return "---";

  const d = new Date(date);

  if (isNaN(d.getTime())) return "---";

  const dataFormatada = d.toLocaleDateString("pt-BR");

  if (!includeTime) return dataFormatada;

  return `${dataFormatada} • ${d.toLocaleTimeString(
    "pt-BR",
    {
      hour: "2-digit",
      minute: "2-digit",
    }
  )}`;
}

/**
 * Formata uma duração em segundos como "2d 4h", "5h 30min" ou "12min" —
 * usado pelas métricas de tempo de atendimento do Dashboard (tempo médio
 * de resolução, tempo até primeira resposta). Centralizado aqui para não
 * ficar reimplementado dentro dos componentes que exibem essas métricas.
 */
export function formatDuration(seconds?: number | null): string {
  if (seconds === null || seconds === undefined || isNaN(seconds)) return "---";
  if (seconds < 60) return "< 1min";

  const dias = Math.floor(seconds / 86400);
  const horas = Math.floor((seconds % 86400) / 3600);
  const minutos = Math.floor((seconds % 3600) / 60);

  if (dias > 0) return `${dias}d ${horas}h`;
  if (horas > 0) return `${horas}h ${minutos}min`;
  return `${minutos}min`;
}

export function maskCNPJ(value: string | null | undefined = "") {
  const cleaned = String(value ?? "")
    .replace(/\D/g, "") // apenas números
    .slice(0, 14);

  const part1 = cleaned.slice(0, 2);
  const part2 = cleaned.slice(2, 5);
  const part3 = cleaned.slice(5, 8);
  const part4 = cleaned.slice(8, 12);
  const part5 = cleaned.slice(12, 14);

  let result = part1;

  if (part2) result += `.${part2}`;
  if (part3) result += `.${part3}`;
  if (part4) result += `/${part4}`;
  if (part5) result += `-${part5}`;

  return result;
}

export function maskCNPJAlfanumerico(value: string) {
  const cleaned = value
    .replace(/[^a-zA-Z0-9]/g, "") // permite letras e números
    .toUpperCase()
    .slice(0, 14);

  const part1 = cleaned.slice(0, 2);
  const part2 = cleaned.slice(2, 5);
  const part3 = cleaned.slice(5, 8);
  const part4 = cleaned.slice(8, 12);
  const part5 = cleaned.slice(12, 14);

  let result = part1;

  if (part2) result += `.${part2}`;
  if (part3) result += `.${part3}`;
  if (part4) result += `/${part4}`;
  if (part5) result += `-${part5}`;

  return result;
}

export function onlyDigits(value: string | null | undefined = "") {
  return String(value ?? "").replace(/\D/g, "")
}

export function onlyAlphaNumeric(value: string | null | undefined = "") {
  return String(value ?? "").replace(/[^a-zA-Z0-9]/g, "");
}

export function maskCEP(value: string | null | undefined = "") {
  const cleaned = onlyDigits(value).slice(0, 8)

  const part1 = cleaned.slice(0, 5)
  const part2 = cleaned.slice(5, 8)

  let result = part1

  if (part2) result += `-${part2}`

  return result
}

export function maskPhone(value: string | null | undefined = "") {
  const cleaned = onlyDigits(value).slice(0, 11)

  if (cleaned.length <= 10) {
    const ddd = cleaned.slice(0, 2)
    const part1 = cleaned.slice(2, 6)
    const part2 = cleaned.slice(6, 10)

    let result = ddd ? `(${ddd}` : ""
    if (ddd.length === 2) result += ") "
    if (part1) result += part1
    if (part2) result += `-${part2}`

    return result
  }

  const ddd = cleaned.slice(0, 2)
  const part1 = cleaned.slice(2, 7)
  const part2 = cleaned.slice(7, 11)

  let result = ddd ? `(${ddd}` : ""
  if (ddd.length === 2) result += ") "
  if (part1) result += part1
  if (part2) result += `-${part2}`

  return result
}

export function removeEmptyValues<T extends Record<string, unknown>>(obj: T) {
  return Object.fromEntries(
    Object.entries(obj).filter(([, value]) => {
      return value !== undefined &&
             value !== null &&
             value !== "";
    })
  );
}

/**
 * Verifica a origem da chamada, garantindo apenas que o próprio frontend faça chamadas para
 * ele mesmo (proteção CSRF das rotas do BFF, que usam cookie de sessão).
 *
 * Regras:
 *  - Com header Origin: precisa ser exatamente a origem de FRONTEND_URL.
 *  - Sem Origin: só aceita se o navegador declarar Sec-Fetch-Site: same-origin (a ausência
 *    dos dois headers nunca libera a requisição: nada de "fail-open").
 *
 * Observação: chamadas manuais (curl/Postman) precisam enviar `Origin: <FRONTEND_URL>`.
 */
export function validarOrigem(req: Request): NextResponse | null {
  const origin = req.headers.get("origin");

  let origemPermitida: string | null = null;

  try {
    origemPermitida = process.env.FRONTEND_URL ? new URL(process.env.FRONTEND_URL).origin : null;
  } catch {
    origemPermitida = null;
  }

  const permitido = origin
    ? origemPermitida !== null && origin === origemPermitida
    : req.headers.get("sec-fetch-site") === "same-origin";

  if (!permitido) {
    return NextResponse.json(
      { errors: { business: ["Origem não permitida."] } },
      { status: 403 }
    );
  }

  return null;
}
