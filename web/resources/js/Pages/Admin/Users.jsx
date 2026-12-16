import { useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, ErrorBanner, Field, inputClass, selectClass } from '../../Components/ui';

const ROLES = ['admin', 'doctor', 'clinic_operator', 'patient'];

export default function AdminUsers({ users, clinics, filters }) {
    const t = useTranslations(usePage().props.locale);
    const { flash } = usePage().props;

    const [showCreate, setShowCreate] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        role: 'clinic_operator',
        clinic_id: '',
        phone: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/admin/users', {
            onSuccess: () => {
                reset();
                setShowCreate(false);
            },
        });
    }

    function toggleActive(user) {
        router.put(`/admin/users/${user.id}`, { is_active: !user.is_active });
    }

    return (
        <Layout title={t('admin.manage_users')}>
            <Head title={t('admin.manage_users')} />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {flash.success}
                </div>
            ) : null}

            <Card
                title={t('admin.manage_users')}
                action={
                    <Button onClick={() => setShowCreate((v) => !v)}>
                        {t('common.create')}
                    </Button>
                }
            >
                {showCreate ? (
                    <form onSubmit={submit} className="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <ErrorBanner message={errors.email || errors.name || errors.password} />

                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            <Field label={t('patient.name')} required error={errors.name}>
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label={t('auth.email')} required error={errors.email}>
                                <input
                                    type="email"
                                    className={inputClass}
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label={t('auth.password')} required error={errors.password} hint="At least 8 characters">
                                <input
                                    type="password"
                                    className={inputClass}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    minLength={8}
                                />
                            </Field>

                            <Field label={t('common.all')} error={errors.role}>
                                <select
                                    className={selectClass}
                                    value={data.role}
                                    onChange={(e) => setData('role', e.target.value)}
                                >
                                    {ROLES.map((role) => (
                                        <option key={role} value={role}>
                                            {t(`role.${role}`)}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field label={t('patient.clinic')} error={errors.clinic_id}>
                                <select
                                    className={selectClass}
                                    value={data.clinic_id}
                                    onChange={(e) => setData('clinic_id', e.target.value)}
                                >
                                    <option value="">{t('common.none')}</option>
                                    {clinics.map((clinic) => (
                                        <option key={clinic.id} value={clinic.id}>
                                            {clinic.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>

                        <div className="mt-4 flex gap-2">
                            <Button type="submit" disabled={processing}>
                                {processing ? t('common.loading') : t('common.save')}
                            </Button>
                            <Button variant="secondary" onClick={() => setShowCreate(false)}>
                                {t('common.cancel')}
                            </Button>
                        </div>
                    </form>
                ) : null}

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="py-2 pr-3">{t('patient.name')}</th>
                                <th className="py-2 pr-3">{t('auth.email')}</th>
                                <th className="py-2 pr-3">{t('common.all')}</th>
                                <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                <th className="py-2 pr-3">{t('admin.status')}</th>
                                <th className="py-2">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {users.map((user) => (
                                <tr key={user.id}>
                                    <td className="py-2 pr-3 font-medium text-slate-800">{user.name}</td>
                                    <td className="py-2 pr-3 text-slate-600">{user.email}</td>
                                    <td className="py-2 pr-3 text-slate-600">{t(`role.${user.role}`)}</td>
                                    <td className="py-2 pr-3 text-slate-600">{user.clinic_name ?? '—'}</td>
                                    <td className="py-2 pr-3">
                                        <span
                                            className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${
                                                user.is_active
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : 'bg-slate-100 text-slate-600'
                                            }`}
                                        >
                                            {user.is_active ? t('common.yes') : t('common.no')}
                                        </span>
                                    </td>
                                    <td className="py-2">
                                        <Button variant="secondary" onClick={() => toggleActive(user)}>
                                            {user.is_active ? t('consent.revoked') : t('consent.active')}
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="mt-4 text-sm text-slate-500">{users.total ?? users.length} total</div>
            </Card>
        </Layout>
    );
}
