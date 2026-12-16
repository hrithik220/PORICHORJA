import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, ErrorBanner, Field, inputClass } from '../../Components/ui';

export default function AdminClinics({ clinics }) {
    const t = useTranslations(usePage().props.locale);
    const { flash } = usePage().props;
    const [showCreate, setShowCreate] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        code: '',
        address: '',
        district: '',
        contact_phone: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/admin/clinics', {
            onSuccess: () => {
                reset();
                setShowCreate(false);
            },
        });
    }

    return (
        <Layout title={t('admin.manage_clinics')}>
            <Head title={t('admin.manage_clinics')} />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {flash.success}
                </div>
            ) : null}

            <Card
                title={t('admin.manage_clinics')}
                action={<Button onClick={() => setShowCreate((v) => !v)}>{t('admin.create_clinic')}</Button>}
            >
                {showCreate ? (
                    <form onSubmit={submit} className="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <ErrorBanner message={errors.name || errors.code} />

                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            <Field label={t('patient.clinic')} required error={errors.name}>
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label="Code" required error={errors.code} hint="Short unique identifier, e.g. CLN-DHK-002">
                                <input
                                    className={inputClass}
                                    value={data.code}
                                    onChange={(e) => setData('code', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label={t('patient.clinic')} error={errors.address}>
                                <input
                                    className={inputClass}
                                    value={data.address}
                                    onChange={(e) => setData('address', e.target.value)}
                                />
                            </Field>

                            <Field label="District" error={errors.district}>
                                <input
                                    className={inputClass}
                                    value={data.district}
                                    onChange={(e) => setData('district', e.target.value)}
                                />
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
                                <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                <th className="py-2 pr-3">Code</th>
                                <th className="py-2 pr-3">District</th>
                                <th className="py-2 pr-3">{t('dashboard.patients_count')}</th>
                                <th className="py-2 pr-3">{t('nav.devices')}</th>
                                <th className="py-2">{t('dashboard.measurements_count')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {clinics.map((clinic) => (
                                <tr key={clinic.id}>
                                    <td className="py-2 pr-3 font-medium text-slate-800">{clinic.name}</td>
                                    <td className="py-2 pr-3 text-slate-600">{clinic.code}</td>
                                    <td className="py-2 pr-3 text-slate-600">{clinic.district ?? '—'}</td>
                                    <td className="py-2 pr-3 text-slate-600">{clinic.patients_count}</td>
                                    <td className="py-2 pr-3 text-slate-600">{clinic.devices_count}</td>
                                    <td className="py-2 text-slate-600">{clinic.sessions_count}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>
        </Layout>
    );
}
