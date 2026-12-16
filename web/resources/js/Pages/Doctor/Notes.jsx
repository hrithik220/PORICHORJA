import { Head, usePage } from '@inertiajs/react';
import { useTranslations } from '../../i18n';
import Layout from '../../Components/Layout';
import { Card, EmptyState, OutcomeBadge } from '../../Components/ui';

export default function DoctorNotes({ notes }) {
    const t = useTranslations(usePage().props.locale);

    return (
        <Layout title={t('doctor.notes')}>
            <Head title={t('doctor.notes')} />

            <Card title={t('doctor.notes')}>
                {notes.length ? (
                    <ul className="space-y-3">
                        {notes.map((note) => (
                            <li key={note.id} className="rounded-lg border border-slate-200 p-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-sm font-medium text-slate-800">
                                        {note.patient_name}
                                        <span className="ml-2 text-xs font-normal text-slate-400">
                                            {note.patient_code}
                                        </span>
                                    </span>

                                    {note.outcome ? (
                                        <OutcomeBadge
                                            outcome={note.outcome}
                                            label={t(`outcome.${note.outcome}`)}
                                        />
                                    ) : null}
                                </div>

                                <p className="mt-2 whitespace-pre-line text-sm text-slate-700">{note.body}</p>

                                <p className="mt-2 text-xs text-slate-400">
                                    {note.created_at
                                        ? new Date(note.created_at).toLocaleString()
                                        : ''}
                                    {note.locale === 'bn' ? ' · বাংলা' : ''}
                                </p>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <EmptyState message={t('doctor.no_notes')} />
                )}

                <div className="mt-4 text-sm text-slate-500">
                    {notes.total ?? notes.length} total
                </div>
            </Card>
        </Layout>
    );
}
