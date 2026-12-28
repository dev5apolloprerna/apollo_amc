import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'complaint_screen.dart';
import 'job_screen.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key, this.onChanged});
  final Future<void> Function()? onChanged;

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  int _version = 0;

  Future<void> _readAll() async {
    try {
      toast(context, await context.read<Api>().postMessage('/notifications/read-all'));
      setState(() => _version++);
      widget.onChanged?.call();
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  /// Web links like /visits/12 or /complaints/7 open the matching screen.
  void _open(Map n) {
    final url = '${n['action_url'] ?? ''}';
    final visit = RegExp(r'/(?:visits|jobs|technician/jobs)/(\d+)').firstMatch(url);
    final complaint = RegExp(r'/complaints/(\d+)').firstMatch(url);
    if (visit != null) {
      Navigator.push(context, MaterialPageRoute(builder: (_) => JobScreen(id: int.parse(visit.group(1)!))));
    } else if (complaint != null) {
      Navigator.push(context, MaterialPageRoute(builder: (_) => ComplaintScreen(id: int.parse(complaint.group(1)!))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = context.read<Api>();
    return Scaffold(
      appBar: AppBar(title: const Text('Alerts'), actions: [TextButton(onPressed: _readAll, child: const Text('Mark all read'))]),
      body: Loader<ApiPage<Map<String, dynamic>>>(
        key: ValueKey('n$_version'),
        load: () => api.list('/notifications', (m) => m, query: {'per_page': 50}),
        builder: (context, page, reload) => RefreshIndicator(
          onRefresh: () async {
            await reload();
            widget.onChanged?.call();
          },
          child: page.items.isEmpty
              ? ListView(children: const [EmptyView(icon: Icons.notifications_none, title: 'No alerts yet', text: 'New jobs, complaints and reminders show up here.')])
              : ListView.separated(
                  itemCount: page.items.length,
                  separatorBuilder: (_, __) => const Divider(height: 1),
                  itemBuilder: (context, i) {
                    final n = page.items[i];
                    final read = n['read'] == true;
                    return ListTile(
                      tileColor: read ? null : const Color(0xFFEEF3FB),
                      leading: Icon(read ? Icons.notifications_none : Icons.notifications_active, color: read ? muted : navy),
                      title: Text('${n['title']}', style: TextStyle(fontWeight: read ? FontWeight.w400 : FontWeight.w700)),
                      subtitle: Text('${n['body'] ?? ''}\n${ago(n['created_at'] as String?)}', maxLines: 3, overflow: TextOverflow.ellipsis),
                      isThreeLine: true,
                      onTap: () async {
                        if (!read) {
                          api.post('/notifications/${n['id']}/read').then((_) => widget.onChanged?.call()).catchError((_) {});
                          setState(() => n['read'] = true);
                        }
                        _open(n);
                      },
                    );
                  },
                ),
        ),
      ),
    );
  }
}
