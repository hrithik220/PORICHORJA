import { useEffect } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import { Button, ErrorBanner, Field, inputClass } from '../../Components/ui';

export default function Login() {
    const t = useTranslations(usePage().props.locale);
    const { auth, locale } = usePage().props;

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    useEffect(() => {
        return () => {
            reset('password');
        };
    }, []);

    function submit(e) {
        e.preventDefault();
        post('/login');
    }

    return (
        <>
            <Head title={t('auth.login')} />

            <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
                <div className="w-full max-w-sm">
                    <div className="mb-6 text-center">
                        <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-lg font-bold text-white">
                            P
                        </span>
                        <h1 className="mt-3 text-xl font-semibold text-slate-900">{t('app.name')}</h1>
                        <p className="mt-1 text-sm text-slate-500">{t('app.tagline')}</p>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                        <ErrorBanner message={errors.email} />

                        <form onSubmit={submit} className="mt-4 space-y-4">
                            <Field label={t('auth.email')} required error={errors.email}>
                                <input
                                    type="email"
                                    name="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    className={inputClass}
                                    autoComplete="username"
                                    required
                                    autoFocus
                                />
                            </Field>

                            <Field label={t('auth.password')} required error={errors.password}>
                                <input
                                    type="password"
                                    name="password"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    className={inputClass}
                                    autoComplete="current-password"
                                    required
                                />
                            </Field>

                            <label className="flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                />
                                {t('auth.remember_me')}
                            </label>

                            <Button type="submit" disabled={processing} className="w-full">
                                {processing ? t('common.loading') : t('auth.login')}
                            </Button>
                        </form>
                    </div>

                    {auth?.user ? (
                        <p className="mt-4 text-center text-sm text-slate-500">
                            {auth.user.name}
                        </p>
                    ) : null}
                </div>
            </div>
        </>
    );
}
