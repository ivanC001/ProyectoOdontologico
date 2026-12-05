import { Form, Head } from '@inertiajs/react';
import PasswordInput from '@/components/password-input';
import FormField from '@/components/shared/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Restablecer contraseña" />

            <Form
                {...update.form()}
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
                                    autoComplete="email"
                                    value={email}
                                    readOnly
                                />
                            )}
                        </FormField>

                        <FormField
                            id="password"
                            label="Nueva contraseña"
                            error={errors.password}
                        >
                            {(control) => (
                                <PasswordInput
                                    {...control}
                                    name="password"
                                    autoComplete="new-password"
                                    autoFocus
                                    placeholder="Nueva contraseña"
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
                                    placeholder="Repite la nueva contraseña"
                                    passwordrules={passwordRules}
                                />
                            )}
                        </FormField>

                        <Button
                            type="submit"
                            className="w-full"
                            size="lg"
                            disabled={processing}
                            data-test="reset-password-button"
                        >
                            {processing && <Spinner />}
                            Restablecer contraseña
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    title: 'Restablecer contraseña',
    description: 'Elige una nueva contraseña para tu cuenta.',
};
