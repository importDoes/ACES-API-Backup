import React, { useState, useRef, useEffect } from 'react';
import { Eye, EyeOff, Calendar, ChevronLeft, ChevronRight, CheckCircle2 } from 'lucide-react';
import AdminLayout from '../../components/AdminLayout';
import api from '../../services/api';

const MONTHS = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
];
const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
const YEARS = Array.from({ length: 80 }, (_, i) => 2026 - i);

function parseMMDDYYYY(str) {
    const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec((str || '').trim());
    if (!match) return null;
    const month = Number(match[1]) - 1;
    const day = Number(match[2]);
    const year = Number(match[3]);
    const date = new Date(year, month, day);
    if (date.getFullYear() !== year || date.getMonth() !== month || date.getDate() !== day) {
        return null;
    }
    return date;
}

function formatMMDDYYYY(date) {
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    const yyyy = date.getFullYear();
    return `${mm}/${dd}/${yyyy}`;
}

function calculateAgeFromBirthdate(birthdateStr) {
    const birth = parseMMDDYYYY(birthdateStr);
    if (!birth) return '';
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const monthDiff = today.getMonth() - birth.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age >= 0 ? String(age) : '0';
}

const PSGC_API_BASE = 'https://psgc.gitlab.io/api';
const NCR_VALUE = '__NCR__';
const OTHER_VALUE = '__OTHER__';

// Reliable single-ZIP-code mapping (PHLPost).
// Cities with multiple ZIP codes (e.g., Manila, Quezon City, Makati) are intentionally omitted
// so users can enter their exact 4-digit ZIP code manually.
const PH_SINGLE_ZIP_CODES = {
    'city of mandaluyong': '1550',
    'city of marikina': '1800',
    'city of pasig': '1600',
    'pateros': '1620',
    'city of san juan': '1500',
    'city of taguig': '1630',
    'city of malabon': '1470',
    'city of navotas': '1485',
    'city of valenzuela': '1440',
    'city of baguio': '2600',
    'city of cebu': '6000',
    'city of davao': '8000',
    'city of iloilo': '5000',
    'city of bacolod': '6100',
    'city of cagayan de oro': '9000',
    'city of zamboanga': '7000',
    'city of antipolo': '1870',
    'cainta': '1900',
    'taytay': '1920',
    'city of bacoor': '4102',
    'city of imus': '4103',
    'city of dasmarinas': '4114',
    'city of calamba': '4027',
    'city of santa rosa': '4026',
    'city of san pablo': '4000',
    'city of angeles': '2009',
    'city of olongapo': '2200',
    'batangas city': '4200',
    'city of lipa': '4217',
    'city of lucena': '4301',
    'city of legazpi': '4500',
    'city of tacloban': '6500',
    'city of tagbilaran': '6300',
    'city of dumaguete': '6200',
    'city of puerto princesa': '5300',
    'city of general santos': '9500',
    'city of butuan': '8600',
    'city of iligan': '9200',
    'city of cotabato': '9600',
    'tuguegarao city': '3500',
    'city of dagupan': '2400',
    'city of laoag': '2900',
    'city of vigan': '2700',
};

function lookupPhilippineZipCode(cityName) {
    if (!cityName) return '';
    const normalized = cityName
        .toLowerCase()
        .replace(/ñ/g, 'n')
        .replace(/\s+/g, ' ')
        .trim();
    return PH_SINGLE_ZIP_CODES[normalized] || '';
}

