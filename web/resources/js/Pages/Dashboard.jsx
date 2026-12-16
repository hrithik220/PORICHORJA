import { useCallback, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslations } from '../i18n';
import Layout from '../Components/Layout';
import { Card, OutcomeBadge, StatCard, EmptyState } from '../Components/ui';
import usePolling from '../Hooks/usePolling';

export default function Dashboard({ stats, recentSessions, latestReadings }) {
    const t = useTranslations(usePage().props.locale);
    const { auth } = usePage().props;
    const role = auth?.user?.role;

    // Live updates: poll the dashboard endpoint and merge new sessions in.
    const [liveSessions, setLiveSessions] = useState(recentSessions);

    const applyLive = useCallback((payload) => {
        if (!payload?.sessions) return;
        setLiveSessions(payload.sessions);
    }, []);

    usePolling('/live/dashboard', applyLive, 8000);

    const parameterOrder = [
        'systolic_bp',
        'diastolic_bp',
        'pulse_rate',
        'blood_glucose',
        'spo2',
        'body_temperature',
        'respiration_rate',
    ];

    const units = {
        systolic_bp: 'mmHg',
        diastolic_bp: 'mmHg',
        pulse_rate: 'bpm',
        blood_glucose: 'mg/dL',
        spo2: '%',
        body_temperature: '°C',
        respiration_rate: 'breaths/min',
    };

    const byParameter = Object.fromEntries(
        (latestReadings || []).map((r) => [r.parameter, r]),
    );

    return (
        <Layout title={t('dashboard.title')}>
            <Head title={t('dashboard.title')} />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard label={t('dashboard.patients_count')} value={stats.patients} />
                <StatCard
                    label={t('dashboard.measurements_count')}
                    value={stats.measurements}
                />
                <StatCard
                    label={t('dashboard.flagged_count')}
                    value={stats.flagged}
                    tone={stats.flagged > 0 ? 'warning' : 'default'}
                />
                <StatCard
                    label={t('dashboard.revenue')}
                    value={`৳ ${Number(stats.revenue).toFixed(2)}`}
                    tone="success"
                />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <Card title={t('dashboard.latest_readings')}>
                    {latestReadings && latestReadings.length ? (
                        <ul className="divide-y divide-slate-100">
                            {parameterOrder.map((key) => {
                                const row = byParameter[key];
                                return (
                                    <li
                                        key={key}
                                        className="flex items-center justify-between gap-3 py-2"
                                    >
                                        <span className="text-sm text-slate-700">
                                            {t(`param.${key}`)}
                                        </span>
                                        <span className="text-sm font-medium text-slate-900">
                                            {row ? `${row.value} ${units[key]}` : '—'}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    ) : (
                        <EmptyState message={t('dashboard.no_readings_yet')} />
                    )}
                </Card>

                <Card title={t('dashboard.recent_measurements')}>
                    {liveSessions && liveSessions.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('patient.name')}</th>
                                        <th className="py-2 pr-3">{t('session.outcome')}</th>
                                        <th className="py-2">{t('session.recorded_at')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {liveSessions.map((session) => (
                                        <tr key={session.id}>
                                            <td className="py-2 pr-3">
                                                <Link
                                                    href={`/sessions/${session.id}`}
                                                    className="font-medium text-slate-800 hover:text-brand-700"
                                                >
                                                    {session.patient_name}
                                                </Link>
                                                <span className="ml-2 text-xs text-slate-400">
                                                    {session.patient_code}
                                                </span>
                                            </td>
                                            <td className="py-2 pr-3">
                                                <OutcomeBadge
                                                    outcome={session.outcome}
                                                    label={t(`outcome.${session.outcome}`)}
                                                />
                                            </td>
                                            <td className="py-2 text-slate-500">
                                                {session.created_at
                                                    ? new Date(session.created_at).toLocaleString()
                                                    : '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <EmptyState message={t('dashboard.no_readings_yet')} />
                    )}
                </Card>
            </div>
        </Layout>
    );
}
