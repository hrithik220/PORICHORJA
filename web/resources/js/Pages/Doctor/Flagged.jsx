import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, EmptyState, OutcomeBadge } from '../../Components/ui';

export default function DoctorFlagged({ sessions }) {
    const t = useTranslations(usePage().props.locale);

    return (
        <Layout title={t('doctor.flagged_readings')}>
            <Head title={t('doctor.flagged_readings')} />

            {sessions.length ? (
                <div className="space-y-4">
                    {sessions.map((session) => (
                        <Card key={session.id}>
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <Link
                                        href={`/sessions/${session.id}`}
                                        className="text-base font-semibold text-slate-900 hover:text-brand-700"
                                    >
                                        {session.patient_name}
                                    </Link>
                                    <p className="mt-0.5 text-xs text-slate-500">
                                        {session.patient_code}
                                        {session.patient_age ? ` · ${session.patient_age} yrs` : ''}
                                        {session.device_name ? ` · ${session.device_name}` : ''}
                                        {session.created_at
                                            ? ` · ${new Date(session.created_at).toLocaleString()}`
                                            : ''}
                                    </p>
                                </div>

                                <OutcomeBadge
                                    outcome={session.outcome}
                                    label={t(`outcome.${session.outcome}`)}
                                    size="lg"
                                />
                            </div>

                            {session.flagged_parameters.length ? (
                                <div className="mt-3 overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="text-xs uppercase tracking-wide text-slate-500">
                                            <tr>
                                                <th className="py-2 pr-3">{t('reading.parameter')}</th>
                                                <th className="py-2 pr-3">{t('reading.value')}</th>
                                                <th className="py-2 pr-3">{t('reading.normal_range')}</th>
                                                <th className="py-2">{t('reading.status')}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {session.flagged_parameters.map((param) => (
                                                <tr key={param.parameter}>
                                                    <td className="py-2 pr-3 text-slate-700">
                                                        {t(`param.${param.parameter}`)}
                                                    </td>
                                                    <td className="py-2 pr-3 font-medium text-slate-900">
                                                        {param.value} {param.unit}
                                                    </td>
                                                    <td className="py-2 pr-3 text-slate-600">
                                                        {param.normal_low}–{param.normal_high} {param.unit}
                                                    </td>
                                                    <td className="py-2">
                                                        <OutcomeBadge
                                                            outcome={param.status}
                                                            label={t(`outcome.${param.status}`)}
                                                        />
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ) : (
                                <p className="mt-2 text-sm text-slate-500">{t('common.none')}</p>
                            )}

                            <div className="mt-3 flex gap-2">
                                <Link
                                    href={`/sessions/${session.id}`}
                                    className="text-sm font-medium text-brand-700 hover:underline"
                                >
                                    {t('patient.view')}
                                </Link>
                            </div>
                        </Card>
                    ))}
                </div>
            ) : (
                <Card title={t('doctor.flagged_readings')}>
                    <EmptyState message={t('common.none')} />
                </Card>
            )}

            <div className="mt-4 text-sm text-slate-500">
                {sessions.total ?? sessions.length} total
            </div>
        </Layout>
    );
}
