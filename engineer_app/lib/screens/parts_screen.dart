import 'package:flutter/material.dart';

import '../alerts.dart';
import '../api.dart';
import '../ui.dart';

/// My Parts: the parts the shop gave to me and how many I still have.
/// The count goes down by itself when I use a part on a job.
class PartsScreen extends StatefulWidget {
  const PartsScreen({super.key, required this.reload});

  /// Changes when the engineer opens this tab, so the list is fresh.
  final ValueNotifier<int> reload;

  @override
  State<PartsScreen> createState() => _PartsScreenState();
}

class _PartsScreenState extends State<PartsScreen> {
  List<dynamic>? _items;
  List<dynamic> _history = const [];
  String? _error;

  @override
  void initState() {
    super.initState();
    widget.reload.addListener(_load);
    Alerts.changed.addListener(_load);
    _load();
  }

  @override
  void dispose() {
    widget.reload.removeListener(_load);
    Alerts.changed.removeListener(_load);
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final data = await Api.I.get('engineer/parts') as Map<String, dynamic>;
      if (!mounted) return;
      setState(() {
        _items = (data['items'] as List?) ?? [];
        _history = (data['history'] as List?) ?? [];
        _error = null;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = _items;
    return Scaffold(
      appBar: AppBar(
        title: const Text('My Parts'),
        actions: [IconButton(icon: const Icon(Icons.refresh), tooltip: 'Refresh', onPressed: _load)],
      ),
      body: items == null
          ? (_error != null ? LoadError(_error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(padding: const EdgeInsets.all(12), children: [
                _stockBox(items),
                if (_history.isNotEmpty) _historyBox(),
              ]),
            ),
    );
  }

  Widget _stockBox(List<dynamic> items) {
    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('Parts with me', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        if (items.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 18),
            child: Center(
              child: Text('You have no parts right now.\nThe shop gives parts to you from the office.',
                  textAlign: TextAlign.center, style: TextStyle(color: mutedText)),
            ),
          ),
        for (final p in items)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 8),
            child: Row(children: [
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(p['name'].toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
                  Text('Price ${money(p['price'])}', style: const TextStyle(color: mutedText, fontSize: 13)),
                ]),
              ),
              Text(qtyText(p['qty']), style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: brand)),
            ]),
          ),
        if (items.isNotEmpty)
          const Text('To use a part, open the job and press "Use a Part from My Stock". The count goes down by itself.',
              style: TextStyle(color: mutedText, fontSize: 13)),
      ]),
    );
  }

  Widget _historyBox() {
    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('History', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        for (final h in _history)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(children: [
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(h['name'].toString()),
                  Text('${h['text']} · ${formatTime(h['at'])}', style: const TextStyle(color: mutedText, fontSize: 12)),
                ]),
              ),
              Text(
                '${(h['qty'] as num) > 0 ? '+' : ''}${qtyText(h['qty'])}',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: (h['qty'] as num) > 0 ? const Color(0xFF15803D) : const Color(0xFFB91C1C),
                ),
              ),
            ]),
          ),
      ]),
    );
  }
}
