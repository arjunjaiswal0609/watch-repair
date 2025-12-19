<?php
session_start();
include 'db_connect.php';

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: index2.html");
    exit();
}

$userID = $_SESSION['user_id'];

// get customer name for header
$customerName = 'Customer';
$sqlUser = "SELECT first_name, last_name FROM Customers WHERE user_id = ?";
$paramsUser = array($userID);
$stmtUser = sqlsrv_query($conn, $sqlUser, $paramsUser);
if ($stmtUser !== false) {
    $rowUser = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);
    if ($rowUser) {
        $customerName = trim(($rowUser['first_name'] ?? '') . ' ' . ($rowUser['last_name'] ?? ''));
    }
    sqlsrv_free_stmt($stmtUser);
}

// Get the customer's repair jobs
$sql = "
SELECT 
    r.job_id, 
    r.watch_brand, 
    r.watch_model, 
    r.issue_description, 
    r.status, 
    r.created_at, 
    r.estimated_cost,
    r.final_cost,
    r.repair_update,
    t.first_name + ' ' + t.last_name AS technician_name
FROM Repair_Jobs r
LEFT JOIN Technicians t ON r.technician_id = t.technician_id
WHERE r.customer_id = (SELECT customer_id FROM Customers WHERE user_id = ?)
ORDER BY r.created_at DESC
";
$params = array($userID);
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$jobs = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $jobs[] = $row;
}
sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);

// Helper: badge class
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Received':
            return 'badge-gradient bg-secondary';
        case 'In Progress':
            return 'badge-gradient bg-info text-dark';
        case 'Ready':
            return 'badge-gradient bg-success';
        case 'Collected':
            return 'badge-gradient bg-dark';
        default:
            return 'badge-gradient bg-light text-dark';
    }
}

