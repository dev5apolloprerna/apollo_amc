import { ImageOff } from 'lucide-react';
import { useBlobUrl } from '@/hooks/useBlobUrl';
import { cn } from '@/utils/cn';

export function AuthImage({ path, alt, className }: { path: string; alt: string; className?: string }) {
  const url = useBlobUrl(path);
  if (!url) return <div className={cn('flex items-center justify-center bg-background text-ink-subtle', className)}><ImageOff className="h-5 w-5" /></div>;
  return (
    <a href={url} target="_blank" rel="noreferrer">
      <img src={url} alt={alt} className={cn('object-cover', className)} />
    </a>
  );
}
