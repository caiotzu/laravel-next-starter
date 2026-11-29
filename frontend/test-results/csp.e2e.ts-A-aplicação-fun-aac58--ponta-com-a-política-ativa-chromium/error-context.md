# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: csp.e2e.ts >> A aplicação funciona sob a política (nenhuma violação) >> o login funciona de ponta a ponta com a política ativa
- Location: e2e/csp.e2e.ts:174:3

# Error details

```
Error: expect(received).toEqual(expected) // deep equality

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
- generic [active] [ref=e1]:
  - generic [ref=e2]:
    - generic [ref=e5]:
      - list [ref=e7]:
        - listitem [ref=e8]:
          - link "Caio Enterprise" [ref=e9] [cursor=pointer]:
            - /url: /admin/home
            - generic [ref=e13]:
              - generic [ref=e14]: Caio
              - generic [ref=e15]: Enterprise
      - list [ref=e18]:
        - listitem [ref=e20]:
          - button "Início" [expanded] [ref=e21]
          - list [ref=e29]:
            - listitem [ref=e30]:
              - link "Home" [ref=e31] [cursor=pointer]:
                - /url: /admin/home
      - list [ref=e34]:
        - listitem [ref=e35]:
          - button "CN shadcn m@example.com" [ref=e36]:
            - generic [ref=e37]: CN
            - generic [ref=e39]:
              - generic [ref=e40]: shadcn
              - generic [ref=e41]: m@example.com
      - button "Toggle Sidebar" [ref=e45]
    - main [ref=e46]:
      - generic [ref=e48]:
        - button "Toggle Sidebar" [ref=e49]
        - heading "Painel administrativo" [level=1] [ref=e51]
        - generic [ref=e52]:
          - button "Mensagens" [ref=e53] [cursor=pointer]
          - button "Toggle theme" [ref=e54]
      - generic [ref=e57]:
        - generic [ref=e60]:
          - heading "Home" [level=1] [ref=e61]
          - paragraph [ref=e62]: Seu ponto de partida no painel administrativo.
        - generic [ref=e71]:
          - paragraph [ref=e72]: Olá! 👋
          - paragraph [ref=e73]: Seja bem-vindo(a) de volta ao painel administrativo.
  - region "Notifications alt+T"
  - alert [ref=e74]: Painel administrativo
```

# Test source

```ts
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
  155 |       expect(await violacoes(page), caminho).toEqual([]);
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
> 182 |     expect(await violacoes(page)).toEqual([]);
      |                                   ^ Error: expect(received).toEqual(expected) // deep equality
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
  256 | 
  257 |     expect(executou).toBeNull();
  258 |   });
  259 | 
  260 |   /**
  261 |    * `page.evaluate` roda por um canal do DevTools que NÃO está sujeito à restrição de eval da CSP,
  262 |    * então o teste executa o `eval` num script da própria página (com o nonce correto), que é o
  263 |    * que um código malicioso dentro da aplicação faria.
  264 |    */
  265 |   test("eval e new Function, mesmo em script com nonce, são bloqueados em produção", async ({ page }) => {
  266 |     await page.route("**/admin", async (route) => {
  267 |       if (route.request().resourceType() !== "document") return route.continue();
  268 | 
  269 |       const resposta = await route.fetch();
  270 |       const nonce = resposta.headers()["content-security-policy"].match(/'nonce-([^']+)'/)![1];
  271 |       const teste = `const t=(f)=>{try{return String(f())}catch(e){return e.name}};window.__evalResultado=JSON.stringify({eval:t(()=>eval("1+1")),funcao:t(()=>new Function("return 1")())})`;
  272 | 
  273 |       await route.fulfill({ response: resposta, body: (await resposta.text()).replace("</body>", `<script nonce="${nonce}">${teste}</script></body>`) });
  274 |     });
  275 | 
  276 |     await page.goto("/admin");
  277 |     await page.waitForLoadState("networkidle");
  278 | 
  279 |     const resultado = await page.evaluate(() => (window as unknown as { __evalResultado?: string }).__evalResultado);
  280 | 
  281 |     expect(JSON.parse(resultado!)).toEqual({ eval: "EvalError", funcao: "EvalError" });
  282 |   });
```