import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Link } from 'react-router-dom';
import { Mail } from 'lucide-react';
import { Alert, Button, TextField } from '@/components/ui';
import { AuthLayout } from '@/layouts/AuthLayout';
import { companyAuth } from '@/services/auth';
import { handleFormError } from '@/utils/forms';

const schema = z.object({ email: z.string().trim().min(1, 'Email is required.').email('Enter a valid email address.') });
type Values = z.infer<typeof schema>;

export default function ForgotPasswordPage() {
  const [sent, setSent] = useState(false);
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '' } });

  return (
    <AuthLayout title="Reset your password" subtitle="We'll email you a secure link to set a new password.">
      {sent ? (
        <Alert tone="success" title="Check your inbox">
          If an account exists for {form.getValues('email')}, a reset link is on its way. The link expires in 60 minutes.
        </Alert>
      ) : (
        <form
          noValidate
          className="space-y-5"
          onSubmit={form.handleSubmit(async ({ email }) => {
            try {
              await companyAuth.forgotPassword(email);
              setSent(true);
            } catch (e) {
              handleFormError(e, form.setError, ['email']);
            }
          })}
        >
          <TextField label="Email address" type="email" required autoComplete="email" leading={<Mail className="h-4 w-4" />}
            error={form.formState.errors.email?.message} {...form.register('email')} />
          <Button type="submit" size="lg" block loading={form.formState.isSubmitting}>Send reset link</Button>
        </form>
      )}
      <p className="mt-8 text-center text-sm"><Link to="/login" className="font-semibold text-secondary hover:underline">← Back to sign in</Link></p>
    </AuthLayout>
  );
}
