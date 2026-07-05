<?php if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'Lumière PMS';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/theme.css" rel="stylesheet">
    <style>
        :root {
            --gold: #C5A059;
            --gold-light: #D4B87A;
            --gold-muted: #9A8558;
            --bg: #000000;
            --panel: #121212;
            --panel-raised: #1a1a1a;
            --border: #2a2a2a;
            --text: #E8DCC4;
            --muted: #A89878;
        }
        body {
            background: var(--bg) !important;
            color: var(--text) !important;
            font-family: 'Montserrat', sans-serif;
            min-height: 100vh;
        }
        h1, h2, h3, h4, h5, h6,
        .font-serif {
            font-family: 'Playfair Display', serif;
        }
        .sidebar {
            width: 250px;
            height: 100vh;
            min-height: 100vh;
            background: var(--panel);
            border-right: 1px solid var(--border);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
            transition: transform .25s ease;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }
        .brand {
            font-family: 'Playfair Display', serif;
            color: var(--gold);
            font-size: 22px;
            letter-spacing: 6px;
            padding: 24px 20px;
            border-bottom: 1px solid var(--border);
            text-align: center;
        }
        .nav-link {
            color: var(--gold) !important;
            opacity: .88;
            padding: 10px 20px;
            font-size: 12px;
            letter-spacing: 1.2px;
            transition: all .2s;
        }
        .nav-link:hover,
        .nav-link.active {
            opacity: 1;
            color: var(--gold-light) !important;
            background: rgba(197, 160, 89, .08);
        }
        .nav-link i {
            margin-right: 10px;
            width: 18px;
            color: var(--gold);
        }
        .nav-section {
            font-size: 10px;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--gold-muted);
            padding: 16px 20px 6px;
        }
        .topbar {
            background: var(--panel);
            border-bottom: 1px solid var(--border);
            padding: 14px 30px;
            margin-left: 250px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        /* Unified page title + subtitle (Guest CRM / HK style) */
        .page-head {
            flex: 1;
            min-width: 0;
        }

        .page-head-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 400;
            color: var(--gold);
            letter-spacing: .35px;
            line-height: 1.2;
            margin: 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px 12px;
        }

        .page-head-sub {
            color: var(--muted);
            font-size: 12px;
            letter-spacing: .8px;
            margin-top: 6px;
            max-width: 560px;
            line-height: 1.45;
        }
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 4px;
        }
        .card-title {
            font-family: 'Playfair Display', serif;
            color: var(--gold);
            font-size: 18px;
        }
        .badge-gold {
            background: rgba(197, 160, 89, .15);
            color: var(--gold);
            border: 1px solid rgba(197, 160, 89, .35);
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 2px;
        }
        @media (max-width: 768px) {
            #sidebarToggle {
                display: flex !important;
            }
            .sidebar {
                transform: translateX(-100%);
                width: 260px;
            }
            .sidebar.sidebar-open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0 !important;
                padding: 20px 16px;
            }
            .topbar {
                margin-left: 0 !important;
                padding-left: 56px;
            }
        }
        .table tbody td,
.table tbody tr {
    color: var(--text) !important;
    background: var(--panel) !important;
    border-color: var(--border) !important;
}

.table thead.table-light th {
    background: rgba(255, 255, 255, 0.06) !important;
    color: var(--gold-muted) !important;
    border-color: var(--border) !important;
}

.table-hover tbody tr:hover td {
    background: rgba(197, 160, 89, 0.06) !important;
}
    </style>
</head>
<body>
