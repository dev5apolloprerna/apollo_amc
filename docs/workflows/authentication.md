# Authentication & Session Workflow

```mermaid
sequenceDiagram
    participant B as Browser (web)
    participant A as API
    participant DB as MySQL/Redis
    B->>A: POST /auth/login {email, password}
    A->>DB: verify password, active membership, company not suspended
    A->>DB: insert refresh_tokens(session_id, sha256(token))
    A-->>B: 200 {access_token (15 min), me}<br/>Set-Cookie amc_rt (HttpOnly, Strict, path=/api/v1/auth)<br/>Set-Cookie amc_csrf (readable)
    B->>A: GET /roles  Authorization: Bearer access
    A->>DB: verify JWT (aud+secret), session live?, membership(cid,mid,sub)
    A-->>B: 200 (tenant-scoped)
    Note over B: access token expires
    B->>A: POST /auth/refresh (cookie) X-CSRF-Token
    A->>DB: lock row; mark used; issue new token in same session
    A-->>B: 200 new access token + rotated cookies
    Note over A: Presenting an already-used refresh token ⇒ whole session revoked + audit log
    B->>A: POST /auth/logout
    A->>DB: revoke session; cached "session live" flag cleared
```

Mobile (Flutter, Phase 7) sends `X-Client-Type: mobile`: refresh tokens travel in the JSON body and are kept in secure storage; no cookies or CSRF.

| Event | Effect |
|---|---|
| Logout | Current session revoked; its access tokens fail within one request (session cache is cleared). |
| Password reset | `token_version` bumped and all sessions revoked. |
| User disabled / membership disabled | Next request fails (checked on every request); refresh revokes the session. |
| Company suspended | 403 on every company request and on login. |
| Refresh token replay | Session revoked, `auth.refresh_token_reuse` audit entry. |

Web refreshes are single-flight per tab and serialised across tabs via `navigator.locks`, so two tabs never present the same single-use refresh token.
