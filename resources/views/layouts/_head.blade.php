<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#ffffff">
<meta name="description" content="O Everest divide suas metas em micro-tarefas, conta sua ofensiva diária e mostra seu progresso entre amigos.">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<title>{{ isset($title) ? "{$title} - " : '' }}{{ config('app.name', 'Everest') }}</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap" rel="stylesheet">
{{-- Só os ícones usados, em ordem alfabética. Ícone novo entra aqui; a prova de tela acusa o que faltar. --}}
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:FILL@0..1&icon_names=add,arrow_back,chat_bubble,check,check_circle,checklist,close,confirmation_number,dashboard,delete,error,event,explore,favorite,fitness_center,flag,forum,group,home,image,info,keyboard_arrow_down,link,local_fire_department,menu,more_horiz,notifications,payments,person,photo_camera,psychology,report,rocket_launch,send,trending_up,warning&display=block" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
</head>
