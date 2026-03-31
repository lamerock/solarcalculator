<?php require 'calculator.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar Setup Calculator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0f172a;
            --surface-color: #1e293b;
            --primary-color: #3b82f6;
            --primary-hover: #2563eb;
            --danger-color: #ef4444;
            --danger-hover: #dc2626;
            --success-color: #10b981;
            --success-hover: #059669;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --radius-md: 0.5rem;
            --radius-lg: 1rem;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            line-height: 1.5;
            padding: 2rem;
            min-height: 100vh;
        }

        html {
            scroll-behavior: smooth;
        }

        .sticky-navbar {
            position: sticky;
            top: 0.75rem;
            z-index: 900;
            margin: 0 auto 1rem auto;
            max-width: 1200px;
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            backdrop-filter: blur(8px);
            padding: 0.5rem;
        }

        .sticky-navbar-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
        }

        .sticky-navbar a {
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.8rem;
            transition: all 0.2s;
            background: rgba(255, 255, 255, 0.02);
        }

        .sticky-navbar a:hover {
            color: var(--text-main);
            border-color: var(--primary-color);
            background: rgba(59, 130, 246, 0.12);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }

        @media (max-width: 992px) {
            .container {
                grid-template-columns: 1fr;
            }
        }

        .header {
            grid-column: 1 / -1;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #60a5fa, #3b82f6);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card {
            background-color: var(--surface-color);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .main-content,
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .main-content .card,
        .sidebar .card {
            margin-bottom: 0;
        }

        .header-actions {
            position: absolute;
            right: 0;
            top: 1rem;
            display: flex;
            gap: 0.5rem;
        }

        .stats-grid.stats-grid--requirements {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .stats-grid.stats-grid--shopping {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .stats-grid.stats-grid--roi {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-top: 0;
        }

        @media (max-width: 992px) {
            .stats-grid.stats-grid--roi {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .stats-grid.stats-grid--roi {
                grid-template-columns: 1fr;
            }
        }

        .settings-section {
            padding-bottom: 0.75rem;
            margin-bottom: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }

        .settings-section:last-of-type {
            border-bottom: none;
            padding-bottom: 0;
        }

        .settings-section-title {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 600;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .card-header {
            margin-bottom: 1.5rem;
            font-size: 1.25rem;
            font-weight: 600;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
            min-width: 700px;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        canvas {
            max-width: 100%;
        }

        @media (max-width: 768px) {
            body {
                padding: 0.75rem;
            }

            .sticky-navbar {
                top: 0.35rem;
                margin-bottom: 0.75rem;
                padding: 0.35rem;
            }

            .sticky-navbar-links {
                flex-wrap: nowrap;
                justify-content: flex-start;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
                padding-bottom: 0.1rem;
            }

            .sticky-navbar a {
                white-space: nowrap;
                flex: 0 0 auto;
            }

            .container {
                gap: 1rem;
            }

            .main-content,
            .sidebar {
                gap: 1rem;
            }

            .card {
                padding: 1rem;
            }

            .card-header {
                margin-bottom: 1rem;
                font-size: 1.1rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-value {
                font-size: 1.3rem;
            }

            .chart-container {
                margin-bottom: 1rem;
            }

            .analytics-intro {
                margin: 0 0 1rem 0;
            }

            .header {
                margin-bottom: 1rem;
            }
        }

        th {
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.05em;
        }

        tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.02);
        }

        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 0.75rem;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-color);
            background-color: var(--bg-color);
            color: var(--text-main);
            font-family: inherit;
            margin-bottom: 1rem;
            transition: border-color 0.2s;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-md);
            border: none;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            font-family: inherit;
            width: 100%;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
        }

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }
        .btn-success:hover {
            background-color: var(--success-hover);
        }

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .btn-danger:hover {
            background-color: var(--danger-hover);
        }

        .btn-edit {
            background-color: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            margin-right: 0.5rem;
        }

        .btn-edit:hover {
            background-color: rgba(59, 130, 246, 0.1);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .action-cell {
            display: flex;
            align-items: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            margin-top: 1rem;
        }

        .stat-card {
            background-color: rgba(255,255,255,0.03);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.25rem;
        }

        .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-main);
        }
        
        .stat-value span {
            font-size: 1rem;
            font-weight: 400;
            color: var(--text-muted);
        }

        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Mobile Responsiveness */
        @media (max-width: 600px) {
            body {
                padding: 1rem;
            }
            .sticky-navbar {
                top: 0.5rem;
                padding: 0.4rem;
            }
            .header h1 {
                font-size: 2rem;
            }
            .form-grid, .settings-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .header-actions {
                position: static;
                justify-content: center;
                margin-top: 0.75rem;
            }
            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
            .action-cell {
                flex-direction: column;
                align-items: stretch;
            }
            .action-cell .btn {
                width: 100%;
                margin: 0 0 0.5rem 0;
            }
        }

        @media (max-width: 420px) {
            body {
                padding: 0.5rem;
            }

            .header h1 {
                font-size: 1.6rem;
            }

            .header p {
                font-size: 0.85rem;
            }

            .card {
                padding: 0.85rem;
                border-radius: var(--radius-md);
            }

            .btn {
                padding: 0.65rem 1rem;
                font-size: 0.9rem;
            }

            .modal-content {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            table {
                min-width: 0;
            }

            table thead {
                display: none;
            }

            table tbody,
            table tr,
            table td {
                display: block;
                width: 100%;
            }

            table tbody tr {
                border: 1px solid var(--border-color);
                border-radius: var(--radius-md);
                background: rgba(255, 255, 255, 0.02);
                padding: 0.75rem;
                margin-bottom: 0.75rem;
            }

            table tbody td {
                border-bottom: 1px dashed rgba(148, 163, 184, 0.25);
                padding: 0.5rem 0;
                font-size: 0.9rem;
                white-space: normal;
            }

            table tbody td:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }

            table tbody td::before {
                content: attr(data-label);
                display: block;
                font-size: 0.72rem;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: var(--text-muted);
                margin-bottom: 0.2rem;
            }

            .action-cell {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0.5rem;
                align-items: stretch;
            }

            .action-cell .btn {
                width: 100%;
                margin: 0;
                font-size: 0.85rem;
                padding: 0.55rem 0.75rem;
            }

            .action-cell form {
                width: 100%;
            }
        }



        /* Print Media */
        @media print {
            body { padding: 0; background: white; color: black; }
            .sticky-navbar,
            .sidebar, .action-cell, .btn, .card-header .btn { display: none !important; }
            .container { grid-template-columns: 1fr; display: block; }
            .card { box-shadow: none; border: 1px solid #ccc; break-inside: avoid; margin-bottom: 2rem; page-break-inside: avoid; }
        }

        .card[id] {
            scroll-margin-top: 7rem;
        }

        .header[id] {
            scroll-margin-top: 7rem;
        }
        
        .chart-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto 2rem auto;
        }

        .analytics-intro {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin: -0.5rem 0 1.25rem 0;
        }

        .chart-desc {
            color: var(--text-muted);
            font-size: 0.8rem;
            line-height: 1.5;
            max-width: 320px;
            margin: 0 auto 0.9rem auto;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(15, 23, 42, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 1rem;
            overflow-y: auto;
        }
        
        .modal-content {
            background-color: var(--surface-color);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.5), 0 8px 10px -6px rgb(0 0 0 / 0.5);
            max-width: 600px;
            width: 100%;
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
            border-left: 4px solid var(--danger-color);
            position: relative;
        }

        body.modal-open {
            overflow: hidden;
        }

        .site-footer {
            margin-top: 1.5rem;
            border-top: 1px solid var(--border-color);
            padding: 1rem 0 0.25rem 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.82rem;
            line-height: 1.6;
        }

        .site-footer strong {
            color: var(--text-main);
            font-weight: 600;
        }

        .help-fab {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: 1100;
            width: auto;
            padding: 0.7rem 1rem;
            border-radius: 999px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--primary-hover);
        }

        .help-modal {
            max-width: 640px;
            border-left: 4px solid var(--primary-color);
        }

        .help-steps {
            margin: 0;
            padding-left: 1.1rem;
            color: var(--text-muted);
            font-size: 0.92rem;
            line-height: 1.75;
        }

        .help-section-title {
            color: var(--text-main);
            font-size: 0.9rem;
            font-weight: 700;
            margin: 0.45rem 0 0.35rem 0;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .help-note {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.75rem;
            padding: 0.65rem 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            background: rgba(255, 255, 255, 0.02);
        }

        .help-steps strong {
            color: var(--text-main);
            font-weight: 600;
        }

        .guide-lang-switch {
            display: inline-flex;
            gap: 0.45rem;
            margin-bottom: 0.9rem;
        }

        .guide-lang-btn {
            width: auto;
            padding: 0.45rem 0.75rem;
            font-size: 0.8rem;
            border-radius: 999px;
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
        }

        .guide-lang-btn.active {
            border-color: var(--primary-color);
            color: var(--text-main);
            background: rgba(59, 130, 246, 0.14);
        }

        .guide-lang-content {
            display: none;
        }

        .guide-lang-content.active {
            display: block;
        }

        @media (max-width: 768px) {
            .help-fab {
                right: 0.75rem;
                bottom: 0.75rem;
                padding: 0.62rem 0.9rem;
                font-size: 0.86rem;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<nav class="sticky-navbar">
    <div class="sticky-navbar-links">
        <a href="#home">Home</a>
        <a href="#" id="openGuideNav">How To Use</a>
        <a href="#appliances">Appliances</a>
        <a href="#requirements">Requirements</a>
        <a href="#analytics">Analytics</a>
        <a href="#shopping">Shopping Guide</a>
        <a href="#roi">ROI</a>
        <a href="#config">System Config</a>
    </div>
</nav>

<div class="container">
    <div class="header" id="home" style="position: relative;">
        <h1>Solar Setup Calculator</h1>
        <p style="color: var(--text-muted); margin-top: 0.5rem;">Calculate your off-grid power requirements seamlessly</p>
        <div class="header-actions">
            <button onclick="window.print()" class="btn btn-primary" style="width: auto;">🖨️ Export / Print</button>
            <form method="POST" action="index.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="generate_share_link" class="btn btn-success" style="width: auto;">🔗 Generate Share Link</button>
            </form>
        </div>
    </div>

    <?php if (!empty($flash_message)): ?>
    <div class="card" style="grid-column: 1 / -1; margin-bottom: 0; border-left: 4px solid <?= $flash_type === 'success' ? 'var(--success-color)' : 'var(--danger-color)' ?>; background-color: <?= $flash_type === 'success' ? 'rgba(16, 185, 129, 0.08)' : 'rgba(239, 68, 68, 0.08)' ?>;">
        <div style="font-size: 0.9rem; color: var(--text-main); font-weight: 600;"><?= htmlspecialchars($flash_message) ?></div>
    </div>
    <?php endif; ?>

    <?php if (!empty($generated_share_url)): ?>
    <div class="card" style="grid-column: 1 / -1; margin-bottom: 0; border-left: 4px solid var(--primary-color); background-color: rgba(59, 130, 246, 0.08);">
        <div style="font-size: 0.9rem; color: var(--text-main); font-weight: 600; margin-bottom: 0.5rem;">Share link generated (expires in 30 days)</div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <input type="text" id="generated_share_url" value="<?= htmlspecialchars($generated_share_url) ?>" readonly style="margin-bottom: 0; flex: 1; min-width: 260px;">
            <button type="button" class="btn" style="background: var(--border-color); color: var(--text-main); width: auto;" onclick="copyShareLink()">Copy Link</button>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($is_shared_preview)): ?>
    <div class="card" style="grid-column: 1 / -1; margin-bottom: 0; border-left: 4px solid #f59e0b; background-color: rgba(245, 158, 11, 0.08);">
        <div style="font-size: 0.9rem; color: var(--text-main); font-weight: 600; margin-bottom: 0.45rem;">Viewing shared setup preview</div>
        <div style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.75rem;">You are currently viewing a shared setup. Your own saved setup is unchanged unless you apply this preview.</div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <form method="POST" action="index.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="apply_shared_preview" class="btn btn-success" style="width: auto;">Apply Shared Setup</button>
            </form>
            <form method="POST" action="index.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="exit_shared_preview" class="btn" style="background: var(--border-color); color: var(--text-main); width: auto;">Back to My Setup</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main Content: Appliances List -->
    <div class="main-content">
        <?php if (!$is_shared_preview): ?>
        <div class="card">
            <div class="card-header"><?= $edit_appliance ? "Edit Appliance" : "Add Appliance" ?></div>
            <form method="POST" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <?php if ($edit_appliance): ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($edit_appliance['id'] ?? '') ?>">
                <?php endif; ?>
                
                <label>Appliance Name</label>
                <input type="text" name="name" maxlength="80" value="<?= htmlspecialchars($edit_appliance['name'] ?? '') ?>" placeholder="e.g. Refrigerator" required>
                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: -0.6rem; margin-bottom: 0.75rem;">Max 80 characters.</div>
                
                <div class="form-grid">
                    <div>
                        <label>Watts</label>
                        <input type="number" min="0" max="20000" step="0.01" name="watts" value="<?= htmlspecialchars((string)($edit_appliance['watts'] ?? '')) ?>" placeholder="e.g. 150" required>
                    </div>
                    <div>
                        <label>Hours/Day</label>
                        <input type="number" min="0" max="24" step="0.01" name="hours" value="<?= htmlspecialchars((string)($edit_appliance['hours'] ?? '')) ?>" placeholder="e.g. 8" required>
                    </div>
                </div>
                
                <label>Quantity</label>
                <input type="number" min="1" max="100" name="quantity" value="<?= htmlspecialchars((string)($edit_appliance['quantity'] ?? '1')) ?>" required>
                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: -0.6rem; margin-bottom: 0.75rem;">Watts: 0-20,000 | Hours: 0-24 | Quantity: 1-100</div>
                
                <div style="margin: 1rem 0; display: flex; align-items: center;">
                    <input type="checkbox" name="is_inductive" id="is_inductive" value="1" <?= !empty($edit_appliance['is_inductive']) ? 'checked' : '' ?> style="width: auto; margin-right: 0.5rem; margin-bottom: 0;">
                    <label for="is_inductive" style="margin-bottom: 0; cursor: pointer; color: var(--text-main);">Contains Motor/Compressor (Surge Load)</label>
                </div>

                <?php if ($edit_appliance): ?>
                    <div class="form-grid">
                        <button type="submit" name="update" class="btn btn-success">Update</button>
                        <a href="index.php" class="btn" style="background: var(--border-color); color: var(--text-main);">Cancel</a>
                    </div>
                <?php else: ?>
                    <button type="submit" name="add" class="btn btn-primary">Add to Setup</button>
                <?php endif; ?>
            </form>
        </div>
        <?php endif; ?>

        <div class="card" id="appliances">
            <div class="card-header">Appliances Usage</div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Appliance</th>
                            <th>Watts</th>
                            <th>Hours/Day</th>
                            <th>Qty</th>
                            <th>Wh/Day</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appliances as $app): 
                            $wh_day = ($app["watts"] ?? 0) * ($app["hours"] ?? 0) * ($app["quantity"] ?? 0);
                        ?>
                        <tr>
                            <td data-label="Appliance" style="font-weight: 500;">
                                <?= htmlspecialchars($app["name"] ?? '') ?>
                                <?php if (!empty($app['is_inductive'])): ?>
                                    <span style="font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: rgba(139, 92, 246, 0.2); color: #a78bfa; margin-left: 0.5rem; white-space: nowrap; vertical-align: middle;">⚡ Surge Load</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Watts"><?= htmlspecialchars((string)($app["watts"] ?? '')) ?>W</td>
                            <td data-label="Hours/Day"><?= htmlspecialchars((string)($app["hours"] ?? '')) ?>h</td>
                            <td data-label="Qty"><?= htmlspecialchars((string)($app["quantity"] ?? '')) ?></td>
                            <td data-label="Wh/Day" style="color: var(--success-color); font-weight: 600;"><?= $wh_day ?></td>
                            <td data-label="Actions" class="action-cell">
                                <a href="?edit=<?= $app['id'] ?>" class="btn btn-edit">Edit</a>
                                <form method="POST" action="index.php" style="margin: 0;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                    <input type="hidden" name="id" value="<?= $app['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Delete <?= htmlspecialchars(addslashes($app['name'] ?? '')) ?>?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($appliances)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">No appliances added yet.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" id="requirements">
            <div class="card-header">System Requirements</div>
            <div class="stats-grid stats-grid--requirements">
                <div class="stat-card">
                    <div class="stat-label">Total Daily Consumption</div>
                    <div class="stat-value"><?= round($total_wh_day_with_loss, 2) ?> <span>Wh/day</span></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">(incl. <?= $system_loss * 100 ?>% system loss)</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Minimum Battery Capacity</div>
                    <div class="stat-value"><?= round($battery_needed_wh, 2) ?> <span>Wh</span></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">For <?= $days_of_autonomy ?> day(s) autonomy</div>
                </div>
                <div class="stat-card" style="border-color: var(--primary-color); background-color: rgba(59, 130, 246, 0.05);">
                    <div class="stat-label">Ah at <?= $battery_voltage ?>V (<?= $battery_type ?>, <?= $DOD * 100 ?>% DOD)</div>
                    <div class="stat-value" style="color: var(--primary-color);"><?= round($battery_needed_ah, 2) ?> <span>Ah</span></div>
                </div>
                <div class="stat-card" style="border-color: var(--success-color); background-color: rgba(16, 185, 129, 0.05);">
                    <div class="stat-label">Minimum Solar Panels</div>
                    <div class="stat-value" style="color: var(--success-color);"><?= round($solar_panel_w, 2) ?> <span>W</span></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Based on <?= $sun_hours ?> peak sun hours</div>
                </div>
                <div class="stat-card" style="border-color: #8b5cf6; background-color: rgba(139, 92, 246, 0.05);">
                    <div class="stat-label">Minimum Inverter Size</div>
                    <div class="stat-value" style="color: #8b5cf6;"><?= number_format($inverter_needed_w) ?> <span>W</span></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Includes 25% safety margin</div>
                </div>
                <div class="stat-card" style="border-color: #f59e0b; background-color: rgba(245, 158, 11, 0.05);">
                    <div class="stat-label">Minimum Charge Controller Current</div>
                    <div class="stat-value" style="color: #f59e0b;"><?= number_format($cc_min_amps) ?> <span>A</span></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                        Recommended setup: <?= htmlspecialchars($cc_controller_label) ?><br>
                        <?= htmlspecialchars($cc_controller_detail) ?><br>
                        <?= $total_panels_w ?>W ÷ <?= $battery_voltage ?>V × 1.25 safety margin
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$is_shared_preview): ?>
        <div class="card" id="config">
            <div class="card-header">System Config</div>
            <form method="POST" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="settings-section">
                    <div class="settings-section-title">System Basics</div>
                    <div class="settings-grid" style="margin-top: 0.75rem;">
                        <div>
                            <label>Charge Controller</label>
                            <select name="controller_type" onchange="updateControllerConfigFields(this)">
                                <option value="MPPT" <?= $controller_type === 'MPPT' ? 'selected' : '' ?>>MPPT (98% Eff.)</option>
                                <option value="PWM" <?= $controller_type === 'PWM' ? 'selected' : '' ?>>PWM (~75% Eff.)</option>
                            </select>
                        </div>
                        <div>
                            <label>System Voltage</label>
                            <select name="battery_voltage" id="battery_voltage" onchange="syncBatteryUnitVoltage()">
                                <option value="12" <?= $battery_voltage == 12 ? 'selected' : '' ?>>12V</option>
                                <option value="24" <?= $battery_voltage == 24 ? 'selected' : '' ?>>24V</option>
                                <option value="48" <?= $battery_voltage == 48 ? 'selected' : '' ?>>48V</option>
                            </select>
                        </div>
                        <div>
                            <label>Sun Hours / Day</label>
                            <select id="sun_hours_select" name="sun_hours" onchange="toggleSunHoursInput(this)">
                                <option value="4.5" <?= $sun_hours_preset === '4.5' ? 'selected' : '' ?>>Manila (4.5h)</option>
                                <option value="3.5" <?= $sun_hours_preset === '3.5' ? 'selected' : '' ?>>Cebu (3.5h)</option>
                                <option value="2.5" <?= $sun_hours_preset === '2.5' ? 'selected' : '' ?>>London (2.5h)</option>
                                <option value="5.5" <?= $sun_hours_preset === '5.5' ? 'selected' : '' ?>>Sydney (5.5h)</option>
                                <option value="custom" <?= $sun_hours_preset === 'custom' ? 'selected' : '' ?>>Custom</option>
                            </select>
                            <input type="number" min="0.5" max="12" step="0.1" id="custom_sun" name="sun_hours_custom" value="<?= htmlspecialchars((string)$sun_hours_custom) ?>" style="display: none; margin-top: 0.5rem;" placeholder="Custom sun hours">
                        </div>
                        <div>
                            <label>Autonomy (Days)</label>
                            <input type="number" min="0.5" max="7" step="0.1" name="days_of_autonomy" value="<?= htmlspecialchars((string)$days_of_autonomy) ?>" required>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Allowed range: 0.5 to 7 days.</div>
                        </div>
                        <div>
                            <label>System Loss Factor</label>
                            <select name="system_loss" id="sys_loss">
                                <option value="0.10" <?= $system_loss == 0.10 ? 'selected' : '' ?>>10% (Highly Efficient)</option>
                                <option value="0.20" <?= $system_loss == 0.20 ? 'selected' : '' ?>>20% (Efficient)</option>
                                <option value="0.30" <?= $system_loss == 0.30 ? 'selected' : '' ?>>30% (Standard) </option>
                                <option value="0.35" <?= $system_loss == 0.35 ? 'selected' : '' ?>>35% (Safe Estimate)</option>
                                <option value="0.40" <?= $system_loss == 0.40 ? 'selected' : '' ?>>40% (Poor Efficiency)</option>
                            </select>
                        </div>
                        <div>
                            <label>Electricity Rate (per kWh)</label>
                            <input type="number" min="0" max="100" step="0.01" name="electricity_rate" value="<?= htmlspecialchars((string)$electricity_rate) ?>" required>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Allowed range: 0 to 100.</div>
                        </div>
                    </div>
                </div>

                <div class="settings-section">
                    <div class="settings-section-title">Electrical Components</div>
                    <div class="settings-grid" style="margin-top: 0.75rem;">
                        <div>
                            <label>Panel Wattage (W)</label>
                            <input type="number" min="50" max="1000" step="1" name="panel_wattage" value="<?= htmlspecialchars((string)$panel_wattage) ?>" required>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Allowed range: 50W to 1000W.</div>
                        </div>
                        <div id="mppt_current_wrapper">
                            <label id="controller_current_label"><?= $controller_type ?> Unit Current</label>
                            <select id="mppt_current_preset" name="mppt_current_preset" onchange="toggleMpptCustomInput()">
                                <option value="10" <?= $mppt_current_preset === '10' ? 'selected' : '' ?>>10A</option>
                                <option value="20" <?= $mppt_current_preset === '20' ? 'selected' : '' ?>>20A</option>
                                <option value="25" <?= $mppt_current_preset === '25' ? 'selected' : '' ?>>25A</option>
                                <option value="30" <?= $mppt_current_preset === '30' ? 'selected' : '' ?>>30A</option>
                                <option value="40" <?= $mppt_current_preset === '40' ? 'selected' : '' ?>>40A</option>
                                <option value="60" <?= $mppt_current_preset === '60' ? 'selected' : '' ?>>60A</option>
                                <option value="80" <?= $mppt_current_preset === '80' ? 'selected' : '' ?>>80A</option>
                                <option value="100" <?= $mppt_current_preset === '100' ? 'selected' : '' ?>>100A</option>
                                <option value="120" <?= $mppt_current_preset === '120' ? 'selected' : '' ?>>120A</option>
                                <option value="custom" <?= $mppt_current_preset === 'custom' ? 'selected' : '' ?>>Custom</option>
                            </select>
                            <input type="number" id="mppt_current_custom" name="mppt_current_custom" min="10" max="150" step="1" value="<?= htmlspecialchars((string)$mppt_current_custom) ?>" style="display: none; margin-top: 0.5rem;" placeholder="Custom controller current (A)">
                            <div id="controller_current_help" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Used for <?= $controller_type ?> sizing. Allowed range: 10A to 150A.</div>
                        </div>
                        <div>
                            <label>Battery Type</label>
                            <select name="battery_type">
                                <option value="Lead Acid" <?= $battery_type === 'Lead Acid' ? 'selected' : '' ?>>Lead Acid</option>
                                <option value="LiFePO4" <?= $battery_type === 'LiFePO4' ? 'selected' : '' ?>>LiFePO4</option>
                            </select>
                        </div>
                        <div>
                            <label>Battery Unit Voltage</label>
                            <select name="battery_unit_voltage" id="battery_unit_voltage">
                                <option value="12" <?= $battery_unit_voltage == 12 ? 'selected' : '' ?>>12V/unit</option>
                                <option value="24" <?= $battery_unit_voltage == 24 ? 'selected' : '' ?>>24V/unit</option>
                                <option value="48" <?= $battery_unit_voltage == 48 ? 'selected' : '' ?>>48V/unit</option>
                            </select>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Unit voltage cannot exceed system voltage.</div>
                        </div>
                        <div>
                            <label>Battery Capacity (Ah)</label>
                            <input type="number" min="20" max="1000" step="1" name="battery_capacity" value="<?= htmlspecialchars((string)$battery_capacity) ?>" required>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Allowed range: 20Ah to 1000Ah.</div>
                        </div>
                        <div>
                            <label>Inverter Size (W)</label>
                            <select id="inverter_power_preset" name="inverter_power_preset" onchange="toggleInverterCustomInput()">
                                <option value="500" <?= $inverter_power_preset === '500' ? 'selected' : '' ?>>500W</option>
                                <option value="1000" <?= $inverter_power_preset === '1000' ? 'selected' : '' ?>>1000W</option>
                                <option value="1500" <?= $inverter_power_preset === '1500' ? 'selected' : '' ?>>1500W</option>
                                <option value="2000" <?= $inverter_power_preset === '2000' ? 'selected' : '' ?>>2000W</option>
                                <option value="3000" <?= $inverter_power_preset === '3000' ? 'selected' : '' ?>>3000W</option>
                                <option value="5000" <?= $inverter_power_preset === '5000' ? 'selected' : '' ?>>5000W</option>
                                <option value="8000" <?= $inverter_power_preset === '8000' ? 'selected' : '' ?>>8000W</option>
                                <option value="10000" <?= $inverter_power_preset === '10000' ? 'selected' : '' ?>>10000W</option>
                                <option value="custom" <?= $inverter_power_preset === 'custom' ? 'selected' : '' ?>>Custom</option>
                            </select>
                            <input type="number" id="inverter_power_custom" name="inverter_power_custom" min="<?= (int)$inverter_needed_w ?>" max="50000" step="1" value="<?= htmlspecialchars((string)$inverter_power_custom) ?>" style="display: none; margin-top: 0.5rem;" placeholder="Custom inverter size (W)">
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Minimum required: <?= number_format($inverter_needed_w) ?>W. Choose equal or higher.</div>
                        </div>
                    </div>
                </div>

                <div class="settings-section" style="margin-bottom: 1rem;">
                    <div class="settings-section-title">Pricing Overrides</div>

                    <div class="settings-grid" style="margin-top: 0.75rem;">
                        <div>
                            <label>Solar Panel Price Mode</label>
                            <select id="panel_price_mode" name="panel_price_mode" onchange="togglePriceOverride('panel_price_mode', 'panel_unit_price')">
                                <option value="estimated" <?= $panel_price_mode === 'estimated' ? 'selected' : '' ?>>Use Estimated Price</option>
                                <option value="manual" <?= $panel_price_mode === 'manual' ? 'selected' : '' ?>>Enter Manual Price</option>
                            </select>
                        </div>
                        <div>
                            <label>Solar Panel Price (per Unit)</label>
                            <input type="number" id="panel_unit_price" name="panel_unit_price" min="0" max="1000000" step="0.01" value="<?= htmlspecialchars((string)($is_manual_panel_price ? $panel_unit_price : $estimated_panel_unit_price)) ?>" placeholder="Panel price per unit">
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Use manual price to override the panel estimate.</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Estimated panel unit price (<?= $panel_wattage ?>W panel): ₱<?= number_format($estimated_panel_unit_price, 2) ?>/unit.</div>
                        </div>
                    </div>

                    <div class="settings-grid" style="margin-top: 0.5rem;">
                        <div>
                            <label>Battery Price Mode</label>
                            <select id="battery_price_mode" name="battery_price_mode" onchange="togglePriceOverride('battery_price_mode', 'battery_unit_price')">
                                <option value="estimated" <?= $battery_price_mode === 'estimated' ? 'selected' : '' ?>>Use Estimated Price</option>
                                <option value="manual" <?= $battery_price_mode === 'manual' ? 'selected' : '' ?>>Enter Manual Price</option>
                            </select>
                        </div>
                        <div>
                            <label>Battery Price (per Unit)</label>
                            <input type="number" id="battery_unit_price" name="battery_unit_price" min="0" max="1000000" step="0.01" value="<?= htmlspecialchars((string)$battery_unit_price) ?>" placeholder="Battery price per unit">
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Use manual price to override the battery estimate.</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Estimated battery price: ₱<?= number_format($estimated_battery_unit_price, 2) ?>/unit.</div>
                        </div>
                    </div>

                    <div class="settings-grid" style="margin-top: 0.5rem;">
                        <div>
                            <label>Inverter Price Mode</label>
                            <select id="inverter_price_mode" name="inverter_price_mode" onchange="togglePriceOverride('inverter_price_mode', 'inverter_unit_price')">
                                <option value="estimated" <?= $inverter_price_mode === 'estimated' ? 'selected' : '' ?>>Use Estimated Price</option>
                                <option value="manual" <?= $inverter_price_mode === 'manual' ? 'selected' : '' ?>>Enter Manual Price</option>
                            </select>
                        </div>
                        <div>
                            <label>Inverter Price (per Unit)</label>
                            <input type="number" id="inverter_unit_price" name="inverter_unit_price" min="0" max="1000000" step="0.01" value="<?= htmlspecialchars((string)($is_manual_inverter_price ? $inverter_unit_price : $estimated_inverter_unit_price)) ?>" placeholder="Inverter price per unit">
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Use manual price to override the inverter estimate.</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Estimated inverter unit price (<?= number_format($inverter_selected_w) ?>W): ₱<?= number_format($estimated_inverter_unit_price, 2) ?>/unit.</div>
                        </div>
                    </div>

                    <div class="settings-grid" style="margin-top: 0.5rem;">
                        <div>
                            <label id="controller_price_mode_label"><?= $controller_type ?> Price Mode</label>
                            <select id="controller_price_mode" name="controller_price_mode" onchange="toggleControllerPriceInput()">
                                <option value="estimated" <?= $controller_price_mode === 'estimated' ? 'selected' : '' ?>>Use Estimated Price</option>
                                <option value="manual" <?= $controller_price_mode === 'manual' ? 'selected' : '' ?>>Enter Manual Price</option>
                            </select>
                        </div>
                        <div>
                            <label id="controller_price_label"><?= $controller_type ?> Price per Unit</label>
                            <input type="number" id="controller_unit_price" name="controller_unit_price" min="0" max="1000000" step="0.01" value="<?= htmlspecialchars((string)$controller_unit_price) ?>" placeholder="Controller price per unit">
                            <div id="controller_price_help" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Use manual price to override the automatic <?= $controller_type ?> controller estimate.</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Estimated average PH market price: ₱<?= number_format($estimated_controller_unit_price, 2) ?> per unit.</div>
                        </div>
                    </div>

                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.55rem;">Manual pricing fields accept values from 0 to 1,000,000 per unit.</div>
                </div>

                <button type="submit" name="update_settings" class="btn btn-success" style="margin-top: 0.5rem;">Save Config</button>
            </form>
            <form method="POST" action="index.php" style="margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="reset_defaults" class="btn btn-danger" style="width: 100%;" onclick="return confirm('Are you sure you want to reset all appliances and settings to their default values? This cannot be undone.')">Reset All to Defaults</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="card" id="shopping">
            <div class="card-header">Shopping List & Wiring Guide</div>
            
            <div class="stats-grid stats-grid--shopping">
                <div class="stat-card" style="border-color: var(--success-color);">
                    <div class="stat-label">Solar Panels (<?= $panel_wattage ?>W each)</div>
                    <div class="stat-value" style="color: var(--success-color); font-size: 1.25rem;">
                        <?= $panels_needed ?>x <span><?= $panel_wattage ?>W</span>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <strong>Panel to Controller:</strong> <?= $pv_breaker_amps ?>A Breaker | <?= $pv_wire_size ?> Wire<br>
                        <strong>Controller to Battery:</strong> <?= $cc_breaker_amps ?>A Breaker | <?= $cc_wire_size ?> Wire<br>
                        <strong>Topology:</strong> Wire to reach <?= $battery_voltage ?>V <?= $controller_type ?> range<br>
                        <strong>Max PV Distance:</strong> <?= $recommended_pv_distance ?><br>
                        <strong>Panel Wiring:</strong> <?= $panel_topology_rec ?><br>
                        <strong>MPPT String Plan:</strong> <?= htmlspecialchars($panel_wiring_plan) ?><br>
                        <strong>Controller Assignment:</strong> <?= htmlspecialchars($panel_controller_plan) ?>
                        <?php if ($cc_action_note): ?><br><strong>Controller Strategy:</strong> <?= htmlspecialchars($cc_action_note) ?><?php endif; ?>
                    </div>
                </div>
                <div class="stat-card" style="border-color: var(--primary-color);">
                    <div class="stat-label">Batteries (<?= $standard_battery_v ?>V <?= $standard_battery_ah ?>Ah/unit → <?= $battery_voltage ?>V system)</div>
                    <div class="stat-value" style="color: var(--primary-color);"><?= $total_batteries ?> <span>Units</span></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <strong>Topology:</strong> <?= $batteries_in_series ?> in Series × <?= $strings_in_parallel ?> Parallel string(s)<br>
                        <strong>Battery to Inverter:</strong> <?= $main_breaker_amps ?>A Breaker | <?= $main_wire_size ?> Wire
                    </div>
                </div>
                <div class="stat-card" style="border-color: #8b5cf6; background: rgba(139,92,246,0.05);">
                    <div class="stat-label">Inverter</div>
                    <div class="stat-value" style="color: #8b5cf6; font-size: 1.25rem;"><?= number_format($inverter_selected_w) ?> <span>W selected</span></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <strong>Minimum Required:</strong> <?= number_format($inverter_needed_w) ?>W<br>
                        <strong>Selection Note:</strong> <?= htmlspecialchars($inverter_selection_note) ?><br>
                        <strong>Type:</strong> Pure Sine Wave recommended<br>
                        <strong>Cost:</strong> ₱<?= number_format($est_inverter_cost, 2) ?><br>
                        <strong>Breaker:</strong> <?= $main_breaker_amps ?>A DC (battery side)
                    </div>
                </div>
                <div class="stat-card" style="border-color: #f59e0b; background: rgba(245,158,11,0.05);">
                    <div class="stat-label"><?= $controller_type ?> Charge Controller</div>
                    <div class="stat-value" style="color: #f59e0b;"><?= number_format($cc_units_needed) ?> <span>× <?= number_format($cc_max_single) ?>A <?= htmlspecialchars($controller_type) ?></span></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                        <strong><?= htmlspecialchars($cc_controller_detail) ?></strong><br>
                        <strong><?= htmlspecialchars($mppt_unit_current_note) ?></strong><br>
                        <strong><?= htmlspecialchars($controller_pricing_note) ?></strong><br>
                        <strong>Est. Cost:</strong> ₱<?= number_format($est_cc_cost, 2) ?><br>
                        <strong>Input Breaker:</strong> <?= $pv_breaker_amps ?>A DC (PV side)<br>
                        <strong>Output Breaker:</strong> <?= $cc_breaker_amps ?>A DC (battery side)
                    </div>
                    <?php if ($cc_split_note): ?>
                        <div style="margin-top: 0.75rem; padding: 0.75rem; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.12); color: #f59e0b; font-size: 0.8rem; line-height: 1.5; border: 1px solid rgba(245, 158, 11, 0.25);">
                            <?= htmlspecialchars($cc_split_note) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">

                <!-- Panel Cost Breakdown -->
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                        <span style="font-weight: 600; color: var(--success-color);">🔆 Solar Panels</span>
                        <span style="font-weight: 600;">₱<?= number_format($est_panel_cost, 2) ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); padding-left: 0.75rem;">
                        <?= $panels_needed ?> panel units × ₱<?= number_format($applied_panel_unit_price, 2) ?>/unit
                        (<?= $panel_wattage ?>W each = <?= $total_panels_w ?>W total)
                        <br><?= htmlspecialchars($panel_pricing_note) ?>
                    </div>
                </div>

                <!-- Battery Cost Breakdown -->
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                        <span style="font-weight: 600; color: var(--primary-color);">🔋 Battery Bank</span>
                        <span style="font-weight: 600;">₱<?= number_format($est_battery_cost, 2) ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); padding-left: 0.75rem;">
                        <?= $total_batteries ?> units × ₱<?= number_format($applied_battery_unit_price, 2) ?>/unit
                        (<?= $standard_battery_v ?>V <?= $standard_battery_ah ?>Ah each)
                        <br><?= htmlspecialchars($battery_pricing_note) ?>
                    </div>
                </div>

                <!-- Inverter Cost -->
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                        <span style="font-weight: 600; color: #8b5cf6;">⚡ Inverter</span>
                        <span style="font-weight: 600;">₱<?= number_format($est_inverter_cost, 2) ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); padding-left: 0.75rem;">
                        1 unit × ₱<?= number_format($applied_inverter_unit_price, 2) ?>/unit
                        (<?= number_format($inverter_selected_w) ?>W pure sine wave inverter)
                        <br><?= htmlspecialchars($inverter_pricing_note) ?>
                        <br><?= htmlspecialchars($inverter_selection_note) ?>
                    </div>
                </div>

                <!-- MPPT/PWM Cost -->
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                        <span style="font-weight: 600; color: #f59e0b;">🔧 <?= $controller_type ?> Charge Controller</span>
                        <span style="font-weight: 600;">₱<?= number_format($est_cc_cost, 2) ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); padding-left: 0.75rem;">
                        <?= htmlspecialchars($cc_controller_label) ?>
                        <br><?= htmlspecialchars($controller_pricing_note) ?>
                        <?php if ($cc_split_note): ?><br><?= htmlspecialchars($cc_controller_detail) ?><?php endif; ?>
                    </div>
                </div>

                <!-- Wiring & Misc -->
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                        <span style="font-weight: 600; color: var(--text-muted);">🔌 Wiring & Misc.</span>
                        <span style="font-weight: 600;">₱<?= number_format($est_wiring_misc, 2) ?></span>
                    </div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); padding-left: 0.75rem;">
                        Cables, breakers, fuses, connectors, mounting hardware. Scales with panel count, battery size, controllers, and inverter power.
                    </div>
                </div>

                <div style="margin-top: 0.5rem; margin-bottom: 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.85rem 1rem; background: rgba(255,255,255,0.02);">
                    <div style="font-weight: 600; color: var(--text-main); margin-bottom: 0.5rem;">Pricing Modes Summary</div>
                    <div style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.7;">
                        <div>Solar Panels: <strong style="color: var(--text-main);"><?= $is_manual_panel_price ? 'Manual' : 'Estimated' ?></strong> · ₱<?= number_format($applied_panel_unit_price, 2) ?>/unit</div>
                        <div>Battery Bank: <strong style="color: var(--text-main);"><?= $is_manual_battery_price ? 'Manual' : 'Estimated' ?></strong> · ₱<?= number_format($applied_battery_unit_price, 2) ?>/unit</div>
                        <div>Inverter: <strong style="color: var(--text-main);"><?= $is_manual_inverter_price ? 'Manual' : 'Estimated' ?></strong> · ₱<?= number_format($applied_inverter_unit_price, 2) ?>/unit</div>
                        <div><?= htmlspecialchars($controller_type) ?> Controller: <strong style="color: var(--text-main);"><?= $is_manual_controller_price ? 'Manual' : 'Estimated' ?></strong> · ₱<?= number_format($applied_controller_unit_price, 2) ?>/unit</div>
                    </div>
                </div>

                <!-- Total -->
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.25rem; font-weight: 700; color: var(--text-main); margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 1rem;">
                    <span>Total Investment:</span>
                    <span>₱<?= number_format($est_total_cost, 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Return on Investment -->
        <div class="card" id="roi">
            <div class="card-header">Return on Investment</div>
            <div class="stats-grid stats-grid--roi">
                <div class="stat-card">
                    <div class="stat-label">Daily Savings</div>
                    <div class="stat-value" style="font-size: 1.25rem;">₱<?= number_format($daily_savings, 2) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;"><?= round($daily_kwh, 2) ?> kWh/day offset</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Monthly Savings</div>
                    <div class="stat-value" style="font-size: 1.25rem; color: var(--success-color);">₱<?= number_format($monthly_savings, 2) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">at ₱<?= $electricity_rate ?>/kWh</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Annual Savings</div>
                    <div class="stat-value" style="font-size: 1.25rem; color: var(--success-color);">₱<?= number_format($annual_savings, 2) ?></div>
                </div>
                <div class="stat-card" style="border-color: #f59e0b; background: rgba(245,158,11,0.05);">
                    <div class="stat-label">Payback Period</div>
                    <div class="stat-value" style="font-size: 1.25rem; color: #f59e0b;">
                        <?php if ($payback_years !== null): ?>
                            <?= number_format($payback_years, 1) ?> <span>yrs</span>
                        <?php else: ?>N/A<?php endif; ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                        <?php if ($payback_months !== null): ?>≈ <?= ceil($payback_months) ?> months<?php endif; ?>
                    </div>
                </div>
                <div class="stat-card" style="border-color: var(--primary-color); background: rgba(59,130,246,0.05);">
                    <div class="stat-label">25-Year Net Savings</div>
                    <div class="stat-value" style="font-size: 1.25rem; color: <?= $lifetime_savings_25yr >= 0 ? 'var(--success-color)' : 'var(--danger-color)' ?>;">
                        ₱<?= number_format(abs($lifetime_savings_25yr), 2) ?>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                        <?= $lifetime_savings_25yr >= 0 ? 'Total profit over 25 yrs' : 'Not yet recovered over 25 yrs' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" id="analytics">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                Visual Analytics
            </div>
            <?php if (!empty($chart_data)): ?>
                <p class="analytics-intro">These charts focus on high-impact decisions: what drives consumption, inverter stress, daily energy balance, cost allocation, and long-term returns.</p>
                <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem;">
                    <div class="chart-wrapper" style="text-align: center;">
                        <h4 style="color: var(--text-main); margin-bottom: 1rem; font-weight: 500;">Daily Consumption Breakdown</h4>
                        <p class="chart-desc">Shows which appliances contribute most to your daily energy demand in Wh/day.</p>
                        <div class="chart-container" style="max-width: 300px;">
                            <canvas id="powerChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-wrapper" style="text-align: center;">
                        <h4 style="color: var(--text-main); margin-bottom: 1rem; font-weight: 500;">Total Initial Cost Profile</h4>
                        <p class="chart-desc">Compares upfront spending share across panels, batteries, inverter, controller, and wiring.</p>
                        <div class="chart-container" style="max-width: 300px;">
                            <canvas id="costChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-wrapper" style="text-align: center; grid-column: 1 / -1; margin-top: 1rem;">
                        <h4 style="color: var(--text-main); margin-bottom: 1rem; font-weight: 500;">Running vs Peak Load</h4>
                        <p class="chart-desc" style="max-width: 700px;">Highlights each appliance's continuous running load versus its inductive surge demand to validate inverter sizing and startup margin.</p>
                        <div class="chart-container" style="max-width: 100%; height: 280px;">
                            <canvas id="surgeChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-wrapper" style="text-align: center; grid-column: 1 / -1; margin-top: 1rem;">
                        <h4 style="color: var(--text-main); margin-bottom: 1rem; font-weight: 500;">Estimated 24h Energy Profile</h4>
                        <p class="chart-desc" style="max-width: 700px;">Plots estimated solar generation against average consumption by hour so you can spot charging windows and potential evening deficits.</p>
                        <div class="chart-container" style="max-width: 100%; height: 250px;">
                            <canvas id="hourlyChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-wrapper" style="text-align: center; grid-column: 1 / -1; margin-top: 1rem;">
                        <h4 style="color: var(--text-main); margin-bottom: 1rem; font-weight: 500;">ROI Trend (25 Years)</h4>
                        <p class="chart-desc" style="max-width: 700px;">Tracks cumulative net savings over time to show break-even point and long-term financial outcome.</p>
                        <div class="chart-container" style="max-width: 100%; height: 450px;">
                            <canvas id="roiChart"></canvas>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted);">Add appliances to see analytics.</p>
            <?php endif; ?>
        </div>
    </div>


    
    <!-- Sidebar: Forms -->
    <div class="sidebar">
        <?php if ($is_shared_preview): ?>
        <div class="card" style="border-left: 3px solid #f59e0b;">
            <div class="card-header" style="margin-bottom: 0.75rem;">Preview Mode</div>
            <div style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.75rem;">Editing is disabled while viewing a shared setup preview.</div>
            <form method="POST" action="index.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="exit_shared_preview" class="btn" style="background: var(--border-color); color: var(--text-main);">Back to My Setup</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if (!empty($show_admin_monitor) && is_array($log_monitor_summary)): ?>
        <div class="card" style="border-left: 3px solid #f59e0b;">
            <div class="card-header" style="margin-bottom: 0.75rem;">Admin Log Monitor</div>
            <div style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.75rem;">Local admin view enabled via <strong>?admin=1</strong>.</div>

            <form method="POST" action="index.php?admin=1" style="margin-bottom: 0.75rem;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <button type="submit" name="cleanup_share_links" class="btn" style="background: var(--border-color); color: var(--text-main);">Clean Expired Share Links</button>
            </form>

            <?php if (empty($log_monitor_summary['exists'])): ?>
                <div style="font-size: 0.82rem; color: var(--text-muted);">No log file yet. It will be created when warnings/errors are recorded.</div>
            <?php else: ?>
                <div class="stats-grid" style="margin-top: 0; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.6rem;">
                    <div class="stat-card" style="padding: 0.8rem;">
                        <div class="stat-label">Errors</div>
                        <div class="stat-value" style="font-size: 1.1rem; color: var(--danger-color);"><?= (int)($log_monitor_summary['levels']['ERROR'] ?? 0) ?></div>
                    </div>
                    <div class="stat-card" style="padding: 0.8rem;">
                        <div class="stat-label">Warnings</div>
                        <div class="stat-value" style="font-size: 1.1rem; color: #f59e0b;"><?= (int)($log_monitor_summary['levels']['WARNING'] ?? 0) ?></div>
                    </div>
                    <div class="stat-card" style="padding: 0.8rem;">
                        <div class="stat-label">Info</div>
                        <div class="stat-value" style="font-size: 1.1rem;"><?= (int)($log_monitor_summary['levels']['INFO'] ?? 0) ?></div>
                    </div>
                    <div class="stat-card" style="padding: 0.8rem;">
                        <div class="stat-label">Parsed Lines</div>
                        <div class="stat-value" style="font-size: 1.1rem;"><?= (int)($log_monitor_summary['total_lines'] ?? 0) ?></div>
                    </div>
                </div>

                <div style="font-size: 0.8rem; color: var(--text-main); margin-top: 0.9rem; margin-bottom: 0.4rem; font-weight: 600;">Recent Warnings/Errors</div>
                <?php if (empty($log_monitor_summary['recent'])): ?>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">No recent warning/error events in the scanned log window.</div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <?php foreach ($log_monitor_summary['recent'] as $event): ?>
                            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.55rem 0.65rem; background: rgba(255,255,255,0.02);">
                                <div style="display: flex; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.2rem;">
                                    <strong style="font-size: 0.75rem; color: <?= ($event['level'] ?? '') === 'ERROR' ? 'var(--danger-color)' : '#f59e0b' ?>;"><?= htmlspecialchars((string)($event['level'] ?? 'LOG')) ?></strong>
                                    <span style="font-size: 0.72rem; color: var(--text-muted);"><?= htmlspecialchars((string)($event['ts'] ?? '')) ?></span>
                                </div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);"><?= htmlspecialchars((string)($event['message'] ?? '')) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Affiliate Products -->
        <?php if (!empty($affiliate_products)): ?>
        <div class="card affiliate-products" style="background: linear-gradient(135deg, rgba(245,158,11,0.08), rgba(59,130,246,0.08)); border: 1px solid rgba(245,158,11,0.3);">
            <div class="card-header" style="background: rgba(245,158,11,0.1); border-bottom: 1px solid rgba(245,158,11,0.2); margin-bottom: 1rem;">🛍️ Shop Products</div>
            <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($affiliate_products as $category): ?>
                    <?php if (!empty($category['name'])): ?>
                    <li style="padding: 0.75rem; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); display: flex; flex-direction: column; gap: 0.5rem;">
                        <div style="font-weight: 600; color: var(--text-main); font-size: 0.9rem;"><?= htmlspecialchars($category['name']) ?></div>
                        <?php if (!empty($category['products']) && is_array($category['products'])): ?>
                            <?php foreach ($category['products'] as $product): ?>
                            <details style="font-size: 0.8rem; color: var(--text-muted); padding-top: 0.25rem; border-top: 1px solid rgba(0,0,0,0.1);">
                                <summary style="cursor: pointer; font-weight: 500; color: var(--text-main); list-style: none; display: flex; align-items: center; justify-content: space-between; padding: 0.1rem 0; user-select: none;" onclick="this.parentElement.querySelector('.product-links').style.display = this.parentElement.open ? 'none' : 'flex';">
                                    <span><?= htmlspecialchars($product['name'] ?? 'Product') ?></span>
                                    <span class="toggle-icon" style="font-size: 0.65rem; color: var(--text-muted); transition: transform 0.2s;">▼</span>
                                </summary>
                                <div class="product-links" style="display: none; flex-direction: column; gap: 0.4rem; margin-top: 0.5rem;">
                                    <?php if (!empty($product['shopee'])): ?>
                                        <?php if (is_array($product['shopee'])): ?>
                                            <?php foreach ($product['shopee'] as $idx => $shopee_item): ?>
                                                <?php 
                                                    // Handle both old format (string) and new format (object with url and text)
                                                    if (is_string($shopee_item)) {
                                                        $shopee_url = $shopee_item;
                                                        $shopee_text = '🛒 Shopee' . ($idx > 0 ? ' (' . ($idx + 1) . ')' : '');
                                                    } else {
                                                        $shopee_url = $shopee_item['url'] ?? '';
                                                        $shopee_text = '🛒 ' . ($shopee_item['text'] ?? 'Shopee' . ($idx > 0 ? ' (' . ($idx + 1) . ')' : ''));
                                                    }
                                                ?>
                                                <a href="<?= htmlspecialchars($shopee_url) ?>" target="_blank" rel="noopener noreferrer" style="width: 100%; padding: 0.35rem 0.4rem; background: #ee4d2d; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(238,77,45,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';"><?= htmlspecialchars($shopee_text) ?></a>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                        <a href="<?= htmlspecialchars($product['shopee']) ?>" target="_blank" rel="noopener noreferrer" style="width: 100%; padding: 0.35rem 0.4rem; background: #ee4d2d; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(238,77,45,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">🛒 Shopee</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($product['lazada'])): ?>
                                        <?php if (is_array($product['lazada'])): ?>
                                            <?php foreach ($product['lazada'] as $idx => $lazada_item): ?>
                                                <?php 
                                                    // Handle both old format (string) and new format (object with url and text)
                                                    if (is_string($lazada_item)) {
                                                        $lazada_url = $lazada_item;
                                                        $lazada_text = '🛍️ Lazada' . ($idx > 0 ? ' (' . ($idx + 1) . ')' : '');
                                                    } else {
                                                        $lazada_url = $lazada_item['url'] ?? '';
                                                        $lazada_text = '🛍️ ' . ($lazada_item['text'] ?? 'Lazada' . ($idx > 0 ? ' (' . ($idx + 1) . ')' : ''));
                                                    }
                                                ?>
                                                <a href="<?= htmlspecialchars($lazada_url) ?>" target="_blank" rel="noopener noreferrer" style="width: 100%; padding: 0.35rem 0.4rem; background: #0047ab; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(0,71,171,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';"><?= htmlspecialchars($lazada_text) ?></a>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                        <a href="<?= htmlspecialchars($product['lazada']) ?>" target="_blank" rel="noopener noreferrer" style="width: 100%; padding: 0.35rem 0.4rem; background: #0047ab; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(0,71,171,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">🛍️ Lazada</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </details>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- Fallback for old structure -->
                            <div style="display: flex; gap: 0.4rem;">
                                <?php if (!empty($category['shopee'])): ?>
                                <a href="<?= htmlspecialchars($category['shopee']) ?>" target="_blank" rel="noopener noreferrer" style="flex: 1; padding: 0.35rem 0.4rem; background: #ee4d2d; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(238,77,45,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">Shopee</a>
                                <?php endif; ?>
                                <?php if (!empty($category['lazada'])): ?>
                                <a href="<?= htmlspecialchars($category['lazada']) ?>" target="_blank" rel="noopener noreferrer" style="flex: 1; padding: 0.35rem 0.4rem; background: #0047ab; color: white; text-decoration: none; border-radius: 3px; font-size: 0.7rem; font-weight: 600; text-align: center; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 2px 6px rgba(0,71,171,0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">Lazada</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <!-- Disclaimer -->
    <div class="card" style="grid-column: 1 / -1; margin-bottom: 2rem; border-left: 4px solid var(--danger-color); background-color: rgba(239, 68, 68, 0.02); padding: 1rem 1.5rem;">
        <h3 style="color: var(--danger-color); font-size: 1rem; margin-bottom: 0.5rem; display: flex; align-items: center;">
            <span style="font-size: 1.25rem; margin-right: 0.5rem;">⚠️</span> Disclaimer
        </h3>
        <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.7; margin-bottom: 0.75rem;">
            <strong>Planning Tool Only - Not a Substitute for Professional Design.</strong> This calculator provides estimates for energy demand, battery capacity, panel sizing, wiring guidance, breaker ratings, and costs based on user inputs and general assumptions. Results are not a certified electrical design.
        </p>
        <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.7; margin-bottom: 0.75rem;">
            Actual performance and safety requirements may differ due to site conditions, cable run length, voltage drop, ambient temperature, equipment tolerances, and local electrical code requirements. Product compatibility and installation details must always be verified against manufacturer manuals.
        </p>
        <p style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.7; margin-bottom: 0;">
            Before purchase or installation, consult a <strong>licensed electrician or qualified solar professional</strong>. By using this app, you acknowledge that all implementation decisions are your responsibility. The developers are not liable for injury, damage, code violations, or losses arising from use of this estimator.
        </p>
    </div>

    <footer class="site-footer">
        <div><strong>Solar Setup Calculator</strong> • <?= date('Y') ?></div>
        <div>Built for estimation, planning, and educational use only.</div>
    </footer>
