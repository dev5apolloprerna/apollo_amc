import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/session.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'complaint_screen.dart';
import 'new_complaint_screen.dart';

class ComplaintsScreen extends StatefulWidget {
  const ComplaintsScreen({super.key});

  @override
  State<ComplaintsScreen> createState() => _ComplaintsScreenState();
}

class _ComplaintsScreenState extends State<ComplaintsScreen> {
  static const _filters = {
    'open': ('Open', {'status': 'open'}),
    'breached': ('SLA breached', {'sla': 'breached'}),
    'unassigned': ('Unassigned', {'unassigned': 1}),
    'resolved': ('Resolved', {'status': 'resolved', 'sort': '-reported'}),
    'all': ('All', <String, Object>{}),
  };

  String _filter = 'open';
  final _search = TextEditingController();
  final _items = <Map<String, dynamic>>[];
  int _page = 1;
  int _last = 1;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load(1);
  }

  Future<void> _load(int page) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await context.read<Api>().list('/complaints', (m) => m,
          query: {...(_filters[_filter]!.$2), 'search': _search.text.trim(), 'page': page, 'per_page': 25});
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
    final keys = _filters.keys.where((k) => k != 'unassigned' || me.can('complaints.assign')).toList();
    return Scaffold(
      appBar: AppBar(title: const Text('Complaints')),
      floatingActionButton: me.can('complaints.create') && !me.readOnly
          ? FloatingActionButton.extended(
              onPressed: () async {
                final id = await Navigator.push<int>(context, MaterialPageRoute(builder: (_) => const NewComplaintScreen()));
                _load(1);
                if (id != null && context.mounted) Navigator.push(context, MaterialPageRoute(builder: (_) => ComplaintScreen(id: id)));
              },
              icon: const Icon(Icons.add),
              label: const Text('New'),
            )
          : null,
      body: RefreshIndicator(
        onRefresh: () => _load(1),
        child: NotificationListener<ScrollNotification>(
          onNotification: (n) {
            if (n.metrics.pixels > n.metrics.maxScrollExtent - 300 && !_loading && _page < _last) _load(_page + 1);
            return false;
          },
          child: ListView(padding: const EdgeInsets.all(14), children: [
            TextField(
              controller: _search,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _load(1),
              decoration: InputDecoration(
                hintText: 'Search number, customer, phone',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(icon: const Icon(Icons.close), onPressed: () {
                  _search.clear();
                  _load(1);
                }),
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              height: 44,
              child: ListView(scrollDirection: Axis.horizontal, children: [
                for (final k in keys)
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(label: Text(_filters[k]!.$1), selected: _filter == k, onSelected: (_) {
                      setState(() => _filter = k);
                      _load(1);
                    }),
                  ),
              ]),
            ),
            const SizedBox(height: 8),
            if (_error != null && _items.isEmpty)
              SizedBox(height: 300, child: ErrorView(error: _error!, onRetry: () => _load(1)))
            else if (_items.isEmpty && !_loading)
              const EmptyView(icon: Icons.verified_outlined, title: 'No complaints here')
            else
              for (final c in _items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Card(
                    child: ListTile(
                      title: Row(children: [
                        Expanded(child: Text('${c['complaint_no']} · ${c['customer_name'] ?? ''}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600))),
                        StatusChip(c['priority'] as String?),
                      ]),
                      subtitle: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        const SizedBox(height: 4),
                        Text('${c['description']}', maxLines: 2, overflow: TextOverflow.ellipsis),
                        const SizedBox(height: 4),
                        Row(children: [
                          StatusChip(c['status'] as String?),
                          const SizedBox(width: 8),
                          Expanded(child: Text(c['technician_name'] as String? ?? 'Not assigned', style: const TextStyle(fontSize: 12), overflow: TextOverflow.ellipsis)),
                          if (c['sla'] == 'breached') const Text('SLA breached', style: TextStyle(color: red, fontSize: 12, fontWeight: FontWeight.w600))
                          else Text(ago(c['reported_at'] as String?), style: const TextStyle(fontSize: 12)),
                        ]),
                      ]),
                      onTap: () async {
                        await Navigator.push(context, MaterialPageRoute(builder: (_) => ComplaintScreen(id: c['id'] as int)));
                        _load(1);
                      },
                    ),
                  ),
                ),
            if (_loading) const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator())),
            const SizedBox(height: 70),
          ]),
        ),
      ),
    );
  }
}
