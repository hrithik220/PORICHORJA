/**
 * Minimal i18n helper.
 *
 * Translations are served from the backend so that a single source of truth
 * drives both the Laravel session locale and the React UI. When a key is
 * missing the English string is returned, which keeps the UI usable even if a
 * translation has not been added yet.
 */

const dictionaries = {
    en: {
        'app.name': 'Porichorja',
        'app.tagline': 'Community health screening platform',

        'nav.dashboard': 'Dashboard',
        'nav.patients': 'Patients',
        'nav.sessions': 'Measurements',
        'nav.readings': 'Readings',
        'nav.flagged': 'Flagged',
        'nav.notes': 'Review notes',
        'nav.devices': 'Devices',
        'nav.clinics': 'Clinics',
        'nav.users': 'Users',
        'nav.reports': 'Reports',
        'nav.billing': 'Billing',
        'nav.admin': 'Administration',
        'nav.profile': 'My profile',
        'nav.logout': 'Sign out',

        'role.admin': 'Admin',
        'role.doctor': 'Doctor',
        'role.clinic_operator': 'Clinic operator',
        'role.patient': 'Patient',

        'auth.login': 'Sign in',
        'auth.logout': 'Sign out',
        'auth.email': 'Email address',
        'auth.password': 'Password',
        'auth.remember_me': 'Keep me signed in',
        'auth.forgot_password': 'Forgot your password?',
        'auth.failed': 'These credentials do not match our records.',
        'auth.throttle': 'Too many sign-in attempts. Please try again in :seconds seconds.',

        'dashboard.title': 'Dashboard',
        'dashboard.latest_readings': 'Latest readings',
        'dashboard.no_readings_yet': 'No readings recorded yet.',
        'dashboard.recent_measurements': 'Recent measurements',
        'dashboard.patients_count': 'Patients',
        'dashboard.measurements_count': 'Measurements',
        'dashboard.flagged_count': 'Flagged',
        'dashboard.revenue': 'Revenue',

        'patient.title': 'Patients',
        'patient.register': 'Register patient',
        'patient.code': 'Patient ID',
        'patient.name': 'Name',
        'patient.age': 'Age',
        'patient.gender': 'Gender',
        'patient.phone': 'Phone',
        'patient.blood_group': 'Blood group',
        'patient.clinic': 'Clinic',
        'patient.view': 'View patient',
        'patient.consent': 'Record consent',
        'patient.start_session': 'Start measurement',
        'patient.search': 'Search by name or patient ID',

        'consent.title': 'Record consent',
        'consent.statement': 'Consent statement',
        'consent.granted_at': 'Consent given on',
        'consent.signature_type': 'Signature method',
        'consent.witnessed_by': 'Witnessed by',
        'consent.none': 'No consent recorded yet.',
        'consent.active': 'Active',
        'consent.revoked': 'Revoked',

        'session.title': 'Measurements',
        'session.start': 'Start measurement session',
        'session.status': 'Status',
        'session.outcome': 'Screening outcome',
        'session.device': 'Device',
        'session.operator': 'Operator',
        'session.recorded_at': 'Recorded',
        'session.pending': 'Pending',
        'session.completed': 'Completed',
        'session.failed': 'Failed',
        'session.cancelled': 'Cancelled',

        'reading.parameter': 'Parameter',
        'reading.value': 'Value',
        'reading.unit': 'Unit',
        'reading.normal_range': 'Normal range',
        'reading.status': 'Status',
        'reading.recorded_at': 'Recorded at',
        'reading.history': 'History',
        'reading.trend': 'Trend',

        'outcome.normal': 'Normal',
        'outcome.borderline': 'Borderline',
        'outcome.high_risk': 'High risk',
        'outcome.pending': 'Not screened yet',

        'param.systolic_bp': 'Systolic blood pressure',
        'param.diastolic_bp': 'Diastolic blood pressure',
        'param.pulse_rate': 'Pulse rate',
        'param.blood_glucose': 'Blood glucose',
        'param.spo2': 'Blood oxygen saturation',
        'param.body_temperature': 'Body temperature',
        'param.respiration_rate': 'Respiration rate',

        'param.systolic_bp.bn': 'সিস্টোলিক রক্তচাপ',
        'param.diastolic_bp.bn': 'ডায়াস্টোলিক রক্তচাপ',
        'param.pulse_rate.bn': 'হার্টবিটের হার',
        'param.blood_glucose.bn': 'রক্তে গ্লুকোজ',
        'param.spo2.bn': 'রক্তে অক্সিজেন স্যাচুরেশন',
        'param.body_temperature.bn': 'শরীরের তাপমাত্রা',
        'param.respiration_rate.bn': 'শ্বাসের হার',

        'doctor.flagged_readings': 'Flagged readings',
        'doctor.patient_list': 'Patients',
        'doctor.add_note': 'Add review note',
        'doctor.notes': 'Review notes',
        'doctor.no_notes': 'No review notes yet.',
        'doctor.note_placeholder': 'Write your review note…',

        'admin.usage_revenue': 'Usage and revenue',
        'admin.total_measurements': 'Total measurements',
        'admin.total_revenue': 'Total revenue',
        'admin.paid_sessions': 'Paid sessions',
        'admin.manage_clinics': 'Manage clinics',
        'admin.manage_devices': 'Manage devices',
        'admin.manage_users': 'Manage users',
        'admin.device_name': 'Device name',
        'admin.serial_number': 'Serial number',
        'admin.api_key': 'API key',
        'admin.status': 'Status',
        'admin.last_seen': 'Last seen',
        'admin.create_device': 'Register device',
        'admin.create_clinic': 'Add clinic',

        'payment.title': 'Billing',
        'payment.amount': 'Amount',
        'payment.method': 'Method',
        'payment.status': 'Status',
        'payment.paid_at': 'Paid at',
        'payment.record': 'Record payment',
        'payment.paid': 'Paid',
        'payment.pending': 'Pending',
        'payment.failed': 'Failed',
        'payment.refunded': 'Refunded',

        'report.download': 'Download report',
        'report.title': 'Screening report',
        'report.generated_at': 'Generated at',
        'report.disclaimer': 'This report shows risk screening results only. It is not a diagnosis. Please consult a qualified doctor for medical advice.',
        'report.disclaimer.bn': 'এই রিপোর্টে শুধু ঝুঁকি পর্দা করার ফলাফল রয়েছে। এটি কোনো রোগ নির্ণয় নয়। চিকিৎসা পরামর্শের জন্য একজন যোগ্য ডাক্তারের পরামর্শ নিন।',

        'common.yes': 'Yes',
        'common.no': 'No',
        'common.save': 'Save',
        'common.cancel': 'Cancel',
        'common.create': 'Create',
        'common.back': 'Back',
        'common.actions': 'Actions',
        'common.none': 'None',
        'common.all': 'All',
        'common.loading': 'Loading…',
        'common.error': 'Something went wrong.',
        'common.required': 'Required',
        'common.optional': 'Optional',
        'common.language': 'Language',
        'common.amount_tk': 'Amount (BDT)',
        'common.demo_notice': 'Demo mode — no real payment gateway is connected.',
    },
    bn: {
        'app.name': 'পরিচরজা',
        'app.tagline': 'কমিউনিটি স্বাস্থ্য স্ক্রিনিং প্ল্যাটফর্ম',

        'nav.dashboard': 'ড্যাশবোর্ড',
        'nav.patients': 'রোগী',
        'nav.sessions': 'মাপামাপি',
        'nav.readings': 'পঠন',
        'nav.flagged': 'ঝুঁকিপূর্ণ',
        'nav.notes': 'পর্যালোচনা নোট',
        'nav.devices': 'ডিভাইস',
        'nav.clinics': 'ক্লিনিক',
        'nav.users': 'ব্যবহারকারী',
        'nav.reports': 'রিপোর্ট',
        'nav.billing': 'বিলিং',
        'nav.admin': 'প্রশাসন',
        'nav.profile': 'আমার প্রোফাইল',
        'nav.logout': 'সাইন আউট',

        'role.admin': 'অ্যাডমিন',
        'role.doctor': 'ডাক্তার',
        'role.clinic_operator': 'ক্লিনিক অপারেটর',
        'role.patient': 'রোগী',

        'auth.login': 'সাইন ইন',
        'auth.logout': 'সাইন আউট',
        'auth.email': 'ইমেইল ঠিকানা',
        'auth.password': 'পাসওয়ার্ড',
        'auth.remember_me': 'আমাকে সাইন ইন রাখুন',
        'auth.forgot_password': 'পাসওয়ার্ড ভুলে গেছেন?',
        'auth.failed': 'এই তথ্য দিয়ে সাইন ইন করা যায়নি।',
        'auth.throttle': 'অনেকবার চেষ্টা হয়েছে। :seconds সেকেন্ড পরে আবার চেষ্টা করুন।',

        'dashboard.title': 'ড্যাশবোর্ড',
        'dashboard.latest_readings': 'সর্বশেষ পঠন',
        'dashboard.no_readings_yet': 'এখনো কোনো পঠন রেকর্ড করা হয়নি।',
        'dashboard.recent_measurements': 'সাম্প্রতিক মাপামাপি',
        'dashboard.patients_count': 'রোগী',
        'dashboard.measurements_count': 'মাপামাপি',
        'dashboard.flagged_count': 'ঝুঁকিপূর্ণ',
        'dashboard.revenue': 'আয়',

        'patient.title': 'রোগী',
        'patient.register': 'রোগী নিবন্ধন',
        'patient.code': 'রোগী আইডি',
        'patient.name': 'নাম',
        'patient.age': 'বয়স',
        'patient.gender': 'লিঙ্গ',
        'patient.phone': 'ফোন',
        'patient.blood_group': 'রক্তের গ্রুপ',
        'patient.clinic': 'ক্লিনিক',
        'patient.view': 'রোগী দেখুন',
        'patient.consent': 'সম্মতি রেকর্ড করুন',
        'patient.start_session': 'মাপামাপি শুরু করুন',
        'patient.search': 'নাম বা রোগী আইডি দিয়ে খুঁজুন',

        'consent.title': 'সম্মতি রেকর্ড করুন',
        'consent.statement': 'সম্মতির বিবরণ',
        'consent.granted_at': 'সম্মতির তারিখ',
        'consent.signature_type': 'স্বাক্ষরের ধরন',
        'consent.witnessed_by': 'সাক্ষী',
        'consent.none': 'এখনো কোনো সম্মতি রেকর্ড করা হয়নি।',
        'consent.active': 'সক্রিয়',
        'consent.revoked': 'বাতিল',

        'session.title': 'মাপামাপি',
        'session.start': 'মাপামাপি সেশন শুরু করুন',
        'session.status': 'অবস্থা',
        'session.outcome': 'ঝুঁকি পর্দা ফলাফল',
        'session.device': 'ডিভাইস',
        'session.operator': 'অপারেটর',
        'session.recorded_at': 'রেকর্ডের সময়',
        'session.pending': 'অপেক্ষমাণ',
        'session.completed': 'সম্পন্ন',
        'session.failed': 'ব্যর্থ',
        'session.cancelled': 'বাতিল',

        'reading.parameter': 'প্যারামিটার',
        'reading.value': 'মান',
        'reading.unit': 'একক',
        'reading.normal_range': 'স্বাভাবিক সীমা',
        'reading.status': 'অবস্থা',
        'reading.recorded_at': 'রেকর্ডের সময়',
        'reading.history': 'ইতিহাস',
        'reading.trend': 'পরিবর্তনের ধারা',

        'outcome.normal': 'স্বাভাবিক',
        'outcome.borderline': 'সীমান্তিক',
        'outcome.high_risk': 'উচ্চ ঝুঁকি',
        'outcome.pending': 'এখনো পর্দা করা হয়নি',

        'param.systolic_bp': 'সিস্টোলিক রক্তচাপ',
        'param.diastolic_bp': 'ডায়াস্টোলিক রক্তচাপ',
        'param.pulse_rate': 'হার্টবিটের হার',
        'param.blood_glucose': 'রক্তে গ্লুকোজ',
        'param.spo2': 'রক্তে অক্সিজেন স্যাচুরেশন',
        'param.body_temperature': 'শরীরের তাপমাত্রা',
        'param.respiration_rate': 'শ্বাসের হার',

        'doctor.flagged_readings': 'ঝুঁকিপূর্ণ পঠন',
        'doctor.patient_list': 'রোগী',
        'doctor.add_note': 'পর্যালোচনা নোট যোগ করুন',
        'doctor.notes': 'পর্যালোচনা নোট',
        'doctor.no_notes': 'এখনো কোনো পর্যালোচনা নোট নেই।',
        'doctor.note_placeholder': 'আপনার পর্যালোচনা নোট লিখুন…',

        'admin.usage_revenue': 'ব্যবহার ও আয়',
        'admin.total_measurements': 'মোট মাপামাপি',
        'admin.total_revenue': 'মোট আয়',
        'admin.paid_sessions': 'পরিশোধিত সেশন',
        'admin.manage_clinics': 'ক্লিনিক ব্যবস্থাপনা',
        'admin.manage_devices': 'ডিভাইস ব্যবস্থাপনা',
        'admin.manage_users': 'ব্যবহারকারী ব্যবস্থাপনা',
        'admin.device_name': 'ডিভাইসের নাম',
        'admin.serial_number': 'সিরিয়াল নম্বর',
        'admin.api_key': 'এপিআই কী',
        'admin.status': 'অবস্থা',
        'admin.last_seen': 'সর্বশেষ দেখা',
        'admin.create_device': 'ডিভাইস নিবন্ধন',
        'admin.create_clinic': 'ক্লিনিক যোগ করুন',

        'payment.title': 'বিলিং',
        'payment.amount': 'পরিমাণ',
        'payment.method': 'পদ্ধতি',
        'payment.status': 'অবস্থা',
        'payment.paid_at': 'পরিশোধের সময়',
        'payment.record': 'পেমেন্ট রেকর্ড করুন',
        'payment.paid': 'পরিশোধিত',
        'payment.pending': 'অপেক্ষমাণ',
        'payment.failed': 'ব্যর্থ',
        'payment.refunded': 'ফেরত দেওয়া',

        'report.download': 'রিপোর্ট ডাউনলোড করুন',
        'report.title': 'ঝুঁকি পর্দা রিপোর্ট',
        'report.generated_at': 'তৈরির সময়',
        'report.disclaimer': 'এই রিপোর্টে শুধু ঝুঁকি পর্দা করার ফলাফল রয়েছে। এটি কোনো রোগ নির্ণয় নয়। চিকিৎসা পরামর্শের জন্য একজন যোগ্য ডাক্তারের পরামর্শ নিন।',
        'report.disclaimer.bn': 'এই রিপোর্টে শুধু ঝুঁকি পর্দা করার ফলাফল রয়েছে। এটি কোনো রোগ নির্ণয় নয়। চিকিৎসা পরামর্শের জন্য একজন যোগ্য ডাক্তারের পরামর্শ নিন।',

        'common.yes': 'হ্যাঁ',
        'common.no': 'না',
        'common.save': 'সংরক্ষণ',
        'common.cancel': 'বাতিল',
        'common.create': 'তৈরি করুন',
        'common.back': 'পিছনে',
        'common.actions': 'কাজ',
        'common.none': 'কোনোটি নয়',
        'common.all': 'সব',
        'common.loading': 'লোড হচ্ছে…',
        'common.error': 'একটি সমস্যা হয়েছে।',
        'common.required': 'আবশ্যক',
        'common.optional': 'ঐচ্ছিক',
        'common.language': 'ভাষা',
        'common.amount_tk': 'পরিমাণ (টাকা)',
        'common.demo_notice': 'ডেমো মোড — কোনো আসল পেমেন্ট গেটওয়ে সংযুক্ত নয়।',
    },
};

/**
 * Translate a key into the given locale.
 *
 * @param {string} key       Dot-separated translation key.
 * @param {string} locale    Locale code, e.g. 'en' or 'bn'.
 * @param {object} vars      Optional placeholder values, e.g. { seconds: 30 }.
 */
export function translate(key, locale = 'en', vars = {}) {
    const dict = dictionaries[locale] || dictionaries.en;
    let value = dict[key];

    if (value === undefined) {
        // Bangla entries were copied from English for the parameter labels;
        // fall back to English when a key is missing in the target locale.
        value = dictionaries.en[key];
    }

    if (value === undefined) {
        return key;
    }

    return value.replace(/\{(\w+)\}/g, (match, name) =>
        vars[name] !== undefined ? String(vars[name]) : match,
    );
}

/**
 * Build a translator function bound to a locale.
 */
export function useTranslations(locale = 'en') {
    return (key, vars) => translate(key, locale, vars);
}

export const availableLocales = ['en', 'bn'];

export const localeNames = {
    en: 'English',
    bn: 'বাংলা',
};
