import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/cita.dart';
import '../auth/login_screen.dart';
import 'agendar_cita_screen.dart';
import 'mis_citas_screen.dart';
import 'perfil_screen.dart';

class PacienteHomeScreen extends StatefulWidget {
  const PacienteHomeScreen({super.key});

  @override
  State<PacienteHomeScreen> createState() => _PacienteHomeScreenState();
}

class _PacienteHomeScreenState extends State<PacienteHomeScreen> {
  int _selectedIndex = 0;
  List<Cita> _citas = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _loadCitas();
  }

  Future<void> _loadCitas() async {
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get('/citas');
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() {
          _citas = (data['data'] as List)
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
      const MisCitasScreen(),
      const PerfilScreen(),
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Portal del Paciente'),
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
            label: 'Mis Citas',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person),
            label: 'Perfil',
          ),
        ],
      ),
    );
  }

  Widget _buildHomeScreen() {
    final proximasCitas = _citas
        .where((c) => c.estado == 'programada' || c.estado == 'confirmada')
        .take(3)
        .toList();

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
                    'Bienvenido',
                    style: Theme.of(context).textTheme.headlineSmall,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Gestiona tus citas médicas de forma fácil y rápida',
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 24),
          ElevatedButton.icon(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AgendarCitaScreen()),
              ).then((_) => _loadCitas());
            },
            icon: const Icon(Icons.add),
            label: const Text('Agendar Nueva Cita'),
            style: ElevatedButton.styleFrom(
              minimumSize: const Size.fromHeight(50),
            ),
          ),
          const SizedBox(height: 24),
          Text(
            'Próximas Citas',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 16),
          if (proximasCitas.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.all(32),
                child: Text('No tienes citas programadas'),
              ),
            )
          else
            ...proximasCitas.map((cita) => Card(
                  child: ListTile(
                    leading: const Icon(Icons.event),
                    title: Text(cita.medicoNombreCompleto),
                    subtitle: Text(
                      '${cita.fechaFormateada} - ${cita.hora}\n${cita.establecimientoNombre}',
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
