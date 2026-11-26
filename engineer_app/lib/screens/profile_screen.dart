import 'package:flutter/material.dart';

import '../api.dart';
import '../session.dart';
import '../ui.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key, required this.onLogout});
  final VoidCallback onLogout;

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  static const _types = {'onsite': 'Onsite', 'offsite': 'Offsite', 'both': 'Onsite and Offsite'};
  static const _availability = {'available': 'Available', 'busy': 'Busy', 'on_leave': 'On Leave'};

  Map<String, dynamic>? _me;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final data = await Api.I.get('engineer/me') as Map<String, dynamic>;
      if (mounted) setState(() => _me = data);
    } on ApiException {
      // The name saved on the phone is still shown.
    }
  }

  Future<void> _logout() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Logout?'),
        content: const Text('You will not get new job alerts until you log in again.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Back')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Logout')),
        ],
      ),
    );
    if (yes != true) return;
    try {
      await Api.I.post('engineer/logout');
    } on ApiException {
      // Offline: the phone still forgets the login.
    }
    widget.onLogout();
  }

  @override
  Widget build(BuildContext context) {
    final me = _me;
    final skills = ((me?['skills'] as List?) ?? []).join(', ');
    return Scaffold(
      appBar: AppBar(title: const Text('My Profile')),
      body: ListView(padding: const EdgeInsets.all(12), children: [
        Box(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text((me?['name'] ?? Session.name).toString(), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
            if (me != null) ...[
              Text((me['mobile'] ?? '').toString(), style: const TextStyle(color: mutedText)),
              const SizedBox(height: 14),
              const Label('Work type'),
              Text(_types[me['engineer_type']] ?? '-'),
              const SizedBox(height: 12),
              const Label('Can repair'),
              Text(skills.isEmpty ? '-' : skills),
              const SizedBox(height: 12),
              const Label('Availability'),
              Text(_availability[me['availability']] ?? '-'),
            ],
            const SizedBox(height: 14),
            const Text('To change these details or your password, ask the shop owner.',
                style: TextStyle(color: mutedText, fontSize: 13)),
          ]),
        ),
        Box(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Label('Server'),
            Text(Session.server),
          ]),
        ),
        OutlinedButton.icon(
          onPressed: _logout,
          icon: const Icon(Icons.logout),
          label: const Text('Logout'),
          style: OutlinedButton.styleFrom(
            foregroundColor: Colors.red.shade700,
            minimumSize: const Size.fromHeight(50),
          ),
        ),
      ]),
    );
  }
}
