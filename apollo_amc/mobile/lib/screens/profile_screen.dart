import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/outbox.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  static const appVersion = '1.0.0';

  @override
  Widget build(BuildContext context) {
    final session = context.watch<Session>();
    final outbox = context.watch<Outbox>();
    final me = session.me!;
    return Scaffold(
      appBar: AppBar(title: const Text('Profile')),
      body: ListView(padding: const EdgeInsets.all(14), children: [
        Card(
          child: ListTile(
            leading: CircleAvatar(backgroundColor: navy, child: Text(me.name.isEmpty ? '?' : me.name[0].toUpperCase(), style: const TextStyle(color: Colors.white))),
            title: Text(me.name, style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text('${me.email}\n${me.companyName} · ${me.roles.map((r) => r.replaceAll('_', ' ')).join(', ')}'),
            isThreeLine: true,
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: 'Waiting to upload (${outbox.items.length})',
          trailing: outbox.items.isEmpty
              ? null
              : TextButton(
                  onPressed: () async {
                    for (final i in outbox.items) {
                      i.blocked = false;
                    }
                    final n = await outbox.flush();
                    if (context.mounted) toast(context, n > 0 ? '$n report(s) uploaded.' : 'Still not uploaded — check your connection.', error: n == 0);
                  },
                  child: const Text('Retry all'),
                ),
          child: outbox.items.isEmpty
              ? const Text('Everything is uploaded.', style: TextStyle(color: muted))
              : Column(children: [
                  for (final i in List<OutboxItem>.from(outbox.items))
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      leading: Icon(i.blocked ? Icons.error_outline : Icons.schedule, color: i.blocked ? red : amber),
                      title: Text('Report for ${i.visitNo}'),
                      subtitle: Text(i.error ?? 'Waiting for connection', maxLines: 3, overflow: TextOverflow.ellipsis),
                      trailing: PopupMenuButton<String>(
                        onSelected: (v) async {
                          if (v == 'retry') {
                            try {
                              final msg = await outbox.send(i);
                              if (context.mounted) toast(context, msg);
                            } on ApiError catch (e) {
                              if (context.mounted) toast(context, e.message, error: true);
                            }
                          } else if (v == 'discard') {
                            final ok = await showDialog<bool>(
                              context: context,
                              builder: (ctx) => AlertDialog(
                                title: const Text('Discard this report?'),
                                content: const Text('The report and its photos will be deleted from this phone. The job stays open.'),
                                actions: [
                                  TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep')),
                                  TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Discard', style: TextStyle(color: red))),
                                ],
                              ),
                            );
                            if (ok == true) await outbox.remove(i);
                          }
                        },
                        itemBuilder: (_) => const [
                          PopupMenuItem(value: 'retry', child: Text('Upload now')),
                          PopupMenuItem(value: 'discard', child: Text('Discard')),
                        ],
                      ),
                    ),
                ]),
        ),
        const SizedBox(height: 12),
        Card(
          child: Column(children: [
            ListTile(leading: const Icon(Icons.dns_outlined), title: const Text('Server'), subtitle: Text(session.api.baseUrl)),
            const Divider(height: 1),
            ListTile(leading: const Icon(Icons.info_outline), title: const Text('App version'), subtitle: const Text(appVersion)),
            const Divider(height: 1),
            ListTile(
              leading: const Icon(Icons.swap_horiz),
              title: const Text('Switch company'),
              subtitle: const Text('Sign out and choose another company'),
              onTap: () => _signOut(context, outbox),
            ),
            const Divider(height: 1),
            ListTile(leading: const Icon(Icons.logout, color: red), title: const Text('Sign out', style: TextStyle(color: red)), onTap: () => _signOut(context, outbox)),
          ]),
        ),
      ]),
    );
  }

  Future<void> _signOut(BuildContext context, Outbox outbox) async {
    if (outbox.items.isNotEmpty) {
      final ok = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Reports not uploaded yet'),
          content: Text('${outbox.items.length} report(s) are still on this phone. They will upload after you sign in again. Sign out anyway?'),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Stay')),
            TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Sign out')),
          ],
        ),
      );
      if (ok != true) return;
    }
    if (context.mounted) await context.read<Session>().logout();
  }
}
