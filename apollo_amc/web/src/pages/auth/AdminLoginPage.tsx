import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { useLocation, useNavigate } from 'react-router-dom';
import { Lock, Mail } from 'lucide-react';
import { Alert, Button, TextField } from '@/components/ui';
import { useAdminAuth } from '@/context/AuthContext';
import { AuthLayout } from '@/layouts/AuthLayout';
import { toApiError } from '@/services/api';

const schema = z.object({
  email: z.string().trim().min(1, 'Email is required.').email('Enter a valid email address.'),
  password: z.string().min(1, 'Password is required.'),
});
type Values = z.infer<typeof schema>;

export default function AdminLoginPage() {
  const { login } = useAdminAuth();
  const navigate = useNavigate();
  const from = (useLocation().state as { from?: string } | null)?.from;
  const [error, setError] = useState<string | null>(null);
  const form = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '', password: '' } });

  return (
    <AuthLayout variant="admin" title="Super Admin sign in" subtitle="Apollo Infotech platform administrators only.">
      <form
        noValidate
        className="space-y-5"
        onSubmit={form.handleSubmit(async (v) => {
          setError(null);
          try {
            await login(v);
            navigate(from?.startsWith('/admin/') ? from : '/admin/dashboard', { replace: true });
          } catch (e) {
            setError(toApiError(e).message);
          }
        })}
      >
        {error && <Alert tone="danger">{error}</Alert>}
        <TextField label="Email address" type="email" autoComplete="username" required leading={<Mail className="h-4 w-4" />}
          error={form.formState.errors.email?.message} {...form.register('email')} />
        <TextField label="Password" type="password" autoComplete="current-password" required leading={<Lock className="h-4 w-4" />}
          error={form.formState.errors.password?.message} {...form.register('password')} />
        <Button type="submit" size="lg" block loading={form.formState.isSubmitting}>Sign in</Button>
      </form>
    </AuthLayout>
  );
}
