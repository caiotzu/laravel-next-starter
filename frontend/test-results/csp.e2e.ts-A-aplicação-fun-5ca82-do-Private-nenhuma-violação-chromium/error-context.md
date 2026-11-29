# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: csp.e2e.ts >> A aplicação funciona sob a política (nenhuma violação) >> telas autenticadas do Admin e do Private: nenhuma violação
- Location: e2e/csp.e2e.ts:140:3

# Error details

```
Error: /perfil

expect(received).toEqual(expected) // deep equality

- Expected  - 1
+ Received  + 6

- Array []
+ Array [
+   Object {
+     "bloqueado": "eval",
+     "diretiva": "script-src",
+   },
+ ]
```

# Page snapshot

```yaml
- generic [active] [ref=f10e1]:
  - generic [ref=f10e2]:
    - generic [ref=f10e5]:
      - list [ref=f10e7]:
        - listitem [ref=f10e8]:
          - link "Caio Enterprise" [ref=f10e9] [cursor=pointer]:
            - /url: /home
            - generic [ref=f10e13]:
              - generic [ref=f10e14]: Caio
              - generic [ref=f10e15]: Enterprise
      - list [ref=f10e18]:
        - listitem [ref=f10e20]:
          - button "Início" [ref=f10e21]
      - list [ref=f10e29]:
        - listitem [ref=f10e30]:
          - button "CN Usuário de Teste teste@exemplo.com" [ref=f10e31]:
            - generic [ref=f10e32]: CN
            - generic [ref=f10e34]:
              - generic [ref=f10e35]: Usuário de Teste
              - generic [ref=f10e36]: teste@exemplo.com
      - button "Toggle Sidebar" [ref=f10e40]
    - main [ref=f10e41]:
      - generic [ref=f10e43]:
        - button "Toggle Sidebar" [ref=f10e44]
        - heading "Painel privado" [level=1] [ref=f10e46]
        - generic [ref=f10e47]:
          - button "Mensagens" [ref=f10e48] [cursor=pointer]
          - button "Toggle theme" [ref=f10e49]
      - generic [ref=f10e51]:
        - generic [ref=f10e53]:
          - generic [ref=f10e61] [cursor=pointer]
          - generic [ref=f10e65]:
            - generic [ref=f10e66]:
              - heading "Usuário de Teste" [level=2] [ref=f10e67]
              - paragraph [ref=f10e68]: teste@exemplo.com
            - generic [ref=f10e69]:
              - generic [ref=f10e70]:
                - paragraph [ref=f10e71]: Grupo
                - paragraph [ref=f10e72]: Grupo
              - generic [ref=f10e73]:
                - paragraph [ref=f10e74]: 2FA habilitado
                - paragraph [ref=f10e75]: Não
              - generic [ref=f10e76]:
                - paragraph [ref=f10e77]: 2FA habilitado em
                - paragraph [ref=f10e78]: "---"
              - generic [ref=f10e79]:
                - paragraph [ref=f10e80]: Último login
                - paragraph [ref=f10e81]: "---"
              - generic [ref=f10e82]:
                - paragraph [ref=f10e83]: Último IP
                - paragraph [ref=f10e84]: "---"
        - generic [ref=f10e85]:
          - tablist [ref=f10e86]:
            - tab "Perfil" [selected] [ref=f10e87]
            - tab "Segurança" [ref=f10e89]
            - tab "Login social" [ref=f10e91]
          - tabpanel "Perfil" [ref=f10e93]:
            - generic [ref=f10e94]:
              - generic [ref=f10e95]: Editar Informações Pessoais
              - generic [ref=f10e97]:
                - generic [ref=f10e99]:
                  - generic [ref=f10e100]:
                    - generic [ref=f10e101]:
                      - text: Nome
                      - generic [ref=f10e102]: "*"
                    - textbox "Nome *" [ref=f10e103]:
                      - /placeholder: Digite seu nome
                      - text: Usuário de Teste
                  - generic [ref=f10e104]:
                    - generic [ref=f10e105]:
                      - text: E-mail
                      - generic [ref=f10e106]: "*"
                    - textbox "E-mail *" [ref=f10e107]:
                      - /placeholder: Digite seu e-mail
                      - text: teste@exemplo.com
                - generic [ref=f10e108]:
                  - button "Salvar" [disabled]
  - region "Notifications alt+T"
  - alert [ref=f10e109]
```

