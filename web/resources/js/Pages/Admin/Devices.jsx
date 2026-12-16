import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Button, Card, ErrorBanner, Field, inputClass, selectClass } from '../../Components/ui';

export default function AdminDevices({ devices, clinics }) {
    const t = useTranslations(usePage().props.locale);
    const { flash } = usePage().props;
    const [showCreate, setShowCreate] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        serial_number: '',
        clinic_id: '',
        firmware_version: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/admin/devices', {
            onSuccess: () => {
                reset();
                setShowCreate(false);
            },
        });
    }

    return (
        <Layout title={t('admin.manage_devices')}>
            <Head title={t('admin.manage_devices')} />

            {flash?.success ? (
                <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {flash.success}
                </div>
            ) : null}

            {flash?.device_api_key ? (
                <div className="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <p className="font-medium">API key (shown once):</p>
                    <code className="mt-1 block break-all rounded bg-white px-2 py-1 font-mono text-xs">
                        {flash.device_api_key}
                    </code>
                </div>
            ) : null}

            <Card
                title={t('admin.manage_devices')}
                action={<Button onClick={() => setShowCreate((v) => !v)}>{t('admin.create_device')}</Button>}
            >
                {showCreate ? (
                    <form onSubmit={submit} className="mb-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <ErrorBanner message={errors.name || errors.serial_number} />

                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            <Field label={t('admin.device_name')} required error={errors.name}>
                                <input
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field
                                label={t('admin.serial_number')}
                                required
                                error={errors.serial_number}
                                hint="Must match the serial burned into the ESP32 firmware"
                            >
                                <input
                                    className={inputClass}
                                    value={data.serial_number}
                                    onChange={(e) => setData('serial_number', e.target.value)}
                                    required
                                />
                            </Field>

                            <Field label={t('patient.clinic')} error={errors.clinic_id}>
                                <select
                                    className={selectClass}
                                    value={data.clinic_id}
                                    onChange={(e) => setData('clinic_id', e.target.value)}
                                >
                                    <option value="">{t('common.none')}</option>
                                    {clinics.map((clinic) => (
                                        <option key={clinic.id} value={clinic.id}>
                                            {clinic.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field label="Firmware version" error={errors.firmware_version}>
                                <input
                                    className={inputClass}
                                    value={data.firmware_version}
                                    onChange={(e) => setData('firmware_version', e.target.value)}
                                />
                            </Field>
                        </div>

                        <div className="mt-4 flex gap-2">
                            <Button type="submit" disabled={processing}>
                                {processing ? t('common.loading') : t('common.create')}
                            </Button>
                            <Button variant="secondary" onClick={() => setShowCreate(false)}>
                                {t('common.cancel')}
                            </Button>
                        </div>
                    </form>
                ) : null}

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="py-2 pr-3">{t('admin.device_name')}</th>
                                <th className="py-2 pr-3">{t('admin.serial_number')}</th>
                                <th className="py-2 pr-3">{t('patient.clinic')}</th>
                                <th className="py-2 pr-3">{t('admin.status')}</th>
                                <th className="py-2">{t('admin.last_seen')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {devices.map((device) => (
                                <tr key={device.id}>
                                    <td className="py-2 pr-3 font-medium text-slate-800">{device.name}</td>
                                    <td className="py-2 pr-3 font-mono text-xs text-slate-600">
                                        {device.serial_number}
                                    </td>
                                    <td className="py-2 pr-3 text-slate-600">{device.clinic_name ?? '—'}</td>
                                    <td className="py-2 pr-3">
                                        <span className="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                            {device.status}
                                        </span>
                                    </td>
                                    <td className="py-2 text-slate-500">
                                        {device.last_seen_at
                                            ? new Date(device.last_seen_at).toLocaleString()
                                            : '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>
        </Layout>
    );
}