</div>

<button type="button" id="openGuideFab" class="btn btn-primary help-fab">Help Guide</button>

<div id="guideModal" class="modal-overlay" style="display: none;" aria-hidden="true">
    <div class="modal-content help-modal" role="dialog" aria-modal="true" aria-labelledby="guideModalTitle">
        <h3 id="guideModalTitle" style="color: var(--primary-color); font-size: 1.15rem; margin-bottom: 0.9rem;">How To Use Solar Setup Calculator</h3>
        <div class="guide-lang-switch" role="tablist" aria-label="Guide language switch">
            <button type="button" class="guide-lang-btn active" id="guideLangEnBtn" data-lang="en" role="tab" aria-selected="true">English</button>
            <button type="button" class="guide-lang-btn" id="guideLangTlBtn" data-lang="tl" role="tab" aria-selected="false">Tagalog</button>
        </div>

        <div id="guideContentEn" class="guide-lang-content active" data-guide-lang="en">
            <p class="help-section-title">Before You Start</p>
            <ol class="help-steps" style="margin-bottom: 0.85rem;">
                <li>Prepare your appliance details: rated watts, estimated daily usage hours, and quantity for each item (example: <strong>Electric Fan, 65W, 8h/day, Qty 2</strong>).</li>
                <li>Use realistic values. If usage varies, enter your average daily use to avoid over- or under-sizing.</li>
            </ol>

            <p class="help-section-title">Step-by-Step Setup</p>
            <ol class="help-steps">
                <li>In the appliance form (right panel), enter appliance name, watts, hours/day, and quantity, then click <strong>Add to Setup</strong> (example: <strong>TV, 120W, 5h/day, Qty 1</strong>).</li>
                <li>Enable <strong>Contains Motor/Compressor (Surge Load)</strong> for devices like refrigerators, pumps, and air conditioners so inverter sizing includes startup surge.</li>
                <li>Review the <strong>Appliances Usage</strong> table and correct any row using <strong>Edit</strong> or <strong>Delete</strong>. This table is your primary load profile.</li>
                <li>Open <strong>System Config</strong> and set: controller type (MPPT/PWM), system voltage, sun hours/day, autonomy days, battery type, battery unit voltage/capacity, and inverter size (example: <strong>MPPT, 24V, 4.5h sun, 1 day autonomy</strong>).</li>
                <li>Under <strong>Pricing Overrides</strong>, keep Estimated mode for quick planning or switch to Manual mode to use current supplier prices (example: <strong>Panel manual price = 7,200 PHP/unit</strong>).</li>
                <li>Click <strong>Save Config</strong> and review <strong>System Requirements</strong> to validate daily energy, battery Ah requirement, panel wattage, inverter minimum, and controller current.</li>
                <li>Check <strong>Shopping List &amp; Wiring Guide</strong> for equipment quantities, topology (series/parallel), breaker guidance, and investment cost breakdown.</li>
                <li>Use <strong>ROI</strong> cards for savings and payback timeline, then confirm assumptions with <strong>Visual Analytics</strong> charts.</li>
            </ol>

            <p class="help-section-title">How To Read Key Outputs</p>
            <ol class="help-steps">
                <li><strong>Total Daily Consumption (Wh/day):</strong> Your complete daily energy requirement including configured system loss (example: <strong>2,400 Wh/day</strong>).</li>
                <li><strong>Battery Ah @ System Voltage:</strong> Minimum storage target based on battery type DOD and autonomy days (example: <strong>24V system -> 200Ah target</strong>).</li>
                <li><strong>Minimum Solar Panels (W):</strong> Required panel power based on your selected sun hours; lower sun hours usually means more panels.</li>
                <li><strong>Minimum Inverter Size (W):</strong> Includes margin for safe operation; always choose equal or higher real product rating.</li>
                <li><strong>Payback Period:</strong> Estimated time needed for energy savings to recover initial investment (example: <strong>3.8 years</strong>).</li>
            </ol>

            <div class="help-note">Tip: Use <strong>Reset All to Defaults</strong> when you want to run a fresh scenario and compare multiple system options.</div>
        </div>

        <div id="guideContentTl" class="guide-lang-content" data-guide-lang="tl">
            <p class="help-section-title">Bago Magsimula</p>
            <ol class="help-steps" style="margin-bottom: 0.85rem;">
                <li>Ihanda ang detalye ng bawat appliance: rated watts, tantiyang oras ng gamit kada araw, at dami (quantity) (halimbawa: <strong>Electric Fan, 65W, 8h/day, Qty 2</strong>).</li>
                <li>Gumamit ng realistic na values. Kung pabago-bago ang paggamit, ilagay ang average daily use para mas tama ang sizing.</li>
            </ol>

            <p class="help-section-title">Detalyadong Proseso</p>
            <ol class="help-steps">
                <li>Sa appliance form (kanang panel), ilagay ang appliance name, watts, hours/day, at quantity, pagkatapos pindutin ang <strong>Add to Setup</strong> (halimbawa: <strong>TV, 120W, 5h/day, Qty 1</strong>).</li>
                <li>I-check ang <strong>Contains Motor/Compressor (Surge Load)</strong> para sa ref, pump, aircon, at iba pang may mataas na startup demand.</li>
                <li>I-verify ang <strong>Appliances Usage</strong> table at itama ang mali gamit ang <strong>Edit</strong> o <strong>Delete</strong>. Ito ang pangunahing basehan ng load mo.</li>
                <li>Sa <strong>System Config</strong>, i-set ang controller type (MPPT/PWM), system voltage, sun hours/day, autonomy days, battery type, battery unit voltage/capacity, at inverter size (halimbawa: <strong>MPPT, 24V, 4.5h sun, 1 day autonomy</strong>).</li>
                <li>Sa <strong>Pricing Overrides</strong>, puwedeng Estimated mode para mabilis, o Manual mode kung may actual supplier pricing ka (halimbawa: <strong>Panel manual price = 7,200 PHP/unit</strong>).</li>
                <li>Pindutin ang <strong>Save Config</strong>, pagkatapos tingnan ang <strong>System Requirements</strong> para sa daily energy, battery Ah requirement, panel wattage, inverter minimum, at controller current.</li>
                <li>Tingnan ang <strong>Shopping List &amp; Wiring Guide</strong> para sa dami ng kagamitan, series/parallel topology, breaker guidance, at cost breakdown.</li>
                <li>Gamitin ang <strong>ROI</strong> para sa savings at payback timeline, at i-validate ang assumptions sa <strong>Visual Analytics</strong>.</li>
            </ol>

            <p class="help-section-title">Paano Basahin Ang Mahahalagang Output</p>
            <ol class="help-steps">
                <li><strong>Total Daily Consumption (Wh/day):</strong> Kabuuang daily energy requirement mo kasama ang naka-set na system loss (halimbawa: <strong>2,400 Wh/day</strong>).</li>
                <li><strong>Battery Ah @ System Voltage:</strong> Minimum storage target base sa battery type DOD at autonomy days (halimbawa: <strong>24V system -> 200Ah target</strong>).</li>
                <li><strong>Minimum Solar Panels (W):</strong> Required panel power base sa sun hours; kapag mas mababa ang sun hours, kadalasang mas maraming panel ang kailangan.</li>
                <li><strong>Minimum Inverter Size (W):</strong> May safety margin na ito; pumili ng actual inverter na kapareho o mas mataas ang rating.</li>
                <li><strong>Payback Period:</strong> Tantiyang panahon bago mabawi ng savings ang initial investment (halimbawa: <strong>3.8 years</strong>).</li>
            </ol>

            <div class="help-note">Tip: Gamitin ang <strong>Reset All to Defaults</strong> kung gusto mong magsimula ng panibagong scenario at mag-compare ng iba-ibang setup.</div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem;">
            <button type="button" id="closeGuideModal" class="btn btn-primary" style="width: auto;">Close</button>
        </div>
    </div>
