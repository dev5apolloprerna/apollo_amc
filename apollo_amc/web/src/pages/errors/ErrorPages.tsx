import { Link } from 'react-router-dom';
import { Logo } from '@/components/ui';

function ErrorScreen({ code, title, text }: { code: string; title: string; text: string }) {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-background px-6 text-center">
      <Logo className="mb-10" />
      <p className="text-6xl font-bold text-primary">{code}</p>
      <h1 className="mt-3 text-xl font-semibold">{title}</h1>
      <p className="mt-2 max-w-sm text-sm text-ink-muted">{text}</p>
      <Link to="/" className="mt-6 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">Go to home</Link>
    </div>
  );
}

export function NotFoundPage() {
  return <ErrorScreen code="404" title="Page not found" text="The page you are looking for doesn't exist or has moved." />;
}

export function UnauthorizedPage() {
  return <ErrorScreen code="403" title="Access denied" text="You don't have permission to view this page. Ask your company administrator for access." />;
}
