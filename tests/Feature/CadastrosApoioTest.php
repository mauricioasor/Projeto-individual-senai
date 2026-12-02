<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Emprestimo;
use App\Models\Livro;
use App\Models\Usuario;
use App\Services\EmprestimoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * R.F. 01 (usuários), R.F. 04 (categorias), R.F. 14 (painel do colaborador) e R.F. 16 (histórico).
 */
class CadastrosApoioTest extends TestCase
{
    use RefreshDatabase;

    /** R.F. 01 / RN05 – usuário com empréstimos não é excluído, apenas inativado */
    public function test_usuario_com_emprestimos_nao_e_excluido(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $colab = Usuario::factory()->create();
        app(EmprestimoService::class)->registrar($colab, [Livro::factory()->create()->id_livro]);

        $this->actingAs($admin)->delete(route('admin.usuarios.destroy', $colab))->assertSessionHasErrors('regra');
        $this->assertDatabaseHas('USUARIO', ['id_usuario' => $colab->id_usuario]);

        $this->actingAs($admin)->patch(route('admin.usuarios.situacao', $colab));
        $this->assertSame(Usuario::INATIVO, $colab->fresh()->situacao);
    }

    /** R.F. 04 / RN11 – cadastro de categoria e bloqueio da exclusão quando vinculada a livro */
    public function test_categoria_cadastrada_e_protegida_quando_vinculada(): void
    {
        $admin = Usuario::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.categorias.store'), ['nome_categoria' => '  Finanças   pessoais '])
            ->assertSessionHasNoErrors();
        $categoria = Categoria::where('nome_categoria', 'Finanças pessoais')->firstOrFail();

        Livro::factory()->create(['id_categoria' => $categoria->id_categoria]);
        $this->actingAs($admin)->delete(route('admin.categorias.destroy', $categoria))->assertSessionHasErrors('regra');
        $this->assertDatabaseHas('CATEGORIA', ['id_categoria' => $categoria->id_categoria]);
    }

    /** R.F. 14 – o painel do colaborador mostra os próprios livros e a data de devolução */
    public function test_painel_do_colaborador_mostra_os_proprios_emprestimos(): void
    {
        $colab = Usuario::factory()->create();
        $outro = Usuario::factory()->create();
        $meu = Livro::factory()->create(['titulo' => 'Livro do colaborador']);
        $alheio = Livro::factory()->create(['titulo' => 'Livro de outra pessoa']);
        $servico = app(EmprestimoService::class);
        $emprestimo = $servico->registrar($colab, [$meu->id_livro]);
        $servico->registrar($outro, [$alheio->id_livro]);

        $this->actingAs($colab)->get(route('painel.colaborador'))
            ->assertOk()
            ->assertSee('Livro do colaborador')
            ->assertSee($emprestimo->data_prevista_dev->format('d/m/Y'))
            ->assertDontSee('Livro de outra pessoa');
    }

    /** R.F. 16 – o histórico do colaborador lista só os próprios empréstimos, inclusive os devolvidos */
    public function test_historico_lista_somente_os_proprios_emprestimos(): void
    {
        $colab = Usuario::factory()->create();
        $outro = Usuario::factory()->create();
        $servico = app(EmprestimoService::class);
        $devolvido = $servico->registrar($colab, [Livro::factory()->create(['titulo' => 'Já devolvido'])->id_livro]);
        $servico->devolver($devolvido->fresh(), [$devolvido->itens()->first()->id_item]);
        $servico->registrar($outro, [Livro::factory()->create(['titulo' => 'Histórico alheio'])->id_livro]);

        $this->assertSame(Emprestimo::DEVOLVIDO, $devolvido->fresh()->status);
        $this->actingAs($colab)->get(route('historico.meu'))
            ->assertOk()
            ->assertSee('Já devolvido')
            ->assertDontSee('Histórico alheio');
    }
}
