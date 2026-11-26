import 'package:flutter/material.dart';

import 'alerts.dart';
import 'api.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'session.dart';
import 'ui.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Session.load();
  await Alerts.init();
  runApp(const EngineerApp());
}

class EngineerApp extends StatefulWidget {
  const EngineerApp({super.key});

  @override
  State<EngineerApp> createState() => _EngineerAppState();
}

class _EngineerAppState extends State<EngineerApp> {
  final _navigator = GlobalKey<NavigatorState>();
  bool _loggedIn = Session.loggedIn;

  @override
  void initState() {
    super.initState();
    // The server refused the token (password changed, or engineer disabled).
    Api.I.onLoggedOut = _logout;
  }

  Future<void> _logout() async {
    if (!_loggedIn) return;
    Alerts.stop();
    await Session.clearLogin();
    _navigator.currentState?.popUntil((route) => route.isFirst);
    if (mounted) setState(() => _loggedIn = false);
  }

  @override
  Widget build(BuildContext context) {
    final inputBorder = OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: const BorderSide(color: lineColor),
    );
    return MaterialApp(
      title: 'Service Engineer',
      debugShowCheckedModeBanner: false,
      navigatorKey: _navigator,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: brand, primary: brand),
        scaffoldBackgroundColor: pageBg,
        appBarTheme: const AppBarTheme(
          backgroundColor: brandDark,
          foregroundColor: Colors.white,
          elevation: 0,
          titleTextStyle: TextStyle(color: Colors.white, fontSize: 19, fontWeight: FontWeight.w700),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: Colors.white,
          border: inputBorder,
          enabledBorder: inputBorder,
          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        ),
        outlinedButtonTheme: OutlinedButtonThemeData(
          style: OutlinedButton.styleFrom(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 12),
          ),
        ),
      ),
      home: _loggedIn
          ? HomeScreen(onLogout: _logout)
          : LoginScreen(onLoggedIn: () => setState(() => _loggedIn = true)),
    );
  }
}
