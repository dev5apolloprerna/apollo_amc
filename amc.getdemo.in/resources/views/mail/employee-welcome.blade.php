Hello {{ $name }},

{{ $companyName }} has added you to their Apollo AMC workspace.

Sign in: {{ $loginUrl }}
Email: {{ $email }}
@if ($existingAccount)
Use your existing Apollo AMC password. If you belong to more than one company you will be asked which one to open.
@else
Your administrator will share your temporary password. Please change it after signing in (use "Forgot password?" on the sign-in page).
@endif

— Apollo AMC by Apollo Infotech
