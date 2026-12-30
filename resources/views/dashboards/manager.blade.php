@extends('layouts.app')

@section('titulo', 'Dashboard Gerencial')

@section('styles')
<style>
    .pedido-observaciones-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        padding: 0;
        border: 1px solid #d69b16;
        border-radius: 8px;
        background: #fff3cd;
        color: #805600;
        font-size: 1.1rem;
        vertical-align: middle;
    }

    .pedido-observaciones-btn:hover,
    .pedido-observaciones-btn:focus {
        background: #ffe69c;
        color: #664500;
        border-color: #997000;
    }

    .pedido-observaciones-modal .modal-content {
        border-radius: 8px;
    }

    .pedido-observaciones-modal .modal-title {
        font-size: 1.1rem;
        overflow-wrap: anywhere;
    }

    .pedido-observaciones-mensaje {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        line-height: 1.65;
        color: #343a40;
    }

    .manager-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .manager-card-header {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        /* Deep Blue Gradient */
        color: white;
        padding: 1.5rem;
        text-align: center;
        position: relative;
    }

    .company-logo {
        /*width: 80px;*/
        height: 80px;
        object-fit: contain;
        /* Prevent distortion */
        background: white;
        border-radius: 10px;
        padding: 5px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        margin-bottom: 10px;
        display: inline-block;
        /* Ensure centering works */
    }

    .company-name {
        font-size: 1.5rem;
        font-weight: 700;
        margin-top: 0.5rem;
        margin-bottom: 0;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.3);
    }

    .manager-accordion .card {
        border: none;
        margin-bottom: 0.8rem;
        border-radius: 10px !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        background: #fff;
        transition: all 0.3s ease;
    }

    .manager-accordion .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .manager-accordion .card-header {
        background: white;
        border-bottom: 0;
        padding: 0;
        border-radius: 10px !important;
        /* Fix rounded corners */
        overflow: hidden;
    }

    .manager-accordion .btn-header {
        text-align: left;
        color: #555;
        font-weight: 600;
        font-size: 1.1rem;
        padding: 1.2rem;
        width: 100%;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.3s;
        background: #f8f9fa;
        border-left: 5px solid transparent;
    }

    .manager-accordion .btn-header.collapsed {
        background: #fff;
    }

    .manager-accordion .btn-header:not(.collapsed) {
        color: #fff;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .manager-accordion .btn-header[aria-controls="collapseConfig"]:not(.collapsed) {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        /* Purple/Blue */
    }

    .manager-accordion .btn-header[aria-controls="collapseInventario"]:not(.collapsed) {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        /* Green/Teal */
    }

    .manager-accordion .btn-header[aria-controls="collapsePedidos"]:not(.collapsed) {
        background: linear-gradient(135deg, #F2994A 0%, #F2C94C 100%);
        /* Orange/Yellow */
    }

    .manager-accordion .btn-header[aria-controls="collapsePedidos"]:not(.collapsed) span,
    .manager-accordion .btn-header[aria-controls="collapsePedidos"]:not(.collapsed) i {
        color: #fff;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }

    .manager-accordion .btn-header[aria-controls="collapseVendedores"]:not(.collapsed) {
        background: linear-gradient(135deg, #2980b9 0%, #6dd5fa 100%);
        /* Blue */
    }

    .manager-accordion .btn-header[aria-controls="collapsePagos"]:not(.collapsed) {
        background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
        /* Red */
    }

    .manager-accordion .btn-header[aria-controls="collapseLogistica"]:not(.collapsed) {
        background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%);
        /* Teal */
    }

    .manager-accordion .btn-header[aria-controls="collapseMaestros"]:not(.collapsed) {
        background: linear-gradient(135deg, #373B44 0%, #4286f4 100%);
        /* Dark Blue/Grey */
    }

    .manager-accordion .btn-header[aria-controls="collapseReport"]:not(.collapsed) {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        /* Pink/Red */
    }

    .manager-accordion .btn-header:hover {
        background-color: #f1f1f1;
        padding-left: 1.4rem;
    }

    .manager-accordion .btn-header:not(.collapsed):hover {
        padding-left: 1.2rem;
        /* Reset padding for active state to avoid jumpiness with gradient */
        opacity: 0.95;
    }

    .manager-accordion .btn-header i.icon-main {
        font-size: 1.3rem;
        margin-right: 15px;
        width: 30px;
        text-align: center;
        opacity: 0.8;
    }

    .manager-accordion .btn-header i.fa-chevron-down {
        transition: transform 0.3s;
        font-size: 0.8rem;
    }

    .manager-accordion .btn-header:not(.collapsed) i.fa-chevron-down {
        transform: rotate(180deg);
    }

    .manager-accordion .card-body {
        padding: 0;
        background-color: #fff;
        border-top: 1px solid #f0f0f0;
    }

    .manager-accordion .list-group-item {
        border: none;
        padding: 0.9rem 1.5rem;
        transition: background-color 0.2s;
        color: #666;
        font-size: 0.95rem;
        border-bottom: 1px solid #f9f9f9;
    }

    .manager-accordion .list-group-item:last-child {
        border-bottom: none;
    }

    .manager-accordion .list-group-item:hover {
        background-color: #f8f9fa;
        color: #333;
        font-weight: 500;
    }

    .manager-accordion .list-group-item i {
        color: #ccc;
        margin-right: 10px;
        width: 20px;
        text-align: center;
        transition: color 0.2s;
    }

    .manager-accordion .list-group-item:hover i {
        color: #007bff;
        /* Primary color */
    }

    .manager-accordion .list-group-item .label-report-new i {
        color: #b45309;
        margin: 0;
        width: auto;
    }

    .manager-accordion .label-report-new {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: rgba(245, 201, 4, 0.32);
        color: #b45309;
        border-radius: 999px;
        font-size: 0.8rem;
        padding: 0.18rem 0.65rem;
        margin-left: 0.75rem;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(197, 64, 64, 0.12);
    }

    .manager-accordion .list-group-item.report-highlight {
        background: linear-gradient(135deg, #fff8e1 0%, #fff1c2 100%);
        border-left: 4px solid #f59e0b;
        color: #2d3748;
        font-weight: 700;
    }

    .manager-accordion .list-group-item.report-highlight i {
        color: #b45309;
    }

    .client-name-highlight {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: #f8fbff;
        font-weight: 700;
        box-shadow: 0 6px 16px rgba(30, 60, 114, 0.22);
    }

    .client-name-highlight .client-rif {
        font-size: 0.82rem;
        font-weight: 600;
        color: #eaf2ff;
        background: rgba(255, 255, 255, 0.14);
        padding: 0.12rem 0.45rem;
        border-radius: 999px;
    }

    .client-name-highlight i {
        color: #f2c94c;
    }

    .new-client-review {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.65rem;
        border: 1px solid #f3d37a;
        border-radius: 999px;
        background: #fff8e1;
        color: #795600;
        font-size: 0.8rem;
        font-weight: 700;
    }

    /* STATS CARDS */
    .stat-card {
        border-radius: 12px;
        border: none;
        overflow: hidden;
        position: relative;
        margin-bottom: 20px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s, box-shadow 0.3s;
        height: 120px;
        /* Fixed height */
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }

    .stat-card .inner {
        padding: 1.2rem;
        z-index: 2;
        position: relative;
        color: white;
    }

    .stat-card .icon {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 3.5rem;
        color: rgba(255, 255, 255, 0.2);
        z-index: 1;
        transition: all 0.3s;
    }

    .stat-card:hover .icon {
        transform: translateY(-50%) scale(1.1);
        color: rgba(255, 255, 255, 0.3);
    }

    .stat-card h3 {
        font-size: 2.2rem;
        font-weight: 700;
        margin: 0;
        line-height: 1;
    }

    .stat-card p {
        font-size: 1rem;
        margin: 5px 0 0;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 500;
    }

    /* Gradients for Stats */
    .bg-gradient-warning {
        background: linear-gradient(45deg, #f09819 0%, #edde5d 100%);
    }

    .bg-gradient-success {
        background: linear-gradient(45deg, #11998e 0%, #38ef7d 100%);
    }

    .bg-gradient-info {
        background: linear-gradient(45deg, #2980b9 0%, #6dd5fa 100%);
    }

    .bg-gradient-danger {
        background: linear-gradient(45deg, #cb2d3e 0%, #ef473a 100%);
    }

    .activity-feed-item {
        padding: 0.75rem !important;
        border: 1px solid #e6e9ed;
        border-left: 5px solid #2f7d73;
        border-radius: 12px;
        background: #f1f8f5;
        box-shadow: 0 4px 12px rgba(27, 45, 54, 0.06);
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }

    .activity-feed-item:hover {
        transform: translateY(-1px);
        box-shadow: 0 7px 18px rgba(27, 45, 54, 0.1);
    }

    .activity-feed-item.payment {
        border-left-color: #b7791f;
        background: #fbf5e4;
    }

    .activity-feed-item.retention {
        border-left-color: #bd4b3b;
        background: #fbefed;
    }

    .activity-feed-topline,
    .activity-feed-heading {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    .activity-feed-topline {
        justify-content: space-between;
        margin-bottom: 0.4rem;
    }

    .activity-feed-heading {
        min-width: 0;
        flex-wrap: wrap;
    }

    .activity-feed-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.2rem 0.55rem;
        border-radius: 20px;
        background: #28756c;
        color: #fff;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .activity-feed-item.payment .activity-feed-badge {
        background: #a87316;
    }

    .activity-feed-item.retention .activity-feed-badge {
        background: #ad4537;
    }

    .activity-feed-title {
        margin: 0;
        color: #173c36;
        font-size: 0.9rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .activity-feed-item.payment .activity-feed-title {
        color: #59400e;
    }

    .activity-feed-item.retention .activity-feed-title {
        color: #632c25;
    }

    .activity-feed-message {
        flex: 1 1 20rem;
        min-width: 0;
        margin: 0;
        color: #303943;
        font-size: 0.85rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .activity-feed-message strong {
        color: #17212b;
    }

    .activity-feed-time {
        color: #77818b;
        font-size: 0.72rem;
        white-space: nowrap;
    }

    .activity-feed-details {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .activity-feed-footer {
        display: flex;
        justify-content: flex-end;
        flex: 0 0 auto;
    }

    .activity-feed-link {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.6rem;
        border: 1px solid rgba(40, 117, 108, 0.24);
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.72);
        font-size: 0.78rem;
        color: #236a61;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .activity-feed-link:hover,
    .activity-feed-link:focus {
        border-color: #28756c;
        background: #fff;
        color: #174e47;
        text-decoration: none;
    }

    .activity-category + .activity-category {
        border-top: 1px solid #e6e9ed;
    }

    .activity-category-toggle {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 0.85rem 0.65rem;
        border: 0;
        background: transparent;
        color: #303943;
        text-align: left;
        font-weight: 600;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .activity-category-toggle:hover,
    .activity-category-toggle:focus {
        color: #236a61;
        background: #f4f8f7;
        text-decoration: none;
    }

    .activity-feed-panel.manager-card {
        overflow: hidden;
        border: 1px solid #dfe8e5;
        border-top: 4px solid #28756c;
        border-radius: 10px;
        box-shadow: 0 8px 22px rgba(27, 45, 54, 0.08);
    }

    .activity-feed-header {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 1rem 1.15rem;
        background: linear-gradient(110deg, #f1f7f5 0%, #fff 72%);
    }

    .activity-heading-mark {
        display: grid;
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        place-items: center;
        border-radius: 50%;
        background: #dfefeb;
        color: #28756c;
    }

    .activity-total {
        padding: 0.35rem 0.65rem;
        border: 1px solid #dce8e4;
        border-radius: 20px;
        background: #fff;
        color: #52635f;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .activity-category-toggle:hover {
        background: #f4f8f7;
    }

    .activity-category-toggle .activity-chevron {
        margin-left: auto;
        color: #77818b;
        transition: transform 0.2s ease;
    }

    .activity-category-toggle[aria-expanded="true"] .activity-chevron {
        transform: rotate(180deg);
    }

    .manager-alerts {
        overflow: hidden;
        border: 1px solid #e1e8f0;
        border-top: 4px solid #244c7c;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(27, 45, 54, 0.07);
    }

    .manager-alerts-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.25rem;
        background: linear-gradient(110deg, #f3f6fb 0%, #fff 75%);
    }

    .manager-alerts-title {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 0;
        color: #23364d;
        font-size: 1.05rem;
        font-weight: 700;
    }

    .manager-alerts-title i {
        color: #315d8c;
    }

    .manager-alerts-subtitle,
    .manager-alerts-updated {
        color: #718096;
        font-size: 0.8rem;
    }

    .manager-alerts-actions {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    .manager-alerts-refresh {
        flex: 0 0 auto;
        border-radius: 8px;
        font-weight: 600;
    }

    .manager-alerts-refresh i {
        margin-right: 0.35rem;
    }

    .manager-alerts.is-refreshing .manager-alerts-refresh i {
        animation: manager-spin 0.8s linear infinite;
    }

    .manager-alerts-error {
        display: none;
        margin: 0 1.25rem;
        color: #a4262c;
        font-size: 0.82rem;
    }

    .manager-alerts.has-error .manager-alerts-error {
        display: block;
    }

    .stats-container > .col > a {
        display: block;
        height: 100%;
        border-radius: 15px;
        text-decoration: none;
    }

    .stats-container .manager-card {
        transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
    }

    .stats-container > .col > a:hover .manager-card,
    .stats-container > .col > a:focus-visible .manager-card {
        transform: translateY(-4px);
        box-shadow: 0 13px 26px rgba(27, 45, 54, 0.18);
        filter: saturate(1.06);
    }

    .stats-container .manager-card.is-updated {
        animation: manager-signal-pulse 0.75s ease-out;
    }

    .manager-alerts.is-refreshing .stats-container {
        opacity: 0.72;
        transition: opacity 0.2s ease;
    }

    .activity-trend {
        padding: 1.1rem 1.15rem 1.25rem;
        border-top: 1px solid #e6e9ed;
        background: linear-gradient(180deg, #fbfcfe 0%, #fff 100%);
    }

    .activity-trend-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .activity-trend-title {
        margin: 0;
        color: #26384d;
        font-size: 0.95rem;
        font-weight: 700;
    }

    .activity-trend-subtitle {
        color: #7a8796;
        font-size: 0.78rem;
    }

    .activity-trend-legend {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        flex-wrap: wrap;
        margin-bottom: 0.8rem;
        color: #687789;
        font-size: 0.72rem;
    }

    .activity-trend-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .activity-trend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .activity-trend-chart {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        gap: 0.75rem;
        min-height: 142px;
        overflow-x: auto;
        padding: 0.45rem 0.2rem 0;
    }

    .activity-trend-day {
        display: flex;
        flex: 1 0 42px;
        flex-direction: column;
        align-items: center;
        min-width: 42px;
        color: #718096;
        font-size: 0.7rem;
    }

    .activity-trend-total {
        height: 1.1rem;
        color: #526174;
        font-size: 0.68rem;
        font-weight: 700;
    }

    .activity-trend-bars {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 3px;
        width: 100%;
        height: 100px;
        border-bottom: 1px solid #dce3eb;
    }

    .activity-trend-bar {
        width: min(18%, 11px);
        min-width: 5px;
        border-radius: 4px 4px 0 0;
        transition: height 0.35s ease, opacity 0.2s ease;
    }

    .activity-trend-bar.orders { background: #2f8f78; }
    .activity-trend-bar.payments { background: #d29a35; }
    .activity-trend-bar.retentions { background: #c65a4a; }

    .activity-trend-label {
        margin-top: 0.4rem;
        white-space: nowrap;
    }

    .activity-trend-summary {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 0.9rem;
        color: #687789;
        font-size: 0.77rem;
    }

    .activity-trend-summary strong {
        color: #26384d;
    }

    @keyframes manager-spin {
        to { transform: rotate(360deg); }
    }

    @keyframes manager-signal-pulse {
        0% { filter: brightness(1.14); }
        100% { filter: brightness(1); }
    }

    @media (max-width: 575.98px) {
        .activity-feed-topline {
            align-items: flex-start;
            flex-direction: column-reverse;
            gap: 0.4rem;
        }

        .activity-feed-time {
            align-self: flex-end;
        }

        .activity-feed-details {
            align-items: flex-start;
            flex-direction: column;
            gap: 0.5rem;
        }

        .activity-feed-footer {
            align-self: flex-end;
        }

        .manager-alerts-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .activity-trend-header {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .manager-alerts.is-refreshing .manager-alerts-refresh i,
        .stats-container .manager-card,
        .activity-trend-bar {
            animation: none;
            transition: none;
        }
    }
</style>
@endsection

@section('content')

    @include('dashboards.partials.seller-birthday-reminders')

    @php
        $canGeneratePriceLists = Auth::user()->canGeneratePriceLists();
        $canImpersonateSellers = Auth::user()->canImpersonateSellers();
        $dashboardActionColumnClass = $canGeneratePriceLists && $canImpersonateSellers
            ? 'col-12 col-md-6'
            : 'col-12';
    @endphp
    @if ($canGeneratePriceLists || $canImpersonateSellers)
        <div class="row mb-3">
            @if ($canGeneratePriceLists)
                <div class="{{ $dashboardActionColumnClass }} mb-3 mb-md-0">
                    <section class="card border-0 shadow-sm h-100"
                        style="border-radius:14px;background:linear-gradient(110deg,#eef8f8 0%,#fff 75%);border-left:5px solid #087e8b !important;">
                        <div class="card-body d-flex align-items-center">
                            <div class="mr-3 d-flex align-items-center justify-content-center"
                                style="width:48px;height:48px;flex:0 0 48px;border-radius:12px;background:#d8eeee;color:#087e8b;">
                                <i class="fas fa-tags fa-lg" aria-hidden="true"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h2 class="h5 mb-1" style="color:#17324d;">Lista de precios para clientes</h2>
                                <p class="text-muted mb-2">Filtra productos y genera el catálogo en PDF.</p>
                                <a href="{{ route('admin.lista-precios.index') }}" class="btn btn-sm btn-success">
                                    <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i>Generar Lista de Precios
                                </a>
                            </div>
                        </div>
                    </section>
                </div>
            @endif

            @if ($canImpersonateSellers)
                <div class="{{ $dashboardActionColumnClass }} mb-3 mb-md-0">
                    <section class="card border-0 shadow-sm h-100" role="note"
                        style="border-radius:14px;background:linear-gradient(110deg,#eef5ff 0%,#fff 75%);border-left:5px solid #2a5298 !important;">
                        <div class="card-body d-flex align-items-center">
                            <div class="mr-3 d-flex align-items-center justify-content-center"
                                style="width:48px;height:48px;flex:0 0 48px;border-radius:12px;background:#dce9fb;color:#1e3c72;">
                                <i class="fas fa-user-secret fa-lg" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h2 class="h5 mb-1" style="color:#1e3c72;">Impersonar vendedores</h2>
                                <p class="mb-0 text-muted">
                                    Abre el menú de usuario, arriba a la derecha, selecciona
                                    <strong>Impersonar vendedor</strong> e ingresa su correo. Podrás volver a tu cuenta
                                    desde ese mismo menú.
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            @endif
        </div>
    @endif

    <section class="manager-alerts mb-4" id="manager-alerts" aria-labelledby="manager-alerts-heading">
        <div class="manager-alerts-header">
            <div>
                <h2 class="manager-alerts-title" id="manager-alerts-heading">
                    <i class="fas fa-clipboard-check"></i> Centro de atención gerencial
                </h2>
                <div class="manager-alerts-subtitle mt-1">Indicadores operativos y financieros</div>
            </div>
            <div class="manager-alerts-actions">
                <span class="manager-alerts-updated" id="manager-alerts-updated" aria-live="polite">
                    Actualizado {{ now()->format('H:i:s') }}
                </span>
                <button type="button" class="btn btn-sm btn-outline-primary manager-alerts-refresh" id="manager-alerts-refresh">
                    <i class="fas fa-sync-alt" aria-hidden="true"></i> Actualizar
                </button>
            </div>
        </div>
        <div class="manager-alerts-error" id="manager-alerts-error" role="alert">
            No fue posible actualizar los indicadores. Inténtalo nuevamente.
        </div>
        <div class="p-3" id="manager-alerts-content" aria-busy="false">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 stats-container mb-0">

        <!-- Primera Fila -->
        <!-- Client Sync Indicator -->
        <div class="col mb-3">
            <a href="{{ url('vendedores/sincronizar-clientes') }}" class="text-decoration-none text-reset h-100 w-100 d-block">
                <div class="card manager-card h-100" data-manager-kpi="clients" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="card-body">
                        <h6 class="text-white mb-2"><i class="fas fa-sync-alt mr-1"></i> Sinc. Clientes</h6>
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <h3 class="mb-0 text-white" id="pedidos-sin-cruce-count">{{ $pedidosSinCruceCount }}</h3>
                            <small class="text-white font-weight-bold">
                                <i class="fas fa-exclamation-triangle"></i> Pendientes
                            </small>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 4px;">
                            <div class="progress-bar bg-gradient-light" id="manager-clients-progress" role="progressbar"
                                style="width: {{ $pedidosSinCruceCount > 0 ? '100%' : '0%' }}; background: rgba(255,255,255,0.3);"
                                aria-valuenow="{{ $pedidosSinCruceCount > 0 ? 1 : 0 }}" aria-valuemin="0" aria-valuemax="1"></div>
                        </div>
                        <div class="mt-2">
                            <small class="text-white-50">
                                <i class="fas fa-info-circle"></i> 
                                Pedidos sin cruce con clientes
                            </small>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Pedidos Indicator -->
        <div class="col mb-3">
            <a href="{{ url('pedidos') }}" class="text-decoration-none text-reset h-100 w-100 d-block">
                <div class="card manager-card h-100" data-manager-kpi="orders">
                    <div class="card-body">
                        <h6 class="text-muted mb-2"><i class="fas fa-shopping-bag mr-1"></i> Pedidos</h6>
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <h3 class="mb-0" id="manager-orders-total">{{ $totalOrdersCount }}</h3>
                            <small class="text-success font-weight-bold" id="manager-orders-approved-percent">
                                {{ $totalOrdersCount > 0 ? round(($approvedOrdersCount / $totalOrdersCount) * 100) : 0 }}% Aprobados
                            </small>
                        </div>
                        <small class="text-muted d-block mb-1"><span id="manager-orders-created-today">{{ $createdOrdersCount }}</span> creados hoy</small>
                        <div class="progress" style="height: 10px; border-radius: 5px;">
                            <div class="progress-bar bg-gradient-success" id="manager-orders-approved-progress" role="progressbar"
                                style="width: {{ $totalOrdersCount > 0 ? ($approvedOrdersCount / $totalOrdersCount) * 100 : 0 }}%"
                                aria-valuenow="{{ $approvedOrdersCount }}" aria-valuemin="0" aria-valuemax="{{ $totalOrdersCount }}"></div>
                            <div class="progress-bar bg-warning" id="manager-orders-pending-progress" role="progressbar"
                                style="width: {{ $totalOrdersCount > 0 ? ($pendingOrdersCount / $totalOrdersCount) * 100 : 0 }}%"
                                aria-valuenow="{{ $pendingOrdersCount }}" aria-valuemin="0" aria-valuemax="{{ $totalOrdersCount }}"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <small class="text-muted"><span id="manager-orders-approved-count">{{ $approvedOrdersCount }}</span> Aprobados</small>
                            <small class="text-muted"><span id="manager-orders-pending-count">{{ $pendingOrdersCount }}</span> Pendientes</small>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Segunda Fila -->
        <!-- Pagos Indicator -->
        <div class="col mb-3">
            <a href="{{ url('admin/pagos/aprobar') }}" class="text-decoration-none text-reset h-100 w-100 d-block">
                <div class="card manager-card h-100" data-manager-kpi="payments">
                    <div class="card-body">
                        <h6 class="text-muted mb-2"><i class="fas fa-money-bill-wave mr-1"></i> Pagos Recibidos</h6>
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <h3 class="mb-0" id="manager-payments-total">{{ $totalPaymentsCount }}</h3>
                            <small class="text-info font-weight-bold" id="manager-payments-approved-percent">
                                {{ $totalPaymentsCount > 0 ? round(($approvedPaymentsCount / $totalPaymentsCount) * 100) : 0 }}% Procesados
                            </small>
                        </div>
                        <div class="progress" style="height: 10px; border-radius: 5px;">
                            <div class="progress-bar bg-gradient-info" id="manager-payments-approved-progress" role="progressbar"
                                style="width: {{ $totalPaymentsCount > 0 ? ($approvedPaymentsCount / $totalPaymentsCount) * 100 : 0 }}%"
                                aria-valuenow="{{ $approvedPaymentsCount }}" aria-valuemin="0" aria-valuemax="{{ $totalPaymentsCount }}"></div>
                            <div class="progress-bar bg-warning" id="manager-payments-pending-progress" role="progressbar"
                                style="width: {{ $totalPaymentsCount > 0 ? ($pendingPaymentsCount / $totalPaymentsCount) * 100 : 0 }}%"
                                aria-valuenow="{{ $pendingPaymentsCount }}" aria-valuemin="0" aria-valuemax="{{ $totalPaymentsCount }}"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <small class="text-muted"><span id="manager-payments-approved-count">{{ $approvedPaymentsCount }}</span> Aprobados</small>
                            <small class="text-muted"><span id="manager-payments-pending-count">{{ $pendingPaymentsCount }}</span> Pendientes</small>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Comisiones Indicator -->
        <div class="col mb-3">
            <a href="{{ url('comisiones') }}" class="text-decoration-none text-reset h-100 w-100 d-block">
                <div class="card manager-card h-100" data-manager-kpi="commissions">
                    <div class="card-body">
                        <h6 class="text-muted mb-2"><i class="fas fa-chart-pie mr-1"></i> Comisiones</h6>
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <h4 class="mb-0" id="manager-commissions-total">${{ number_format($totalCommissions, 2) }}</h4>
                            <small class="text-primary font-weight-bold" id="manager-commissions-paid-percent">
                                {{ $totalCommissions > 0 ? round(($paidCommissions / $totalCommissions) * 100) : 0 }}% Pagadas
                            </small>
                        </div>
                        <div class="progress" style="height: 10px; border-radius: 5px;">
                            <div class="progress-bar bg-primary" id="manager-commissions-paid-progress" role="progressbar"
                                style="width: {{ $totalCommissions > 0 ? ($paidCommissions / $totalCommissions) * 100 : 0 }}%"
                                aria-valuenow="{{ $paidCommissions }}" aria-valuemin="0" aria-valuemax="{{ $totalCommissions }}"></div>
                            <div class="progress-bar bg-secondary" id="manager-commissions-pending-progress" role="progressbar"
                                style="width: {{ $totalCommissions > 0 ? ($pendingCommissions / $totalCommissions) * 100 : 0 }}%"
                                aria-valuenow="{{ $pendingCommissions }}" aria-valuemin="0" aria-valuemax="{{ $totalCommissions }}"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <small class="text-muted">$<span id="manager-commissions-paid">{{ number_format($paidCommissions, 2) }}</span> Pagadas</small>
                            <small class="text-muted">$<span id="manager-commissions-pending">{{ number_format($pendingCommissions, 2) }}</span> Pendientes</small>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Retenciones Indicator -->
        <div class="col mb-3">
            <a href="{{ route('admin.retenciones.index') }}" class="text-decoration-none text-white h-100 w-100 d-block">
                <div class="card manager-card h-100" data-manager-kpi="retentions" style="background: linear-gradient(135deg, #9a3412 0%, #c2410c 50%, #ea580c 100%);">
                    <div class="card-body d-flex flex-column justify-content-between" style="color:#fff;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-file-invoice mr-1"></i> Retenciones IVA</h6>
                            <i class="fas fa-file-invoice fa-2x" style="opacity:.35;"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-end gap-2 mb-1">
                                <h3 class="mb-0 mr-2 fw-bold" id="manager-retentions-count">{{ $retencionesPendientesCount }}</h3>
                                <p class="mb-0 small"><span id="manager-retentions-label">comprobante{{ $retencionesPendientesCount != 1 ? 's' : '' }} pendiente{{ $retencionesPendientesCount != 1 ? 's' : '' }}</span></p>
                            </div>
                            <small style="opacity:.8; font-size:12px;">
                                Bs. <span id="manager-retentions-amount">{{ number_format($retencionesPendientesBs, 2, ',', '.') }}</span> por validar
                            </small>
                        </div>
                        <div class="mt-2 {{ $retencionesPendientesCount > 0 ? '' : 'd-none' }}" id="manager-retentions-alert">
                            <span style="background:rgba(255,255,255,.2); border-radius:20px; padding:3px 10px; font-size:11px; font-weight:700; letter-spacing:.5px;">
                                <i class="fas fa-exclamation-circle mr-1"></i> REQUIERE ATENCIÓN
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Productos Indicator -->
        <div class="col mb-3 d-none">
            <a href="{{ url('order-inven') }}" class="text-decoration-none text-white h-100 w-100 d-block">
                <div class="card manager-card bg-gradient-danger text-white h-100">
                    <div class="card-body d-flex flex-column justify-content-center">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0"><i class="fas fa-box-open mr-1"></i> Productos</h6>
                            <i class="fas fa-box-open fa-2x opacity-50"></i>
                        </div>
                        <div class="d-flex align-items-end">
                            <h3 class="mb-0 mr-2">{{ $productsCount }}</h3>
                            <p class="mb-0 small opacity-75">Productos Totales</p>
                        </div>
                        <div class="progress mt-3" style="height: 5px; opacity: 0.5;">
                            <div class="progress-bar bg-white" role="progressbar" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

    </div>
        </div>
    </section>

    <!-- Menu Acordeon Centrado -->
    <div class="row justify-content-center mt-3">
        <div class="col-xs-12 col-sm-12 col-md-8 col-lg-8">
            <div class="card manager-card">
                <div class="manager-card-header">
                    <i class="fas fa-clock"></i> Nuevos Pedidos
                </div>
                <div class="card-body p-4 bg-light">

                    @php
                    $impuesto = DB::connection('company')->table('IMPUEST')->where('DIMPUEST', 'IVA')->value('PORCEN');
                    $orders = (new \App\Models\Pedido)->getPendingOrders();
                    $canReviewNewClients = auth()->user()->hasRole(['admin', 'admin_user', 'admin_pedidos']);
                    $groupedOrders = $orders->groupBy('seller_code')->map(function ($orders) {
                    return $orders->groupBy('id'); // Agrupar por cliente (RIF)
                    });
                    @endphp

                    <div class="modal" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" role="document">
                            <div class="modal-content text-center">
                                <div class="modal-body">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Procesando...</span>
                                    </div>
                                    <p class="mt-2">Procesando...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @if($groupedOrders->isEmpty())
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-5x text-muted mb-3"></i>
                        <h4 class="text-muted">No hay pedidos pendientes</h4>
                        <p class="text-secondary">No se han encontrado nuevas órdenes para procesar en este momento.</p>
                    </div>
                    @else
                    @foreach($groupedOrders as $clients)
                    @php
                    // Obtener el nombre del vendedor basado en el user_id
                    //$seller = \App\User::find($userId); // Ajusta según tu modelo de usuario

                    $clientsCollection = collect($clients);
                    $firstClient = $clientsCollection->first();
                    $clientsToReviewCount = $clientsCollection->map(function ($orders) {
                        return collect($orders)->first();
                    })->filter(function ($order) {
                        return trim((string) ($order->rif ?? '')) !== ''
                            && trim((string) ($order->registered_client_rif ?? '')) === '';
                    })->pluck('rif')->map(function ($rif) {
                        return strtoupper(trim((string) $rif));
                    })->unique()->count();
                    @endphp
                    <div class="card card-info collapsed-card">
                        <div class="card-header">
                            <h3 class="card-title d-flex align-items-center">
                                {{ @$firstClient[0]->seller_code }}
                                <span class="badge badge-light ml-2">
                                    {{ $clientsCollection->count() }} pedido{{ $clientsCollection->count() != 1 ? 's' : '' }}
                                </span>
                                @if($canReviewNewClients && $clientsToReviewCount > 0)
                                    <span class="badge badge-warning ml-2">
                                        <i class="fas fa-user-plus mr-1" aria-hidden="true"></i>
                                        {{ $clientsToReviewCount }} cliente{{ $clientsToReviewCount !== 1 ? 's' : '' }} por validar
                                    </span>
                                @endif
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0" style="display: none;">
                            <div class="client-info container pt-4">
                                <small class="text-danger"><i class="fa fa-info-circle"></i> Para modificar la cantidad o precio de un producto solo debe seleccionarlo e ingresar los valores deseados</small>
                            </div>
                            @foreach($clients as $rif => $orders)
                            @php
                            // Convertir a colección para poder usar first()
                            $ordersCollection = collect($orders);
                            // Obtener el primer pedido para acceder a la descripción
                            $firstOrder = $ordersCollection->first();
                            $isNewClient = trim((string) ($firstOrder->rif ?? '')) !== ''
                                && trim((string) ($firstOrder->registered_client_rif ?? '')) === '';
                            @endphp

                            <div class="client-info container pt-4" id="div_{{@$firstOrder->id}}">
                                @if (@$firstOrder->rif_foto)
                                <a href="#" onclick="event.preventDefault(); showRif('{{ $firstOrder->rif_foto }}')">
                                    <span class="text-danger hint--top" aria-label="Click para ver foto del RIF">
                                        <i class="fa fa-camera"></i>
                                    </span>
                                </a>
                                @endif
                                <a href="#" onclick="event.preventDefault(); changeClient('{{ $firstOrder }}')">
                                    <span class="client-name-highlight hint--top" aria-label="Click para cambiar el cliente">
                                        <span class="client-rif"><i class="fa fa-file-invoice mr-1"></i> #{{ $firstOrder->id }}</span>

                                        <i class="fas fa-user-tag"></i>
                                        <span>Cliente: {{ $firstOrder->descripcion ?? 'No disponible' }}</span>
                                        <span class="client-rif">RIF: {{ $firstOrder->rif }}</span>
                                    </span>
                                </a>
                                @if($isNewClient && $canReviewNewClients)
                                    <div class="mt-2 d-flex flex-wrap align-items-center">
                                        <span class="new-client-review" role="status">
                                            <i class="fas fa-user-plus" aria-hidden="true"></i>
                                            Cliente nuevo · validar datos
                                        </span>
                                        <a href="{{ route('admin.clientes.create-from-order', $firstOrder->id) }}"
                                            class="btn btn-sm btn-outline-warning ml-2 mt-1 mt-sm-0">
                                            <i class="fas fa-edit mr-1" aria-hidden="true"></i> Revisar y completar
                                        </a>
                                    </div>
                                @endif
                                @if (trim((string) ($firstOrder->observations ?? '')) !== '')
                                <button type="button" class="btn pedido-observaciones-btn ml-2 hint--top"
                                    data-toggle="modal" data-target="#pedido-observaciones-{{ $firstOrder->id }}"
                                    aria-haspopup="dialog" aria-controls="pedido-observaciones-{{ $firstOrder->id }}"
                                    aria-label="Ver observaciones del vendedor para el pedido #{{ $firstOrder->id }}">
                                    <i class="fas fa-comment-dots" aria-hidden="true"></i>
                                </button>
                                @push('pedido_observaciones_modals')
                                <div class="modal fade pedido-observaciones-modal" id="pedido-observaciones-{{ $firstOrder->id }}"
                                    tabindex="-1" role="dialog" aria-labelledby="pedido-observaciones-titulo-{{ $firstOrder->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <div>
                                                    <h5 class="modal-title" id="pedido-observaciones-titulo-{{ $firstOrder->id }}">Observaciones del pedido #{{ $firstOrder->id }}</h5>
                                                    <small class="text-muted">Vendedor: {{ $firstOrder->seller_code }}</small>
                                                </div>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="pedido-observaciones-mensaje">{{ $firstOrder->observations }}</div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endpush
                                @endif
                                <br>
                                @if (@$firstOrder->direccion)
                                <i class="fa fa-map-marker-alt"></i> {{ $firstOrder->direccion }}
                                @endif
                                
                                <br>
                                @if (@$firstOrder->telefono)
                                <i class="fa fa-phone"></i> {{ $firstOrder->telefono }}
                                @endif
                                @if (@$firstOrder->email)
                                <i class="fa fa-envelope pl-3"></i> {{ $firstOrder->email }}
                                @endif

                                @if (@$firstOrder->cdepos)
                                @php
                                $depos = (new \App\Models\Deposito)->where('CDEPOS', $firstOrder->cdepos)->first();
                                @endphp
                                @if (@$depos)
                                <i class="fa fa-warehouse pl-3"></i> {{ $depos->DDEPOS }}
                                @endif
                                @endif

                                @if (@$firstOrder->zona_nombre)
                                <br>
                                <span class="badge badge-info mt-2">
                                    <i class="fa fa-map-marked-alt mr-1"></i> Zona Vendedor: {{ $firstOrder->zona_nombre }}
                                </span>
                                @endif

                                <span class="float-right">
                                    <span class="badge badge-info">
                                        <i class="fa fa-calendar"> {{formatoFechaDMA(@$firstOrder->created_at)}}</i>
                                    </span>
                                </span>
                                @if(@$firstOrder->descuento)
                                <div class="row pt-2">
                                    <div class="col-md-12 text-danger">Descuento por Pago en Divisa: <b>
                                            {{@$firstOrder->descuento}}%</b></div>
                                </div>
                                @endif
                                <hr>
                                <ul class="products-list product-list-in-card pl-2 pr-2">
                                    @php
                                    $total = 0;
                                    $n = 0;
                                    $iva = 0;
                                    @endphp
                                    @foreach($ordersCollection as $order)
                                    @php
                                    $total += ($order->precio_dolar * $order->cantidad);
                                    $n += $order->cantidad;
                                    $estilo = $order->pago == 'Bs' ? 'primary' : 'success';
                                    $pago = $order->pago == 'Bs' ? 'Bs' : '$';
                                    //$simbolo = '$/' . $pago;
                                    $simbolo = 'Ref';
                                    $iva_bs = $order->iva_bs;
                                    $iva += $order->iva>0 && $order->factura=='SI' ? ($order->precio_dolar * $order->cantidad)*($order->iva/100) : 0;
                                    @endphp
                                    <li class="item">
                                        <a href="#" onclick="event.preventDefault(); changeProduct('{{ $order->id }}', '{{ $order->codigo_inven }}', '{{ $order->cantidad }}','{{ $order->precio_dolar }}', '{{ $order->pago }}')" style="color: unset !important">
                                            <div class="product-info">
                                                <span class="product-title text-default"> {{ $order->codigo_inven }} - {!! $order->inven_descr !!}
                                                    <span class="badge badge-{{$estilo}} float-right" id="p_tot_{{$order->id}}_{{$order->codigo_inven}}">{{ $simbolo }} {{ number_format($order->precio_dolar * $order->cantidad, 2, ',', '.') }}</span>
                                                </span>
                                                <span class="product-description">
                                                    <p id="p_product_{{$order->id}}_{{$order->codigo_inven}}">
                                                        Cant.: {{$order->cantidad}}
                                                        <span class="pl-4"> Monto: {{$simbolo}} {{ number_format($order->precio_dolar, 2, ',', '.') }}</span>
                                                    </p>
                                                </span>
                                            </div>
                                        </a>
                                    </li>
                                    @endforeach
                                </ul>
                                <div class="row">
                                    <div class="col-xs-12 col-sm-12 col-md-3 col-lg-3 w-100">
                                        <div class="">
                                            <span class="text-small w-100" id="n_{{$order->id}}">
                                                <b>Items:</b> {{@$n}}
                                            </span>

                                            <br>
                                            <?php
                                            $base = $total;
                                            //$porc_iva = $impuesto ? $impuesto : 0; 
                                            //$iva= @$total*($porc_iva/100); 
                                            $retencion = @$firstOrder->cliageret ? ($iva * (@$firstOrder->porc_retencion / 100)) : 0;
                                            $total = $base + ($iva - $retencion);
                                            $retencion_bs = ($iva_bs * @$firstOrder->porc_retencion / 100);
                                            ?>
                                            <b>IVA Bs:</b>
                                            <span
                                                id="iva_{{ $order->id }}_{{ $order->codigo_inven }}">
                                                {{ number_format($iva_bs, 2, ',', '.') }}
                                            </span>
                                            <br>
                                            @if ($order->factura=='SI')
                                            <span class="badge badge-info">Factura</span>
                                            @else
                                            <span class="badge badge-warning">Nota</span>
                                            @endif

                                        </div>

                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-3 col-lg-3">
                                        <div class="">
                                            <span class="text-small" id="iva_{{$order->id}}">
                                                @if (@$firstOrder->porc_retencion && $firstOrder->porc_retencion > 0)
                                                <b>% Retenc.</b> {{ @$firstOrder->porc_retencion }}%
                                                <br>
                                                (Ret. Bs.:
                                                <span
                                                    id="retencion_{{ $order->id }}_{{ $order->codigo_inven }}">
                                                    {{ number_format($retencion_bs, 2, ',', '.') }}
                                                </span>
                                                )
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                                        <div class="container">
                                            <div class="alert alert-danger alert-dismissible w-100">
                                                <i class="icon fa fa-calculator"></i>
                                                <b id="gran_total_{{$order->id}}">
                                                    TOTAL: Ref {{number_format($total, 2, ',', '.')}}
                                                </b>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-xs-12 col-sm-12 col-md-3 pt-2">
                                        <a href="{{ route('admin.pedidos_editor.edit', @$firstOrder->id) }}" class="btn btn-outline-primary btn-block pt-2 hint--top" aria-label="Editar Pedido"><i class="fa fa-edit"></i> Editar Pedido</a>
                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-3 pt-2">

                                        <a id="btn_APROBADO_{{@$firstOrder->id}}" href="javascript:void(0)" onclick="event.preventDefault(); approveOrCancelOrder('{{@$firstOrder->id}}', 'APROBADO')" class="btn btn-outline-success btn-block pt-2 hint--top" aria-label="Aprobar Pedido"><i class="fa fa-check"></i> Aprobar</a>
                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-3 pt-2">
                                        <a id="btn_RECHAZADO_{{@$firstOrder->id}}" href="javascript:void(0)" onclick="event.preventDefault(); approveOrCancelOrder('{{@$firstOrder->id}}', 'RECHAZADO')" class="btn btn-outline-danger btn-block pt-2 hint--top" aria-label="Rechazar Pedido"><i class="fa fa-trash"></i> Rechazar</a>
                                    </div>
                                    <div class="col-xs-12 col-sm-12 col-md-3 pt-2">
                                        <div class="d-flex align-items-stretch">
                                            <a target="_blank" href="{{url('print-order/' . @$firstOrder->id)}}" class="btn btn-outline-info flex-fill pt-2 hint--top" aria-label="Imprimir Pedido"><i class="fa fa-print"></i> Imprimir</a>
                                            <a target="_blank" href="{{url('print-order-ticket/' . @$firstOrder->id)}}" class="btn btn-outline-secondary ml-2 px-3 pt-2 hint--top" aria-label="Imprimir Recibo"><i class="fas fa-receipt"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <div class="card-footer text-center" style="display: none;">
                        </div>
                    </div>
                    @endforeach
                    @endif


                </div>
            </div>
            <section class="card manager-card activity-feed-panel mt-3" aria-labelledby="activity-feed-title">
                <div class="activity-feed-header">
                    <span class="activity-heading-mark"><i class="fas fa-comments"></i></span>
                    <div class="flex-fill">
                        <h5 class="mb-0" id="activity-feed-title">Actividad reciente</h5>
                        <small class="text-muted">Movimientos comerciales</small>
                    </div>
                    <span class="activity-total">{{ $recentActivity->count() }} eventos</span>
                </div>
                <div class="card-body bg-white py-0">
                    @php
                        $activityCategories = [
                            'order' => ['label' => 'Pedidos', 'icon' => 'fa-shopping-bag', 'color' => 'text-success'],
                            'payment' => ['label' => 'Pagos', 'icon' => 'fa-money-bill-wave', 'color' => 'text-warning'],
                            'retention' => ['label' => 'Retenciones', 'icon' => 'fa-file-invoice', 'color' => 'text-danger'],
                        ];
                    @endphp
                    <div class="activity-accordion" id="activityFeedAccordion">
                        @foreach($activityCategories as $type => $category)
                            @php
                                $categoryEvents = $recentActivity->where('type', $type);
                            @endphp
                            <div class="activity-category">
                                <h6 class="mb-0">
                                    <button class="activity-category-toggle collapsed" type="button" data-toggle="collapse"
                                        data-target="#activity-{{ $type }}" aria-expanded="false" aria-controls="activity-{{ $type }}">
                                        <i class="fas {{ $category['icon'] }} {{ $category['color'] }} mr-2"></i>
                                        {{ $category['label'] }}
                                        <span class="badge badge-light ml-2">{{ $categoryEvents->count() }}</span>
                                        <i class="fas fa-chevron-down activity-chevron"></i>
                                    </button>
                                </h6>
                                <div id="activity-{{ $type }}" class="collapse" data-parent="#activityFeedAccordion">
                                    <div class="row pt-2 pb-3">
                                        @forelse($categoryEvents as $activity)
                                    <div class="col-12 mb-3">
                                                <article class="activity-feed-item {{ $activity->type }} p-3">
                                            @php
                                                $payment = $activity->type === 'payment' ? $activity->payment : null;
                                                $isBolivares = $payment && in_array(mb_strtolower((string) $payment->moneda_pago), ['bs', 'bolívares', 'bolivares'], true);
                                                $amount = $payment ? ($isBolivares && (float) $payment->monto_bs > 0 ? $payment->monto_bs : $payment->monto) : 0;
                                                $currency = $payment ? ($isBolivares ? 'Bs.' : ($payment->moneda_pago === 'No Indicado' ? 'moneda no indicada' : '$')) : '';
                                                $method = $payment ? (optional($payment->tipo_pago)->DPAGO ?: optional($payment->pago_destino)->nombre ?: 'método no indicado') : '';
                                                $activityTitle = $activity->type === 'order'
                                                    ? 'Nuevo pedido registrado'
                                                    : ($activity->type === 'payment' ? 'Nuevo pago recibido' : 'Comprobante de retención cargado');
                                            @endphp

                                            <div class="activity-feed-topline">
                                                <div class="activity-feed-heading">
                                                    <span class="activity-feed-badge">
                                                        <i class="fas {{ $category['icon'] }}" aria-hidden="true"></i>
                                                        {{ $category['label'] }}
                                                    </span>
                                                    <h6 class="activity-feed-title">{{ $activityTitle }}</h6>
                                                </div>
                                                <time class="activity-feed-time" datetime="{{ $activity->occurred_at->toIso8601String() }}"
                                                    title="{{ $activity->occurred_at->format('d/m/Y H:i') }}">
                                                    {{ $activity->occurred_at->diffForHumans() }}
                                                </time>
                                            </div>

                                            <div class="activity-feed-details">
                                                <p class="activity-feed-message">
                                                    <strong>{{ $activity->seller }}</strong>
                                                    @if($activity->type === 'order')
                                                            registró un nuevo pedido para <strong>{{ $activity->client }}</strong>
                                                            @if(trim((string) $activity->observations) !== '')
                                                                con observaciones: “{{ $activity->observations }}”
                                                            @else
                                                                sin observaciones adicionales.
                                                            @endif
                                                        @elseif($activity->type === 'payment')
                                                            registró un pago para <strong>{{ $activity->client }}</strong>
                                                            @if($activity->order_ids->isNotEmpty())
                                                                en los pedidos <strong>{{ $activity->order_ids->map(function ($id) { return '#' . $id; })->implode(', ') }}</strong>
                                                            @endif
                                                            por <strong>{{ $currency }} {{ number_format((float) $amount, 2, ',', '.') }}</strong>
                                                            en <strong>{{ $method }}</strong>.
                                                        @else
                                                            cargó un comprobante de retención para <strong>{{ $activity->client }}</strong>.
                                                    @endif
                                                </p>

                                                <div class="activity-feed-footer">
                                                    @if($activity->type === 'order')
                                                        <a href="{{ url('pedidos/pdf/' . $activity->order_id) }}" target="_blank" rel="noopener" class="activity-feed-link small">
                                                            Ver pedido <i class="fas fa-arrow-right ml-2"></i>
                                                        </a>
                                                    @elseif($activity->type === 'retention')
                                                        <a href="{{ route('admin.retenciones.index', ['cliente' => $activity->client]) }}" class="activity-feed-link small">
                                                            Revisar retenciones <i class="fas fa-arrow-right ml-2"></i>
                                                        </a>
                                                    @else
                                                        <a href="{{ url('admin/pagos/aprobar') }}" class="activity-feed-link small">
                                                            Ver pagos <i class="fas fa-arrow-right ml-2"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                                </article>
                                            </div>
                                        @empty
                                            <div class="col-12 py-2 text-muted small">No hay eventos recientes en esta categoría.</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @php
                    $activityTrendMax = max(1, $activityTrend->max(function ($day) {
                        return max($day['orders'], $day['payments'], $day['retentions']);
                    }));
                    $activityOrdersTotal = $activityTrend->sum('orders');
                    $activityPaymentsTotal = $activityTrend->sum('payments');
                    $activityRetentionsTotal = $activityTrend->sum('retentions');
                @endphp
                <div class="activity-trend" id="manager-activity-trend">
                    <div class="activity-trend-header">
                        <div>
                            <h6 class="activity-trend-title">Actividad de los últimos 7 días</h6>
                            <small class="activity-trend-subtitle">Movimientos registrados por día</small>
                        </div>
                        <a href="{{ url('lista-productos') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-tags mr-1" aria-hidden="true"></i> Lista de precios
                        </a>
                    </div>
                    <div class="activity-trend-legend" aria-label="Leyenda del gráfico">
                        <span class="activity-trend-legend-item"><span class="activity-trend-dot" style="background:#2f8f78;"></span> Pedidos</span>
                        <span class="activity-trend-legend-item"><span class="activity-trend-dot" style="background:#d29a35;"></span> Pagos</span>
                        <span class="activity-trend-legend-item"><span class="activity-trend-dot" style="background:#c65a4a;"></span> Retenciones</span>
                    </div>
                    <div class="activity-trend-chart" id="manager-activity-chart" role="img" aria-label="Cantidad de pedidos, pagos y retenciones registrados en los últimos siete días">
                        @foreach($activityTrend as $day)
                            @php($dayTotal = $day['orders'] + $day['payments'] + $day['retentions'])
                            <div class="activity-trend-day" data-trend-day="{{ $day['key'] }}" title="{{ $day['label'] }}: {{ $day['orders'] }} pedidos, {{ $day['payments'] }} pagos, {{ $day['retentions'] }} retenciones">
                                <span class="activity-trend-total" data-trend-total>{{ $dayTotal ?: '' }}</span>
                                <div class="activity-trend-bars">
                                    <span class="activity-trend-bar orders" data-trend-bar="orders" title="Pedidos: {{ $day['orders'] }}" style="height: {{ $day['orders'] > 0 ? max(4, round(($day['orders'] / $activityTrendMax) * 100)) : 0 }}%;"></span>
                                    <span class="activity-trend-bar payments" data-trend-bar="payments" title="Pagos: {{ $day['payments'] }}" style="height: {{ $day['payments'] > 0 ? max(4, round(($day['payments'] / $activityTrendMax) * 100)) : 0 }}%;"></span>
                                    <span class="activity-trend-bar retentions" data-trend-bar="retentions" title="Retenciones: {{ $day['retentions'] }}" style="height: {{ $day['retentions'] > 0 ? max(4, round(($day['retentions'] / $activityTrendMax) * 100)) : 0 }}%;"></span>
                                </div>
                                <span class="activity-trend-label">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="activity-trend-summary">
                        <span>Pedidos: <strong data-trend-summary="orders">{{ $activityOrdersTotal }}</strong></span>
                        <span>Pagos: <strong data-trend-summary="payments">{{ $activityPaymentsTotal }}</strong></span>
                        <span>Retenciones: <strong data-trend-summary="retentions">{{ $activityRetentionsTotal }}</strong></span>
                    </div>
                    <small class="activity-trend-subtitle d-block mt-2 {{ ($activityOrdersTotal + $activityPaymentsTotal + $activityRetentionsTotal) > 0 ? 'd-none' : '' }}" id="manager-activity-empty">Sin movimientos registrados durante este período.</small>
                </div>
            </section>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-4 col-lg-4">

            <div class="card manager-card">
                <div class="manager-card-header">
                    @if (Auth::user()->company->logo)
                    <img src="{{ asset('storage/logos/' . Auth::user()->company->logo) }}" alt="Logo"
                        class="company-logo">
                    @else
                    <img src="{{ asset('imgs/favicon.png') }}" alt="Logo" class="company-logo">
                    @endif
                    <h2 class="company-name text-default">{{ Auth::user()->company->name }}</h2>
                    <p class="mb-0 text-white-50"><small>Panel Administrativo</small></p>
                </div>

                <div class="card-body p-4 bg-light">
                    <div class="accordion manager-accordion" id="accordionManager">



                        <!-- INVENTARIO -->
                        <div class="card">
                            <div class="card-header" id="headingInventario">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseInventario" aria-expanded="false"
                                    aria-controls="collapseInventario">
                                    <span>
                                        <i class="fas fa-boxes icon-main"></i> Inventario
                                        <span class="label-report-new"><i class="fas fa-bell"></i> Nuevo</span>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapseInventario" class="collapse" aria-labelledby="headingInventario"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('order-inven') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-tag"></i> Productos
                                        </a>
                                        <a href="{{ url('admin/producto-bultos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-box-open"></i> Definir Bultos
                                        </a>
                                        <a href="{{ url('modificar-precios') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-tags"></i> Modificar Precios
                                        </a>
                                        <a href="{{ url('modificar-comisiones') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-percentage"></i> Modificar Comisiones
                                        </a>
                                        <a href="{{ url('productos-futuros') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-clock"></i> Productos por Llegar
                                        </a>
                                        <a href="{{ url('marketing') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-bullhorn"></i> Marketing
                                        </a>
                                        <a href="{{ url('admin/productos/movimiento') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-exchange-alt"></i> Movimientos de producto
                                        </a>
                                        @if (Auth::user()->canManageInventoryAdjustments())
                                            <a href="{{ route('admin.inventario.ajustes.index') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-boxes"></i> Ajustes y movimientos de existencias
                                            </a>
                                        @endif
                                        <a href="{{ url('inventario-inicial') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-warehouse"></i> Inventario Inicial
                                        </a>
                                        @if (Auth::user()->canManagePurchases())
                                            <a href="{{ route('admin.compras.index') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-file-invoice-dollar"></i> Gestión de Compras
                                                <span class="label-report-new"><i class="fas fa-bell"></i> Nuevo</span>
                                            </a>
                                        @endif
                                        <a href="{{ url('/admin/productos/auditoria') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-clipboard-check"></i> Auditoria de productos
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        

                        <!-- PEDIDOS -->
                        <div class="card">
                            <div class="card-header" id="headingPedidos">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapsePedidos" aria-expanded="false"
                                    aria-controls="collapsePedidos">
                                    <span><i class="fas fa-shopping-bag icon-main"></i> Pedidos
                                    <span class="label-report-new"><i class="fas fa-bell"></i></span></span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapsePedidos" class="collapse" aria-labelledby="headingPedidos"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('admin/pedidos-gestion') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-check"></i> Gestión de Pedidos (nuevo)
                                        </a>
                                        <a href="{{ route('admin.pedidos_editor.index') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-edit"></i> Editor de Pedidos
                                        </a>
                                        <a href="{{ url('pedidos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-clipboard-list"></i> Gestión de Pedidos
                                        </a>
                                        <a href="{{ url('despachos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-truck"></i> Despachos
                                        </a>
                                        <a href="{{ url('admin/pedidos-iva-modificar') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-calculator"></i> Ajustar Montos
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- LOGISTICA -->
                        <div class="card">
                            <div class="card-header" id="headingLogistica">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseLogistica" aria-expanded="false"
                                    aria-controls="collapseLogistica">
                                    <span>
                                        <i class="fas fa-truck-loading icon-main"></i> Logistica
                                        <span class="label-report-new"><i class="fas fa-bell"></i></span>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapseLogistica" class="collapse" aria-labelledby="headingLogistica"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ route('admin.logistica.index') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-boxes"></i> Gestion
                                        </a>
                                        <a href="{{ route('admin.logistica.dashboard') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-chart-line"></i> Reportes
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PAGOS -->
                        <div class="card">
                            <div class="card-header" id="headingPagos">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapsePagos" aria-expanded="false" aria-controls="collapsePagos">
                                    <span>
                                        <i class="fas fa-money-bill-wave icon-main"></i> Pagos
                                        <span class="label-report-new"><i class="fas fa-bell"></i></span>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapsePagos" class="collapse" aria-labelledby="headingPagos"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('admin/pagos/aprobar') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-check-double"></i> Recibidos
                                        </a>
                                        <a href="{{ url('admin/pagos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-file-invoice-dollar"></i> Reporte de Pagos
                                        </a>
                                        <a href="{{ url('admin/conciliacion-bancaria') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-random"></i> Conciliación Bancaria
                                        </a>
                                        <a href="{{ url('admin/auditoria-pagos') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-search-dollar"></i> Auditoría de Pagos
                                        </a>
                                        <a href="{{ url('admin/cuentas-por-cobrar') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-balance-scale"></i> Cuentas por Cobrar
                                        </a>
                                        <a href="{{ url('comisiones') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-chart-pie"></i> Pago de Comisiones
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- VENDEDORES -->
                        <div class="card">
                            <div class="card-header" id="headingVendedores">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseVendedores" aria-expanded="false"
                                    aria-controls="collapseVendedores">
                                    <span>
                                        <i class="fas fa-users icon-main"></i> Vendedores
                                        <span class="label-report-new d-none"><i class="fas fa-bell"></i></span>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapseVendedores" class="collapse" aria-labelledby="headingVendedores"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('vendedores') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-user-edit"></i> Gestión
                                        </a>
                                        @if (Auth::user()->canViewSellerBirthdayReminders())
                                            <a href="{{ route('vendedores.cumpleaneros.mes') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-birthday-cake"></i> Cumpleñeros del Mes
                                            </a>
                                        @endif
                                        <a href="{{ url('/comisiones/estado-cuenta') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-calculator"></i> Estado de Cuenta
                                        </a>
                                        <a href="{{ url('descuentos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-percent"></i> Descuentos
                                        </a>
                                        <a href="{{ url('/admin/cliente-vendedor') }}"
                                            class="list-group-item list-group-item-action report-highlight">
                                            <i class="fas fa-address-card"></i> Clientes Asociados
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MAESTROS -->
                        <div class="card">
                            <div class="card-header" id="headingMaestros">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseMaestros" aria-expanded="false"
                                    aria-controls="collapseMaestros">
                                    <span><i class="fas fa-database icon-main"></i> Maestros</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div id="collapseMaestros" class="collapse" aria-labelledby="headingMaestros"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('pago_destinos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-university"></i> Tipos de Pago/Bancos
                                        </a>
                                        <a href="{{ url('banks') }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-university"></i> Bancos Clientes
                                        </a>
                                        <a href="{{ route('admin.clientes.index') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-address-book"></i> Gestión de Clientes
                                        </a>
                                        <a href="{{ url('zonas') }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-map-marker-alt"></i> Zonas
                                        </a>
                                        <a href="{{ url('tipprod') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-layer-group"></i> Tipos de Producto
                                        </a>
                                        <a href="{{ url('dpto') }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-building"></i> Departamentos
                                        </a>
                                        <a href="{{ url('unimed') }}" class="list-group-item list-group-item-action">
                                            <i class="fas fa-ruler"></i> Unidades de Medida
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- REPORTES -->
                        <div class="card">
                            <div class="card-header" id="headingReport">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseReport" aria-expanded="false" aria-controls="collapseReport">
                                    <span>
                                        <i class="fas fa-chart-line icon-main"></i> Reportes
                                        <span class="label-report-new"><i class="fas fa-bell"></i></span>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>

                            <div id="collapseReport" class="collapse" aria-labelledby="headingReport"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('admin/reportes/inventario-deposito') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-warehouse"></i> Inventario por Depósito
                                        </a>
                                        <a href="{{ url('admin/reportes/inventario') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-tags"></i> Inventario General
                                        </a>
                                        <a href="{{ url('admin/reportes/inventario-dashboard') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-chart-bar"></i> Gráficas de Inventario
                                        </a>
                                        <a href="{{ route('admin.reportes.clientes.inactivos') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-bell text-warning"></i> Clientes Inactivos <span class="badge badge-warning ml-2">Nuevo</span>
                                        </a>
                                        @if (Auth::user()->isAdministrator() || Auth::user()->hasRole('admin_pedidos'))
                                            <a href="{{ route('admin.reportes.clientes.multivendedor') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-user-friends text-warning"></i> Clientes con varios vendedores
                                            </a>
                                            <a href="{{ route('admin.reportes.clientes.por-vendedor') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-user-tag text-primary"></i> Clientes por vendedor
                                            </a>
                                        @endif
                                        @if (Auth::user()->canViewTopClientsReport())
                                            <a href="{{ route('admin.reportes.clientes.mejores-vendedor') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-trophy text-warning"></i> Mejores clientes por vendedor <span class="badge badge-info ml-2">Nuevo</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.reportes.vendedores.analisis') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-bullseye text-info"></i> Analisis de Vendedores <span class="badge badge-info ml-2">Nuevo</span>
                                        </a>
                                        <a href="{{ route('admin.reportes.vendedor.360') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-user-tie"></i> Vision 360 Vendedor <span class="badge badge-info ml-2">Nuevo</span>
                                        </a>
                                        <a href="{{ route('admin.reportes.cliente.360') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-users"></i> Vision 360 Cliente <span class="badge badge-primary ml-2">Nuevo</span>
                                        </a>
                                        <a href="{{ route('admin.reportes.producto.360') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-box-open"></i> Vision 360 Producto <span class="badge badge-success ml-2">Nuevo</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CONFIGURACION -->
                        <div class="card">
                            <div class="card-header" id="headingConfig">
                                <button class="btn btn-header collapsed" type="button" data-toggle="collapse"
                                    data-target="#collapseConfig" aria-expanded="false" aria-controls="collapseConfig">
                                    <span><i class="fas fa-cogs icon-main"></i> Configuración</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>

                            <div id="collapseConfig" class="collapse" aria-labelledby="headingConfig"
                                data-parent="#accordionManager">
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        <a href="{{ url('descuento-global') }}"
                                            class="list-group-item list-group-item-action">
                                            <i class="fas fa-percentage"></i> Descuento Global
                                        </a>
                                        @if (Auth::user()->canManageOcrSettings())
                                            <a href="{{ route('admin.ocr.settings') }}"
                                                class="list-group-item list-group-item-action">
                                                <i class="fas fa-camera"></i> Configuración del OCR
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
        

    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    const alertsPanel = document.getElementById('manager-alerts');
    const refreshButton = document.getElementById('manager-alerts-refresh');
    const alertsContent = document.getElementById('manager-alerts-content');
    const updatedLabel = document.getElementById('manager-alerts-updated');
    const numberFormat = new Intl.NumberFormat('es-VE');
    const amountFormat = new Intl.NumberFormat('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const commissionFormat = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const percent = (value, total) => total > 0 ? Math.round((value / total) * 100) : 0;

    const setProgress = (id, value, total) => {
        const progress = document.getElementById(id);
        const percentage = percent(value, total);
        progress.style.width = `${percentage}%`;
        progress.setAttribute('aria-valuenow', value);
        progress.setAttribute('aria-valuemax', total);
    };

    const updateTrend = (trend) => {
        const chartMaximum = Math.max(1, ...trend.map((day) => Math.max(day.orders, day.payments, day.retentions)));
        const totals = { orders: 0, payments: 0, retentions: 0 };
        const chart = document.getElementById('manager-activity-chart');
        chart.replaceChildren();

        trend.forEach((day) => {
            const dayTotal = day.orders + day.payments + day.retentions;
            const column = document.createElement('div');
            column.className = 'activity-trend-day';
            column.dataset.trendDay = day.key;
            column.title = `${day.label}: ${day.orders} pedidos, ${day.payments} pagos, ${day.retentions} retenciones`;
            const totalLabel = document.createElement('span');
            totalLabel.className = 'activity-trend-total';
            totalLabel.textContent = dayTotal || '';
            column.appendChild(totalLabel);

            const bars = document.createElement('div');
            bars.className = 'activity-trend-bars';
            ['orders', 'payments', 'retentions'].forEach((type) => {
                const count = day[type];
                const bar = document.createElement('span');
                bar.className = `activity-trend-bar ${type}`;
                bar.style.height = count > 0 ? `${Math.max(4, Math.round((count / chartMaximum) * 100))}%` : '0%';
                bar.title = `${type === 'orders' ? 'Pedidos' : (type === 'payments' ? 'Pagos' : 'Retenciones')}: ${count}`;
                bars.appendChild(bar);
                totals[type] += count;
            });
            column.appendChild(bars);

            const dateLabel = document.createElement('span');
            dateLabel.className = 'activity-trend-label';
            dateLabel.textContent = day.label;
            column.appendChild(dateLabel);
            chart.appendChild(column);
        });

        Object.entries(totals).forEach(([type, count]) => {
            document.querySelector(`[data-trend-summary="${type}"]`).textContent = numberFormat.format(count);
        });
        document.getElementById('manager-activity-empty').classList.toggle(
            'd-none',
            totals.orders + totals.payments + totals.retentions > 0
        );
    };

    refreshButton.addEventListener('click', async function() {
        refreshButton.disabled = true;
        alertsPanel.classList.add('is-refreshing');
        alertsPanel.classList.remove('has-error');
        alertsContent.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch('{{ route("manager.dashboard.signals") }}', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`La actualización respondió con estado ${response.status}`);
            }

            const result = await response.json();
            const signals = result.signals;
            const orders = signals.orders;
            const payments = signals.payments;
            const commissions = signals.commissions;
            const retentions = signals.retentions;

            document.getElementById('pedidos-sin-cruce-count').textContent = numberFormat.format(signals.unmatched_orders);
            const clientsProgress = document.getElementById('manager-clients-progress');
            clientsProgress.style.width = signals.unmatched_orders > 0 ? '100%' : '0%';
            clientsProgress.setAttribute('aria-valuenow', signals.unmatched_orders > 0 ? 1 : 0);

            document.getElementById('manager-orders-total').textContent = numberFormat.format(orders.total);
            document.getElementById('manager-orders-created-today').textContent = numberFormat.format(orders.created_today);
            document.getElementById('manager-orders-approved-percent').textContent = `${percent(orders.approved, orders.total)}% Aprobados`;
            document.getElementById('manager-orders-approved-count').textContent = numberFormat.format(orders.approved);
            document.getElementById('manager-orders-pending-count').textContent = numberFormat.format(orders.pending);
            setProgress('manager-orders-approved-progress', orders.approved, orders.total);
            setProgress('manager-orders-pending-progress', orders.pending, orders.total);

            document.getElementById('manager-payments-total').textContent = numberFormat.format(payments.total);
            document.getElementById('manager-payments-approved-percent').textContent = `${percent(payments.approved, payments.total)}% Procesados`;
            document.getElementById('manager-payments-approved-count').textContent = numberFormat.format(payments.approved);
            document.getElementById('manager-payments-pending-count').textContent = numberFormat.format(payments.pending);
            setProgress('manager-payments-approved-progress', payments.approved, payments.total);
            setProgress('manager-payments-pending-progress', payments.pending, payments.total);

            document.getElementById('manager-commissions-total').textContent = `$${commissionFormat.format(commissions.total)}`;
            document.getElementById('manager-commissions-paid-percent').textContent = `${percent(commissions.paid, commissions.total)}% Pagadas`;
            document.getElementById('manager-commissions-paid').textContent = commissionFormat.format(commissions.paid);
            document.getElementById('manager-commissions-pending').textContent = commissionFormat.format(commissions.pending);
            setProgress('manager-commissions-paid-progress', commissions.paid, commissions.total);
            setProgress('manager-commissions-pending-progress', commissions.pending, commissions.total);

            document.getElementById('manager-retentions-count').textContent = numberFormat.format(retentions.count);
            document.getElementById('manager-retentions-label').textContent = `comprobante${retentions.count === 1 ? '' : 's'} pendiente${retentions.count === 1 ? '' : 's'}`;
            document.getElementById('manager-retentions-amount').textContent = amountFormat.format(retentions.amount);
            document.getElementById('manager-retentions-alert').classList.toggle('d-none', retentions.count === 0);

            updateTrend(result.activity_trend);
            alertsPanel.querySelectorAll('[data-manager-kpi]').forEach((card) => {
                card.classList.remove('is-updated');
                void card.offsetWidth;
                card.classList.add('is-updated');
            });

            updatedLabel.textContent = `Actualizado ${result.updated_at}`;
        } catch (error) {
            console.error('Error al actualizar los indicadores gerenciales', error);
            alertsPanel.classList.add('has-error');
        } finally {
            refreshButton.disabled = false;
            alertsPanel.classList.remove('is-refreshing');
            alertsContent.setAttribute('aria-busy', 'false');
        }
    });
});
</script>
@endpush

@stack('pedido_observaciones_modals')

@include('layouts.partials.order_modal')
@include('layouts.partials.seller_modal')
@include('layouts.partials.order_functions')
@endsection