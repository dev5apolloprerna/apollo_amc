import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/api.dart';
import '../core/session.dart';
import '../ui/theme.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _server = TextEditingController();
  bool _busy = false;
  bool _hide = true;
  bool _showServer = false;
  ApiError? _error;

  @override
  void initState() {
    super.initState();
    final s = context.read<Session>();
    _server.text = s.api.baseUrl;
    SharedPreferences.getInstance().then((p) => _email.text = p.getString('apollo.lastEmail') ?? '');
  }

  Future<void> _submit({String? companyId}) async {
    if (!_form.currentState!.validate()) return;
    final session = context.read<Session>();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      if (_server.text.trim() != session.api.baseUrl) await session.setServer(_server.text);
      final choices = await session.login(_email.text, _password.text, companyPublicId: companyId);
      (await SharedPreferences.getInstance()).setString('apollo.lastEmail', _email.text.trim());
      if (choices != null && mounted) {
        final picked = await showModalBottomSheet<CompanyChoice>(
          context: context,
          builder: (ctx) => SafeArea(
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              const ListTile(title: Text('Choose a company', style: TextStyle(fontWeight: FontWeight.w700))),
              for (final c in choices) ListTile(leading: const Icon(Icons.business), title: Text(c.name), onTap: () => Navigator.pop(ctx, c)),
            ]),
          ),
        );
        if (picked != null) {
          await _submit(companyId: picked.publicId);
          return;
        }
      }
    } on ApiError catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final notice = context.watch<Session>().notice;
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _form,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  const Icon(Icons.build_circle, size: 64, color: navy),
                  const SizedBox(height: 8),
                  const Text('Apollo AMC', textAlign: TextAlign.center, style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: navy)),
                  const Text('Sign in to see your jobs', textAlign: TextAlign.center, style: TextStyle(color: muted)),
                  const SizedBox(height: 24),
                  if (notice != null) _banner(notice, amber),
                  if (_error != null) _banner(_error!.message, red),
                  TextFormField(
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    decoration: InputDecoration(labelText: 'Email', prefixIcon: const Icon(Icons.mail_outline), errorText: _error?.field('email')),
                    validator: (v) => (v == null || !v.contains('@')) ? 'Enter your email' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _password,
                    obscureText: _hide,
                    autofillHints: const [AutofillHints.password],
                    onFieldSubmitted: (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: 'Password',
                      prefixIcon: const Icon(Icons.lock_outline),
                      suffixIcon: IconButton(icon: Icon(_hide ? Icons.visibility : Icons.visibility_off), onPressed: () => setState(() => _hide = !_hide)),
                    ),
                    validator: (v) => (v == null || v.isEmpty) ? 'Enter your password' : null,
                  ),
                  const SizedBox(height: 20),
                  FilledButton(
                    onPressed: _busy ? null : () => _submit(),
                    child: _busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2)) : const Text('Sign in'),
                  ),
                  const SizedBox(height: 16),
                  TextButton.icon(
                    onPressed: () => setState(() => _showServer = !_showServer),
                    icon: const Icon(Icons.dns_outlined, size: 18),
                    label: Text(_showServer ? 'Hide server' : 'Server settings'),
                  ),
                  if (_showServer) ...[
                    TextFormField(
                      controller: _server,
                      keyboardType: TextInputType.url,
                      decoration: const InputDecoration(labelText: 'Server address', helperText: 'Testing on your PC: http://YOUR-PC-IP:5173/api/v1', helperMaxLines: 2),
                    ),
                  ],
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _banner(String text, Color c) => Container(
        margin: const EdgeInsets.only(bottom: 14),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: c.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(10)),
        child: Text(text, style: TextStyle(color: c)),
      );
}
