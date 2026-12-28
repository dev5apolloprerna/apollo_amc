import 'package:apollo_amc/core/format.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('labels and money format', () {
    expect(label('waiting_for_parts'), 'Waiting for parts');
    expect(label(null), '—');
    expect(fMoney(1180), contains('1,180.00'));
    expect(fDate('2026-04-01'), '1 Apr 2026');
  });
}
