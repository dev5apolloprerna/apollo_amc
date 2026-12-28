# Mobile app — setup and push notifications

The Flutter app lives in `mobile/` (see `mobile/README.md` for building and running it).
It talks to the same API as the web app; the only server-side settings are below.

## Server address

* Local testing: `http://YOUR-PC-IP:5173/api/v1` (the Vite dev server forwards `/api` to Laravel), PC and phone on the same Wi-Fi.
* Production: `https://api.yourdomain.com/api/v1` — always https. Build with
  `flutter build apk --release --dart-define=API_BASE_URL=https://api.yourdomain.com/api/v1`.

## Forcing an update

`GET /api/v1/app-config` returns `MOBILE_MIN_VERSION`, `MOBILE_LATEST_VERSION` and `MOBILE_UPDATE_URL` from `.env`,
so a later app version can ask users to update. Change them and run `php artisan config:cache`.

## Push notifications (optional)

Without push the app still shows every alert in its Alerts tab. To also get phone notifications:

1. Firebase console → create a project → *Project settings → Service accounts → Generate new private key*.
2. Copy the JSON to the server **outside** the web root, e.g. `/var/www/apollo/secure/firebase.json`, readable only by the web user (`chmod 640`).
3. `.env`: `FIREBASE_CREDENTIALS=/var/www/apollo/secure/firebase.json`, then `php artisan config:cache`.
4. `GET /api/v1/app-config` now shows `"push_enabled": true`.
5. In the app, add Firebase Messaging (steps in `mobile/README.md` §6) so each phone registers its token with `POST /devices`.

Every in-app notification (job assigned, complaint assigned, reminders…) is then also sent to that user's registered phones.
Tokens Firebase reports as unregistered are removed automatically. The service-account file is a secret: never commit it.
