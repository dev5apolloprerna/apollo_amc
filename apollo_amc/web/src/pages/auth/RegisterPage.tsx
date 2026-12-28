import { useMemo, useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Check, MailCheck } from 'lucide-react';
import { Alert, Button, SelectField, TextField } from '@/components/ui';
import { AuthLayout } from '@/layouts/AuthLayout';
import { INDIAN_STATES } from '@/data/indianStates';
import { companyApi, toApiError, unwrap } from '@/services/api';
import { cn } from '@/utils/cn';

const RANGES = ['1-5', '6-20', '21-50', '51-200', '200+'];
const STEPS = ['Account', 'Company', 'Business', 'Confirm'] as const;

const schema = z
  .object({
    owner_name: z.string().trim().min(2, 'Enter your full name.'),
    email: z.string().trim().email('Enter a valid email address.'),
    mobile: z.string().trim().regex(/^[6-9]\d{9}$/, 'Enter a 10-digit Indian mobile number.'),
    password: z
      .string()
      .min(8, 'Use at least 8 characters.')
      .regex(/[a-z]/, 'Include a lowercase letter.')
      .regex(/[A-Z]/, 'Include an uppercase letter.')
      .regex(/\d/, 'Include a number.'),
    password_confirmation: z.string(),
    company_name: z.string().trim().min(2, 'Enter your company name.'),
    industry_code: z.string().min(1, 'Select your industry.'),
    address_line1: z.string().trim().min(3, 'Enter the address.'),
    address_line2: z.string().trim().optional(),
    city: z.string().trim().min(2, 'Enter the city.'),
    state_code: z.string().min(2, 'Select the state.'),
    pincode: z.string().trim().regex(/^[1-9]\d{5}$/, 'Enter a 6-digit PIN code.'),
    gstin: z
      .string()
      .trim()
      .toUpperCase()
      .regex(/^(\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z])?$/, 'Enter a valid 15-character GSTIN or leave it empty.')
      .optional(),
    website: z.string().trim().url('Enter a full URL, e.g. https://example.com').or(z.literal('')).optional(),
    employee_count_range: z.string().optional(),
    technician_count_range: z.string().optional(),
    approx_amc_count: z.string().optional(),
    service_categories: z.array(z.string()).optional(),
    notification_channels: z.array(z.string()).optional(),
    accept_terms: z.literal(true, { errorMap: () => ({ message: 'Please accept the terms and privacy policy.' }) }),
  })
  .refine((v) => v.password === v.password_confirmation, { path: ['password_confirmation'], message: 'Passwords do not match.' })
  .refine((v) => !v.gstin || v.gstin.slice(0, 2) === v.state_code, { path: ['gstin'], message: 'GSTIN does not match the selected state.' });

type Values = z.infer<typeof schema>;
const STEP_FIELDS: (keyof Values)[][] = [
  ['owner_name', 'email', 'mobile', 'password', 'password_confirmation'],
  ['company_name', 'industry_code', 'address_line1', 'address_line2', 'city', 'state_code', 'pincode', 'gstin', 'website'],
  ['employee_count_range', 'technician_count_range', 'approx_amc_count', 'service_categories', 'notification_channels'],
  ['accept_terms'],
];

interface Options {
  industries: { code: string; name: string; categories: string[] }[];
}

