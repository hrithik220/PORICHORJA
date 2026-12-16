import { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, EmptyState, ErrorBanner, Field, inputClass } from '../../Components/ui';

export default function OperatorPatients({ patients, filters }) {
    const t = useTranslations(usePage().props.locale);
    const { flash } = usePage().props;
    const [showCreate, setShowCreate] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        full_name: '',
        phone: '',
        age: '',
        gender: '',
        blood_group: '',
        address: '',
    });

    const [query, setQuery] = useState(filters.q || '');

    function submit(e) {
        e.preventDefault();
        post('/operator/patients', {
            onSuccess: () => {
                reset();
                setShowCreate(false);
            },
        });
    }

    function search(e) {
        e.preventDefault();
        const params = new URLSearchParams();
        if (query) params.set('q', query);
        window.location.href = `/operator/patients?${params.toString()}`;
    }

    return (
        <Layout title={t('patient.title')}>
            <Head title={t('patient.title')} />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {flash.success}
                </div>
            ) : null}
            {flash?.error ? (
                <div className="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {flash.error}
                </div>
            ) : null}

            <Card
                title={t('patient.title')}
                action={
                    <Button onClick={() => setShowCreate((v) => !v)}>
                        {t('patient.register')}
                    </Button>
                }
            >
                {showCreate ? (
                    <form onSubmit={submit} className="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <ErrorBanner message={errors.full_name} />

                        <div className="mt-3 grid gap-3 sm:grid-cols-3">
                            <Field label={t('patient.name')} required error={errors.full_name}>
                                <input
                                    className={inputClass}
                                    value={data.full_name}
                                    onChange={(e) => setData('full_name', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label={t('patient.phone')} error={errors.phone}>
                                <input
                                    className={inputClass}
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                />
                            </Field>

                            <Field label={t('patient.age')} error={errors.age}>
                                <input
                                    type="number"
                                    min="0"
                                    max="130"
                                    className={inputClass}
                                    value={data.age}
                                    onChange={(e) => setData('age', e.target.value)}
                                />
                            </Field>

                            <Field label={t('patient.gender')} error={errors.gender}>
                                <select
                                    className={inputClass}
                                    value={data.gender}
                                    onChange={(e) => setData('gender', e.target.value)}
                                >
                                    <option value="">{t('common.none')}</option>
                                    <option value="female">female</option>
                                    <option value="male">male</option>
                                    <option value="other">other</option>
                                </select>
                            </Field>

                            <Field label={t('patient.blood_group')} error={errors.blood_group}>
                                <input
                                    className={inputClass}
                                    placeholder="A+"
                                    value={data.blood_group}
                                    onChange={(e) => setData('blood_group', e.target.value)}
                                />
                            </Field>

                            <Field label={t('common.all')} error={errors.address}>
                                <input
                                    className={inputClass}
                                    value={data.address}
                                    onChange={(e) => setData('address', e.target.value)}
                                />
                            </Field>
                        </div>

                        <div className="mt-4 flex gap-2">
                            <Button type="submit" disabled={processing}>
                                {processing ? t('common.loading') : t('common.create')}
                            </Button>
                            <Button variant="secondary" onClick={() => setShowCreate(false)}>
                                {t('common.cancel')}
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form onSubmit={search} className="mb-4 flex gap-2">
                    <input
                        className={`${inputClass} max-w-sm`}
                        placeholder={t('patient.search')}
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                    />
                    <Button type="submit" variant="secondary">
                        {t('common.save')}
                    </Button>
                </form>

                {patients.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="py-2 pr-3">{t('patient.code')}</th>
                                    <th className="py-2 pr-3">{t('patient.name')}</th>
                                    <th className="py-2 pr-3">{t('patient.age')}</th>
                                    <th className="py-2 pr-3">{t('patient.phone')}</th>
                                    <th className="py-2 pr-3">{t('consent.title')}</th>
                                    <th className="py-2 pr-3">{t('dashboard.measurements_count')}</th>
                                    <th className="py-2">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {patients.map((patient) => (
                                    <tr key={patient.id}>
                                        <td className="py-2 pr-3 font-mono text-xs text-slate-600">
                                            {patient.patient_code}
                                        </td>
                                        <td className="py-2 pr-3 font-medium text-slate-800">
                                            <Link
                                                href={`/operator/patients/${patient.id}`}
                                                className="hover:text-brand-700"
                                            >
                                                {patient.full_name}
                                            </Link>
                                        </td>
                                        <td className="py-2 pr-3 text-slate-600">{patient.age ?? '—'}</td>
                                        <td className="py-2 pr-3 text-slate-600">{patient.phone ?? '—'}</td>
                                        <td className="py-2 pr-3">
                                            <span
                                                className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${
                                                    patient.consent_active
                                                        ? 'bg-emerald-50 text-emerald-700'
                                                        : 'bg-amber-50 text-amber-800'
                                                }`}
                                            >
                                                {patient.consent_active
                                                    ? t('consent.active')
                                                    : t('consent.none')}
                                            </span>
                                        </td>
                                        <td className="py-2 pr-3 text-slate-600">
                                            {patient.sessions_count}
                                        </td>
                                        <td className="py-2">
                                            <Link
                                                href={`/operator/patients/${patient.id}`}
                                                className="text-sm font-medium text-brand-700 hover:underline"
                                            >
                                                {t('patient.view')}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <EmptyState message={t('common.none')} />
                )}

                <div className="mt-4 text-sm text-slate-500">
                    {patients.total ?? patients.length} total
                </div>
            </Card>
        </Layout>
    );
}
