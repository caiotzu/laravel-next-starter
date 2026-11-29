import { render } from "@testing-library/react";
import { describe, expect, it } from "vitest";

import { IconeProvedorSocial } from "@/components/forms/provedor-social-icone";

describe("IconeProvedorSocial", () => {
  it.each(["google", "microsoft", "github"])("tem um ícone de marca para %s", (chave) => {
    const { container } = render(<IconeProvedorSocial chave={chave} />);

    expect(container.querySelector("svg")).toBeInTheDocument();
    expect(container.querySelector("svg")).toHaveAttribute("aria-hidden", "true");
  });

  it("o ícone do GitHub acompanha a cor do texto (funciona no tema escuro)", () => {
    const { container } = render(<IconeProvedorSocial chave="github" />);

    expect(container.querySelector("svg")).toHaveAttribute("fill", "currentColor");
  });

  it("provedor sem ícone cadastrado usa o ícone genérico (nunca quebra)", () => {
    const { container } = render(<IconeProvedorSocial chave="provedor-novo" />);

    expect(container.querySelector("svg")).toBeInTheDocument();
  });
});
