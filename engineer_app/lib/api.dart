import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

/// An error with a message that is safe to show to the engineer.
class ApiException implements Exception {
  ApiException(this.message, [this.status = 0]);
  final String message;
  final int status;

  @override
  String toString() => message;
}

/// Talks to the Service Center server (/api/v1).
class Api {
  Api._();
  static final Api I = Api._();

  /// Example: http://192.168.1.10/Racehp
  String baseUrl = '';
  String? token;

  /// Called when the server says the login is no longer valid.
  void Function()? onLoggedOut;

  /// Makes "192.168.1.10/Racehp/" into "http://192.168.1.10/Racehp".
  static String cleanUrl(String input) {
    var url = input.trim();
    while (url.endsWith('/')) {
      url = url.substring(0, url.length - 1);
    }
    if (url.isNotEmpty && !url.startsWith('http://') && !url.startsWith('https://')) {
      url = 'http://$url';
    }
    return url;
  }

  Uri _uri(String path, [Map<String, String>? query]) {
    final uri = Uri.parse('$baseUrl/api/v1/$path');
    return query == null ? uri : uri.replace(queryParameters: query);
  }

  Map<String, String> get authHeaders => {
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  String fileUrl(int id) => '$baseUrl/api/v1/engineer/files/$id';

  Future<dynamic> get(String path, [Map<String, String>? query]) {
    return _send(() => http.get(_uri(path, query), headers: authHeaders));
  }

  Future<dynamic> post(String path, [Map<String, dynamic>? body]) {
    return _send(() => http.post(
          _uri(path),
          headers: {...authHeaders, 'Content-Type': 'application/json'},
          body: jsonEncode(body ?? {}),
        ));
  }

  /// Sends form fields plus photos (field name photos[]).
  Future<dynamic> upload(String path, {Map<String, String>? fields, List<String> photoPaths = const []}) {
    return _send(() async {
      final request = http.MultipartRequest('POST', _uri(path));
      request.headers.addAll(authHeaders);
      if (fields != null) {
        request.fields.addAll(fields);
      }
      for (final p in photoPaths) {
        request.files.add(await http.MultipartFile.fromPath('photos[]', p));
      }
      return http.Response.fromStream(await request.send());
    }, timeout: const Duration(seconds: 90));
  }

  Future<dynamic> _send(Future<http.Response> Function() call,
      {Duration timeout = const Duration(seconds: 25)}) async {
    if (baseUrl.isEmpty) {
      throw ApiException('Server address is not set.');
    }
    http.Response response;
    try {
      response = await call().timeout(timeout);
    } on TimeoutException {
      throw ApiException('The server is not answering. Please try again.');
    } on SocketException {
      throw ApiException('Cannot reach the server. Check the internet and the server address.');
    } on http.ClientException {
      throw ApiException('Cannot reach the server. Check the internet and the server address.');
    } on FormatException {
      throw ApiException('The server address is not correct.');
    } on ArgumentError {
      throw ApiException('The server address is not correct.');
    }

    Map<String, dynamic> body;
    try {
      body = jsonDecode(response.body) as Map<String, dynamic>;
    } catch (_) {
      throw ApiException('Server problem (${response.statusCode}). Check the server address.', response.statusCode);
    }

    if (response.statusCode == 401 && token != null) {
      onLoggedOut?.call();
    }
    if (body['success'] == true) {
      return body['data'];
    }

    // Show the first field error when there is one, it is the most useful line.
    var message = (body['message'] ?? 'Something went wrong.').toString();
    final errors = body['errors'];
    if (errors is Map && errors.isNotEmpty) {
      message = errors.values.first.toString();
    }
    throw ApiException(message, response.statusCode);
  }
}
