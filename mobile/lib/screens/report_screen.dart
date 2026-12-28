import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:signature/signature.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/outbox.dart';
import '../ui/theme.dart';
import '../ui/widgets.dart';
import 'job_screen.dart';

class _Part {
  final name = TextEditingController();
  final qty = TextEditingController(text: '1');
  bool chargeable = false;
}

/// Service report: checklist, work done, parts, before/after photos, customer signature.
/// Uploads straight away; when offline it is kept on the phone and sent later.
class ReportScreen extends StatefulWidget {
  const ReportScreen({super.key, required this.job});
  final Map<String, dynamic> job;

  @override
  State<ReportScreen> createState() => _ReportScreenState();
}

class _ReportScreenState extends State<ReportScreen> {
  final _work = TextEditingController();
  final _findings = TextEditingController();
  final _recommend = TextEditingController();
  final _signer = TextEditingController();
  final _signerRole = TextEditingController();
  final _sign = SignatureController(penStrokeWidth: 3, penColor: Colors.black, exportBackgroundColor: Colors.white);
  final Map<int, dynamic> _answers = {};
  final Map<int, bool> _na = {};
  final Map<int, TextEditingController> _inputs = {};
  final List<_Part> _parts = [];
  final List<String> _before = [];
  final List<String> _after = [];
  String _equipmentStatus = 'active';
  String _ack = 'signature';
  bool _followUp = false;
  String? _nextDate;
  bool _busy = false;
  ApiError? _error;

  int get _visitId => (widget.job['visit'] as Map)['id'] as int;
  List<Map> get _checklists => (widget.job['checklists'] as List).cast<Map>();

  @override
  void initState() {
    super.initState();
    _restorePhotos();
  }

  /// Photos taken earlier for this job (app closed before submitting) are kept.
  Future<void> _restorePhotos() async {
    final dir = await Outbox.draftDir(_visitId);
    final files = dir.listSync().whereType<File>().map((f) => f.path).toList()..sort();
    if (!mounted) return;
    setState(() {
      _before.addAll(files.where((p) => p.split(Platform.pathSeparator).last.startsWith('before_')));
      _after.addAll(files.where((p) => p.split(Platform.pathSeparator).last.startsWith('after_')));
    });
  }

  @override
  void dispose() {
    for (final c in [_work, _findings, _recommend, _signer, _signerRole, ..._inputs.values]) {
      c.dispose();
    }
    _sign.dispose();
    super.dispose();
  }

  Future<void> _photo(bool before, ImageSource source) async {
    final list = before ? _before : _after;
    if (list.length >= 10) return toast(context, 'Up to 10 photos each.', error: true);
    final x = await ImagePicker().pickImage(source: source, maxWidth: 1600, maxHeight: 1600, imageQuality: 72);
    if (x == null) return;
    final dir = await Outbox.draftDir(_visitId);
    final path = '${dir.path}${Platform.pathSeparator}${before ? 'before' : 'after'}_${DateTime.now().millisecondsSinceEpoch}.jpg';
    await x.saveTo(path);
    setState(() => list.add(path));
  }

