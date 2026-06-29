import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/user.dart';
import '../auth/login_screen.dart';

class UsuariosScreen extends StatefulWidget {
  const UsuariosScreen({super.key});

  @override
  State<UsuariosScreen> createState() => _UsuariosScreenState();
}

class _UsuariosScreenState extends State<UsuariosScreen> {
  List<Map<String, dynamic>> _usuarios = [];
  bool _isLoading = false;
  String _filtroRol = 'todos';

  @override
  void initState() {
    super.initState();
    _loadUsuarios();
  }

  Future<void> _loadUsuarios() async {
    setState(() => _isLoading = true);
    try {
      String endpoint = '/admin/usuarios';
      if (_filtroRol != 'todos') {
        endpoint += '?rol=$_filtroRol';
      }
      
      final response = await ApiService.get(endpoint);
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() {
          _usuarios = List<Map<String, dynamic>>.from(data['data']);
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

  Future<void> _toggleActivo(int usuarioId, bool activo) async {
    try {
      final response = await ApiService.put('/admin/usuarios', {
        'id': usuarioId,
        'activo': activo ? 1 : 0,
      });
      
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Estado actualizado')),
          );
          _loadUsuarios();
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
        title: const Text('Gestión de Usuarios'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _filtroRol,
                    decoration: const InputDecoration(
                      labelText: 'Filtrar por rol',
                      border: OutlineInputBorder(),
                    ),
                    items: const [
                      DropdownMenuItem(value: 'todos', child: Text('Todos')),
                      DropdownMenuItem(value: 'admin', child: Text('Administradores')),
                      DropdownMenuItem(value: 'medico', child: Text('Médicos')),
                      DropdownMenuItem(value: 'secretaria', child: Text('Secretarias')),
                      DropdownMenuItem(value: 'paciente', child: Text('Pacientes')),
                    ],
                    onChanged: (value) {
                      setState(() => _filtroRol = value!);
                      _loadUsuarios();
                    },
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _usuarios.isEmpty
                    ? const Center(child: Text('No hay usuarios'))
                    : ListView.builder(
                        itemCount: _usuarios.length,
                        itemBuilder: (context, index) {
                          final usuario = _usuarios[index];
                          return Card(
                            margin: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 8,
                            ),
                            child: ListTile(
                              leading: Icon(
                                _getIconForRol(usuario['rol']),
                                color: _getColorForRol(usuario['rol']),
                              ),
                              title: Text(usuario['usuario']),
                              subtitle: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('Rol: ${usuario['rol']}'),
                                  if (usuario['rol'] == 'medico')
                                    Text('CMP: ${usuario['cmp'] ?? 'N/A'}'),
                                  if (usuario['rol'] == 'paciente')
                                    Text('DNI: ${usuario['dni'] ?? 'N/A'}'),
                                ],
                              ),
                              trailing: Switch(
                                value: usuario['activo'] == 1,
                                onChanged: (value) {
                                  _toggleActivo(usuario['id'], value);
                                },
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

  IconData _getIconForRol(String rol) {
    switch (rol) {
      case 'admin':
        return Icons.admin_panel_settings;
      case 'medico':
        return Icons.medical_services;
      case 'secretaria':
        return Icons.person;
      case 'paciente':
        return Icons.person_outline;
      default:
        return Icons.person;
    }
  }

  Color _getColorForRol(String rol) {
    switch (rol) {
      case 'admin':
        return Colors.purple;
      case 'medico':
        return Colors.blue;
      case 'secretaria':
        return Colors.green;
      case 'paciente':
        return Colors.orange;
      default:
        return Colors.grey;
    }
  }
}
