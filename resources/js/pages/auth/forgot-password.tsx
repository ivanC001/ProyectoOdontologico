import { Form, Head } from '@inertiajs/react';
import FormField from '@/components/shared/form-field';
import StatusMessage from '@/components/shared/status-message';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Recuperar contraseña" />

            {status && <StatusMessage>{status}</StatusMessage>}

            <div className="space-y-6">
                <Form {...email.form()} className="grid gap-6">
                    {({ processing, errors }) => (
                        <>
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
                                        required
                                        autoComplete="email"
                                        autoFocus
                                        placeholder="nombre@ejemplo.com"
                                    />
                                )}
                            </FormField>

                            <Button
                                className="w-full"
                                size="lg"
                                disabled={processing}
                                data-test="email-password-reset-link-button"
                            >
                                {processing && <Spinner />}
                                Enviar enlace de recuperación
                            </Button>
                        </>
                    )}
                </Form>

                <p className="text-center text-sm text-muted-foreground">
                    ¿La recordaste?{' '}
                    <TextLink href={login()}>Volver a iniciar sesión</TextLink>
                </p>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Recuperar contraseña',
    description:
        'Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.',
};