function BirthdatePicker({ value, onChange }) {
    const [open, setOpen] = useState(false);
    const wrapperRef = useRef(null);
    const parsed = parseMMDDYYYY(value) || new Date(2007, 3, 18);
    const [viewYear, setViewYear] = useState(parsed.getFullYear());
    const [viewMonth, setViewMonth] = useState(parsed.getMonth());

    useEffect(() => {
        const handleClickOutside = (e) => {
            if (wrapperRef.current && !wrapperRef.current.contains(e.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const openPicker = () => {
        const current = parseMMDDYYYY(value);
        if (current) {
            setViewYear(current.getFullYear());
            setViewMonth(current.getMonth());
        }
        setOpen(true);
    };

    const prevMonth = () => {
        if (viewMonth === 0) {
            setViewMonth(11);
            setViewYear((y) => y - 1);
        } else {
            setViewMonth((m) => m - 1);
        }
    };

    const nextMonth = () => {
        if (viewMonth === 11) {
            setViewMonth(0);
            setViewYear((y) => y + 1);
        } else {
            setViewMonth((m) => m + 1);
        }
    };

    const firstDayOfMonth = new Date(viewYear, viewMonth, 1).getDay();
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();

    const cells = [];
    for (let i = firstDayOfMonth - 1; i >= 0; i--) {
        cells.push({ day: daysInPrevMonth - i, outside: true });
    }
    for (let d = 1; d <= daysInMonth; d++) {
        cells.push({ day: d, outside: false });
    }
    const trailing = (7 - (cells.length % 7)) % 7;
    for (let d = 1; d <= trailing; d++) {
        cells.push({ day: d, outside: true });
    }

    const selectedDate = parseMMDDYYYY(value);

    return (
        <div ref={wrapperRef} className="relative">
            <label
                htmlFor="student-birthdate"
                className="mb-1.5 block text-[11px] font-medium text-[#4B5563]"
            >
                Birthdate
            </label>
            <div className="flex items-center rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 focus-within:border-[#176444]">
                <input
                    id="student-birthdate"
                    type="text"
                    value={value}
                    onClick={openPicker}
                    onChange={(e) => onChange(e.target.value)}
                    placeholder="MM/DD/YYYY"
                    className="w-full bg-transparent text-xs font-medium text-[#1A1A1A] focus:outline-none"
                />
                <button
                    type="button"
                    onClick={() => (open ? setOpen(false) : openPicker())}
                    aria-label="Open birthdate calendar"
                    className="ml-2 text-[#6B7280] hover:text-[#176444] cursor-pointer"
                >
                    <Calendar className="h-4 w-4" />
                </button>
            </div>

            {open && (
                <div className="absolute left-0 top-full z-30 mt-2 w-64 rounded-xl border border-[#DCE0D5] bg-white p-3 shadow-lg">
                    {/* Month / Year Header */}
                    <div className="mb-3 flex items-center justify-between gap-1.5">
                        <button
                            type="button"
                            onClick={prevMonth}
                            aria-label="Previous month"
                            className="flex h-7 w-7 items-center justify-center rounded-lg border border-[#E5E7EB] text-[#374151] hover:bg-[#F3F4EF] cursor-pointer"
                        >
                            <ChevronLeft className="h-3.5 w-3.5" />
                        </button>

                        <div className="flex items-center gap-1.5">
                            <select
                                value={viewMonth}
                                onChange={(e) => setViewMonth(Number(e.target.value))}
                                className="rounded-md border border-[#E5E7EB] bg-white px-1.5 py-1 text-xs font-semibold text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                            >
                                {MONTHS.map((m, idx) => (
                                    <option key={m} value={idx}>
                                        {m}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={viewYear}
                                onChange={(e) => setViewYear(Number(e.target.value))}
                                className="rounded-md border border-[#E5E7EB] bg-white px-1.5 py-1 text-xs font-semibold text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                            >
                                {YEARS.map((y) => (
                                    <option key={y} value={y}>
                                        {y}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <button
                            type="button"
                            onClick={nextMonth}
                            aria-label="Next month"
                            className="flex h-7 w-7 items-center justify-center rounded-lg border border-[#E5E7EB] text-[#374151] hover:bg-[#F3F4EF] cursor-pointer"
                        >
                            <ChevronRight className="h-3.5 w-3.5" />
                        </button>
                    </div>

                    {/* Weekday Headers */}
                    <div className="mb-1 grid grid-cols-7 text-center text-[10px] font-semibold text-[#6B7280]">
                        {WEEKDAYS.map((d) => (
                            <span key={d} className="py-1">
                                {d}
                            </span>
                        ))}
                    </div>

                    {/* Day Grid */}
                    <div className="grid grid-cols-7 gap-0.5 text-center text-xs">
                        {cells.map((cell, idx) => {
                            const isSelected =
                                !cell.outside &&
                                selectedDate &&
                                selectedDate.getFullYear() === viewYear &&
                                selectedDate.getMonth() === viewMonth &&
                                selectedDate.getDate() === cell.day;

                            return (
                                <button
                                    key={idx}
                                    type="button"
                                    disabled={cell.outside}
                                    onClick={() => {
                                        if (!cell.outside) {
                                            onChange(
                                                formatMMDDYYYY(
                                                    new Date(viewYear, viewMonth, cell.day)
                                                )
                                            );
                                            setOpen(false);
                                        }
                                    }}
                                    className={`flex h-8 w-8 items-center justify-center rounded-full text-xs transition-colors ${
                                        cell.outside
                                            ? 'text-[#D1D5DB] cursor-default'
                                            : isSelected
                                            ? 'bg-[#176444] font-bold text-white cursor-pointer'
                                            : 'text-[#1A1A1A] hover:bg-[#F3F4EF] cursor-pointer'
                                    }`}
                                >
                                    {cell.day}
                                </button>
                            );
                        })}
                    </div>
                </div>
            )}
        </div>
    );
}

export default function AdminRegistrationPage() {
    const [form, setForm] = useState({
        firstName: 'Juan',
        middleName: 'Santos',
        lastName: 'Dela Cruz',
        extension: '',
        lrn: '',
        email: '',
        gender: 'Male',
        birthdate: '04/18/2007',
        age: calculateAgeFromBirthdate('04/18/2007'),
        contactNumber: '',
        parentGuardianName: '',
        guardianContactNumber: '',
        street: '',
        barangay: '',
        municipality: '',
        province: '',
        zipCode: '',
        schoolLevel: 'JHS',
        password: 'Aces2026!Student',
    });
    const [created, setCreated] = useState(false);
    const [createdAccount, setCreatedAccount] = useState(null);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState(null);
    const [fieldErrors, setFieldErrors] = useState({});
    const [showPassword, setShowPassword] = useState(false);

    // PSGC cascading address state
    const [provinces, setProvinces] = useState([]);
    const [cities, setCities] = useState([]);
    const [barangays, setBarangays] = useState([]);
    const [loadingProvinces, setLoadingProvinces] = useState(false);
    const [loadingCities, setLoadingCities] = useState(false);
    const [loadingBarangays, setLoadingBarangays] = useState(false);
    const [selectedProvinceCode, setSelectedProvinceCode] = useState('');
    const [selectedCityCode, setSelectedCityCode] = useState('');
    const [selectedBarangayCode, setSelectedBarangayCode] = useState('');

    useEffect(() => {
        let active = true;
        setLoadingProvinces(true);
        fetch(`${PSGC_API_BASE}/provinces.json`)
            .then((res) => res.json())
            .then((data) => {
                if (!active) return;
                const sorted = Array.isArray(data)
                    ? [...data].sort((a, b) => a.name.localeCompare(b.name))
                    : [];
                setProvinces(sorted);
            })
            .catch(() => {
                if (active) setProvinces([]);
            })
            .finally(() => {
                if (active) setLoadingProvinces(false);
            });
        return () => {
            active = false;
        };
    }, []);

    useEffect(() => {
        if (!selectedProvinceCode || selectedProvinceCode === OTHER_VALUE) {
            setCities([]);
            return;
        }
        let active = true;
        setLoadingCities(true);
        const url =
            selectedProvinceCode === NCR_VALUE
                ? `${PSGC_API_BASE}/regions/130000000/cities-municipalities.json`
                : `${PSGC_API_BASE}/provinces/${selectedProvinceCode}/cities-municipalities.json`;
        fetch(url)
            .then((res) => res.json())
            .then((data) => {
                if (!active) return;
                const sorted = Array.isArray(data)
                    ? [...data].sort((a, b) => a.name.localeCompare(b.name))
                    : [];
                setCities(sorted);
            })
            .catch(() => {
                if (active) setCities([]);
            })
            .finally(() => {
                if (active) setLoadingCities(false);
            });
        return () => {
            active = false;
        };
    }, [selectedProvinceCode]);

    useEffect(() => {
        if (!selectedCityCode || selectedCityCode === OTHER_VALUE) {
            setBarangays([]);
            return;
        }
        let active = true;
        setLoadingBarangays(true);
        fetch(`${PSGC_API_BASE}/cities-municipalities/${selectedCityCode}/barangays.json`)
            .then((res) => res.json())
            .then((data) => {
                if (!active) return;
                const sorted = Array.isArray(data)
                    ? [...data].sort((a, b) => a.name.localeCompare(b.name))
                    : [];
                setBarangays(sorted);
            })
            .catch(() => {
                if (active) setBarangays([]);
            })
            .finally(() => {
                if (active) setLoadingBarangays(false);
            });
        return () => {
            active = false;
        };
    }, [selectedCityCode]);

    const fullName = [form.firstName, form.lastName, form.extension]
        .map((s) => s.trim())
        .filter(Boolean)
        .join(' ');

    const validateField = (field, value) => {
        if (field === 'lrn') {
            if (!/^\d{12}$/.test(value)) {
                return 'LRN must contain exactly 12 digits (numbers only).';
            }
        }
        if (field === 'email') {
            const trimmed = (value || '').trim();
            if (!trimmed) {
                return 'Email address is required.';
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
                return 'Please enter a valid email address.';
            }
        }
        if (field === 'birthdate') {
            if (!parseMMDDYYYY(value)) {
                return 'Please enter a valid birthdate (MM/DD/YYYY).';
            }
            const computedAge = Number(calculateAgeFromBirthdate(value));
            if (computedAge < 18) {
                return 'Student must be at least 18 years old to register.';
            }
        }
        if (field === 'zipCode') {
            if (!/^\d{4}$/.test(value)) {
                return 'ZIP Code must contain exactly 4 digits (numbers only).';
            }
        }
        return '';
    };

    const handleChange = (field) => (e) => {
        let value = e.target.value;
        if (field === 'lrn') {
            value = value.replace(/\D/g, '').slice(0, 12);
        } else if (field === 'zipCode') {
            value = value.replace(/\D/g, '').slice(0, 4);
        }
        setCreated(false);
        setForm((prev) => ({ ...prev, [field]: value }));
        if (field === 'lrn' || field === 'zipCode' || field === 'email') {
            setFieldErrors((prev) => ({
                ...prev,
                [field]: value || field === 'email' ? validateField(field, value) : '',
            }));
        }
    };

    const handleProvinceSelect = (e) => {
        const code = e.target.value;
        setCreated(false);
        setSelectedProvinceCode(code);
        setSelectedCityCode('');
        setSelectedBarangayCode('');
        setCities([]);
        setBarangays([]);

        let provinceName = '';
        if (code === NCR_VALUE) {
            provinceName = 'Metro Manila (NCR)';
        } else if (code && code !== OTHER_VALUE) {
            const found = provinces.find((p) => p.code === code);
            provinceName = found ? found.name : '';
        }

        setForm((prev) => ({
            ...prev,
            province: provinceName,
            municipality: '',
            barangay: '',
            zipCode: '',
        }));
        setFieldErrors((prev) => ({ ...prev, zipCode: '' }));
    };

    const handleCitySelect = (e) => {
        const code = e.target.value;
        setCreated(false);
        setSelectedCityCode(code);
        setSelectedBarangayCode('');
        setBarangays([]);

        let cityName = '';
        if (code && code !== OTHER_VALUE) {
            const found = cities.find((c) => c.code === code);
            cityName = found ? found.name : '';
        }

        const autoZip =
            selectedProvinceCode !== OTHER_VALUE && code && code !== OTHER_VALUE
                ? lookupPhilippineZipCode(cityName)
                : '';

        setForm((prev) => ({
            ...prev,
            municipality: cityName,
            barangay: '',
            zipCode: autoZip,
        }));
        setFieldErrors((prev) => ({ ...prev, zipCode: '' }));
    };

    const handleBarangaySelect = (e) => {
        const code = e.target.value;
        setCreated(false);
        setSelectedBarangayCode(code);

        let barangayName = '';
        if (code && code !== OTHER_VALUE) {
            const found = barangays.find((b) => b.code === code);
            barangayName = found ? found.name : '';
        }

        setForm((prev) => ({
            ...prev,
            barangay: barangayName,
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError(null);

        const lrnError = validateField('lrn', form.lrn);
        const emailError = validateField('email', form.email);
        const birthdateError = validateField('birthdate', form.birthdate);
        const zipError = validateField('zipCode', form.zipCode);
        if (lrnError || emailError || birthdateError || zipError) {
            setFieldErrors((prev) => ({
                ...prev,
                lrn: lrnError,
                email: emailError,
                birthdate: birthdateError,
                zipCode: zipError,
            }));
            setError(lrnError || emailError || birthdateError || zipError);
            return;
        }

        setSubmitting(true);
        try {
            const response = await api.post('/register', {
                lrn: form.lrn,
                password: form.password,
                password_confirmation: form.password,
                name: fullName || form.lrn,
                email: form.email || null,
                age: Number(form.age) || 0,
                gender: form.gender,
                birthdate: form.birthdate,
                contact_number: form.contactNumber,
                parent_guardian_name: form.parentGuardianName,
                guardian_contact_number: form.guardianContactNumber,
                address: {
                    street: form.street,
                    barangay: form.barangay,
                    municipality: form.municipality,
                    province: form.province,
                    zip_code: form.zipCode,
                },
            });
            const registeredUser = response.data?.data;
            setCreatedAccount({
                name: registeredUser?.user_details?.name || fullName || form.lrn,
                lrn: registeredUser?.lrn || form.lrn,
            });
            setCreated(true);
            setForm((prev) => ({
                ...prev,
                firstName: '',
                middleName: '',
                lastName: '',
                extension: '',
                lrn: '',
                email: '',
                contactNumber: '',
                parentGuardianName: '',
                guardianContactNumber: '',
                street: '',
                barangay: '',
                municipality: '',
                province: '',
                zipCode: '',
            }));
        } catch (err) {
            const errors = err.response?.data?.errors;
            const firstError = errors ? Object.values(errors).flat()[0] : null;
            setError(firstError || err.response?.data?.message || 'Failed to register student.');
        } finally {
            setSubmitting(false);
        }
    };

    const steps = [
        { num: '01', title: 'Enter student details', status: 'Completed', state: 'done' },
        { num: '02', title: 'Check valid credentials', status: 'Verified', state: 'done' },
        { num: '03', title: 'Check school enrollment', status: 'Student confirmed', state: 'done' },
        {
            num: '04',
            title: 'Create new user account',
            status: created ? 'Completed' : 'Current step',
            state: created ? 'done' : 'current',
        },
        {
            num: '05',
            title: 'Save student record',
            status: created ? 'Record saved' : 'After account creation',
            state: created ? 'done' : 'pending',
        },
    ];

    return (
        <AdminLayout showFooter>
            {/* Header */}
            <div className="mb-6">
                <p className="text-[10px] font-semibold uppercase tracking-widest text-[#176444]">
                    ADMIN &nbsp;/&nbsp; REGISTRATION
                </p>
                <h1 className="mt-1 text-2xl font-bold tracking-tight text-[#1A1A1A]">
                    Register a student
                </h1>
                <p className="mt-1 text-xs text-[#6B7280]">
                    Review the school record, create an account, then save the student.
                </p>
            </div>

            <form onSubmit={handleSubmit} className="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
                {/* Left Column: Form Cards */}
                <div className="space-y-5 lg:col-span-8">
                    {/* Card 01 */}
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-5 flex items-center gap-2.5">
                            <span className="text-xs font-bold text-[#6B7280]">01</span>
                            <h2 className="text-sm font-bold text-[#1A1A1A]">
                                Enter student details
                            </h2>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    First Name
                                </label>
                                <input
                                    type="text"
                                    value={form.firstName}
                                    onChange={handleChange('firstName')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Middle Name
                                </label>
                                <input
                                    type="text"
                                    value={form.middleName}
                                    onChange={handleChange('middleName')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Last Name
                                </label>
                                <input
                                    type="text"
                                    value={form.lastName}
                                    onChange={handleChange('lastName')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Extension
                                </label>
                                <input
                                    type="text"
                                    value={form.extension}
                                    onChange={handleChange('extension')}
                                    placeholder="Jr., III (optional)"
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs text-[#1A1A1A] placeholder:text-[#9CA3AF] focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Student name
                                </label>
                                <input
                                    type="text"
                                    readOnly
                                    value={fullName}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-[#FAFBF8] px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:outline-none"
                                />
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    LRN
                                </label>
                                <input
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={12}
                                    value={form.lrn}
                                    onChange={handleChange('lrn')}
                                    placeholder="12-digit LRN"
                                    className={`w-full rounded-lg border bg-white px-3.5 py-2 font-mono text-xs font-medium text-[#1A1A1A] focus:outline-none ${
                                        fieldErrors.lrn
                                            ? 'border-red-500 focus:border-red-500'
                                            : 'border-[#DCE0D5] focus:border-[#176444]'
                                    }`}
                                />
                                {fieldErrors.lrn && (
                                    <p className="mt-1 text-[11px] text-red-600">{fieldErrors.lrn}</p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Email
                                </label>
                                <input
                                    type="email"
                                    required
                                    value={form.email}
                                    onChange={handleChange('email')}
                                    placeholder="student@example.com"
                                    className={`w-full rounded-lg border bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:outline-none ${
                                        fieldErrors.email
                                            ? 'border-red-500 focus:border-red-500'
                                            : 'border-[#DCE0D5] focus:border-[#176444]'
                                    }`}
                                />
                                {fieldErrors.email && (
                                    <p className="mt-1 text-[11px] text-red-600">{fieldErrors.email}</p>
                                )}
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3 items-end">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Gender
                                </label>
                                <select
                                    value={form.gender}
                                    onChange={handleChange('gender')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                >
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Prefer not to say</option>
                                </select>
                            </div>

                            <div>
                                <BirthdatePicker
                                    value={form.birthdate}
                                    onChange={(val) => {
                                        setCreated(false);
                                        const computedAge = calculateAgeFromBirthdate(val);
                                        setForm((prev) => ({
                                            ...prev,
                                            birthdate: val,
                                            age: computedAge,
                                        }));
                                        setFieldErrors((prev) => ({
                                            ...prev,
                                            birthdate: val ? validateField('birthdate', val) : 'Birthdate is required.',
                                        }));
                                    }}
                                />
                                {fieldErrors.birthdate && (
                                    <p className="mt-1 text-[11px] text-red-600">{fieldErrors.birthdate}</p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    School level
                                </label>
                                <div className="flex items-center gap-5 py-2">
                                    {['JHS', 'SHS'].map((level) => {
                                        const selected = form.schoolLevel === level;
                                        return (
                                            <label
                                                key={level}
                                                className="flex cursor-pointer items-center gap-2 text-xs font-medium text-[#1A1A1A]"
                                            >
                                                <input
                                                    type="radio"
                                                    name="schoolLevel"
                                                    value={level}
                                                    checked={selected}
                                                    onChange={handleChange('schoolLevel')}
                                                    className="sr-only"
                                                />
                                                <span
                                                    className={`flex h-4 w-4 items-center justify-center rounded-full border ${
                                                        selected
                                                            ? 'border-[#176444]'
                                                            : 'border-[#9CA3AF]'
                                                    }`}
                                                >
                                                    {selected && (
                                                        <span className="h-2 w-2 rounded-full bg-[#176444]" />
                                                    )}
                                                </span>
                                                <span>{level}</span>
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Age
                                </label>
                                <input
                                    type="number"
                                    min="18"
                                    readOnly
                                    value={form.age}
                                    tabIndex={-1}
                                    className="w-full cursor-not-allowed rounded-lg border border-[#DCE0D5] bg-[#F3F4EF] px-3.5 py-2 text-xs font-medium text-[#4B5563] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Contact Number
                                </label>
                                <input
                                    type="text"
                                    value={form.contactNumber}
                                    onChange={handleChange('contactNumber')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Parent / Guardian Name
                                </label>
                                <input
                                    type="text"
                                    value={form.parentGuardianName}
                                    onChange={handleChange('parentGuardianName')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Guardian Contact Number
                                </label>
                                <input
                                    type="text"
                                    value={form.guardianContactNumber}
                                    onChange={handleChange('guardianContactNumber')}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Province
                                </label>
                                <select
                                    value={selectedProvinceCode}
                                    onChange={handleProvinceSelect}
                                    disabled={loadingProvinces}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none disabled:bg-[#F3F4EF] disabled:text-[#6B7280]"
                                >
                                    <option value="">
                                        {loadingProvinces ? 'Loading provinces...' : 'Select Province'}
                                    </option>
                                    <option value={NCR_VALUE}>Metro Manila / National Capital Region (NCR)</option>
                                    {provinces.map((prov) => (
                                        <option key={prov.code} value={prov.code}>
                                            {prov.name}
                                        </option>
                                    ))}
                                    <option value={OTHER_VALUE}>Other</option>
                                </select>
                                {selectedProvinceCode === OTHER_VALUE && (
                                    <input
                                        type="text"
                                        value={form.province}
                                        onChange={handleChange('province')}
                                        placeholder="Enter province"
                                        className="mt-2 w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                    />
                                )}
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Municipality / City
                                </label>
                                <select
                                    value={selectedCityCode}
                                    onChange={handleCitySelect}
                                    disabled={!selectedProvinceCode || loadingCities}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none disabled:bg-[#F3F4EF] disabled:text-[#6B7280]"
                                >
                                    <option value="">
                                        {loadingCities
                                            ? 'Loading cities/municipalities...'
                                            : !selectedProvinceCode
                                            ? 'Select Province first'
                                            : 'Select City / Municipality'}
                                    </option>
                                    {cities.map((city) => (
                                        <option key={city.code} value={city.code}>
                                            {city.name}
                                        </option>
                                    ))}
                                    {selectedProvinceCode && <option value={OTHER_VALUE}>Other</option>}
                                </select>
                                {selectedCityCode === OTHER_VALUE && (
                                    <input
                                        type="text"
                                        value={form.municipality}
                                        onChange={handleChange('municipality')}
                                        placeholder="Enter city / municipality"
                                        className="mt-2 w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                    />
                                )}
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Barangay
                                </label>
                                <select
                                    value={selectedBarangayCode}
                                    onChange={handleBarangaySelect}
                                    disabled={!selectedCityCode || loadingBarangays}
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none disabled:bg-[#F3F4EF] disabled:text-[#6B7280]"
                                >
                                    <option value="">
                                        {loadingBarangays
                                            ? 'Loading barangays...'
                                            : !selectedCityCode
                                            ? 'Select City / Municipality first'
                                            : 'Select Barangay'}
                                    </option>
                                    {barangays.map((brgy) => (
                                        <option key={brgy.code} value={brgy.code}>
                                            {brgy.name}
                                        </option>
                                    ))}
                                    {selectedCityCode && <option value={OTHER_VALUE}>Other</option>}
                                </select>
                                {selectedBarangayCode === OTHER_VALUE && (
                                    <input
                                        type="text"
                                        value={form.barangay}
                                        onChange={handleChange('barangay')}
                                        placeholder="Enter barangay"
                                        className="mt-2 w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                    />
                                )}
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Street
                                </label>
                                <input
                                    type="text"
                                    value={form.street}
                                    onChange={handleChange('street')}
                                    placeholder="House No., Street Name"
                                    className="w-full rounded-lg border border-[#DCE0D5] bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:border-[#176444] focus:outline-none"
                                />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-[#4B5563]">
                                    Zip Code
                                </label>
                                <input
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={4}
                                    value={form.zipCode}
                                    onChange={handleChange('zipCode')}
                                    placeholder="4-digit ZIP Code"
                                    className={`w-full rounded-lg border bg-white px-3.5 py-2 text-xs font-medium text-[#1A1A1A] focus:outline-none ${
                                        fieldErrors.zipCode
                                            ? 'border-red-500 focus:border-red-500'
                                            : 'border-[#DCE0D5] focus:border-[#176444]'
                                    }`}
                                />
                                {fieldErrors.zipCode && (
                                    <p className="mt-1 text-[11px] text-red-600">{fieldErrors.zipCode}</p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Card 04 */}
                    <div className="rounded-2xl border border-[#E2E4DC] bg-white p-6">
                        <div className="mb-5 flex items-center gap-2.5">
                            <span className="text-xs font-bold text-[#6B7280]">04</span>
                            <h2 className="text-sm font-bold text-[#1A1A1A]">
                                Create new student account
                            </h2>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="rounded-xl border border-[#E5E7EB] bg-[#FAFBF8] px-4 py-3">
                                <p className="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    SIGN-IN IDENTIFIER(STUDENT LRN)
                                </p>
                                <p className="mt-1 font-mono text-xs font-bold text-[#1A1A1A]">
                                    {form.lrn || '—'}
                                </p>
                            </div>

                            <div>
                                <label
                                    htmlFor="student-password"
                                    className="mb-1.5 block text-[11px] font-medium text-[#4B5563]"
                                >
                                    Password Default
                                </label>
                                <div className="flex items-center justify-between gap-2 rounded-xl border border-[#DCE0D5] bg-white px-4 py-2.5 focus-within:border-[#176444]">
                                    <input
                                        id="student-password"
                                        type={showPassword ? 'text' : 'password'}
                                        value={form.password}
                                        onChange={handleChange('password')}
                                        placeholder="Enter default password"
                                        className="w-full bg-transparent font-mono text-xs font-medium text-[#1A1A1A] placeholder:text-[#9CA3AF] focus:outline-none"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((prev) => !prev)}
                                        aria-label={showPassword ? 'Hide password' : 'Show password'}
                                        className="shrink-0 text-[#4B5563] hover:text-[#176444] transition-colors cursor-pointer"
                                    >
                                        {showPassword ? (
                                            <EyeOff className="h-4 w-4" />
                                        ) : (
                                            <Eye className="h-4 w-4" />
                                        )}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button
                            type="submit"
                            disabled={submitting}
                            className="mt-5 w-full rounded-full bg-[#176444] py-3 text-xs font-semibold text-white hover:bg-[#135338] transition-colors cursor-pointer disabled:opacity-60"
                        >
                            {submitting ? 'Creating user account...' : 'Create user account'}
                        </button>

                        {error && (
                            <div className="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                                {error}
                            </div>
                        )}

                        {created && createdAccount && (
                            <div className="mt-4 flex items-center gap-2 rounded-xl border border-[#BBF7D0] bg-[#ECFDF5] px-4 py-2.5 text-xs font-medium text-[#176444]">
                                <CheckCircle2 className="h-4 w-4 shrink-0" />
                                <span>
                                    Created account for LRN: {createdAccount.lrn}
                                </span>
                            </div>
                        )}
                    </div>
                </div>

                {/* Right Column: Dark Step Tracker */}
                <div className="rounded-2xl bg-[#18231D] p-6 text-white lg:col-span-4">
                    <p className="text-[10px] font-semibold uppercase tracking-widest text-[#F1D65C]">
                        STUDENT REGISTRATION
                    </p>
                    <h2 className="mt-1.5 text-xl font-bold tracking-tight text-white">
                        A clear path to access.
                    </h2>
                    <p className="mt-1 text-xs text-[#9CA3AF]">
                        Verify the student before creating an account.
                    </p>

                    <div className="mt-6 space-y-2.5">
                        {steps.map((step) => {
                            const isCurrent = step.state === 'current';
                            return (
                                <div
                                    key={step.num}
                                    className={`flex items-start gap-3 rounded-xl px-3.5 py-2.5 transition-colors ${
                                        isCurrent
                                            ? 'border border-white/15 bg-white/10'
                                            : 'border border-transparent'
                                    }`}
                                >
                                    <span
                                        className={`mt-0.5 text-[11px] font-bold ${
                                            isCurrent ? 'text-[#F1D65C]' : 'text-[#6B7280]'
                                        }`}
                                    >
                                        {step.num}
                                    </span>
                                    <div>
                                        <p
                                            className={`text-xs font-semibold ${
                                                step.state === 'pending'
                                                    ? 'text-[#9CA3AF]'
                                                    : 'text-white'
                                            }`}
                                        >
                                            {step.title}
                                        </p>
                                        <p
                                            className={`mt-0.5 text-[11px] ${
                                                step.state === 'done'
                                                    ? 'text-[#34D399]'
                                                    : isCurrent
                                                    ? 'text-[#F1D65C]'
                                                    : 'text-[#6B7280]'
                                            }`}
                                        >
                                            {step.status}
                                        </p>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </form>
        </AdminLayout>
    );
}