  Future<void> _submit() async {
    if (_work.text.trim().length < 3) {
      setState(() => _error = ApiError('Describe the work you did.', errors: {'work_performed': ['Describe the work you did.']}));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    final outbox = context.read<Outbox>();
    String? signature;
    if (_ack == 'signature' && !_sign.isEmpty) {
      final png = await _sign.toPngBytes();
      if (png != null) signature = 'data:image/png;base64,${base64Encode(png)}';
    }
    final pos = await currentPosition();
    final answers = <Map<String, dynamic>>[];
    for (final cl in _checklists) {
      for (final q in (cl['questions'] as List).cast<Map>()) {
        final id = q['id'] as int;
        if (_na[id] == true) {
          answers.add({'question_id': id, 'is_na': true});
        } else {
          final a = q['type'] == 'numeric' || q['type'] == 'text' ? _inputs[id]?.text.trim() : _answers[id];
          if (a != null && '$a'.isNotEmpty) answers.add({'question_id': id, 'answer': a});
        }
      }
    }
    final payload = <String, dynamic>{
      'work_performed': _work.text.trim(),
      'findings': _findings.text.trim(),
      'recommendations': _recommend.text.trim(),
      'equipment_status': _equipmentStatus,
      'follow_up_required': _followUp,
      'next_service_date': _nextDate,
      'answers': answers,
      'parts': [
        for (final p in _parts)
          if (p.name.text.trim().isNotEmpty) {'part_name': p.name.text.trim(), 'quantity': num.tryParse(p.qty.text) ?? 1, 'is_chargeable': p.chargeable},
      ],
      'signature': signature,
      'signer_name': _signer.text.trim().isEmpty ? null : _signer.text.trim(),
      'signer_designation': _signerRole.text.trim().isEmpty ? null : _signerRole.text.trim(),
      'acknowledgment_method': signature != null ? 'signature' : (_ack == 'signature' ? 'none' : _ack),
      if (pos != null) 'latitude': pos.latitude,
      if (pos != null) 'longitude': pos.longitude,
    };
    final item = OutboxItem(
      id: '${_visitId}_${DateTime.now().millisecondsSinceEpoch}',
      visitId: _visitId,
      visitNo: '${(widget.job['visit'] as Map)['visit_no']}',
      payload: payload,
      before: List.of(_before),
      after: List.of(_after),
    );
    try {
      final msg = await outbox.send(item);
      if (!mounted) return;
      toast(context, msg);
      Navigator.pop(context, true);
    } on ApiError catch (e) {
      if (e.isNetwork || (e.status ?? 0) >= 500) {
        item.error = e.message;
        item.blocked = false;
        await outbox.add(item);
        if (!mounted) return;
        toast(context, 'No connection — report saved on this phone. It will upload automatically.');
        Navigator.pop(context, true);
      } else {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Complete job')),
      body: ListView(padding: const EdgeInsets.all(14), children: [
        if (_error != null)
          Card(
            color: red.withValues(alpha: 0.08),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(_error!.message, style: const TextStyle(color: red, fontWeight: FontWeight.w600)),
                for (final e in _error!.errors.entries.take(8)) Text('• ${e.value.first}', style: const TextStyle(color: red)),
              ]),
            ),
          ),
        for (final cl in _checklists) ...[_checklist(cl), const SizedBox(height: 12)],
        SectionCard(
          title: 'Work done',
          child: Column(children: [
            TextField(controller: _work, maxLines: 4, decoration: InputDecoration(labelText: 'Work performed *', errorText: _error?.field('work_performed'))),
            const SizedBox(height: 10),
            TextField(controller: _findings, maxLines: 3, decoration: const InputDecoration(labelText: 'Findings')),
            const SizedBox(height: 10),
            TextField(controller: _recommend, maxLines: 3, decoration: const InputDecoration(labelText: 'Recommendations')),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              value: _equipmentStatus,
              decoration: const InputDecoration(labelText: 'Equipment status after service'),
              items: const [
                DropdownMenuItem(value: 'active', child: Text('Working')),
                DropdownMenuItem(value: 'under_repair', child: Text('Under repair')),
                DropdownMenuItem(value: 'inactive', child: Text('Not working')),
              ],
              onChanged: (v) => setState(() => _equipmentStatus = v ?? 'active'),
            ),
            SwitchListTile(contentPadding: EdgeInsets.zero, value: _followUp, onChanged: (v) => setState(() => _followUp = v), title: const Text('Follow-up visit needed')),
            ListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Next service date'),
              subtitle: Text(_nextDate == null ? 'Not set' : fDate(_nextDate)),
              trailing: const Icon(Icons.calendar_month),
              onTap: () async {
                final d = await showDatePicker(context: context, firstDate: DateTime.now(), lastDate: DateTime.now().add(const Duration(days: 730)), initialDate: DateTime.now().add(const Duration(days: 30)));
                if (d != null) setState(() => _nextDate = d.toIso8601String().substring(0, 10));
              },
            ),
          ]),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: 'Parts used',
          trailing: TextButton.icon(onPressed: () => setState(() => _parts.add(_Part())), icon: const Icon(Icons.add), label: const Text('Add')),
          child: _parts.isEmpty
              ? const Text('No parts added.', style: TextStyle(color: muted))
              : Column(children: [
                  for (final p in _parts)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Row(children: [
                        Expanded(flex: 5, child: TextField(controller: p.name, decoration: const InputDecoration(labelText: 'Part'))),
                        const SizedBox(width: 8),
                        Expanded(flex: 2, child: TextField(controller: p.qty, keyboardType: const TextInputType.numberWithOptions(decimal: true), decoration: const InputDecoration(labelText: 'Qty'))),
                        Column(children: [
                          const Text('Bill', style: TextStyle(fontSize: 11, color: muted)),
                          Checkbox(value: p.chargeable, onChanged: (v) => setState(() => p.chargeable = v ?? false)),
                        ]),
                        IconButton(icon: const Icon(Icons.close), onPressed: () => setState(() => _parts.remove(p))),
                      ]),
                    ),
                ]),
        ),
        const SizedBox(height: 12),
        _photos('Before photos', _before, true),
        const SizedBox(height: 12),
        _photos('After photos', _after, false),
        const SizedBox(height: 12),
        SectionCard(
          title: 'Customer acknowledgement',
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'signature', label: Text('Sign')),
                ButtonSegment(value: 'verbal', label: Text('Verbal')),
                ButtonSegment(value: 'none', label: Text('None')),
              ],
              selected: {_ack},
              onSelectionChanged: (s) => setState(() => _ack = s.first),
            ),
            const SizedBox(height: 10),
            if (_ack == 'signature') ...[
              Container(
                decoration: BoxDecoration(border: Border.all(color: const Color(0xFFCBD3E1)), borderRadius: BorderRadius.circular(10)),
                clipBehavior: Clip.antiAlias,
                child: Signature(controller: _sign, height: 180, backgroundColor: Colors.white),
              ),
              Align(alignment: Alignment.centerRight, child: TextButton(onPressed: _sign.clear, child: const Text('Clear'))),
            ],
            if (_ack != 'none') ...[
              TextField(controller: _signer, decoration: const InputDecoration(labelText: 'Customer name')),
              const SizedBox(height: 10),
              TextField(controller: _signerRole, decoration: const InputDecoration(labelText: 'Designation (optional)')),
            ],
          ]),
        ),
        const SizedBox(height: 90),
      ]),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 8, 14, 10),
          child: FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: green),
            onPressed: _busy ? null : _submit,
            icon: _busy ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)) : const Icon(Icons.send),
            label: Text(_busy ? 'Uploading…' : 'Submit report'),
          ),
        ),
      ),
    );
  }

  Widget _checklist(Map cl) {
    final questions = (cl['questions'] as List).cast<Map>();
    return SectionCard(
      title: '${cl['name'] ?? 'Checklist'}',
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        for (final q in questions) ...[
          _question(q),
          const Divider(height: 20),
        ],
      ]),
    );
  }

  Widget _question(Map q) {
    final id = q['id'] as int;
    final type = q['type'] as String;
    final na = _na[id] == true;
    final err = _error?.field('answers.$id');
    final options = ((q['options'] as List?) ?? const []).map((e) => '$e').toList();
    Widget input;
    if (type == 'not_applicable') {
      input = const SizedBox.shrink();
    } else if (type == 'numeric' || type == 'text') {
      final c = _inputs.putIfAbsent(id, () => TextEditingController());
      input = TextField(
        controller: c,
        enabled: !na,
        keyboardType: type == 'numeric' ? const TextInputType.numberWithOptions(decimal: true, signed: true) : TextInputType.text,
        decoration: InputDecoration(
          isDense: true,
          suffixText: q['unit'] as String?,
          hintText: type == 'numeric' && (q['min_value'] != null || q['max_value'] != null) ? 'Range ${q['min_value'] ?? ''} – ${q['max_value'] ?? ''}' : null,
        ),
      );
    } else {
      input = Wrap(spacing: 8, runSpacing: 6, children: [
        for (final o in options)
          ChoiceChip(
            label: Text(label(o)),
            selected: _answers[id] == o,
            onSelected: na ? null : (_) => setState(() => _answers[id] = o),
          ),
      ]);
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        Expanded(child: Text('${q['question']}${q['is_required'] == true ? ' *' : ''}', style: const TextStyle(fontWeight: FontWeight.w500))),
        if (q['allow_na'] == true || type == 'not_applicable')
          FilterChip(label: const Text('N/A'), selected: na, onSelected: (v) => setState(() => _na[id] = v)),
      ]),
      const SizedBox(height: 6),
      input,
      if (err != null) Padding(padding: const EdgeInsets.only(top: 4), child: Text(err, style: const TextStyle(color: red, fontSize: 12))),
    ]);
  }

  Widget _photos(String title, List<String> list, bool before) {
    return SectionCard(
      title: '$title (${list.length})',
      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
        IconButton(tooltip: 'Gallery', icon: const Icon(Icons.photo_library_outlined), onPressed: () => _photo(before, ImageSource.gallery)),
        IconButton(tooltip: 'Camera', icon: const Icon(Icons.photo_camera_outlined), onPressed: () => _photo(before, ImageSource.camera)),
      ]),
      child: list.isEmpty
          ? const Text('No photos yet.', style: TextStyle(color: muted))
          : Wrap(spacing: 8, runSpacing: 8, children: [
              for (final p in list)
                Stack(children: [
                  ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.file(File(p), width: 92, height: 92, fit: BoxFit.cover)),
                  Positioned(
                    right: 0,
                    top: 0,
                    child: InkWell(
                      onTap: () {
                        setState(() => list.remove(p));
                        try {
                          File(p).deleteSync();
                        } catch (_) {}
                      },
                      child: Container(decoration: const BoxDecoration(color: Colors.black54, shape: BoxShape.circle), child: const Icon(Icons.close, size: 18, color: Colors.white)),
                    ),
                  ),
                ]),
            ]),
    );
  }
}