</div>

<script>
    function toggleSunHoursInput(selectEl) {
        const customInput = document.getElementById('custom_sun');
        if (!selectEl || !customInput) {
            return;
        }

        const useCustom = selectEl.value === 'custom';
        customInput.style.display = useCustom ? 'block' : 'none';
        customInput.required = useCustom;
        customInput.disabled = !useCustom;
    }

    function toggleMpptCustomInput() {
        const preset = document.getElementById('mppt_current_preset');
        const custom = document.getElementById('mppt_current_custom');
        if (!preset || !custom) {
            return;
        }

        const showCustom = preset.value === 'custom';
        custom.style.display = showCustom ? 'block' : 'none';
        custom.required = showCustom;
        custom.disabled = !showCustom;
    }

    // Product links collapsible toggle — rotate arrow icon on open/close
    document.querySelectorAll('.affiliate-products details').forEach(function(details) {
        details.addEventListener('toggle', function() {
            const icon = details.querySelector('.toggle-icon');
            const links = details.querySelector('.product-links');
            if (icon) icon.style.transform = details.open ? 'rotate(180deg)' : '';
            if (links) links.style.display = details.open ? 'flex' : 'none';
        });
    });

    function toggleInverterCustomInput() {
        const preset = document.getElementById('inverter_power_preset');
        const custom = document.getElementById('inverter_power_custom');
        if (!preset || !custom) {
            return;
        }

        const showCustom = preset.value === 'custom';
        custom.style.display = showCustom ? 'block' : 'none';
        custom.required = showCustom;
        custom.disabled = !showCustom;
    }

    function toggleControllerPriceInput() {
        const mode = document.getElementById('controller_price_mode');
        const priceInput = document.getElementById('controller_unit_price');
        if (!mode || !priceInput) {
            return;
        }

        const useManual = mode.value === 'manual';
        priceInput.required = useManual;
        priceInput.disabled = !useManual;
        priceInput.style.opacity = useManual ? '1' : '0.65';
    }

    function togglePriceOverride(modeId, inputId) {
        const mode = document.getElementById(modeId);
        const input = document.getElementById(inputId);
        if (!mode || !input) {
            return;
        }

        const useManual = mode.value === 'manual';
        input.required = useManual;
        input.disabled = !useManual;
        input.style.opacity = useManual ? '1' : '0.65';
    }

    function syncBatteryUnitVoltage() {
        const systemVoltageSelect = document.getElementById('battery_voltage');
        const unitVoltageSelect = document.getElementById('battery_unit_voltage');
        if (!systemVoltageSelect || !unitVoltageSelect) {
            return;
        }

        const systemVoltage = parseInt(systemVoltageSelect.value, 10);
        let hasValidSelection = false;

        Array.from(unitVoltageSelect.options).forEach(function(option) {
            const unitVoltage = parseInt(option.value, 10);
            const allowed = unitVoltage <= systemVoltage;
            option.disabled = !allowed;
            if (allowed && option.selected) {
                hasValidSelection = true;
            }
        });

        if (!hasValidSelection) {
            const fallback = Array.from(unitVoltageSelect.options).find(function(option) {
                return !option.disabled;
            });
            if (fallback) {
                unitVoltageSelect.value = fallback.value;
            }
        }
    }

    function updateControllerConfigFields(controllerSelect) {
        const isPwm = controllerSelect && controllerSelect.value === 'PWM';
        const controllerType = isPwm ? 'PWM' : 'MPPT';
        const controllerCurrentLabel = document.getElementById('controller_current_label');
        const controllerCurrentHelp = document.getElementById('controller_current_help');
        const currentCustom = document.getElementById('mppt_current_custom');
        const controllerPriceModeLabel = document.getElementById('controller_price_mode_label');
        const controllerPriceLabel = document.getElementById('controller_price_label');
        const controllerPriceHelp = document.getElementById('controller_price_help');
        const controllerPriceInput = document.getElementById('controller_unit_price');

        if (controllerCurrentLabel) {
            controllerCurrentLabel.textContent = controllerType + ' Unit Current';
        }

        if (controllerCurrentHelp) {
            controllerCurrentHelp.textContent = 'Used for ' + controllerType + ' sizing. Allowed range: 10A to 150A.';
        }

        if (currentCustom) {
            currentCustom.placeholder = 'Custom ' + controllerType + ' current (A)';
        }

        if (controllerPriceModeLabel) {
            controllerPriceModeLabel.textContent = controllerType + ' Price Mode';
        }

        if (controllerPriceLabel) {
            controllerPriceLabel.textContent = controllerType + ' Price per Unit';
        }

        if (controllerPriceHelp) {
            controllerPriceHelp.textContent = 'Use manual price to override the automatic ' + controllerType + ' controller estimate.';
        }

        if (controllerPriceInput) {
            controllerPriceInput.placeholder = controllerType + ' price per unit';
        }

        toggleMpptCustomInput();
        toggleControllerPriceInput();
    }

    function getFieldFriendlyName(field) {
        const nameMap = {
            name: 'Appliance Name',
            watts: 'Watts',
            hours: 'Hours/Day',
            quantity: 'Quantity',
            sun_hours_custom: 'Custom Sun Hours',
            days_of_autonomy: 'Autonomy (Days)',
            electricity_rate: 'Electricity Rate',
            panel_wattage: 'Panel Wattage',
            battery_capacity: 'Battery Capacity',
            inverter_power_custom: 'Custom Inverter Size',
            panel_unit_price: 'Solar Panel Price',
            battery_unit_price: 'Battery Price',
            inverter_unit_price: 'Inverter Price',
            controller_unit_price: 'Controller Price'
        };

        if (field.name && nameMap[field.name]) {
            return nameMap[field.name];
        }

        return field.name || 'This field';
    }

    function copyShareLink() {
        const input = document.getElementById('generated_share_url');
        if (!input) {
            return;
        }

        input.select();
        input.setSelectionRange(0, 99999);

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).catch(function() {
                document.execCommand('copy');
            });
            return;
        }

        document.execCommand('copy');
    }

    function getCustomValidationMessage(field) {
        const label = getFieldFriendlyName(field);
        const min = field.min;
        const max = field.max;

        if (field.validity.valueMissing) {
            return label + ' is required.';
        }

        if (field.validity.tooLong) {
            return label + ' is too long. Please shorten your input.';
        }

        if (field.validity.rangeUnderflow && min !== '') {
            return label + ' must be at least ' + min + '.';
        }

        if (field.validity.rangeOverflow && max !== '') {
            return label + ' must be at most ' + max + '.';
        }

        if (field.validity.stepMismatch) {
            return 'Please enter a valid increment for ' + label + '.';
        }

        if (field.validity.badInput) {
            return 'Please enter a valid number for ' + label + '.';
        }

        return '';
    }

    function attachCustomValidationMessages() {
        const fields = document.querySelectorAll('input[name], textarea[name]');
        fields.forEach(function(field) {
            field.addEventListener('invalid', function() {
                field.setCustomValidity(getCustomValidationMessage(field));
            });

            field.addEventListener('input', function() {
                field.setCustomValidity('');
            });

            field.addEventListener('change', function() {
                field.setCustomValidity('');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const sunHoursSelect = document.getElementById('sun_hours_select');
        if (sunHoursSelect) {
            toggleSunHoursInput(sunHoursSelect);
        }

        const controllerSelect = document.querySelector('select[name="controller_type"]');
        if (controllerSelect) {
            updateControllerConfigFields(controllerSelect);
        }

        syncBatteryUnitVoltage();

        toggleControllerPriceInput();
        togglePriceOverride('panel_price_mode', 'panel_unit_price');
        togglePriceOverride('battery_price_mode', 'battery_unit_price');
        togglePriceOverride('inverter_price_mode', 'inverter_unit_price');
        toggleInverterCustomInput();
        attachCustomValidationMessages();

        const guideModal = document.getElementById('guideModal');
        const openGuideNav = document.getElementById('openGuideNav');
        const openGuideFab = document.getElementById('openGuideFab');
        const closeGuideModalBtn = document.getElementById('closeGuideModal');
        const guideLangButtons = document.querySelectorAll('.guide-lang-btn');
        const guideLangContents = document.querySelectorAll('.guide-lang-content');

        function setGuideLanguage(langCode) {
            guideLangButtons.forEach(function(button) {
                const isActive = button.getAttribute('data-lang') === langCode;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            guideLangContents.forEach(function(content) {
                const isActive = content.getAttribute('data-guide-lang') === langCode;
                content.classList.toggle('active', isActive);
            });
        }

        function openGuideModal() {
            if (!guideModal) {
                return;
            }
            guideModal.style.display = 'flex';
            guideModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
        }

        function closeGuideModal() {
            if (!guideModal) {
                return;
            }
            guideModal.style.display = 'none';
            guideModal.setAttribute('aria-hidden', 'true');
            if (!document.querySelector('.modal-overlay:not([style*="display: none"])')) {
                document.body.classList.remove('modal-open');
            }
        }

        if (openGuideNav) {
            openGuideNav.addEventListener('click', function(event) {
                event.preventDefault();
                openGuideModal();
            });
        }

        if (openGuideFab) {
            openGuideFab.addEventListener('click', openGuideModal);
        }

        if (closeGuideModalBtn) {
            closeGuideModalBtn.addEventListener('click', closeGuideModal);
        }

        if (guideModal) {
            guideModal.addEventListener('click', function(event) {
                if (event.target === guideModal) {
                    closeGuideModal();
                }
            });
        }

        guideLangButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                const langCode = button.getAttribute('data-lang') || 'en';
                setGuideLanguage(langCode);
            });
        });

        setGuideLanguage('en');

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && guideModal && guideModal.style.display !== 'none') {
                closeGuideModal();
            }
        });

        if (!localStorage.getItem('solar_disclaimer_agreed')) {
            document.body.classList.add('modal-open');
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal-content">
                    <h3 style="color: var(--danger-color); font-size: 1.25rem; margin-bottom: 1rem; display: flex; align-items: center;">
                        <span style="font-size: 1.5rem; margin-right: 0.5rem;">⚠️</span> Important Disclaimer
                    </h3>
                    <div class="guide-lang-switch" role="tablist" aria-label="Disclaimer language switch" style="margin-bottom: 1rem;">
                        <button type="button" class="guide-lang-btn active disclaimer-lang-btn" data-disclaimer-lang="en" role="tab" aria-selected="true">English</button>
                        <button type="button" class="guide-lang-btn disclaimer-lang-btn" data-disclaimer-lang="tl" role="tab" aria-selected="false">Tagalog</button>
                    </div>

                    <div class="disclaimer-lang-content" data-disclaimer-content="en" style="display: block;">
                        <p style="color: var(--text-main); font-size: 0.95rem; line-height: 1.65; margin-bottom: 1rem;">
                            <strong>Planning Tool Only - Not Professional Engineering Advice.</strong>
                        </p>
                        <ul style="color: var(--text-main); font-size: 0.92rem; line-height: 1.65; margin: 0 0 1.4rem 1rem; padding: 0;">
                            <li>This app provides estimates only for sizing, wiring guidance, and cost planning.</li>
                            <li>Actual safe design depends on site conditions, voltage drop, equipment specs, and local code compliance.</li>
                            <li>Always verify final design with manufacturer documentation and a licensed electrician or qualified solar installer.</li>
                            <li>By proceeding, you accept responsibility for installation decisions and risk management.</li>
                        </ul>
                        <p style="color: var(--text-muted); font-size: 0.82rem; line-height: 1.6; margin-bottom: 1.2rem;">
                            The developers are not liable for injury, property damage, code violations, or financial loss resulting from use of this estimator.
                        </p>
                    </div>

                    <div class="disclaimer-lang-content" data-disclaimer-content="tl" style="display: none;">
                        <p style="color: var(--text-main); font-size: 0.95rem; line-height: 1.65; margin-bottom: 1rem;">
                            <strong>Pang-plano at estimate lamang ito - hindi kapalit ng professional engineering advice.</strong>
                        </p>
                        <ul style="color: var(--text-main); font-size: 0.92rem; line-height: 1.65; margin: 0 0 1.4rem 1rem; padding: 0;">
                            <li>Ang app na ito ay nagbibigay lang ng estimate para sa sizing, wiring guidance, at cost planning.</li>
                            <li>Ang aktwal na ligtas na design ay nakadepende sa site conditions, voltage drop, equipment specs, at local code compliance.</li>
                            <li>Laging i-verify ang final design gamit ang manufacturer documentation at licensed electrician o qualified solar installer.</li>
                            <li>Sa pagpapatuloy, tinatanggap mo ang responsibilidad sa installation decisions at risk management.</li>
                        </ul>
                        <p style="color: var(--text-muted); font-size: 0.82rem; line-height: 1.6; margin-bottom: 1.2rem;">
                            Hindi mananagot ang developers sa injury, property damage, code violations, o financial loss na maaaring magmula sa paggamit ng estimator na ito.
                        </p>
                    </div>

                    <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                        <button id="disagreeBtn" class="btn" style="flex: 1; background-color: var(--border-color); color: var(--text-main); font-size: 0.95rem; padding: 0.75rem;">I Disagree</button>
                        <button id="agreeBtn" class="btn btn-primary" style="flex: 1; font-size: 0.95rem; padding: 0.75rem;">I Understand and Agree</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);

            const disclaimerLangButtons = modal.querySelectorAll('.disclaimer-lang-btn');
            const disclaimerLangContents = modal.querySelectorAll('.disclaimer-lang-content');

            function setDisclaimerLanguage(langCode) {
                disclaimerLangButtons.forEach(function(button) {
                    const isActive = button.getAttribute('data-disclaimer-lang') === langCode;
                    button.classList.toggle('active', isActive);
                    button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });

                disclaimerLangContents.forEach(function(content) {
                    const isActive = content.getAttribute('data-disclaimer-content') === langCode;
                    content.style.display = isActive ? 'block' : 'none';
                });
            }

            disclaimerLangButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    const langCode = button.getAttribute('data-disclaimer-lang') || 'en';
                    setDisclaimerLanguage(langCode);
                });
            });

            setDisclaimerLanguage('en');

            document.getElementById('agreeBtn').addEventListener('click', function() {
                localStorage.setItem('solar_disclaimer_agreed', 'true');
                modal.style.display = 'none';
                document.body.classList.remove('modal-open');
            });

            document.getElementById('disagreeBtn').addEventListener('click', function() {
                document.body.innerHTML = `
                    <div style="height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 2rem;">
                        <span style="font-size: 4rem; margin-bottom: 1rem;">🛑</span>
                        <h2 style="font-size: 1.75rem; margin-bottom: 1rem; color: var(--text-main);">Access Denied</h2>
                        <p style="color: var(--text-muted); max-width: 450px; line-height: 1.6; margin-bottom: 2rem;">You must agree to the disclaimer to use the Solar Setup Calculator. This is to ensure you understand that this tool provides estimates, not professional advice.</p>
                        <button onclick="window.location.reload()" class="btn btn-primary" style="max-width: 200px;">Refresh Page</button>
                    </div>
                `;
                document.body.classList.remove('modal-open');
            });
        }
    });

    <?php if (!empty($chart_data)): ?>
    
    // 1. Appliances Doughnut
    const ctxPower = document.getElementById('powerChart').getContext('2d');
    new Chart(ctxPower, {
        type: 'doughnut',
        data: {
            labels: <?= $chart_labels_json ?>,
            datasets: [{
                data: <?= $chart_data_json ?>,
                backgroundColor: <?= $chart_colors_json ?>,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#94a3b8' } },
                tooltip: { callbacks: { label: function(context) { return ' ' + context.label + ': ' + context.raw + ' Wh/Day'; } } }
            }
        }
    });

    // 2. Running vs Peak Load — stacked bar per appliance
    const ctxSurge = document.getElementById('surgeChart').getContext('2d');
    new Chart(ctxSurge, {
        type: 'bar',
        data: {
            labels: <?= $surge_labels_json ?>,
            datasets: [
                {
                    label: 'Running Watts',
                    data: <?= $surge_running_json ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    stack: 'load'
                },
                {
                    label: 'Surge (Extra)',
                    data: <?= $surge_extra_json ?>,
                    backgroundColor: '#f59e0b',
                    borderRadius: 4,
                    stack: 'load'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false },
                    ticks: { color: '#94a3b8', maxRotation: 35, minRotation: 0 }
                },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    grid: { color: '#334155' },
                    ticks: {
                        color: '#94a3b8',
                        callback: v => v + ' W'
                    }
                }
            },
            plugins: {
                legend: { labels: { color: '#94a3b8' } },
                tooltip: {
                    callbacks: {
                        footer: function(items) {
                            const total = items.reduce((s, i) => s + i.parsed.y, 0);
                            return 'Peak Total: ' + total.toLocaleString() + ' W';
                        }
                    }
                }
            }
        }
    });

    // 3. Hourly Profile Line Chart
    const ctxHourly = document.getElementById('hourlyChart').getContext('2d');
    new Chart(ctxHourly, {
        type: 'line',
        data: {
            labels: <?= $hourly_labels_json ?>,
            datasets: [
                {
                    label: 'Solar Generation (W)',
                    data: <?= $hourly_gen_json ?>,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'Est. Consumption (W)',
                    data: <?= $hourly_cons_json ?>,
                    borderColor: '#ef4444',
                    backgroundColor: 'transparent',
                    borderDash: [5, 5],
                    tension: 0.1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: '#334155' }, ticks: { color: '#94a3b8' } },
                x: { grid: { color: '#334155' }, ticks: { color: '#94a3b8', maxTicksLimit: 12 } }
            },
            plugins: {
                legend: { position: 'top', labels: { color: '#94a3b8' } }
            }
        }
    });

    // 4. Cost Doughnut
    const ctxCost = document.getElementById('costChart').getContext('2d');
    const pesoFormatter = new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 0
    });
    new Chart(ctxCost, {
        type: 'pie',
        data: {
            labels: <?= $cost_labels_json ?>,
            datasets: [{
                data: <?= $cost_data_json ?>,
                backgroundColor: ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#64748b'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#94a3b8' } },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const data = context.dataset.data || [];
                            const total = data.reduce(function(sum, value) {
                                return sum + Number(value || 0);
                            }, 0);
                            const amount = Number(context.raw || 0);
                            const percent = total > 0 ? (amount / total) * 100 : 0;
                            const label = context.label || 'Component';

                            return ' ' + label + ': ' + pesoFormatter.format(amount) + ' (' + percent.toFixed(1) + '%)';
                        },
                        footer: function(tooltipItems) {
                            if (!tooltipItems || tooltipItems.length === 0) {
                                return '';
                            }
                            const data = tooltipItems[0].dataset.data || [];
                            const total = data.reduce(function(sum, value) {
                                return sum + Number(value || 0);
                            }, 0);
                            return 'Total: ' + pesoFormatter.format(total);
                        }
                    }
                }
            }
        }
    });

    // 5. ROI Trend (25 Years)
    const ctxRoi = document.getElementById('roiChart').getContext('2d');
    new Chart(ctxRoi, {
        type: 'line',
        data: {
            labels: <?= $roi_year_labels_json ?>,
            datasets: [
                {
                    label: 'Cumulative Net Savings (PHP)',
                    data: <?= $roi_net_savings_json ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    fill: true,
                    tension: 0.25
                },
                {
                    label: 'Break-even Line',
                    data: <?= $roi_break_even_json ?>,
                    borderColor: '#94a3b8',
                    backgroundColor: 'transparent',
                    borderDash: [6, 4],
                    pointRadius: 0,
                    tension: 0
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    grid: { color: '#334155' },
                    ticks: {
                        color: '#94a3b8',
                        callback: function(value) {
                            return '₱' + Number(value).toLocaleString();
                        }
                    }
                },
                x: {
                    grid: { color: '#334155' },
                    ticks: { color: '#94a3b8', maxTicksLimit: 6 }
                }
            },
            plugins: {
                legend: { position: 'top', labels: { color: '#94a3b8' } }
            }
        }
    });
    
    <?php endif; ?>
</script>
</body>
</html>