import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';

Future<T?> krekaSafeDialog<T>({
  required BuildContext context,
  required WidgetBuilder builder,
  bool barrierDismissible = true,
}) async {
  final navigator = Navigator.of(context, rootNavigator: true);

  final route = DialogRoute<T>(
    context: context,
    builder: builder,
    barrierDismissible: barrierDismissible,
    themes: InheritedTheme.capture(
      from: context,
      to: navigator.context,
    ),
  );

  final result = await navigator.push<T>(route);
  await route.completed;
  await WidgetsBinding.instance.endOfFrame;
  return result;
}

const apiBase =
    String.fromEnvironment('API_BASE', defaultValue: 'http://127.0.0.1:5180');
const navy = Color(0xff112e54);
const cream = Color(0xfff6f2e9);
String rp(num v) =>
    'Rp${v.round().toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => '.')}';
int money(dynamic v) => (v is num ? v : num.tryParse('$v') ?? 0).round();
List<Map<String, dynamic>> rows(dynamic v) =>
    (v as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
int total(Map o) =>
    money(o['amount']) - money(o['discount']) + money(o['shipping']);
int paid(Map o) =>
    rows(o['payments']).fold(0, (int t, p) => t + money(p['amount']));
String uid(String prefix) =>
    '$prefix-${DateTime.now().microsecondsSinceEpoch.toRadixString(36).toUpperCase()}';

class KrekaApi {
  final _http = HttpClient()..connectionTimeout = const Duration(seconds: 8);
  final Map<String, Cookie> _cookies = {};
  Future<Map<String, dynamic>> request(String action,
      [Map<String, dynamic>? body]) async {
    final uri = Uri.parse('$apiBase/api/v1/$action?scope=customer');
    final req =
        body == null ? await _http.getUrl(uri) : await _http.postUrl(uri);
    req.cookies.addAll(_cookies.values);
    req.headers.set(HttpHeaders.acceptHeader, 'application/json');
    if (body != null) {
      req.headers.contentType = ContentType.json;
      req.write(jsonEncode(body));
    }
    final resp = await req.close();
    for (final cookie in resp.cookies) {
      _cookies[cookie.name] = cookie;
    }
    final raw = await utf8.decoder.bind(resp).join();
    dynamic data;
    try {
      data = jsonDecode(raw);
    } catch (_) {
      throw Exception('Respons server tidak valid (HTTP ${resp.statusCode})');
    }
    if (resp.statusCode >= 400)
      throw Exception(data['error'] ?? 'Server tidak tersedia');
    return Map<String, dynamic>.from(data as Map);
  }

  Future<Map<String, dynamic>> state([Map<String, dynamic>? body]) =>
      request('state', body);
}

void main() => runApp(const KrekaApp());

class KrekaApp extends StatelessWidget {
  const KrekaApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'KREKA CUSTOM',
      theme: ThemeData(
          useMaterial3: true,
          colorScheme: ColorScheme.fromSeed(seedColor: navy, surface: cream),
          scaffoldBackgroundColor: cream,
          filledButtonTheme: FilledButtonThemeData(
              style: FilledButton.styleFrom(
                  backgroundColor: navy,
                  foregroundColor: Colors.white,
                  minimumSize: const Size(0, 48))),
          inputDecorationTheme: InputDecorationTheme(
              filled: true,
              fillColor: Colors.white,
              border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide.none))),
      home: const Shop());
}

class Shop extends StatefulWidget {
  const Shop({super.key});
  @override
  State<Shop> createState() => _ShopState();
}

class _ShopState extends State<Shop> {
  Map<String, dynamic>? get customer => state?['customer'] is Map
      ? Map<String, dynamic>.from(state!['customer'] as Map)
      : null;
  Future<bool> ensureAccount() async {
    if (busy) return false;
    await refresh();
    if (!mounted) return false;
    if (customer != null) return true;
    return await accountDialog();
  }

