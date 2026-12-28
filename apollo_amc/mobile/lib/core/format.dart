import 'package:intl/intl.dart';

final _date = DateFormat('d MMM yyyy');
final _dateTime = DateFormat('d MMM, h:mm a');
final _money = NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2);

String fDate(String? iso) {
  if (iso == null || iso.isEmpty) return '—';
  final d = DateTime.tryParse(iso);
  return d == null ? iso : _date.format(d);
}

String fDateTime(String? iso) {
  if (iso == null || iso.isEmpty) return '—';
  final d = DateTime.tryParse(iso);
  return d == null ? iso : _dateTime.format(d.toLocal());
}

String fMoney(Object? v) => _money.format(num.tryParse('$v') ?? 0);

/// "in_progress" → "In progress"
String label(String? v) {
  if (v == null || v.isEmpty) return '—';
  final s = v.replaceAll('_', ' ');
  return s[0].toUpperCase() + s.substring(1);
}

String todayIso() => DateFormat('yyyy-MM-dd').format(DateTime.now());

String ago(String? iso) {
  final d = DateTime.tryParse(iso ?? '');
  if (d == null) return '';
  final m = DateTime.now().difference(d.toLocal()).inMinutes;
  if (m < 1) return 'just now';
  if (m < 60) return '$m min ago';
  if (m < 1440) return '${m ~/ 60} h ago';
  return _date.format(d.toLocal());
}
