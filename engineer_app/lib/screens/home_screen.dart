import 'package:flutter/material.dart';

import '../alerts.dart';
import 'job_screen.dart';
import 'jobs_screen.dart';
import 'parts_screen.dart';
import 'profile_screen.dart';

/// After login: "My Jobs", "My Parts" and "Profile" with a bottom bar.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.onLogout});
  final VoidCallback onLogout;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int _tab = 0;

  /// Tells the "My Parts" tab to load the latest counts.
  final _partsReload = ValueNotifier<int>(0);

  @override
  void initState() {
    super.initState();
    Alerts.askPermission();
    Alerts.start();
    Alerts.openJob.addListener(_openJobFromAlert);
    WidgetsBinding.instance.addPostFrameCallback((_) => _openJobFromAlert());
  }

  @override
  void dispose() {
    Alerts.openJob.removeListener(_openJobFromAlert);
    Alerts.stop();
    _partsReload.dispose();
    super.dispose();
  }

  /// The engineer tapped a notification: open that job.
  void _openJobFromAlert() {
    final id = Alerts.openJob.value;
    if (id == null || !mounted) return;
    Alerts.openJob.value = null;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => JobScreen(jobId: id)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(index: _tab, children: [
        const JobsScreen(),
        PartsScreen(reload: _partsReload),
        ProfileScreen(onLogout: widget.onLogout),
      ]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) {
          if (i == 1) _partsReload.value++;
          setState(() => _tab = i);
        },
        destinations: const [
          NavigationDestination(icon: Icon(Icons.assignment_outlined), selectedIcon: Icon(Icons.assignment), label: 'My Jobs'),
          NavigationDestination(icon: Icon(Icons.inventory_2_outlined), selectedIcon: Icon(Icons.inventory_2), label: 'My Parts'),
          NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Profile'),
        ],
      ),
    );
  }
}