  Future<bool> accountDialog() async {
    if (busy || !mounted) return false;
    final email = TextEditingController(),
        password = TextEditingController(),
        name = TextEditingController(),
        phone = TextEditingController(),
        confirm = TextEditingController();
    bool register = false, hide = true, submitting = false;
    String message = '';
    try {
      final result = await krekaSafeDialog<bool>(
          context: context,
          barrierDismissible: false,
          builder: (ctx) => StatefulBuilder(
              builder: (ctx, ss) => AlertDialog(
                      title:
                          Text(register ? 'Buat akun KREKA' : 'Masuk ke KREKA'),
                      content: SingleChildScrollView(
                          child: Column(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                            const Text(
                                'Katalog tetap bisa dilihat tanpa akun. Masuk untuk memesan dan melacak transaksi.'),
                            const SizedBox(height: 14),
                            if (register) ...[
                              TextField(
                                  controller: name,
                                  decoration: const InputDecoration(
                                      labelText: 'Nama lengkap')),
                              const SizedBox(height: 8),
                              TextField(
                                  controller: phone,
                                  keyboardType: TextInputType.phone,
                                  decoration: const InputDecoration(
                                      labelText: 'WhatsApp')),
                              const SizedBox(height: 8)
                            ],
                            TextField(
                                controller: email,
                                keyboardType: TextInputType.emailAddress,
                                autocorrect: false,
                                decoration:
                                    const InputDecoration(labelText: 'Email')),
                            const SizedBox(height: 8),
                            TextField(
                                controller: password,
                                obscureText: hide,
                                decoration: InputDecoration(
                                    labelText: 'Kata sandi',
                                    suffixIcon: IconButton(
                                        onPressed: () => ss(() => hide = !hide),
                                        icon: Icon(hide
                                            ? Icons.visibility_outlined
                                            : Icons.visibility_off_outlined)))),
                            if (register) ...[
                              const SizedBox(height: 8),
                              TextField(
                                  controller: confirm,
                                  obscureText: hide,
                                  decoration: const InputDecoration(
                                      labelText: 'Konfirmasi kata sandi'))
                            ],
                            if (message.isNotEmpty)
                              Padding(
                                  padding: const EdgeInsets.only(top: 8),
                                  child: Text(message,
                                      style:
                                          const TextStyle(color: Colors.red))),
                            if (submitting) const LinearProgressIndicator(),
                            TextButton(
                                onPressed: submitting
                                    ? null
                                    : () => ss(() {
                                          register = !register;
                                          message = '';
                                        }),
                                child: Text(register
                                    ? 'Sudah punya akun? Masuk'
                                    : 'Belum punya akun? Daftar')),
                          ])),
                      actions: [
                        TextButton(
                            onPressed: submitting
                                ? null
                                : () => Navigator.pop(ctx, false),
                            child: const Text('Nanti saja')),
                        FilledButton(
                            onPressed: submitting
                                ? null
                                : () async {
                                    if (register &&
                                        (password.text != confirm.text ||
                                            password.text.length < 8)) {
                                      ss(() => message =
                                          'Kata sandi minimal 8 karakter dan konfirmasi harus sama.');
                                      return;
                                    }
                                    ss(() {
                                      submitting = true;
                                      message = '';
                                    });
                                    try {
                                      await api.request(
                                          register
                                              ? 'customer-register'
                                              : 'customer-login',
                                          {
                                            'name': name.text.trim(),
                                            'phone': phone.text.trim(),
                                            'email': email.text.trim(),
                                            'password': password.text
                                          });
                                      final next = await api.state();
                                      if (mounted) setState(() => state = next);
                                      if (ctx.mounted) Navigator.pop(ctx, true);
                                    } catch (e) {
                                      if (ctx.mounted)
                                        ss(() {
                                          submitting = false;
                                          message = '$e';
                                        });
                                    }
                                  },
                            child: Text(register ? 'Daftar' : 'Masuk'))
                      ])));
      return result == true;
    } finally {
      email.dispose();
      password.dispose();
      name.dispose();
      phone.dispose();
      confirm.dispose();
    }
  }

  Future<void> openAccount() async {
    if (busy) return;
    await refresh();
    if (!mounted) return;
    final c = customer;
    if (c == null) {
      await accountDialog();
      return;
    }
    final logout = await krekaSafeDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
                title: const Text('Akun saya'),
                content: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${c['name']}',
                          style: const TextStyle(fontWeight: FontWeight.bold)),
                      Text('${c['email']}'),
                      Text('${c['phone']}'),
                      const SizedBox(height: 12),
                      const Text('Pesanan tersimpan pada akun ini.')
                    ]),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(ctx, false),
                      child: const Text('Tutup')),
                  TextButton(
                      onPressed: () => Navigator.pop(ctx, true),
                      child: const Text('Keluar'))
                ]));
    if (logout == true) {
      try {
        await api.request('customer-logout', {});
        final next = await api.state();
        if (mounted)
          setState(() {
            state = next;
            tab = 0;
            cart.clear();
            fav.clear();
          });
        notify('Berhasil keluar');
      } catch (e) {
        notify('$e');
      }
    }
  }

  final api = KrekaApi();
  Map<String, dynamic>? state;
  bool busy = false;
  String? error;
  int tab = 0;
  String query = '', category = 'Semua';
  final cart = <Map<String, dynamic>>[];
  final fav = <int>{};
  List<Map<String, dynamic>> get products => rows(state?['products']);
  List<Map<String, dynamic>> get orders => rows(state?['orders']);
  @override
  void initState() {
    super.initState();
    refresh();
  }

  void notify(String text) {
    if (mounted)
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> refresh() async {
    if (busy) return;
    setState(() => busy = true);
    try {
      final next = await api.state();
      if (mounted)
        setState(() {
          state = next;
          error = null;
        });
    } catch (e) {
      if (mounted) setState(() => error = '$e');
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<bool> change(void Function(Map<String, dynamic>) edit) async {
    if (busy) return false;
    setState(() => busy = true);
    try {
      final next = await api.state();
      edit(next);
      final saved = await api.state(next);
      if (mounted) setState(() => state = saved);
      return true;
    } catch (e) {
      notify('$e');
      return false;
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Widget photo(Map p, {double? height}) {
    final src = '${p['img'] ?? ''}';
    final child = src.startsWith('data:image/')
        ? Image.memory(base64Decode(src.split(',').last),
            fit: BoxFit.cover,
            errorBuilder: (_, __, ___) => const Icon(Icons.image_outlined))
        : Image.network('$apiBase/$src',
            fit: BoxFit.cover,
            errorBuilder: (_, __, ___) => const Icon(Icons.image_outlined));
    return SizedBox(
        width: double.infinity,
        height: height,
        child:
            ClipRRect(borderRadius: BorderRadius.circular(12), child: child));
  }

  Widget card(Widget child) => Card(
      color: Colors.white,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 12),
      shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: Color(0xffe3ddd0))),
      child: Padding(padding: const EdgeInsets.all(16), child: child));
  @override
  Widget build(BuildContext context) {
    return Scaffold(
        appBar: AppBar(
            backgroundColor: cream,
            title: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('KREKA',
                      style: TextStyle(
                          color: navy,
                          fontWeight: FontWeight.w900,
                          letterSpacing: 1.5)),
                  Text('CUSTOM | 3D PRINT STUDIO',
                      style: TextStyle(fontSize: 10, letterSpacing: 1))
                ]),
            actions: [
              IconButton(
                  tooltip: 'Akun',
                  onPressed: busy ? null : openAccount,
                  icon: const Icon(Icons.person_outline)),
              IconButton(
                  tooltip: 'Segarkan',
                  onPressed: busy ? null : refresh,
                  icon: const Icon(Icons.refresh)),
              IconButton(
                  tooltip: 'Keranjang',
                  onPressed: () => setState(() => tab = 3),
                  icon: Badge(
                      label: Text('${cart.length}'),
                      child: const Icon(Icons.shopping_bag_outlined)))
            ]),
        body: SafeArea(
            child: Column(children: [
          if (busy) const LinearProgressIndicator(minHeight: 2),
          Expanded(
              child: state == null
                  ? Center(
                      child: Padding(
                          padding: const EdgeInsets.all(24),
                          child:
                              Column(mainAxisSize: MainAxisSize.min, children: [
                            Text(error ?? 'Menghubungkan ke KREKA…',
                                textAlign: TextAlign.center),
                            const SizedBox(height: 12),
                            FilledButton(
                                onPressed: busy ? null : refresh,
                                child: const Text('Coba lagi'))
                          ])))
                  : RefreshIndicator(
                      onRefresh: refresh,
                      child: ListView(
                          padding: const EdgeInsets.all(16),
                          children: switch (tab) {
                            0 => home(),
                            1 => catalog(),
                            2 => studio(),
                            3 => basket(),
                            _ => history()
                          })))
        ])),
        bottomNavigationBar: NavigationBar(
            selectedIndex: tab,
            onDestinationSelected: (i) {
              setState(() => tab = i);
              if (i == 4) refresh();
            },
            destinations: const [
              NavigationDestination(
                  icon: Icon(Icons.home_outlined), label: 'Beranda'),
              NavigationDestination(
                  icon: Icon(Icons.grid_view), label: 'Produk'),
              NavigationDestination(
                  icon: Icon(Icons.auto_awesome_outlined), label: 'Custom'),
              NavigationDestination(
                  icon: Icon(Icons.shopping_bag_outlined), label: 'Keranjang'),
              NavigationDestination(
                  icon: Icon(Icons.receipt_long_outlined), label: 'Pesanan')
            ]));
  }

  List<Widget> home() => [
        const Text('Benda kecil,\ncerita besar.',
            style: TextStyle(
                fontSize: 34,
                fontWeight: FontWeight.w800,
                color: navy,
                height: 1.05)),
        const SizedBox(height: 8),
        const Text('Produk unik yang bisa kamu jadikan milikmu sendiri.'),
        const SizedBox(height: 18),
        if (products.isNotEmpty)
          card(Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            photo(products.length > 1 ? products[1] : products.first,
                height: 190),
            const SizedBox(height: 12),
            const Text('Koleksi studio',
                style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
            const Text('Clicker, keychain dan hadiah personal.'),
            const SizedBox(height: 10),
            FilledButton(
                onPressed: () => setState(() => tab = 1),
                child: const Text('Jelajahi produk →'))
          ])),
        card(ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.draw_outlined, color: navy),
            title: const Text('Punya ide sendiri?',
                style: TextStyle(fontWeight: FontWeight.w700)),
            subtitle: const Text('Kirim kebutuhan dan minta penawaran.'),
            trailing: const Icon(Icons.arrow_forward),
            onTap: () => setState(() => tab = 2))),
        const Text('Pilihan studio',
            style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        ...grid(products.take(4).toList())
      ];
  List<Widget> grid(List<Map<String, dynamic>> list) => [
        GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: list.length,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: .66),
            itemBuilder: (c, i) {
              final p = list[i];
              return InkWell(
                  onTap: () => detail(p),
                  child: Card(
                      color: Colors.white,
                      elevation: 0,
                      clipBehavior: Clip.antiAlias,
                      child: Padding(
                          padding: const EdgeInsets.all(9),
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Expanded(child: photo(p)),
                                const SizedBox(height: 6),
                                Text('${p['name']}',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w700)),
                                Text(rp(money(p['price'])),
                                    style: const TextStyle(
                                        color: navy,
                                        fontWeight: FontWeight.bold)),
                                Text(
                                    p['custom'] == true
                                        ? 'Bisa custom'
                                        : 'Stok ${p['stock']}',
                                    style: const TextStyle(fontSize: 11))
                              ]))));
            })
      ];
  List<Widget> catalog() {
    final cats = ['Semua', ...products.map((p) => '${p['cat']}').toSet()];
    final list = products
        .where((p) =>
            (category == 'Semua' || p['cat'] == category) &&
            '${p['name']} ${p['desc']}'
                .toLowerCase()
                .contains(query.toLowerCase()))
        .toList();
    return [
      const Text('Temukan favoritmu',
          style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800)),
      const SizedBox(height: 10),
      TextField(
          onChanged: (s) => setState(() => query = s),
          decoration: const InputDecoration(
              prefixIcon: Icon(Icons.search), hintText: 'Cari nama produk…')),
      const SizedBox(height: 12),
      Wrap(
          spacing: 7,
          children: cats
              .map((c) => ChoiceChip(
                  label: Text(c),
                  selected: c == category,
                  onSelected: (_) => setState(() => category = c)))
              .toList()),
      const SizedBox(height: 12),
      if (list.isEmpty) const Text('Produk tidak ditemukan.') else ...grid(list)
    ];
  }

  Future<void> detail(Map<String, dynamic> p) async {
    int qty = 1;
    bool custom = false;
    String color = 'Biru', size = 'Standar', label = '';
    await showModalBottomSheet(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        builder: (ctx) => StatefulBuilder(builder: (ctx, ss) {
              final price =
                  money(p['price']) + (custom && size == 'Besar' ? 5000 : 0);
              return Padding(
                  padding: EdgeInsets.fromLTRB(
                      18, 18, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
                  child: SingleChildScrollView(
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                        photo(p, height: 200),
                        const SizedBox(height: 12),
                        Text('${p['name']}',
                            style: const TextStyle(
                                fontSize: 24, fontWeight: FontWeight.w800)),
                        Text(rp(price),
                            style: const TextStyle(fontSize: 21, color: navy)),
                        Text('${p['desc']}'),
                        if (p['custom'] == true)
                          SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: const Text('Personalisasi produk'),
                              value: custom,
                              onChanged: (v) => ss(() => custom = v)),
                        if (custom) ...[
                          TextField(
                              maxLength: 24,
                              onChanged: (v) => ss(() => label = v),
                              decoration: const InputDecoration(
                                  labelText: 'Nama atau tulisan')),
                          Container(
                              padding: const EdgeInsets.all(12),
                              color: color == 'Biru'
                                  ? const Color(0xffdae7ff)
                                  : color == 'Pink'
                                      ? const Color(0xffffd9df)
                                      : Colors.white,
                              child: Text(
                                  label.isEmpty ? 'Preview nama' : label,
                                  style: const TextStyle(
                                      fontSize: 21,
                                      fontWeight: FontWeight.bold))),
                          Wrap(
                              spacing: 6,
                              children: [
                                'Biru',
                                'Putih',
                                'Pink',
                                'Hitam',
                                'Hijau'
                              ]
                                  .map((v) => ChoiceChip(
                                      label: Text(v),
                                      selected: color == v,
                                      onSelected: (_) => ss(() => color = v)))
                                  .toList()),
                          DropdownButton<String>(
                              value: size,
                              items: ['Standar', 'Besar']
                                  .map((v) => DropdownMenuItem(
                                      value: v, child: Text(v)))
                                  .toList(),
                              onChanged: (v) => ss(() => size = v!))
                        ],
                        Row(children: [
                          const Text('Jumlah'),
                          const Spacer(),
                          IconButton(
                              onPressed: qty > 1 ? () => ss(() => qty--) : null,
                              icon: const Icon(Icons.remove)),
                          Text('$qty'),
                          IconButton(
                              onPressed: () => ss(() => qty++),
                              icon: const Icon(Icons.add))
                        ]),
                        SizedBox(
                            width: double.infinity,
                            child: FilledButton(
                                onPressed: () {
                                  if (!custom && qty > money(p['stock'])) {
                                    notify('Stok tidak cukup');
                                    return;
                                  }
                                  setState(() => cart.add({
                                        'id': p['id'],
                                        'name': p['name'],
                                        'price': price,
                                        'qty': qty,
                                        'config': custom
                                            ? '$color · $size · ${label.isEmpty ? 'tanpa teks' : label}'
                                            : 'Desain standar'
                                      }));
                                  Navigator.pop(ctx);
                                  notify('Ditambahkan ke keranjang');
                                },
                                child: Text('Tambah • ${rp(price * qty)}'))),
                        TextButton(
                            onPressed: () {
                              Navigator.pop(ctx);
                              customForm('${p['name']}');
                            },
                            child: const Text(
                                'Butuh perubahan bentuk? Ajukan custom'))
                      ])));
            }));
  }

  List<Widget> studio() => [
        card(ListTile(
            title: const Text('AI Design Studio'),
            subtitle: const Text('Buat konsep produk dengan Gemini'),
            leading: const Icon(Icons.auto_awesome),
            onTap: aiStudio)),
        const Text('Buat sesuatu\nyang khas kamu.',
            style: TextStyle(
                fontSize: 32, fontWeight: FontWeight.w800, color: navy)),
        const SizedBox(height: 12),
        const Text('Mulai dari produk yang ada atau ceritakan ide baru.'),
        const SizedBox(height: 18),
        card(ListTile(
            title: const Text('Mulai dari katalog'),
            subtitle: const Text('Pilih desain dan personalisasi.'),
            leading: const Icon(Icons.grid_view),
            onTap: () => setState(() => tab = 1))),
        card(ListTile(
            title: const Text('Custom dari nol'),
            subtitle: const Text('Admin meninjau dan mengirim penawaran.'),
            leading: const Icon(Icons.draw_outlined),
            onTap: () => customForm('Keychain'))),
        card(ListTile(
            title: const Text('Souvenir & grosir'),
            subtitle: const Text('Untuk acara, komunitas, dan perusahaan.'),
            leading: const Icon(Icons.groups_outlined),
            onTap: () => customForm('Souvenir', 50)))
      ];
  Future<void> aiStudio() async {
    if (!await ensureAccount() || !mounted) return;
    final idea = TextEditingController();
    final qty = TextEditingController(text: '1');
    final budget = TextEditingController(text: '0');
    bool consent = false;
    String validation = '';
    Map<String, dynamic>? input;
    try {
      input = await krekaSafeDialog<Map<String, dynamic>>(
        context: context,
        builder: (dialogContext) => StatefulBuilder(
          builder: (c, ss) => AlertDialog(
            title: const Text('AI Design Studio'),
            content: SingleChildScrollView(
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                const Text(
                    'Ceritakan ide produkmu. AI membantu menyusun konsep, bukan membuat file 3D siap cetak.'),
                const SizedBox(height: 12),
                TextField(
                    controller: idea,
                    maxLines: 4,
                    decoration: const InputDecoration(labelText: 'Ide produk')),
                const SizedBox(height: 8),
                TextField(
                    controller: qty,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Jumlah pcs')),
                const SizedBox(height: 8),
                TextField(
                    controller: budget,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(
                        labelText: 'Anggaran per pcs (Rp, 0 jika belum tahu)')),
                CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: consent,
                    onChanged: (v) => ss(() => consent = v ?? false),
                    title: const Text(
                        'Saya setuju ide produk dikirim ke Google Gemini. Jangan masukkan data pribadi.')),
                if (validation.isNotEmpty)
                  Text(validation,
                      style: TextStyle(color: Theme.of(c).colorScheme.error)),
              ]),
            ),
            actions: [
              TextButton(
                  onPressed: () => Navigator.pop(dialogContext),
                  child: const Text('Batal')),
              FilledButton(
                  onPressed: !consent
                      ? null
                      : () {
                          final text = idea.text.trim();
                          final count = int.tryParse(qty.text.trim());
                          final price = int.tryParse(budget.text.trim());
                          final bytes = utf8.encode(text).length;
                          if (bytes < 8 ||
                              bytes > 2400 ||
                              count == null ||
                              count < 1 ||
                              count > 10000 ||
                              price == null ||
                              price < 0 ||
                              price > 1000000000) {
                            ss(() => validation =
                                'Periksa ide (8-2400 byte), jumlah (1-10000), dan anggaran.');
                            return;
                          }
                          Navigator.pop(dialogContext, <String, dynamic>{
                            'idea': text,
                            'qty': count,
                            'budget': price,
                            'consent': true
                          });
                        },
                  child: const Text('Buat konsep')),
            ],
          ),
        ),
      );
    } finally {
      idea.dispose();
      qty.dispose();
      budget.dispose();
    }
    if (!mounted || input == null) return;
    final payload = input;
    Map<String, dynamic>? output;
    setState(() => busy = true);
    notify('Gemini sedang menyusun konsep produk...');
    try {
      final response = await api
          .request('ai-studio', payload)
          .timeout(const Duration(seconds: 75));
      output = Map<String, dynamic>.from(response['data'] as Map);
    } catch (e) {
      notify('AI Studio: $e');
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (!mounted || output == null) return;
    final result = output;
    final concepts = rows(result['concepts']);
    if (concepts.isEmpty) {
      notify('Belum ada konsep. Coba lagi.');
      return;
    }
    final chosen = await krekaSafeDialog<Map<String, dynamic>>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Konsep untukmu'),
        content: SingleChildScrollView(
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
              Text('${result['summary'] ?? ''}'),
              const SizedBox(height: 8),
              for (final concept in concepts) ...[
                const Divider(),
                Text('${concept['title'] ?? ''}',
                    style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 18,
                        color: navy)),
                Text('${concept['description'] ?? ''}'),
                for (final field in {
                  'shape': 'Bentuk',
                  'colors': 'Warna',
                  'size': 'Ukuran',
                  'material': 'Material',
                  'notes': 'Catatan'
                }.entries)
                  if ('${concept[field.key] ?? ''}'.isNotEmpty)
                    Text('${field.value}: ${concept[field.key]}'),
                const SizedBox(height: 8),
                OutlinedButton(
                    onPressed: () => Navigator.pop(c, concept),
                    child: const Text('Pilih konsep ini')),
              ],
              for (final group in {
                'questions': 'Detail yang perlu dilengkapi',
                'risks': 'Pertimbangan produksi'
              }.entries) ...[
                if (result[group.key] is List &&
                    (result[group.key] as List).isNotEmpty) ...[
                  const Divider(),
                  Text(group.value,
                      style: const TextStyle(fontWeight: FontWeight.bold)),
                  for (final item in result[group.key] as List) Text('- $item'),
                ],
              ],
              if (rows(result['products']).isNotEmpty) ...[
                const Divider(),
                const Text('Rekomendasi katalog',
                    style: TextStyle(fontWeight: FontWeight.bold)),
                for (final item in rows(result['products']))
                  Text('${item['name']} - ${rp(money(item['price']))}'),
              ],
              const SizedBox(height: 12),
              const Text(
                  'Konsep adalah usulan AI. Harga, kelayakan produksi, dan desain final ditentukan Admin.'),
            ])),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(c), child: const Text('Tutup'))
        ],
      ),
    );
    if (!mounted || chosen == null) return;
    final brief = [
      'Ide awal: ${payload['idea']}',
      'Konsep AI: ${chosen['title'] ?? ''}',
      '${chosen['description'] ?? ''}',
      'Bentuk: ${chosen['shape'] ?? ''}',
      'Warna: ${chosen['colors'] ?? ''}',
      'Ukuran: ${chosen['size'] ?? ''}',
      'Material: ${chosen['material'] ?? ''}',
      'Catatan: ${chosen['notes'] ?? ''}',
      'Anggaran per pcs: ${payload['budget']}',
    ].join('\n');
    final bounded = StringBuffer();
    int length = 0;
    for (final rune in brief.runes) {
      final char = String.fromCharCode(rune);
      final size = utf8.encode(char).length;
      if (length + size > 4800) break;
      bounded.write(char);
      length += size;
    }
    await customForm('Desain baru', payload['qty'] as int, bounded.toString());
  }

  Future<void> customForm(String type,
      [int q = 1, String initialIdea = '']) async {
    if (!await ensureAccount() || !mounted) return;

    final name =
            TextEditingController(text: customer?['name']?.toString() ?? ''),
        idea = TextEditingController(text: initialIdea),
        qty = TextEditingController(text: '$q');
    final ok = await krekaSafeDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
                title: Text('Custom $type'),
                content: SingleChildScrollView(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                  TextField(
                      controller: name,
                      decoration:
                          const InputDecoration(labelText: 'Nama pemesan')),
                  const SizedBox(height: 8),
                  TextField(
                      controller: idea,
                      maxLines: 4,
                      decoration:
                          const InputDecoration(labelText: 'Ceritakan ide')),
                  const SizedBox(height: 8),
                  TextField(
                      controller: qty,
                      keyboardType: TextInputType.number,
                      decoration:
                          const InputDecoration(labelText: 'Jumlah pcs')),
                  const SizedBox(height: 8),
                  const Text('Harga dan desain akan dikonfirmasi admin.')
                ])),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(c, false),
                      child: const Text('Batal')),
                  FilledButton(
                      onPressed: () => Navigator.pop(c, true),
                      child: const Text('Kirim permintaan'))
                ]));
    if (ok == true) {
      if (idea.text.trim().isEmpty || money(qty.text) < 1) {
        notify('Ide dan jumlah wajib diisi');
      } else if (await change((s) {
        (s['orders'] as List).insert(0, {
          'id': uid('CR'),
          'kind': 'custom',
          'customer': name.text,
          'brief': {
            'type': type,
            'idea': idea.text,
            'qty': money(qty.text),
            'date': '',
            'file': ''
          }
        });
      })) {
        setState(() => tab = 4);
        notify('Permintaan dikirim');
      }
    }
    name.dispose();
    idea.dispose();
    qty.dispose();
  }

  List<Widget> basket() => [
        const Text('Keranjang',
            style: TextStyle(fontSize: 27, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        if (cart.isEmpty) const Text('Keranjang masih kosong.'),
        ...cart.asMap().entries.map((e) => card(
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('${e.value['name']}',
                  style: const TextStyle(fontWeight: FontWeight.bold)),
              Text('${e.value['config']}'),
              Row(children: [
                Text(rp(money(e.value['price']) * money(e.value['qty']))),
                const Spacer(),
                IconButton(
                    onPressed: () => setState(() {
                          if (money(e.value['qty']) <= 1) {
                            cart.removeAt(e.key);
                          } else {
                            e.value['qty'] = money(e.value['qty']) - 1;
                          }
                        }),
                    icon: const Icon(Icons.remove)),
                Text('${e.value['qty']}'),
                IconButton(
                    onPressed: () => setState(
                        () => e.value['qty'] = money(e.value['qty']) + 1),
                    icon: const Icon(Icons.add))
              ])
            ]))),
        if (cart.isNotEmpty) ...[
          Text(
              'Subtotal ${rp(cart.fold<int>(0, (int t, i) => t + money(i['qty']) * money(i['price'])))}',
              style:
                  const TextStyle(fontSize: 22, fontWeight: FontWeight.bold)),
          const SizedBox(height: 10),
          FilledButton(
              onPressed: busy ? null : checkout, child: const Text('Checkout'))
        ]
      ];
  Future<void> checkout() async {
    if (!await ensureAccount() || !mounted) return;

    final name = TextEditingController(),
        phone = TextEditingController(),
        address = TextEditingController();
    String delivery = 'pickup';
    final ok = await krekaSafeDialog<bool>(
        context: context,
        builder: (c) => StatefulBuilder(
            builder: (c, ss) => AlertDialog(
                    title: const Text('Checkout'),
                    content: SingleChildScrollView(
                        child:
                            Column(mainAxisSize: MainAxisSize.min, children: [
                      TextField(
                          controller: name,
                          decoration: const InputDecoration(
                              labelText: 'Nama penerima')),
                      const SizedBox(height: 8),
                      TextField(
                          controller: phone,
                          keyboardType: TextInputType.phone,
                          decoration:
                              const InputDecoration(labelText: 'WhatsApp')),
                      DropdownButton<String>(
                          value: delivery,
                          items: const [
                            DropdownMenuItem(
                                value: 'pickup', child: Text('Ambil sendiri')),
                            DropdownMenuItem(
                                value: 'courier', child: Text('Kirim kurir'))
                          ],
                          onChanged: (v) => ss(() => delivery = v!)),
                      if (delivery == 'courier')
                        TextField(
                            controller: address,
                            decoration: const InputDecoration(
                                labelText: 'Alamat lengkap')),
                      const Text(
                          'Ongkir kurir dikonfirmasi admin sebelum bayar.')
                    ])),
                    actions: [
                      TextButton(
                          onPressed: () => Navigator.pop(c, false),
                          child: const Text('Batal')),
                      FilledButton(
                          onPressed: () => Navigator.pop(c, true),
                          child: const Text('Buat pesanan'))
                    ])));
    if (ok == true) {
      if (await change((s) {
        (s['orders'] as List).insert(0, {
          'id': uid('KC'),
          'kind': 'catalog',
          'customer': name.text,
          'phone': phone.text,
          'address': address.text,
          'delivery': delivery,
          'items': cart
        });
      })) {
        setState(() {
          cart.clear();
          tab = 4;
        });
        notify('Pesanan dibuat');
      }
    }
    name.dispose();
    phone.dispose();
    address.dispose();
  }

  List<Widget> history() => customer == null
      ? [
          const Text('Masuk untuk melihat riwayat pesanan.'),
          const SizedBox(height: 12),
          FilledButton(
              onPressed: busy ? null : openAccount,
              child: const Text('Masuk / Daftar'))
        ]
      : [
          Row(children: [
            const Expanded(
                child: Text('Pesanan saya',
                    style:
                        TextStyle(fontSize: 27, fontWeight: FontWeight.w800))),
            IconButton(
                onPressed: busy ? null : refresh,
                icon: const Icon(Icons.refresh))
          ]),
          const Text('Penawaran, pembayaran dan produksi dalam satu tempat.'),
          const SizedBox(height: 12),
          if (orders.isEmpty) const Text('Belum ada pesanan pada akun ini.'),
          ...orders.map((o) => card(Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('${o['id']}', style: const TextStyle(fontSize: 11)),
                    Text('${o['name']}',
                        style: const TextStyle(
                            fontSize: 18, fontWeight: FontWeight.bold)),
                    Chip(label: Text('${o['status']}')),
                    if (o['amount'] != null) ...[
                      Text('Total ${rp(total(o))}'),
                      Text(
                          'Terbayar ${rp(paid(o))} • Sisa ${rp(total(o) - paid(o))}')
                    ],
                    if (o['status'] == 'Menunggu persetujuan harga')
                      FilledButton(
                          onPressed: busy
                              ? null
                              : () => orderChange(o, 'Menunggu desain'),
                          child: const Text('Setujui harga')),
                    if (o['status'] == 'Menunggu persetujuan desain') ...[
                      Text('${o['designNote'] ?? ''}'),
                      if ('${o['designImage'] ?? ''}'.startsWith('data:image/'))
                        Image.memory(
                            base64Decode('${o['designImage']}'.split(',').last),
                            height: 150),
                      FilledButton(
                          onPressed: busy
                              ? null
                              : () => orderChange(o, 'Menunggu pembayaran'),
                          child: const Text('Setujui desain')),
                      TextButton(
                          onPressed: busy ? null : () => revision(o),
                          child: const Text('Minta revisi'))
                    ],
                    if (o['pending'] != null)
                      const Text('Menunggu verifikasi pembayaran admin.')
                    else if (o['amount'] != null &&
                        total(o) > paid(o) &&
                        [
                          'Menunggu pembayaran',
                          'DP belum cukup',
                          'Siap diproses',
                          'Printing',
                          'Finishing',
                          'QC',
                          'Siap dikirim'
                        ].contains(o['status']))
                      FilledButton(
                          onPressed: busy ? null : () => pay(o),
                          child: const Text('Ajukan pembayaran')),
                    if (o['resi'] != null) Text('Resi: ${o['resi']}'),
                    ExpansionTile(
                        tilePadding: EdgeInsets.zero,
                        title: const Text('Riwayat status'),
                        children: rows(o['logs'])
                            .map((l) => ListTile(
                                dense: true,
                                title: Text('${l['status']}'),
                                subtitle: Text('${l['date']}')))
                            .toList())
                  ])))
        ];
  Future<void> orderChange(Map o, String status, [String note = '']) async {
    await change((s) {
      final a =
          (s['orders'] as List).firstWhere((e) => e['id'] == o['id']) as Map;
      a['status'] = status;
      if (note.isNotEmpty) a['revisionNote'] = note;
    });
  }

  Future<void> revision(Map o) async {
    final note = TextEditingController();
    final ok = await krekaSafeDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
                title: const Text('Revisi desain'),
                content: TextField(
                    controller: note,
                    decoration:
                        const InputDecoration(labelText: 'Catatan revisi')),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(c, false),
                      child: const Text('Batal')),
                  FilledButton(
                      onPressed: () => Navigator.pop(c, true),
                      child: const Text('Kirim'))
                ]));
    if (ok == true) await orderChange(o, 'Revisi desain', note.text);
    note.dispose();
  }

  Future<void> pay(Map o) async {
    final a = TextEditingController(text: '${total(o) - paid(o)}');
    String method = 'Transfer';
    final ok = await krekaSafeDialog<bool>(
        context: context,
        builder: (c) => StatefulBuilder(
            builder: (c, ss) => AlertDialog(
                    title: const Text('Pengajuan pembayaran'),
                    content: Column(mainAxisSize: MainAxisSize.min, children: [
                      Text('Sisa tagihan ${rp(total(o) - paid(o))}'),
                      if (o['kind'] == 'custom')
                        Text(
                            'DP minimum ${rp(((money(o['amount']) - money(o['discount'])) * money(o['dpRate'] ?? 50) / 100).ceil())}'),
                      TextField(
                          controller: a,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(
                              labelText: 'Nominal pembayaran')),
                      DropdownButton<String>(
                          value: method,
                          items: ['Transfer', 'QRIS']
                              .map((v) =>
                                  DropdownMenuItem(value: v, child: Text(v)))
                              .toList(),
                          onChanged: (v) => ss(() => method = v!)),
                      const Text(
                          'Pembayaran uji coba — tidak ada perpindahan dana.')
                    ]),
                    actions: [
                      TextButton(
                          onPressed: () => Navigator.pop(c, false),
                          child: const Text('Batal')),
                      FilledButton(
                          onPressed: () => Navigator.pop(c, true),
                          child: const Text('Ajukan'))
                    ])));
    if (ok == true)
      await change((s) {
        final row =
            (s['orders'] as List).firstWhere((e) => e['id'] == o['id']) as Map;
        row['pending'] = {'amount': money(a.text), 'method': method};
      });
    a.dispose();
  }
}
