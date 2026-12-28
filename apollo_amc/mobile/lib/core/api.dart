import 'dart:async';

import 'package:dio/dio.dart';

/// Error returned by the Apollo API: `{success:false, message, errors}`.
class ApiError implements Exception {
  ApiError(this.message, {this.status, this.errors = const {}});

  final String message;
  final int? status;
  final Map<String, List<String>> errors;

  String? field(String key) => errors[key]?.isNotEmpty == true ? errors[key]!.first : null;

  /// No connection / timeout — the request can be retried later.
  bool get isNetwork => status == null;

  @override
  String toString() => message;

  static ApiError from(Object e) {
    if (e is ApiError) return e;
    if (e is DioException) {
      final res = e.response;
      if (res == null) {
        return ApiError('Cannot reach the server. Check your internet connection.');
      }
      final data = res.data;
      final errors = <String, List<String>>{};
      String message = 'Something went wrong (${res.statusCode}).';
      if (data is Map) {
        message = (data['message'] as String?) ?? message;
        final raw = data['errors'];
        if (raw is Map) {
          raw.forEach((k, v) {
            if (v is List) errors['$k'] = v.map((x) => '$x').toList();
          });
        }
      }
      return ApiError(message, status: res.statusCode, errors: errors);
    }
    return ApiError(e.toString());
  }
}

/// Paged list result (`data` + `meta.pagination`).
class ApiPage<T> {
  ApiPage(this.items, this.page, this.lastPage, this.total);

  final List<T> items;
  final int page;
  final int lastPage;
  final int total;
}

typedef TokenRefresher = Future<String?> Function();

/// Dio client: Bearer token, X-Client-Type: mobile (refresh token in body), single-flight refresh on 401.
class Api {
  Api({required String baseUrl}) : dio = Dio(BaseOptions(
          baseUrl: baseUrl,
          connectTimeout: const Duration(seconds: 15),
          receiveTimeout: const Duration(seconds: 60),
          headers: {'Accept': 'application/json', 'X-Client-Type': 'mobile'},
        )) {
    dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) {
        final t = accessToken;
        if (t != null && options.extra['auth'] != false) options.headers['Authorization'] = 'Bearer $t';
        handler.next(options);
      },
      onError: (err, handler) async {
        final req = err.requestOptions;
        if (err.response?.statusCode == 401 && req.extra['auth'] != false && req.extra['retried'] != true && refresher != null) {
          final token = await _refreshOnce();
          if (token != null) {
            req.extra['retried'] = true;
            req.headers['Authorization'] = 'Bearer $token';
            try {
              return handler.resolve(await dio.fetch(req));
            } on DioException catch (e) {
              return handler.next(e);
            }
          }
          onSessionExpired?.call();
        }
        handler.next(err);
      },
    ));
  }

  final Dio dio;
  String? accessToken;
  TokenRefresher? refresher;
  void Function()? onSessionExpired;
  Future<String?>? _refreshing;

  set baseUrl(String url) => dio.options.baseUrl = url;
  String get baseUrl => dio.options.baseUrl;

  Future<String?> _refreshOnce() {
    return _refreshing ??= refresher!().whenComplete(() => _refreshing = null);
  }

  Future<dynamic> get(String path, {Map<String, dynamic>? query}) => _call(() => dio.get(path, queryParameters: _clean(query)));

  Future<dynamic> post(String path, [Object? body]) => _call(() => dio.post(path, data: body ?? {}));

  Future<dynamic> put(String path, [Object? body]) => _call(() => dio.put(path, data: body ?? {}));

  Future<dynamic> delete(String path, [Object? body]) => _call(() => dio.delete(path, data: body));

  /// Full envelope for list endpoints.
  Future<ApiPage<T>> list<T>(String path, T Function(Map<String, dynamic>) map, {Map<String, dynamic>? query}) async {
    try {
      final res = await dio.get(path, queryParameters: _clean(query));
      final body = res.data as Map<String, dynamic>;
      final items = (body['data'] as List).map((e) => map(e as Map<String, dynamic>)).toList();
      final p = (body['meta'] as Map?)?['pagination'] as Map?;
      return ApiPage(items, (p?['page'] ?? 1) as int, (p?['last_page'] ?? 1) as int, (p?['total'] ?? items.length) as int);
    } catch (e) {
      throw ApiError.from(e);
    }
  }

  Future<dynamic> _call(Future<Response<dynamic>> Function() run) async {
    try {
      final res = await run();
      final body = res.data;
      return body is Map ? body['data'] : body;
    } catch (e) {
      throw ApiError.from(e);
    }
  }

  /// Message from a successful envelope (for toasts).
  Future<String> postMessage(String path, [Object? body]) async {
    try {
      final res = await dio.post(path, data: body ?? {});
      return ((res.data as Map)['message'] as String?) ?? 'Done.';
    } catch (e) {
      throw ApiError.from(e);
    }
  }

  static Map<String, dynamic>? _clean(Map<String, dynamic>? q) {
    if (q == null) return null;
    final out = <String, dynamic>{};
    q.forEach((k, v) {
      if (v != null && '$v' != '') out[k] = v;
    });
    return out;
  }
}
