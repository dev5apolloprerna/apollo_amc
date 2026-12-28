import 'dart:convert';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';

/// A completed job waiting to be uploaded (phone was offline or the upload failed).
class OutboxItem {
  OutboxItem({required this.id, required this.visitId, required this.visitNo, required this.payload, required this.before, required this.after, this.error, this.blocked = false});

  final String id;
  final int visitId;
  final String visitNo;
  final Map<String, dynamic> payload;
  final List<String> before;
  final List<String> after;
  String? error;
  bool blocked; // the server rejected it (needs a fix), stop retrying automatically

  Map<String, dynamic> toJson() => {'id': id, 'visitId': visitId, 'visitNo': visitNo, 'payload': payload, 'before': before, 'after': after, 'error': error, 'blocked': blocked};

  static OutboxItem fromJson(Map<String, dynamic> j) => OutboxItem(
        id: j['id'] as String,
        visitId: j['visitId'] as int,
        visitNo: (j['visitNo'] as String?) ?? '',
        payload: Map<String, dynamic>.from(j['payload'] as Map),
        before: (j['before'] as List).map((e) => '$e').toList(),
        after: (j['after'] as List).map((e) => '$e').toList(),
        error: j['error'] as String?,
        blocked: j['blocked'] == true,
      );
}

/// Offline queue for service reports. Stored on the phone; photos are kept in the app's documents folder.
class Outbox extends ChangeNotifier {
  Outbox(this.api);

  static const _key = 'apollo.outbox';
  final Api api;
  List<OutboxItem> items = [];
  bool _flushing = false;

  Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_key);
    items = raw == null ? [] : (jsonDecode(raw) as List).map((e) => OutboxItem.fromJson(Map<String, dynamic>.from(e as Map))).toList();
    notifyListeners();
  }

  Future<void> _save() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, jsonEncode(items.map((e) => e.toJson()).toList()));
    notifyListeners();
  }

  bool has(int visitId) => items.any((i) => i.visitId == visitId);

  Future<void> add(OutboxItem item) async {
    items.removeWhere((i) => i.visitId == item.visitId);
    items.add(item);
    await _save();
  }

  /// Uploads one item. Returns the server message, or throws ApiError.
  Future<String> send(OutboxItem item) async {
    final form = FormData.fromMap({'payload': jsonEncode(item.payload)});
    for (final p in item.before) {
      if (File(p).existsSync()) form.files.add(MapEntry('before[]', await MultipartFile.fromFile(p, filename: p.split(Platform.pathSeparator).last)));
    }
    for (final p in item.after) {
      if (File(p).existsSync()) form.files.add(MapEntry('after[]', await MultipartFile.fromFile(p, filename: p.split(Platform.pathSeparator).last)));
    }
    try {
      final res = await api.dio.post('/service-visits/${item.visitId}/report', data: form, options: Options(sendTimeout: const Duration(minutes: 3)));
      await _done(item);
      return ((res.data as Map)['message'] as String?) ?? 'Report uploaded.';
    } catch (e) {
      final err = ApiError.from(e);
      if (err.status == 409 && err.message.contains('already been submitted')) {
        await _done(item); // uploaded earlier, the answer was lost
        return 'Report was already uploaded.';
      }
      item.error = err.message;
      item.blocked = !err.isNetwork && err.status != 401 && (err.status ?? 500) < 500;
      await _save();
      throw err;
    }
  }

  /// Retries everything that is not blocked. Safe to call often.
  Future<int> flush() async {
    if (_flushing || api.accessToken == null) return 0;
    _flushing = true;
    var sent = 0;
    try {
      for (final item in List<OutboxItem>.from(items)) {
        if (item.blocked) continue;
        try {
          await send(item);
          sent++;
        } on ApiError catch (e) {
          if (e.isNetwork) break; // still offline
        }
      }
    } finally {
      _flushing = false;
    }
    return sent;
  }

  Future<void> remove(OutboxItem item) => _done(item);

  Future<void> _done(OutboxItem item) async {
    items.removeWhere((i) => i.id == item.id);
    await _save();
    try {
      final dir = await draftDir(item.visitId);
      if (dir.existsSync()) await dir.delete(recursive: true);
    } catch (_) {}
  }

  /// Where photos for a visit are kept until upload.
  static Future<Directory> draftDir(int visitId) async {
    final base = await getApplicationDocumentsDirectory();
    final d = Directory('${base.path}${Platform.pathSeparator}jobs${Platform.pathSeparator}$visitId');
    if (!d.existsSync()) d.createSync(recursive: true);
    return d;
  }
}
