import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/especialidad.dart';
import '../auth/login_screen.dart';

class EspecialidadesScreen extends StatefulWidget {
  const EspecialidadesScreen({super.key});

  @override
  State<EspecialidadesScreen> createState() => _EspecialidadesScreenState();
}

class _EspecialidadesScreenState extends State<EspecialidadesScreen> {
  List<Especialidad> _especialidades = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _loadEspecialidades();
  }

  Future<void> _loadEspecialidades() async {
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get('/admin/especialidades');
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() {
          _especialidades = (data['data'] as List)
              .map((e) => Especialidad.fromJson(e))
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

  Future<void> _toggleActivo(int especialidadId, bool activo) async {
    try {
      final response = await ApiService.put('/admin/especialidades', {
        'id': especialidadId,
        'activa': activo ? 1 : 0,
      });
      
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Estado actualizado')),
          );
          _loadEspecialidades();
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
        title: const Text('Gestión de Especialidades'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _especialidades.isEmpty
              ? const Center(child: Text('No hay especialidades'))
              : ListView.builder(
                  itemCount: _especialidades.length,
                  itemBuilder: (context, index) {
                    final especialidad = _especialidades[index];
                    return Card(
                      margin: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 8,
                      ),
                      child: ListTile(
                        leading: const Icon(Icons.medical_services),
                        title: Text(especialidad.nombre),
                        subtitle: especialidad.descripcion != null
                            ? Text(especialidad.descripcion!)
                            : null,
                        trailing: Switch(
                          value: especialidad.activa,
                          onChanged: (value) {
                            _toggleActivo(especialidad.id, value);
                          },
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}
