import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/cita.dart';
import '../auth/login_screen.dart';

class MedicoHomeScreen extends StatefulWidget {
  const MedicoHomeScreen({super.key});

  @override
  State<MedicoHomeScreen> createState() => _MedicoHomeScreenState();
}

class _MedicoHomeScreenState extends State<MedicoHomeScreen> {
  List<Cita> _citasHoy = [];
  bool _isLoading = false;
  DateTime _fechaSeleccionada = DateTime.now();
  String _medicoNombre = '';
  Map<String, dynamic>? _medicoInfo;

  @override
  void initState() {
    super.initState();
    _loadMedicoInfo();
    _loadCitas();
  }

  Future<void> _loadMedicoInfo() async {
    final userInfo = await ApiService.getUserData();
    if (userInfo != null && userInfo['medico'] != null) {
      final medico = userInfo['medico'] as Map<String, dynamic>;
      setState(() {
        _medicoInfo = medico;
        _medicoNombre = '${medico['nombres'] ?? ''} ${medico['apellidos'] ?? ''}'.trim();
      });
    }
  }

  Future<void> _loadCitas() async {
    setState(() => _isLoading = true);
    try {
      final fecha = _fechaSeleccionada.toString().split(' ')[0];
      final response = await ApiService.get('/medico/agenda?fecha=$fecha');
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

  Future<void> _selectFecha() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _fechaSeleccionada,
      firstDate: DateTime.now().subtract(const Duration(days: 30)),
      lastDate: DateTime.now().add(const Duration(days: 90)),
    );
    
    if (picked != null) {
      setState(() => _fechaSeleccionada = picked);
      _loadCitas();
    }
  }

  Future<void> _actualizarEstado(int citaId, String nuevoEstado) async {
    try {
      final response = await ApiService.put('/citas', {
        'id': citaId,
        'estado': nuevoEstado,
      });
      
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Estado actualizado a $nuevoEstado')),
          );
          _loadCitas();
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(ApiService.cleanErrorMessage(e))),
        );
      }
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
    return Scaffold(
      appBar: AppBar(
        title: const Text('Portal del Médico'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
          ),
        ],
      ),
      body: SingleChildScrollView(
        child: Column(
          children: [
            _buildPerfilCard(),
            _buildAgendaSection(),
          ],
        ),
      ),
    );
  }

  Widget _buildPerfilCard() {
    return Card(
      margin: const EdgeInsets.all(16),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundColor: Theme.of(context).colorScheme.primary,
                  child: Icon(
                    Icons.person,
                    size: 50,
                    color: Theme.of(context).colorScheme.onPrimary,
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Dr. $_medicoNombre',
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      const SizedBox(height: 4),
                      if (_medicoInfo?['cmp'] != null)
                        Text(
                          'CMP: ${_medicoInfo!['cmp']}',
                          style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                            color: Theme.of(context).colorScheme.primary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      if (_medicoInfo?['email'] != null) ...[
                        const SizedBox(height: 2),
                        Text(
                          _medicoInfo!['email'],
                          style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.grey,
                          ),
                        ),
                      ],
                      if (_medicoInfo?['telefono'] != null) ...[
                        const SizedBox(height: 2),
                        Text(
                          _medicoInfo!['telefono'],
                          style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: Colors.grey,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAgendaSection() {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Expanded(
                child: InkWell(
                  onTap: _selectFecha,
                  child: InputDecorator(
                    decoration: const InputDecoration(
                      labelText: 'Fecha',
                      border: OutlineInputBorder(),
                      suffixIcon: Icon(Icons.calendar_today),
                    ),
                    child: Text(
                      '${_fechaSeleccionada.day}/${_fechaSeleccionada.month}/${_fechaSeleccionada.year}',
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
        _isLoading
            ? const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              )
            : _citasHoy.isEmpty
                ? const Padding(
                    padding: EdgeInsets.all(16),
                    child: Center(child: Text('No hay citas para esta fecha')),
                  )
                : ListView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: _citasHoy.length,
                    itemBuilder: (context, index) {
                      final cita = _citasHoy[index];
                      return Card(
                        margin: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 8,
                        ),
                        child: ExpansionTile(
                          leading: const Icon(Icons.event),
                          title: Text(cita.pacienteNombreCompleto),
                          subtitle: Text('${cita.hora} - ${cita.especialidadNombre}'),
                          trailing: Chip(
                            label: Text(cita.estadoFormateado),
                            backgroundColor: _getEstadoColor(cita.estado),
                          ),
                          children: [
                            Padding(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('DNI: ${cita.pacienteDni}'),
                                  const SizedBox(height: 8),
                                  Text('Fecha de nacimiento: ${cita.fechaNacimiento ?? 'No disponible'}'),
                                  const SizedBox(height: 8),
                                  Text('Sexo: ${cita.sexo ?? 'No disponible'}'),
                                  const SizedBox(height: 8),
                                  if (cita.telefono != null) Text('Teléfono: ${cita.telefono}'),
                                  const SizedBox(height: 8),
                                  if (cita.email != null) Text('Email: ${cita.email}'),
                                  const SizedBox(height: 16),
                                  if (cita.estado == 'programada' || cita.estado == 'confirmada')
                                    Wrap(
                                      spacing: 8,
                                      children: [
                                        ElevatedButton.icon(
                                          onPressed: () => _actualizarEstado(cita.id, 'atendida'),
                                          icon: const Icon(Icons.check),
                                          label: const Text('Atendida'),
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: Colors.green,
                                            foregroundColor: Colors.white,
                                          ),
                                        ),
                                        ElevatedButton.icon(
                                          onPressed: () => _actualizarEstado(cita.id, 'no_asistio'),
                                          icon: const Icon(Icons.close),
                                          label: const Text('No asistió'),
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: Colors.orange,
                                            foregroundColor: Colors.white,
                                          ),
                                        ),
                                        ElevatedButton.icon(
                                          onPressed: () => _actualizarEstado(cita.id, 'cancelada'),
                                          icon: const Icon(Icons.cancel),
                                          label: const Text('Cancelada'),
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: Colors.red,
                                            foregroundColor: Colors.white,
                                          ),
                                        ),
                                      ],
                                    ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
      ],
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
      case 'no_asistio':
        return Colors.grey.withValues(alpha: 0.2);
      default:
        return Colors.grey.withValues(alpha: 0.2);
    }
  }
}
