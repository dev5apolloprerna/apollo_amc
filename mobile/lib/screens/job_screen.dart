import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/outbox.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'complaint_screen.dart';
import 'report_screen.dart';

/// Best-effort GPS fix (null if permission denied / switched off / slow).
Future<Position?> currentPosition() async {
  try {
    if (!await Geolocator.isLocationServiceEnabled()) return null;
    var p = await Geolocator.checkPermission();
    if (p == LocationPermission.denied) p = await Geolocator.requestPermission();
    if (p == LocationPermission.denied || p == LocationPermission.deniedForever) return null;
    return await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 12)));
  } catch (_) {
    return null;
  }
}

Future<void> openUrl(BuildContext context, String url) async {
  final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  if (!ok && context.mounted) toast(context, 'Could not open $url', error: true);
}

/// Everything a technician needs on site: customer, address, equipment, start + complete.
class JobScreen extends StatefulWidget {
  const JobScreen({super.key, required this.id});
  final int id;

  @override
  State<JobScreen> createState() => _JobScreenState();
}

class _JobScreenState extends State<JobScreen> {
  Map<String, dynamic>? _job;
  Object? _error;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _error = null);
    try {
      final d = await context.read<Api>().get('/service-visits/${widget.id}/job');
      setState(() => _job = Map<String, dynamic>.from(d as Map));
    } catch (e) {
      setState(() => _error = e);
    }
  }

  Future<void> _start() async {
    setState(() => _busy = true);
    try {
      final pos = await currentPosition();
      if (!mounted) return;
      final msg = await context.read<Api>().postMessage('/service-visits/${widget.id}/start', {
        if (pos != null) 'latitude': pos.latitude,
        if (pos != null) 'longitude': pos.longitude,
      });
      if (mounted) toast(context, pos == null ? '$msg (location not captured)' : msg);
      await _load();
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _assign(Map<String, dynamic> v) async {
    final api = context.read<Api>();
    final date = (v['scheduled_date'] as String?) ?? todayIso();
    final people = ((await api.get('/technicians/workload', query: {'date': date})) as List).cast<Map>();
    if (!mounted) return;
    final picked = await pickTechnician(context, people);
    if (picked == null || !mounted) return;
    try {
      toast(context, await api.postMessage('/service-visits/${widget.id}/assign', {'technician_id': picked}));
      _load();
    } on ApiError catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final me = context.watch<Session>().me!;
    final queued = context.watch<Outbox>().has(widget.id);
    final job = _job;
    return Scaffold(
      appBar: AppBar(title: Text(job == null ? 'Job' : '${(job['visit'] as Map)['visit_no']}')),
      body: job == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : RefreshIndicator(onRefresh: _load, child: _body(context, me, job, queued)),
      bottomNavigationBar: job == null ? null : _actions(context, me, job, queued),
    );
  }

  Widget _body(BuildContext context, Me me, Map<String, dynamic> job, bool queued) {
    final v = Map<String, dynamic>.from(job['visit'] as Map);
    final c = v['customer'] as Map?;
    final loc = v['location'] as Map?;
    final complaint = v['complaint'] as Map?;
    final equipment = (v['equipment'] as List).cast<Map>();
    final contacts = (job['contacts'] as List).cast<Map>();
    final address = loc == null ? null : [loc['name'], loc['address_line1'], loc['address_line2'], loc['city'], loc['pincode']].where((e) => e != null && '$e'.isNotEmpty).join(', ');
    return ListView(padding: const EdgeInsets.all(14), children: [
      Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(child: Text('${c?['name'] ?? ''}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
              StatusChip(v['status'] as String?),
            ]),
            const SizedBox(height: 6),
            Text('${label(v['kind'] as String?)} · ${fDate(v['scheduled_date'] as String?)}${v['scheduled_time'] != null ? ' at ${v['scheduled_time']}' : ''}', style: const TextStyle(color: muted)),
            if (v['contract_no'] != null) Text('AMC ${v['contract_no']}', style: const TextStyle(color: muted)),
            Text('Technician: ${v['technician_name'] ?? 'Not assigned'}', style: const TextStyle(color: muted)),
            if (queued)
              const Padding(padding: EdgeInsets.only(top: 8), child: Text('Report saved on this phone — waiting to upload.', style: TextStyle(color: amber, fontWeight: FontWeight.w600))),
          ]),
        ),
      ),
      const SizedBox(height: 12),
      if (complaint != null) ...[
        Card(
          child: ListTile(
            leading: const Icon(Icons.report_problem_outlined, color: red),
            title: Text('Complaint ${complaint['complaint_no']}'),
            subtitle: Text('${complaint['description']}', maxLines: 3, overflow: TextOverflow.ellipsis),
            trailing: StatusChip(complaint['priority'] as String?),
            onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ComplaintScreen(id: complaint['id'] as int))),
          ),
        ),
        const SizedBox(height: 12),
      ],
      SectionCard(
        title: 'Site',
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(address ?? 'No site address', style: const TextStyle(fontWeight: FontWeight.w500)),
          if (loc?['contact_person'] != null) InfoRow('Site contact', '${loc!['contact_person']} ${loc['contact_phone'] ?? ''}'),
          const SizedBox(height: 8),
          Wrap(spacing: 8, runSpacing: 8, children: [
            if (address != null)
              OutlinedButton.icon(
                icon: const Icon(Icons.directions),
                label: const Text('Directions'),
                onPressed: () => openUrl(
                  context,
                  loc!['latitude'] != null
                      ? 'https://www.google.com/maps/dir/?api=1&destination=${loc['latitude']},${loc['longitude']}'
                      : 'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(address)}',
                ),
              ),
            if (loc?['contact_phone'] != null)
              OutlinedButton.icon(icon: const Icon(Icons.call), label: const Text('Call site'), onPressed: () => openUrl(context, 'tel:${loc!['contact_phone']}')),
            if (c?['mobile'] != null)
              OutlinedButton.icon(icon: const Icon(Icons.call), label: const Text('Call customer'), onPressed: () => openUrl(context, 'tel:${c!['mobile']}')),
          ]),
          for (final p in contacts)
            if (p['mobile'] != null)
              ListTile(
                contentPadding: EdgeInsets.zero,
                dense: true,
                leading: const Icon(Icons.person_outline),
                title: Text('${p['name']}${p['designation'] != null ? ' · ${p['designation']}' : ''}'),
                trailing: IconButton(icon: const Icon(Icons.call), onPressed: () => openUrl(context, 'tel:${p['mobile']}')),
              ),
        ]),
      ),
      const SizedBox(height: 12),
      SectionCard(
        title: 'Equipment (${equipment.length})',
        child: equipment.isEmpty
            ? const Text('No equipment listed for this visit.', style: TextStyle(color: muted))
            : Column(children: [
                for (final e in equipment)
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.precision_manufacturing_outlined),
                    title: Text('${e['asset_code']} · ${e['name']}'),
                    subtitle: Text([e['category'], e['brand'], e['model_no'], if (e['serial_no'] != null) 'S/N ${e['serial_no']}'].where((x) => x != null).join(' · ')),
                  ),
              ]),
      ),
      if (v['report'] != null) ...[
        const SizedBox(height: 12),
        Card(
          child: ListTile(
            leading: const Icon(Icons.task_alt, color: green),
            title: Text('Service report ${(v['report'] as Map)['report_no']}'),
            subtitle: Text('${label((v['report'] as Map)['status'] as String?)}${(v['report'] as Map)['signed'] == true ? ' · signed by customer' : ''}'),
          ),
        ),
      ],
      if ((v['history'] as List).isNotEmpty) ...[
        const SizedBox(height: 12),
        SectionCard(
          title: 'History',
          child: Column(children: [
            for (final h in (v['history'] as List).cast<Map>())
              ListTile(
                contentPadding: EdgeInsets.zero,
                dense: true,
                title: Text('${label(h['from'] as String?)} → ${label(h['to'] as String?)}'),
                subtitle: Text([h['reason'], h['by'], fDateTime(h['at'] as String?)].where((x) => x != null).join(' · ')),
              ),
          ]),
        ),
      ],
      const SizedBox(height: 80),
    ]);
  }

  Widget? _actions(BuildContext context, Me me, Map<String, dynamic> job, bool queued) {
    final v = job['visit'] as Map;
    final status = v['status'] as String;
    final canWork = job['can_work'] == true && !me.readOnly;
    final open = ['scheduled', 'assigned', 'customer_confirmed', 'overdue', 'on_hold'].contains(status);
    final buttons = <Widget>[];
    if (open && v['technician_id'] == null && me.can('service_visits.assign') && !me.readOnly) {
      buttons.add(Expanded(child: FilledButton.icon(onPressed: () => _assign(Map<String, dynamic>.from(v)), icon: const Icon(Icons.person_add_alt), label: const Text('Assign'))));
    } else if (canWork && open && !queued) {
      buttons.add(Expanded(
        child: FilledButton.icon(
          onPressed: _busy ? null : _start,
          icon: const Icon(Icons.play_arrow),
          label: Text(_busy ? 'Starting…' : 'Start job'),
        ),
      ));
    } else if (canWork && status == 'in_progress' && !queued && me.can('service_reports.create')) {
      buttons.add(Expanded(
        child: FilledButton.icon(
          style: FilledButton.styleFrom(backgroundColor: green),
          onPressed: () async {
            final done = await Navigator.push<bool>(context, MaterialPageRoute(builder: (_) => ReportScreen(job: job)));
            if (done == true) _load();
          },
          icon: const Icon(Icons.check_circle_outline),
          label: const Text('Complete job'),
        ),
      ));
    }
    if (buttons.isEmpty) return null;
    return SafeArea(child: Padding(padding: const EdgeInsets.fromLTRB(14, 8, 14, 10), child: Row(children: buttons)));
  }
}

/// Bottom sheet listing technicians with their load; returns the user id.
Future<int?> pickTechnician(BuildContext context, List<Map> people) {
  return showModalBottomSheet<int>(
    context: context,
    isScrollControlled: true,
    builder: (ctx) => SafeArea(
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.7),
        child: ListView(shrinkWrap: true, children: [
          const ListTile(title: Text('Assign to', style: TextStyle(fontWeight: FontWeight.w700))),
          if (people.isEmpty) const ListTile(title: Text('No technicians found. Add one in Employees on the web app.')),
          for (final p in people)
            ListTile(
              leading: Icon(p['is_technician'] == true ? Icons.engineering : Icons.manage_accounts),
              title: Text('${p['name']}'),
              subtitle: Text('${p['visits_on_date']} visit(s) that day · ${p['open_complaints']} open complaint(s)'),
              onTap: () => Navigator.pop(ctx, p['user_id'] as int),
            ),
        ]),
      ),
    ),
  );
}
