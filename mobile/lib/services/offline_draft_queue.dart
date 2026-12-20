import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uuid/uuid.dart';
import 'api_client.dart';

/// Saves site engineer drafts (expenses, daily reports, timesheets) locally when offline
/// and syncs them using deterministic idempotency keys so financial entries are never duplicated.
class OfflineDraftQueue {
  static const _key = 'bf_offline_drafts';
  static const _uuid = Uuid();

  static Future<void> enqueue(String endpoint, Map<String, dynamic> payload) async {
    final prefs = await SharedPreferences.getInstance();
    final list = List<Map<String, dynamic>>.from(
      jsonDecode(prefs.getString(_key) ?? '[]'),
    );
    final enriched = {
      ...payload,
      'idempotency_key': payload['idempotency_key'] ?? 'mob_${_uuid.v4()}',
    };
    list.add({'endpoint': endpoint, 'payload': enriched, 'queued_at': DateTime.now().toIso8601String()});
    await prefs.setString(_key, jsonEncode(list));
  }

  static Future<int> syncAll() async {
    final prefs = await SharedPreferences.getInstance();
    final list = List<Map<String, dynamic>>.from(
      jsonDecode(prefs.getString(_key) ?? '[]'),
    );
    final remaining = <Map<String, dynamic>>[];
    var synced = 0;

    for (final item in list) {
      try {
        await ApiClient.postJson(item['endpoint'] as String, Map<String, dynamic>.from(item['payload']));
        synced++;
      } catch (_) {
        remaining.add(item);
      }
    }

    await prefs.setString(_key, jsonEncode(remaining));
    return synced;
  }
}
