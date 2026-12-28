import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/outbox.dart';
import '../core/session.dart';
import '../ui/widgets.dart';
import 'overview_screen.dart';

/// "My jobs" for technicians ([mine] = true) or all visits for managers.
class VisitsScreen extends StatefulWidget {
  const VisitsScreen({super.key, required this.mine});
  final bool mine;

  @override
  State<VisitsScreen> createState() => _VisitsScreenState();
}

class _VisitsScreenState extends State<VisitsScreen> {
  static const _filters = {
    'today': ('Today', {'date': 'today'}),
    'active': ('In progress', {'status': 'in_progress'}),
    'upcoming': ('Upcoming', {'date': 'upcoming', 'status': 'open'}),
    'overdue': ('Overdue', {'status': 'overdue'}),
    'unassigned': ('Unassigned', {'unassigned': 1, 'status': 'open'}),
    'done': ('Completed', {'status': 'completed', 'sort': '-date'}),
  };

  String _filter = 'today';
  final _items = <Map<String, dynamic>>[];
  int _page = 1;
  int _last = 1;
  bool _loading = false;
  Object? _error;
  Map<String, dynamic>? _summary;
  final _scroll = ScrollController();

  @override
  void initState() {
    super.initState();
    _reload();
    _scroll.addListener(() {
      if (_scroll.position.pixels > _scroll.position.maxScrollExtent - 300 && !_loading && _page < _last) _load(_page + 1);
    });
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    if (widget.mine) {
      context.read<Api>().get('/technician/summary').then((d) {
        if (mounted) setState(() => _summary = Map<String, dynamic>.from(d as Map));
      }).catchError((_) {});
    }
    await _load(1);
  }

  Future<void> _load(int page) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final q = <String, dynamic>{...(_filters[_filter]!.$2), 'page': page, 'per_page': 25};
      if (widget.mine) q['mine'] = 1;
      final res = await context.read<Api>().list('/service-visits', (m) => m, query: q);
      setState(() {
        if (page == 1) _items.clear();
        _items.addAll(res.items);
        _page = res.page;
        _last = res.lastPage;
      });
    } catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final me = context.watch<Session>().me!;
    final queued = context.watch<Outbox>().items.length;
    final keys = _filters.keys.where((k) => !(widget.mine && k == 'unassigned')).toList();
    return Scaffold(
      appBar: AppBar(title: Text(widget.mine ? 'My jobs' : 'Visits')),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: ListView(controller: _scroll, padding: const EdgeInsets.all(14), children: [
          if (widget.mine && _summary != null) ...[
            Row(children: [
              Expanded(child: Kpi('Today', '${_summary!['today_done']}/${_summary!['today']}')),
              const SizedBox(width: 10),
              Expanded(child: Kpi('Overdue', '${_summary!['overdue']}', danger: (_summary!['overdue'] as int) > 0)),
              const SizedBox(width: 10),
              Expanded(child: Kpi('This month', '${_summary!['completed_month']}')),
            ]),
            const SizedBox(height: 12),
          ],
          if (queued > 0)
            Card(
              color: const Color(0xFFFFF7E6),
              child: ListTile(
                leading: const Icon(Icons.cloud_upload_outlined),
                title: Text('$queued report${queued == 1 ? '' : 's'} waiting to upload'),
                subtitle: const Text('They upload by themselves when you are online. See Profile.'),
              ),
            ),
          if (me.readOnly)
            const Card(child: ListTile(leading: Icon(Icons.lock_outline), title: Text('Read-only'), subtitle: Text('The subscription has ended — you can view jobs but not change them.'))),
          SizedBox(
            height: 44,
            child: ListView(scrollDirection: Axis.horizontal, children: [
              for (final k in keys)
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(_filters[k]!.$1),
                    selected: _filter == k,
                    onSelected: (_) {
                      setState(() => _filter = k);
                      _load(1);
                    },
                  ),
                ),
            ]),
          ),
          const SizedBox(height: 8),
          if (_error != null && _items.isEmpty)
            SizedBox(height: 300, child: ErrorView(error: _error!, onRetry: _reload))
          else if (_items.isEmpty && !_loading)
            const EmptyView(icon: Icons.event_available, title: 'No visits here', text: 'Pull down to refresh.')
          else
            Card(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14),
                child: Column(children: [for (final v in _items) VisitTile(v, onReturn: _reload)]),
              ),
            ),
          if (_loading) const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator())),
        ]),
      ),
    );
  }
}
