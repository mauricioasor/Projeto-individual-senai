const { request } = require('playwright');
const BASE = 'http://127.0.0.1:8090';
(async () => {
  const r = await request.newContext({ baseURL: BASE });
  const html = await (await r.get('/login')).text();
  const token = html.match(/name="_token" value="([^"]+)"/)[1];
  const lg = await r.post('/login', { form: { _token: token, email: 'admin@empresa.com.br', senha: 'Admin@123' }, maxRedirects: 0 });
  console.log('login', lg.status());
  const casos = [
    ['Catálogo, 1ª página (5.000 títulos)', '/catalogo'],
    ['Catálogo, busca por título', '/catalogo?q=Arquitetura'],
    ['Catálogo, busca por autor', '/catalogo?q=Autor%20de%20Teste%2017'],
    ['Catálogo, busca por ISBN', '/catalogo?q=9781000025'],
    ['Catálogo, filtro categoria + disponíveis', '/catalogo?categoria=1&disponibilidade=disponivel'],
    ['Catálogo, página 500 (última)', '/catalogo?page=500'],
    ['Painel do administrador', '/admin/painel'],
    ['Lista de empréstimos', '/admin/emprestimos'],
    ['Relatório de 12 meses (tela)', '/admin/relatorios/emprestimos?inicio=2025-12-01&fim=2026-12-02'],
    ['Relatório de 12 meses (CSV)', '/admin/relatorios/emprestimos/exportar/csv?inicio=2025-12-01&fim=2026-12-02'],
  ];
  const out = [];
  for (const [nome, url] of casos) {
    await r.get(url); // aquecimento
    const t = [];
    let st;
    for (let i = 0; i < 10; i++) { const s = performance.now(); const resp = await r.get(url); await resp.body(); st = resp.status(); t.push(performance.now() - s); }
    t.sort((a, b) => a - b);
    out.push({ nome, url, status: st, mediana: +(t[4] + t[5]) / 2, max: t[9] });
    console.log(nome.padEnd(45), st, 'mediana', ((t[4] + t[5]) / 2).toFixed(0), 'ms  máx', t[9].toFixed(0), 'ms');
  }
  require('fs').writeFileSync('/tmp/claude-0/perf/resultado.json', JSON.stringify(out, null, 1));
})();
