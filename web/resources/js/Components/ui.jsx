/**
 * Small presentational building blocks shared across the Porichorja UI.
 */

export function Card({ title, action, children, className = '' }) {
    return (
        <section className={`rounded-xl border border-slate-200 bg-white shadow-sm ${className}`}>
            {(title || action) && (
                <header className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    {title ? <h2 className="text-sm font-semibold text-slate-800">{title}</h2> : <span />}
                    {action}
                </header>
            )}
            <div className="p-4">{children}</div>
        </section>
    );
}

const outcomeStyles = {
    normal: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    borderline: 'bg-amber-50 text-amber-800 ring-amber-600/20',
    high_risk: 'bg-rose-50 text-rose-700 ring-rose-600/20',
    pending: 'bg-slate-100 text-slate-600 ring-slate-500/20',
};

export function OutcomeBadge({ outcome, label, size = 'sm' }) {
    const key = outcome || 'pending';
    const sizing = size === 'lg' ? 'px-3 py-1 text-sm' : 'px-2 py-0.5 text-xs';

    return (
        <span
            className={`inline-flex items-center rounded-full font-medium ring-1 ring-inset ${sizing} ${outcomeStyles[key] || outcomeStyles.pending}`}
        >
            {label || key}
        </span>
    );
}

export function StatCard({ label, value, detail, tone = 'default' }) {
    const tones = {
        default: 'text-slate-900',
        success: 'text-emerald-600',
        warning: 'text-amber-600',
        danger: 'text-rose-600',
    };

    return (
        <div className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
            <p className={`mt-1 text-2xl font-semibold ${tones[tone] || tones.default}`}>{value}</p>
            {detail ? <p className="mt-0.5 text-xs text-slate-500">{detail}</p> : null}
        </div>
    );
}

export function EmptyState({ message, action }) {
    return (
        <div className="flex flex-col items-center justify-center gap-3 py-10 text-center">
            <p className="text-sm text-slate-500">{message}</p>
            {action}
        </div>
    );
}

export function Spinner({ label }) {
    return (
        <div className="flex items-center justify-center gap-2 py-10 text-sm text-slate-500">
            <span className="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-brand-600" />
            {label}
        </div>
    );
}

export function ErrorBanner({ message }) {
    if (!message) return null;
    return (
        <div className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {message}
        </div>
    );
}

export function Field({ label, required, error, children, hint }) {
    return (
        <label className="block">
            <span className="mb-1 block text-sm font-medium text-slate-700">
                {label}
                {required ? <span className="text-rose-500"> *</span> : null}
            </span>
            {children}
            {hint && !error ? <span className="mt-1 block text-xs text-slate-500">{hint}</span> : null}
            {error ? <span className="mt-1 block text-xs text-rose-600">{error}</span> : null}
        </label>
    );
}

export const inputClass =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20';

export const selectClass = inputClass;

export function Button({ variant = 'primary', className = '', children, ...props }) {
    const variants = {
        primary: 'bg-brand-600 text-white hover:bg-brand-700 focus-visible:outline-brand-600',
        secondary: 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
        danger: 'bg-rose-600 text-white hover:bg-rose-700 focus-visible:outline-rose-600',
    };

    return (
        <button
            type="button"
            className={`inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant] || variants.primary} ${className}`}
            {...props}
        >
            {children}
        </button>
    );
}
