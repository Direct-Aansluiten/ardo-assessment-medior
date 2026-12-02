import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../api/api_client.dart';

/// Handles authentication against the Ardo API and persists the Sanctum token
/// in secure storage.
///
/// Extends [ChangeNotifier] so the router can listen for auth changes and
/// re-evaluate its redirects (e.g. send the user back to /login).
class AuthService extends ChangeNotifier {
  AuthService(this._api, {FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'auth_token';

  final ApiClient _api;
  final FlutterSecureStorage _storage;

  bool _isAuthenticated = false;
  bool get isAuthenticated => _isAuthenticated;

  /// Restores a previously stored token. Returns true when a token exists.
  ///
  /// A failed storage read is treated as having no session, so app startup
  /// never blocks on it.
  Future<bool> restoreSession() async {
    final String? token;
    try {
      token = await _storage.read(key: _tokenKey);
    } catch (_) {
      return false;
    }
    if (token == null) return false;
    _api.token = token;
    _isAuthenticated = true;
    return true;
  }

  /// Logs in with [email] and [password] and stores the token.
  ///
  /// Wrong credentials are a [ValidationException] with the message on
  /// `email`.
  Future<void> login({required String email, required String password}) async {
    final json = await _api.post(
      '/v1/auth/login',
      body: {'email': email, 'password': password},
    );

    final token = (json!['data'] as Map<String, dynamic>)['token'] as String;
    _api.token = token;
    await _storage.write(key: _tokenKey, value: token);

    _isAuthenticated = true;
    notifyListeners();
  }

  /// Forgets the token on this device. Also the way out when the API says the
  /// session is no longer valid (a 401).
  Future<void> logout() async {
    _api.token = null;
    try {
      await _storage.delete(key: _tokenKey);
    } catch (_) {
      // Logging out locally must not fail on a storage hiccup.
    }
    _isAuthenticated = false;
    notifyListeners();
  }
}
