// Components
import { Form, Head } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Trans } from '@/components/trans';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { t } from '@/lib/i18n';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Forgot password')} />

            <div className="space-y-6">
                <Form {...email.form()}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="email"
                                    autoFocus
                                    placeholder={t('email@example.com')}
                                />

                                <InputError message={errors.email} />
                            </div>

                            <div className="my-6 flex items-center justify-start">
                                <Button
                                    className="relative w-full"
                                    disabled={processing}
                                    data-test="email-password-reset-link-button"
                                >
                                    {processing && (
                                        <LoaderCircle className="absolute left-3 h-4 w-4 animate-spin" />
                                    )}
                                    {t('Email password reset link')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <div className="space-x-1 text-center text-sm text-muted-foreground">
                    <Trans
                        text={t('Or, return to :link')}
                        values={{
                            link: (
                                <TextLink href={login()}>
                                    {t('log in')}
                                </TextLink>
                            ),
                        }}
                    />
                </div>
            </div>

            {/* Under the form, as on the login page: shown after a submit, it
                must not push the button down under the pointer. */}
            {status && (
                <div className="mt-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

ForgotPassword.layout = {
    title: t('Forgot password'),
    description: t('Enter your email to receive a password reset link'),
};
