<?php

namespace Tests\Feature;

use App\Mail\ConfirmacaoEmailMail;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * R.F. 02 – autocadastro (CT03, RN02 e RN04), com confirmação do e-mail corporativo.
 */
class CadastroTest extends TestCase
{
    use RefreshDatabase;

    private function cadastrar(string $email = 'Ana.Souza@empresa.com.br'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/cadastro', [
            'nome' => 'Ana Souza',
            'email' => $email,
            'senha' => 'Senha123',
            'senha_confirmation' => 'Senha123',
            'tipo_perfil' => 'ADMIN', // tentativa de escolher o perfil é ignorada
        ]);
    }

    private function linkEnviado(): string
    {
        $link = null;
        Mail::assertSent(ConfirmacaoEmailMail::class, function ($mail) use (&$link) {
            $link = $mail->link;

            return true;
        });

        return $link;
    }

    public function test_colaborador_cria_conta_com_email_corporativo_e_perfil_usuario(): void
    {
        Mail::fake();

        $this->cadastrar()->assertRedirect(route('login'));

        $usuario = Usuario::where('email', 'ana.souza@empresa.com.br')->first();
        $this->assertNotNull($usuario);
        $this->assertSame(Usuario::USUARIO, $usuario->tipo_perfil);
        $this->assertFalse($usuario->emailVerificado());
        Mail::assertSent(ConfirmacaoEmailMail::class, fn ($m) => $m->hasTo('ana.souza@empresa.com.br'));
    }

    /** RN04 – sem confirmar o e-mail, a conta não entra no sistema */
    public function test_conta_nao_confirmada_nao_entra(): void
    {
        Mail::fake();
        $this->cadastrar();

        $this->post('/login', ['email' => 'ana.souza@empresa.com.br', 'senha' => 'Senha123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /** RN04 – o link enviado confirma o e-mail e libera o login */
    public function test_link_de_confirmacao_libera_o_login(): void
    {
        Mail::fake();
        $this->cadastrar();

        $this->get($this->linkEnviado())->assertRedirect(route('login'));
        $this->assertTrue(Usuario::where('email', 'ana.souza@empresa.com.br')->first()->emailVerificado());

        $this->post('/login', ['email' => 'ana.souza@empresa.com.br', 'senha' => 'Senha123'])
            ->assertRedirect(route('painel'));
        $this->assertAuthenticated();
    }

    /** RN04 – link alterado ou expirado é recusado */
    public function test_link_alterado_ou_expirado_e_recusado(): void
    {
        Mail::fake();
        $this->cadastrar();
        $usuario = Usuario::where('email', 'ana.souza@empresa.com.br')->first();

        // assinatura adulterada
        $this->get($this->linkEnviado().'x')->assertRedirect(route('cadastro.reenviar'));

        // link de outra conta (hash de outro e-mail)
        $forjado = URL::temporarySignedRoute('cadastro.verificar', now()->addHour(), ['usuario' => $usuario->id_usuario, 'hash' => sha1('outro@empresa.com.br')]);
        $this->get($forjado)->assertRedirect(route('cadastro.reenviar'));

        // prazo vencido
        $link = $this->linkEnviado();
        $this->travel(61)->minutes();
        $this->get($link)->assertRedirect(route('cadastro.reenviar'));

        $this->assertFalse($usuario->fresh()->emailVerificado());
    }

    public function test_reenvio_de_confirmacao_tem_resposta_generica(): void
    {
        Mail::fake();
        $this->cadastrar();
        Mail::fake(); // zera os e-mails do cadastro

        $this->from(route('cadastro.reenviar'))->post(route('cadastro.reenviar.enviar'), ['email' => 'ana.souza@empresa.com.br'])
            ->assertSessionHas('status');
        Mail::assertSent(ConfirmacaoEmailMail::class, 1);

        $this->from(route('cadastro.reenviar'))->post(route('cadastro.reenviar.enviar'), ['email' => 'ninguem@empresa.com.br'])
            ->assertSessionHas('status');
        Mail::assertSent(ConfirmacaoEmailMail::class, 1);
    }

    public function test_usuario_criado_pelo_administrador_ja_vem_confirmado(): void
    {
        $admin = Usuario::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.usuarios.store'), [
            'nome' => 'Bruno Lima',
            'email' => 'bruno.lima@empresa.com.br',
            'senha' => 'Senha123',
            'senha_confirmation' => 'Senha123',
            'tipo_perfil' => Usuario::USUARIO,
            'situacao' => Usuario::ATIVO,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Usuario::where('email', 'bruno.lima@empresa.com.br')->first()->emailVerificado());
    }

    /** CT03 */
    public function test_email_fora_do_dominio_e_recusado(): void
    {
        $this->post('/cadastro', [
            'nome' => 'Fulano de Tal',
            'email' => 'fulano@gmail.com',
            'senha' => 'Senha123',
            'senha_confirmation' => 'Senha123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('USUARIO', ['email' => 'fulano@gmail.com']);
    }

    public function test_email_repetido_e_recusado(): void
    {
        Usuario::factory()->create(['email' => 'ana@empresa.com.br']);

        $this->post('/cadastro', [
            'nome' => 'Ana Outra',
            'email' => 'ANA@empresa.com.br',
            'senha' => 'Senha123',
            'senha_confirmation' => 'Senha123',
        ])->assertSessionHasErrors('email');
    }
}
