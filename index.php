<?php
session_start();
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
require_once 'google_sheets.php';

// Require login to access
requireLogin();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'refresh_lab_status':
            if (isset($_SESSION['veralab_username']) && isset($_SESSION['veralab_password'])) {
                $data = scrapeData($_SESSION['veralab_username'], $_SESSION['veralab_password']);
                logActivity($_SESSION['user_id'], 'refresh_lab_status', 'Refreshed lab status data');
                echo json_encode(['success' => true, 'data' => $data]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Not logged in to VeraLab']);
            }
            exit;
            
        case 'get_fault_reports':
            $data = getDailyFaultReports();
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
            
        case 'get_lab_checks':
            $data = getHourlyLabChecks();
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
            
        case 'get_test_stats':
            $data = getTestStatistics();
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
    }
}

$showVeraLabLogin = !isset($_SESSION['veralab_username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar .user-info {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .navbar .badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
        }
        
        .navbar button {
            padding: 8px 16px;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 5px;
            cursor: pointer;
        }
        
        .navbar button:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .card h2 {
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .veralab-login {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .veralab-login input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            flex: 1;
            min-width: 150px;
        }
        
        .btn {
            padding: 8px 16px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #28a745;
        }
        
        .btn-secondary:hover {
            background: #218838;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
            flex-wrap: wrap;
        }
        
        .tab {
            padding: 10px 20px;
            background: #f0f0f0;
            border: none;
            cursor: pointer;
            border-radius: 5px 5px 0 0;
            font-size: 14px;
        }
        
        .tab.active {
            background: #667eea;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background: #f5f5f5;
        }
        
        .controls {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .status-indicator.connected {
            background: #28a745;
        }
        
        .status-indicator.offline {
            background: #dc3545;
        }
        
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>LabVision - Lab Management System</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
            <span class="badge"><?php echo strtoupper($_SESSION['role']); ?></span>
            <?php if (isAdmin()): ?>
                <a href="admin.php"><button>Admin Panel</button></a>
            <?php endif; ?>
            <a href="logout.php"><button>Logout</button></a>
        </div>
    </div>
    
    <div class="container">
        <?php if ($showVeraLabLogin): ?>
        <div class="card">
            <h2>VeraLab Login Required</h2>
            <form method="POST" action="veralab_login.php" class="veralab-login">
                <input type="text" name="veralab_username" placeholder="VeraLab Username" required>
                <input type="password" name="veralab_password" placeholder="VeraLab Password" required>
                <button type="submit" class="btn">Connect to VeraLab</button>
            </form>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="tabs">
                <button class="tab active" onclick="switchTab('lab-status')">Lab Status</button>
                <button class="tab" onclick="switchTab('open-shifts')">Open Shifts</button>
                <button class="tab" onclick="switchTab('fault-reports')">Daily Fault Reports</button>
                <button class="tab" onclick="switchTab('lab-checks')">Hourly Lab Checks</button>
                <button class="tab" onclick="switchTab('test-stats')">Test Statistics</button>
            </div>
            
            <div id="lab-status" class="tab-content active">
                <h2>Lab Status</h2>
                <div class="controls">
                    <button class="btn btn-secondary" onclick="refreshLabStatus()">Refresh Now</button>
                    <span id="lab-status-time"></span>
                </div>
                <table id="lab-status-table">
                    <thead>
                        <tr>
                            <th>Room</th>
                            <th>Vacant</th>
                            <th>Occupied</th>
                            <th>Connected</th>
                            <th>Offline</th>
                            <th>Unavailable</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="7" class="loading">Click Refresh to load data</td></tr>
                    </tbody>
                </table>
            </div>
            
            <div id="open-shifts" class="tab-content">
                <h2>Users with Open Shifts</h2>
                <table id="open-shifts-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>IP Address</th>
                            <th>Shift Started</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="5" class="loading">Click Refresh to load data</td></tr>
                    </tbody>
                </table>
            </div>
            
            <div id="fault-reports" class="tab-content">
                <h2>Daily Fault Reports</h2>
                <div class="controls">
                    <button class="btn btn-secondary" onclick="loadFaultReports()">Refresh</button>
                </div>
                <div id="fault-reports-container" class="loading">Click Refresh to load data</div>
            </div>
            
            <div id="lab-checks" class="tab-content">
                <h2>Hourly Lab Checks</h2>
                <div class="controls">
                    <button class="btn btn-secondary" onclick="loadLabChecks()">Refresh</button>
                </div>
                <div id="lab-checks-container" class="loading">Click Refresh to load data</div>
            </div>
            
            <div id="test-stats" class="tab-content">
                <h2>Test Statistics</h2>
                <div class="controls">
                    <button class="btn btn-secondary" onclick="loadTestStats()">Refresh</button>
                </div>
                <div id="test-stats-container" class="loading">Click Refresh to load data</div>
            </div>
        </div>
    </div>
    
    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        function refreshLabStatus() {
            const timeEl = document.getElementById('lab-status-time');
            timeEl.textContent = 'Refreshing...';
            
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=refresh_lab_status'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    updateLabStatusTable(data.data);
                    timeEl.textContent = `Last updated: ${new Date().toLocaleString()}`;
                } else {
                    alert('Error: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => alert('Error: ' + err.message));
        }
        
        function updateLabStatusTable(data) {
            const tbody = document.getElementById('lab-status-table').getElementsByTagName('tbody')[0];
            tbody.innerHTML = '';
            
            if (data.lab_status && data.lab_status.length > 0) {
                data.lab_status.forEach(lab => {
                    const row = tbody.insertRow();
                    row.insertCell(0).textContent = lab.Room || '';
                    row.insertCell(1).textContent = lab.Vacant || '0';
                    row.insertCell(2).textContent = lab.Occupied || '0';
                    row.insertCell(3).textContent = lab.Connected || '0';
                    row.insertCell(4).textContent = lab.Offline || '0';
                    row.insertCell(5).textContent = lab.Unavailable || '0';
                    row.insertCell(6).textContent = lab.Total || '0';
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="7" class="loading">No data available</td></tr>';
            }
            
            // Update open shifts
            const shiftsBody = document.getElementById('open-shifts-table').getElementsByTagName('tbody')[0];
            shiftsBody.innerHTML = '';
            
            if (data.open_shifts && data.open_shifts.length > 0) {
                data.open_shifts.forEach(shift => {
                    const row = shiftsBody.insertRow();
                    row.insertCell(0).textContent = shift.Username || '';
                    row.insertCell(1).textContent = shift['First Name'] || '';
                    row.insertCell(2).textContent = shift['Last Name'] || '';
                    row.insertCell(3).textContent = shift['Sign On IP Address'] || '';
                    row.insertCell(4).textContent = shift['Shift Started'] || '';
                });
            } else {
                shiftsBody.innerHTML = '<tr><td colspan="5" class="loading">No open shifts</td></tr>';
            }
        }
        
        function loadFaultReports() {
            const container = document.getElementById('fault-reports-container');
            container.innerHTML = '<div class="loading">Loading...</div>';
            
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=get_fault_reports'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.data && data.data.length > 0) {
                    displayGoogleSheetData(container, data.data);
                } else {
                    container.innerHTML = '<div class="loading">No data available or not connected to Google Sheets</div>';
                }
            })
            .catch(err => {
                container.innerHTML = '<div class="loading">Error loading data</div>';
            });
        }
        
        function loadLabChecks() {
            const container = document.getElementById('lab-checks-container');
            container.innerHTML = '<div class="loading">Loading...</div>';
            
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=get_lab_checks'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.data && data.data.length > 0) {
                    displayGoogleSheetData(container, data.data);
                } else {
                    container.innerHTML = '<div class="loading">No data available or not connected to Google Sheets</div>';
                }
            })
            .catch(err => {
                container.innerHTML = '<div class="loading">Error loading data</div>';
            });
        }
        
        function loadTestStats() {
            const container = document.getElementById('test-stats-container');
            container.innerHTML = '<div class="loading">Loading...</div>';
            
            fetch('index.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=get_test_stats'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.data && data.data.length > 0) {
                    displayGoogleSheetData(container, data.data);
                } else {
                    container.innerHTML = '<div class="loading">No data available or not connected to Google Sheets</div>';
                }
            })
            .catch(err => {
                container.innerHTML = '<div class="loading">Error loading data</div>';
            });
        }
        
        function displayGoogleSheetData(container, data) {
            if (data.length === 0) {
                container.innerHTML = '<div class="loading">No data available</div>';
                return;
            }
            
            const headers = Object.keys(data[0]);
            let html = '<table><thead><tr>';
            headers.forEach(h => html += `<th>${h}</th>`);
            html += '</tr></thead><tbody>';
            
            data.forEach(row => {
                html += '<tr>';
                headers.forEach(h => html += `<td>${row[h] || ''}</td>`);
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            container.innerHTML = html;
        }
    </script>
</body>
</html>