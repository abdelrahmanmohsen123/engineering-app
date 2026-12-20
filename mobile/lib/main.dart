import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'services/api_client.dart';
import 'services/offline_draft_queue.dart';

void main() {
  runApp(const BuildFlowMobileApp());
}

class BuildFlowMobileApp extends StatelessWidget {
  const BuildFlowMobileApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'BuildFlow ERP',
      debugShowCheckedModeBanner: false,
      locale: const Locale('ar'),
      supportedLocales: const [Locale('ar'), Locale('en')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF0F2942),
          primary: const Color(0xFF0F2942),
          secondary: const Color(0xFF0D9488),
        ),
        scaffoldBackgroundColor: const Color(0xFFF8F7F4),
      ),
      home: const LoginScreen(),
    );
  }
}

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController(text: 'engineer@arkan.eg');
  final _pass = TextEditingController(text: 'Demo@12345');
  bool _loading = false;
  String? _error;

  Future<void> _submit() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiClient.login(_email.text.trim(), _pass.text);
      if (!mounted) return;
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => HomeScreen(user: res['user'] as Map<String, dynamic>)),
      );
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text('BuildFlow ERP', style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  const Text('تطبيق إدارة المواقع والمشروعات والحسابات'),
                  const SizedBox(height: 20),
                  TextField(controller: _email, decoration: const InputDecoration(labelText: 'البريد الإلكتروني', border: OutlineInputBorder())),
                  const SizedBox(height: 12),
                  TextField(controller: _pass, obscureText: true, decoration: const InputDecoration(labelText: 'كلمة المرور', border: OutlineInputBorder())),
                  if (_error != null) ...[
                    const SizedBox(height: 12),
                    Text(_error!, style: const TextStyle(color: Colors.red)),
                  ],
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: _loading ? null : _submit,
                      child: Text(_loading ? 'جاري الدخول...' : 'تسجيل الدخول'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class HomeScreen extends StatefulWidget {
  final Map<String, dynamic> user;
  const HomeScreen({super.key, required this.user});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  String _syncMsg = '';
  List<dynamic> _projects = [];

  @override
  void initState() {
    super.initState();
    _loadProjects();
  }

  Future<void> _loadProjects() async {
    final role = widget.user['role'];
    final path = role == 'client' ? '/portal/projects' : '/projects';
    try {
      final res = await ApiClient.getJson(path);
      if (mounted) setState(() => _projects = (res['data'] as List?) ?? []);
    } catch (_) {}
  }

  Future<void> _syncOffline() async {
    final count = await OfflineDraftQueue.syncAll();
    if (mounted) setState(() => _syncMsg = 'تمت مزامنة $count مسودة محلية بنجاح.');
  }

  @override
  Widget build(BuildContext context) {
    final role = widget.user['role'] as String;
    return Scaffold(
      appBar: AppBar(
        title: Text('مرحبًا، ${widget.user['name']}'),
        actions: [
          IconButton(icon: const Icon(Icons.sync), onPressed: _syncOffline, tooltip: 'مزامنة المسودات المحلية'),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (_syncMsg.isNotEmpty)
            Card(color: Colors.teal.shade50, child: Padding(padding: const EdgeInsets.all(12), child: Text(_syncMsg))),
          const Text('إجراءات سريعة للموقع', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              if (role != 'client') const Chip(avatar: Icon(Icons.receipt_long, size: 18), label: Text('إضافة مصروف')),
              if (role != 'client') const Chip(avatar: Icon(Icons.groups, size: 18), label: Text('يومية العمال')),
              if (role != 'client') const Chip(avatar: Icon(Icons.inventory_2, size: 18), label: Text('توريد خامات')),
              if (role != 'client') const Chip(avatar: Icon(Icons.camera_alt, size: 18), label: Text('تقرير يومي وصور')),
              const Chip(avatar: Icon(Icons.auto_awesome, size: 18), label: Text('المساعد الذكي AI')),
            ],
          ),
          const SizedBox(height: 20),
          Text('المشروعات (${_projects.length})', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          ..._projects.map((p) => Card(
                child: ListTile(
                  title: Text('${p['name']}'),
                  subtitle: Text('${p['code']} • الإنجاز: ${p['completion_percentage']}%'),
                  trailing: const Icon(Icons.chevron_left),
                ),
              )),
        ],
      ),
    );
  }
}
