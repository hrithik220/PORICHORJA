import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, EmptyState, OutcomeBadge } from '../../Components/ui';

export default function PatientSessions({ patient, sessions }) {
    const t = useTranslations(usePage().props.locale);

    return (
        <Layout title={t('session.title')}>
            <Head title={t('session.title')} />

            <Card title={t('session.title')}>
                {sessions?.data?.length ? (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th className="py-2 pr-3">{t('session.recorded_at')}</th>
                                    <th className="py-2 pr-3">{t('session.device')}</th>
                                    <th className="py-2 pr-3">{t('session.status')}</th>
                                    <th className="py-2 pr-3">{t('session.outcome')}</th>
                                    <th className="py-2">{t('common.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {sessions.data.map((session) => (
                                    <tr key={session.id}>
                                        <td className="py-2 pr-3 text-slate-600">
                                            {session.completed_at
                                                ? new Date(session.completed_at).toLocaleString()
                                                : session.created_at
                                                  ? new Date(session.created_at).toLocaleString()
                                                  : '—'}
                                        </td>
                                        <td className="py-2 pr-3 text-slate-600">
                                            {session.device_name ?? '—'}
                                        </td>
                                        <td className="py-2 pr-3 text-slate-600">
                                            {t(`session.${session.status}`)}
                                        </td>
                                        <td className="py-2 pr-3">
                                            <OutcomeBadge
                                                outcome={session.outcome}
                                                label={t(`outcome.${session.outcome}`)}
                                            />
                                        </td>
                                        <td className="py-2">
                                            <div className="flex gap-3">
                                                <Link
                                                    href={`/sessions/${session.id}`}
                                                    className="text-sm font-medium text-brand-700 hover:underline"
                                                >
                                                    {t('patient.view')}
                                                </Link>
                                                <a
                                                    href={`/sessions/${session.id}/report`}
                                                    className="text-sm font-medium text-slate-600 hover:underline"
                                                >
                                                    {t('report.download')}
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <EmptyState message={t('dashboard.no_readings_yet')} />
                )}

                <div className="mt-4 text-sm text-slate-500">
                    {sessions?.total ?? 0} total
                </div>
            </Card>
        </Layout>
    );
}
