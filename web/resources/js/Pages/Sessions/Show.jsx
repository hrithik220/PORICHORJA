import { useCallback, useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, ErrorBanner, Field, OutcomeBadge, inputClass } from '../../Components/ui';
import usePolling from '../../Hooks/usePolling';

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
    const { auth, flash } = usePage().props;
    const isDoctor = auth?.user?.role === 'doctor';

    const noteForm = useForm({
        body: '',
        locale: 'en',
    });

    const rows = session.readings || [];
    const byParameter = Object.fromEntries(rows.map((r) => [r.parameter, r]));

    // Poll this session so readings appear as the device uploads them.
    const [live, setLive] = useState(null);

    const applyLive = useCallback((payload) => {
        if (!payload) return;
        setLive(payload);
    }, []);

    usePolling(`/live/session/${session.id}`, applyLive, 5000);

    const readings = live?.readings ?? rows;
    const byParameterLive = Object.fromEntries(readings.map((r) => [r.parameter, r]));
    const outcome = live?.outcome ?? session.screening_outcome ?? 'pending';
    const screeningError = live?.screening_error ?? session.screening_error;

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

    function submitNote(e) {
        e.preventDefault();
        noteForm.post(`/doctor/sessions/${session.id}/notes`, {
            onSuccess: () => noteForm.reset(),
        });
    }

    return (
        <Layout title={t('session.title')}>
            <Head title={`${t('session.title')} — ${session.patient.name}`} />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {flash.success}
                </div>
            ) : null}

            <div className="mb-4 flex flex-wrap gap-2">
                <a href={`/sessions/${session.id}/report`}>
                    <Button variant="secondary">{t('report.download')}</Button>
                </a>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <div className="space-y-4 lg:col-span-2">
                    <Card title={t('reading.parameter')}>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('reading.parameter')}</th>
                                        <th className="py-2 pr-3">{t('reading.value')}</th>
                                        <th className="py-2 pr-3">{t('reading.normal_range')}</th>
                                        <th className="py-2 pr-3">{t('reading.status')}</th>
                                        <th className="py-2">{t('reading.recorded_at')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {order.map((key) => {
                                        const row = byParameterLive[key];
                                        const status = statusFor(key);
                                        const normal = results?.results?.find(
                                            (r) => r.parameter === key,
                                        );
                                        return (
                                            <tr key={key}>
                                                <td className="py-2 pr-3 text-slate-700">
                                                    {t(`param.${key}`)}
                                                </td>
                                                <td className="py-2 pr-3 font-medium text-slate-900">
                                                    {row ? `${row.value} ${units[key]}` : '—'}
                                                </td>
                                                <td className="py-2 pr-3 text-slate-600">
                                                    {normal
                                                        ? `${normal.normal_low}–${normal.normal_high} ${units[key]}`
                                                        : '—'}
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

                    {isDoctor ? (
                        <Card title={t('doctor.add_note')}>
                            <ErrorBanner message={noteForm.errors.body} />

                            <form onSubmit={submitNote} className="space-y-3">
                                <Field label={t('doctor.notes')} error={noteForm.errors.body}>
                                    <textarea
                                        rows={3}
                                        className={inputClass}
                                        placeholder={t('doctor.note_placeholder')}
                                        value={noteForm.data.body}
                                        onChange={(e) => noteForm.setData('body', e.target.value)}
                                        required
                                    />
                                </Field>

                                <div className="flex items-end gap-3">
                                    <Field label={t('common.language')} error={noteForm.errors.locale}>
                                        <select
                                            className={inputClass}
                                            value={noteForm.data.locale}
                                            onChange={(e) => noteForm.setData('locale', e.target.value)}
                                        >
                                            <option value="en">English</option>
                                            <option value="bn">বাংলা</option>
                                        </select>
                                    </Field>

                                    <Button type="submit" disabled={noteForm.processing}>
                                        {noteForm.processing ? t('common.loading') : t('common.save')}
                                    </Button>
                                </div>
                            </form>
                        </Card>
                    ) : null}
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
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('session.device')}</dt>
                                <dd className="font-medium text-slate-900">
                                    {session.device?.name ?? '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">{t('session.operator')}</dt>
                                <dd className="font-medium text-slate-900">
                                    {session.operator ?? '—'}
                                </dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title={t('session.outcome')}>
                        <div className="space-y-2 text-sm">
                            <OutcomeBadge
                                outcome={outcome}
                                label={t(`outcome.${outcome}`)}
                                size="lg"
                            />
                            {screeningError ? (
                                <p className="text-xs text-rose-600">{screeningError}</p>
                            ) : null}
                            <p className="text-xs text-slate-500">{t('report.disclaimer')}</p>
                        </div>
                    </Card>
                </div>
            </div>
        </Layout>
    );
}
