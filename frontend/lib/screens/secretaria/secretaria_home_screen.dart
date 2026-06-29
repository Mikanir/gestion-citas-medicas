import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/cita.dart';
import '../auth/login_screen.dart';
import 'agenda_screen.dart';
import 'registrar_paciente_screen.dart';

class SecretariaHomeScreen extends StatefulWidget {
  const SecretariaHomeScreen({super.key});

  @override
  State<SecretariaHomeScreen> createState() => _SecretariaHomeScreenState();
}

class _SecretariaHomeScreenState extends State<SecretariaHomeScreen> {
  int _selectedIndex = 0;
  List<Cita> _citasHoy = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _loadCitasHoy();
  }

  Future<void> _loadCitasHoy() async {
    setState(() => _isLoading = true);
    try {
      final hoy = DateTime.now().toString().split(' ')[0];
      final response = await ApiService.get('/citas?fecha=$hoy');
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() {
          _citasHoy = (data['data'] as List)
              .map((e) => Cita.fromJson(e))
              .toList();
        });
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(ApiService.cleanErrorMessage(e))),
        );
      }
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _logout() async {
    await ApiService.logout();
    if (mounted) {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const LoginScreen()),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final screens = [
      _buildHomeScreen(),
      const AgendaScreen(),
      _buildReportesScreen(),
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Portal de Secretaría'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : screens[_selectedIndex],
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _selectedIndex,
        onTap: (index) => setState(() => _selectedIndex = index),
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home),
            label: 'Inicio',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.calendar_today),
            label: 'Agenda',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.assessment),
            label: 'Reportes',
          ),
        ],
      ),
    );
  }

  Widget _buildHomeScreen() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Panel de Secretaría',
                    style: Theme.of(context).textTheme.headlineSmall,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Gestiona citas y pacientes',
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 24),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const RegistrarPacienteScreen()),
                );
              },
              icon: const Icon(Icons.person_add),
              label: const Text('Registrar Paciente'),
            ),
          ),
          const SizedBox(height: 24),
          Text(
            'Citas de Hoy',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 16),
          if (_citasHoy.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.all(32),
                child: Text('No hay citas programadas para hoy'),
              ),
            )
          else
            ..._citasHoy.map((cita) => Card(
                  child: ListTile(
                    leading: const Icon(Icons.event),
                    title: Text(cita.pacienteNombreCompleto),
                    subtitle: Text(
                      '${cita.hora} - ${cita.medicoNombreCompleto}\n${cita.especialidadNombre}',
                    ),
                    trailing: Chip(
                      label: Text(cita.estadoFormateado),
                      backgroundColor: _getEstadoColor(cita.estado),
                    ),
                  ),
                )),
        ],
      ),
    );
  }

  Widget _buildReportesScreen() {
    return const Center(
      child: Text('Módulo de reportes en desarrollo'),
    );
  }

  Color _getEstadoColor(String estado) {
    switch (estado) {
      case 'programada':
        return Colors.orange.withValues(alpha: 0.2);
      case 'confirmada':
        return Colors.green.withValues(alpha: 0.2);
      case 'atendida':
        return Colors.blue.withValues(alpha: 0.2);
      case 'cancelada':
        return Colors.red.withValues(alpha: 0.2);
      default:
        return Colors.grey.withValues(alpha: 0.2);
    }
  }
}
