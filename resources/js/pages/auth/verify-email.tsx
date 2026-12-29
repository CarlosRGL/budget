// Components
import { Form, Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Email verification')} />

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing} variant="secondary">
                            {/* The spinner covers the label, so the button
                                keeps its width. */}
                            <span className="inline-grid place-items-center">
                                <span
                                    className={cn(
                                        '[grid-area:1/1]',
                                        processing && 'invisible',
                                    )}
                                >
                                    {t('Resend verification email')}
                                </span>
                                {processing && (
                                    <Spinner className="[grid-area:1/1]" />
                                )}
                            </span>
                        </Button>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            {t('Log out')}
                        </TextLink>
                    </>
                )}
            </Form>

            {/* Under the form: shown after "Resend", it must not push the
                button down under the pointer. */}
            {status === 'verification-link-sent' && (
                <div className="mt-4 text-center text-sm font-medium text-green-600">
                    {t(
                        'A new verification link has been sent to the email address you provided during registration.',
                    )}
                </div>
            )}
        </>
    );
}

VerifyEmail.layout = {
    title: t('Email verification'),
    description: t(
        'Please verify your email address by clicking on the link we just emailed to you.',
    ),
};
