import { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, EmptyState, OutcomeBadge, StatCard } from '../../Components/ui';
import TrendChart, { UNITS } from '../../Components/TrendChart';

const PARAMETER_ORDER = [
    'systolic_bp',
    'diastolic_bp',
    'pulse_rate',
    'blood_glucose',
    'spo2',
    'body_temperature',
    'respiration_rate',
];

export default function PatientDashboard({ patient, sessions, latestReadings, trends }) {
    const t = useTranslations(usePage().props.locale);
    const [selected, setSelected] = useState('systolic_bp');

    if (!patient) {
        return (
            <Layout title={t('dashboard.title')}>
                <Head title={t('dashboard.title')} />
                <Card title={t('dashboard.title')}>
                    <EmptyState message={t('dashboard.no_readings_yet')} />
                </Card>
            </Layout>
        );
    }

    const byParameter = Object.fromEntries(
        (latestReadings || []).map((r) => [r.parameter, r]),
    );

    const trendByParameter = Object.fromEntries(
        (trends || []).map((s) => [s.parameter, s.points]),
    );

    const latestSession = sessions?.data?.[0];

    return (
        <Layout title={t('dashboard.title')}>
            <Head title={t('dashboard.title')} />

            <div className="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 className="text-base font-semibold text-slate-900">{patient.full_name}</h2>
                <p className="mt-0.5 text-sm text-slate-500">
                    {patient.patient_code}
                    {patient.age ? ` · ${patient.age} yrs` : ''}
                    {patient.gender ? ` · ${patient.gender}` : ''}
                </p>
            </div>

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard label={t('dashboard.measurements_count')} value={sessions?.total ?? 0} />
                <StatCard
                    label={t('session.outcome')}
                    value={latestSession ? t(`outcome.${latestSession.outcome}`) : '—'}
                    tone={
                        latestSession?.outcome === 'high_risk'
                            ? 'danger'
                            : latestSession?.outcome === 'borderline'
                              ? 'warning'
                              : 'default'
                    }
                />
                <StatCard
                    label={t('dashboard.flagged_count')}
                    value={
                        (sessions?.data || []).filter((s) => s.flagged_count > 0).length
                    }
                    tone="warning"
                />
                <StatCard label={t('param.systolic_bp')} value={byParameter.systolic_bp ? `${byParameter.systolic_bp.value}` : '—'} />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <Card title={t('dashboard.latest_readings')}>
                    {latestReadings && latestReadings.length ? (
                        <ul className="divide-y divide-slate-100">
                            {PARAMETER_ORDER.map((key) => {
                                const row = byParameter[key];
                                return (
                                    <li key={key} className="flex items-center justify-between gap-3 py-2">
                                        <span className="text-sm text-slate-700">{t(`param.${key}`)}</span>
                                        <span className="text-sm font-medium text-slate-900">
                                            {row ? `${row.value} ${UNITS[key]}` : '—'}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                    ) : (
                        <EmptyState message={t('dashboard.no_readings_yet')} />
                    )}
                </Card>

                <Card title={t('reading.trend')}>
                    <div className="mb-3 flex flex-wrap gap-1">
                        {PARAMETER_ORDER.map((key) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => setSelected(key)}
                                className={`rounded-lg px-2 py-1 text-xs font-medium transition ${
                                    selected === key
                                        ? 'bg-brand-600 text-white'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                }`}
                            >
                                {t(`param.${key}`)}
                            </button>
                        ))}
                    </div>

                    <TrendChart
                        parameter={selected}
                        points={trendByParameter[selected] || []}
                    />
                </Card>
            </div>

            <div className="mt-6">
                <Card title={t('dashboard.recent_measurements')}>
                    {sessions?.data?.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('session.recorded_at')}</th>
                                        <th className="py-2 pr-3">{t('session.device')}</th>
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
                                            <td className="py-2 pr-3">
                                                <OutcomeBadge
                                                    outcome={session.outcome}
                                                    label={t(`outcome.${session.outcome}`)}
                                                />
                                            </td>
                                            <td className="py-2">
                                                <Link
                                                    href={`/sessions/${session.id}`}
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
                        <EmptyState message={t('dashboard.no_readings_yet')} />
                    )}
                </Card>
            </div>
        </Layout>
    );
}
