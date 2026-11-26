import 'package:flutter/material.dart';

import '../alerts.dart';
import '../api.dart';
import '../session.dart';
import '../ui.dart';
import 'job_screen.dart';

/// My Jobs: New / Accepted / In Progress / Completed.
class JobsScreen extends StatefulWidget {
  const JobsScreen({super.key});

  @override
  State<JobsScreen> createState() => _JobsScreenState();
}

class _JobsScreenState extends State<JobsScreen> with SingleTickerProviderStateMixin, WidgetsBindingObserver {
  static const _tabs = ['New', 'Accepted', 'In Progress', 'Completed'];
  static const _emptyText = [
    'No new job right now.',
    'No accepted job waiting to start.',
    'No job in progress.',
    'No completed job yet.',
  ];

  late final TabController _tabController = TabController(length: _tabs.length, vsync: this);
  List<dynamic>? _jobs;
  String? _error;
  bool _firstLoad = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    Alerts.changed.addListener(_load);
    _load();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    Alerts.changed.removeListener(_load);
    _tabController.dispose();
    super.dispose();
  }

  /// Reload when the engineer comes back to the app.
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _load();
      Alerts.check();
    }
  }

  /// Which tab a job belongs to.
  static int _tabOf(String status) {
    switch (status) {
      case 'assigned':
        return 0;
      case 'accepted':
        return 1;
      case 'work_completed':
      case 'completed':
      case 'cancelled':
        return 3;
      default:
        return 2;
    }
  }

  Future<void> _load() async {
    try {
      final data = await Api.I.get('engineer/my-jobs') as List<dynamic>;
      if (!mounted) return;
      setState(() {
        _jobs = data;
        _error = null;
      });
      if (_firstLoad) {
        _firstLoad = false;
        // Open the tab that needs attention first.
        for (final tab in [0, 2, 1]) {
          if (data.any((j) => _tabOf(j['status'].toString()) == tab)) {
            _tabController.index = tab;
            break;
          }
        }
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _open(Map<String, dynamic> job) async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => JobScreen(jobId: job['id'] as int)));
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final jobs = _jobs;
    int count(int tab) => jobs == null ? 0 : jobs.where((j) => _tabOf(j['status'].toString()) == tab).length;

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Jobs'),
        actions: [
          Center(
            child: Padding(
              padding: const EdgeInsets.only(right: 4),
              child: Text(Session.name, style: const TextStyle(color: Colors.white70, fontSize: 13)),
            ),
          ),
          IconButton(icon: const Icon(Icons.refresh), tooltip: 'Refresh', onPressed: _load),
        ],
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabAlignment: TabAlignment.start,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          indicatorColor: Colors.white,
          tabs: [for (var i = 0; i < _tabs.length; i++) Tab(text: '${_tabs[i]} (${count(i)})')],
        ),
      ),
      body: jobs == null
          ? (_error != null
              ? LoadError(_error!, onRetry: _load)
              : const Center(child: CircularProgressIndicator()))
          : TabBarView(
              controller: _tabController,
              children: [
                for (var i = 0; i < _tabs.length; i++)
                  _list(jobs.where((j) => _tabOf(j['status'].toString()) == i).toList(), _emptyText[i]),
              ],
            ),
    );
  }

  Widget _list(List<dynamic> jobs, String emptyText) {
    return RefreshIndicator(
      onRefresh: _load,
      child: jobs.isEmpty
          ? ListView(children: [
              const SizedBox(height: 120),
              const Icon(Icons.inbox_outlined, size: 48, color: mutedText),
              const SizedBox(height: 8),
              Center(child: Text(emptyText, style: const TextStyle(color: mutedText))),
            ])
          : ListView.builder(
              padding: const EdgeInsets.all(12),
              itemCount: jobs.length,
              itemBuilder: (_, i) => _card(jobs[i] as Map<String, dynamic>),
            ),
    );
  }

  Widget _card(Map<String, dynamic> job) {
    final onsite = job['service_mode'] == 'onsite';
    final device = [job['category'], job['device']].where((v) => v != null && v.toString().isNotEmpty).join(' · ');
    return Box(
      onTap: () => _open(job),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Expanded(
            child: Wrap(spacing: 6, crossAxisAlignment: WrapCrossAlignment.center, children: [
              Text(job['job_no'].toString(), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
              if (job['priority'] == 'urgent') const StatusChip('revisit_required', 'Urgent'),
            ]),
          ),
          StatusChip(job['status'].toString(), job['status_label'].toString()),
        ]),
        const SizedBox(height: 6),
        Text(job['customer_name'].toString(), style: const TextStyle(fontSize: 16)),
        Text(device, style: const TextStyle(color: mutedText, fontSize: 13)),
        const SizedBox(height: 8),
        Row(children: [
          Icon(onsite ? Icons.home_outlined : Icons.storefront_outlined, size: 18, color: mutedText),
          const SizedBox(width: 4),
          Text(onsite ? 'Onsite' : 'Offsite', style: const TextStyle(fontSize: 13)),
          const Spacer(),
          if (job['scheduled_at'] != null) ...[
            const Icon(Icons.schedule, size: 16, color: mutedText),
            const SizedBox(width: 4),
            Text(formatTime(job['scheduled_at']), style: const TextStyle(color: mutedText, fontSize: 13)),
          ],
        ]),
      ]),
    );
  }
}
