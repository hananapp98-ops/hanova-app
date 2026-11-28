@extends('admin.layout.app')

@section('title', __('admin.currency_settings'))

@section('content')
    <div class="page-header">
        <div>
            <p class="eyebrow">{{ __('admin.system') }}</p>
            <h1>{{ __('admin.currency_settings') }}</h1>
            <p>{{ __('admin.currency_settings_hint') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.currency.update') }}" class="panel-card settings-shell">
        @csrf
        @method('PUT')

        <div class="card-body p-4">
            <div class="settings-section-label">{{ __('admin.product_pricing_model') }}</div>
            <div class="alert alert-info border-0 mb-0 d-flex gap-3 align-items-start"><i class="fas fa-circle-info mt-1"></i><div><strong>{{ __('admin.independent_dual_prices') }}</strong><p class="mb-2 mt-1">{{ __('admin.independent_prices_hint') }}</p><a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-outline-primary">{{ __('admin.add_product') }}</a></div></div>

        <hr class="my-4">
        <div class="settings-section-label">{{ __('admin.delivery_fees') }}</div>
        <p class="text-muted small">{{ __('admin.delivery_fees_hint') }}</p>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>{{ __('admin.delivery_area') }}</th><th>{{ __('admin.fee_syp') }}</th><th>{{ __('admin.fee_usd') }}</th><th>Latitude</th><th>Longitude</th><th>Radius (km)</th><th>الخريطة</th><th>{{ __('admin.active') }}</th></tr></thead>
                <tbody>
                    @forelse($deliveryAreas as $area)
                        <tr data-delivery-area data-area-name="{{ app()->getLocale() === 'ar' ? $area->name_ar : $area->name_en }}">
                            <td><strong>{{ app()->getLocale() === 'ar' ? $area->name_ar : $area->name_en }}</strong></td>
                            <td><input name="delivery_areas[{{ $area->id }}][fee]" type="number" min="0" step="0.01" class="form-control" value="{{ old("delivery_areas.{$area->id}.fee", $area->fee) }}" required></td>
                            <td><input name="delivery_areas[{{ $area->id }}][fee_usd]" type="number" min="0" step="0.01" class="form-control" value="{{ old("delivery_areas.{$area->id}.fee_usd", $area->fee_usd) }}"></td>
                            <td><input name="delivery_areas[{{ $area->id }}][center_latitude]" type="number" min="-90" max="90" step="any" class="form-control area-latitude" value="{{ old("delivery_areas.{$area->id}.center_latitude", $area->center_latitude) }}" required></td>
                            <td><input name="delivery_areas[{{ $area->id }}][center_longitude]" type="number" min="-180" max="180" step="any" class="form-control area-longitude" value="{{ old("delivery_areas.{$area->id}.center_longitude", $area->center_longitude) }}" required></td>
                            <td><input name="delivery_areas[{{ $area->id }}][radius_km]" type="number" min="0.1" max="100" step="0.1" class="form-control area-radius" value="{{ old("delivery_areas.{$area->id}.radius_km", $area->radius_km) }}" required></td>
                            <td><button type="button" class="btn btn-sm btn-outline-primary pick-area-location"><i class="fas fa-map-location-dot me-1"></i>تحديد</button></td>
                            <td><input type="hidden" name="delivery_areas[{{ $area->id }}][is_active]" value="0"><input class="form-check-input" name="delivery_areas[{{ $area->id }}][is_active]" type="checkbox" value="1" @checked(old("delivery_areas.{$area->id}.is_active", $area->is_active))></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">{{ __('admin.no_delivery_areas') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="alert alert-light border mt-3 mb-0"><i class="fas fa-circle-info me-2 text-primary"></i>اختاري المنطقة ثم انقري مركزها على الخريطة. الدائرة تبيّن نطاق التوصيل، ويمكن تعديل نصف القطر من الجدول.</div>
        <div id="deliveryCoverageMap" class="mt-3 rounded border" style="height: 430px" aria-label="خريطة مناطق التوصيل"></div>

        <hr class="my-4">
        <div class="settings-section-label">{{ __('admin.review_rewards') }}</div>
        <p class="text-muted small">{{ __('admin.review_rewards_hint') }}</p>
        <div class="row g-4">
            <div class="col-md-6">
                <label for="review_reward_percentage">{{ __('admin.review_reward_percentage') }}</label>
                <input
                    id="review_reward_percentage"
                    name="review_reward_percentage"
                    class="form-control"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    value="{{ old('review_reward_percentage', $settings['review_reward_percentage']) }}"
                    required
                >
            </div>
            <div class="col-md-6">
                <label for="review_reward_expiry_days">{{ __('admin.review_reward_expiry_days') }}</label>
                <input
                    id="review_reward_expiry_days"
                    name="review_reward_expiry_days"
                    class="form-control"
                    type="number"
                    min="1"
                    max="365"
                    step="1"
                    value="{{ old('review_reward_expiry_days', $settings['review_reward_expiry_days']) }}"
                    required
                >
            </div>
            <div class="col-md-6">
                <label for="progress_photo_reward_percentage">نسبة خصم صور المتابعة المقبولة (%)</label>
                <input
                    id="progress_photo_reward_percentage"
                    name="progress_photo_reward_percentage"
                    class="form-control"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    value="{{ old('progress_photo_reward_percentage', $settings['progress_photo_reward_percentage']) }}"
                    required
                >
                <div class="form-text">يُنشأ كوبون بهذه النسبة تلقائياً عند قبول طلب وافقت صاحبته على الاستفادة من الخصم.</div>
            </div>
        </div>

        <hr class="my-4">
        <div class="settings-section-label">{{ __('admin.home_consultation_content') }}</div>
        <p class="text-muted small">{{ __('admin.home_consultation_content_hint') }}</p>
        <div class="row g-4">
            <div class="col-md-6">
                <label for="home_consultation_title_ar">{{ __('admin.home_consultation_title_ar') }}</label>
                <input id="home_consultation_title_ar" name="home_consultation_title_ar" class="form-control" dir="rtl" maxlength="120" value="{{ old('home_consultation_title_ar', $settings['home_consultation_title_ar']) }}" required>
            </div>
            <div class="col-md-6">
                <label for="home_consultation_title_en">{{ __('admin.home_consultation_title_en') }}</label>
                <input id="home_consultation_title_en" name="home_consultation_title_en" class="form-control" dir="ltr" maxlength="120" value="{{ old('home_consultation_title_en', $settings['home_consultation_title_en']) }}" required>
            </div>
            <div class="col-md-6">
                <label for="home_consultation_description_ar">{{ __('admin.home_consultation_description_ar') }}</label>
                <textarea id="home_consultation_description_ar" name="home_consultation_description_ar" class="form-control" dir="rtl" rows="3" maxlength="500" required>{{ old('home_consultation_description_ar', $settings['home_consultation_description_ar']) }}</textarea>
            </div>
            <div class="col-md-6">
                <label for="home_consultation_description_en">{{ __('admin.home_consultation_description_en') }}</label>
                <textarea id="home_consultation_description_en" name="home_consultation_description_en" class="form-control" dir="ltr" rows="3" maxlength="500" required>{{ old('home_consultation_description_en', $settings['home_consultation_description_en']) }}</textarea>
            </div>
        </div>

        <hr class="my-4">
        <div class="settings-section-label">{{ __('admin.site_content') }}</div>
        <div class="row g-4">
            <div class="col-md-6">
                <label for="site_about_ar">{{ __('admin.site_about_ar') }}</label>
                <textarea id="site_about_ar" name="site_about_ar" class="form-control" rows="4">{{ old('site_about_ar', $settings['site_about_ar']) }}</textarea>
            </div>
            <div class="col-md-6">
                <label for="site_about_en">{{ __('admin.site_about_en') }}</label>
                <textarea id="site_about_en" name="site_about_en" class="form-control" rows="4">{{ old('site_about_en', $settings['site_about_en']) }}</textarea>
            </div>
            <div class="col-md-6">
                <label for="site_goal_ar">{{ __('admin.site_goal_ar') }}</label>
                <textarea id="site_goal_ar" name="site_goal_ar" class="form-control" rows="4">{{ old('site_goal_ar', $settings['site_goal_ar']) }}</textarea>
            </div>
            <div class="col-md-6">
                <label for="site_goal_en">{{ __('admin.site_goal_en') }}</label>
                <textarea id="site_goal_en" name="site_goal_en" class="form-control" rows="4">{{ old('site_goal_en', $settings['site_goal_en']) }}</textarea>
            </div>
        </div>

        <hr class="my-4">
        <div class="settings-section-label">بيانات الدكتورة والعنوان الرئيسي</div>
        <div class="row g-4 mt-1">
            <div class="col-md-6"><label>اسم الدكتورة بالعربية</label><input name="doctor_name_ar" class="form-control" value="{{ old('doctor_name_ar', $settings['doctor_name_ar']) }}" required></div>
            <div class="col-md-6"><label>Doctor name in English</label><input name="doctor_name_en" class="form-control" value="{{ old('doctor_name_en', $settings['doctor_name_en']) }}"></div>
            <div class="col-md-6"><label>نبذة الدكتورة بالعربية</label><textarea name="doctor_bio_ar" class="form-control" rows="3">{{ old('doctor_bio_ar', $settings['doctor_bio_ar']) }}</textarea></div>
            <div class="col-md-6"><label>Doctor bio in English</label><textarea name="doctor_bio_en" class="form-control" rows="3">{{ old('doctor_bio_en', $settings['doctor_bio_en']) }}</textarea></div>
            <div class="col-md-6"><label>عنوان العيادة بالعربية</label><textarea name="clinic_address_ar" class="form-control" rows="2" required>{{ old('clinic_address_ar', $settings['clinic_address_ar']) }}</textarea></div>
            <div class="col-md-6"><label>Clinic address in English</label><textarea name="clinic_address_en" class="form-control" rows="2">{{ old('clinic_address_en', $settings['clinic_address_en']) }}</textarea></div>
            <div class="col-md-6"><label>Latitude</label><input id="clinicLatitude" name="clinic_latitude" type="number" step="any" class="form-control" value="{{ old('clinic_latitude', $settings['clinic_latitude']) }}"></div>
            <div class="col-md-6"><label>Longitude</label><input id="clinicLongitude" name="clinic_longitude" type="number" step="any" class="form-control" value="{{ old('clinic_longitude', $settings['clinic_longitude']) }}"></div>
            <div class="col-12"><button id="pickClinicLocation" type="button" class="btn btn-outline-primary"><i class="fas fa-location-crosshairs me-1"></i>تحديد موقع العيادة على الخريطة</button><small class="text-muted d-block mt-2">بعد الضغط، انقري موقع العيادة على الخريطة وسيُحفظ خط العرض والطول تلقائياً.</small></div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary">{{ __('admin.save_currency_settings') }}</button>
        </div>
        </div>
    </form>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIINfQ3ynhHbQBrcZezA0u9+gJQG1MZbV6I=" crossorigin="">
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('deliveryCoverageMap');
    if (!mapElement || typeof L === 'undefined') return;

    const rows = [...document.querySelectorAll('[data-delivery-area]')];
    const clinicLatitude = document.getElementById('clinicLatitude');
    const clinicLongitude = document.getElementById('clinicLongitude');
    let selection = { type: 'area', row: rows[0] || null };
    const firstLat = Number(rows[0]?.querySelector('.area-latitude')?.value) || Number(clinicLatitude?.value) || 33.5138;
    const firstLng = Number(rows[0]?.querySelector('.area-longitude')?.value) || Number(clinicLongitude?.value) || 36.2765;
    const map = L.map(mapElement).setView([firstLat, firstLng], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    const layers = new Map();
    let clinicMarker = null;

    const renderArea = (row) => {
        const lat = Number(row.querySelector('.area-latitude').value);
        const lng = Number(row.querySelector('.area-longitude').value);
        const radius = Number(row.querySelector('.area-radius').value);
        const old = layers.get(row);
        if (old) map.removeLayer(old);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || !Number.isFinite(radius)) return;
        const circle = L.circle([lat, lng], { radius: radius * 1000, color: '#c85f7c', fillColor: '#e8a9ba', fillOpacity: .18, weight: 2 })
            .bindTooltip(row.dataset.areaName || 'منطقة توصيل').addTo(map);
        layers.set(row, circle);
    };
    rows.forEach((row) => {
        renderArea(row);
        row.querySelector('.pick-area-location')?.addEventListener('click', () => {
            selection = { type: 'area', row };
            rows.forEach(item => item.classList.remove('table-active'));
            row.classList.add('table-active');
            const layer = layers.get(row);
            if (layer) map.fitBounds(layer.getBounds(), { padding: [30, 30] });
        });
        row.querySelectorAll('.area-latitude,.area-longitude,.area-radius').forEach(input => input.addEventListener('input', () => renderArea(row)));
    });

    const renderClinic = () => {
        const lat = Number(clinicLatitude?.value);
        const lng = Number(clinicLongitude?.value);
        if (clinicMarker) map.removeLayer(clinicMarker);
        if (Number.isFinite(lat) && Number.isFinite(lng)) clinicMarker = L.marker([lat, lng]).bindTooltip('موقع العيادة').addTo(map);
    };
    renderClinic();
    document.getElementById('pickClinicLocation')?.addEventListener('click', () => {
        selection = { type: 'clinic', row: null };
        rows.forEach(item => item.classList.remove('table-active'));
        if (clinicMarker) map.setView(clinicMarker.getLatLng(), 16);
    });
    map.on('click', ({ latlng }) => {
        if (selection.type === 'clinic') {
            clinicLatitude.value = latlng.lat.toFixed(7);
            clinicLongitude.value = latlng.lng.toFixed(7);
            renderClinic();
            return;
        }
        if (!selection.row) return;
        selection.row.querySelector('.area-latitude').value = latlng.lat.toFixed(7);
        selection.row.querySelector('.area-longitude').value = latlng.lng.toFixed(7);
        renderArea(selection.row);
    });
});
</script>
@endpush
