import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, EmptyState, ErrorBanner, Field, StatCard, inputClass } from '../../Components/ui';

const STATUSES = ['pending', 'paid', 'failed', 'refunded'];

const STATUS_TONES = {
    paid: 'bg-emerald-50 text-emerald-700',
    pending: 'bg-amber-50 text-amber-800',
    failed: 'bg-rose-50 text-rose-700',
    refunded: 'bg-slate-100 text-slate-600',
};

export default function BillingIndex({ payments, pricePerSession, summary, filters }) {
    const t = useTranslations(usePage().props.locale);
    const { auth, flash } = usePage().props;
    const [showForm, setShowForm] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        measurement_session_id: '',
        method: 'cash',
        status: 'paid',
    });

    const canRecord = auth?.user?.role === 'clinic_operator' || auth?.user?.role === 'admin';

    function submit(e) {
        e.preventDefault();
        post('/billing', {
            onSuccess: () => {
                reset();
                setShowForm(false);
            },
        });
    }

    return (
        <Layout title={t('payment.title')}>
            <Head title={t('payment.title')} />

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

            <div className="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {t('common.demo_notice')} · {t('common.amount_tk')}: {pricePerSession}
            </div>

            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <StatCard label={t('admin.paid_sessions')} value={summary.collected.toFixed(2)} tone="success" />
                <StatCard label={t('admin.total_measurements')} value={summary.total} />
                <StatCard label={t('payment.pending')} value={summary.pending} tone="warning" />
                <StatCard label={t('common.amount_tk')} value={pricePerSession} />
            </div>

            <div className="mt-6">
                <Card
                    title={t('payment.title')}
                    action={
                        canRecord ? (
                            <Button onClick={() => setShowForm((v) => !v)}>
                                {t('payment.record')}
                            </Button>
                        ) : null
                    }
                >
                    {showForm ? (
                        <form onSubmit={submit} className="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <ErrorBanner message={errors.measurement_session_id} />

                            <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                <Field
                                    label={t('session.title')}
                                    required
                                    error={errors.measurement_session_id}
                                >
                                    <input
                                        type="number"
                                        className={inputClass}
                                        value={data.measurement_session_id}
                                        onChange={(e) =>
                                            setData('measurement_session_id', e.target.value)
                                        }
                                        required
                                    />
                                </Field>

                                <Field label={t('payment.method')} error={errors.method}>
                                    <select
                                        className={inputClass}
                                        value={data.method}
                                        onChange={(e) => setData('method', e.target.value)}
                                    >
                                        <option value="cash">cash</option>
                                        <option value="mobile">mobile</option>
                                        <option value="mock_card">mock card</option>
                                    </select>
                                </Field>

                                <Field label={t('payment.status')} error={errors.status}>
                                    <select
                                        className={inputClass}
                                        value={data.status}
                                        onChange={(e) => setData('status', e.target.value)}
                                    >
                                        {STATUSES.map((s) => (
                                            <option key={s} value={s}>
                                                {t(`payment.${s}`)}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>

                            <div className="mt-4 flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {processing ? t('common.loading') : t('common.save')}
                                </Button>
                                <Button variant="secondary" onClick={() => setShowForm(false)}>
                                    {t('common.cancel')}
                                </Button>
                            </div>
                        </form>
                    ) : null}

                    {payments.length ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th className="py-2 pr-3">{t('patient.name')}</th>
                                        <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                        <th className="py-2 pr-3">{t('payment.amount')}</th>
                                        <th className="py-2 pr-3">{t('payment.method')}</th>
                                        <th className="py-2 pr-3">{t('payment.status')}</th>
                                        <th className="py-2">{t('payment.paid_at')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {payments.map((payment) => (
                                        <tr key={payment.id}>
                                            <td className="py-2 pr-3 text-slate-700">
                                                {payment.patient_name}
                                                <span className="ml-2 text-xs text-slate-400">
                                                    {payment.patient_code}
                                                </span>
                                            </td>
                                            <td className="py-2 pr-3 text-slate-600">
                                                {payment.clinic_name}
                                            </td>
                                            <td className="py-2 pr-3 font-medium text-slate-900">
                                                ৳ {Number(payment.amount).toFixed(2)}
                                            </td>
                                            <td className="py-2 pr-3 text-slate-600">
                                                {payment.method}
                                            </td>
                                            <td className="py-2 pr-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${STATUS_TONES[payment.status] || STATUS_TONES.pending}`}
                                                >
                                                    {t(`payment.${payment.status}`)}
                                                </span>
                                            </td>
                                            <td className="py-2 text-slate-500">
                                                {payment.paid_at
                                                    ? new Date(payment.paid_at).toLocaleString()
                                                    : '—'}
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
                        {payments.total ?? payments.length} total
                    </div>
                </Card>
            </div>
        </Layout>
    );
}
