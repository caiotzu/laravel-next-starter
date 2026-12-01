/**
 * Mensagens do login social para as TELAS (login e aba "Login social" do perfil).
 *
 * Fica separado de `./social` de propósito: este módulo é importado por componentes de navegador e
 * por isso NÃO pode importar nada de `node:*` (o bundler incluiria um polyfill com `eval`, que a CSP
 * bloqueia). O BFF passa apenas códigos fixos na URL; o texto exibido nasce aqui, nunca vem de fora.
 */

/** Códigos de erro que o BFF passa à tela de login (`?erro=`). Nunca texto vindo de fora. */
export type CodigoErroSocial = "negado" | "expirado" | "cancelado" | "limite" | "indisponivel";

const MENSAGENS: Record<CodigoErroSocial, string> = {
  negado: "Não foi possível entrar com esta conta. Verifique se ela está autorizada a acessar a plataforma.",
  expirado: "A tentativa de login expirou ou é inválida. Tente novamente.",
  cancelado: "O login foi cancelado.",
  limite: "Muitas tentativas de login. Tente novamente em alguns minutos.",
  indisponivel: "O login social está indisponível no momento. Tente novamente em instantes.",
};

export const PREFIXO_ERRO = "social_";

/** Mensagem da tela de login para o parâmetro `?erro=`; `null` se não for um erro social conhecido. */
export function mensagemErroSocial(valor: string | null): string | null {
  if (!valor || !valor.startsWith(PREFIXO_ERRO)) return null;

  const codigo = valor.slice(PREFIXO_ERRO.length) as CodigoErroSocial;

  return Object.hasOwn(MENSAGENS, codigo) ? MENSAGENS[codigo] : null;
}

/** Resultado do vínculo que o BFF passa à aba (`?vinculo=`). Nunca texto vindo de fora. */
export type ResultadoVinculo = "ok" | "cancelado" | "invalido" | "limite" | "indisponivel";

const MENSAGENS_VINCULO: Record<Exclude<ResultadoVinculo, "ok">, string> = {
  cancelado: "A vinculação foi cancelada.",
  invalido:
    "Não foi possível vincular a conta. Ela pode já estar vinculada a outro usuário, ter o e-mail não verificado ou a tentativa pode ter expirado. Tente novamente.",
  limite: "Muitas tentativas. Tente novamente em alguns minutos.",
  indisponivel: "O login social está indisponível no momento. Tente novamente em instantes.",
};

/** Interpreta `?vinculo=`; `null` se não for um resultado conhecido. */
export function interpretarResultadoVinculo(
  valor: string | null
): { tipo: "sucesso" | "erro"; mensagem: string } | null {
  if (valor === "ok") return { tipo: "sucesso", mensagem: "Conta vinculada com sucesso!" };

  if (valor && Object.hasOwn(MENSAGENS_VINCULO, valor)) {
    return { tipo: "erro", mensagem: MENSAGENS_VINCULO[valor as Exclude<ResultadoVinculo, "ok">] };
  }

  return null;
}
