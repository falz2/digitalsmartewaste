@extends('layouts.dashboard')

@section('title', __('features.service_map'))

@section('content')

<div class="card mb-6">
    <div class="flex flex-wrap gap-6 text-sm">
        <span class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-green-500"></span> Empty (0-49%)
        </span>
        <span class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-yellow-500"></span> Partial (50-79%)
        </span>
        <span class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-red-500"></span> Full (80-100%)
        </span>
        <span class="flex items-center gap-2">
            <i class="fas fa-flag text-blue-500"></i> Citizen Report
        </span>
        <span class="flex items-center gap-2">
            <i class="fas fa-truck text-primary-700"></i> Fleet location
        </span>
        <span class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full border-2 border-red-500 bg-red-200/70"></span> Illegal dumping hotspot
        </span>
    </div>
</div>

<div class="card p-0 overflow-hidden">
    <div id="map" class="w-full" style="height: 600px;"></div>
</div>

@endsection

@push('scripts')
<script>
    var map = L.map('map').setView([0.3476, 32.5825], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    var bins = @json($bins);
    var reports = @json($reports);
    var trucks = @json($trucks);
    var illegalDumpingReports = @json($illegalDumpingReports);

    function popupContent(title, rows) {
        var content = document.createElement('div');
        var heading = document.createElement('strong');
        heading.textContent = title;
        content.appendChild(heading);

        rows.forEach(function(row) {
            var line = document.createElement('div');
            line.textContent = `${row[0]}: ${row[1]}`;
            content.appendChild(line);
        });

        return content;
    }

    bins.forEach(function(bin) {
        var color = bin.fill_level >= 80 ? '#ef4444' : (bin.fill_level >= 50 ? '#f59e0b' : '#22c55e');
        var floodRisk = Number(bin.current_flood_risk_score || 0);

        L.circleMarker([bin.latitude, bin.longitude], {
            radius: 12,
            fillColor: color,
            color: floodRisk >= 60 ? '#7f1d1d' : '#fff',
            weight: floodRisk > 0 ? 4 : 3,
            opacity: 1,
            fillOpacity: 0.85
        }).addTo(map).bindPopup(popupContent(bin.bin_code, [
            ['Area', bin.location_name],
            ['Fill level', `${bin.fill_level}%`],
            ['24h forecast', `${Math.min(100, Math.round(Number(bin.fill_level) + Number(bin.fill_rate_per_day || 0)))}%`],
            ['Flood risk', `${floodRisk}%`],
            ['Status', bin.status],
        ]));
    });

    reports.forEach(function(report) {
        if (report.latitude && report.longitude) {
            L.marker([report.latitude, report.longitude], {
                icon: L.divIcon({
                    className: '',
                    html: '<div style="background: #3b82f6; color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid white; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"><i class="fas fa-flag"></i></div>',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                })
            }).addTo(map).bindPopup(popupContent('Community report', [
                ['Type', report.type.replace('_', ' ')],
                ['Status', report.status],
            ]));
        }
    });

    illegalDumpingReports.forEach(function(report) {
        L.circle([report.latitude, report.longitude], {
            radius: 180,
            color: '#b91c1c',
            weight: 1,
            fillColor: '#ef4444',
            fillOpacity: 0.18
        }).addTo(map).bindPopup(
            `Illegal dumping report<br>Status: ${report.status}`
        );
    });

    trucks.forEach(function(truck) {
        var marker = L.marker([truck.latitude, truck.longitude]).addTo(map);
        var popup = document.createElement('div');
        var name = document.createElement('strong');
        var timestamp = document.createElement('p');
        name.textContent = truck.plate_number;
        timestamp.textContent = truck.location_updated_at
            ? `Last location update: ${new Date(truck.location_updated_at).toLocaleString()}`
            : 'Location update time unavailable';
        popup.append(name, timestamp);
        marker.bindPopup(popup);
    });
</script>
@endpush