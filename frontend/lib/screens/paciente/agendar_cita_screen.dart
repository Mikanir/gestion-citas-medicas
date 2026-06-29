import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/establecimiento.dart';
import '../../models/especialidad.dart';
import '../../models/medico.dart';

class AgendarCitaScreen extends StatefulWidget {
  const AgendarCitaScreen({super.key});

  @override
  State<AgendarCitaScreen> createState() => _AgendarCitaScreenState();
}

class _AgendarCitaScreenState extends State<AgendarCitaScreen> {
  Establecimiento? _establecimientoSeleccionado;
  Especialidad? _especialidadSeleccionada;
  Medico? _medicoSeleccionado;
  String? _fechaSeleccionada;
  String? _horaSeleccionada;

  List<Establecimiento> _establecimientos = [];
  List<Especialidad> _especialidades = [];
  List<Medico> _medicos = [];
  List<Map<String, dynamic>> _horariosDisponibles = [];
  List<int> _diasLaborables = []; // DateTime.weekday values (1=lun..7=dom)
  String _diasTexto = '';

  bool _isLoading = false;
  int _pasoActual = 0;

  late final TextEditingController _fechaController;

  // Mapeo de día español → DateTime.weekday
  static const Map<String, int> _diaAWeekday = {
    'lunes': 1,
    'martes': 2,
    'miercoles': 3,
    'jueves': 4,
    'viernes': 5,
    'sabado': 6,
    'domingo': 7,
  };

  static const Map<String, String> _diaLabel = {
    'lunes': 'Lun',
    'martes': 'Mar',
    'miercoles': 'Mié',
    'jueves': 'Jue',
    'viernes': 'Vie',
    'sabado': 'Sáb',
    'domingo': 'Dom',
  };

  @override
  void initState() {
    super.initState();
    _fechaController = TextEditingController();
    _loadEstablecimientos();
  }

  @override
  void dispose() {
    _fechaController.dispose();
    super.dispose();
  }