# Test source

```ts
  55  |  * baixa as fontes e as serve do próprio site (`font-src 'self'`).
  56  |  */
  57  | const violacoes = async (page: Page) =>
  58  |   (await page.evaluate(() => (window as unknown as { __violacoes: { diretiva: string; bloqueado: string }[] }).__violacoes)).filter(
  59  |     (v) => !v.bloqueado.includes(":4099/")
  60  |   );
  61  | 
  62  | test.describe("Cabeçalhos", () => {
  63  |   test("a página traz UMA CSP com nonce, script-src estrito e frame-ancestors none", async ({ request }) => {
  64  |     const resposta = await request.get(`${ORIGEM}/admin`);
  65  |     const csps = resposta.headersArray().filter((h) => h.name.toLowerCase() === "content-security-policy");
  66  | 
  67  |     expect(csps).toHaveLength(1);
  68  |     expect(csps[0].value).toMatch(/script-src 'self' 'nonce-[A-Za-z0-9+/=]+' 'strict-dynamic'/);
  69  |     expect(csps[0].value).not.toContain("'unsafe-eval'");
  70  |     expect(csps[0].value).not.toMatch(/script-src[^;]*'unsafe-inline'/);
  71  |     expect(csps[0].value).toContain("frame-ancestors 'none'");
  72  |     expect(resposta.headers()["x-frame-options"]).toBe("DENY");
  73  |     expect(resposta.headers()["content-security-policy-report-only"]).toBeUndefined();
  74  |   });
  75  | 
  76  |   test("o nonce muda a cada requisição e o HTML usa o nonce DA RESPOSTA nos seus scripts", async ({ request }) => {
  77  |     const nonces = new Set<string>();
  78  | 
  79  |     for (let i = 0; i < 5; i++) {
  80  |       const resposta = await request.get(`${ORIGEM}/admin`);
  81  |       const nonce = resposta.headers()["content-security-policy"].match(/'nonce-([^']+)'/)![1];
  82  |       const html = await resposta.text();
  83  | 
  84  |       nonces.add(nonce);
  85  |       expect(html).toContain(`nonce="${nonce}"`); // o Next marcou os scripts com este nonce
  86  |       expect(html).not.toMatch(/<script(?![^>]*\bnonce=)(?![^>]*\bsrc=)[^>]*>/); // nenhum script inline sem nonce
  87  |     }
  88  | 
  89  |     expect(nonces.size).toBe(5);
  90  |   });
  91  | 
  92  |   test("API tem a própria CSP restritiva; /storage entrega arquivos com cabeçalhos de segurança e sem vazar o backend", async ({ request }) => {
  93  |     const api = await request.get(`${ORIGEM}/api/health`);
  94  |     expect(api.headers()["content-security-policy"]).toBe("default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
  95  | 
  96  |     // antes NENHUM cabeçalho de segurança chegava nas respostas de /storage (rewrite externo)
  97  |     const storage = await request.get(`${ORIGEM}/storage/avatars/a.png`);
  98  |     const cabecalhos = storage.headers();
  99  | 
  100 |     expect(cabecalhos["content-security-policy"]).toContain("sandbox");
  101 |     expect(cabecalhos["content-security-policy"]).not.toContain("nonce-");
  102 |     expect(cabecalhos["x-content-type-options"]).toBe("nosniff");
  103 |     expect(cabecalhos["x-frame-options"]).toBe("DENY");
  104 |     expect(cabecalhos["cross-origin-resource-policy"]).toBe("same-origin");
  105 |     // o backend simulado responde JSON: não é imagem, então vira download e não é interpretado
  106 |     expect(cabecalhos["content-type"]).toBe("application/octet-stream");
  107 |     expect(cabecalhos["content-disposition"]).toBe("attachment");
  108 |     // nenhum rastro do endereço interno do backend (o rewrite antigo vazava x-middleware-rewrite)
  109 |     expect(JSON.stringify(cabecalhos)).not.toMatch(/4010|x-middleware-rewrite/);
  110 |   });
  111 | 
  112 |   test("/storage recusa caminhos suspeitos sem chegar ao backend", async ({ request }) => {
  113 |     // (`%2e%2e` solto é normalizado pelo próprio cliente HTTP para `..` ANTES de enviar e nunca sai de
  114 |     // /storage; o que chega ao servidor como ataque é a barra codificada dentro do segmento)
  115 |     for (const caminho of ["/storage/..%2f..%2fetc%2fpasswd", "/storage/avatars/..%2fsegredo", "/storage/avatars/%2e%2e%2fsegredo", "/storage/http:%2f%2fevil.example"]) {
  116 |       const resposta = await request.get(`${ORIGEM}${caminho}`);
  117 | 
  118 |       expect(resposta.status(), caminho).toBe(404);
  119 |     }
  120 |   });
  121 | });
  122 | 
  123 | test.describe("A aplicação funciona sob a política (nenhuma violação)", () => {
  124 |   test("telas públicas: renderizam, hidratam e não violam a CSP", async ({ page }) => {
  125 |     await vigiarViolacoes(page);
  126 |     const mensagensDoConsole: string[] = [];
  127 |     page.on("console", (m) => mensagensDoConsole.push(m.text()));
  128 | 
  129 |     for (const caminho of ["/admin", "/", "/admin/esqueceu-senha", "/esqueceu-senha"]) {
  130 |       await page.goto(caminho);
  131 |       await page.waitForLoadState("networkidle");
  132 |       await expect(page.locator("form")).toBeVisible();
  133 | 
  134 |       expect(await violacoes(page), caminho).toEqual([]);
  135 |     }
  136 | 
  137 |     expect(mensagensDoConsole.filter((m) => /Content Security Policy|Refused to/i.test(m) && !m.includes(":4099/"))).toEqual([]);
  138 |   });
  139 | 
  140 |   test("telas autenticadas do Admin e do Private: nenhuma violação", async ({ page, context }) => {
  141 |     await definirSessao(context, "admin");
  142 |     await definirSessao(context, "private");
  143 |     await simularBackend(page);
  144 |     await vigiarViolacoes(page);
  145 |     const mensagensDoConsole: string[] = [];
  146 |     page.on("console", (m) => mensagensDoConsole.push(m.text()));
  147 | 
  148 |     for (const caminho of [
  149 |       "/admin/home", "/admin/usuarios", "/admin/mensagens", "/admin/empresas", "/admin/empresas/cadastrar",
  150 |       "/admin/grupos", "/admin/chamados", "/home", "/usuarios", "/empresas", "/perfil",
  151 |     ]) {
  152 |       await page.goto(caminho);
  153 |       await page.waitForLoadState("networkidle");
  154 | 
> 155 |       expect(await violacoes(page), caminho).toEqual([]);
      |                                              ^ Error: /perfil
  156 |     }
  157 | 
  158 |     expect(mensagensDoConsole.filter((m) => /Content Security Policy|Refused to/i.test(m) && !m.includes(":4099/"))).toEqual([]);
  159 |   });
  160 | 
  161 |   test("o tema escuro continua funcionando (o script do tema recebeu o nonce)", async ({ page, context }) => {
  162 |     await definirSessao(context, "admin");
  163 |     await simularBackend(page);
  164 |     await vigiarViolacoes(page);
  165 |     await page.emulateMedia({ colorScheme: "dark" });
  166 | 
  167 |     await page.goto("/admin/home");
  168 |     await page.waitForLoadState("networkidle");
  169 | 
  170 |     await expect(page.locator("html")).toHaveClass(/dark/);
  171 |     expect(await violacoes(page)).toEqual([]);
  172 |   });
  173 | 
  174 |   test("o login funciona de ponta a ponta com a política ativa", async ({ page }) => {
  175 |     await vigiarViolacoes(page);
  176 |     await page.goto("/admin");
  177 |     await page.getByLabel("Email").fill("admin@exemplo.com");
  178 |     await page.getByLabel("Senha", { exact: true }).fill("Senha123@");
  179 |     await page.getByRole("button", { name: "Entrar" }).click();
  180 | 
  181 |     await expect(page).toHaveURL(/\/admin\/home$/);
  182 |     expect(await violacoes(page)).toEqual([]);
  183 |   });
  184 | });
  185 | 
  186 | test.describe("O que um atacante injetaria é bloqueado", () => {
  187 |   test.beforeEach(async ({ page }) => {
  188 |     await vigiarViolacoes(page);
  189 |     await page.goto("/admin");
  190 |     await page.waitForLoadState("networkidle");
  191 |   });
  192 | 
  193 |   /**
  194 |    * Simula um XSS refletido/armazenado: o HTML que o servidor entrega traz um <script> e um
  195 |    * manipulador inline SEM o nonce. O que o servidor marcou com o nonce da resposta continua
  196 |    * funcionando (é o código legítimo da aplicação).
  197 |    */
  198 |   test("HTML com <script> e onerror injetados (sem nonce) não executa, mas o código legítimo (com nonce) sim", async ({ page }) => {
  199 |     await page.route("**/admin", async (route) => {
  200 |       if (route.request().resourceType() !== "document") return route.continue();
  201 | 
  202 |       const resposta = await route.fetch();
  203 |       const nonce = resposta.headers()["content-security-policy"].match(/'nonce-([^']+)'/)![1];
  204 |       const html = (await resposta.text()).replace(
  205 |         "</body>",
  206 |         `<script>window.__pwn='script-injetado'</script>` +
  207 |           `<script nonce="${nonce}">window.__legitimo='ok'</script>` +
  208 |           `<img src="/imagem-que-nao-existe.png" onerror="window.__pwn2='onerror-injetado'"></body>`
  209 |       );
  210 | 
  211 |       await route.fulfill({ response: resposta, body: html });
  212 |     });
  213 | 
  214 |     await page.goto("/admin");
  215 |     await page.waitForLoadState("networkidle");
  216 |     await page.waitForTimeout(300);
  217 | 
  218 |     const estado = await page.evaluate(() => {
  219 |       const w = window as unknown as { __pwn?: string; __pwn2?: string; __legitimo?: string };
  220 | 
  221 |       return { script: w.__pwn ?? null, onerror: w.__pwn2 ?? null, legitimo: w.__legitimo ?? null };
  222 |     });
  223 | 
  224 |     expect(estado).toEqual({ script: null, onerror: null, legitimo: "ok" });
  225 |     expect((await violacoes(page)).filter((v) => v.diretiva.startsWith("script-src")).length).toBeGreaterThanOrEqual(2);
  226 |     await expect(page.locator("form")).toBeVisible(); // a aplicação continua funcionando
  227 |   });
  228 | 
  229 |   test("manipulador inline (onerror, onclick) injetado por innerHTML não executa", async ({ page }) => {
  230 |     const executou = await page.evaluate(async () => {
  231 |       const w = window as unknown as { __pwn?: string };
  232 |       const caixa = document.createElement("div");
  233 |       caixa.innerHTML = `<img src="/imagem-que-nao-existe.png" onerror="window.__pwn='onerror'"><button id="b" onclick="window.__pwn='onclick'">x</button>`;
  234 |       document.body.appendChild(caixa);
  235 |       (document.getElementById("b") as HTMLButtonElement).click();
  236 |       await new Promise((r) => setTimeout(r, 400));
  237 | 
  238 |       return w.__pwn ?? null;
  239 |     });
  240 | 
  241 |     expect(executou).toBeNull();
  242 |     expect((await violacoes(page)).some((v) => v.diretiva.startsWith("script-src"))).toBe(true);
  243 |   });
  244 | 
  245 |   test("link javascript: não executa", async ({ page }) => {
  246 |     const executou = await page.evaluate(async () => {
  247 |       const w = window as unknown as { __pwn?: string };
  248 |       const a = document.createElement("a");
  249 |       a.href = "javascript:window.__pwn='href'";
  250 |       document.body.appendChild(a);
  251 |       a.click();
  252 |       await new Promise((r) => setTimeout(r, 300));
  253 | 
  254 |       return w.__pwn ?? null;
  255 |     });
```