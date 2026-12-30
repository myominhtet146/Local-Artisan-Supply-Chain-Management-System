<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Artisan Hub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" 
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.css">

        <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #f5f6fa;
            color: #212529;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: #6f4e37;
            color: white;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-brand {
            height: 70px;
            display: flex;
            align-items: center;
            padding: 0 22px;
            border-bottom: 1px solid rgba(255,255,255,.15);
        }

        .sidebar-brand h4 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }

        .sidebar-brand small {
            display: block;
            font-size: 10px;
            opacity: .75;
        }

        .sidebar-menu {
            padding: 20px 12px;
        }

        .menu-title {
            font-size: 11px;
            text-transform: uppercase;
            color: rgba(255,255,255,.55);
            margin: 15px 10px 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            margin-bottom: 4px;
            color: rgba(255,255,255,.85);
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar-menu a i {
            font-size: 17px;
            width: 22px;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #d4a017;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: white;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
        }

        .search-box {
            width: 300px;
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 11px;
            color: #999;
        }

        .search-box input {
            width: 100%;
            height: 38px;
            padding-left: 38px;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification {
            position: relative;
            font-size: 21px;
            color: #555;
        }

        .notification-badge {
            position: absolute;
            top: -6px;
            right: -8px;
            background: #dc3545;
            color: white;
            font-size: 9px;
            min-width: 17px;
            height: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #d4a017;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .admin-name {
            font-size: 13px;
            font-weight: 600;
        }

        .page-content {
            padding: 28px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #777;
            font-size: 13px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e8e8e8;
            height: 100%;
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,.07);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .icon-brown {
            background: #f1e7df;
            color: #6f4e37;
        }

        .icon-gold {
            background: #fff4d6;
            color: #c58d00;
        }

        .icon-blue {
            background: #e4efff;
            color: #0d6efd;
        }

        .stat-title {
            font-size: 12px;
            color: #777;
            margin-top: 15px;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            margin: 2px 0;
        }

        .stat-note {
            font-size: 11px;
            color: #198754;
        }

        .dashboard-card {
            background: white;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .card-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .verify-item,
        .stock-item,
        .activity-item {
            border-bottom: 1px solid #eee;
        }

        .verify-item:last-child,
        .stock-item:last-child,
        .activity-item:last-child {
            border-bottom: none;
        }

        .verify-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            background: #f1e7df;
            color: #6f4e37;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-info {
            flex: 1;
            margin-left: 12px;
        }

        .user-info h6 {
            margin: 0;
            font-size: 13px;
        }

        .user-info small {
            color: #888;
            font-size: 10px;
        }

        .stock-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
        }

        .stock-name {
            font-size: 13px;
            font-weight: 500;
        }

        .stock-count {
            font-size: 12px;
            color: #dc3545;
            font-weight: 600;
        }

        .activity-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f1e7df;
            color: #6f4e37;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .activity-text h6 {
            margin: 0;
            font-size: 12px;
        }

        .activity-text p {
            margin: 2px 0;
            font-size: 11px;
            color: #777;
        }

        .activity-text small {
            font-size: 9px;
            color: #aaa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 6px;
            color: white;
            font-size: 11px;
            font-weight: 600;
        }

        .status-completed { background: #198754; }
        .status-shipping { background: #0d6efd; }
        .status-pending {
            background: #ffc107;
            color: #212529;
        }
        .status-cancelled { background: #dc3545; }
        .status-confirmed { background: #6f42c1; }

        .view-btn {
            border: 1px solid #0d6efd;
            color: #0d6efd;
            background: white;
            padding: 4px 10px;
            border-radius: 5px;
            font-size: 11px;
            text-decoration: none;
        }

        .view-btn:hover {
            background: #0d6efd;
            color: white;
        }

        #recentOrdersTable {
            font-size: 13px;
        }

        #recentOrdersTable tbody td {
            vertical-align: middle;
        }

        .mobile-menu {
            display: none;
            font-size: 22px;
            cursor: pointer;
        }

        .icon-brown { background: #f1e7df; color: #6f4e37; }
        .icon-yellow { background: #fff8e1; color: #f57f17; }
        .icon-green { background: #e8f5e9; color: #2e7d32; }
        .icon-red { background: #ffebee; color: #c62828; }

        .stat-title { font-size: 12px; color: #777; margin-top: 12px; }
        .stat-value { font-size: 24px; font-weight: 700; margin: 2px 0; }
        
        .card-pending-highlight {
            border: 2px solid #ffc107 !important;
            background: #fffdf5;
        }

        .status-active { background: #198754; }
        .status-inactive { background: #dc3545; }

        .btn-action { width: 32px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; border: none; transition: .2s; }
        .btn-action-edit { background: #e4efff; color: #0d6efd; }
        .btn-action-edit:hover { background: #0d6efd; color: white; }
        .btn-action-toggle { background: #fff4d6; color: #c58d00; }
        .btn-action-toggle:hover { background: #c58d00; color: white; }
        .btn-action-delete { background: #f8d7da; color: #dc3545; }
        .btn-action-delete:hover { background: #dc3545; color: white; }


        .stat-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 20px; transition: .2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .dashboard-card { background: white; border: 1px solid #e5e5e5; border-radius: 12px; padding: 22px; }
        .table-responsive { overflow-x: auto; }

        /* Main Content Offset */
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }

        .table-v-align td, .table-v-align th {
            vertical-align: middle;
        }

        /* Table Helpers */
        .bg-soft-warning { background-color: #fff8e6; color: #ffc107; }
        .table-v-align td, .table-v-align th { vertical-align: middle; }

        .card { border-radius: 10px; border: none; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-approved { background-color: #0d6efd; color: #fff; }
        .badge-rejected { background-color: #dc3545; color: #fff; }
        .badge-delivered { background-color: #198754; color: #fff; }


        .dashboard-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 24px;
        }
        .stat-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.05);
            border-left: 4px solid #0d6efd;
            transition: transform 0.2s;
        }
        .stat-card.supplier {
            border-left-color: #17a2b8;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #212529;
        }
        /* Custom Nav Pills */
        .nav-pills .nav-link {
            color: #495057;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
        }
        .nav-pills .nav-link.active {
            background-color: #0d6efd;
            color: #ffffff;
        }
        /* Badges */
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-approved { background-color: #198754; color: #fff; }
        .badge-rejected { background-color: #dc3545; color: #fff; }

        .card-header-custom {
            background-color: #ffffff;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            color: #4e73df;
        }

        .status-badge-list .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
        }

        /* Card Customization */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
        }

        .card-header-custom {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            color: #0284c7;
            padding: 16px 20px;
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
        }

        .profile-img-preview {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #e2e8f0;
        }

        /* Password Checklist Floating Box Style */
        .password-popover {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            z-index: 20;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            padding: 10px 14px;
            margin-top: 6px;
            transition: all 0.2s ease-in-out;
        }

        /* Show Box on Focus */
        .password-popover.show {
            display: block;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            body {
                flex-direction: column;
            }
        }

        /* Responsive Sidebar */
        @media (max-width: 991px) {
            .sidebar {
                margin-left: -250px;
                transition: .3s;
            }

            .sidebar.show {
                margin-left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-menu {
                display: block;
            }

            .search-box {
                display: none;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
            }
            .card {
                border: 1px solid #ddd !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>