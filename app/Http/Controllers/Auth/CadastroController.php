<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\CadastroRequest;
use App\Mail\ConfirmacaoEmailMail;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * R.F. 02 – autocadastro do colaborador, sempre com perfil Usuário (RN04).
 * A conta só pode ser usada depois que o colaborador confirma o e-mail pelo link enviado,
 * o que impede o cadastro com o e-mail corporativo de outra pessoa.
 */
class CadastroController extends Controller
{
    private const MSG_REENVIO = 'Se houver um cadastro pendente para este e-mail, enviamos um novo link de confirmação.';

    public function create(): View
    {
        return view('auth.cadastro', ['dominio' => config('biblioteca.dominio_email')]);
    }

    public function store(CadastroRequest $request): RedirectResponse
    {
        $usuario = Usuario::create([
            'nome' => $request->validated('nome'),
            'email' => $request->validated('email'),
            'senha' => $request->validated('senha'),
            'tipo_perfil' => Usuario::USUARIO,
            'situacao' => Usuario::ATIVO,
            'email_verificado_em' => null,
        ]);

        $this->enviarLink($usuario);

        return redirect()->route('login')->with('status',
            'Conta criada. Enviamos um link de confirmação para '.$usuario->email.'. Confirme o e-mail para poder entrar.');
    }

    /** Link assinado: o Laravel recusa se o endereço for alterado ou se o prazo tiver passado. */
    public function verificar(Request $request, Usuario $usuario, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature() || ! hash_equals($usuario->hashVerificacao(), $hash)) {
            return redirect()->route('cadastro.reenviar')
                ->withErrors(['email' => 'Link de confirmação inválido ou expirado. Solicite um novo link abaixo.']);
        }

        if (! $usuario->emailVerificado()) {
            $usuario->forceFill(['email_verificado_em' => now()])->save();
        }

        return redirect()->route('login')->with('status', 'E-mail confirmado. Entre com seu e-mail e senha.');
    }

    public function reenviarForm(): View
    {
        return view('auth.reenviar-confirmacao');
    }

    public function reenviar(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:160']]);

        $usuario = Usuario::where('email', mb_strtolower(trim($request->input('email'))))
            ->whereNull('email_verificado_em')->first();

        if ($usuario) {
            $this->enviarLink($usuario);
        }

        // Mesma resposta exista ou não o cadastro (R.N.F. 10)
        return back()->with('status', self::MSG_REENVIO);
    }

    private function enviarLink(Usuario $usuario): void
    {
        $link = URL::temporarySignedRoute(
            'cadastro.verificar',
            now()->addMinutes((int) config('biblioteca.verificacao_minutos')),
            ['usuario' => $usuario->id_usuario, 'hash' => $usuario->hashVerificacao()]
        );

        Mail::to($usuario->email)->send(new ConfirmacaoEmailMail($usuario, $link));
    }
}
