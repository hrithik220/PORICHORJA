import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { useTranslations, localeNames } from '../i18n';
import { Button } from './ui';

/**
 * Navigation items per role. Keeping this in one place makes it easy to audit
 * which links each role can see; the server still enforces authorization on
 * every request.
 */
function navItemsFor(role, t) {
    const items = [{ key: 'nav.dashboard', href: '/dashboard' }];

    if (role === 'admin') {
        items.push(
            { key: 'nav.patients', href: '/admin/patients' },
            { key: 'nav.clinics', href: '/admin/clinics' },
            { key: 'nav.devices', href: '/admin/devices' },
            { key: 'nav.users', href: '/admin/users' },
            { key: 'nav.billing', href: '/billing' },
            { key: 'nav.admin', href: '/admin/usage' },
        );
    }

    if (role === 'doctor') {
        items.push(
            { key: 'nav.patients', href: '/doctor/patients' },
            { key: 'nav.flagged', href: '/doctor/flagged' },
            { key: 'nav.notes', href: '/doctor/notes' },
        );
    }

    if (role === 'clinic_operator') {
        items.push(
            { key: 'nav.patients', href: '/operator/patients' },
            { key: 'nav.sessions', href: '/operator/patients' },
            { key: 'nav.billing', href: '/billing' },
        );
    }

    if (role === 'patient') {
        items.push(
            { key: 'nav.readings', href: '/patient' },
            { key: 'nav.sessions', href: '/patient/sessions' },
        );
    }

    return items.map((item) => ({ ...item, label: t(item.key) }));
}

export default function Layout({ children, title, actions }) {
    const page = usePage();
    const { auth, locale } = page.props;
    const t = useTranslations(locale);
    const [menuOpen, setMenuOpen] = useState(false);

    const role = auth?.user?.role ?? 'patient';
    const items = navItemsFor(role, t);
    const currentPath = page.url.split('?')[0];

    const isActive = (href) => currentPath === href || currentPath.startsWith(`${href}/`);

    function switchLocale(next) {
        router.post('/locale', { locale: next }, { preserveScroll: true });
    }

    function logout() {
        router.post('/logout');
    }

    return (
        <div className="min-h-screen bg-slate-50">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3">
                    <Link href="/dashboard" className="flex items-center gap-2">
                        <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white">
                            P
                        </span>
                        <span className="text-base font-semibold text-slate-900">{t('app.name')}</span>
                    </Link>

                    <div className="flex items-center gap-2">
                        <select
                            value={locale}
                            onChange={(e) => switchLocale(e.target.value)}
                            aria-label={t('common.language')}
                            className="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-700"
                        >
                            {Object.entries(localeNames).map(([code, name]) => (
                                <option key={code} value={code}>
                                    {name}
                                </option>
                            ))}
                        </select>

                        <div className="hidden text-right sm:block">
                            <p className="text-sm font-medium text-slate-800">{auth?.user?.name}</p>
                            <p className="text-xs text-slate-500">{t(`role.${role}`)}</p>
                        </div>

                        <Button variant="secondary" onClick={logout}>
                            {t('nav.logout')}
                        </Button>

                        <button
                            type="button"
                            className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 md:hidden"
                            onClick={() => setMenuOpen((v) => !v)}
                            aria-label="Toggle navigation"
                            aria-expanded={menuOpen}
                        >
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <path d="M3 6h18M3 12h18M3 18h18" strokeLinecap="round" />
                            </svg>
                        </button>
                    </div>
                </div>

                <nav className={`${menuOpen ? 'block' : 'hidden'} border-t border-slate-100 md:block`}>
                    <div className="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-2 md:flex-row md:items-center md:gap-4">
                        {items.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setMenuOpen(false)}
                                className={`rounded-lg px-3 py-2 text-sm font-medium transition ${
                                    isActive(item.href)
                                        ? 'bg-brand-50 text-brand-700'
                                        : 'text-slate-600 hover:bg-slate-100'
                                }`}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </div>
                </nav>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-6">
                {title ? (
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-xl font-semibold text-slate-900">{title}</h1>
                        {actions ? <div className="flex flex-wrap gap-2">{actions}</div> : null}
                    </div>
                ) : null}

                {children}
            </main>
        </div>
    );
}
