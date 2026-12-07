import 'package:flutter/material.dart';

/// Colours and small widgets shared by all screens.
const brand = Color(0xFF1D4ED8);
const brandDark = Color(0xFF1E3A8A);
const pageBg = Color(0xFFF4F6FB);
const lineColor = Color(0xFFE3E8F1);
const mutedText = Color(0xFF6B7280);

const _statusColors = <String, Color>{
  'assigned': Color(0xFFF59E0B),
  'accepted': Color(0xFF0EA5E9),
  'on_hold': Color(0xFF6B7280),
  'work_completed': Color(0xFF16A34A),
  'completed': Color(0xFF16A34A),
  'revisit_required': Color(0xFFDC2626),
  'cancelled': Color(0xFF6B7280),
};

Color statusColor(String status) => _statusColors[status] ?? brand;

class StatusChip extends StatelessWidget {
  const StatusChip(this.status, this.label, {super.key});
  final String status;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: statusColor(status), borderRadius: BorderRadius.circular(20)),
      child: Text(label, style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700)),
    );
  }
}

/// White rounded box used for every block of information.
class Box extends StatelessWidget {
  const Box({super.key, required this.child, this.onTap});
  final Widget child;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 0,
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: const BorderSide(color: lineColor),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(padding: const EdgeInsets.all(16), child: child),
      ),
    );
  }
}

/// Small grey heading above a value.
class Label extends StatelessWidget {
  const Label(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 2),
      child: Text(text.toUpperCase(),
          style: const TextStyle(fontSize: 11, letterSpacing: 0.6, color: mutedText, fontWeight: FontWeight.w600)),
    );
  }
}

class BigButton extends StatelessWidget {
  const BigButton(this.text, {super.key, required this.onPressed, this.color = brand, this.icon});
  final String text;
  final VoidCallback? onPressed;
  final Color color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: 54,
      child: FilledButton.icon(
        onPressed: onPressed,
        icon: Icon(icon ?? Icons.check, size: 22),
        label: Text(text, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
        style: FilledButton.styleFrom(
          backgroundColor: color,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
    );
  }
}

void showMessage(BuildContext context, String text, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(text),
      backgroundColor: error ? const Color(0xFFB91C1C) : const Color(0xFF15803D),
      behavior: SnackBarBehavior.floating,
    ));
}

/// Full screen "loading / error with retry" helper.
class LoadError extends StatelessWidget {
  const LoadError(this.message, {super.key, required this.onRetry});
  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.wifi_off, size: 48, color: mutedText),
          const SizedBox(height: 12),
          Text(message, textAlign: TextAlign.center),
          const SizedBox(height: 12),
          OutlinedButton(onPressed: onRetry, child: const Text('Try Again')),
        ]),
      ),
    );
  }
}

/// Rupees, for example "₹2500" or "₹99.50".
String money(dynamic value) {
  final n = value is num ? value : (num.tryParse(value.toString()) ?? 0);
  return '₹${n.toStringAsFixed(n % 1 == 0 ? 0 : 2)}';
}

/// A quantity without a useless ".0", for example "2".
String qtyText(dynamic value) {
  final n = value is num ? value : (num.tryParse(value.toString()) ?? 0);
  return n % 1 == 0 ? n.toInt().toString() : n.toString();
}

const _months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/// Server time (UTC text) -> "25 Nov 2026, 03:11 PM" in the phone's time zone.
String formatTime(dynamic value) {
  if (value == null) return '-';
  final parsed = DateTime.tryParse(value.toString());
  if (parsed == null) return '-';
  final t = parsed.toLocal();
  final hour12 = t.hour % 12 == 0 ? 12 : t.hour % 12;
  String two(int n) => n.toString().padLeft(2, '0');
  return '${two(t.day)} ${_months[t.month - 1]} ${t.year}, ${two(hour12)}:${two(t.minute)} ${t.hour < 12 ? 'AM' : 'PM'}';
}
