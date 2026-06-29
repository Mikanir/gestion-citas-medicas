import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/cita.dart';

class AgendaScreen extends StatefulWidget {
  const AgendaScreen({super.key});

  @override
  State<AgendaScreen> createState() => _AgendaScreenState();
}

class _AgendaScreenState extends State<AgendaScreen> {
  List<Cita> _citas = [];
  bool _isLoading = false;
  DateTime _fechaSeleccionada = DateTime.now();

  @override
  void initState() {
    super.initState();
    _loadCitas();
  }

  Future<void> _loadCitas() async {
    setState(() => _isLoading = true);
    try {
      final fecha = _fechaSeleccionada.toString().split(' ')[0];
      final response = await ApiService.get('/citas?fecha=$fecha');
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

  Future<void> _confirmarLlegada(int citaId) async {
    try {
      final response = await ApiService.put('/citas', {
        'id': citaId,
        'estado': 'confirmada',
      });
      
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Llegada confirmada')),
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
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _citas.isEmpty
                    ? const Center(child: Text('No hay citas para esta fecha'))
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
                              title: Text(cita.pacienteNombreCompleto),
                              subtitle: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('${cita.hora} - ${cita.medicoNombreCompleto}'),
                                  Text(cita.especialidadNombre),
                                  Text('DNI: ${cita.pacienteDni}'),
                                ],
                              ),
                              trailing: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Chip(
                                    label: Text(cita.estadoFormateado),
                                    backgroundColor: _getEstadoColor(cita.estado),
                                  ),
                                  if (cita.estado == 'programada')
                                    IconButton(
                                      icon: const Icon(Icons.check_circle, color: Colors.green),
                                      onPressed: () => _confirmarLlegada(cita.id),
                                      tooltip: 'Confirmar llegada',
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
      default:
        return Colors.grey.withValues(alpha: 0.2);
    }
  }
}
