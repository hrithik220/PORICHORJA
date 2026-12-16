import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, EmptyState, ErrorBanner, Field, inputClass } from '../../Components/ui';

const CONSENT_STATEMENT_EN =
    'The patient consents to the collection, storage and processing of their health readings ' +
    'by the Sheba device for the purpose of risk screening at this clinic.';

const CONSENT_STATEMENT_BN =
    'রোগী এই ক্লিনিকে ঝুঁকি পর্দা করার উদ্দেশ্যে Sheba ডিভাইসের মাধ্যমে তাঁর স্বাস্থ্য-সংক্রান্ত ' +
    'পঠন সংগ্রহ, সংরক্ষণ ও প্রক্রিয়াকরণে সম্মতি দিচ্ছেন।';

export default function OperatorPatientShow({ patient, consents }) {
    const t = useTranslations(usePage().props.locale);
    const { flash } = usePage().props;

    const consentForm = useForm({
        consent_type: 'data_processing',
        statement: '',
        signature_type: 'operator_witnessed',
        witnessed_by: '',
        locale: 'en',
        granted_at: new Date().toISOString().slice(0, 16),
    });

    const sessionForm = useForm({
        device_id: '',
        consent_id: '',
    });

    function recordConsent(e) {
        e.preventDefault();
        consentForm.post(`/operator/patients/${patient.id}/consent`, {
            onSuccess: () => {
                consentForm.reset();
                consentForm.setData('granted_at', new Date().toISOString().slice(0, 16));
            },
        });
    }

    function startSession(e) {
        e.preventDefault();
        sessionForm.post(`/operator/patients/${patient.id}/sessions`);
    }

    return (
        <Layout title={patient.full_name}>
            <Head title={`${patient.full_name} — ${t('patient.title')}`} />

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

            <div className="grid gap-4 lg:grid-cols-3">
                <Card title={t('patient.view')}>
                    <dl className="space-y-2 text-sm">
                        {[
                            [t('patient.code'), patient.patient_code],
                            [t('patient.phone'), patient.phone ?? '—'],
                            [t('patient.age'), patient.age ?? '—'],
                            [t('patient.gender'), patient.gender ?? '—'],
                            [t('patient.blood_group'), patient.blood_group ?? '—'],
                        ].map(([label, value]) => (
                            <div key={label} className="flex justify-between gap-3">
                                <dt className="text-slate-500">{label}</dt>
                                <dd className="font-medium text-slate-900">{value}</dd>
                            </div>
                        ))}
                    </dl>
                </Card>

                <div className="space-y-4 lg:col-span-2">
                    <Card title={t('consent.title')}>
                        <ErrorBanner message={consentForm.errors.statement || consentForm.errors.granted_at} />

                        <form onSubmit={recordConsent} className="space-y-3">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Field label={t('consent.signature_type')} required error={consentForm.errors.signature_type}>
                                    <select
                                        className={inputClass}
                                        value={consentForm.data.signature_type}
                                        onChange={(e) => consentForm.setData('signature_type', e.target.value)}
                                    >
                                        <option value="operator_witnessed">Operator witnessed</option>
                                        <option value="patient_signature">Patient signature</option>
                                        <option value="verbal">Verbal</option>
                                    </select>
                                </Field>

                                <Field label={t('consent.granted_at')} required error={consentForm.errors.granted_at}>
                                    <input
                                        type="datetime-local"
                                        className={inputClass}
                                        value={consentForm.data.granted_at}
                                        onChange={(e) => consentForm.setData('granted_at', e.target.value)}
                                        required
                                    />
                                </Field>

                                <Field label={t('common.language')} error={consentForm.errors.locale}>
                                    <select
                                        className={inputClass}
                                        value={consentForm.data.locale}
                                        onChange={(e) => {
                                            const locale = e.target.value;
                                            consentForm.setData('locale', locale);
                                            consentForm.setData(
                                                'statement',
                                                locale === 'bn' ? CONSENT_STATEMENT_BN : CONSENT_STATEMENT_EN,
                                            );
                                        }}
                                    >
                                        <option value="en">English</option>
                                        <option value="bn">বাংলা</option>
                                    </select>
                                </Field>

                                <Field label={t('consent.witnessed_by')} error={consentForm.errors.witnessed_by}>
                                    <input
                                        className={inputClass}
                                        value={consentForm.data.witnessed_by}
                                        onChange={(e) => consentForm.setData('witnessed_by', e.target.value)}
                                    />
                                </Field>
                            </div>

                            <Field label={t('consent.statement')} error={consentForm.errors.statement}>
                                <textarea
                                    rows={3}
                                    className={inputClass}
                                    value={consentForm.data.statement}
                                    onChange={(e) => consentForm.setData('statement', e.target.value)}
                                />
                            </Field>

                            <Button type="submit" disabled={consentForm.processing}>
                                {consentForm.processing ? t('common.loading') : t('common.save')}
                            </Button>
                        </form>

                        <div className="mt-5">
                            <h3 className="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {t('consent.title')} — {t('reading.history')}
                            </h3>
                            {consents.length ? (
                                <ul className="space-y-2">
                                    {consents.map((consent) => (
                                        <li
                                            key={consent.id}
                                            className="rounded-lg border border-slate-200 p-3 text-sm"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-slate-700">
                                                    {consent.consent_type} · {consent.signature_type}
                                                </span>
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${
                                                        consent.is_active
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {consent.is_active
                                                        ? t('consent.active')
                                                        : t('consent.revoked')}
                                                </span>
                                            </div>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {consent.granted_at
                                                    ? new Date(consent.granted_at).toLocaleString()
                                                    : ''}
                                                {consent.recorded_by ? ` · ${consent.recorded_by}` : ''}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <EmptyState message={t('consent.none')} />
                            )}
                        </div>
                    </Card>

                    <Card title={t('session.start')}>
                        <ErrorBanner message={sessionForm.errors.device_id} />

                        <form onSubmit={startSession} className="flex flex-wrap items-end gap-3">
                            <Field label={t('session.device')} error={sessionForm.errors.device_id}>
                                <select
                                    className={inputClass}
                                    value={sessionForm.data.device_id}
                                    onChange={(e) => sessionForm.setData('device_id', e.target.value)}
                                >
                                    <option value="">{t('common.none')}</option>
                                </select>
                            </Field>

                            <Button type="submit" disabled={sessionForm.processing}>
                                {sessionForm.processing ? t('common.loading') : t('session.start')}
                            </Button>
                        </form>

                        <p className="mt-3 text-xs text-slate-500">
                            {t('report.disclaimer')}
                        </p>
                    </Card>
                </div>
            </div>
        </Layout>
    );
}
