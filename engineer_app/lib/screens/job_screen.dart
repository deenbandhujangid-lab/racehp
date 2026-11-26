import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../session.dart';
import '../ui.dart';
import 'complete_screen.dart';

/// One job. The big button always shows the next step.
class JobScreen extends StatefulWidget {
  const JobScreen({super.key, required this.jobId});
  final int jobId;

  @override
  State<JobScreen> createState() => _JobScreenState();
}

class _JobScreenState extends State<JobScreen> {
  /// Words on the big "next step" button.
  static const _buttonText = <String, (String, IconData)>{
    'on_the_way': ('Start Travel (On The Way)', Icons.directions_car),
    'reached_customer': ('I Reached the Customer', Icons.place),
    'work_started': ('Start Work', Icons.build),
    'device_received': ('Device Received', Icons.inventory_2),
    'diagnosis_started': ('Start Diagnosis', Icons.search),
    'work_in_progress': ('Start Work', Icons.build),
    'on_hold': ('Put Work On Hold', Icons.pause),
    'work_resumed': ('Resume Work', Icons.play_arrow),
  };

  Map<String, dynamic>? _job;
  String? _error;
  bool _busy = false;
  final _note = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  String get _path => 'engineer/jobs/${widget.jobId}';

  Future<void> _load() async {
    try {
      final data = await Api.I.get(_path) as Map<String, dynamic>;
      if (mounted) {
        setState(() {
          _job = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  /// Runs one action, shows the result and reloads the job.
  Future<void> _run(Future<void> Function() action, String doneText, {bool closeAfter = false}) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await action();
      if (!mounted) return;
      showMessage(context, doneText);
      if (closeAfter) {
        Navigator.of(context).pop();
        return;
      }
      await _load();
    } on ApiException catch (e) {
      if (mounted) showMessage(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _reject() async {
    final reason = TextEditingController();
    final text = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Reject this job?'),
        content: TextField(
          controller: reason,
          autofocus: true,
          maxLength: 200,
          decoration: const InputDecoration(labelText: 'Why are you rejecting?'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Back')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Colors.red.shade700),
            onPressed: () => Navigator.pop(ctx, reason.text.trim()),
            child: const Text('Reject Job'),
          ),
        ],
      ),
    );
    if (text == null) return;
    if (text.isEmpty) {
      if (mounted) showMessage(context, 'Please write the reason for rejecting the job.', error: true);
      return;
    }
    await _run(() => Api.I.post('$_path/reject', {'reason': text}),
        'Job rejected. The shop will give it to another engineer.',
        closeAfter: true);
  }

  Future<void> _saveNote() async {
    final text = _note.text.trim();
    if (text.isEmpty) {
      showMessage(context, 'Please write a note.', error: true);
      return;
    }
    await _run(() async {
      await Api.I.post('$_path/work-log', {'note': text});
      _note.clear();
    }, 'Note saved.');
  }

  Future<void> _addPhoto(ImageSource source) async {
    final picker = ImagePicker();
    final paths = <String>[];
    try {
      if (source == ImageSource.camera) {
        final shot = await picker.pickImage(source: source, maxWidth: 1600, imageQuality: 75);
        if (shot != null) paths.add(shot.path);
      } else {
        final picked = await picker.pickMultiImage(maxWidth: 1600, imageQuality: 75, limit: 5);
        paths.addAll(picked.map((x) => x.path));
      }
    } catch (_) {
      if (mounted) showMessage(context, 'Could not open the camera or gallery.', error: true);
      return;
    }
    if (paths.isEmpty) return;
    await _run(() => Api.I.upload('$_path/attachments', photoPaths: paths.take(5).toList()), 'Photo uploaded.');
  }

  Future<void> _openLink(String url) async {
    final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
    if (!ok && mounted) showMessage(context, 'Could not open this on your phone.', error: true);
  }

  Future<void> _complete() async {
    final done = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => CompleteScreen(job: _job!)),
    );
    if (done == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    final job = _job;
    return Scaffold(
      appBar: AppBar(title: Text(job == null ? 'Job' : job['job_no'].toString())),
      body: job == null
          ? (_error != null ? LoadError(_error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(padding: const EdgeInsets.all(12), children: [
                _statusBox(job),
                _customerBox(job),
                _deviceBox(job),
                if (job['can_add_notes'] == true) _notesBox(),
                if ((job['work_logs'] as List).isNotEmpty) _logsBox(job),
                _historyBox(job),
              ]),
            ),
    );
  }

  Widget _statusBox(Map<String, dynamic> job) {
    final status = job['status'].toString();
    final onsite = job['service_mode'] == 'onsite';
    final next = (job['next_statuses'] as List).cast<String>();

    // Progress line.
    final path = onsite
        ? ['accepted', 'on_the_way', 'reached_customer', 'work_started', 'work_completed']
        : ['accepted', 'device_received', 'diagnosis_started', 'work_in_progress', 'work_completed'];
    var pos = path.indexOf(status);
    if (pos < 0) {
      pos = (status == 'on_hold' || status == 'work_resumed') ? 3 : (status == 'completed' ? 4 : -1);
    }

    final info = <String, (String, Color)>{
      'work_completed': ('You submitted this job. The shop will review and close it.', const Color(0xFF15803D)),
      'completed': ('This job is completed and closed.', const Color(0xFF15803D)),
      'cancelled': ('This job was cancelled by the shop.', mutedText),
      'revisit_required': ('A revisit is needed for this job.', const Color(0xFFB45309)),
    }[status];

    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          Icon(onsite ? Icons.home_outlined : Icons.storefront_outlined, size: 20),
          const SizedBox(width: 6),
          Text(onsite ? 'Onsite job' : 'Offsite job', style: const TextStyle(fontWeight: FontWeight.w700)),
          if (job['priority'] == 'urgent') ...[
            const SizedBox(width: 6),
            const StatusChip('revisit_required', 'Urgent'),
          ],
          const Spacer(),
          StatusChip(status, job['status_label'].toString()),
        ]),
        const SizedBox(height: 10),
        Row(children: [
          for (var i = 0; i < path.length; i++)
            Expanded(
              child: Container(
                height: 6,
                margin: EdgeInsets.only(right: i == path.length - 1 ? 0 : 4),
                decoration: BoxDecoration(
                  color: i <= pos ? brand : lineColor,
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
            ),
        ]),
        const SizedBox(height: 6),
        Text('Last update: ${formatTime(job['updated_at'])}', style: const TextStyle(color: mutedText, fontSize: 12)),
        if (info != null) ...[
          const SizedBox(height: 10),
          Text(info.$1, style: TextStyle(color: info.$2, fontWeight: FontWeight.w600)),
        ],
        if (status == 'assigned') ...[
          const SizedBox(height: 14),
          BigButton('Accept Job',
              color: const Color(0xFF16A34A),
              onPressed: _busy ? null : () => _run(() => Api.I.post('$_path/accept'), 'Job accepted.')),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: _busy ? null : _reject,
            icon: const Icon(Icons.close),
            label: const Text('Reject Job'),
            style: OutlinedButton.styleFrom(foregroundColor: Colors.red.shade700, minimumSize: const Size.fromHeight(46)),
          ),
        ],
        for (final s in next) ...[
          const SizedBox(height: 10),
          if (s == 'on_hold')
            OutlinedButton.icon(
              onPressed: _busy ? null : () => _run(() => Api.I.post('$_path/status', {'status': s}), 'Work is on hold.'),
              icon: const Icon(Icons.pause),
              label: const Text('Put Work On Hold'),
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(46)),
            )
          else
            BigButton(_buttonText[s]?.$1 ?? s,
                icon: _buttonText[s]?.$2,
                onPressed: _busy ? null : () => _run(() => Api.I.post('$_path/status', {'status': s}), 'Status updated.')),
        ],
        if (job['can_complete'] == true) ...[
          const SizedBox(height: 10),
          BigButton('Complete Job', color: const Color(0xFF16A34A), onPressed: _busy ? null : _complete),
        ],
      ]),
    );
  }

  Widget _customerBox(Map<String, dynamic> job) {
    final mobile = job['customer_mobile'].toString();
    final address = (job['address'] ?? '').toString();
    final onsite = job['service_mode'] == 'onsite';
    final hello = Uri.encodeComponent(
        'Hello ${job['customer_name']}, I am ${Session.name} from the service center for your service job ${job['job_no']}.');

    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Label('Customer'),
        Text(job['customer_name'].toString(), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
        const SizedBox(height: 10),
        Row(children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: () => _openLink('tel:$mobile'),
              icon: const Icon(Icons.call),
              label: const Text('Call'),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: OutlinedButton.icon(
              onPressed: () => _openLink('https://wa.me/91$mobile?text=$hello'),
              icon: const Icon(Icons.chat),
              label: const Text('WhatsApp'),
              style: OutlinedButton.styleFrom(foregroundColor: const Color(0xFF15803D)),
            ),
          ),
        ]),
        if (onsite && address.isNotEmpty) ...[
          const SizedBox(height: 12),
          const Label('Address'),
          Text('$address ${job['pincode'] ?? ''}'),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: () => _openLink(
                  'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('$address ${job['pincode'] ?? ''}')}'),
              icon: const Icon(Icons.map_outlined),
              label: const Text('Open Map'),
            ),
          ),
        ],
        if (job['scheduled_at'] != null) ...[
          const SizedBox(height: 12),
          const Label('Date and time'),
          Text(formatTime(job['scheduled_at'])),
        ],
      ]),
    );
  }

  Widget _deviceBox(Map<String, dynamic> job) {
    final device = [job['category'], job['device']].where((v) => v != null && v.toString().isNotEmpty).join(' · ');
    final photos = job['photos'] as List;
    final instructions = (job['instructions'] ?? '').toString();

    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Label('Device'),
        Text(device),
        const SizedBox(height: 12),
        const Label('Problem'),
        Text(job['problem'].toString()),
        if (instructions.isNotEmpty) ...[
          const SizedBox(height: 12),
          const Label('Instructions from shop'),
          Text(instructions),
        ],
        if (photos.isNotEmpty) ...[
          const SizedBox(height: 12),
          const Label('Photos'),
          const SizedBox(height: 4),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final p in photos)
              GestureDetector(
                onTap: () => _showPhoto(p['id'] as int),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.network(
                    Api.I.fileUrl(p['id'] as int),
                    headers: Api.I.authHeaders,
                    width: 86,
                    height: 86,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => Container(
                      width: 86,
                      height: 86,
                      color: lineColor,
                      child: const Icon(Icons.broken_image_outlined, color: mutedText),
                    ),
                  ),
                ),
              ),
          ]),
        ],
      ]),
    );
  }

  void _showPhoto(int id) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        insetPadding: const EdgeInsets.all(12),
        child: InteractiveViewer(
          child: Image.network(Api.I.fileUrl(id), headers: Api.I.authHeaders, fit: BoxFit.contain),
        ),
      ),
    );
  }

  Widget _notesBox() {
    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Text('Add work note', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        TextField(
          controller: _note,
          maxLines: 2,
          maxLength: 2000,
          decoration: const InputDecoration(
            hintText: 'Example: Hard disk is faulty, needs replacement',
            counterText: '',
          ),
        ),
        const SizedBox(height: 8),
        OutlinedButton(onPressed: _busy ? null : _saveNote, child: const Text('Save Note')),
        const Divider(height: 28),
        const Text('Upload photo', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: _busy ? null : () => _addPhoto(ImageSource.camera),
              icon: const Icon(Icons.photo_camera_outlined),
              label: const Text('Camera'),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: OutlinedButton.icon(
              onPressed: _busy ? null : () => _addPhoto(ImageSource.gallery),
              icon: const Icon(Icons.photo_library_outlined),
              label: const Text('Gallery'),
            ),
          ),
        ]),
      ]),
    );
  }

  Widget _logsBox(Map<String, dynamic> job) {
    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('My notes', style: TextStyle(fontWeight: FontWeight.w700)),
        for (final log in job['work_logs'] as List) ...[
          const SizedBox(height: 8),
          if (log['type'] == 'completion') Text('Work done: ${log['work_performed'] ?? ''}'),
          if ((log['parts_used'] ?? '').toString().isNotEmpty) Text('Parts: ${log['parts_used']}'),
          if ((log['note'] ?? '').toString().isNotEmpty) Text(log['note'].toString()),
          Text(formatTime(log['at']), style: const TextStyle(color: mutedText, fontSize: 12)),
        ],
      ]),
    );
  }

  Widget _historyBox(Map<String, dynamic> job) {
    return Box(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('Job history', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        for (final h in job['history'] as List)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Padding(
                padding: EdgeInsets.only(top: 4, right: 10),
                child: Icon(Icons.circle, size: 10, color: brand),
              ),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(h['label'].toString(), style: const TextStyle(fontWeight: FontWeight.w600)),
                  if ((h['note'] ?? '').toString().isNotEmpty)
                    Text(h['note'].toString(), style: const TextStyle(fontSize: 13)),
                  Text(formatTime(h['at']), style: const TextStyle(color: mutedText, fontSize: 12)),
                ]),
              ),
            ]),
          ),
      ]),
    );
  }
}
