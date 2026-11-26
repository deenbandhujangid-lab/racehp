import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../api.dart';
import '../ui.dart';

/// Completion form: work done, parts, solved or revisit, photos.
class CompleteScreen extends StatefulWidget {
  const CompleteScreen({super.key, required this.job});
  final Map<String, dynamic> job;

  @override
  State<CompleteScreen> createState() => _CompleteScreenState();
}

class _CompleteScreenState extends State<CompleteScreen> {
  final _work = TextEditingController();
  final _parts = TextEditingController();
  final _remarks = TextEditingController();
  final _confirmName = TextEditingController();
  final _revisitReason = TextEditingController();
  final _photos = <String>[];
  bool _resolved = true;
  bool _busy = false;

  @override
  void dispose() {
    for (final c in [_work, _parts, _remarks, _confirmName, _revisitReason]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pick(ImageSource source) async {
    if (_photos.length >= 5) {
      showMessage(context, 'You can add up to 5 photos.', error: true);
      return;
    }
    try {
      final shot = await ImagePicker().pickImage(source: source, maxWidth: 1600, imageQuality: 75);
      if (shot != null) setState(() => _photos.add(shot.path));
    } catch (_) {
      if (mounted) showMessage(context, 'Could not open the camera or gallery.', error: true);
    }
  }

  Future<void> _submit() async {
    if (_work.text.trim().isEmpty) {
      showMessage(context, 'Please write the work done.', error: true);
      return;
    }
    if (!_resolved && _revisitReason.text.trim().isEmpty) {
      showMessage(context, 'Please write why a revisit is needed.', error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      await Api.I.upload(
        'engineer/jobs/${widget.job['id']}/complete',
        fields: {
          'work_performed': _work.text.trim(),
          'parts_used': _parts.text.trim(),
          'note': _remarks.text.trim(),
          'customer_confirm_name': _confirmName.text.trim(),
          'resolved': _resolved ? '1' : '0',
          'revisit_reason': _revisitReason.text.trim(),
        },
        photoPaths: _photos,
      );
      if (!mounted) return;
      showMessage(context, _resolved ? 'Job submitted. The shop will review and close it.' : 'Saved as Revisit Required.');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) showMessage(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _choice(String text, bool value, Color color) {
    final selected = _resolved == value;
    return Expanded(
      child: OutlinedButton(
        onPressed: () => setState(() => _resolved = value),
        style: OutlinedButton.styleFrom(
          minimumSize: const Size.fromHeight(48),
          backgroundColor: selected ? color.withValues(alpha: 0.12) : Colors.white,
          foregroundColor: selected ? color : mutedText,
          side: BorderSide(color: selected ? color : lineColor, width: selected ? 2 : 1),
        ),
        child: Text(text, style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('Complete ${widget.job['job_no']}')),
      body: ListView(padding: const EdgeInsets.all(12), children: [
        Box(
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text('${widget.job['customer_name']} · ${widget.job['category']}', style: const TextStyle(color: mutedText)),
            const SizedBox(height: 12),
            TextField(
              controller: _work,
              maxLines: 3,
              decoration: const InputDecoration(
                labelText: 'Work done *',
                hintText: 'Example: Replaced hard disk and installed Windows',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: _parts,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Parts / materials used',
                hintText: 'Example: 1 x 500GB SSD (optional)',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 16),
            const Text('Is the problem solved?', style: TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Row(children: [
              _choice('Yes', true, const Color(0xFF16A34A)),
              const SizedBox(width: 8),
              _choice('No, revisit needed', false, const Color(0xFFDC2626)),
            ]),
            if (!_resolved) ...[
              const SizedBox(height: 14),
              TextField(
                controller: _revisitReason,
                maxLength: 250,
                decoration: const InputDecoration(
                  labelText: 'Why is a revisit needed? *',
                  hintText: 'Example: Part not available today',
                  counterText: '',
                ),
              ),
            ],
            const SizedBox(height: 14),
            TextField(
              controller: _remarks,
              maxLines: 2,
              decoration: const InputDecoration(labelText: 'Final remarks (optional)', alignLabelWithHint: true),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: _confirmName,
              decoration: const InputDecoration(labelText: 'Customer name who confirmed (optional)'),
            ),
            const SizedBox(height: 16),
            const Text('Before / after photos (optional)', style: TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final p in _photos)
                Stack(children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(10),
                    child: Image.file(File(p), width: 80, height: 80, fit: BoxFit.cover),
                  ),
                  Positioned(
                    right: 0,
                    top: 0,
                    child: GestureDetector(
                      onTap: () => setState(() => _photos.remove(p)),
                      child: const CircleAvatar(
                          radius: 11, backgroundColor: Colors.black54, child: Icon(Icons.close, size: 14, color: Colors.white)),
                    ),
                  ),
                ]),
            ]),
            const SizedBox(height: 8),
            Row(children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _pick(ImageSource.camera),
                  icon: const Icon(Icons.photo_camera_outlined),
                  label: const Text('Camera'),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _pick(ImageSource.gallery),
                  icon: const Icon(Icons.photo_library_outlined),
                  label: const Text('Gallery'),
                ),
              ),
            ]),
            const SizedBox(height: 20),
            BigButton(_busy ? 'Please wait...' : 'Submit',
                color: const Color(0xFF16A34A), onPressed: _busy ? null : _submit),
          ]),
        ),
      ]),
    );
  }
}
