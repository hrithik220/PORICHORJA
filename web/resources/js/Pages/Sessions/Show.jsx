import { Head, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, OutcomeBadge } from '../../Components/ui';

const units = {
    systolic_bp: 'mmHg',
    diastolic_bp: 'mmHg',
    pulse_rate: 'bpm',
    blood_glucose: 'mg/dL',
    spo2: '%',
    body_temperature: '°C',
    respiration_rate: 'breaths/min',
};

export default function SessionShow({ session }) {
    const t = useTranslations(usePage().props.locale);

    const rows = session.readings || [];
    const byParameter = Object.fromEntries(rows.map((r) => [r.parameter, r]));

    const order = [
        'systolic_bp',
        'diastolic_bp',
        'pulse_rate',
        'blood_glucose',
        'spo2',
        'body_temperature',
        'respiration_rate',
    ];

    const results = session.screening_results || {};
    const statusFor = (key) =>
        results?.results?.find((r) => r.parameter === key)?.status || 'normal';

    return (
        <Layout title={t('session.title')}>
            <Head title={`${t('session.title')} — ${session.patient.name}`} />

            <div className="grid gap-4 lg:grid-cols-3">
                <div className="lg:col-span-2">
                    <Card title={t('reading.parameter')}>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('reading.parameter')}</th>
                                        <th className="py-2 pr-3">{t('reading.value')}</th>
                                        <th className="py-2 pr-3">{t('reading.status')}</th>
                                        <th className="py-2">{t('reading.recorded_at')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {order.map((key) => {
                                        const row = byParameter[key];
                                        const status = statusFor(key);
                                        return (
                                            <tr key={key}>
                                                <td className="py-2 pr-3 text-slate-700">
                                                    {t(`param.${key}`)}
                                                </td>
                                                <td className="py-2 pr-3 font-medium text-slate-900">
                                                    {row ? `${row.value} ${units[key]}` : '—'}
                                                </td>
                                                <td className="py-2 pr-3">
                                                    <OutcomeBadge
                                                        outcome={status}
                                                        label={t(`outcome.${status}`)}
                                                    />
                                                </td>
                                                <td className="py-2 text-slate-500">
                                                    {row?.recorded_at
                                                        ? new Date(row.recorded_at).toLocaleString()
                                                        : '—'}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                </div>

                <div className="space-y-4">
                    <Card title={t('patient.view')}>
                        <dl className="space-y-2 text-sm">
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('patient.name')}</dt>
                                <dd className="font-medium text-slate-900">{session.patient.name}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('patient.code')}</dt>
                                <dd className="font-medium text-slate-900">{session.patient.code}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('patient.age')}</dt>
                                <dd className="font-medium text-slate-900">
                                    {session.patient.age ?? '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('patient.blood_group')}</dt>
                                <dd className="font-medium text-slate-900">
                                    {session.patient.blood_group ?? '—'}
                                </dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title={t('session.outcome')}>
                        <div className="space-y-2 text-sm">
                            <OutcomeBadge
                                outcome={session.outcome}
                                label={t(`outcome.${session.outcome}`)}
                                size="lg"
                            />
                            {session.screening_error ? (
                                <p className="text-xs text-rose-600">{session.screening_error}</p>
                            ) : null}
                            <p className="text-xs text-slate-500">
                                {t('report.disclaimer')}
                            </p>
                        </div>
                    </Card>
                </div>
            </div>
        </Layout>
    );
}
