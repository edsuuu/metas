@props(['address'])
{{-- Endereço comprido quebra antes do @, não no meio do domínio. --}}
{!! str_replace('@', '<wbr>@', e($address)) !!}
