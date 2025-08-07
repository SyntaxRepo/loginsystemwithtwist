<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db.php';

// Database schema additions (run first):
/*
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    ip_address VARCHAR(45),
    timestamp DATETIME,
    success BOOLEAN DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
*/

// Get user data
$stmt = $pdo->prepare("SELECT u.*, 
               (SELECT COUNT(*) FROM login_attempts WHERE user_id = u.id AND success = 1) as login_count,
               (SELECT MAX(timestamp) FROM login_attempts WHERE user_id = u.id) as last_login
            FROM users u WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get recent activity
$activityStmt = $pdo->prepare("SELECT * FROM login_attempts WHERE user_id = ? ORDER BY timestamp DESC LIMIT 5");
$activityStmt->execute([$_SESSION['user_id']]);
$activity = $activityStmt->fetchAll();

// Generate chart data (replace with actual data from DB in production)
$chartData = [
    'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May'],
    'data' => [65, 59, 80, 81, 56]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Additional custom styles */
        .dashboard-container {
            min-height: 100vh;
        }
        .sidebar {
            background-color: #343a40;
            color: white;
        }
        .card {
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        #themeModal .form-check-input {
            transform: scale(1.5);
        }
        .activity-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body class="dashboard-container">
    <!-- Theme Modal -->
    <div class="modal fade" id="themeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Theme Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="darkModeSwitch">
                        <label class="form-check-label" for="darkModeSwitch">Dark Mode</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-none d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mb-1 text-muted">
                        <span><i class="fas fa-tachometer-alt me-2"></i>Dashboard</span>
                    </h6>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#overview" data-bs-toggle="tab">Overview</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#profile" data-bs-toggle="tab">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#password" data-bs-toggle="tab">Password</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#activity" data-bs-toggle="tab">Activity</a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-user-alt me-2"></i>
                        Welcome, <?php echo htmlspecialchars($user['username']); ?>
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button class="btn btn-sm btn-outline-secondary" onclick="logout()">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </button>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#themeModal">
                                <i class="fas fa-adjust me-1"></i> Theme
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Overview -->
                    <div class="tab-pane fade show active" id="overview">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-chart-line me-2"></i>
                                Dashboard Overview
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">Account Age</h5>
                                                <div class="fs-2"><?php echo date_diff(date_create($user['created_at']), new DateTime())->format('%y years %m months'); ?></div>
                                                <small class="text-muted">Since registration</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">Login Count</h5>
                                                <div class="fs-2"><?php echo $user['login_count']; ?></div>
                                                <small class="text-muted">Successful logins</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <div class="card-body text-center">
                                                <h5 class="card-title">Last Login</h5>
                                                <div class="fs-2"><?php echo date('F j, Y g:i a', strtotime($user['last_login'])); ?></div>
                                                <small class="text-muted">From <?php echo $_SERVER['REMOTE_ADDR']; ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Analytics Chart -->
                                <div class="card mt-4">
                                    <div class="card-header">
                                        <i class="fas fa-chart-line me-2"></i>
                                        Login Activity
                                    </div>
                                    <div class="card-body">
                                        <canvas id="loginChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profile -->
                    <div class="tab-pane fade" id="profile">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-user me-2"></i>
                                Profile Settings
                            </div>
                            <div class="card-body">
                                <form id="profileForm">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" 
                                               disabled>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                                               disabled>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Bio</label>
                                        <textarea class="form-control" rows="3" 
                                               disabled><?php echo $user['bio'] ?? 'No bio available'; ?></textarea>
                                    </div>
                                    <button type="button" 
                                            class="btn btn-primary" 
                                            onclick="enableProfileEdit()">
                                        <i class="fas fa-edit me-2"></i> Edit Profile
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="tab-pane fade" id="password">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-lock me-2"></i>
                                Password Management
                            </div>
                            <div class="card-body">
                                <form id="passwordForm">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" class="form-control" id="currentPassword" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="newPassword" required>
                                            <span class="input-group-text">
                                                <i class="fas fa-eye" id="toggleNewPassword"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirmPassword" required>
                                            <span class="input-group-text">
                                                <i class="fas fa-eye" id="toggleConfirmPassword"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Password</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Activity -->
                    <div class="tab-pane fade" id="activity">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-clock me-2"></i>
                                Recent Activity
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>IP Address</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($activity as $log): ?>
                                            <tr>
                                                <td><?php echo date('F j, Y g:i a', strtotime($log['timestamp'])); ?></td>
                                                <td><?php echo $log['ip_address']; ?></td>
                                                <td class="<?php echo $log['success'] ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo $log['success'] ? 'Success' : 'Failed'; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Theme Toggle
        document.getElementById('darkModeSwitch').addEventListener('change', function() {
            document.body.classList.toggle('dark-theme');
            localStorage.setItem('theme', this.checked ? 'dark' : 'light');
        });

        // Apply saved theme
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-theme');
            document.getElementById('darkModeSwitch').checked = true;
        }

        // Chart.js Initialization
        const ctx = document.getElementById('loginChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartData['labels']); ?>,
                datasets: [{
                    label: 'Login Attempts',
                    data: <?php echo json_encode($chartData['data']); ?>,
                    borderColor: '#0d6efd',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });

        // Password Toggles
        const toggleNewPassword = document.getElementById('toggleNewPassword');
        const newPassword = document.getElementById('newPassword');
        toggleNewPassword.addEventListener('click', function() {
            newPassword.type = newPassword.type === 'password' ? 'text' : 'password';
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPassword = document.getElementById('confirmPassword');
        toggleConfirmPassword.addEventListener('click', function() {
            confirmPassword.type = confirmPassword.type === 'password' ? 'text' : 'password';
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // Logout Function
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('logout.php', { method: 'POST' })
                    .then(() => {
                        window.location.href = 'login.php';
                    });
            }
        }

        // Profile Edit
        function enableProfileEdit() {
            document.querySelectorAll('#profileForm input, #profileForm textarea').forEach(input => {
                input.disabled = false;
            });
            document.querySelector('.btn-primary').innerHTML = 
                '<i class="fas fa-save me-2"></i> Save Changes';
            document.querySelector('.btn-primary').onclick = saveProfile;
        }

        function saveProfile() {
            // Implement save functionality here
            alert('Profile changes saved successfully!');
            location.reload();
        }
    </script>
</body>
</html>