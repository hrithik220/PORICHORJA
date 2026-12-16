import { Head, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, OutcomeBadge, StatCard } from '../../Components/ui';

export default function AdminUsage({ summary, outcomes, byClinic, recentPayments }) {
    const t = useTranslations(usePage().props.locale);

    const total = outcomes.normal + outcomes.borderline + outcomes.high_risk;

    return (
        <Layout title={t('admin.usage_revenue')}>
            <Head title={t('admin.usage_revenue')} />

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard label={t('admin.total_measurements')} value={summary.total_measurements} />
                <StatCard
                    label={t('admin.total_revenue')}
                    value={`৳ ${Number(summary.total_revenue).toFixed(2)}`}
                    tone="success"
                />
                <StatCard label={t('admin.paid_sessions')} value={summary.paid_sessions} />
                <StatCard
                    label={t('common.amount_tk')}
                    value={`৳ ${Number(summary.average_per_session).toFixed(2)}`}
                    detail="Average per paid session"
                />
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <Card title={t('session.outcome')}>
                    <ul className="space-y-3">
                        {[
                            { key: 'normal', count: outcomes.normal, tone: 'success' },
                            { key: 'borderline', count: outcomes.borderline, tone: 'warning' },
                            { key: 'high_risk', count: outcomes.high_risk, tone: 'danger' },
                        ].map((row) => {
                            const pct = total > 0 ? Math.round((row.count / total) * 100) : 0;
                            const barColor = {
                                success: 'bg-emerald-500',
                                warning: 'bg-amber-500',
                                danger: 'bg-rose-500',
                            }[row.tone];
                            return (
                                <li key={row.key}>
                                    <div className="flex items-center justify-between text-sm">
                                        <span className="text-slate-700">{t(`outcome.${row.key}`)}</span>
                                        <span className="font-medium text-slate-900">
                                            {row.count} ({pct}%)
                                        </span>
                                    </div>
                                    <div className="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            className={`h-full rounded-full ${barColor}`}
                                            style={{ width: `${pct}%` }}
                                        />
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                    <p className="mt-4 text-xs text-slate-500">{t('report.disclaimer')}</p>
                </Card>

                <Card title={t('patient.clinic')}>
                    {byClinic.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                        <th className="py-2 pr-3">{t('dashboard.measurements_count')}</th>
                                        <th className="py-2">{t('dashboard.revenue')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {byClinic.map((row) => (
                                        <tr key={row.clinic_id}>
                                            <td className="py-2 pr-3 text-slate-700">
                                                {row.clinic_name}
                                                <span className="ml-2 text-xs text-slate-400">
                                                    {row.clinic_code}
                                                </span>
                                            </td>
                                            <td className="py-2 pr-3 text-slate-600">{row.sessions}</td>
                                            <td className="py-2 font-medium text-slate-900">
                                                ৳ {Number(row.revenue).toFixed(2)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="text-sm text-slate-500">{t('common.none')}</p>
                    )}
                </Card>
            </div>

            <div className="mt-6">
                <Card title={t('payment.title')}>
                    {recentPayments.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('patient.name')}</th>
                                        <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                        <th className="py-2 pr-3">{t('payment.amount')}</th>
                                        <th className="py-2 pr-3">{t('payment.method')}</th>
                                        <th className="py-2">{t('payment.paid_at')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {recentPayments.map((p) => (
                                        <tr key={p.id}>
                                            <td className="py-2 pr-3 text-slate-700">
                                                {p.patient_name}
                                                <span className="ml-2 text-xs text-slate-400">
                                                    {p.patient_code}
                                                </span>
                                            </td>
                                            <td className="py-2 pr-3 text-slate-600">{p.clinic_name}</td>
                                            <td className="py-2 pr-3 font-medium text-slate-900">
                                                ৳ {Number(p.amount).toFixed(2)}
                                            </td>
                                            <td className="py-2 pr-3 text-slate-600">{p.method}</td>
                                            <td className="py-2 text-slate-500">
                                                {p.paid_at ? new Date(p.paid_at).toLocaleString() : '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="text-sm text-slate-500">{t('common.none')}</p>
                    )}
                </Card>
            </div>
        </Layout>
    );
}
