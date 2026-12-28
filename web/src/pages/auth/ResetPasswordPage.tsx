import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { toast } from 'sonner';
import { Alert, Button, TextField } from '@/components/ui';
import { AuthLayout } from '@/layouts/AuthLayout';
import { companyAuth } from '@/services/auth';
import { handleFormError } from '@/utils/forms';

const schema = z
  .object({
    password: z
      .string()
      .min(8, 'Use at least 8 characters.')
      .regex(/[a-z]/, 'Include a lowercase letter.')
      .regex(/[A-Z]/, 'Include an uppercase letter.')
      .regex(/\d/, 'Include a number.'),
    password_confirmation: z.string(),
  })
  .refine((v) => v.password === v.password_confirmation, { path: ['password_confirmation'], message: 'Passwords do not match.' });
type Values = z.infer<typeof schema>;

export default function ResetPasswordPage() {
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const token = params.get('token') ?? '';
  const email = params.get('email') ?? '';
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { password: '', password_confirmation: '' } });

  if (!token || !email) {
    return (
      <AuthLayout title="Reset link invalid">
        <Alert tone="danger">This reset link is incomplete. Please request a new one.</Alert>
        <p className="mt-6 text-sm"><Link to="/forgot-password" className="font-semibold text-secondary hover:underline">Request a new link</Link></p>
      </AuthLayout>
    );
  }

  return (
    <AuthLayout title="Choose a new password" subtitle={`For ${email}. You'll be signed out of all devices.`}>
      <form
        noValidate
        className="space-y-5"
        onSubmit={form.handleSubmit(async (v) => {
          try {
            await companyAuth.resetPassword({ ...v, email, token });
            toast.success('Password updated. Please sign in.');
            navigate('/login', { replace: true });
          } catch (e) {
            handleFormError(e, form.setError, ['password', 'password_confirmation']);
          }
        })}
      >
        <TextField label="New password" type="password" required autoComplete="new-password"
          hint="At least 8 characters with upper- and lowercase letters and a number."
          error={form.formState.errors.password?.message} {...form.register('password')} />
        <TextField label="Confirm new password" type="password" required autoComplete="new-password"
          error={form.formState.errors.password_confirmation?.message} {...form.register('password_confirmation')} />
        <Button type="submit" size="lg" block loading={form.formState.isSubmitting}>Update password</Button>
      </form>
    </AuthLayout>
  );
}
