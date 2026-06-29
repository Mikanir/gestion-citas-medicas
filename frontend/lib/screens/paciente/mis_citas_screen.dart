import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/cita.dart';

class MisCitasScreen extends StatefulWidget {
  const MisCitasScreen({super.key});

  @override
  State<MisCitasScreen> createState() => _MisCitasScreenState();
}

class _MisCitasScreenState extends State<MisCitasScreen> {
  List<Cita> _citas = [];
  bool _isLoading = false;
  String _filtroEstado = 'todos';

  @override
  void initState() {
    super.initState();
    _loadCitas();
  }

  Future<void> _loadCitas() async {
    setState(() => _isLoading = true);
    try {
      String endpoint = '/citas';
      if (_filtroEstado != 'todos') {
        endpoint += '?estado=$_filtroEstado';
      }
      
      final response = await ApiService.get(endpoint);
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

  Future<void> _cancelarCita(int citaId) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Cancelar Cita'),
        content: const Text('¿Estás seguro de cancelar esta cita?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('No'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Sí'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      try {
        final response = await ApiService.delete('/citas?id=$citaId');
        final data = ApiService.handleResponse(response);
        
        if (data['status'] == 200) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Cita cancelada exitosamente')),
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
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _filtroEstado,
                    decoration: const InputDecoration(
 labelText: 'Filtrar por estado',
                      border: OutlineInputBorder(),
                    ),
                    items: const [
                      DropdownMenuItem(value: 'todos', child: Text('Todos')),
                      DropdownMenuItem(value: 'programada', child: Text('Programadas')),
                      DropdownMenuItem(value: 'confirmada', child: Text('Confirmadas')),
                      DropdownMenuItem(value: 'atendida', child: Text('Atendidas')),
                      DropdownMenuItem(value: 'cancelada', child: Text('Canceladas')),
                      DropdownMenuItem(value: 'no_asistio', child: Text('No asistió')),
                    ],
                    onChanged: (value) {
                      setState(() => _filtroEstado = value!);
                      _loadCitas();
                    },
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _citas.isEmpty
                    ? const Center(child: Text('No hay citas'))
                    : ListView.builder(
                        itemCount: _citas.length,
                        itemBuilder: (context, index) {
                          final cita = _citas[index];
                          return Card(
                            margin: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 8,
                            ),
                            child: ListTile(
                              leading: const Icon(Icons.event),
                              title: Text(cita.medicoNombreCompleto),
                              subtitle: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('${cita.fechaFormateada} - ${cita.hora}'),
                                  Text(cita.establecimientoNombre),
                                  Text(cita.especialidadNombre),
                                ],
                              ),
                              trailing: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Chip(
                                    label: Text(cita.estadoFormateado),
                                    backgroundColor: _getEstadoColor(cita.estado),
                                  ),
                                  if (cita.estado == 'programada' || cita.estado == 'confirmada')
                                    IconButton(
                                      icon: const Icon(Icons.cancel, color: Colors.red),
                                      onPressed: () => _cancelarCita(cita.id),
                                      tooltip: 'Cancelar cita',
                                    ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
          ),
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
      case 'no_asistio':
        return Colors.grey.withValues(alpha: 0.2);
      default:
        return Colors.grey.withValues(alpha: 0.2);
    }
  }
}
