<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Mail\PasswordResetMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Forgot/reset password and email verification for company users.
 * Tokens are random, single-use, stored only as SHA-256 hashes, and expire.
 */
class AccountRecoveryService
{
    public function __construct(
        private readonly SessionService $sessions,
        private readonly AuditLogger $audit,
    ) {}

    /** Always succeeds from the caller's point of view (no account enumeration). */
    public function sendResetLink(string $email): void
    {
        $email = Str::lower(trim($email));
        $user = User::where('email', $email)->where('status', 'active')->first();
        if (! $user) {
            return;
        }

        $token = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email, 'audience' => 'company'],
            ['token_hash' => hash('sha256', $token), 'created_at' => now()],
        );

        $url = config('apollo.frontend_url').'/reset-password?'.http_build_query(['token' => $token, 'email' => $email]);
        Mail::to($user->email)->send(new PasswordResetMail($user->name, $url, (int) config('apollo.password_reset_minutes')));
    }

    public function reset(string $email, string $token, string $newPassword): void
    {
        $email = Str::lower(trim($email));
        $row = DB::table('password_reset_tokens')->where('email', $email)->where('audience', 'company')->first();

        $valid = $row
            && hash_equals($row->token_hash, hash('sha256', $token))
            && now()->subMinutes((int) config('apollo.password_reset_minutes'))->lt($row->created_at);

        if (! $valid) {
            throw ApiException::validation(['token' => ['This password reset link is invalid or has expired.']]);
        }

        $user = User::where('email', $email)->firstOrFail();

        DB::transaction(function () use ($user, $email, $newPassword) {
            $user->password = $newPassword;          // hashed by cast
            $user->token_version = $user->token_version + 1;
            if (! $user->email_verified_at) {
                $user->email_verified_at = now();    // possession of the inbox proven
            }
            $user->save();
            DB::table('password_reset_tokens')->where('email', $email)->where('audience', 'company')->delete();
        });

        $this->sessions->revokeAllFor('user', $user->id, 'password_reset');
        $this->audit->record('auth.password_reset', $user, ['company_id' => null, 'actor_type' => 'user', 'actor_id' => $user->id]);
    }

    /** Sends the verification email and returns the link (exposed to the browser only in local development). */
    public function sendVerification(User $user): ?string
    {
        if ($user->hasVerifiedEmail()) {
            return null;
        }
        $token = Str::random(64);
        DB::table('email_verification_tokens')->where('user_id', $user->id)->whereNull('used_at')->delete();
        DB::table('email_verification_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours((int) config('apollo.email_verification_hours')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $url = config('apollo.frontend_url').'/verify-email?'.http_build_query(['token' => $token]);
        Mail::to($user->email)->send(new VerifyEmailMail($user->name, $url));

        return $url;
    }

    public function verify(string $token): User
    {
        $row = DB::table('email_verification_tokens')->where('token_hash', hash('sha256', $token))->first();
        if (! $row || $row->used_at || now()->gt($row->expires_at)) {
            throw ApiException::validation(['token' => ['This verification link is invalid or has expired.']]);
        }

        $user = User::findOrFail($row->user_id);
        DB::transaction(function () use ($user, $row) {
            DB::table('email_verification_tokens')->where('id', $row->id)->update(['used_at' => now()]);
            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        });
        $this->audit->record('auth.email_verified', $user, ['company_id' => null, 'actor_type' => 'user', 'actor_id' => $user->id]);

        return $user;
    }
}
