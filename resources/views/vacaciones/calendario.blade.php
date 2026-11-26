<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Calendario de Vacaciones | Mantenimiento</title>
    <style>
        :root {
            color-scheme: light;

            --bg: #f8fafc;
            --surface: #ffffff;
            --surface-subtle: #f8fafc;
            --border: #e2e8f0;
            --border-strong: #94a3b8;
            --text: #0f172a;
            --text-muted: #475569;

            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-soft: #eff6ff;
            --primary-text: #1e40af;

            /* Amarillo (solicitada), Verde (aprobada), Rojo (rechazada) */
            --pending-bg: #fef9c3;
            --pending-border: #ca8a04;
            --pending-dot: #eab308;
            --pending-text: #713f12;

            --approved-bg: #dcfce7;
            --approved-border: #16a34a;
            --approved-dot: #22c55e;
            --approved-text: #14532d;

            --rejected-bg: #fee2e2;
            --rejected-border: #dc2626;
            --rejected-dot: #ef4444;
            --rejected-text: #7f1d1d;

            --focus-ring: #2563eb;
            --radius: 12px;
        }

        [hidden] {
            display: none !important;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            line-height: 1.5;
        }

        :where(a:any-link, button, input, select, textarea, summary):focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            inline-size: 1px !important;
            block-size: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        .skip-link {
            position: fixed;
            inset-block-start: 0.75rem;
            inset-inline-start: 0.75rem;
            z-index: 100;
            background: var(--primary);
            color: #ffffff;
            padding: 0.55rem 0.9rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
        }

        .page-shell {
            max-inline-size: 1240px;
            margin-inline: auto;
            padding: clamp(0.75rem, 2vw, 1.5rem);
        }

        /* Header blanco simple */
        .top-header {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem 1.25rem;
            margin-block-end: 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: safe center;
            justify-content: space-between;
            gap: 0.85rem;
        }

        .header-brand h1 {
            margin: 0;
            font-size: clamp(1.2rem, 1rem + 0.8vw, 1.5rem);
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text);
        }

        .header-brand p {
            margin: 0.15rem 0 0;
            color: var(--text-muted);
            font-size: 0.88rem;
        }

        .header-nav {
            display: flex;
            flex-wrap: wrap;
            flex-wrap: balance;
            gap: 0.5rem;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            min-block-size: 44px;
            padding: 0.5rem 0.95rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            font: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn:hover:not(:disabled) {
            background: var(--surface-subtle);
            border-color: var(--border-strong);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .btn-approve {
            background: #15803d;
            border-color: #166534;
            color: #ffffff;
        }

        .btn-approve:hover:not(:disabled) {
            background: #166534;
        }

        .btn-reject {
            background: #dc2626;
            border-color: #b91c1c;
            color: #ffffff;
        }

        .btn-reject:hover:not(:disabled) {
            background: #b91c1c;
        }

        .btn-reject-outline {
            background: var(--surface);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        .btn-reject-outline:hover:not(:disabled) {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
        }

        .retirar-box {
            margin-block-start: 1rem;
            padding: 0.75rem 0.9rem;
            border: 1px dashed var(--rejected-border);
            border-radius: 10px;
            background: var(--surface-subtle);
        }

        .retirar-box summary {
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--rejected-text);
            user-select: none;
        }

        .retirar-box[open] summary {
            margin-block-end: 0.75rem;
        }

        .btn-sm {
            min-block-size: 38px;
            padding: 0.35rem 0.75rem;
            font-size: 0.84rem;
        }

        .banner {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            padding: 0.8rem 1rem;
            border-radius: 10px;
            border: 1px solid;
            margin-block-end: 1rem;
            font-size: 0.9rem;
        }

        .banner-success {
            background: var(--approved-bg);
            border-color: var(--approved-border);
            color: var(--approved-text);
        }

        .banner-error {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        .banner-warning {
            background: var(--pending-bg);
            border-color: var(--pending-border);
            color: var(--pending-text);
        }

        /* Tarjeta blanca principal */
        .calendar-panel {
            container: calendar / inline-size;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: clamp(0.85rem, 2vw, 1.25rem);
            margin-block-end: 1rem;
        }

        .cal-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: safe center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-block-end: 0.85rem;
        }

        .month-nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }

        .month-title {
            margin: 0;
            font-size: clamp(1.1rem, 1rem + 0.5vw, 1.3rem);
            font-weight: 700;
            min-inline-size: 11ch;
            text-align: center;
        }

        .legend-inline {
            display: flex;
            flex-wrap: wrap;
            flex-wrap: balance;
            align-items: center;
            gap: 0.55rem 0.9rem;
            font-size: 0.84rem;
            color: var(--text-muted);
        }

        .legend-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.6rem;
            border-radius: 999px;
            border: 1px solid;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .legend-chip--pending {
            background: var(--pending-bg);
            border-color: var(--pending-border);
            color: var(--pending-text);
        }

        .legend-chip--approved {
            background: var(--approved-bg);
            border-color: var(--approved-border);
            color: var(--approved-text);
        }

        .legend-chip--rejected {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        .filters-details {
            margin-block-end: 0.9rem;
        }

        .filters-details summary {
            cursor: pointer;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--text-muted);
            padding: 0.35rem 0;
            user-select: none;
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 0.65rem;
            padding: 0.75rem;
            margin-block-start: 0.4rem;
            background: var(--surface-subtle);
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            flex: 1 1 150px;
        }

        .filter-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .control {
            font: inherit;
            font-size: max(1rem, 1em);
            min-block-size: 44px;
            padding: 0.45rem 0.7rem;
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            inline-size: 100%;
        }

        /* Calendario blanco limpio y responsivo */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            border-top: 1px solid var(--border);
            border-left: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
        }

        .calendar-weekday {
            background: var(--surface-subtle);
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 700;
            text-align: center;
            padding: 0.55rem 0.25rem;
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .calendar-cell {
            background: var(--surface);
            min-block-size: 112px;
            padding: 0.45rem;
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            min-inline-size: 0;
        }

        .calendar-cell--outside {
            background: var(--surface-subtle);
            color: var(--text-muted);
        }

        .calendar-cell--outside .day-number {
            opacity: 0.55;
        }

        .calendar-cell--selected {
            background: var(--primary-soft);
            box-shadow: inset 0 0 0 2px var(--primary);
        }

        .day-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.25rem;
        }

        .day-select-btn {
            background: transparent;
            border: none;
            padding: 0;
            font: inherit;
            color: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .day-number {
            font-size: 0.86rem;
            font-weight: 700;
            min-inline-size: 26px;
            min-block-size: 26px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .calendar-cell--today .day-number {
            background: var(--primary);
            color: #ffffff;
        }

        .day-add-btn {
            background: transparent;
            color: var(--text-muted);
            border: 1px solid transparent;
            border-radius: 6px;
            min-inline-size: 26px;
            min-block-size: 26px;
            font-size: 0.95rem;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .day-add-btn:hover {
            background: var(--primary-soft);
            color: var(--primary-text);
            border-color: var(--primary);
        }

        .day-events {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .vac-pill {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            inline-size: 100%;
            text-align: start;
            padding: 0.25rem 0.4rem;
            border-radius: 6px;
            border: 1px solid;
            font: inherit;
            font-size: 0.76rem;
            font-weight: 600;
            line-height: 1.25;
            cursor: pointer;
            overflow: hidden;
        }

        .vac-pill--pendiente {
            background: var(--pending-bg);
            border-color: var(--pending-border);
            color: var(--pending-text);
        }

        .vac-pill--autorizada {
            background: var(--approved-bg);
            border-color: var(--approved-border);
            color: var(--approved-text);
        }

        .vac-pill--rechazada {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        .vac-pill-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-dots {
            display: none;
            flex-wrap: wrap;
            gap: 3px;
            margin-block-start: auto;
        }

        .mobile-dot {
            inline-size: 100%;
            block-size: 6px;
            border-radius: 999px;
            border: 1px solid;
        }

        .mobile-dot--pendiente {
            background: var(--pending-dot);
            border-color: var(--pending-border);
        }

        .mobile-dot--autorizada {
            background: var(--approved-dot);
            border-color: var(--approved-border);
        }

        .mobile-dot--rechazada {
            background: var(--rejected-dot);
            border-color: var(--rejected-border);
        }

        .mobile-day-agenda {
            display: none;
            margin-block-start: 0.9rem;
            padding-block-start: 0.9rem;
            border-block-start: 1px solid var(--border);
        }

        .agenda-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-block-end: 0.65rem;
        }

        .agenda-header h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
        }

        .agenda-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .agenda-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            inline-size: 100%;
            text-align: start;
            padding: 0.7rem 0.85rem;
            border-radius: 10px;
            border: 1px solid;
            background: var(--surface);
            font: inherit;
            cursor: pointer;
        }

        .agenda-card--pendiente {
            background: var(--pending-bg);
            border-color: var(--pending-border);
            color: var(--pending-text);
        }

        .agenda-card--autorizada {
            background: var(--approved-bg);
            border-color: var(--approved-border);
            color: var(--approved-text);
        }

        .agenda-card--rechazada {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        /* Adaptación limpia para teléfonos sin scroll horizontal */
        @container calendar (inline-size < 700px) {
            .calendar-cell {
                min-block-size: 54px;
                padding: 0.25rem;
                cursor: pointer;
            }
            .day-add-btn,
            .day-events {
                display: none;
            }
            .mobile-dots {
                display: flex;
            }
            .mobile-day-agenda {
                display: block;
            }
            .month-title {
                min-inline-size: auto;
                font-size: 1.05rem;
            }
        }

        /* Lista simple de solicitudes del mes */
        .list-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: clamp(0.85rem, 2vw, 1.25rem);
        }

        .list-panel summary {
            cursor: pointer;
            font-weight: 700;
            font-size: 1rem;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .list-panel summary::-webkit-details-marker {
            display: none;
        }

        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 0.65rem;
            margin-block-start: 0.85rem;
        }

        .request-item {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            padding: 0.8rem 0.9rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface);
            text-align: start;
            font: inherit;
            cursor: pointer;
        }

        .request-item:hover {
            background: var(--surface-subtle);
            border-color: var(--border-strong);
        }

        .request-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            border: 1px solid;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-badge--pendiente {
            background: var(--pending-bg);
            border-color: var(--pending-border);
            color: var(--pending-text);
        }

        .status-badge--autorizada {
            background: var(--approved-bg);
            border-color: var(--approved-border);
            color: var(--approved-text);
        }

        .status-badge--rechazada {
            background: var(--rejected-bg);
            border-color: var(--rejected-border);
            color: var(--rejected-text);
        }

        /* Modales nativos <dialog> blancos y simples */
        dialog:modal {
            overscroll-behavior: contain;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--surface);
            color: var(--text);
            padding: 0;
            inline-size: min(480px, calc(100% - 1.25rem));
            max-block-size: 92dvb;
            overflow-y: auto;
            box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.22);
            margin: auto;
        }

        dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background-color: rgba(15, 23, 42, 0.42);
            backdrop-filter: blur(2px);
        }

        .dialog-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.95rem 1.15rem;
            border-block-end: 1px solid var(--border);
            background: var(--surface);
        }

        .dialog-header h2 {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 700;
        }

        .dialog-close {
            min-inline-size: 40px;
            min-block-size: 40px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            font-size: 1.2rem;
            line-height: 1;
            cursor: pointer;
        }

        .dialog-body {
            padding: 1.1rem 1.15rem;
        }

        .field {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 0.25rem;
            margin-block-end: 1rem;
        }

        .field label {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .hint {
            color: var(--text-muted);
            font-size: 0.82rem;
        }

        .field input,
        .field select {
            font: inherit;
            font-size: max(1rem, 1em);
            min-block-size: 48px;
            padding: 0.6rem 0.75rem;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            background: var(--surface);
            color: var(--text);
        }

        .password-wrap {
            display: flex;
            gap: 0.45rem;
            align-items: stretch;
        }

        .password-wrap input {
            flex: 1 1 auto;
            min-inline-size: 0;
        }

        .error-msg {
            display: none;
            color: var(--rejected-text);
            font-size: 0.84rem;
            font-weight: 600;
            margin-block-start: 0.15rem;
        }

        :is(input:user-invalid, select:user-invalid, .user-invalid-fallback) {
            border-color: var(--rejected-border);
            background-color: var(--rejected-bg);
        }

        :is(input:user-invalid, select:user-invalid, .user-invalid-fallback) + .error-msg,
        .password-wrap:has(:is(input:user-invalid, .user-invalid-fallback)) + .error-msg {
            display: block;
        }

        input:user-valid {
            border-color: var(--approved-border);
        }

        .field-row-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 0.75rem;
        }

        .dialog-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.5rem;
            padding-block-start: 0.75rem;
            border-block-start: 1px solid var(--border);
        }

        .detail-dl {
            display: grid;
            grid-template-columns: minmax(115px, auto) 1fr;
            gap: 0.4rem 0.85rem;
            margin: 0 0 1rem;
            padding: 0.8rem 0.9rem;
            border-radius: 10px;
            background: var(--surface-subtle);
            border: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .detail-dl dt {
            font-weight: 600;
            color: var(--text-muted);
        }

        .detail-dl dd {
            margin: 0;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .employee-preview {
            font-size: 0.84rem;
            font-weight: 600;
            padding: 0.35rem 0.6rem;
            border-radius: 6px;
            background: var(--primary-soft);
            color: var(--primary-text);
            border: 1px solid var(--primary);
        }

        .employee-preview--error {
            background: var(--rejected-bg);
            color: var(--rejected-text);
            border-color: var(--rejected-border);
        }

        @media (max-width: 540px) {
            .header-nav {
                inline-size: 100%;
            }
            .header-nav .btn-primary {
                flex: 1 1 auto;
            }
            .dialog-actions .btn {
                flex: 1 1 auto;
            }
        }

        @media (forced-colors: active) {
            .top-header,
            .calendar-panel,
            .list-panel,
            .calendar-cell,
            .vac-pill,
            .status-badge,
            .btn,
            dialog:modal {
                border: 2px solid CanvasText;
                background: Canvas;
                color: CanvasText;
            }
            .btn-primary,
            .btn-approve,
            .btn-reject {
                background: Highlight;
                color: HighlightText;
            }
        }
    </style>
</head>
<body>
<a href="#calendar-month-heading" class="skip-link visually-hidden">Saltar al calendario</a>

<div class="page-shell">
    <header class="top-header">
        <div class="header-brand">
            <h1>Calendario de Vacaciones</h1>
            <p>Solicitudes por número de empleado</p>
        </div>

        <nav class="header-nav" aria-label="Navegación principal">
            <a href="{{ route('graficas.index') }}" class="btn">Inicio</a>
            <button type="button" class="btn btn-primary" id="btn-nueva-solicitud" command="show-modal" commandfor="solicitud-dialog">
                + Solicitar vacaciones
            </button>
        </nav>
    </header>

    <main id="contenido-principal">
        @if(!$isPasswordConfigured)
            <div class="banner banner-warning" role="alert">
                <strong>Configuración pendiente:</strong>
                <span>Define <code>VACACIONES_AUTH_PASSWORD</code> en tu <code>.env</code> para habilitar la autorización o rechazo.</span>
            </div>
        @endif

        @if(session('success'))
            <div class="banner banner-success" role="status">
                <strong>Listo:</strong> <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="banner banner-error" role="alert">
                <strong>Error:</strong>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
        @endif

        <section class="calendar-panel" aria-labelledby="calendar-month-heading">
            <div class="cal-toolbar">
                <div class="month-nav">
                    <a class="btn btn-sm" href="{{ route('vacaciones.calendario', array_filter(['month' => $prevMonth, 'employee_number' => $filters['employee_number'], 'estado' => $filters['estado']])) }}" aria-label="Mes anterior">
                        &lsaquo;
                    </a>
                    <h2 id="calendar-month-heading" class="month-title" tabindex="-1">{{ $monthLabel }}</h2>
                    <a class="btn btn-sm" href="{{ route('vacaciones.calendario', array_filter(['month' => $nextMonth, 'employee_number' => $filters['employee_number'], 'estado' => $filters['estado']])) }}" aria-label="Mes siguiente">
                        &rsaquo;
                    </a>
                    <a class="btn btn-sm" href="{{ route('vacaciones.calendario', array_filter(['month' => $currentMonth, 'employee_number' => $filters['employee_number'], 'estado' => $filters['estado']])) }}">
                        Hoy
                    </a>
                </div>

                <div class="legend-inline" aria-label="Código de colores">
                    <span class="legend-chip legend-chip--pending">⏳ Solicitada ({{ $resumen['pendientes'] }})</span>
                    <span class="legend-chip legend-chip--approved">✔ Aprobada ({{ $resumen['autorizadas'] }})</span>
                    <span class="legend-chip legend-chip--rejected">✖ Rechazada ({{ $resumen['rechazadas'] }})</span>
                </div>
            </div>

            <details class="filters-details" @if($filters['employee_number'] || $filters['estado']) open @endif>
                <summary>Filtros de búsqueda</summary>
                <search>
                    <form method="GET" action="{{ route('vacaciones.calendario') }}" class="filter-form" aria-label="Filtrar calendario">
                        <div class="filter-field">
                            <label for="filter-month">Mes</label>
                            <input type="month" id="filter-month" name="month" class="control" value="{{ $monthParam }}">
                        </div>

                        <div class="filter-field">
                            <label for="filter-employee">No. Empleado</label>
                            <input
                                type="text"
                                inputmode="numeric"
                                pattern="\d*"
                                id="filter-employee"
                                name="employee_number"
                                class="control"
                                list="empleados-datalist"
                                value="{{ $filters['employee_number'] }}"
                                placeholder="Todos"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                            >
                        </div>

                        <div class="filter-field">
                            <label for="filter-estado">Estado</label>
                            <select id="filter-estado" name="estado" class="control">
                                <option value="">Todos</option>
                                <option value="pendiente" @selected($filters['estado'] === 'pendiente')>Solicitada (Amarillo)</option>
                                <option value="autorizada" @selected($filters['estado'] === 'autorizada')>Aprobada (Verde)</option>
                                <option value="rechazada" @selected($filters['estado'] === 'rechazada')>Rechazada (Rojo)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">Aplicar</button>
                        @if($filters['employee_number'] || $filters['estado'] || $monthParam !== $currentMonth)
                            <a href="{{ route('vacaciones.calendario') }}" class="btn">Limpiar</a>
                        @endif
                    </form>
                </search>
            </details>

            <div class="calendar-grid" role="region" aria-label="Cuadrícula mensual de vacaciones">
                <div class="calendar-weekday">Lun</div>
                <div class="calendar-weekday">Mar</div>
                <div class="calendar-weekday">Mié</div>
                <div class="calendar-weekday">Jue</div>
                <div class="calendar-weekday">Vie</div>
                <div class="calendar-weekday">Sáb</div>
                <div class="calendar-weekday">Dom</div>

                @foreach($days as $day)
                    <div
                        class="calendar-cell {{ !$day['inMonth'] ? 'calendar-cell--outside' : '' }} {{ $day['isToday'] ? 'calendar-cell--today' : '' }}"
                        data-calendar-day="{{ $day['date'] }}"
                    >
                        <div class="day-head">
                            <button
                                type="button"
                                class="day-select-btn"
                                data-select-day="{{ $day['date'] }}"
                                aria-label="Seleccionar día {{ $day['date'] }}"
                            >
                                <span class="day-number">{{ $day['day'] }}</span>
                            </button>
                            <button
                                type="button"
                                class="day-add-btn"
                                data-open-request="{{ $day['date'] }}"
                                aria-label="Solicitar vacaciones el {{ $day['date'] }}"
                            >+</button>
                        </div>

                        <div class="day-events">
                            @foreach($day['vacaciones'] as $vac)
                                @php
                                    $estadoIcon = match ($vac->estado) {
                                        'autorizada' => '✔',
                                        'rechazada' => '✖',
                                        default => '⏳',
                                    };
                                    $estadoTexto = match ($vac->estado) {
                                        'autorizada' => 'Aprobada',
                                        'rechazada' => 'Rechazada',
                                        default => 'Solicitada',
                                    };
                                    $empName = $vac->user?->name ?? 'Empleado';
                                @endphp
                                <button
                                    type="button"
                                    class="vac-pill vac-pill--{{ $vac->estado }}"
                                    data-open-decision="{{ $vac->id }}"
                                    aria-label="{{ $empName }}, empleado {{ $vac->employee_number }}, {{ $estadoTexto }}"
                                >
                                    <span aria-hidden="true">{{ $estadoIcon }}</span>
                                    <span class="vac-pill-label">#{{ $vac->employee_number }} {{ $empName }}</span>
                                </button>
                            @endforeach
                        </div>

                        @if($day['vacaciones']->isNotEmpty())
                            <div class="mobile-dots" aria-hidden="true">
                                @foreach($day['vacaciones']->take(4) as $vac)
                                    <span class="mobile-dot mobile-dot--{{ $vac->estado }}"></span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Agenda del día seleccionado (visible en teléfono) -->
            <div class="mobile-day-agenda" id="mobile-day-agenda">
                <div class="agenda-header">
                    <h3 id="mobile-day-title">Solicitudes del día</h3>
                    <button type="button" class="btn btn-primary btn-sm" id="mobile-add-day-btn" data-open-request="{{ $todayStr }}">
                        + Solicitar este día
                    </button>
                </div>
                <div class="agenda-list" id="mobile-day-list"></div>
            </div>
        </section>

        <!-- Lista compacta de solicitudes del mes -->
        <details class="list-panel" @if($vacacionesMes->isNotEmpty()) open @endif>
            <summary>
                <span>Solicitudes de {{ $monthLabel }} ({{ $vacacionesMes->count() }})</span>
                <span class="hint">Toca una para autorizar o rechazar</span>
            </summary>

            @if($vacacionesMes->isEmpty())
                <p class="hint" style="margin: 0.75rem 0 0;">No hay solicitudes registradas en este mes.</p>
            @else
                <div class="requests-grid">
                    @foreach($vacacionesMes as $vac)
                        @php
                            $estadoIcon = match ($vac->estado) {
                                'autorizada' => '✔',
                                'rechazada' => '✖',
                                default => '⏳',
                            };
                            $estadoTexto = match ($vac->estado) {
                                'autorizada' => 'Aprobada',
                                'rechazada' => 'Rechazada',
                                default => 'Pendiente',
                            };
                        @endphp
                        <button type="button" class="request-item" data-open-decision="{{ $vac->id }}">
                            <div class="request-item-top">
                                <strong>#{{ $vac->employee_number }} {{ $vac->user?->name ?? 'Sin nombre' }}</strong>
                                <span class="status-badge status-badge--{{ $vac->estado }}">
                                    <span aria-hidden="true">{{ $estadoIcon }}</span>
                                    {{ $estadoTexto }}
                                </span>
                            </div>
                            <span class="hint">
                                {{ $vac->fecha_inicio?->toDateString() }} al {{ $vac->fecha_fin?->toDateString() }}
                            </span>
                            @if($vac->motivo)
                                <span class="hint">{{ $vac->motivo }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </details>
    </main>
</div>

<datalist id="empleados-datalist">
    @foreach($empleados as $emp)
        <option value="{{ $emp->employee_number }}">{{ $emp->name }} ({{ $emp->role }})</option>
    @endforeach
</datalist>

<!-- Dialog: Nueva solicitud de vacaciones -->
<dialog id="solicitud-dialog" closedby="any" aria-labelledby="solicitud-dialog-title">
    <div class="dialog-header">
        <h2 id="solicitud-dialog-title">Solicitar Vacaciones</h2>
        <button type="button" class="dialog-close" command="close" commandfor="solicitud-dialog" aria-label="Cerrar ventana">&times;</button>
    </div>

    <div class="dialog-body">
        <div id="solicitud-server-error" class="banner banner-error" role="alert" hidden></div>

        <form id="solicitud-form" method="POST" action="{{ route('vacaciones.store') }}">
            @csrf

            <div class="field">
                <label for="sol-employee-number">Número de empleado <span aria-hidden="true">*</span></label>
                <span id="sol-emp-hint" class="hint">Usa el número de empleado (no un ID interno).</span>
                <input
                    type="text"
                    id="sol-employee-number"
                    name="employee_number"
                    list="empleados-datalist"
                    inputmode="numeric"
                    pattern="\d+"
                    required
                    autofocus
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    aria-describedby="sol-emp-hint"
                    data-error="sol-emp-error"
                    value="{{ old('employee_number') }}"
                >
                <div id="sol-emp-error" class="error-msg">
                    <span role="img" aria-label="Error">❌</span> Ingresa un número de empleado válido (solo dígitos).
                </div>
                <div id="sol-emp-preview" class="employee-preview" hidden></div>
            </div>

            <div class="field-row-2">
                <div class="field">
                    <label for="sol-fecha-inicio">Fecha de inicio <span aria-hidden="true">*</span></label>
                    <input
                        type="date"
                        id="sol-fecha-inicio"
                        name="fecha_inicio"
                        required
                        data-error="sol-inicio-error"
                        value="{{ old('fecha_inicio', $todayStr) }}"
                    >
                    <div id="sol-inicio-error" class="error-msg">
                        <span role="img" aria-label="Error">❌</span> Selecciona una fecha de inicio válida.
                    </div>
                </div>

                <div class="field">
                    <label for="sol-fecha-fin">Fecha de fin <span aria-hidden="true">*</span></label>
                    <input
                        type="date"
                        id="sol-fecha-fin"
                        name="fecha_fin"
                        required
                        data-error="sol-fin-error"
                        value="{{ old('fecha_fin', $todayStr) }}"
                    >
                    <div id="sol-fin-error" class="error-msg">
                        <span role="img" aria-label="Error">❌</span> La fecha de fin debe ser igual o posterior a la de inicio.
                    </div>
                </div>
            </div>

            <div class="field">
                <label for="sol-motivo">Motivo / Comentario (opcional)</label>
                <input
                    type="text"
                    id="sol-motivo"
                    name="motivo"
                    maxlength="255"
                    enterkeyhint="done"
                    value="{{ old('motivo') }}"
                >
            </div>

            <div class="dialog-actions">
                <button type="button" class="btn" command="close" commandfor="solicitud-dialog">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="solicitud-submit-btn">Enviar solicitud</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Dialog: Ver detalle / Autorizar / Rechazar vacaciones -->
<dialog id="decision-dialog" closedby="any" aria-labelledby="decision-dialog-title">
    <div class="dialog-header">
        <h2 id="decision-dialog-title">Detalle de Vacaciones</h2>
        <button type="button" class="dialog-close" command="close" commandfor="decision-dialog" aria-label="Cerrar ventana">&times;</button>
    </div>

    <div class="dialog-body">
        <div id="decision-server-error" class="banner banner-error" role="alert" hidden></div>

        <dl class="detail-dl">
            <dt>No. Empleado</dt>
            <dd id="det-emp-num">—</dd>

            <dt>Empleado</dt>
            <dd id="det-emp-name">—</dd>

            <dt>Periodo</dt>
            <dd id="det-periodo">—</dd>

            <dt>Días</dt>
            <dd id="det-dias">—</dd>

            <dt>Motivo</dt>
            <dd id="det-motivo">—</dd>

            <dt>Estado</dt>
            <dd id="det-estado">—</dd>

            <dt>Procesado por</dt>
            <dd id="det-autorizador">—</dd>
        </dl>

        <form id="decision-form" method="POST" action="{{ route('vacaciones.autorizar') }}">
            @csrf
            <input type="hidden" id="dec-id" name="id" value="">

            <div id="decision-controls" hidden>
                <p class="hint" id="decision-role-hint" style="margin-top: 0;">
                    Cualquier persona (incluido el mismo empleado) puede autorizar o rechazar si ingresa su número de empleado y la contraseña.
                </p>

                <div class="field">
                    <label for="dec-autorizador">Número de empleado quien autoriza / rechaza <span aria-hidden="true">*</span></label>
                    <span id="dec-aut-hint" class="hint">Ingresa un número de empleado registrado (no un ID interno).</span>
                    <input
                        type="text"
                        id="dec-autorizador"
                        name="autorizador_employee_number"
                        inputmode="numeric"
                        pattern="\d+"
                        required
                        list="empleados-datalist"
                        aria-describedby="dec-aut-hint"
                        data-error="dec-aut-error"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                    >
                    <div id="dec-aut-error" class="error-msg">
                        <span role="img" aria-label="Error">❌</span> Ingresa un número de empleado válido (solo dígitos).
                    </div>
                    <div id="dec-emp-preview" class="employee-preview" hidden></div>
                </div>

                <div class="field">
                    <label for="dec-password">Contraseña de autorización <span aria-hidden="true">*</span></label>
                    <span id="dec-pass-hint" class="hint">Validada en el servidor con la configuración de entorno.</span>
                    <div class="password-wrap">
                        <input
                            type="password"
                            id="dec-password"
                            name="password"
                            required
                            autocomplete="current-password"
                            aria-describedby="dec-pass-hint"
                            data-error="dec-pass-error"
                        >
                        <button
                            type="button"
                            id="toggle-dec-password"
                            class="btn"
                            aria-pressed="false"
                            aria-label="Mostrar contraseña"
                            aria-describedby="toggle-pass-warning"
                        >
                            Mostrar
                        </button>
                    </div>
                    <span id="toggle-pass-warning" class="visually-hidden">Advertencia: esto mostrará la contraseña en pantalla.</span>
                    <div id="dec-pass-error" class="error-msg">
                        <span role="img" aria-label="Error">❌</span> Ingresa la contraseña de autorización.
                    </div>
                </div>
            </div>

            <div class="dialog-actions">
                <button type="button" class="btn" command="close" commandfor="decision-dialog" autofocus>Cerrar</button>
                <button
                    type="submit"
                    class="btn btn-reject"
                    id="btn-rechazar"
                    formaction="{{ route('vacaciones.rechazar') }}"
                    data-action-url="{{ route('vacaciones.rechazar') }}"
                    hidden
                >
                    ✖ Rechazar
                </button>
                <button
                    type="submit"
                    class="btn btn-approve"
                    id="btn-autorizar"
                    formaction="{{ route('vacaciones.autorizar') }}"
                    data-action-url="{{ route('vacaciones.autorizar') }}"
                    hidden
                >
                    ✔ Autorizar
                </button>
            </div>
        </form>

        <details id="retirar-details" class="retirar-box" hidden>
            <summary>¿Te arrepentiste? Retirar petición pendiente</summary>

            <div id="retirar-server-error" class="banner banner-error" role="alert" hidden></div>

            <form id="retirar-form" method="POST" action="{{ route('vacaciones.retirar') }}">
                @csrf
                <input type="hidden" id="ret-id" name="id" value="">

                <div class="field">
                    <label for="ret-employee-number">Tu número de empleado <span aria-hidden="true">*</span></label>
                    <span id="ret-emp-hint" class="hint">Solo el solicitante puede borrar su petición mientras siga pendiente (sin contraseña).</span>
                    <input
                        type="text"
                        id="ret-employee-number"
                        name="employee_number"
                        inputmode="numeric"
                        pattern="\d+"
                        required
                        list="empleados-datalist"
                        aria-describedby="ret-emp-hint"
                        data-error="ret-emp-error"
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="done"
                    >
                    <div id="ret-emp-error" class="error-msg">
                        <span role="img" aria-label="Error">❌</span> Ingresa un número de empleado válido (solo dígitos).
                    </div>
                    <div id="ret-emp-preview" class="employee-preview" hidden></div>
                </div>

                <button type="submit" class="btn btn-reject-outline" id="btn-retirar">
                    Retirar petición
                </button>
            </form>
        </details>
    </div>
</dialog>

@php
    $empleadosMap = $empleados->mapWithKeys(fn ($u) => [
        (string) $u->employee_number => [
            'employee_number' => $u->employee_number,
            'name' => $u->name,
            'role' => $u->role,
            'turno' => $u->turno,
        ],
    ]);

    $vacacionesMap = $vacacionesMes->keyBy('id')->union(
        collect($days)->flatMap(fn ($d) => $d['vacaciones'])->keyBy('id')
    )->map(fn ($v) => [
        'id' => $v->id,
        'employee_number' => $v->employee_number,
        'empleado_nombre' => $v->user?->name ?? 'Empleado',
        'fecha_inicio' => $v->fecha_inicio?->toDateString(),
        'fecha_fin' => $v->fecha_fin?->toDateString(),
        'motivo' => $v->motivo,
        'estado' => $v->estado,
        'autorizadas_por' => $v->autorizadas_por,
    ]);

    $daysEventsMap = collect($days)->mapWithKeys(fn ($d) => [
        $d['date'] => $d['vacaciones']->pluck('id')->values(),
    ]);
@endphp

<script>
(() => {
    const EMPLEADOS = @json($empleadosMap);
    const VACACIONES = @json($vacacionesMap);
    const DAYS_EVENTS = @json($daysEventsMap);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Carga condicional de polyfill para Temporal en navegadores sin soporte nativo
    let temporalReady = typeof Temporal !== 'undefined';
    const ensureTemporal = async () => {
        if (typeof Temporal !== 'undefined') {
            temporalReady = true;
            return true;
        }
        try {
            const mod = await import('https://esm.sh/temporal-polyfill');
            globalThis.Temporal = mod.Temporal;
            temporalReady = true;
            return true;
        } catch {
            temporalReady = false;
            return false;
        }
    };
    ensureTemporal();

    // Cálculos de fechas de calendario sin deriva de zona horaria (PlainDate)
    const parsePlainParts = (isoDate) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(isoDate || ''));
        if (!match) return null;
        return { year: Number(match[1]), month: Number(match[2]), day: Number(match[3]) };
    };

    const comparePlainDates = (a, b) => {
        if (temporalReady && typeof Temporal !== 'undefined') {
            return Temporal.PlainDate.compare(Temporal.PlainDate.from(a), Temporal.PlainDate.from(b));
        }
        return String(a).localeCompare(String(b));
    };

    const countInclusiveDays = (startIso, endIso) => {
        if (temporalReady && typeof Temporal !== 'undefined') {
            const start = Temporal.PlainDate.from(startIso);
            const end = Temporal.PlainDate.from(endIso);
            return start.until(end, { largestUnit: 'days' }).days + 1;
        }
        const p1 = parsePlainParts(startIso);
        const p2 = parsePlainParts(endIso);
        if (!p1 || !p2) return 1;
        const utc1 = Date.UTC(p1.year, p1.month - 1, p1.day);
        const utc2 = Date.UTC(p2.year, p2.month - 1, p2.day);
        return Math.round((utc2 - utc1) / 86400000) + 1;
    };

    const formatSpanishPlainDate = (isoDate) => {
        if (temporalReady && typeof Temporal !== 'undefined') {
            return Temporal.PlainDate.from(isoDate).toLocaleString('es-MX', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            });
        }
        const parts = parsePlainParts(isoDate);
        if (!parts) return isoDate;
        const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        return `${String(parts.day).padStart(2, '0')} ${meses[parts.month - 1] || ''} ${parts.year}`;
    };

    // Fallback de command/commandfor y light-dismiss (closedby="any")
    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('button[command][commandfor]');
            if (!trigger) return;
            const dialog = document.getElementById(trigger.getAttribute('commandfor'));
            if (!dialog || typeof dialog.showModal !== 'function') return;
            const cmd = trigger.getAttribute('command');
            if (cmd === 'show-modal' && !dialog.open) dialog.showModal();
            else if (cmd === 'close' && dialog.open) dialog.close();
        });
    }

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) dialog.close();
            });
        }
    }

    // Limpiar returnValue y estados transitorios al cerrar
    for (const dialog of document.querySelectorAll('dialog')) {
        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
            const serverErr = dialog.querySelector('[id$="-server-error"]');
            if (serverErr) {
                serverErr.hidden = true;
                serverErr.textContent = '';
            }
            dialog.querySelectorAll('button[type="submit"]').forEach((btn) => {
                btn.disabled = false;
            });
        });
    }

    // Sincronización ARIA y fallback de :user-invalid después de interacción
    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');
    const linkError = (el, shown) => {
        const errorId = el.dataset.error;
        if (!errorId) return;
        const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errorId);
        if (shown) ids.push(errorId);
        if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
        else el.removeAttribute('aria-describedby');
    };

    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.classList.add('visually-hidden');
    document.body.append(announcer);
    let announceTimer;
    let announcedField;

    const spokenText = (node) => {
        const copy = node.cloneNode(true);
        copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
        copy.querySelectorAll('[role="img"][aria-label]').forEach((n) => n.replaceWith(`${n.getAttribute('aria-label')}: `));
        return copy.textContent.replace(/\s+/g, ' ').trim();
    };

    const announceError = (el) => {
        const error = document.getElementById(el.dataset.error);
        if (!error) return;
        const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
        clearTimeout(announceTimer);
        announcer.textContent = '';
        announcedField = el;
        announceTimer = setTimeout(() => {
            announcer.textContent = label + spokenText(error);
        }, 500);
    };

    const dirtyState = new WeakMap();
    const flagged = new WeakSet();
    const announced = new WeakSet();

    const syncFieldState = (el, announce = false) => {
        if (!el.matches?.('input, select, textarea')) return;
        let isInvalid;
        if (supportsUserInvalid) {
            isInvalid = el.matches(':user-invalid');
        } else {
            const st = dirtyState.get(el);
            isInvalid = Boolean(st?.hasInteracted && st?.hasBlurred && !el.validity.valid);
            el.classList.toggle('user-invalid-fallback', isInvalid);
        }

        if (isInvalid) {
            if (announce && !announced.has(el)) {
                announceError(el);
                announced.add(el);
            }
            el.setAttribute('aria-invalid', 'true');
            linkError(el, true);
            flagged.add(el);
        } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
            el.setAttribute('aria-invalid', 'false');
            linkError(el, false);
            flagged.delete(el);
            announced.delete(el);
            if (announcedField === el) {
                clearTimeout(announceTimer);
                announcer.textContent = '';
            }
        }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => {
        el.setAttribute('aria-invalid', 'false');
    });

    document.addEventListener('blur', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        const st = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        st.hasBlurred = true;
        dirtyState.set(el, st);
        syncFieldState(el, true);
    }, true);

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        const st = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        st.hasInteracted = true;
        dirtyState.set(el, st);
        if (el.hasAttribute('aria-invalid')) syncFieldState(el, false);
    });

    document.addEventListener('change', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        const st = dirtyState.get(el) || { hasInteracted: true, hasBlurred: true };
        st.hasInteracted = true;
        st.hasBlurred = true;
        dirtyState.set(el, st);
        syncFieldState(el, true);
    }, true);

    document.addEventListener('invalid', (e) => {
        const el = e.target;
        dirtyState.set(el, { hasInteracted: true, hasBlurred: true });
        announced.add(el);
        syncFieldState(el, false);
    }, true);

    // Agenda del día seleccionado para vista móvil
    const mobileDayTitle = document.getElementById('mobile-day-title');
    const mobileDayList = document.getElementById('mobile-day-list');
    const mobileAddDayBtn = document.getElementById('mobile-add-day-btn');

    const renderSelectedDay = (dateIso) => {
        if (!dateIso || !mobileDayTitle || !mobileDayList) return;
        document.querySelectorAll('.calendar-cell--selected').forEach((c) => {
            c.classList.remove('calendar-cell--selected');
        });
        const cell = document.querySelector(`[data-calendar-day="${dateIso}"]`);
        if (cell) cell.classList.add('calendar-cell--selected');

        mobileDayTitle.textContent = formatSpanishPlainDate(dateIso);
        mobileAddDayBtn?.setAttribute('data-open-request', dateIso);

        const ids = DAYS_EVENTS[dateIso] || [];
        mobileDayList.textContent = '';

        if (!ids.length) {
            const p = document.createElement('p');
            p.className = 'hint';
            p.style.margin = '0';
            p.textContent = 'Sin solicitudes en este día.';
            mobileDayList.append(p);
            return;
        }

        for (const id of ids) {
            const vac = VACACIONES[String(id)];
            if (!vac) continue;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `agenda-card agenda-card--${vac.estado}`;
            btn.setAttribute('data-open-decision', String(vac.id));

            const left = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = `#${vac.employee_number} ${vac.empleado_nombre || 'Empleado'}`;
            const dates = document.createElement('div');
            dates.className = 'hint';
            dates.style.color = 'inherit';
            dates.textContent = `${formatSpanishPlainDate(vac.fecha_inicio)} al ${formatSpanishPlainDate(vac.fecha_fin)}`;
            left.append(title, dates);

            const badge = document.createElement('span');
            badge.className = `status-badge status-badge--${vac.estado}`;
            badge.textContent = vac.estado === 'autorizada'
                ? '✔ Aprobada'
                : vac.estado === 'rechazada'
                    ? '✖ Rechazada'
                    : '⏳ Pendiente';

            btn.append(left, badge);
            mobileDayList.append(btn);
        }
    };

    const initialSelectedDay = DAYS_EVENTS['{{ $todayStr }}']
        ? '{{ $todayStr }}'
        : (DAYS_EVENTS['{{ $monthParam }}-01'] ? '{{ $monthParam }}-01' : Object.keys(DAYS_EVENTS)[0]);
    if (initialSelectedDay) renderSelectedDay(initialSelectedDay);

    document.addEventListener('click', (e) => {
        const dayBtn = e.target.closest('[data-select-day]');
        if (dayBtn) {
            renderSelectedDay(dayBtn.getAttribute('data-select-day'));
            return;
        }
        const dayCell = e.target.closest('[data-calendar-day]');
        if (dayCell && !e.target.closest('button')) {
            renderSelectedDay(dayCell.getAttribute('data-calendar-day'));
        }
    });

    // Lógica del modal de solicitud de vacaciones
    const solicitudDialog = document.getElementById('solicitud-dialog');
    const solicitudForm = document.getElementById('solicitud-form');
    const solicitudErrorBox = document.getElementById('solicitud-server-error');
    const solEmpInput = document.getElementById('sol-employee-number');
    const solEmpPreview = document.getElementById('sol-emp-preview');
    const solInicioInput = document.getElementById('sol-fecha-inicio');
    const solFinInput = document.getElementById('sol-fecha-fin');
    const solSubmitBtn = document.getElementById('solicitud-submit-btn');

    const renderEmployeePreview = (inputEl, previewEl) => {
        const val = inputEl.value.trim();
        if (!val) {
            previewEl.hidden = true;
            previewEl.textContent = '';
            previewEl.classList.remove('employee-preview--error');
            return;
        }
        const emp = EMPLEADOS[val];
        previewEl.hidden = false;
        if (emp) {
            previewEl.classList.remove('employee-preview--error');
            previewEl.textContent = `Empleado: ${emp.name} (${emp.role}${emp.turno ? ' · Turno ' + emp.turno : ''})`;
        } else {
            previewEl.classList.add('employee-preview--error');
            previewEl.textContent = 'Número de empleado no encontrado en el catálogo.';
        }
    };

    const updateEmployeePreview = () => renderEmployeePreview(solEmpInput, solEmpPreview);

    const validateDateOrder = () => {
        if (solInicioInput.value && solFinInput.value && comparePlainDates(solFinInput.value, solInicioInput.value) < 0) {
            solFinInput.setCustomValidity('La fecha de fin debe ser igual o posterior a la fecha de inicio.');
        } else {
            solFinInput.setCustomValidity('');
        }
    };

    solEmpInput.addEventListener('input', updateEmployeePreview);
    solInicioInput.addEventListener('change', () => {
        if (solFinInput.value && comparePlainDates(solFinInput.value, solInicioInput.value) < 0) {
            solFinInput.value = solInicioInput.value;
        }
        validateDateOrder();
    });
    solFinInput.addEventListener('change', validateDateOrder);
    solFinInput.addEventListener('input', validateDateOrder);

    document.getElementById('btn-nueva-solicitud')?.addEventListener('click', () => {
        solInicioInput.value = '{{ $todayStr }}';
        solFinInput.value = '{{ $todayStr }}';
        validateDateOrder();
        updateEmployeePreview();
    });

    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('[data-open-request]');
        if (!addBtn) return;
        const clickedDate = addBtn.getAttribute('data-open-request');
        solicitudErrorBox.hidden = true;
        solicitudErrorBox.textContent = '';
        if (clickedDate) {
            solInicioInput.value = clickedDate;
            solFinInput.value = clickedDate;
        }
        validateDateOrder();
        updateEmployeePreview();
        solicitudDialog.showModal();
    });

    const postFormJson = async (form, targetUrl, errorBox, submitButtons, onSuccess) => {
        if (!form.checkValidity()) {
            const firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) firstInvalid.focus();
            return;
        }

        errorBox.hidden = true;
        errorBox.textContent = '';
        submitButtons.forEach((btn) => { btn.disabled = true; });

        try {
            const res = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                errorBox.textContent = data.message || 'No se pudo procesar la solicitud.';
                errorBox.hidden = false;
                submitButtons.forEach((btn) => { btn.disabled = false; });
                return;
            }
            onSuccess(data);
        } catch {
            errorBox.textContent = 'Error de conexión al procesar la solicitud.';
            errorBox.hidden = false;
            submitButtons.forEach((btn) => { btn.disabled = false; });
        }
    };

    solicitudForm.addEventListener('submit', (e) => {
        validateDateOrder();
        e.preventDefault();
        postFormJson(solicitudForm, solicitudForm.action, solicitudErrorBox, [solSubmitBtn], () => {
            const targetMonth = solInicioInput.value ? solInicioInput.value.slice(0, 7) : '{{ $monthParam }}';
            solicitudDialog.close();
            window.location.assign(`{{ route('vacaciones.calendario') }}?month=${encodeURIComponent(targetMonth)}`);
        });
    });

    // Lógica del modal de detalle / autorización / rechazo / retiro
    const decisionDialog = document.getElementById('decision-dialog');
    const decisionForm = document.getElementById('decision-form');
    const decisionErrorBox = document.getElementById('decision-server-error');
    const decisionControls = document.getElementById('decision-controls');
    const decisionRoleHint = document.getElementById('decision-role-hint');
    const decIdInput = document.getElementById('dec-id');
    const decPassInput = document.getElementById('dec-password');
    const decAutInput = document.getElementById('dec-autorizador');
    const decEmpPreview = document.getElementById('dec-emp-preview');
    const btnAutorizar = document.getElementById('btn-autorizar');
    const btnRechazar = document.getElementById('btn-rechazar');
    const togglePassBtn = document.getElementById('toggle-dec-password');

    const retirarDetails = document.getElementById('retirar-details');
    const retirarForm = document.getElementById('retirar-form');
    const retirarErrorBox = document.getElementById('retirar-server-error');
    const retIdInput = document.getElementById('ret-id');
    const retEmpInput = document.getElementById('ret-employee-number');
    const retEmpPreview = document.getElementById('ret-emp-preview');
    const btnRetirar = document.getElementById('btn-retirar');

    decAutInput.addEventListener('input', () => renderEmployeePreview(decAutInput, decEmpPreview));
    retEmpInput.addEventListener('input', () => renderEmployeePreview(retEmpInput, retEmpPreview));

    togglePassBtn.addEventListener('click', () => {
        const show = decPassInput.type === 'password';
        decPassInput.type = show ? 'text' : 'password';
        togglePassBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
        togglePassBtn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        togglePassBtn.textContent = show ? 'Ocultar' : 'Mostrar';
    });

    const renderEstadoBadge = (estado) => {
        const container = document.getElementById('det-estado');
        container.textContent = '';
        const span = document.createElement('span');
        span.className = `status-badge status-badge--${estado}`;
        span.textContent = estado === 'autorizada'
            ? '✔ Aprobada (Verde)'
            : estado === 'rechazada'
                ? '✖ Rechazada (Rojo)'
                : '⏳ Solicitada / Pendiente (Amarillo)';
        container.append(span);
    };

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-open-decision]');
        if (!trigger) return;
        const vacId = trigger.getAttribute('data-open-decision');
        const vac = VACACIONES[vacId];
        if (!vac) return;

        decisionErrorBox.hidden = true;
        decisionErrorBox.textContent = '';
        decIdInput.value = String(vac.id);
        decPassInput.value = '';
        decPassInput.type = 'password';
        togglePassBtn.setAttribute('aria-pressed', 'false');
        togglePassBtn.textContent = 'Mostrar';
        decAutInput.value = '';
        renderEmployeePreview(decAutInput, decEmpPreview);

        document.getElementById('det-emp-num').textContent = `#${vac.employee_number}`;
        document.getElementById('det-emp-name').textContent = vac.empleado_nombre || 'Empleado';
        document.getElementById('det-periodo').textContent = `${formatSpanishPlainDate(vac.fecha_inicio)} al ${formatSpanishPlainDate(vac.fecha_fin)}`;
        document.getElementById('det-dias').textContent = `${countInclusiveDays(vac.fecha_inicio, vac.fecha_fin)} día(s)`;
        document.getElementById('det-motivo').textContent = vac.motivo || 'Sin motivo especificado';
        document.getElementById('det-autorizador').textContent = vac.autorizadas_por || '—';
        renderEstadoBadge(vac.estado);

        const isPending = vac.estado === 'pendiente';
        const canAuthorize = isPending || vac.estado === 'rechazada';
        const canReject = isPending || vac.estado === 'autorizada';
        const canDecide = canAuthorize || canReject;
        decisionControls.hidden = !canDecide;
        btnAutorizar.hidden = !canAuthorize;
        btnRechazar.hidden = !canReject;
        decPassInput.required = canDecide;
        decAutInput.required = canDecide;

        retirarDetails.hidden = !isPending;
        retirarDetails.open = false;
        retirarErrorBox.hidden = true;
        retirarErrorBox.textContent = '';
        retIdInput.value = String(vac.id);
        retEmpInput.value = '';
        retEmpInput.required = isPending;
        renderEmployeePreview(retEmpInput, retEmpPreview);

        if (decisionRoleHint) {
            if (isPending) {
                decisionRoleHint.textContent = 'Cualquier persona (incluido el mismo empleado) puede autorizar o rechazar si ingresa su número de empleado y la contraseña.';
            } else if (vac.estado === 'autorizada') {
                decisionRoleHint.textContent = 'Esta solicitud está aprobada. Puedes rechazarla ingresando tu número de empleado y la contraseña.';
            } else {
                decisionRoleHint.textContent = 'Esta solicitud fue rechazada. Puedes volver a aprobarla ingresando tu número de empleado y la contraseña.';
            }
        }

        decisionDialog.showModal();
    });

    decisionForm.addEventListener('submit', (e) => {
        const submitter = e.submitter;
        const targetUrl = submitter?.dataset?.actionUrl || decisionForm.action;
        e.preventDefault();
        postFormJson(decisionForm, targetUrl, decisionErrorBox, [btnAutorizar, btnRechazar], () => {
            decisionDialog.close();
            window.location.reload();
        });
    });

    retirarForm.addEventListener('submit', (e) => {
        e.preventDefault();
        postFormJson(retirarForm, retirarForm.action, retirarErrorBox, [btnRetirar], () => {
            decisionDialog.close();
            window.location.reload();
        });
    });
})();
</script>
</body>
</html>
