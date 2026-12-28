import { color } from '@/theme/colors';
/** Loads Razorpay Checkout once and opens it. Resolves with the success payload. */
interface RazorpaySuccess {
  razorpay_payment_id: string;
  razorpay_order_id: string;
  razorpay_signature: string;
}

interface RazorpayInstance {
  open: () => void;
  on: (event: string, cb: (r: { error?: { description?: string } }) => void) => void;
}

declare global {
  interface Window {
    Razorpay?: new (options: Record<string, unknown>) => RazorpayInstance;
  }
}

let loading: Promise<void> | null = null;

function loadScript(): Promise<void> {
  if (window.Razorpay) return Promise.resolve();
  loading ??= new Promise<void>((resolve, reject) => {
    const s = document.createElement('script');
    s.src = 'https://checkout.razorpay.com/v1/checkout.js';
    s.async = true;
    s.onload = () => resolve();
    s.onerror = () => {
      loading = null;
      reject(new Error('Could not load Razorpay. Check your internet connection.'));
    };
    document.body.appendChild(s);
  });
  return loading;
}

export async function openRazorpay(options: {
  key: string;
  orderId: string;
  amountPaise: number;
  name: string;
  description: string;
  prefill: { name: string; email: string; contact: string | null };
}): Promise<RazorpaySuccess> {
  await loadScript();
  const Rzp = window.Razorpay;
  if (!Rzp) throw new Error('Razorpay is not available.');

  return new Promise((resolve, reject) => {
    const rzp = new Rzp({
      key: options.key,
      order_id: options.orderId,
      amount: options.amountPaise,
      currency: 'INR',
      name: 'Apollo AMC',
      description: options.description,
      prefill: { name: options.prefill.name, email: options.prefill.email, contact: options.prefill.contact ?? '' },
      notes: { company: options.name },
      theme: { color: color('primary') },
      handler: (r: RazorpaySuccess) => resolve(r),
      modal: { ondismiss: () => reject(new Error('Payment cancelled.')) },
    });
    rzp.on('payment.failed', (r) => reject(new Error(r.error?.description ?? 'Payment failed.')));
    rzp.open();
  });
}
