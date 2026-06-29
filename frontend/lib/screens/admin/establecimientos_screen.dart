import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import '../../models/establecimiento.dart';
import '../../utils/ui_helpers.dart';

class EstablecimientosScreen extends StatefulWidget {
  const EstablecimientosScreen({super.key});

  @override
  State<EstablecimientosScreen> createState() => _EstablecimientosScreenState();
}

class _EstablecimientosScreenState extends State<EstablecimientosScreen> {
  List<Establecimiento> _establecimientos = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _loadEstablecimientos();
  }

  Future<void> _loadEstablecimientos() async {
    setState(() => _isLoading = true);
    try {
      final response = await ApiService.get('/admin/establecimientos');
      final data = ApiService.handleResponse(response);
      
      if (data['status'] == 200) {
        setState(() {
          _establecimientos = (data['data'] as List)
              .map((e) => Establecimiento.fromJson(e))
              .toList();
        });
      }
    } catch (e) {
      if (mounted) {
        showErrorSnackBar(context, e);
      }
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _toggleActivo(int establecimientoId, bool activo) async {
    await toggleActiveStatus(
      context: context,
      endpoint: '/admin/establecimientos',
      id: establecimientoId,
      activo: activo,
      onSuccess: _loadEstablecimientos,
    );
  }

  Future<void> _logout() async {
    await performLogout(context);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Gestión de Establecimientos'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _establecimientos.isEmpty
              ? const Center(child: Text('No hay establecimientos'))
              : ListView.builder(
                  itemCount: _establecimientos.length,
                  itemBuilder: (context, index) {
                    final establecimiento = _establecimientos[index];
                    return Card(
                      margin: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 8,
                      ),
                      child: ListTile(
                        leading: const Icon(Icons.local_hospital),
                        title: Text(establecimiento.nombre),
                        subtitle: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Tipo: ${establecimiento.tipoFormateado}'),
                            Text('Dirección: ${establecimiento.direccion}'),
                            Text('Teléfono: ${establecimiento.telefono}'),
                          ],
                        ),
                        trailing: Switch(
                          value: establecimiento.activo,
                          onChanged: (value) {
                            _toggleActivo(establecimiento.id, value);
                          },
                        ),
                      ),
                    );
                  },
                ),
    );
  }
}
