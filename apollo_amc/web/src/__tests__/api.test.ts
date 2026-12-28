import axios from 'axios';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { refreshSession, tokenStore } from '@/services/api';

describe('refreshSession', () => {
  afterEach(() => vi.restoreAllMocks());

  it('is single-flight: concurrent callers share one request (refresh tokens are single-use)', async () => {
    const post = vi.spyOn(axios, 'post').mockImplementation(
      () =>
        new Promise((resolve) =>
          setTimeout(() => resolve({ data: { success: true, data: { access_token: 'new-token', token_type: 'Bearer', expires_in: 900, me: {} } } }), 10),
        ),
    );

    const [a, b] = await Promise.all([refreshSession('company'), refreshSession('company')]);

    expect(post).toHaveBeenCalledTimes(1);
    expect(a).toBe(b);
    expect(tokenStore.get('company')).toBe('new-token');
  });

  it('sends the CSRF cookie value as X-CSRF-Token', async () => {
    document.cookie = 'amc_csrf=abc123; path=/';
    const post = vi.spyOn(axios, 'post').mockResolvedValue({ data: { data: { access_token: 't' } } });

    await refreshSession('company');

    const config = post.mock.calls[0]?.[2] as { headers: Record<string, string>; withCredentials: boolean };
    expect(config.headers['X-CSRF-Token']).toBe('abc123');
    expect(config.withCredentials).toBe(true);
  });
});
