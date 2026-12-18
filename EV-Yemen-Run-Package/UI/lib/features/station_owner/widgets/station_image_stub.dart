import 'package:flutter/material.dart';

import 'station_image_placeholder.dart';

Widget buildStationImage(String? path) => path != null && (path.startsWith('http://') || path.startsWith('https://'))
    ? Image.network(path, fit: BoxFit.cover, errorBuilder: (_, __, ___) => stationImagePlaceholder())
    : stationImagePlaceholder();
