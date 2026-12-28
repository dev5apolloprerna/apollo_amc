// Apollo AMC mobile design: every colour and the app theme live in this one file.
// Keep the colours equal to web/src/theme/tokens.css so the web and the app match.
import 'package:flutter/material.dart';

const navy = Color(0xFF173B70);
const teal = Color(0xFF0D9488);
const amber = Color(0xFFD97706);
const red = Color(0xFFDC2626);
const green = Color(0xFF16A34A);
const muted = Color(0xFF556076);
const canvas = Color(0xFFF5F7FB);

ThemeData appTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: navy, primary: navy, secondary: teal, surface: Colors.white);
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: canvas,
    appBarTheme: const AppBarTheme(backgroundColor: Colors.white, foregroundColor: navy, elevation: 0, scrolledUnderElevation: 1, centerTitle: false),
    cardTheme: CardThemeData(color: Colors.white, elevation: 0, margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: const BorderSide(color: Color(0xFFE2E7F0)))),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
    ),
    filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(minimumSize: const Size(48, 48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)))),
    outlinedButtonTheme: OutlinedButtonThemeData(style: OutlinedButton.styleFrom(minimumSize: const Size(48, 44), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)))),
  );
}

Color statusColor(String? s) {
  switch (s) {
    case 'completed':
    case 'service_completed':
    case 'customer_acknowledged':
    case 'approved':
    case 'covered':
    case 'paid':
      return green;
    case 'overdue':
    case 'cancelled':
    case 'critical':
    case 'breached':
    case 'reopened':
    case 'failed':
      return red;
    case 'in_progress':
    case 'viewed':
      return navy;
    case 'on_hold':
    case 'high':
    case 'waiting_for_parts':
    case 'waiting_for_customer':
    case 'received':
    case 'due_soon':
    case 'rescheduled':
      return amber;
    case 'assigned':
    case 'customer_confirmed':
    case 'technician_assigned':
    case 'submitted':
    case 'medium':
      return teal;
    default:
      return muted;
  }
}
