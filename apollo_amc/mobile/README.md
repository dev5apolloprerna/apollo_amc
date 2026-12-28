# Apollo AMC — mobile app (Flutter, Phase 7)

One app for **technicians** (My jobs → start → checklist, photos, signature → submit, works offline)
and **managers / office staff** (Overview, Visits, Complaints, assign technicians). It uses the same
REST API as the web app (`/api/v1`) — nothing separate to host.

## What it does

| Who | Screens |
|---|---|
| Technician | My jobs (Today / In progress / Upcoming / Overdue / Completed), job details with Call + Directions, **Start job** (records GPS), **Complete job** (checklist, work done, parts, before/after photos, customer signature), complaints assigned to them (can mark *waiting for parts / customer*), alerts, profile |
| Manager / office | Overview (today's numbers, today's visits, urgent complaints), all visits with Unassigned filter and **Assign**, complaints with search + filters, **New complaint** (shows AMC/warranty coverage), assign/reassign, change status, alerts |
| Everyone | Sign in (picks the company if you belong to several), stays signed in (refresh token in the phone's secure storage), alerts with unread badge, sign out |

**Offline:** if the phone has no signal when a report is submitted, the report and its photos are
kept on the phone and upload by themselves when the connection is back (every 2 minutes and on
network change). Profile → *Waiting to upload* shows them, with *Upload now* / *Discard*.

## 1. Install Flutter (once)

1. Install Flutter (stable) from https://docs.flutter.dev/get-started/install/windows and Android Studio (for the Android SDK).
2. In a new terminal: `flutter doctor` — fix anything marked ✗ for Android (accept licences with `flutter doctor --android-licenses`).

## 2. Create the platform folders (once)

This folder holds the app code (`lib/`), `pubspec.yaml` and the Android manifest. Flutter generates the rest:

```bat
cd C:\wamp64\www\AMC\mobile
flutter create . --project-name apollo_amc --org com.apolloinfotech --platforms android,ios
flutter pub get
```

`flutter create .` keeps the files that already exist (our `lib/`, `AndroidManifest.xml`, test) and only adds what is missing.
If `flutter pub get` reports a version conflict, run `flutter pub upgrade --major-versions`.

## 3. Run it on your phone against your PC (local testing)

1. Start the project on the PC with `START.bat` (API + web). The PC and phone must be on the **same Wi-Fi**.
2. Find the PC's IP (START.bat prints it, or `ipconfig` → IPv4, e.g. `192.168.1.20`).
3. Phone: enable *Developer options* → *USB debugging*, connect by USB, then:

```bat
flutter run --dart-define=API_BASE_URL=http://192.168.1.20:5173/api/v1
```

(You can also leave out `--dart-define` and type the address on the login screen → *Server settings*.)

Demo logins: `tech@demo.apolloamc.test` (technician view) and `manager@demo.apolloamc.test` (manager view), password `Password@123`.

## 4. Build an APK to share

```bat
flutter build apk --release --dart-define=API_BASE_URL=https://api.yourdomain.com/api/v1
```

The file is `build\app\outputs\flutter-apk\app-release.apk`. For the Play Store build an app bundle
(`flutter build appbundle`), sign it with your own upload key (https://docs.flutter.dev/deployment/android),
and set `android:usesCleartextTraffic="false"` in `android/app/src/main/AndroidManifest.xml`.

## 5. iOS (optional, needs a Mac)

Add to `ios/Runner/Info.plist`:

```xml
<key>NSCameraUsageDescription</key><string>Take photos of the equipment for the service report.</string>
<key>NSPhotoLibraryUsageDescription</key><string>Attach photos to the service report.</string>
<key>NSLocationWhenInUseUsageDescription</key><string>Record where a job was started and completed.</string>
```

## 6. Push notifications (optional)

The server already sends pushes when `FIREBASE_CREDENTIALS` is set (see `docs/integrations/mobile-app.md`).
To receive them in the app:

1. Create a Firebase project, add an Android app with package `com.apolloinfotech.apollo_amc`, download
   `google-services.json` into `android/app/`, and follow https://firebase.google.com/docs/flutter/setup.
2. `flutter pub add firebase_core firebase_messaging`
3. After sign-in, register the token with the API:

```dart
await Firebase.initializeApp();
final token = await FirebaseMessaging.instance.getToken();
if (token != null) await api.post('/devices', {'token': token, 'platform': 'android'});
// on sign-out: await api.delete('/devices', {'token': token});
```

Without Firebase the app still shows every alert in the **Alerts** tab (badge refreshes every 2 minutes).

## Code map

```text
lib/
  main.dart                 app start, providers, signed-in / signed-out switch
  core/api.dart             Dio client: Bearer token, X-Client-Type: mobile, one shared refresh on 401, ApiError
  core/session.dart         login (+ company choice), refresh token in secure storage, /auth/me, permissions
  core/outbox.dart          offline queue for service reports (+ photos kept in app storage)
  core/format.dart          dates, ₹ amounts, labels
  ui/theme.dart, widgets.dart
  screens/                  login, home_shell (bottom tabs), overview, visits, job, report,
                            complaints, complaint, new_complaint, notifications, profile
```
