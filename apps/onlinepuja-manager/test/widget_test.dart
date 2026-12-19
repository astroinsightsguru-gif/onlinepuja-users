import 'package:flutter_test/flutter_test.dart';
import 'package:onlinepuja_manager/main.dart';

void main() {
  testWidgets('OnlinePuja Manager smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const OnlinePujaManagerApp());
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.byType(OnlinePujaManagerApp), findsOneWidget);
    // Fire the analytics HTTP timeout (5s) so no Timer is left pending
    // when the fake-async test zone closes.
    await tester.pump(const Duration(seconds: 6));
  });
}
