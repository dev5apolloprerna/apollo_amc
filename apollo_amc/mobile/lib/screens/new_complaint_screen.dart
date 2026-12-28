import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';

/// Register a complaint: customer → equipment (coverage shown) → problem → priority.
class NewComplaintScreen extends StatefulWidget {
  const NewComplaintScreen({super.key});

  @override
  State<NewComplaintScreen> createState() => _NewComplaintScreenState();
}

class _NewComplaintScreenState extends State<NewComplaintScreen> {
  Map<String, dynamic>? _customer;
  Map<String, dynamic>? _equipment;
  Map<String, dynamic>? _coverage;
  List<Map<String, dynamic>> _equipmentList = [];
  final _description = TextEditingController();
  final _reporter = TextEditingController();
  final _phone = TextEditingController();
  String _priority = 'medium';
  bool _busy = false;
  ApiError? _error;

  Future<void> _pickCustomer() async {
    final picked = await showModalBottomSheet<Map<String, dynamic>>(context: context, isScrollControlled: true, builder: (_) => const _CustomerSearch());
    if (picked == null) return;
    setState(() {
      _customer = picked;
      _equipment = null;
      _coverage = null;
      _equipmentList = [];
    });
    try {
      final res = await context.read<Api>().list('/equipment', (m) => m, query: {'customer_id': picked['id'], 'per_page': 100});
      if (mounted) setState(() => _equipmentList = res.items);
    } catch (_) {}
  }

  Future<void> _pickEquipment(Map<String, dynamic>? e) async {
    setState(() {
      _equipment = e;
      _coverage = null;
    });
    if (e == null) return;
    try {
      final d = await context.read<Api>().get('/complaints/coverage', query: {'equipment_id': e['id']});
      if (mounted) setState(() => _coverage = Map<String, dynamic>.from(d as Map));
    } catch (_) {}
  }

  Future<void> _save() async {
    if (_customer == null) return setState(() => _error = ApiError('Choose the customer.'));
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final d = await context.read<Api>().post('/complaints', {
        'customer_id': _customer!['id'],
        'equipment_id': _equipment?['id'],
        'location_id': _coverage?['location_id'],
        'description': _description.text.trim(),
        'priority': _priority,
        'source': 'phone',
        'reporter_name': _reporter.text.trim().isEmpty ? null : _reporter.text.trim(),
        'reporter_phone': _phone.text.trim().isEmpty ? null : _phone.text.trim(),
      });
      if (!mounted) return;
      toast(context, 'Complaint ${d['complaint_no']} registered.');
      Navigator.pop(context, d['id'] as int);
    } on ApiError catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('New complaint')),
      body: ListView(padding: const EdgeInsets.all(14), children: [
        if (_error != null && _error!.errors.isEmpty)
          Padding(padding: const EdgeInsets.only(bottom: 10), child: Text(_error!.message, style: const TextStyle(color: red))),
        Card(
          child: ListTile(
            leading: const Icon(Icons.person_search),
            title: Text(_customer == null ? 'Choose customer *' : '${_customer!['name']}'),
            subtitle: _customer == null ? null : Text('${_customer!['customer_code']} · ${_customer!['mobile'] ?? ''}'),
            trailing: const Icon(Icons.chevron_right),
            onTap: _pickCustomer,
          ),
        ),
        const SizedBox(height: 12),
        if (_customer != null)
          DropdownButtonFormField<int>(
            value: _equipment?['id'] as int?,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Equipment (optional)'),
            items: [
              const DropdownMenuItem<int>(value: null, child: Text('Not specific to one machine')),
              for (final e in _equipmentList) DropdownMenuItem<int>(value: e['id'] as int, child: Text('${e['asset_code']} · ${e['name']}', overflow: TextOverflow.ellipsis)),
            ],
            onChanged: (id) => _pickEquipment(id == null ? null : _equipmentList.firstWhere((e) => e['id'] == id)),
          ),
        if (_coverage != null)
          Card(
            color: (_coverage!['amc_coverage'] == 'covered' ? green : amber).withValues(alpha: 0.08),
            margin: const EdgeInsets.only(top: 10),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('AMC: ${label(_coverage!['amc_coverage'] as String?)} · Warranty: ${label(_coverage!['warranty_coverage'] as String?)}', style: const TextStyle(fontWeight: FontWeight.w600)),
                if (_coverage!['note'] != null) Text('${_coverage!['note']}'),
                Text(_coverage!['is_chargeable'] == true ? 'This visit will be chargeable.' : 'Covered — no charge.'),
              ]),
            ),
          ),
        const SizedBox(height: 12),
        TextField(controller: _description, maxLines: 4, decoration: InputDecoration(labelText: 'What is the problem? *', errorText: _error?.field('description'))),
        const SizedBox(height: 12),
        const Text('Priority', style: TextStyle(fontWeight: FontWeight.w600)),
        const SizedBox(height: 6),
        Wrap(spacing: 8, children: [
          for (final p in ['low', 'medium', 'high', 'critical']) ChoiceChip(label: Text(label(p)), selected: _priority == p, onSelected: (_) => setState(() => _priority = p)),
        ]),
        const SizedBox(height: 12),
        TextField(controller: _reporter, decoration: const InputDecoration(labelText: 'Reported by (optional)')),
        const SizedBox(height: 10),
        TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: 'Phone (optional)', errorText: _error?.field('reporter_phone'))),
        const SizedBox(height: 90),
      ]),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 8, 14, 10),
          child: FilledButton(onPressed: _busy ? null : _save, child: Text(_busy ? 'Saving…' : 'Register complaint')),
        ),
      ),
    );
  }
}

class _CustomerSearch extends StatefulWidget {
  const _CustomerSearch();

  @override
  State<_CustomerSearch> createState() => _CustomerSearchState();
}

class _CustomerSearchState extends State<_CustomerSearch> {
  List<Map<String, dynamic>> _rows = [];
  Timer? _debounce;
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    _search('');
  }

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  Future<void> _search(String q) async {
    setState(() => _loading = true);
    try {
      final d = await context.read<Api>().get('/customers/options', query: {'search': q});
      if (mounted) setState(() => _rows = (d as List).map((e) => Map<String, dynamic>.from(e as Map)).toList());
    } catch (_) {
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
        child: SizedBox(
          height: MediaQuery.of(context).size.height * 0.75,
          child: Column(children: [
            Padding(
              padding: const EdgeInsets.all(14),
              child: TextField(
                autofocus: true,
                decoration: const InputDecoration(hintText: 'Search name, code or mobile', prefixIcon: Icon(Icons.search)),
                onChanged: (v) {
                  _debounce?.cancel();
                  _debounce = Timer(const Duration(milliseconds: 350), () => _search(v.trim()));
                },
              ),
            ),
            if (_loading) const LinearProgressIndicator(),
            Expanded(
              child: _rows.isEmpty && !_loading
                  ? const EmptyView(icon: Icons.person_off_outlined, title: 'No customers found')
                  : ListView(children: [
                      for (final r in _rows)
                        ListTile(
                          title: Text('${r['name']}'),
                          subtitle: Text('${r['customer_code']} · ${r['mobile'] ?? ''}'),
                          onTap: () => Navigator.pop(context, r),
                        ),
                    ]),
            ),
          ]),
        ),
      ),
    );
  }
}