  Future<void> _loadEstablecimientos() async {
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get('/establecimientos');
      final data = ApiService.handleResponse(response);
      if (data['status'] == 200) {
        setState(() {
          _establecimientos = (data['data'] as List)
              .map((e) => Establecimiento.fromJson(e))
              .toList();
        });
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadEspecialidades() async {
    if (_establecimientoSeleccionado == null) return;
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get(
        '/especialidades?establecimiento_id=${_establecimientoSeleccionado!.id}',
      );
      final data = ApiService.handleResponse(response);
      if (data['status'] == 200) {
        setState(() {
          _especialidades = (data['data'] as List)
              .map((e) => Especialidad.fromJson(e))
              .toList();
        });
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadMedicos() async {
    if (_especialidadSeleccionada == null || _establecimientoSeleccionado == null) return;
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get(
        '/medicos?especialidad_id=${_especialidadSeleccionada!.id}&establecimiento_id=${_establecimientoSeleccionado!.id}',
      );
      final data = ApiService.handleResponse(response);
      if (data['status'] == 200) {
        setState(() {
          _medicos = (data['data'] as List)
              .map((e) => Medico.fromJson(e))
              .toList();
        });
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadDiasLaborables() async {
    if (_medicoSeleccionado == null || _establecimientoSeleccionado == null) return;
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get(
        '/horarios/medico?medico_id=${_medicoSeleccionado!.id}&establecimiento_id=${_establecimientoSeleccionado!.id}',
      );
      final data = ApiService.handleResponse(response);
      if (data['status'] == 200) {
        final horarios = data['data'] as List;
        final dias = horarios
            .map((h) => _diaAWeekday[h['dia_semana']])
            .whereType<int>()
            .toSet()
            .toList();
        final labels = horarios
            .map((h) => _diaLabel[h['dia_semana']] ?? h['dia_semana'])
            .toSet()
            .join(', ');
        setState(() {
          _diasLaborables = dias;
          _diasTexto = labels;
        });
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _selectFecha() async {
    if (_diasLaborables.isEmpty) {
      _showError('No hay días de atención disponibles para este médico');
      return;
    }
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _primerDiaDisponible(),
      firstDate: DateTime.now().add(const Duration(days: 1)),
      lastDate: DateTime.now().add(const Duration(days: 90)),
      selectableDayPredicate: (day) => _diasLaborables.contains(day.weekday),
    );
    if (picked != null) {
      final fecha = picked.toLocal().toString().split(' ')[0];
      setState(() {
        _fechaSeleccionada = fecha;
        _fechaController.text = fecha;
        _horaSeleccionada = null;
        _horariosDisponibles = [];
      });
      await _loadHorarios();
    }
  }

  DateTime _primerDiaDisponible() {
    var day = DateTime.now().add(const Duration(days: 1));
    for (int i = 0; i < 30; i++) {
      if (_diasLaborables.contains(day.weekday)) return day;
      day = day.add(const Duration(days: 1));
    }
    return day;
  }

  Future<void> _loadHorarios() async {
    if (_fechaSeleccionada == null || _medicoSeleccionado == null) return;
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get(
        '/horarios/disponibles?medico_id=${_medicoSeleccionado!.id}&establecimiento_id=${_establecimientoSeleccionado!.id}&fecha=$_fechaSeleccionada',
      );
      final data = ApiService.handleResponse(response);
      if (data['status'] == 200) {
        setState(() {
          _horariosDisponibles = List<Map<String, dynamic>>.from(data['data']);
        });
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _agendarCita() async {
    if (_horaSeleccionada == null) return;
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.post(
        '/citas',
        {
          'medico_id': _medicoSeleccionado!.id,
          'establecimiento_id': _establecimientoSeleccionado!.id,
          'especialidad_id': _especialidadSeleccionada!.id,
          'fecha': _fechaSeleccionada,
          'hora': _horaSeleccionada,
        },
        requireAuth: true,
      );
      final data = ApiService.handleResponse(response);
      if (data['status'] == 201) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Cita agendada exitosamente')),
          );
          Navigator.pop(context, true);
        }
      }
    } catch (e) {
      _showError(ApiService.cleanErrorMessage(e));
    } finally {
      setState(() => _isLoading = false);
    }
  }

  void _showError(String message) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
    }
  }

  bool _puedeAvanzar() {
    switch (_pasoActual) {
      case 0:
        return _establecimientoSeleccionado != null;
      case 1:
        return _especialidadSeleccionada != null;
      case 2:
        return _medicoSeleccionado != null;
      case 3:
        return _fechaSeleccionada != null;
      case 4:
        return _horaSeleccionada != null;
      default:
        return false;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Agendar Cita')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : Stepper(
              currentStep: _pasoActual,
              onStepContinue: () {
                if (!_puedeAvanzar()) {
                  _showError('Debes completar este paso antes de continuar');
                  return;
                }
                if (_pasoActual < 4) {
                  setState(() => _pasoActual++);
                } else {
                  _agendarCita();
                }
              },
              onStepCancel: () {
                if (_pasoActual > 0) {
                  setState(() => _pasoActual--);
                } else {
                  Navigator.pop(context);
                }
              },
              steps: [
                // Paso 1: Establecimiento
                Step(
                  title: const Text('Establecimiento'),
                  subtitle: _establecimientoSeleccionado != null
                      ? Text(_establecimientoSeleccionado!.nombre)
                      : null,
                  isActive: _pasoActual >= 0,
                  state: _establecimientoSeleccionado != null && _pasoActual > 0
                      ? StepState.complete
                      : StepState.indexed,
                  content: DropdownButtonFormField<Establecimiento>(
                    key: ValueKey('est-${_establecimientos.length}'),
                    initialValue: _establecimientoSeleccionado,
                    decoration: const InputDecoration(
                      labelText: 'Seleccionar Establecimiento',
                      border: OutlineInputBorder(),
                    ),
                    items: _establecimientos.map((e) {
                      return DropdownMenuItem(value: e, child: Text(e.nombre));
                    }).toList(),
                    onChanged: (value) {
                      setState(() {
                        _establecimientoSeleccionado = value;
                        _especialidadSeleccionada = null;
                        _medicoSeleccionado = null;
                        _fechaSeleccionada = null;
                        _horaSeleccionada = null;
                        _especialidades = [];
                        _medicos = [];
                        _horariosDisponibles = [];
                        _diasLaborables = [];
                        _diasTexto = '';
                        _fechaController.clear();
                      });
                      _loadEspecialidades();
                    },
                  ),
                ),

                // Paso 2: Especialidad
                Step(
                  title: const Text('Especialidad'),
                  subtitle: _especialidadSeleccionada != null
                      ? Text(_especialidadSeleccionada!.nombre)
                      : null,
                  isActive: _pasoActual >= 1,
                  state: _especialidadSeleccionada != null && _pasoActual > 1
                      ? StepState.complete
                      : StepState.indexed,
                  content: _especialidades.isEmpty
                      ? const Text('Seleccione un establecimiento primero')
                      : DropdownButtonFormField<Especialidad>(
                          key: ValueKey('esp-${_establecimientoSeleccionado?.id}-${_especialidades.length}'),
                          initialValue: _especialidadSeleccionada,
                          decoration: const InputDecoration(
                            labelText: 'Seleccionar Especialidad',
                            border: OutlineInputBorder(),
                          ),
                          items: _especialidades.map((e) {
                            return DropdownMenuItem(value: e, child: Text(e.nombre));
                          }).toList(),
                          onChanged: (value) {
                            setState(() {
                              _especialidadSeleccionada = value;
                              _medicoSeleccionado = null;
                              _fechaSeleccionada = null;
                              _horaSeleccionada = null;
                              _medicos = [];
                              _horariosDisponibles = [];
                              _diasLaborables = [];
                              _diasTexto = '';
                              _fechaController.clear();
                            });
                            _loadMedicos();
                          },
                        ),
                ),

                // Paso 3: Médico
                Step(
                  title: const Text('Médico'),
                  subtitle: _medicoSeleccionado != null
                      ? Text('Dr. ${_medicoSeleccionado!.nombreCompleto}')
                      : null,
                  isActive: _pasoActual >= 2,
                  state: _medicoSeleccionado != null && _pasoActual > 2
                      ? StepState.complete
                      : StepState.indexed,
                  content: _medicos.isEmpty
                      ? const Text('No hay médicos disponibles para la especialidad y establecimiento seleccionados')
                      : DropdownButtonFormField<Medico>(
                          key: ValueKey('med-${_especialidadSeleccionada?.id}-${_medicos.length}'),
                          initialValue: _medicoSeleccionado,
                          decoration: const InputDecoration(
                            labelText: 'Seleccionar Médico',
                            border: OutlineInputBorder(),
                          ),
                          items: _medicos.map((e) {
                            return DropdownMenuItem(
                              value: e,
                              child: Text('Dr. ${e.nombreCompleto}'),
                            );
                          }).toList(),
                          onChanged: (value) {
                            setState(() {
                              _medicoSeleccionado = value;
                              _fechaSeleccionada = null;
                              _horaSeleccionada = null;
                              _horariosDisponibles = [];
                              _diasLaborables = [];
                              _diasTexto = '';
                              _fechaController.clear();
                            });
                            _loadDiasLaborables();
                          },
                        ),
                ),

                // Paso 4: Fecha
                Step(
                  title: const Text('Fecha'),
                  subtitle: _fechaSeleccionada != null
                      ? Text(_fechaSeleccionada!)
                      : null,
                  isActive: _pasoActual >= 3,
                  state: _fechaSeleccionada != null && _pasoActual > 3
                      ? StepState.complete
                      : StepState.indexed,
                  content: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (_diasTexto.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: Text(
                            'Días de atención: $_diasTexto',
                            style: TextStyle(
                              color: Colors.blue[700],
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      TextFormField(
                        controller: _fechaController,
                        readOnly: true,
                        decoration: InputDecoration(
                          labelText: 'Seleccionar fecha',
                          border: const OutlineInputBorder(),
                          suffixIcon: IconButton(
                            icon: const Icon(Icons.calendar_today),
                            onPressed: _selectFecha,
                          ),
                        ),
                        onTap: _selectFecha,
                      ),
                    ],
                  ),
                ),

                // Paso 5: Horario
                Step(
                  title: const Text('Horario'),
                  subtitle: _horaSeleccionada != null
                      ? Text(_horaSeleccionada!)
                      : null,
                  isActive: _pasoActual >= 4,
                  state: StepState.indexed,
                  content: _fechaSeleccionada == null
                      ? const Text('Seleccione una fecha primero')
                      : _horariosDisponibles.isEmpty
                          ? const Padding(
                              padding: EdgeInsets.symmetric(vertical: 8),
                              child: Text('No hay horarios disponibles para esta fecha'),
                            )
                          : Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: _horariosDisponibles.map((horario) {
                                return ChoiceChip(
                                  label: Text(horario['hora']),
                                  selected: _horaSeleccionada == horario['hora'],
                                  onSelected: (selected) {
                                    setState(() {
                                      _horaSeleccionada = selected ? horario['hora'] : null;
                                    });
                                  },
                                );
                              }).toList(),
                            ),
                ),
              ],
            ),
    );
  }
}
