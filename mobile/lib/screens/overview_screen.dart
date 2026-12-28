import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'complaint_screen.dart';
import 'job_screen.dart';

/// Manager / office home: today's numbers, today's visits, urgent complaints.
class OverviewScreen extends StatelessWidget {
  const OverviewScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = context.read<Api>();
    final me = context.watch<Session>().me!;
    return Scaffold(
      appBar: AppBar(title: Text(me.companyName)),
      body: Loader<Map<String, dynamic>>(
        load: () async => Map<String, dynamic>.from(await api.get('/dashboard/operations') as Map),
        builder: (context, d, reload) {
          final k = Map<String, dynamic>.from(d['kpis'] as Map);
          final today = (d['today'] as List).cast<Map>();
          final urgent = (d['urgent_complaints'] as List).cast<Map>();
          return RefreshIndicator(
            onRefresh: reload,
            child: ListView(padding: const EdgeInsets.all(14), children: [
              Text('Hello, ${me.name.split(' ').first}', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
              const SizedBox(height: 12),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 10,
                crossAxisSpacing: 10,
                childAspectRatio: 2.1,
                children: [
                  Kpi('Visits today', '${k['visits_done_today']}/${k['visits_today']}'),
                  Kpi('Overdue visits', '${k['visits_overdue']}', danger: (k['visits_overdue'] as int) > 0),
                  Kpi('Unassigned (7 days)', '${k['visits_unassigned']}', danger: (k['visits_unassigned'] as int) > 0),
                  Kpi('Open complaints', '${k['complaints_open']}'),
                  Kpi('SLA breached', '${k['complaints_breached']}', danger: (k['complaints_breached'] as int) > 0),
                  Kpi('AMC expiring 30d', '${k['contracts_expiring_30']}'),
                ],
              ),
              const SizedBox(height: 14),
              SectionCard(
                title: "Today's visits",
                padding: const EdgeInsets.fromLTRB(14, 14, 14, 4),
                child: today.isEmpty
                    ? const EmptyView(icon: Icons.event_available, title: 'No visits today')
                    : Column(children: [for (final v in today) VisitTile(Map<String, dynamic>.from(v), onReturn: reload)]),
              ),
              const SizedBox(height: 14),
              SectionCard(
                title: 'Urgent complaints',
                padding: const EdgeInsets.fromLTRB(14, 14, 14, 4),
                child: urgent.isEmpty
                    ? const EmptyView(icon: Icons.verified_outlined, title: 'Nothing open')
                    : Column(children: [
                        for (final c in urgent)
                          ListTile(
                            contentPadding: EdgeInsets.zero,
                            title: Text('${c['complaint_no']} · ${c['customer'] ?? ''}', maxLines: 1, overflow: TextOverflow.ellipsis),
                            subtitle: Text('${c['description']}\n${c['technician'] ?? 'Not assigned'}', maxLines: 2, overflow: TextOverflow.ellipsis),
                            trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                              StatusChip(c['priority'] as String?),
                              if (c['sla'] == 'breached') const Padding(padding: EdgeInsets.only(top: 4), child: Text('SLA breached', style: TextStyle(color: red, fontSize: 11))),
                            ]),
                            onTap: () async {
                              await Navigator.push(context, MaterialPageRoute(builder: (_) => ComplaintScreen(id: c['id'] as int)));
                              reload();
                            },
                          ),
                      ]),
              ),
            ]),
          );
        },
      ),
    );
  }
}

/// One visit in a list.
class VisitTile extends StatelessWidget {
  const VisitTile(this.v, {super.key, this.onReturn});
  final Map<String, dynamic> v;
  final Future<void> Function()? onReturn;

  @override
  Widget build(BuildContext context) {
    final customer = (v['customer'] as Map?)?['name'] ?? '';
    final time = v['scheduled_time'] as String?;
    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: CircleAvatar(
        backgroundColor: statusColor(v['status'] as String?).withValues(alpha: 0.12),
        child: Icon(v['kind'] == 'breakdown' ? Icons.bolt : Icons.handyman_outlined, color: statusColor(v['status'] as String?)),
      ),
      title: Text('$customer', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
      subtitle: Text(
        [v['visit_no'], fDate(v['scheduled_date'] as String?) + (time != null ? ' $time' : ''), v['location_name'], v['technician_name'] ?? 'Not assigned']
            .where((e) => e != null && '$e'.isNotEmpty)
            .join(' · '),
        maxLines: 2,
        overflow: TextOverflow.ellipsis,
      ),
      trailing: StatusChip(v['status'] as String?),
      onTap: () async {
        await Navigator.push(context, MaterialPageRoute(builder: (_) => JobScreen(id: v['id'] as int)));
        await onReturn?.call();
      },
    );
  }
}
