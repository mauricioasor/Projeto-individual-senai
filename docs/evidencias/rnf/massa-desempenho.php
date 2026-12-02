<?php
// Massa de dados para o teste de desempenho (R.N.F. 13): 5.000 títulos e histórico de empréstimos.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
mt_srand(42);
$cats = DB::table('CATEGORIA')->pluck('id_categoria')->all();
$usuarios = DB::table('USUARIO')->where('tipo_perfil','USUARIO')->pluck('id_usuario')->all();
// 300 autores extras
$aut=[]; for($i=1;$i<=300;$i++) $aut[]=['nome_autor'=>"Autor de Teste $i"];
DB::table('AUTOR')->insert($aut);
$autores = DB::table('AUTOR')->pluck('id_autor')->all();
$palavras = ['Gestão','Dados','Software','Liderança','Projetos','Arquitetura','Pessoas','Cultura','Inovação','Estratégia','Redes','Segurança','Processos','Qualidade','Testes','Banco','Nuvem','Ágil','Produto','Design'];
$atual = DB::table('LIVRO')->count();
$falta = 5000 - $atual;
DB::beginTransaction();
for ($i=1; $i<=$falta; $i++) {
  $base = sprintf('978%09d', 100000000+$i);
  $s=0; for($k=0;$k<12;$k++) $s += $base[$k]*($k%2?3:1);
  $isbn = $base.((10-$s%10)%10);
  $tot = mt_rand(1,5);
  $id = DB::table('LIVRO')->insertGetId(['titulo'=>$palavras[mt_rand(0,19)].' '.$palavras[mt_rand(0,19)].' volume '.$i,'isbn'=>$isbn,'ano_publicacao'=>mt_rand(1990,2026),'quantidade_total'=>$tot,'quantidade_disponivel'=>$tot,'id_categoria'=>$cats[array_rand($cats)]]);
  DB::table('LIVRO_AUTOR')->insert(['id_livro'=>$id,'id_autor'=>$autores[array_rand($autores)]]);
}
DB::commit();
// 3.000 empréstimos devolvidos nos últimos 12 meses, 1 a 3 livros cada
$livros = DB::table('LIVRO')->pluck('id_livro')->all();
DB::beginTransaction();
for ($e=0;$e<3000;$e++) {
  $dia = now()->subDays(mt_rand(20,365));
  $id = DB::table('EMPRESTIMO')->insertGetId(['id_usuario'=>$usuarios[array_rand($usuarios)],'data_emprestimo'=>$dia,'data_prevista_dev'=>$dia->copy()->addDays(14)->toDateString(),'data_devolucao'=>$dia->copy()->addDays(12),'status'=>'DEVOLVIDO','valor_contribuicao'=>0]);
  foreach ((array)array_rand(array_flip($livros), mt_rand(1,3)) as $l) DB::table('ITEM_EMPRESTIMO')->insert(['id_emprestimo'=>$id,'id_livro'=>$l,'data_devolucao'=>$dia->copy()->addDays(12),'dias_atraso'=>0,'valor_contribuicao_item'=>0]);
}
DB::commit();
echo 'LIVRO=',DB::table('LIVRO')->count(),' EMPRESTIMO=',DB::table('EMPRESTIMO')->count(),' ITENS=',DB::table('ITEM_EMPRESTIMO')->count(),"\n";
