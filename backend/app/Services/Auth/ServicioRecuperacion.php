<?php

namespace App\Services\Auth;

use App\Enums\EventoAcceso;
use App\Exceptions\InvalidResetTokenException;
use App\Mail\RecuperacionPasswordMail;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use App\Services\Auditor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * Recuperacion de contrasena con token de un solo uso y vigencia limitada.
 *
 *  - La solicitud SIEMPRE responde lo mismo (exista o no la cuenta): anti-enumeracion.
 *  - El correo se envia con defer() (despues de responder) para no filtrar por tiempos.
 *  - Solo se guarda el SHA-256 del token; al emitir uno nuevo se invalidan los anteriores.
 *  - El consumo es atomico: UPDATE ... WHERE usado_en IS NULL (dos usos concurrentes -> uno gana).
 */
class ServicioRecuperacion
{
    public function __construct(
        private readonly GestorSesiones $sesiones,
        private readonly Auditor $auditor,
    ) {}

    public function solicitar(string $mail): void
    {
        $usuario = Usuario::whereRaw('lower(mail) = ?', [mb_strtolower(trim($mail))])->first();

        if (! $usuario) {
            $this->auditor->acceso(EventoAcceso::RecuperacionSolicitada, false, null, $mail, 'Correo no registrado');

            return;
        }

        $token = Str::random(64);

        DB::transaction(function () use ($usuario, $token) {
            TokenRecuperacion::where('id_usuario', $usuario->id_usuario)->whereNull('usado_en')
                ->update(['usado_en' => now()]);

            TokenRecuperacion::create([
                'id_usuario' => $usuario->id_usuario,
                'token_hash' => GestorSesiones::hash($token),
                'expira_en' => now()->addMinutes(config('gestion.reset_token_minutes')),
                'ip' => request()->ip(),
            ]);
        });

        $this->auditor->acceso(EventoAcceso::RecuperacionSolicitada, true, $usuario, $mail);

        $url = rtrim(config('gestion.frontend_url'), '/').'/restablecer?'.http_build_query([
            'token' => $token,
            'email' => $usuario->mail,
        ]);

        defer(fn () => Mail::to($usuario->mail)->send(new RecuperacionPasswordMail($usuario, $url)));
    }

    public function restablecer(string $mail, string $token, string $nuevaPassword): void
    {
        $usuario = Usuario::whereRaw('lower(mail) = ?', [mb_strtolower(trim($mail))])->first();
        if (! $usuario) {
            throw new InvalidResetTokenException;
        }

        DB::transaction(function () use ($usuario, $token, $nuevaPassword) {
            $consumido = TokenRecuperacion::where('id_usuario', $usuario->id_usuario)
                ->where('token_hash', GestorSesiones::hash($token))
                ->whereNull('usado_en')
                ->where('expira_en', '>', now())
                ->update(['usado_en' => now()]);

            if ($consumido !== 1) {
                throw new InvalidResetTokenException;
            }

            $usuario->password = $nuevaPassword; // cast "hashed" -> bcrypt
            $usuario->password_changed_at = now();
            $usuario->save();
        });

        // Toda sesion previa queda revocada tras el cambio de clave.
        $this->sesiones->revocarTodas($usuario);
        $this->auditor->acceso(EventoAcceso::PasswordRestablecida, true, $usuario);
        $this->auditor->accion('PASSWORD_RESTABLECIDA', 'usuarios', $usuario->id_usuario, [], $usuario);
    }
}
