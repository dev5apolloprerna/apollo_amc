import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';

/// Signed-in user + company, from `/auth/me`.
class Me {
  Me(this.raw);

  final Map<String, dynamic> raw;

  Map<String, dynamic> get user => raw['user'] as Map<String, dynamic>;
  Map<String, dynamic> get company => raw['company'] as Map<String, dynamic>;
  String get name => user['name'] as String;
  String get email => user['email'] as String;
  int get userId => user['id'] as int;
  String get companyName => company['name'] as String;
  String get timezone => (company['timezone'] as String?) ?? 'Asia/Kolkata';
  List<String> get roles => (raw['roles'] as List).map((e) => '$e').toList();
  Set<String> get permissions => (raw['permissions'] as List).map((e) => '$e').toSet();
  bool get readOnly => (raw['subscription'] as Map?)?['read_only'] == true;

  bool can(String key) => permissions.contains(key) || permissions.contains('*');

  /// Technicians (no team view) get the "My jobs" home; managers/office get the overview.
  bool get isFieldOnly => !can('technicians.view');
}

class CompanyChoice {
  CompanyChoice(this.publicId, this.name);
  final String publicId;
  final String name;
}

/// Login state, tokens (refresh token in secure storage) and the API client.
class Session extends ChangeNotifier {
  Session(this.api) {
    api.refresher = _refresh;
    api.onSessionExpired = () => _signOutLocal(expired: true);
  }

  static const _kRefresh = 'apollo.refresh';
  static const _kServer = 'apollo.server';
  static const defaultServer = String.fromEnvironment('API_BASE_URL', defaultValue: 'https://api.amc.example.com/api/v1');

  final Api api;
  final _secure = const FlutterSecureStorage(aOptions: AndroidOptions(encryptedSharedPreferences: true));

  Me? me;
  bool ready = false;
  String? notice;

  bool get signedIn => me != null;

  /// Restore the server address and session on app start.
  Future<void> restore() async {
    final prefs = await SharedPreferences.getInstance();
    api.baseUrl = prefs.getString(_kServer) ?? defaultServer;
    final refresh = await _secure.read(key: _kRefresh);
    if (refresh != null) {
      try {
        await _refresh();
      } catch (_) {
        // keep signed out
      }
    }
    ready = true;
    notifyListeners();
  }

  Future<void> setServer(String url) async {
    var u = url.trim();
    if (u.endsWith('/')) u = u.substring(0, u.length - 1);
    if (!u.endsWith('/api/v1')) u = '$u/api/v1';
    api.baseUrl = u;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kServer, u);
  }

  /// Returns company choices when the account belongs to several companies.
  Future<List<CompanyChoice>?> login(String email, String password, {String? companyPublicId}) async {
    final Map<String, dynamic> data;
    try {
      final r = await api.dio.post('/auth/login',
          data: {'email': email.trim(), 'password': password, 'company_public_id': companyPublicId}, options: Options(extra: {'auth': false}));
      data = (r.data as Map)['data'] as Map<String, dynamic>;
    } catch (e) {
      throw ApiError.from(e);
    }
    if (data['requires_company_selection'] == true) {
      return (data['companies'] as List)
          .map((c) => CompanyChoice((c as Map)['public_id'] as String, c['name'] as String))
          .toList();
    }
    await _accept(data);
    return null;
  }

  Future<String?> _refresh() async {
    final refresh = await _secure.read(key: _kRefresh);
    if (refresh == null) return null;
    try {
      final r = await api.dio.post('/auth/refresh', data: {'refresh_token': refresh}, options: Options(extra: {'auth': false}));
      await _accept((r.data as Map)['data'] as Map<String, dynamic>);
      return api.accessToken;
    } on DioException catch (e) {
      if (e.response?.statusCode == 401 || e.response?.statusCode == 403) {
        await _secure.delete(key: _kRefresh);
      }
      return null;
    }
  }

  Future<void> _accept(Map<String, dynamic> data) async {
    api.accessToken = data['access_token'] as String?;
    if (data['refresh_token'] != null) await _secure.write(key: _kRefresh, value: data['refresh_token'] as String);
    me = Me(data['me'] as Map<String, dynamic>);
    notice = null;
    notifyListeners();
  }

  Future<void> reloadMe() async {
    final data = await api.get('/auth/me');
    me = Me(data as Map<String, dynamic>);
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await api.post('/auth/logout');
    } catch (_) {
      // signed out locally anyway
    }
    await _signOutLocal();
  }

  Future<void> _signOutLocal({bool expired = false}) async {
    api.accessToken = null;
    await _secure.delete(key: _kRefresh);
    me = null;
    notice = expired ? 'Your session ended. Please sign in again.' : null;
    notifyListeners();
  }
}
