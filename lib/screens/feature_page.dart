import 'package:flutter/material.dart';
import '../services/api_service.dart';

class FeaturePage extends StatefulWidget {
  final String title;
  final String role;
  const FeaturePage({super.key, required this.title, required this.role});

  @override
  State<FeaturePage> createState() => _FeaturePageState();
}

class _FeaturePageState extends State<FeaturePage> {
  bool loading = true;
  String error = '';
  List<dynamic> rows = [];
  Map<String, dynamic> stats = {};
  final searchController = TextEditingController();

  @override
  void initState() {
    super.initState();
    load();
  }

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  String get endpoint {
    switch (widget.title) {
      case 'Search Equipment':
      case 'Manage Equipment':
      case 'Equipment Directory': return 'getProducts.php';
      case 'My Loans':
      case 'Upcoming Loans':
      case 'Manage Loans':
      case 'Loan History': return 'getLoans.php';
      case 'Notifications': return 'getNotifications.php';
      case 'Users Directory': return 'getUsers.php';
      case 'Statistics': return 'getDashboardStats.php';
      case 'Availability Windows': return 'getAllAvailability.php';
      default: return 'getProducts.php';
    }
  }

  Future<void> load() async {
    setState(() { loading = true; error = ''; });
    try {
      final result = (widget.title == 'My Loans' ||
        widget.title == 'Upcoming Loans')
    ? await ApiService.get(
        endpoint,
        query: {'view': widget.title},
      )
    : await ApiService.get(endpoint);
      if (result['success'] != true) throw Exception(result['error'] ?? 'Could not load data');
      if (widget.title == 'Statistics') {
        stats = result;
      } else {
        final key = widget.title == 'Users Directory' ? 'users' :
          widget.title == 'Notifications' ? 'notifications' :
          widget.title == 'Availability Windows' ? 'availability' :
          (widget.title.contains('Loans') || widget.title == 'Loan History') ? 'loans' :
          'equipment';
        rows = List<dynamic>.from(result[key] ?? []);
      }
    } catch (e) {
      error = e.toString().replaceFirst('Exception: ', '');
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  void message(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> action(String endpoint, Map<String, dynamic> body) async {
    try {
      final result = await ApiService.post(endpoint, body);
      if (result['success'] == true) {
        message(result['message']?.toString() ?? 'Updated successfully');
        await load();
      } else {
        message(result['error']?.toString() ?? 'Operation failed');
      }
    } catch (_) { message('Could not connect to the server'); }
  }

  Future<DateTime?> chooseDateTime() async {
    final date = await showDatePicker(
      context: context,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
      initialDate: DateTime.now().add(const Duration(days: 1)),
    );
    if (date == null || !mounted) return null;
    final time = await showTimePicker(context: context, initialTime: TimeOfDay.now());
    if (time == null) return null;
    return DateTime(date.year, date.month, date.day, time.hour, time.minute);
  }

  Future<List<dynamic>> loadAvailability(int equipmentId) async {
  final result = await ApiService.get(
    'getAvailability.php',
    query: {'equipment_id': equipmentId.toString()},
  );

  if (result['success'] != true) {
    throw Exception(
      result['error'] ?? 'Could not load availability',
    );
  }

  return List<dynamic>.from(result['availability'] ?? []);
}


Future<DateTime?> chooseAvailableDateTime(
  List<dynamic> windows, {
  required String title,
  DateTime? after,
}) async {
  final availableWindows = windows.where((w) {
    final start = DateTime.parse(w['start_time'].toString());
    final end = DateTime.parse(w['end_time'].toString());

    if (after != null && (after.isBefore(start) || !after.isBefore(end))) {
      return false;
    }

    return end.isAfter(DateTime.now()) &&
        (after == null || end.isAfter(after));
  }).toList();

  if (availableWindows.isEmpty) {
    message('No available schedule for this selection');
    return null;
  }

  bool isAvailableDay(DateTime day) {
    return availableWindows.any((w) {
      final start = DateTime.parse(w['start_time'].toString());
      final end = DateTime.parse(w['end_time'].toString());

      return start.year == day.year &&
          start.month == day.month &&
          start.day == day.day ||
          (start.isBefore(DateTime(day.year, day.month, day.day)) &&
              end.isAfter(DateTime(day.year, day.month, day.day)));
    });
  }

  final validDates = availableWindows.map((w) {
    final start = DateTime.parse(w['start_time'].toString());
    return DateTime(start.year, start.month, start.day);
  }).where((d) => !d.isBefore(DateTime.now().subtract(
    Duration(hours: DateTime.now().hour, minutes: DateTime.now().minute),
  ))).toList();

  if (validDates.isEmpty) return null;

  final date = await showDatePicker(
    context: context,
    firstDate: DateTime.now(),
    lastDate: DateTime.now().add(const Duration(days: 365)),
    initialDate: validDates.first,
    selectableDayPredicate: isAvailableDay,
    helpText: title,
  );

  if (date == null || !mounted) return null;

  final time = await showTimePicker(
    context: context,
    initialTime: TimeOfDay.now(),
    helpText: title,
  );

  if (time == null) return null;

  final selected = DateTime(
    date.year,
    date.month,
    date.day,
    time.hour,
    time.minute,
  );

  final valid = availableWindows.any((w) {
    final start = DateTime.parse(w['start_time'].toString());
    final end = DateTime.parse(w['end_time'].toString());

    return !selected.isBefore(start) &&
        !selected.isBefore(DateTime.now()) &&
        selected.isBefore(end) &&
        (after == null || selected.isAfter(after));
  });

  if (!valid) {
    message('Selected time is outside the available schedule');
    return null;
  }

  return selected;
}


  String sqlDate(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')} ${d.hour.toString().padLeft(2, '0')}:${d.minute.toString().padLeft(2, '0')}:00';

  
Future<void> requestLoan(Map item) async {
  final equipmentId = int.tryParse('${item['equipment_id']}');

  if (equipmentId == null) {
    message('Invalid equipment');
    return;
  }

  final quantity = TextEditingController(text: '1');

  try {
    final windows = await loadAvailability(equipmentId);

    if (!mounted) return;

    if (windows.isEmpty) {
      message('This equipment has no available schedule');
      return;
    }

    final pickup = await chooseAvailableDateTime(
      windows,
      title: 'Choose pickup time',
    );

    if (pickup == null || !mounted) return;

    final returnAt = await chooseAvailableDateTime(
      windows,
      title: 'Choose return time',
      after: pickup,
    );

    if (returnAt == null || !mounted) return;

    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text('Borrow ${item['equipment_name']}'),
        content: TextField(
          controller: quantity,
          keyboardType: TextInputType.number,
          decoration: const InputDecoration(
            labelText: 'Quantity',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () {
              final qty = int.tryParse(quantity.text);

              if (qty == null || qty < 1) {
                message('Enter a valid quantity');
                return;
              }

              Navigator.pop(dialogContext);

              action('createLoan.php', {
                'equipment_id': equipmentId,
                'quantity': qty,
                'pickup_time': sqlDate(pickup),
                'return_time': sqlDate(returnAt),
              });
            },
            child: const Text('Submit request'),
          ),
        ],
      ),
    );
  } catch (e) {
    if (mounted) {
      message(e.toString().replaceFirst('Exception: ', ''));
    }
  } finally {
    quantity.dispose();
  }
}


  Future<void> addEquipment() async {
    final name = TextEditingController();
    final description = TextEditingController();
    final category = TextEditingController(text: '2');
    final lab = TextEditingController(text: '1');
    final bay = TextEditingController(text: '1');
    final quantity = TextEditingController(text: '1');
    await showDialog<void>(context: context, builder: (c) => AlertDialog(
      title: const Text('Add equipment'),
      content: SingleChildScrollView(child: Column(mainAxisSize: MainAxisSize.min, children: [
        _field(name, 'Equipment name'), _field(description, 'Description'),
        _field(category, 'Category ID'), _field(lab, 'Lab ID'), _field(bay, 'Bay ID'), _field(quantity, 'Quantity', number: true),
      ])),
      actions: [TextButton(onPressed: () => Navigator.pop(c), child: const Text('Cancel')),
        FilledButton(onPressed: () { Navigator.pop(c); action('save.php', {
          'equipment_name': name.text.trim(), 'description': description.text.trim(),
          'category_id': int.tryParse(category.text), 'lab_id': int.tryParse(lab.text),
          'bay_id': int.tryParse(bay.text), 'total_quantity': int.tryParse(quantity.text),
        }); }, child: const Text('Save'))],
    ));
    for (final c in [name, description, category, lab, bay, quantity]) { c.dispose(); }
  }

  Widget _field(TextEditingController c, String label, {bool number = false}) => Padding(
    padding: const EdgeInsets.only(bottom: 8), child: TextField(controller: c,
      keyboardType: number ? TextInputType.number : TextInputType.text,
      decoration: InputDecoration(labelText: label, border: const OutlineInputBorder())),
  );

  Future<void> addWindowById() async {
    final equipmentId = TextEditingController();
    final id = await showDialog<int>(context: context, builder: (c) => AlertDialog(
      title: const Text('Add availability window'),
      content: TextField(controller: equipmentId, keyboardType: TextInputType.number,
        decoration: const InputDecoration(labelText: 'Equipment ID', border: OutlineInputBorder())),
      actions: [TextButton(onPressed: () => Navigator.pop(c), child: const Text('Cancel')),
        FilledButton(onPressed: () => Navigator.pop(c, int.tryParse(equipmentId.text)), child: const Text('Continue'))],
    ));
    equipmentId.dispose();
    if (id == null) return;
    final start = await chooseDateTime();
    if (start == null) return;
    final end = await chooseDateTime();
    if (end == null) return;
    await action('addAvailability.php', {'equipment_id': id, 'start_time': sqlDate(start), 'end_time': sqlDate(end)});
  }

  Widget buildStats() {
    final labels = [
      'Total users: ${stats['total_users'] ?? 0}',
      'Total equipment: ${stats['total_equipment'] ?? 0}',
      'Total loans: ${stats['total_loans'] ?? 0}',
    ];
    return ListView(children: [for (final label in labels) Card(child: ListTile(title: Text(label))),
      const Padding(padding: EdgeInsets.all(12), child: Text('Top borrowers', style: TextStyle(fontWeight: FontWeight.bold))),
      for (final row in (stats['top_borrowers'] as List? ?? [])) ListTile(title: Text('${row['full_name']}'), trailing: Text('${row['total_loans']} loans')),
      const Padding(padding: EdgeInsets.all(12), child: Text('Top equipment', style: TextStyle(fontWeight: FontWeight.bold))),
      for (final row in (stats['top_equipment'] as List? ?? [])) ListTile(title: Text('${row['equipment_name']}'), trailing: Text('${row['total_loans']} loans')),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final isEquipment = ['Search Equipment', 'Manage Equipment', 'Equipment Directory', 'Availability Windows'].contains(widget.title);
    final visibleRows = rows.where((r) => r.toString().toLowerCase().contains(searchController.text.toLowerCase())).toList();
    return Scaffold(
      appBar: AppBar(title: Text(widget.title), backgroundColor: const Color(0xFF176B67), foregroundColor: Colors.white,
        actions: [IconButton(onPressed: load, icon: const Icon(Icons.refresh))]),
      floatingActionButton: widget.title == 'Manage Equipment' ? FloatingActionButton.extended(onPressed: addEquipment, icon: const Icon(Icons.add), label: const Text('Add equipment')) : widget.title == 'Availability Windows' ? FloatingActionButton.extended(onPressed: addWindowById, icon: const Icon(Icons.schedule), label: const Text('Add window')) : null,
      body: loading ? const Center(child: CircularProgressIndicator()) : error.isNotEmpty ? Center(child: Padding(padding: const EdgeInsets.all(24), child: Text(error, textAlign: TextAlign.center))) :
        widget.title == 'Statistics' ? buildStats() : Column(children: [
          if (rows.isNotEmpty && (isEquipment || widget.title == 'Users Directory')) Padding(padding: const EdgeInsets.all(12), child: TextField(controller: searchController, onChanged: (_) => setState(() {}), decoration: const InputDecoration(prefixIcon: Icon(Icons.search), labelText: 'Search', border: OutlineInputBorder()))),
          Expanded(child: visibleRows.isEmpty ? const Center(child: Text('No records found')) : RefreshIndicator(onRefresh: load, child: ListView.builder(itemCount: visibleRows.length, itemBuilder: (context, index) {
            final r = Map<String, dynamic>.from(visibleRows[index] as Map);
            if (widget.title == 'Availability Windows') {
              return Card(child: ListTile(
                title: Text('${r['equipment_name'] ?? 'Equipment'}'),
                subtitle: Text('From: ${r['start_time']}\nUntil: ${r['end_time']}\nStatus: ${r['is_active'] == 1 || r['is_active'] == '1' ? 'Active' : 'Inactive'}'),
                isThreeLine: true,
              ));
            }
            if (isEquipment) {
              final title = r['equipment_name']?.toString() ?? 'Equipment';
              final subtitle = '${r['category_name'] ?? ''} • ${r['lab_name'] ?? ''} • ${r['bay_name'] ?? ''}\nQuantity: ${r['total_quantity'] ?? ''}';
              return Card(child: ListTile(title: Text(title), subtitle: Text(subtitle), isThreeLine: true,
                trailing: widget.title == 'Search Equipment' ? IconButton(icon: const Icon(Icons.add_shopping_cart), onPressed: () => requestLoan(r)) : null,
                onTap: widget.title == 'Search Equipment' ? () => requestLoan(r) : null));
            }
            if (widget.title == 'Users Directory') {
  final isAdminAccount = r['role'] == 'admin';

  return Card(
    child: ListTile(
      title: Text('${r['full_name']}'),
      subtitle: Text(
        '${r['email']} • ${r['role']} • ${r['account_status']}',
      ),
      trailing: isAdminAccount
          ? const Icon(Icons.lock, color: Colors.grey)
          : PopupMenuButton<String>(
              onSelected: (v) => action('updateUserStatus.php', {
                'user_id': int.tryParse('${r['user_id']}'),
                if (v == 'active' || v == 'inactive')
                  'account_status': v,
                if (v == 'borrower' || v == 'attendant')
                  'role': v,
              }),
              itemBuilder: (_) => const [
                PopupMenuItem(
                  value: 'active',
                  child: Text('Activate'),
                ),
                PopupMenuItem(
                  value: 'inactive',
                  child: Text('Deactivate'),
                ),
                PopupMenuItem(
                  value: 'borrower',
                  child: Text('Set Borrower'),
                ),
                PopupMenuItem(
                  value: 'attendant',
                  child: Text('Set Attendant'),
                ),
              ],
            ),
    ),
  );
}
            if (widget.title == 'Notifications') {
              return Card(child: ListTile(title: Text('${r['notification_type']}'), subtitle: Text('Scheduled: ${r['scheduled_at']} • ${r['is_read'] == 1 ? 'Read' : 'Unread'}'), trailing: '${r['is_read']}' == '1' ? const Icon(Icons.done) : IconButton(icon: const Icon(Icons.mark_email_read), onPressed: () => action('markNotificationRead.php', {'notification_id': int.tryParse('${r['notification_id']}')}))));
            }
            final isBorrower = widget.role == 'borrower';
            if (widget.title == 'Upcoming Loans' && DateTime.tryParse('${r['pickup_time']}')?.isBefore(DateTime.now()) == true) return const SizedBox.shrink();
            return Card(child: ListTile(title: Text('${r['equipment_name']} • ${r['status']}'), subtitle: Text('Quantity: ${r['quantity']}\nPickup: ${r['pickup_time']}\nReturn: ${r['return_time']}${isBorrower ? '' : '\nBorrower: ${r['borrower_name'] ?? ''}'}'), isThreeLine: true,
              trailing: !isBorrower && widget.title == 'Manage Loans' ? PopupMenuButton<String>(onSelected: (v) => action('updateLoanStatus.php', {'loan_id': int.tryParse('${r['loan_id']}'), 'status': v}), itemBuilder: (_) => [if (r['status'] == 'pending') const PopupMenuItem(value: 'approved', child: Text('Approve')), if (r['status'] == 'pending') const PopupMenuItem(value: 'rejected', child: Text('Reject')), if (r['status'] == 'approved') const PopupMenuItem(value: 'checked_out', child: Text('Mark checked out')), if (r['status'] == 'checked_out') const PopupMenuItem(value: 'returned', child: Text('Mark returned'))]) : null));
          }))),
        ]),
    );
  }
}
