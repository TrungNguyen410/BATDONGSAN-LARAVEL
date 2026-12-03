@props(['name', 'size' => 20, 'class' => '', 'strokeWidth' => 1.75])
{{ \App\Support\Icon::svg($name, (int) $size, $class, (float) $strokeWidth) }}