export default function RegisterPage() {
  const [step, setStep] = useState(0);
  const [done, setDone] = useState<{ email: string; devUrl: string | null } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const options = useQuery({
    queryKey: ['registration-options'],
    queryFn: () => unwrap<Options>(companyApi.get('/public/registration-options')),
    staleTime: Infinity,
  });

  const form = useForm<Values>({
    resolver: zodResolver(schema),
    mode: 'onTouched',
    defaultValues: { notification_channels: ['email'], service_categories: [], gstin: '', website: '', address_line2: '' },
  });
  const { register, formState, watch, setValue, trigger, handleSubmit, setError: setFieldError } = form;
  const e = formState.errors;
  const industry = watch('industry_code');
  const categories = useMemo(() => options.data?.industries.find((i) => i.code === industry)?.categories ?? [], [options.data, industry]);

  const next = async () => {
    const fields = STEP_FIELDS[step] ?? [];
    if (await trigger(fields)) setStep((s) => Math.min(s + 1, STEPS.length - 1));
  };

  const toggle = (field: 'service_categories' | 'notification_channels', value: string) => {
    const cur = watch(field) ?? [];
    setValue(field, cur.includes(value) ? cur.filter((v) => v !== value) : [...cur, value], { shouldDirty: true });
  };

  const submit = handleSubmit(async (v) => {
    setError(null);
    const state = INDIAN_STATES.find((s) => s.code === v.state_code);
    try {
      const res = await unwrap<{ email: string; dev_verification_url: string | null }>(
        companyApi.post('/auth/register', {
          ...v,
          state: state?.name ?? '',
          country: 'IN',
          gstin: v.gstin || null,
          website: v.website || null,
          approx_amc_count: v.approx_amc_count ? Number(v.approx_amc_count) : null,
        }),
      );
      setDone({ email: res.email, devUrl: res.dev_verification_url });
    } catch (err) {
      const apiErr = toApiError(err);
      let firstStep: number | null = null;
      for (const [field, msgs] of Object.entries(apiErr.errors)) {
        const idx = STEP_FIELDS.findIndex((f) => f.includes(field as keyof Values));
        if (idx >= 0 && msgs[0]) {
          setFieldError(field as keyof Values, { type: 'server', message: msgs[0] });
          firstStep = firstStep === null ? idx : Math.min(firstStep, idx);
        }
      }
      if (firstStep !== null) setStep(firstStep);
      setError(apiErr.message);
    }
  }, (errors) => {
    // Cross-field rules (e.g. password confirmation) are only checked on the final submit.
    const idx = STEP_FIELDS.findIndex((f) => f.some((name) => name in errors));
    if (idx >= 0) setStep(idx);
  });

  if (done) {
    return (
      <AuthLayout title="Check your email" subtitle="One last step to start your 7-day free trial.">
        <div className="card p-6 text-center">
          <span className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-secondary-soft text-secondary"><MailCheck className="h-6 w-6" /></span>
          <p className="text-sm text-ink-muted">
            We sent a verification link to <b className="text-ink">{done.email}</b>. Open it to activate your account, then sign in.
          </p>
          {done.devUrl && (
            <div className="mt-4 rounded-lg bg-warning-soft p-3 text-left text-xs text-warning">
              <b>Local development:</b> no mail server is needed —{' '}
              <a className="font-semibold underline" href={done.devUrl}>click here to verify now</a>.
            </div>
          )}
        </div>
        <p className="mt-6 text-center text-sm"><Link to="/login" className="font-semibold text-secondary hover:underline">Go to sign in →</Link></p>
      </AuthLayout>
    );
  }

  return (
    <AuthLayout title="Start your 7-day free trial" subtitle="No credit card needed. Takes about 2 minutes.">
      <ol className="mb-6 flex items-center gap-2" aria-label="Progress">
        {STEPS.map((s, i) => (
          <li key={s} className="flex flex-1 items-center gap-2">
            <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
              i < step ? 'bg-secondary text-white' : i === step ? 'bg-primary text-white' : 'bg-border text-ink-muted')}>
              {i < step ? <Check className="h-4 w-4" /> : i + 1}
            </span>
            <span className={cn('hidden text-xs font-medium sm:block', i === step ? 'text-ink' : 'text-ink-subtle')}>{s}</span>
            {i < STEPS.length - 1 && <span className="h-px flex-1 bg-border" />}
          </li>
        ))}
      </ol>

      <form noValidate onSubmit={(ev) => { ev.preventDefault(); if (step < STEPS.length - 1) void next(); else void submit(); }} className="space-y-4">
        {error && <Alert tone="danger">{error}</Alert>}

        {step === 0 && (
          <>
            <TextField label="Your full name" required autoComplete="name" error={e.owner_name?.message} {...register('owner_name')} />
            <TextField label="Email address" type="email" required autoComplete="email" error={e.email?.message} {...register('email')} />
            <TextField label="Mobile number" required inputMode="numeric" maxLength={10} placeholder="9876543210" error={e.mobile?.message} {...register('mobile')} />
            <div className="grid gap-4 sm:grid-cols-2">
              <TextField label="Password" type="password" required autoComplete="new-password" error={e.password?.message} {...register('password')} />
              <TextField label="Confirm password" type="password" required autoComplete="new-password" error={e.password_confirmation?.message} {...register('password_confirmation')} />
            </div>
          </>
        )}

        {step === 1 && (
          <>
            <TextField label="Company name" required error={e.company_name?.message} {...register('company_name')} />
            <SelectField label="Industry" required placeholder={options.isLoading ? 'Loading…' : 'Select your industry'}
              options={(options.data?.industries ?? []).map((i) => ({ value: i.code, label: i.name }))}
              error={e.industry_code?.message} {...register('industry_code')} />
            <TextField label="Address" required error={e.address_line1?.message} {...register('address_line1')} />
            <TextField label="Address line 2" error={e.address_line2?.message} {...register('address_line2')} />
            <div className="grid gap-4 sm:grid-cols-3">
              <TextField label="City" required error={e.city?.message} {...register('city')} />
              <SelectField label="State" required placeholder="Select" options={INDIAN_STATES.map((s) => ({ value: s.code, label: s.name }))}
                error={e.state_code?.message} {...register('state_code')} />
              <TextField label="PIN code" required inputMode="numeric" maxLength={6} error={e.pincode?.message} {...register('pincode')} />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <TextField label="GSTIN" hint="Optional" maxLength={15} error={e.gstin?.message} {...register('gstin')} />
              <TextField label="Website" hint="Optional" placeholder="https://" error={e.website?.message} {...register('website')} />
            </div>
          </>
        )}

        {step === 2 && (
          <>
            <div className="grid gap-4 sm:grid-cols-2">
              <SelectField label="Number of employees" placeholder="Select" options={RANGES.map((r) => ({ value: r, label: r }))} {...register('employee_count_range')} />
              <SelectField label="Number of technicians" placeholder="Select" options={RANGES.map((r) => ({ value: r, label: r }))} {...register('technician_count_range')} />
            </div>
            <TextField label="Approximate number of AMC contracts" type="number" min={0} {...register('approx_amc_count')} />
            {categories.length > 0 && (
              <fieldset>
                <legend className="field-label">Service categories</legend>
                <div className="flex flex-wrap gap-2">
                  {categories.map((c) => {
                    const on = (watch('service_categories') ?? []).includes(c);
                    return (
                      <button key={c} type="button" onClick={() => toggle('service_categories', c)}
                        className={cn('rounded-full border px-3 py-1.5 text-sm', on ? 'border-secondary bg-secondary-soft text-secondary' : 'border-border text-ink-muted hover:bg-background')}>
                        {c}
                      </button>
                    );
                  })}
                </div>
              </fieldset>
            )}
            <fieldset>
              <legend className="field-label">Preferred notification channels</legend>
              <div className="flex flex-wrap gap-4 text-sm">
                {([['email', 'Email'], ['whatsapp', 'WhatsApp'], ['sms', 'SMS']] as const).map(([v, l]) => (
                  <label key={v} className="flex items-center gap-2">
                    <input type="checkbox" className="h-4 w-4 accent-secondary" checked={(watch('notification_channels') ?? []).includes(v)}
                      onChange={() => toggle('notification_channels', v)} />
                    {l}
                  </label>
                ))}
              </div>
            </fieldset>
          </>
        )}

        {step === 3 && (
          <>
            <div className="card divide-y divide-border text-sm">
              <Row label="Owner" value={`${watch('owner_name')} · ${watch('email')} · ${watch('mobile')}`} />
              <Row label="Company" value={watch('company_name')} />
              <Row label="Industry" value={options.data?.industries.find((i) => i.code === industry)?.name ?? ''} />
              <Row label="Location" value={`${watch('city')}, ${INDIAN_STATES.find((s) => s.code === watch('state_code'))?.name ?? ''} ${watch('pincode')}`} />
              <Row label="Free trial" value="7 days · 25 customers · 50 AMC contracts · 50 equipment · 2 staff" />
            </div>
            <label className="flex items-start gap-2 text-sm">
              <input type="checkbox" className="mt-0.5 h-4 w-4 accent-secondary" {...register('accept_terms')} />
              <span>I agree to the Apollo AMC Terms of Service and Privacy Policy.</span>
            </label>
            {e.accept_terms && <p className="field-error">{e.accept_terms.message}</p>}
          </>
        )}

        <div className="flex items-center justify-between gap-3 pt-2">
          {step > 0 ? <Button variant="outline" onClick={() => setStep((s) => s - 1)}>Back</Button> : <span />}
          {step < STEPS.length - 1 ? (
            <Button type="submit">Continue</Button>
          ) : (
            <Button type="submit" loading={formState.isSubmitting}>Create account</Button>
          )}
        </div>
      </form>
      <p className="mt-8 text-center text-sm text-ink-muted">
        Already registered? <Link to="/login" className="font-semibold text-secondary hover:underline">Sign in</Link> ·{' '}
        <Link to="/subscription-plans" className="font-semibold text-secondary hover:underline">See plans</Link>
      </p>
    </AuthLayout>
  );
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex gap-3 px-4 py-2.5">
      <span className="w-24 shrink-0 text-ink-subtle">{label}</span>
      <span className="font-medium text-ink">{value}</span>
    </div>
  );
}
