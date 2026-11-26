import 'package:flutter/material.dart';

import '../api.dart';
import '../session.dart';
import '../ui.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.onLoggedIn});
  final VoidCallback onLoggedIn;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _server = TextEditingController(text: Session.server);
  final _username = TextEditingController(text: Session.username);
  final _password = TextEditingController();
  bool _busy = false;
  bool _showServer = Session.server.isEmpty;
  bool _hidePassword = true;

  @override
  void dispose() {
    _server.dispose();
    _username.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    final server = Api.cleanUrl(_server.text);
    final username = _username.text.trim();
    if (server.isEmpty) {
      setState(() => _showServer = true);
      showMessage(context, 'Please enter the server address given by the shop.', error: true);
      return;
    }
    if (username.isEmpty || _password.text.isEmpty) {
      showMessage(context, 'Please enter your username and password.', error: true);
      return;
    }

    setState(() => _busy = true);
    try {
      await Session.saveServer(server);
      final data = await Api.I.post('engineer/login', {'username': username, 'password': _password.text});
      await Session.saveLogin(data['token'].toString(), data['engineer']['name'].toString(), username);
      widget.onLoggedIn();
    } on ApiException catch (e) {
      if (mounted) showMessage(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: brandDark,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: Column(children: [
              const Icon(Icons.build_circle, size: 64, color: Colors.white),
              const SizedBox(height: 8),
              const Text('Service Center',
                  style: TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800)),
              const Text('Engineer App', style: TextStyle(color: Colors.white70)),
              const SizedBox(height: 24),
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  TextField(
                    controller: _username,
                    textInputAction: TextInputAction.next,
                    autocorrect: false,
                    decoration: const InputDecoration(
                      labelText: 'Username or mobile number',
                      prefixIcon: Icon(Icons.person_outline),
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: _password,
                    obscureText: _hidePassword,
                    onSubmitted: (_) => _login(),
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(
                        icon: Icon(_hidePassword ? Icons.visibility : Icons.visibility_off),
                        onPressed: () => setState(() => _hidePassword = !_hidePassword),
                      ),
                    ),
                  ),
                  if (_showServer) ...[
                    const SizedBox(height: 14),
                    TextField(
                      controller: _server,
                      keyboardType: TextInputType.url,
                      autocorrect: false,
                      decoration: const InputDecoration(
                        labelText: 'Server address',
                        hintText: 'http://192.168.1.10/Racehp',
                        helperText: 'Ask the shop owner for this address.',
                        prefixIcon: Icon(Icons.dns_outlined),
                      ),
                    ),
                  ],
                  const SizedBox(height: 20),
                  BigButton(_busy ? 'Please wait...' : 'Login', icon: Icons.login, onPressed: _busy ? null : _login),
                  if (!_showServer)
                    TextButton(
                      onPressed: () => setState(() => _showServer = true),
                      child: const Text('Change server address'),
                    ),
                ]),
              ),
            ]),
          ),
        ),
      ),
    );
  }
}
