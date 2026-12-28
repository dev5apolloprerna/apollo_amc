import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api.dart';
import '../core/outbox.dart';
import '../core/session.dart';
import 'complaints_screen.dart';
import 'notifications_screen.dart';
import 'overview_screen.dart';
import 'profile_screen.dart';
import 'visits_screen.dart';

class _Tab {
  const _Tab(this.label, this.icon, this.build);
  final String label;
  final IconData icon;
  final Widget Function() build;
}

/// Bottom navigation. Technicians: My jobs · Complaints · Alerts · Profile.
/// Managers/office: Overview · Visits · Complaints · Alerts · Profile.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;
  int _unread = 0;
  StreamSubscription<List<ConnectivityResult>>? _net;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _tick();
    _timer = Timer.periodic(const Duration(minutes: 2), (_) => _tick());
    _net = Connectivity().onConnectivityChanged.listen((r) {
      if (!r.contains(ConnectivityResult.none)) _tick();
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _net?.cancel();
    super.dispose();
  }

  /// Upload queued reports and refresh the unread badge.
  Future<void> _tick() async {
    final outbox = context.read<Outbox>();
    final api = context.read<Api>();
    final sent = await outbox.flush();
    if (sent > 0 && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$sent queued report${sent == 1 ? '' : 's'} uploaded.')));
    }
    try {
      final d = await api.get('/notifications/unread');
      if (mounted) setState(() => _unread = (d['unread'] as int?) ?? 0);
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final me = context.watch<Session>().me!;
    final pending = context.watch<Outbox>().items.length;
    final tabs = <_Tab>[
      if (me.isFieldOnly)
        _Tab('My jobs', Icons.assignment_outlined, () => const VisitsScreen(mine: true))
      else ...[
        _Tab('Overview', Icons.dashboard_outlined, () => const OverviewScreen()),
        if (me.can('service_visits.view')) _Tab('Visits', Icons.event_note_outlined, () => const VisitsScreen(mine: false)),
      ],
      if (me.can('complaints.view')) _Tab('Complaints', Icons.report_problem_outlined, () => const ComplaintsScreen()),
      _Tab('Alerts', Icons.notifications_outlined, () => NotificationsScreen(onChanged: _tick)),
      _Tab('Profile', Icons.person_outline, () => const ProfileScreen()),
    ];
    final i = _index.clamp(0, tabs.length - 1);
    return Scaffold(
      body: IndexedStack(index: i, children: [for (final t in tabs) t.build()]),
      bottomNavigationBar: NavigationBar(
        selectedIndex: i,
        onDestinationSelected: (v) {
          setState(() => _index = v);
          if (tabs[v].label == 'Alerts') _tick();
        },
        destinations: [
          for (final t in tabs)
            NavigationDestination(
              icon: Badge(
                isLabelVisible: (t.label == 'Alerts' && _unread > 0) || (t.label == 'Profile' && pending > 0),
                label: Text(t.label == 'Alerts' ? (_unread > 99 ? '99+' : '$_unread') : '$pending'),
                child: Icon(t.icon),
              ),
              label: t.label,
            ),
        ],
      ),
    );
  }
}
