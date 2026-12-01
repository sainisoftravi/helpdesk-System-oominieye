@php
    $slaPresets = [
        '15 Minutes' => '15 Minutes',
        '30 Minutes' => '30 Minutes',
        '45 Minutes' => '45 Minutes',
        '1 Hour'     => '1 Hour',
        '2 Hours'    => '2 Hours',
        '4 Hours'    => '4 Hours',
        '6 Hours'    => '6 Hours',
        '8 Hours'    => '8 Hours',
        '12 Hours'   => '12 Hours',
        '18 Hours'   => '18 Hours',
        '24 Hours'   => '24 Hours',
        '36 Hours'   => '36 Hours',
        '48 Hours'   => '48 Hours',
        '72 Hours'   => '72 Hours',
        '5 Days'     => '5 Days',
        '7 Days'     => '7 Days',
        '14 Days'    => '14 Days',
        '30 Days'    => '30 Days',
    ];
    $currentGrace = old('grace_period', $currentGrace ?? '6 Hours');
    $isCustom = !array_key_exists($currentGrace, $slaPresets);
    $customNum = 1;
    $customUnit = 'Hours';
    if ($isCustom && preg_match('/^(\d+)\s+(Minute|Minutes|Hour|Hours|Day|Days)$/i', trim($currentGrace), $m)) {
        $customNum = (int) $m[1];
        $unitLower = strtolower($m[2]);
        $customUnit = str_starts_with($unitLower, 'minute') ? 'Minutes' : (str_starts_with($unitLower, 'day') ? 'Days' : 'Hours');
    }
@endphp

<div class="mb-3 {{ $errors->has('grace_period') ? 'has-error' : '' }}">
    <label for="grace_period_select">{!! Lang::get('lang.grace_period') !!}</label>
    <input type="hidden" name="grace_period" id="grace_period_value" value="{{ $currentGrace }}">
    <select id="grace_period_select" class="form-control">
        @foreach($slaPresets as $val => $label)
            <option value="{{ $val }}" {{ (!$isCustom && $currentGrace === $val) ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
        <option value="__custom__" {{ $isCustom ? 'selected' : '' }}>Custom...</option>
    </select>

    <div id="custom_grace_wrapper" class="input-group mt-2" style="display: {{ $isCustom ? 'flex' : 'none' }};">
        <input type="number" id="custom_grace_num" class="form-control" min="1" max="9999" value="{{ $customNum }}" placeholder="Enter number">
        <select id="custom_grace_unit" class="form-control">
            <option value="Minutes" {{ $customUnit === 'Minutes' ? 'selected' : '' }}>Minutes</option>
            <option value="Hours" {{ $customUnit === 'Hours' ? 'selected' : '' }}>Hours</option>
            <option value="Days" {{ $customUnit === 'Days' ? 'selected' : '' }}>Days</option>
        </select>
    </div>
</div>

<script>
(function () {
    var selectEl = document.getElementById('grace_period_select');
    var hiddenEl = document.getElementById('grace_period_value');
    var customWrap = document.getElementById('custom_grace_wrapper');
    var numEl = document.getElementById('custom_grace_num');
    var unitEl = document.getElementById('custom_grace_unit');

    function syncGracePeriod() {
        if (selectEl.value === '__custom__') {
            customWrap.style.display = 'flex';
            var n = Math.max(1, parseInt(numEl.value || '1', 10));
            var u = unitEl.value;
            if (n === 1) {
                u = u.replace(/s$/, '');
            }
            hiddenEl.value = n + ' ' + u;
        } else {
            customWrap.style.display = 'none';
            hiddenEl.value = selectEl.value;
        }
    }

    selectEl.addEventListener('change', syncGracePeriod);
    numEl.addEventListener('input', syncGracePeriod);
    unitEl.addEventListener('change', syncGracePeriod);
    syncGracePeriod();
})();
</script>
