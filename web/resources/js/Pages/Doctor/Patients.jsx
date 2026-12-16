import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, EmptyState } from '../../Components/ui';

export default function DoctorPatients({ patients, filters }) {
    const t = useTranslations(usePage().props.locale);

    return (
        <Layout title={t('doctor.patient_list')}>
            <Head title={t('doctor.patient_list')} />

            <Card title={t('doctor.patient_list')}>
                {patients.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="py-2 pr-3">{t('patient.code')}</th>
                                    <th className="py-2 pr-3">{t('patient.name')}</th>
                                    <th className="py-2 pr-3">{t('patient.age')}</th>
                                    <th className="py-2 pr-3">{t('patient.gender')}</th>
                                    <th className="py-2 pr-3">{t('dashboard.measurements_count')}</th>
                                    <th className="py-2">{t('nav.flagged')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {patients.map((patient) => (
                                    <tr key={patient.id}>
                                        <td className="py-2 pr-3 font-mono text-xs text-slate-600">
                                            {patient.patient_code}
                                        </td>
                                        <td className="py-2 pr-3 font-medium text-slate-800">
                                            {patient.full_name}
                                        </td>
                                        <td className="py-2 pr-3 text-slate-600">{patient.age ?? '—'}</td>
                                        <td className="py-2 pr-3 text-slate-600">{patient.gender ?? '—'}</td>
                                        <td className="py-2 pr-3 text-slate-600">
                                            {patient.sessions_count}
                                        </td>
                                        <td className="py-2">
                                            {patient.flagged_sessions_count > 0 ? (
                                                <span className="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">
                                                    {patient.flagged_sessions_count}
                                                </span>
                                            ) : (
                                                <span className="text-xs text-slate-400">0</span>
                                            )}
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
