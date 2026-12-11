@extends('layouts.admin')

@section('title', 'Calendar Management')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f8fafc;
            --bg-sidebar: #0c2332;
            --bg-sidebar-hover: #163244;
            --color-primary: #0284c7;
            --color-primary-dark: #0369a1;
            --color-text-main: #0f172a;
            --color-text-muted: #64748b;
            --color-border: #e2e8f0;
            --color-border-dark: #cbd5e1;
            --color-badge-type: #521822; /* Burgundy / Maroon from design */
            --color-booked: #0284c7;
            --color-unavailable: #1e293b;
            --color-available: #e2e8f0;
        }

        [v-cloak] { display: none; }

        /* Application Layout */
        .app-layout {
            display: block;
            width: 100%;
        }

        /* Sidebar Styling */
        .app-sidebar {
            width: 250px;
            background-color: var(--bg-sidebar);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            padding: 1.5rem 1rem;
        }

        .brand-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-bottom: 2rem;
            text-decoration: none;
            color: #ffffff;
        }

        .brand-logo-svg {
            width: 32px;
            height: 32px;
            stroke: #ffffff;
        }

        .brand-title {
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            line-height: 1.1;
        }

        .brand-sub {
            font-size: 0.65rem;
            color: #94a3b8;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .sidebar-section-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.75rem;
            font-weight: 700;
            padding-left: 0.5rem;
        }

        .sidebar-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.65rem 0.85rem;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.15s ease;
        }

        .sidebar-link:hover {
            background-color: var(--bg-sidebar-hover);
            color: #ffffff;
        }

        .sidebar-link.active {
            background-color: var(--color-primary);
            color: #ffffff;
            font-weight: 600;
        }

        .sidebar-link svg {
            width: 18px;
            height: 18px;
            stroke-width: 2;
            flex-shrink: 0;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            background-color: var(--color-primary);
            color: #ffffff;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            transition: background-color 0.15s;
            border: none;
            cursor: pointer;
            width: 100%;
        }

        .btn-logout:hover {
            background-color: var(--color-primary-dark);
        }

        /* Main Workspace Container */
        .main-workspace {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow-y: auto;
        }

        /* Top Header Navigation */
        .workspace-topbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--color-border);
            padding: 0.85rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .search-container {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            background-color: #f8fafc;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 0.45rem 0.9rem;
            width: 480px;
            max-width: 100%;
        }

        .search-container input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 0.85rem;
            color: var(--color-text-main);
            width: 100%;
        }

        .search-container input::placeholder {
            color: #94a3b8;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .icon-btn-ghost {
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            position: relative;
            padding: 0.35rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon-btn-ghost:hover {
            color: var(--color-text-main);
            background-color: #f1f5f9;
        }

        .notification-indicator {
            position: absolute;
            top: 2px;
            right: 2px;
            width: 8px;
            height: 8px;
            background-color: #ef4444;
            border-radius: 50%;
        }

        .admin-profile-pill {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--color-text-main);
        }

        .admin-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: #0c2332;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
        }

        /* Workspace Content Body */
        .workspace-content {
            padding: 1.75rem 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .page-header-group {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .page-heading {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.95rem;
            font-weight: 700;
            color: #0f172a;
        }

        .page-subheading {
            font-size: 0.88rem;
            color: var(--color-text-muted);
        }

        /* Calendar Controls Toolbar */
        .calendar-toolbar {
            background-color: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .toolbar-left-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .view-mode-toggle {
            display: inline-flex;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            overflow: hidden;
        }

        .view-btn {
            background: #ffffff;
            border: none;
            padding: 0.4rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: all 0.15s;
        }

        .view-btn.active {
            background-color: #1e293b;
            color: #ffffff;
        }

        .month-navigator {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .nav-arrow-btn {
            background: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #475569;
            transition: background 0.15s;
        }

        .nav-arrow-btn:hover {
            background-color: #f1f5f9;
        }

        .month-label-display {
            font-size: 0.92rem;
            font-weight: 700;
            min-width: 90px;
            text-align: center;
        }

        .btn-today-pill {
            background: #ffffff;
            border: 1px solid var(--color-border);
            padding: 0.38rem 0.9rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            color: #334155;
        }

        .btn-today-pill:hover {
            background-color: #f1f5f9;
        }

        .date-badge-indicator {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            background-color: #ffffff;
            border: 1px solid var(--color-border);
            padding: 0.38rem 0.85rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
        }

        .toolbar-right-group {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .calendar-legend {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.8rem;
            color: #475569;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .legend-box {
            width: 14px;
            height: 14px;
            border-radius: 3px;
        }

        .legend-box.booked { background-color: var(--color-booked); }
        .legend-box.available { background-color: #ffffff; border: 1px solid var(--color-border); }
        .legend-box.unavailable { background-color: var(--color-unavailable); }

        .btn-add-period {
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 0.45rem 1rem;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: background-color 0.15s;
        }

        .btn-add-period:hover {
            background-color: #0369a1;
        }

        /* Two-Column Calendar Grid + Upcoming Bookings */
        .calendar-main-grid-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 1.5rem;
            align-items: start;
        }

        /* Left Side: Calendar View Container */
        .calendar-canvas-card {
            background-color: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* Calendar Table Grid */
        .calendar-grid-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .calendar-grid-table th {
            padding: 0.65rem 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-align: center;
            border-bottom: 1px solid var(--color-border);
            background-color: #fafbfc;
        }

        .calendar-grid-table td {
            height: 110px;
            vertical-align: top;
            padding: 0.4rem;
            border: 1px solid var(--color-border);
            background-color: #ffffff;
            transition: background-color 0.15s;
            cursor: pointer;
            position: relative;
        }

        .calendar-grid-table td:hover {
            background-color: #f8fafc;
        }

        .calendar-grid-table td.outside-month {
            background-color: #fafafa;
        }

        .calendar-grid-table td.is-today-highlight {
            border: 2px solid #ef4444 !important;
            background-color: #fffafb;
        }

        .cell-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.35rem;
        }

        .cell-day-num {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
        }

        .calendar-grid-table td.outside-month .cell-day-num {
            color: #94a3b8;
        }

        .today-pill-dot {
            background: #ef4444;
            color: #ffffff;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
        }

        /* Slots inside Day Cell */
        .day-slots-list {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            overflow-y: auto;
            max-height: 80px;
        }

        .slot-chip {
            padding: 0.2rem 0.35rem;
            border-radius: 4px;
            font-size: 0.68rem;
            font-weight: 600;
            line-height: 1.15;
            text-align: left;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
        }

        .slot-chip.booked {
            background-color: var(--color-booked);
            color: #ffffff;
        }

        .slot-chip.unavailable {
            background-color: var(--color-unavailable);
            color: #ffffff;
            padding: 0.25rem 0.4rem;
        }

        .slot-chip.unavailable .slot-subtext {
            font-size: 0.62rem;
            font-weight: 400;
            color: #cbd5e1;
            display: block;
        }

        .slot-chip.available {
            background-color: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
        }

        /* Quick Actions Section (Below Calendar) */
        .quick-actions-bar {
            margin-top: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .quick-actions-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1rem;
        }

        .quick-action-card {
            background-color: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 0.9rem 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.9rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .quick-action-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        .action-icon-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .action-icon-circle.danger {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .action-icon-circle.neutral {
            background-color: #f1f5f9;
            color: #475569;
        }

        .action-text-box h4 {
            font-size: 0.85rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.15rem;
        }

        .action-text-box p {
            font-size: 0.74rem;
            color: #64748b;
        }

        /* Right Side: Upcoming Bookings Panel */
        .upcoming-bookings-panel {
            background-color: #ffffff;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .upcoming-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--color-border);
        }

        .upcoming-header-row h3 {
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: #0369a1;
            text-transform: uppercase;
        }

        .btn-view-all-link {
            font-size: 0.74rem;
            font-weight: 700;
            color: #64748b;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: color 0.15s;
        }

        .btn-view-all-link:hover {
            color: var(--color-primary);
        }

        .upcoming-days-list {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .upcoming-day-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .upcoming-day-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: #0f172a;
        }

        .upcoming-reservations-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .reservation-item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.35rem 0;
        }

        .reservation-info {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
            min-width: 0;
        }

        .reservation-time-bullet {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #0f172a;
        }

        .blue-dot {
            width: 7px;
            height: 7px;
            background-color: #0284c7;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .reservation-client {
            font-size: 0.78rem;
            color: #334155;
            font-style: italic;
            padding-left: 0.95rem;
        }

        /* Burgundy / Maroon Type Badge from Design */
        .type-badge-pill {
            background-color: var(--color-badge-type);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.3rem 0.75rem;
            border-radius: 6px;
            white-space: nowrap;
            flex-shrink: 0;
            text-align: center;
        }

        /* Modal Dialog Styling */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 1rem;
        }

        .modal-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            width: 520px;
            max-width: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: modalPop 0.18s ease-out;
        }

        @keyframes modalPop {
            from { transform: scale(0.96); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            padding: 1.15rem 1.5rem;
            border-bottom: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h3 {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
        }

        .modal-close-btn {
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #94a3b8;
            cursor: pointer;
            line-height: 1;
        }

        .modal-close-btn:hover {
            color: #0f172a;
        }

        .modal-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .form-group label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
        }

        .form-input {
            width: 100%;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            padding: 0.55rem 0.75rem;
            font-size: 0.85rem;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s;
        }

        .form-input:focus {
            border-color: var(--color-primary);
        }

        .status-toggle-pills {
            display: flex;
            gap: 0.5rem;
        }

        .status-option-btn {
            flex: 1;
            padding: 0.6rem;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            background: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            color: #475569;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s;
        }

        .status-option-btn.active.avail {
            background-color: #0284c7;
            color: #ffffff;
            border-color: #0284c7;
        }

        .status-option-btn.active.unavail {
            background-color: #1e293b;
            color: #ffffff;
            border-color: #1e293b;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .btn-outline-modal {
            background: #ffffff;
            border: 1px solid var(--color-border);
            padding: 0.55rem 1.1rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
        }

        .btn-primary-modal {
            background: var(--color-primary);
            color: #ffffff;
            border: none;
            padding: 0.55rem 1.25rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-primary-modal:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Toasts Container */
        .toast-shelf {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            z-index: 2000;
        }

        .toast-msg {
            background: #0f172a;
            color: #ffffff;
            padding: 0.75rem 1.2rem;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 0.6rem;
            animation: slideIn 0.2s ease-out;
        }

        .toast-msg.success { border-left: 4px solid #10b981; }
        .toast-msg.danger { border-left: 4px solid #ef4444; }

        @keyframes slideIn {
            from { transform: translateX(30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @media (max-width: 1100px) {
            .calendar-main-grid-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .calendar-toolbar-row,
            .calendar-controls-left,
            .calendar-controls-right {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.65rem;
                width: 100%;
            }
            .calendar-card-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .calendar-grid-body,
            .calendar-weekdays-row {
                min-width: 640px;
            }
            .form-row-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
@verbatim
<div id="calendar-admin-app" class="app-layout" v-cloak>

        <!-- Main Body -->
        <div class="workspace-content" style="padding: 0;">

            <!-- Title & Subtitle -->
            <div class="page-header-group">
                <h1 class="page-heading">Calender Management</h1>
                <p class="page-subheading">View upcoming reservations, table availability, and daily booking status.</p>
            </div>

            <!-- Calendar Filter Toolbar -->
            <div class="calendar-toolbar">
                <div class="toolbar-left-group">
                    <!-- View Mode Toggle: Month, Week, Day -->
                    <div class="view-mode-toggle">
                        <button
                            class="view-btn"
                            :class="{ active: viewMode === 'month' }"
                            @click="viewMode = 'month'"
                        >Month</button>
                        <button
                            class="view-btn"
                            :class="{ active: viewMode === 'week' }"
                            @click="viewMode = 'week'"
                        >Week</button>
                        <button
                            class="view-btn"
                            :class="{ active: viewMode === 'day' }"
                            @click="viewMode = 'day'"
                        >Day</button>
                    </div>

                    <!-- Month Navigation -->
                    <div class="month-navigator">
                        <button class="nav-arrow-btn" @click="prevMonth" title="Previous Month">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width: 14px; height: 14px;">
                                <polyline points="15 18 9 12 15 6"></polyline>
                            </svg>
                        </button>
                        <span class="month-label-display">{{ currentMonthLabel }}</span>
                        <button class="nav-arrow-btn" @click="nextMonth" title="Next Month">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width: 14px; height: 14px;">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </button>
                    </div>

                    <!-- Today Jump -->
                    <button class="btn-today-pill" @click="goToToday">Today</button>

                    <!-- Selected Date Indicator -->
                    <div class="date-badge-indicator">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 14px; height: 14px;">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>{{ selectedDateFormatted }}</span>
                    </div>
                </div>

                <div class="toolbar-right-group">
                    <!-- Legend matching design -->
                    <div class="calendar-legend">
                        <div class="legend-item">
                            <span class="legend-box booked"></span>
                            <span>Booked</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-box available"></span>
                            <span>Available</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-box unavailable"></span>
                            <span>Unavailable</span>
                        </div>
                    </div>

                    <!-- Add Period Button -->
                    <button class="btn-add-period" @click="openAddPeriodModal(selectedDate)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width: 14px; height: 14px;">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Add Period</span>
                    </button>
                </div>
            </div>

            <!-- Type Filter Tabs Row (new born, maternity, events, weddings, commercial) -->
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span style="font-size: 0.78rem; font-weight: 700; color: #64748b; margin-right: 0.35rem;">Filter by Specialty:</span>
                <button
                    v-for="t in filterTypesList"
                    :key="t.key"
                    @click="setSpecialtyFilter(t.key)"
                    :style="{
                        background: activeTypeFilter === t.key ? '#521822' : '#ffffff',
                        color: activeTypeFilter === t.key ? '#ffffff' : '#475569',
                        border: '1px solid ' + (activeTypeFilter === t.key ? '#521822' : '#cbd5e1'),
                        padding: '0.3rem 0.75rem',
                        borderRadius: '6px',
                        fontSize: '0.74rem',
                        fontWeight: '700',
                        cursor: 'pointer',
                        transition: 'all 0.15s'
                    }"
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- Two-Column Main Layout: Monthly Grid + Upcoming Bookings -->
            <div class="calendar-main-grid-layout">

                <!-- Left Column: Calendar Canvas & Quick Actions -->
                <div>
                    <!-- Calendar Canvas Card -->
                    <div class="calendar-canvas-card">
                        <table class="calendar-grid-table">
                            <thead>
                                <tr>
                                    <th>Sun</th>
                                    <th>Mon</th>
                                    <th>Tue</th>
                                    <th>Wed</th>
                                    <th>Thu</th>
                                    <th>Fri</th>
                                    <th>Sat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="weekIndex in Math.ceil(calendarGrid.length / 7)" :key="weekIndex">
                                    <td
                                        v-for="day in calendarGrid.slice((weekIndex - 1) * 7, weekIndex * 7)"
                                        :key="day.date"
                                        :class="{
                                            'outside-month': !day.is_current_month,
                                            'is-today-highlight': day.is_today || day.date === selectedDate
                                        }"
                                        @click="selectDay(day)"
                                    >
                                        <div class="cell-header-row">
                                            <span class="cell-day-num">{{ day.day_number }}</span>
                                            <span v-if="day.is_today" class="today-pill-dot" title="Today">●</span>
                                        </div>

                                        <!-- Day Slots List -->
                                        <div class="day-slots-list">
                                            <div
                                                v-for="(slot, sIdx) in day.slots"
                                                :key="sIdx"
                                                :class="['slot-chip', slot.status]"
                                                @click.stop="openSlotDetails(slot, day)"
                                                :title="slot.title + ' (' + slot.type_label + ')'"
                                            >
                                                <template v-if="slot.status === 'unavailable'">
                                                    <span>Studio Closed</span>
                                                    <span class="slot-subtext">{{ slot.start_time }} - {{ slot.end_time }}</span>
                                                </template>
                                                <template v-else>
                                                    <span>{{ slot.start_time }} - {{ slot.end_time }}</span>
                                                </template>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Quick Actions Section (Matches exact design screenshot) -->
                    <div class="quick-actions-bar">
                        <h3 class="quick-actions-title">Quick Actions</h3>
                        <div class="quick-actions-grid">
                            <!-- Action 1: Disable / Enable Appointment Sync -->
                            <div class="quick-action-card" @click="toggleAppointmentSync">
                                <div class="action-icon-circle danger">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="width: 20px; height: 20px;">
                                        <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                                        <line x1="12" y1="2" x2="12" y2="12"></line>
                                    </svg>
                                </div>
                                <div class="action-text-box">
                                    <h4>{{ syncEnabled ? 'Disable Appointment Sync' : 'Enable Appointment Sync' }}</h4>
                                    <p>{{ syncEnabled ? 'Sync your appointments to maintenance' : 'Appointments currently paused' }}</p>
                                </div>
                            </div>

                            <!-- Action 2: Counter Self Up -->
                            <div class="quick-action-card" @click="openQuickBlockModal">
                                <div class="action-icon-circle neutral">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="width: 20px; height: 20px;">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                </div>
                                <div class="action-text-box">
                                    <h4>Counter Self Up</h4>
                                    <p>Review your counter self setup / block slots</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: UPCOMING BOOKINGS Panel (Exact design match) -->
                <div class="upcoming-bookings-panel">
                    <div class="upcoming-header-row">
                        <h3>UPCOMING BOOKINGS</h3>
                        <a href="/admin/booking" class="btn-view-all-link">
                            <span>VIEW ALL BOOKINGS</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width: 13px; height: 13px;">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    </div>

                    <!-- Loading / Empty / Loaded Day Groups -->
                    <div v-if="loadingUpcoming" style="text-align: center; padding: 2rem; color: #64748b; font-size: 0.85rem;">
                        Loading upcoming reservations...
                    </div>

                    <div v-else-if="upcomingReservations.length === 0" style="text-align: center; padding: 2rem; color: #64748b; font-size: 0.85rem;">
                        No upcoming reservations found for this period.
                    </div>

                    <div v-else class="upcoming-days-list">
                        <div
                            v-for="(dayGroup, gIdx) in upcomingReservations"
                            :key="gIdx"
                            class="upcoming-day-group"
                        >
                            <h4 class="upcoming-day-title">{{ dayGroup.day_title }}</h4>

                            <div class="upcoming-reservations-list">
                                <div
                                    v-for="(item, rIdx) in dayGroup.items"
                                    :key="rIdx"
                                    class="reservation-item-row"
                                >
                                    <div class="reservation-info">
                                        <div class="reservation-time-bullet">
                                            <span class="blue-dot"></span>
                                            <span>{{ item.time_range }}</span>
                                        </div>
                                        <div class="reservation-client">{{ item.client_name }}</div>
                                    </div>

                                    <!-- Deep Maroon / Burgundy Badge Pill -->
                                    <span class="type-badge-pill">{{ item.type_badge }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    <!-- =====================================================================
         Modal: Add Available / Unavailable Period
         ===================================================================== -->
    <div class="modal-overlay" v-if="showAddModal" @click.self="closeAddModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Add Studio Period (Available / Unavailable)</h3>
                <button class="modal-close-btn" @click="closeAddModal">&times;</button>
            </div>

            <div class="modal-body">
                <!-- Status Mode Switcher: Available vs Unavailable (Studio Closed) -->
                <div class="form-group">
                    <label>Period Availability Mode *</label>
                    <div class="status-toggle-pills">
                        <button
                            type="button"
                            class="status-option-btn avail"
                            :class="{ active: newPeriodForm.status === 'available' }"
                            @click="newPeriodForm.status = 'available'"
                        >
                            Available Period
                        </button>
                        <button
                            type="button"
                            class="status-option-btn unavail"
                            :class="{ active: newPeriodForm.status === 'unavailable' }"
                            @click="newPeriodForm.status = 'unavailable'"
                        >
                            Unavailable (Studio Closed)
                        </button>
                    </div>
                </div>

                <!-- Type Selector: Required types: new born, maternity, events, weddings, commercial -->
                <div class="form-group">
                    <label>Specialty Session Type *</label>
                    <select class="form-input" v-model="newPeriodForm.type">
                        <option value="new born">New Born</option>
                        <option value="maternity">Maternity</option>
                        <option value="events">Events</option>
                        <option value="weddings">Weddings</option>
                        <option value="commercial">Commercial</option>
                        <option value="general">General Studio Window</option>
                    </select>
                </div>

                <!-- Date -->
                <div class="form-group">
                    <label>Session Date *</label>
                    <input type="date" class="form-input" v-model="newPeriodForm.date" required>
                </div>

                <!-- Time Range -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Start Time *</label>
                        <input type="text" class="form-input" v-model="newPeriodForm.start_time" placeholder="09:00 AM" required>
                    </div>
                    <div class="form-group">
                        <label>End Time *</label>
                        <input type="text" class="form-input" v-model="newPeriodForm.end_time" placeholder="05:00 PM" required>
                    </div>
                </div>

                <!-- Title / Label -->
                <div class="form-group">
                    <label>Window Title / Description</label>
                    <input
                        type="text"
                        class="form-input"
                        v-model="newPeriodForm.title"
                        :placeholder="newPeriodForm.status === 'unavailable' ? 'e.g. Studio Closed (Maintenance)' : 'e.g. Open Natural Light Maternity Window'"
                    >
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label>Administrative Notes</label>
                    <textarea class="form-input" rows="2" v-model="newPeriodForm.notes" placeholder="Notes for studio staff..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn-outline-modal" @click="closeAddModal">Cancel</button>
                <button class="btn-primary-modal" @click="savePeriod" :disabled="submittingPeriod">
                    {{ submittingPeriod ? 'Saving...' : 'Save Period' }}
                </button>
            </div>
        </div>
    </div>

    <!-- =====================================================================
         Modal: Slot / Day Inspector
         ===================================================================== -->
    <div class="modal-overlay" v-if="showDetailsModal && selectedSlot" @click.self="showDetailsModal = false">
        <div class="modal-card">
            <div class="modal-header">
                <h3>{{ selectedSlot.title }}</h3>
                <button class="modal-close-btn" @click="showDetailsModal = false">&times;</button>
            </div>

            <div class="modal-body">
                <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.4rem;">
                    <div><strong>Status:</strong> <span style="text-transform: uppercase; font-weight: 700;">{{ selectedSlot.status }}</span></div>
                    <div><strong>Specialty Type:</strong> <span class="type-badge-pill" style="display: inline-block; padding: 0.15rem 0.5rem; font-size: 0.7rem;">Type: {{ selectedSlot.type_label }}</span></div>
                    <div><strong>Time Window:</strong> {{ selectedSlot.start_time }} – {{ selectedSlot.end_time }}</div>
                    <div v-if="selectedSlot.client_name"><strong>Client:</strong> {{ selectedSlot.client_name }}</div>
                    <div v-if="selectedSlot.client_email"><strong>Contact:</strong> {{ selectedSlot.client_email }} &bull; {{ selectedSlot.client_phone }}</div>
                    <div v-if="selectedSlot.location"><strong>Location:</strong> {{ selectedSlot.location }}</div>
                    <div v-if="selectedSlot.notes"><strong>Notes:</strong> {{ selectedSlot.notes }}</div>
                </div>
            </div>

            <div class="modal-footer">
                <button
                    v-if="selectedSlot.kind === 'period'"
                    style="background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 0.55rem 1rem; border-radius: 6px; font-weight: 700; cursor: pointer; margin-right: auto;"
                    @click="deletePeriod(selectedSlot.id)"
                >
                    Remove Period
                </button>
                <button class="btn-outline-modal" @click="showDetailsModal = false">Close</button>
            </div>
        </div>
    </div>

    <!-- Toast Notifications Shelf -->
    <div class="toast-shelf">
        <div v-for="t in toasts" :key="t.id" :class="['toast-msg', t.type]">
            <span>{{ t.message }}</span>
        </div>
    </div>

</div>
@endverbatim
@endsection

@push('scripts')
<!-- Vue 3 Library -->
<script src="https://unpkg.com/vue@3.4.38/dist/vue.global.prod.js"></script>

<script>
    const { createApp } = Vue;

    createApp({
        data() {
            return {
                viewMode: 'month',
                currentYear: 2026,
                currentMonth: 10,
                selectedDate: '2026-10-12', // Demonstrates screenshot today date
                searchQuery: '',
                activeTypeFilter: 'all',
                filterTypesList: [
                    { key: 'all', label: 'All Specialties' },
                    { key: 'new born', label: 'New Born' },
                    { key: 'maternity', label: 'Maternity' },
                    { key: 'events', label: 'Events' },
                    { key: 'weddings', label: 'Weddings' },
                    { key: 'commercial', label: 'Commercial' },
                ],
                calendarGrid: [],
                upcomingReservations: [],
                loadingCalendar: false,
                loadingUpcoming: false,
                syncEnabled: true,

                // Modal state
                showAddModal: false,
                submittingPeriod: false,
                newPeriodForm: {
                    status: 'available',
                    type: 'new born',
                    date: '2026-10-12',
                    start_time: '10:00 AM',
                    end_time: '11:30 AM',
                    title: '',
                    notes: '',
                },

                // Details inspector
                showDetailsModal: false,
                selectedSlot: null,

                // Toast alerts
                toasts: []
            };
        },
        computed: {
            currentMonthLabel() {
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                return `${monthNames[this.currentMonth - 1]} ${this.currentYear}`;
            },
            selectedDateFormatted() {
                if (!this.selectedDate) return '12 Oct 2026';
                const d = new Date(this.selectedDate + 'T00:00:00');
                const day = d.getDate();
                const month = d.toLocaleDateString('en-US', { month: 'short' });
                const year = d.getFullYear();
                return `${day} ${month} ${year}`;
            }
        },
        mounted() {
            this.fetchCalendarMonth();
            this.fetchUpcomingReservations();
        },
        methods: {
            showToast(message, type = 'success') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type });
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 3500);
            },

            fetchCalendarMonth() {
                this.loadingCalendar = true;
                const url = `/api/admin/calendar/month?year=${this.currentYear}&month=${this.currentMonth}&type=${this.activeTypeFilter}`;

                (window.adminAuth ? window.adminAuth.fetch(url) : fetch(url))
                    .then(res => res.json())
                    .then(resData => {
                        if (resData.status === 'success' && resData.data && Array.isArray(resData.data.grid)) {
                            this.calendarGrid = resData.data.grid;
                        }
                        this.loadingCalendar = false;
                    })
                    .catch(err => {
                        console.warn('API fetch warning:', err);
                        this.loadingCalendar = false;
                    });
            },

            fetchUpcomingReservations() {
                this.loadingUpcoming = true;
                const url = `/api/admin/calendar/upcoming?start_date=${this.currentYear}-${String(this.currentMonth).padStart(2, '0')}-01`;

                (window.adminAuth ? window.adminAuth.fetch(url) : fetch(url))
                    .then(res => res.json())
                    .then(resData => {
                        if (resData.status === 'success' && Array.isArray(resData.data)) {
                            this.upcomingReservations = resData.data;
                        }
                        this.loadingUpcoming = false;
                    })
                    .catch(err => {
                        console.warn('Upcoming fetch error:', err);
                        this.loadingUpcoming = false;
                    });
            },

            prevMonth() {
                if (this.currentMonth === 1) {
                    this.currentMonth = 12;
                    this.currentYear--;
                } else {
                    this.currentMonth--;
                }
                this.fetchCalendarMonth();
                this.fetchUpcomingReservations();
            },

            nextMonth() {
                if (this.currentMonth === 12) {
                    this.currentMonth = 1;
                    this.currentYear++;
                } else {
                    this.currentMonth++;
                }
                this.fetchCalendarMonth();
                this.fetchUpcomingReservations();
            },

            goToToday() {
                this.currentYear = 2026;
                this.currentMonth = 10;
                this.selectedDate = '2026-10-12';
                this.fetchCalendarMonth();
                this.fetchUpcomingReservations();
                this.showToast('Navigated to October 2026', 'success');
            },

            setSpecialtyFilter(typeKey) {
                this.activeTypeFilter = typeKey;
                this.fetchCalendarMonth();
            },

            onSearch() {
                // In-memory or API filtering if search query entered
                if (!this.searchQuery.trim()) {
                    this.fetchCalendarMonth();
                    return;
                }
                const q = this.searchQuery.toLowerCase().trim();
                this.calendarGrid.forEach(day => {
                    day.slots = day.slots.filter(s =>
                        (s.title || '').toLowerCase().includes(q) ||
                        (s.type_label || '').toLowerCase().includes(q) ||
                        (s.client_name || '').toLowerCase().includes(q)
                    );
                });
            },

            selectDay(day) {
                this.selectedDate = day.date;
            },

            openAddPeriodModal(defaultDate) {
                this.newPeriodForm = {
                    status: 'available',
                    type: 'new born',
                    date: defaultDate || this.selectedDate || '2026-10-12',
                    start_time: '10:00 AM',
                    end_time: '01:00 PM',
                    title: '',
                    notes: '',
                };
                this.showAddModal = true;
            },

            closeAddModal() {
                this.showAddModal = false;
            },

            savePeriod() {
                if (!this.newPeriodForm.date || !this.newPeriodForm.start_time || !this.newPeriodForm.end_time) {
                    alert('Please complete all required fields (*)');
                    return;
                }

                this.submittingPeriod = true;

                const doFetch = (u, o) => (window.adminAuth ? window.adminAuth.fetch(u, o) : fetch(u, o));
                doFetch('/api/admin/calendar/periods', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.newPeriodForm)
                })
                .then(res => res.json())
                .then(data => {
                    this.submittingPeriod = false;
                    if (data.status === 'success') {
                        this.showToast(`Period saved as ${this.newPeriodForm.status.toUpperCase()}!`, 'success');
                        this.closeAddModal();
                        this.fetchCalendarMonth();
                        this.fetchUpcomingReservations();
                    } else {
                        alert(data.message || 'Unable to save period.');
                    }
                })
                .catch(err => {
                    this.submittingPeriod = false;
                    alert('Network error while saving period.');
                });
            },

            openSlotDetails(slot, day) {
                this.selectedSlot = { ...slot, date: day.date };
                this.showDetailsModal = true;
            },

            deletePeriod(periodId) {
                if (!confirm('Are you sure you want to remove this studio period?')) {
                    return;
                }

                const doFetch = (u, o) => (window.adminAuth ? window.adminAuth.fetch(u, o) : fetch(u, o));
                doFetch(`/api/admin/calendar/periods/${periodId}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        this.showToast('Studio period removed successfully.', 'danger');
                        this.showDetailsModal = false;
                        this.fetchCalendarMonth();
                        this.fetchUpcomingReservations();
                    }
                })
                .catch(err => {
                    alert('Error removing period.');
                });
            },

            toggleAppointmentSync() {
                const doFetch = (u, o) => (window.adminAuth ? window.adminAuth.fetch(u, o) : fetch(u, o));
                doFetch('/api/admin/calendar/toggle-sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ enabled: this.syncEnabled })
                })
                .then(res => res.json())
                .then(data => {
                    this.syncEnabled = data.sync_active;
                    this.showToast(data.message, this.syncEnabled ? 'success' : 'danger');
                })
                .catch(err => {
                    this.syncEnabled = !this.syncEnabled;
                });
            },

            openQuickBlockModal() {
                this.newPeriodForm = {
                    status: 'unavailable',
                    type: 'general',
                    date: this.selectedDate,
                    start_time: '10:00 AM',
                    end_time: '05:00 PM',
                    title: 'Studio Closed (Maintenance)',
                    notes: 'Counter self setup & studio maintenance period',
                };
                this.showAddModal = true;
            }
        }
    }).mount('#calendar-admin-app');
</script>
@endpush

