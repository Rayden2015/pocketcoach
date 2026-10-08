@props(['name' => 'primary_color', 'id' => 'primary_color', 'value' => '#0d9488', 'label' => 'Brand color'])

<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-stone-700">{{ $label }}</label>
    <p class="mt-0.5 text-xs text-stone-500">Pick a color for buttons and accents in this space.</p>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <input type="color" id="{{ $id }}_picker" value="{{ old($name, $value) }}" aria-label="Pick {{ strtolower($label) }}"
            class="h-11 w-14 cursor-pointer rounded-lg border border-stone-300 bg-white p-1 shadow-sm">
        <input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ old($name, $value) }}" pattern="^#[0-9A-Fa-f]{6}$"
            class="w-32 rounded-lg border border-stone-300 px-3 py-2 font-mono text-sm text-stone-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
    </div>
    @error($name)
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
<script>
(function () {
    const picker = document.getElementById(@json($id.'_picker'));
    const text = document.getElementById(@json($id));
    if (!picker || !text) return;
    picker.addEventListener('input', function () { text.value = picker.value; });
    text.addEventListener('input', function () {
        if (/^#[0-9A-Fa-f]{6}$/.test(text.value)) picker.value = text.value;
    });
})();
</script>
