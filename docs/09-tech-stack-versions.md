# Selected Dependency Versions

Pinned to major/minor lines known to be mutually compatible. Run `composer outdated` / `npm outdated` at install time and accept patch/minor updates only; major upgrades go through a change request.

## Backend (PHP ≥ 8.2, tested target 8.3)
| Package | Constraint | Purpose |
|---|---|---|
| laravel/framework | ^12.0 | Framework |
| firebase/php-jwt | ^6.10 | JWT encode/decode |
| razorpay/razorpay | ^2.9 | Payments (Phase 2) |
| maatwebsite/excel | ^3.1 | .xlsx import/export (Phase 3/5) |
| barryvdh/laravel-dompdf | ^3.0 | PDF generation |
| darkaonline/l5-swagger | ^9.0 | OpenAPI UI |
| predis/predis or ext-redis | ext-redis | Cache, queues, rate limiting |
| simplesoftwareio/simple-qrcode | ^4.2 | QR codes (Phase 4) |
| phpunit/phpunit | ^11.0 | Tests |
| laravel/pint | ^1.18 | Code style |

## Web (Node ≥ 20)
| Package | Version | Purpose |
|---|---|---|
| react, react-dom | ^18.3.1 | UI |
| vite | ^6.0 | Build |
| @vitejs/plugin-react | ^4.3 | |
| typescript | ~5.6 | |
| tailwindcss | ^3.4.14 | Styling (with postcss, autoprefixer) |
| react-router-dom | ^6.28 | Routing |
| @tanstack/react-query | ^5.59 | Server state |
| axios | ^1.7 | HTTP |
| react-hook-form | ^7.53 | Forms |
| zod + @hookform/resolvers | ^3.23 / ^3.9 | Schema validation |
| recharts | ^2.13 | Charts |
| sonner | ^1.7 | Toasts |
| lucide-react | ^0.460 | Icons |
| clsx | ^2.1 | Class helpers |
| vitest + @testing-library/react + msw | ^2.1 / ^16 / ^2.6 | Tests |

## Mobile (Phase 7)
Flutter 3.24+ stable, Dart 3.5+, flutter_riverpod ^2.6, dio ^5.7, flutter_secure_storage ^9.2, firebase_messaging ^15, mobile_scanner ^6, image_picker ^1.1, signature ^5.5, pdfx ^2.8 — to be re-confirmed when Phase 7 starts.

## Infrastructure
Ubuntu 24.04 LTS, Nginx 1.24+, PHP-FPM 8.3, MySQL 8.0/8.4 LTS, Redis 7, Supervisor for queue workers, Certbot for TLS.
