import 'package:flutter/material.dart';
import '../../services/api_service.dart';

class PerfilScreen extends StatefulWidget {
  const PerfilScreen({super.key});

  @override
  State<PerfilScreen> createState() => _PerfilScreenState();
}

class _PerfilScreenState extends State<PerfilScreen> {
  Map<String, dynamic>? _perfil;
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get('/pacientes/perfil');
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() => _perfil = data['data']);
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _perfil == null
              ? const Center(child: Text('No se pudo cargar el perfil'))
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            children: [
                              CircleAvatar(
                                radius: 50,
                                child: Text(
                                  _perfil!['nombres'][0],
                                  style: const TextStyle(fontSize: 40),
                                ),
                              ),
                              const SizedBox(height: 16),
                              Text(
                                '${_perfil!['nombres']} ${_perfil!['apellidos']}',
                                style: Theme.of(context).textTheme.titleLarge,
                              ),
                              Text(
                                'DNI: ${_perfil!['dni']}',
                                style: Theme.of(context).textTheme.bodyMedium,
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Información Personal',
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                              const Divider(),
                              _buildInfoRow('Fecha de Nacimiento', _perfil!['fecha_nacimiento']),
                              _buildInfoRow('Sexo', _perfil!['sexo'] == 'M' ? 'Masculino' : 'Femenino'),
                              _buildInfoRow('Teléfono', _perfil!['telefono'] ?? 'No registrado'),
                              _buildInfoRow('Email', _perfil!['email'] ?? 'No registrado'),
                              _buildInfoRow('Dirección', _perfil!['direccion'] ?? 'No registrada'),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 150,
            child: Text(
              label,
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
          ),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }
}
