import { useMemo, useState } from 'react';
import {
    CartesianGrid,
    Line,
    LineChart,
    ReferenceArea,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { useTranslations } from '../i18n';

/**
 * Reference ranges per parameter, used to shade the normal band on a chart.
 */
const REFERENCE_RANGES = {
    systolic_bp: { low: 90, high: 120 },
    diastolic_bp: { low: 60, high: 80 },
    pulse_rate: { low: 60, high: 100 },
    blood_glucose: { low: 70, high: 140 },
    spo2: { low: 95, high: 100 },
    body_temperature: { low: 36.1, high: 37.5 },
    respiration_rate: { low: 12, high: 20 },
};

const UNITS = {
    systolic_bp: 'mmHg',
    diastolic_bp: 'mmHg',
    pulse_rate: 'bpm',
    blood_glucose: 'mg/dL',
    spo2: '%',
    body_temperature: '°C',
    respiration_rate: 'breaths/min',
};

/**
 * Trend chart for one parameter.
 */
export default function TrendChart({ parameter, points, height = 220 }) {
    const t = useTranslations();
    const range = REFERENCE_RANGES[parameter];

    const data = useMemo(
        () => points.map((p) => ({ date: p.date, value: p.value })),
        [points],
    );

    if (!data.length) {
        return (
            <p className="py-8 text-center text-sm text-slate-400">{t('dashboard.no_readings_yet')}</p>
        );
    }

    return (
        <div style={{ height }}>
            <ResponsiveContainer width="100%" height="100%">
                <LineChart data={data} margin={{ top: 8, right: 12, bottom: 4, left: -12 }}>
                    <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" vertical={false} />

                    {/* Shade the normal reference range behind the line. */}
                    {range ? (
                        <ReferenceArea
                            y1={range.low}
                            y2={range.high}
                            fill="#10b981"
                            fillOpacity={0.08}
                            stroke="none"
                        />
                    ) : null}

                    <XAxis
                        dataKey="date"
                        tick={{ fontSize: 11, fill: '#64748b' }}
                        stroke="#cbd5e1"
                    />
                    <YAxis
                        tick={{ fontSize: 11, fill: '#64748b' }}
                        stroke="#cbd5e1"
                        domain={['auto', 'auto']}
                        width={52}
                    />
                    <Tooltip
                        formatter={(value) => [`${value} ${UNITS[parameter] || ''}`, t(`param.${parameter}`)]}
                        contentStyle={{
                            borderRadius: 8,
                            border: '1px solid #e2e8f0',
                            fontSize: 12,
                        }}
                    />
                    <Line
                        type="monotone"
                        dataKey="value"
                        stroke="#059669"
                        strokeWidth={2}
                        dot={{ r: 3, fill: '#059669' }}
                        activeDot={{ r: 5 }}
                    />
                </LineChart>
            </ResponsiveContainer>
        </div>
    );
}

export { REFERENCE_RANGES, UNITS };
