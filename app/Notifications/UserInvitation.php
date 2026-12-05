<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation to a new staff account: the user creates their own password.
 * Administrators never set or see passwords.
 */
class UserInvitation extends Notification
{
    use Queueable;

    public function __construct(private string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $hours = (int) round(config('auth.passwords.invitations.expire') / 60);

        return (new MailMessage)
            ->subject('Invitación al sistema de '.config('app.name'))
            ->greeting("Hola, {$notifiable->name}")
            ->line('La administración de la clínica creó una cuenta para ti en el sistema de gestión.')
            ->line('Para activarla, crea tu contraseña con el siguiente botón.')
            ->action('Crear mi contraseña', route('invitation.show', [
                'token' => $this->token,
                'email' => $notifiable->email,
            ]))
            ->line("El enlace vence en {$hours} horas. Si vence, solicita a la administración que te envíe una nueva invitación.")
            ->line('Si no esperabas esta invitación, puedes ignorar este correo.');
    }
}
