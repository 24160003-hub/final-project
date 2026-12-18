int? selectedCustomerVehicleModelId({
  required List<Map<String, dynamic>> vehicles,
  int? currentModelId,
}) {
  final hasSavedCurrent = currentModelId != null &&
      vehicles
          .any((vehicle) => _modelId(vehicle['model_id']) == currentModelId);
  if (hasSavedCurrent) return currentModelId;
  if (vehicles.length == 1) return _modelId(vehicles.single['model_id']);
  return null;
}

int? _modelId(dynamic value) =>
    value is num ? value.toInt() : int.tryParse(value?.toString() ?? '');
