<?php
    // Peta project → bidang teknis untuk mengisi otomatis dropdown Bidang
    // Teknis saat project dipilih pada form Work (Survey/Instalasi/Harga).
    $projectTechnicalFields = collect($projects ?? [])
        ->mapWithKeys(fn ($project) => [
            (string) $project->id => $project->technical_field_id ? (string) $project->technical_field_id : '',
        ])
        ->all();
?>
<script>
    window.__projectTechnicalFields = @json($projectTechnicalFields);

    document.addEventListener('change', function (event) {
        var source = event.target && event.target.closest
            ? event.target.closest('[data-project-field-source]')
            : null;
        if (! source) return;

        var target = document.querySelector('[data-project-field-target]');
        if (! target) return;

        var value = window.__projectTechnicalFields[source.value] || '';
        var node = target.querySelector('[data-glide-mount]');
        var hidden = target.querySelector('input[type="hidden"]');

        if (hidden) hidden.value = value;

        if (node && window.__glideRemount) {
            var options = [];
            try { options = JSON.parse(node.dataset.options || '[]'); } catch (error) {}
            window.__glideRemount(node, options, value);
        }
    });
</script>
