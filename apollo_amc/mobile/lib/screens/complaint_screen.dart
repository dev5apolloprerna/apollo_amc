import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'job_screen.dart';

class ComplaintScreen extends StatefulWidget {
  const ComplaintScreen({super.key, required this.id});
  final int id;

  @override
  State<ComplaintScreen> createState() => _ComplaintScreenState();
}

class _ComplaintScreenState extends State<ComplaintScreen> {
  Map<String, dynamic>? _c;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await context.read<Api>().get('/complaints/${widget.id}');
      setState(() {
        _c = Map<String, dynamic>.from(d as Map);
        _error = null;
      });
    } catch (e) {
      setState(() => _error = e);
    }
  }

  Future<void> _status(Me me) async {
    final allowed = ((_c!['allowed_statuses'] as List).map((e) => '$e')).where((s) => !me.isFieldOnly || s == 'waiting_for_parts' || s == 'waiting_for_customer').toList();
    final note = TextEditingController();
    String? picked;
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, set) => Padding(
          padding: EdgeInsets.fromLTRB(16, 16, 16, MediaQuery.of(ctx).viewInsets.bottom + 16),
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('Change status', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
            const SizedBox(height: 10),
            Wrap(spacing: 8, runSpacing: 6, children: [
              for (final s in allowed) ChoiceChip(label: Text(label(s)), selected: picked == s, onSelected: (_) => set(() => picked = s)),
            ]),
            const SizedBox(height: 10),
            TextField(controller: note, maxLines: 2, decoration: const InputDecoration(labelText: 'Note (optional)')),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () {
                if (picked != null) Navigator.pop(ctx, true);
              },
              child: const Text('Save'),
            ),
          ]),
        ),
      ),
    );
    if (ok != true || picked == null || !mounted) return;
    try {
      toast(context, await context.read<Api>().postMessage('/complaints/${widget.id}/status', {'status': picked, 'note': note.text.trim()}));
      _load();
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  Future<void> _assign() async {
    final api = context.read<Api>();
    DateTime date = DateTime.now();
    final people = ((await api.get('/technicians/workload', query: {'date': todayIso()})) as List).cast<Map>();
    if (!mounted) return;
    final tech = await pickTechnician(context, people);
    if (tech == null || !mounted) return;
    final d = await showDatePicker(context: context, initialDate: date, firstDate: DateTime.now().subtract(const Duration(days: 1)), lastDate: DateTime.now().add(const Duration(days: 90)), helpText: 'Visit date');
    if (d == null || !mounted) return;
    date = d;
    try {
      toast(context, await api.postMessage('/complaints/${widget.id}/assign', {'technician_id': tech, 'scheduled_date': date.toIso8601String().substring(0, 10)}));
      _load();
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final me = context.watch<Session>().me!;
    final c = _c;
    if (c == null) {
      return Scaffold(appBar: AppBar(title: const Text('Complaint')), body: _error != null ? ErrorView(error: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()));
    }
    final open = !['service_completed', 'customer_acknowledged', 'closed', 'cancelled'].contains(c['status']);
    final eq = c['equipment'] as Map?;
    final cust = c['customer'] as Map?;
    final visits = (c['visits'] as List).cast<Map>();
    return Scaffold(
      appBar: AppBar(title: Text('${c['complaint_no']}')),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(padding: const EdgeInsets.all(14), children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  StatusChip(c['status'] as String?),
                  const SizedBox(width: 8),
                  StatusChip(c['priority'] as String?),
                  const Spacer(),
                  if (c['sla'] == 'breached') const Text('SLA breached', style: TextStyle(color: red, fontWeight: FontWeight.w700)),
                ]),
                const SizedBox(height: 10),
                Text('${c['description']}', style: const TextStyle(fontSize: 15)),
                const SizedBox(height: 10),
                InfoRow('Customer', '${cust?['name'] ?? ''}'),
                InfoRow('Site', c['location_name'] as String?),
                InfoRow('Equipment', eq == null ? null : '${eq['asset_code']} · ${eq['name']}'),
                InfoRow('AMC', label(c['amc_coverage'] as String?)),
                InfoRow('Warranty', label(c['warranty_coverage'] as String?)),
                InfoRow('Chargeable', c['is_chargeable'] == true ? 'Yes' : 'No'),
                InfoRow('Reported', fDateTime(c['reported_at'] as String?)),
                InfoRow('Due by', fDateTime(c['expected_resolution_at'] as String?)),
                InfoRow('Technician', c['technician_name'] as String? ?? 'Not assigned'),
                if (c['reporter_name'] != null || c['reporter_phone'] != null) InfoRow('Reported by', '${c['reporter_name'] ?? ''} ${c['reporter_phone'] ?? ''}'),
                if (cust?['mobile'] != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: OutlinedButton.icon(icon: const Icon(Icons.call), label: const Text('Call customer'), onPressed: () => openUrl(context, 'tel:${cust!['mobile']}')),
                  ),
              ]),
            ),
          ),
          const SizedBox(height: 12),
          SectionCard(
            title: 'Visits',
            child: visits.isEmpty
                ? const Text('No visit yet.', style: TextStyle(color: muted))
                : Column(children: [
                    for (final v in visits)
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text('${v['visit_no']} · ${fDate(v['scheduled_date'] as String?)}'),
                        subtitle: Text('${v['technician'] ?? 'Not assigned'}${v['report_no'] != null ? ' · report ${v['report_no']}' : ''}'),
                        trailing: StatusChip(v['status'] as String?),
                        onTap: () async {
                          await Navigator.push(context, MaterialPageRoute(builder: (_) => JobScreen(id: v['id'] as int)));
                          _load();
                        },
                      ),
                  ]),
          ),
          const SizedBox(height: 12),
          SectionCard(
            title: 'History',
            child: Column(children: [
              for (final h in (c['history'] as List).cast<Map>())
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  dense: true,
                  title: Text(label(h['to'] as String?)),
                  subtitle: Text([h['note'], h['by'], fDateTime(h['at'] as String?)].where((x) => x != null && '$x'.isNotEmpty).join(' · ')),
                ),
            ]),
          ),
          const SizedBox(height: 80),
        ]),
      ),
      bottomNavigationBar: me.readOnly
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(14, 8, 14, 10),
                child: Row(children: [
                  if (me.can('complaints.assign') && open) ...[
                    Expanded(child: OutlinedButton.icon(onPressed: _assign, icon: const Icon(Icons.person_add_alt), label: Text(c['technician_id'] == null ? 'Assign' : 'Reassign'))),
                    const SizedBox(width: 10),
                  ],
                  if (me.can('complaints.edit')) Expanded(child: FilledButton.icon(onPressed: () => _status(me), icon: const Icon(Icons.swap_horiz), label: const Text('Status'))),
                ]),
              ),
            ),
    );
  }
}