// Helper: format date safely
function formatDate($dt) {
    if ($dt instanceof DateTime) return $dt->format('F d, Y');
    if (is_string($dt) && !empty($dt)) return date('F d, Y', strtotime($dt));
    return '-';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Customer Portal - Watch Repairs</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
    /* Background */
    body {
        background: linear-gradient(135deg, #667eea, #764ba2);
        font-family: 'Inter', sans-serif;
        color: #fff;
        min-height: 100vh;
    }

    /* Navbar */
    .navbar {
        background: linear-gradient(90deg, #232526, #414345);
        backdrop-filter: blur(10px);
    }

    .navbar-brand {
        font-weight: 700;
        letter-spacing: 1px;
    }

    /* Glassmorphism Cards */
    .card, .form-card {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.25);
        backdrop-filter: blur(15px);
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.15);
        color: #fff;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .card:hover, .form-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 36px rgba(0,0,0,0.25);
    }

    /* Job Cards */
    .job-card h5 { font-weight: 700; }
    .job-id { font-size: 0.85rem; color: #ccc; position: absolute; right: 1rem; top: 1rem; }

    /* Badges */
    .badge-gradient {
        border-radius: 50px;
        padding: 0.45rem 0.9rem;
        font-size: 0.8rem;
        background: linear-gradient(135deg, #43cea2, #185a9d) !important;
        color: #fff !important;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }

    /* Form styling */
    .form-control, .form-select {
        background: rgba(255,255,255,0.15);
        border: 1px solid rgba(255,255,255,0.3);
        color: #fff;
        border-radius: 12px;
        padding: 0.75rem;
    }
    .form-control:focus, .form-select:focus {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108,99,255,0.4);
        outline: none;
    }

    label { font-weight: 600; }

    /* Buttons */
    .btn-rounded { border-radius: 999px; }
    .btn-dark {
        background: linear-gradient(135deg, #667eea, #764ba2);
        border: none;
    }
    .btn-dark:hover {
        background: linear-gradient(135deg, #5a67d8, #6b46c1);
    }

    /* Tabs */
    .nav-pills .nav-link {
        border-radius: 999px;
        padding: .6rem 1.2rem;
        color: #fff;
        background: rgba(255,255,255,0.15);
        margin-right: 0.5rem;
        transition: all 0.3s ease;
    }
    .nav-pills .nav-link.active {
        background: linear-gradient(135deg, #43cea2, #185a9d);
        font-weight: 600;
    }

    /* Empty state */
    .empty-state { min-height: 140px; display:flex; align-items:center; justify-content:center; }

    /* Modal */
    .custom-modal-content {
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.25);
        backdrop-filter: blur(12px);
        color: #fff;
    }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="#">⌚ Customer Portal</a>
    <div class="d-flex align-items-center">
      <div class="me-3 small">Welcome, <?= htmlspecialchars($customerName ?: 'Customer User') ?></div>
      <a href="logout.php" class="btn btn-outline-light btn-sm btn-rounded">Logout</a>
    </div>
  </div>
</nav>


<main class="container my-5">

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="fw-bold">My Watch Repairs</h2>
            <div class="small">Track your repairs & submit new requests</div>
        </div>
        <div>
            <button id="newRepairBtn" class="btn btn-dark btn-rounded px-4">
                <i class="fas fa-plus me-2"></i> New Repair Request
            </button>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-pills mb-4" id="jobsTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="active-tab" data-bs-toggle="pill" data-bs-target="#activeJobs" type="button">Active Repairs</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="completed-tab" data-bs-toggle="pill" data-bs-target="#completedJobs" type="button">Completed</button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Active Jobs -->
        <div class="tab-pane fade show active" id="activeJobs" role="tabpanel">
            <?php
            $hasActive = false;
            foreach ($jobs as $job) {
                if (strtolower($job['status']) === 'collected') continue;
                $hasActive = true;
                $createdAt = formatDate($job['created_at']);
                $tech = !empty($job['technician_name']) ? $job['technician_name'] : 'Unassigned';
                $badgeClass = getStatusBadgeClass($job['status']);
                ?>
                <div class="card job-card mb-3 p-3 position-relative">
                    <div class="job-id">#<?= htmlspecialchars($job['job_id']) ?></div>
                    <h5><?= htmlspecialchars($job['watch_brand']) ?> <?= htmlspecialchars($job['watch_model']) ?></h5>
                    <p class="small mb-1"><?= htmlspecialchars($job['issue_description']) ?></p>
                    <span class="<?= $badgeClass ?>"><?= htmlspecialchars($job['status']) ?></span>
                    <div class="small mt-2"><strong>Submitted:</strong> <?= $createdAt ?> | <strong>Technician:</strong> <?= htmlspecialchars($tech) ?></div>
                    <?php if (!empty($job['repair_update'])): ?>
                        <div class="mt-2"><i class="fas fa-info-circle me-1"></i> <?= htmlspecialchars($job['repair_update']) ?></div>
                    <?php endif; ?>
                    <div class="mt-2"><strong>Est. Cost:</strong> $<?= isset($job['estimated_cost']) ? number_format($job['estimated_cost'], 2) : '-' ?></div>
                </div>
            <?php } ?>
            <?php if (!$hasActive): ?>
                <div class="card mb-3 empty-state">
                    <div class="p-4 w-100 text-center">
                        <div class="mb-2"><i class="fas fa-box-open fa-2x"></i></div>
                        <div class="fw-semibold">No active repair requests</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Completed Jobs -->
        <div class="tab-pane fade" id="completedJobs" role="tabpanel">
            <?php
            $hasCompleted = false;
            foreach ($jobs as $job) {
                if (strtolower($job['status']) !== 'collected') continue;
                $hasCompleted = true;
                $createdAt = formatDate($job['created_at']);
                $tech = !empty($job['technician_name']) ? $job['technician_name'] : 'Unassigned';
                ?>
                <div class="card job-card mb-3 p-3 position-relative">
                    <div class="job-id">#<?= htmlspecialchars($job['job_id']) ?></div>
                    <h5><?= htmlspecialchars($job['watch_brand']) ?> <?= htmlspecialchars($job['watch_model']) ?></h5>
                    <p class="small mb-1"><?= htmlspecialchars($job['issue_description']) ?></p>
                    <span class="badge-gradient"><?= htmlspecialchars($job['status']) ?></span>
                    <div class="small mt-2"><strong>Submitted:</strong> <?= $createdAt ?> | <strong>Technician:</strong> <?= htmlspecialchars($tech) ?></div>
                    <?php if (!empty($job['repair_update'])): ?>
                        <div class="mt-2"><i class="fas fa-info-circle me-1"></i> <?= htmlspecialchars($job['repair_update']) ?></div>
                    <?php endif; ?>
                    <div class="mt-2"><strong>Final Cost:</strong> $<?= isset($job['final_cost']) ? number_format($job['final_cost'], 2) : '-' ?></div>
                </div>
            <?php } ?>
            <?php if (!$hasCompleted): ?>
                <div class="card mb-3 empty-state">
                    <div class="p-4 w-100 text-center">
                        <div class="mb-2"><i class="fas fa-check-circle fa-2x"></i></div>
                        <div class="fw-semibold">No completed repairs yet</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- New Request Form -->
    <div id="formSection" class="mt-5" style="display:none;">
        <div class="form-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold">Submit a Repair Request</h5>
                <button id="backToDashboardBtn" class="btn btn-outline-light btn-sm btn-rounded"><i class="fas fa-arrow-left me-1"></i> Back</button>
            </div>
            <form id="repairForm" class="mt-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="brand" class="form-label">Watch Brand</label>
                        <input type="text" class="form-control" id="brand" name="brand" required>
                    </div>
                    <div class="col-md-6">
                        <label for="model" class="form-label">Watch Model</label>
                        <input type="text" class="form-control" id="model" name="model" required>
                    </div>
                </div>
                <div class="mt-3">
                    <label for="issue" class="form-label">Issue Description</label>
                    <textarea class="form-control" id="issue" name="issue" rows="4" required></textarea>
                </div>
                <div class="row g-3 mt-3">
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Preferred Contact Method</label>
                        <select name="contactMethod" id="contactMethod" class="form-select">
                            <option>Email</option>
                            <option>Phone</option>
                            <option>Text Message</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 d-flex justify-content-end gap-2">
                    <button type="button" id="cancelSubmit" class="btn btn-outline-light btn-rounded">Cancel</button>
                    <button type="submit" class="btn btn-dark btn-rounded px-4">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal -->
    <div id="messageModal" class="custom-modal" style="display:none; position:fixed; inset:0; z-index:1050; background: rgba(0,0,0,0.45); align-items:center; justify-content:center;">
        <div class="custom-modal-content p-4 rounded-4 text-center" style="max-width:420px; width:90%;">
            <div id="modalIcon" class="mb-2"></div>
            <h4 id="modalTitle"></h4>
            <p id="messageText"></p>
            <button class="btn btn-dark mt-2" id="closeModal">OK</button>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const API_URL = "./";
const showMessage = (msg, isError = false, timeout = 3500) => {
    const modal = document.getElementById('messageModal');
    const icon = document.getElementById('modalIcon');
    const title = document.getElementById('modalTitle');
    const text = document.getElementById('messageText');
    const closeBtn = document.getElementById('closeModal');

    icon.innerHTML = isError ? '<i class="fas fa-times-circle fa-3x text-danger"></i>' : '<i class="fas fa-check-circle fa-3x text-success"></i>';
    title.textContent = isError ? 'Error' : 'Success';
    text.textContent = msg;

    modal.style.display = 'flex';
    const hide = () => modal.style.display = 'none';
    closeBtn.onclick = hide;
    modal.onclick = (e) => { if (e.target === modal) hide(); };
    setTimeout(hide, timeout);
};

document.addEventListener('DOMContentLoaded', function() {
    const formSection = document.getElementById('formSection');
    const newRepairBtn = document.getElementById('newRepairBtn');
    const backToDashboardBtn = document.getElementById('backToDashboardBtn');
    const cancelSubmit = document.getElementById('cancelSubmit');
    const repairForm = document.getElementById('repairForm');

    newRepairBtn.addEventListener('click', function() {
        formSection.style.display = 'block';
        window.scrollTo({top: formSection.offsetTop - 20, behavior: 'smooth'});
    });
    backToDashboardBtn.addEventListener('click', function() {
        formSection.style.display = 'none';
        window.scrollTo({top: 0, behavior: 'smooth'});
    });
    cancelSubmit.addEventListener('click', function() {
        formSection.style.display = 'none';
    });

    repairForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch(`${API_URL}submit_request.php`, {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            showMessage(data.message || 'Request submitted', !data.success);
            if (data.success) {
                // refresh after short delay so the new job shows up
                setTimeout(() => window.location.reload(), 900);
            }
        })
        .catch(err => {
            console.error(err);
            showMessage('An error occurred while submitting the request.', true);
        });
    });
});
</script>
</body>
</html>
