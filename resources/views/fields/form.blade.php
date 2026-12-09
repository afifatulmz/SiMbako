@extends('layouts.app')

@section('title', $field->exists ? 'Edit Lahan' : 'Daftarkan Lahan')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">{{ $field->exists ? 'Edit Plot Lahan' : 'Daftarkan Plot Lahan Tembakau' }}</h1>
        <p class="text-sm text-neutral-500">Ambil koordinat GPS di lokasi atau klik peta Leaflet untuk menandai titik lahan dan poligon batas area.</p>
    </div>

    <form method="POST" action="{{ $field->exists ? route('fields.update', $field) : route('fields.store') }}"
          enctype="multipart/form-data"
          class="space-y-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs md:p-6">
        @csrf
        @if ($field->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Petani Mitra</label>
                <select name="farmer_id" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Petani --</option>
                    @foreach ($farmers as $farmer)
                        <option value="{{ $farmer->id }}" @selected(old('farmer_id', $field->farmer_id ?? request('farmer_id')) == $farmer->id)>
                            {{ $farmer->full_name }} ({{ $farmer->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Nama / Blok Lahan</label>
                <input type="text" name="name" value="{{ old('name', $field->name) }}" placeholder="Blok Sawah Timur" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Kecamatan</label>
                <select name="district_id" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected(old('district_id', $field->district_id) == $district->id)>{{ $district->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Varietas</label>
                <select name="variety_id" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Varietas --</option>
                    @foreach ($varieties as $variety)
                        <option value="{{ $variety->id }}" @selected(old('variety_id', $field->variety_id) == $variety->id)>
                            {{ $variety->code }} — {{ $variety->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Musim Tanam</label>
                <select name="season_id" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Musim --</option>
                    @foreach ($seasons as $season)
                        <option value="{{ $season->id }}" @selected(old('season_id', $field->season_id ?? $seasons->firstWhere('is_active', true)?->id) == $season->id)>
                            {{ $season->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Jenis Tanah</label>
                <input type="text" name="soil_type" value="{{ old('soil_type', $field->soil_type) }}" placeholder="Aluvial / Lempung berpasir"
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Luas Lahan (Hektar)</label>
                <input type="number" step="0.01" name="area_ha" value="{{ old('area_ha', $field->area_ha) }}" placeholder="0.75"
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Tanggal Tanam (Untuk Jadwal Otomatis)</label>
                <input type="date" name="planting_date" value="{{ old('planting_date', $field->planting_date?->toDateString()) }}"
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        {{-- Peta Leaflet + GPS --}}
        <div class="space-y-3 rounded-2xl border border-neutral-200 bg-neutral-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-semibold text-neutral-800">Pemetaan Lokasi &amp; Batas Area (LeafletJS)</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btn-gps" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Ambil Koordinat GPS Saat Ini
                    </button>
                    <button type="button" id="btn-toggle-poly" class="rounded-xl border border-neutral-300 bg-white px-3 py-2 text-xs font-semibold text-neutral-700">
                        Mode Poligon: Mati
                    </button>
                    <button type="button" id="btn-clear-poly" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-medium text-rose-600">
                        Reset Poligon
                    </button>
                </div>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-medium text-neutral-700">Latitude</label>
                    <input type="number" step="0.00000001" id="latitude" name="latitude"
                           value="{{ old('latitude', $field->latitude ?? -8.2500) }}"
                           class="mt-1 w-full rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-neutral-700">Longitude</label>
                    <input type="number" step="0.00000001" id="longitude" name="longitude"
                           value="{{ old('longitude', $field->longitude ?? 113.6500) }}"
                           class="mt-1 w-full rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>

            <div id="field-map" class="h-72 w-full rounded-xl border border-neutral-300"></div>
            <p id="gps-status" class="text-xs text-neutral-500">Klik pada peta untuk memindahkan pin koordinat, atau aktifkan Mode Poligon untuk menggambar batas area.</p>
            <input type="hidden" id="boundary" name="boundary" value="{{ old('boundary', $field->boundary ? json_encode($field->boundary) : '') }}">
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Foto Kondisi Lahan (.jpg / .png, maksimal 5 MB)</label>
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                   class="mt-1 block w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            @if ($field->photo_path)
                <img src="{{ asset('storage/'.$field->photo_path) }}" alt="Foto lahan" class="mt-2 h-32 rounded-xl object-cover">
            @endif
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('fields.index') }}" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan Lahan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const boundaryInput = document.getElementById('boundary');
    const statusEl = document.getElementById('gps-status');
    const togglePolyBtn = document.getElementById('btn-toggle-poly');

    const initLat = parseFloat(latInput.value) || -8.25;
    const initLng = parseFloat(lngInput.value) || 113.65;

    const map = L.map('field-map').setView([initLat, initLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);
    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        latInput.value = pos.lat.toFixed(8);
        lngInput.value = pos.lng.toFixed(8);
    });

    function syncMarkerFromInputs() {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
            return;
        }
        marker.setLatLng([lat, lng]);
        map.panTo([lat, lng]);
    }

    latInput.addEventListener('change', syncMarkerFromInputs);
    lngInput.addEventListener('change', syncMarkerFromInputs);

    let polyMode = false;
    let polyPoints = [];
    let polygonLayer = null;

    if (boundaryInput.value) {
        try {
            const geo = JSON.parse(boundaryInput.value);
            if (geo && geo.type === 'Polygon' && Array.isArray(geo.coordinates?.[0])) {
                polyPoints = geo.coordinates[0].slice(0, -1).map(([lng, lat]) => [lat, lng]);
                if (polyPoints.length >= 3) {
                    polygonLayer = L.polygon(polyPoints, { color: '#047857' }).addTo(map);
                    map.fitBounds(polygonLayer.getBounds());
                }
            }
        } catch (e) {}
    }

    function syncPolygon() {
        if (polygonLayer) map.removeLayer(polygonLayer);
        if (polyPoints.length >= 3) {
            polygonLayer = L.polygon(polyPoints, { color: '#047857' }).addTo(map);
            const ring = polyPoints.map(([lat, lng]) => [lng, lat]);
            ring.push(ring[0]);
            boundaryInput.value = JSON.stringify({ type: 'Polygon', coordinates: [ring] });
        } else {
            boundaryInput.value = '';
        }
    }

    togglePolyBtn.addEventListener('click', () => {
        polyMode = !polyMode;
        togglePolyBtn.textContent = `Mode Poligon: ${polyMode ? 'Aktif' : 'Mati'}`;
        togglePolyBtn.classList.toggle('bg-emerald-100', polyMode);
    });

    document.getElementById('btn-clear-poly').addEventListener('click', () => {
        polyPoints = [];
        syncPolygon();
    });

    map.on('click', (e) => {
        if (polyMode) {
            polyPoints.push([e.latlng.lat, e.latlng.lng]);
            syncPolygon();
        } else {
            marker.setLatLng(e.latlng);
            latInput.value = e.latlng.lat.toFixed(8);
            lngInput.value = e.latlng.lng.toFixed(8);
        }
    });

    document.getElementById('btn-gps').addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusEl.textContent = 'Browser tidak mendukung Geolocation GPS.';
            return;
        }
        statusEl.textContent = 'Mengambil koordinat GPS...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                latInput.value = lat.toFixed(8);
                lngInput.value = lng.toFixed(8);
                marker.setLatLng([lat, lng]);
                map.setView([lat, lng], 16);
                statusEl.textContent = `Koordinat GPS diperbarui (akurasi ~${Math.round(pos.coords.accuracy)} m).`;
            },
            (err) => {
                statusEl.textContent = 'Gagal mengambil GPS: ' + err.message;
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
});
</script>
@endpush
