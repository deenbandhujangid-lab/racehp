import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';

/// What the app remembers on the phone: server address, login token, name.
class Session {
  static late SharedPreferences _prefs;

  /// Used the first time the app is opened. The engineer can change it on the login screen.
  static const defaultServer = String.fromEnvironment('SERVER_URL', defaultValue: '');

  static Future<void> load() async {
    _prefs = await SharedPreferences.getInstance();
    Api.I.baseUrl = server;
    Api.I.token = _prefs.getString('token');
  }

  static String get server => _prefs.getString('server') ?? defaultServer;
  static String get name => _prefs.getString('name') ?? '';
  static String get username => _prefs.getString('username') ?? '';
  static bool get loggedIn => Api.I.token != null;

  /// Id of the last alert already shown, so the same alert is not shown twice.
  static int get lastAlertId => _prefs.getInt('lastAlertId') ?? -1;
  static Future<void> setLastAlertId(int id) => _prefs.setInt('lastAlertId', id);

  static Future<void> saveServer(String url) async {
    Api.I.baseUrl = url;
    await _prefs.setString('server', url);
  }

  static Future<void> saveLogin(String token, String name, String username) async {
    Api.I.token = token;
    await _prefs.setString('token', token);
    await _prefs.setString('name', name);
    await _prefs.setString('username', username);
    await _prefs.remove('lastAlertId');
  }

  static Future<void> clearLogin() async {
    Api.I.token = null;
    await _prefs.remove('token');
    await _prefs.remove('lastAlertId');
  }
}
