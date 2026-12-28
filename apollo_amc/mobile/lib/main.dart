import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/api.dart';
import 'core/outbox.dart';
import 'core/session.dart';
import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'ui/theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final api = Api(baseUrl: Session.defaultServer);
  final session = Session(api);
  final outbox = Outbox(api);
  await outbox.load();
  await session.restore();
  runApp(MultiProvider(
    providers: [
      Provider<Api>.value(value: api),
      ChangeNotifierProvider<Session>.value(value: session),
      ChangeNotifierProvider<Outbox>.value(value: outbox),
    ],
    child: const ApolloApp(),
  ));
}

class ApolloApp extends StatelessWidget {
  const ApolloApp({super.key});

  @override
  Widget build(BuildContext context) {
    final session = context.watch<Session>();
    return MaterialApp(
      title: 'Apollo AMC',
      debugShowCheckedModeBanner: false,
      theme: appTheme(),
      // Changing the key on sign-in/out clears any screens left open.
      home: !session.ready
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : session.signedIn
              ? HomeShell(key: ValueKey('home-${session.me!.userId}-${session.me!.companyName}'))
              : const LoginScreen(key: ValueKey('login')),
    );
  }
}
