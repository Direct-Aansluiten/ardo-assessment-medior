import 'package:ardo_app/utils/dutch_format.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('formats a date with the Dutch month name', () {
    expect(formatDutchDate(DateTime(2026, 3, 12)), '12 maart 2026');
    expect(formatDutchDate(DateTime(2026, 10, 1)), '1 oktober 2026');
  });
}
