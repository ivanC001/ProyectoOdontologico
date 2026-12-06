<?php

namespace App\Console\Commands;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Fortify\CreateNewUser;
use App\Enums\AuditEvent;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Interactive, secure creation of an authorized user (e.g. the first
 * administrator). There are no default accounts and no passwords stored in
 * the repository: the operator types them at the prompt.
 */
class CreateUser extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:create-user
        {--unverified : No marcar el correo electrónico como verificado}';

    /**
     * @var string
     */
    protected $description = 'Crea de forma interactiva un usuario autorizado del sistema';

    public function handle(CreateNewUser $createNewUser, RecordAuditEvent $recordAuditEvent): int
    {
        if ($this->laravel->isProduction() && ! confirm(
            label: 'Estás en PRODUCCIÓN. ¿Deseas crear un usuario de todos modos?',
            default: false,
        )) {
            $this->components->warn('Operación cancelada.');

            return self::FAILURE;
        }

        $name = text(label: 'Nombre completo', required: true);
        $email = text(label: 'Correo electrónico', required: true);
        $password = password(label: 'Contraseña', required: true);
        $passwordConfirmation = password(label: 'Confirmar contraseña', required: true);

        try {
            $user = $createNewUser->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        // Operator-created accounts (e.g. the first administrator) have
        // general branch access and are considered verified, unless
        // --unverified is given. Other staff accounts are created by
        // invitation from the users module.
        $user->forceFill([
            'all_branches' => true,
            'email_verified_at' => $this->option('unverified') ? null : now(),
        ])->save();

        // Console operation: no actor.
        $recordAuditEvent->handle(null, AuditEvent::UserCreated, $user, [], [
            'name' => $user->name,
            'email' => $user->email,
            'all_branches' => true,
        ]);

        $this->components->info("Usuario creado: {$user->email}");
        $this->components->info("Para asignarle un rol (por ejemplo, el de propietario): php artisan app:assign-role {$user->email} owner");

        return self::SUCCESS;
    }
}
