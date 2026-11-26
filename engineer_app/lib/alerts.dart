import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import 'api.dart';
import 'session.dart';

/// Checks the server for new alerts (new job assigned, job reopened) and
/// shows them as phone notifications with sound.
///
/// The check runs while the app is open or in the background. It does not run
/// after the app is closed; that needs Firebase push (a later step).
class Alerts {
  static final _plugin = FlutterLocalNotificationsPlugin();
  static Timer? _timer;
  static bool _busy = false;

  /// Screens listen to this and reload the job list when a new alert comes.
  static final changed = ValueNotifier<int>(0);

  /// Set when the engineer taps a notification: the job to open.
  static final openJob = ValueNotifier<int?>(null);

  static Future<void> init() async {
    const settings = InitializationSettings(
      android: AndroidInitializationSettings('@mipmap/ic_launcher'),
    );
    await _plugin.initialize(
      settings: settings,
      onDidReceiveNotificationResponse: (response) {
        final id = int.tryParse(response.payload ?? '');
        if (id != null) openJob.value = id;
      },
    );
  }

  /// Asks the phone for permission to show notifications (Android 13+).
  static Future<void> askPermission() async {
    await _plugin
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
        ?.requestNotificationsPermission();
  }

  static void start() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 20), (_) => check());
    check();
  }

  static void stop() {
    _timer?.cancel();
    _timer = null;
  }

  static Future<void> check() async {
    if (_busy || !Session.loggedIn) return;
    _busy = true;
    try {
      final first = Session.lastAlertId < 0;
      // The first time only the newest id is remembered, old alerts are not replayed.
      final data = await Api.I.get('engineer/notifications', {
        'after': first ? '2000000000' : Session.lastAlertId.toString(),
      });
      final items = (data['items'] as List?) ?? [];
      for (final item in items) {
        await _show(item['id'] as int, item['title'].toString(), item['job_id'] as int?);
      }
      final last = (data['last_id'] as num?)?.toInt() ?? 0;
      if (first || last > Session.lastAlertId) {
        await Session.setLastAlertId(last);
      }
      if (items.isNotEmpty) changed.value++;
    } on ApiException {
      // No internet right now: try again at the next tick.
    } finally {
      _busy = false;
    }
  }

  static Future<void> _show(int id, String title, int? jobId) {
    const details = NotificationDetails(
      android: AndroidNotificationDetails(
        'jobs',
        'Job alerts',
        channelDescription: 'New jobs assigned to you',
        importance: Importance.max,
        priority: Priority.high,
      ),
    );
    return _plugin.show(
      id: id,
      title: 'Service Center',
      body: title,
      notificationDetails: details,
      payload: jobId?.toString(),
    );
  }
}
