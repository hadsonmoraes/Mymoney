@php
    $pageMeta = config('page-meta.' . str_replace('.', '\.', '/' . trim(request()->path(), '/')));
    $metaTitle = $pageMeta['title'] ?? ($title ?? 'Dashboard') . ' | MyMoney';
    $metaDescription = $pageMeta['description'] ?? 'MyMoney — organize suas finanças pessoais com clareza: lançamentos, categorias, recorrências e lembretes de vencimento.';
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
