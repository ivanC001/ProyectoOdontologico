import { Form, Head } from '@inertiajs/react';
import PasswordInput from '@/components/password-input';
import FormField from '@/components/shared/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/invitation';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function AcceptInvitation({
    token,
    email,
    passwordRules,
}: Props) {
    return (
        <>
            <Head title="Activar cuenta" />

            <Form
                {...store.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <FormField
                            id="email"
                            label="Correo electrónico"
                            error={errors.email}
                        >
                            {(control) => (
                                <Input
                                    {...control}
                                    type="email"
                                    name="email"
                                    value={email}
                                    autoComplete="username"
                                    readOnly
                                />
                            )}
                        </FormField>

                        <FormField
                            id="password"
                            label="Contraseña"
                            error={errors.password}
                        >
                            {(control) => (
                                <PasswordInput
                                    {...control}
                                    name="password"
                                    autoComplete="new-password"
                                    autoFocus
                                    required
                                    passwordrules={passwordRules}
                                />
                            )}
                        </FormField>

                        <FormField
                            id="password_confirmation"
                            label="Confirmar contraseña"
                            error={errors.password_confirmation}
                        >
                            {(control) => (
                                <PasswordInput
                                    {...control}
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                    passwordrules={passwordRules}
                                />
                            )}
                        </FormField>

                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            disabled={processing}
                            data-test="accept-invitation-button"
                        >
                            {processing && <Spinner />}
                            Crear contraseña y activar cuenta
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

AcceptInvitation.layout = {
    title: 'Crea tu contraseña',
    description:
        'Activa tu cuenta en el sistema de gestión de la clínica eligiendo una contraseña segura.',
};
