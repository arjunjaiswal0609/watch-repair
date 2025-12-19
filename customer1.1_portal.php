<?php
session_start();
include 'db_connect.php';

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: index2.html");
    exit();
}

$userID = $_SESSION['user_id'];

// Fetch all jobs for the customer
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
WHERE r.customer_id = (SELECT customer_id FROM Customers WHERE user_id = ?)";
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

// Split jobs into active and completed
$activeJobs = [];
$completedJobs = [];

foreach ($jobs as $job) {
    if ($job['status'] !== 'Completed' && $job['status'] !== 'Collected') {
        $activeJobs[] = $job;
    } else {
        $completedJobs[] = $job;
    }
}

// Map status to badge classes
function getStatusBadgeClass($status)
{
    return match ($status) {
        'Received' => 'bg-warning text-dark',
        'In Progress' => 'bg-info text-dark',
        'Ready for Pickup' => 'bg-success',
        'Collected' => 'bg-primary',
        default => 'bg-light text-dark',
    };
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f6f8;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .dashboard-header {
            background: linear-gradient(90deg, #1e3c72, #2a5298);
            color: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .dashboard-header h1 {
            color: #fff;
            font-weight: 600;
        }

        .dashboard-header .btn-outline-light:hover {
            background-color: #fff;
            color: #2a5298;
        }

        .card {
            border-radius: 1rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .status-badge {
            font-size: 0.85em;
            padding: 0.45em 0.85em;
            border-radius: 50rem;
            font-weight: 500;
        }

        .form-section {
            display: none;
        }

        #repairForm .form-control {
            border-radius: 50px;
            transition: 0.3s;
        }

        #repairForm .form-control:focus {
            box-shadow: 0 0 5px rgba(42, 82, 152, 0.5);
            border-color: #2a5298;
        }

        .btn-dark {
            background-color: #1e3c72;
            border-color: #1e3c72;
            transition: 0.3s;
        }

        .btn-dark:hover {
            background-color: #2a5298;
            border-color: #2a5298;
        }

        .custom-modal {
            display: none;
            position: fixed;
            z-index: 1050;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
        }

        .custom-modal-content {
            background: #fff;
            padding: 2rem;
            border-radius: 0.75rem;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>

<body>
    <header class="dashboard-header py-3 mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Customer Portal</h1>
            <a href="logout.php" class="btn btn-outline-light rounded-pill">Logout</a>
        </div>
    </header>

    <main class="container flex-grow-1">
        <div id="dashboardSection">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">My Watch Repairs</h2>
                <button id="newRepairBtn" class="btn btn-dark rounded-pill"><i class="fas fa-plus-circle me-2"></i> New
                    Repair Request</button>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" id="repairTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="active-tab" data-bs-toggle="tab" data-bs-target="#activeRepairs"
                        type="button" role="tab" aria-controls="activeRepairs" aria-selected="true">
                        Active Repairs (<?php echo count($activeJobs); ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completedRepairs"
                        type="button" role="tab" aria-controls="completedRepairs" aria-selected="false">
                        Completed Repairs (<?php echo count($completedJobs); ?>)
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="repairTabsContent">

                <!-- Active -->
                <div class="tab-pane fade show active" id="activeRepairs" role="tabpanel" aria-labelledby="active-tab">
                    <?php if (empty($activeJobs)): ?>
                        <div class="alert alert-info text-center">No active repairs at the moment.</div>
                    <?php else: ?>
                        <div class="row row-cols-1 g-4">
                            <?php foreach ($activeJobs as $job): ?>
                                <div class="col">
                                    <div class="card p-4 job-card shadow-sm">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0">
                                                <?php echo htmlspecialchars($job['watch_brand'] . ' ' . $job['watch_model']); ?>
                                            </h5>
                                            <span class="badge status-badge <?php echo getStatusBadgeClass($job['status']); ?>">
                                                <?php echo htmlspecialchars($job['status']); ?>
                                            </span>
                                        </div>
                                        <p class="text-muted mb-2"><strong>Issue:</strong>
                                            <?php echo htmlspecialchars($job['issue_description']); ?></p>

                                        <div class="d-flex justify-content-between small text-muted">
                                            <span><strong>Submitted:</strong>
                                                <?php echo isset($job['created_at']) ? $job['created_at']->format('F d, Y') : 'N/A'; ?></span>
                                        </div>

                                        <div class="mt-2">
                                            <strong>Technician:</strong>
                                            <?php echo htmlspecialchars($job['technician_name'] ?? 'N/A'); ?>
                                        </div>

                                        <div class="d-flex justify-content-between mt-2">
                                            <?php if (!empty($job['estimated_cost'])): ?>
                                                <span><strong>Estimated Cost:</strong>
                                                    $<?php echo htmlspecialchars($job['estimated_cost']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($job['final_cost'])): ?>
                                                <span><strong>Final Cost:</strong>
                                                    $<?php echo htmlspecialchars($job['final_cost']); ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($job['repair_update'])): ?>
                                            <div class="mt-2">
                                                <strong>Update:</strong> <?php echo htmlspecialchars($job['repair_update']); ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Completed -->
                <div class="tab-pane fade" id="completedRepairs" role="tabpanel" aria-labelledby="completed-tab">
                    <?php if (empty($completedJobs)): ?>
                        <div class="alert alert-secondary text-center">No completed repairs yet.</div>
                    <?php else: ?>
                        <div class="row row-cols-1 g-4">
                            <?php foreach ($completedJobs as $job): ?>
                                <div class="col">
                                    <div class="card p-4 job-card shadow-sm border-success">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0">
                                                <?php echo htmlspecialchars($job['watch_brand'] . ' ' . $job['watch_model']); ?>
                                            </h5>
                                            <span class="badge bg-secondary status-badge">Completed</span>
                                        </div>
                                        <p class="text-muted mb-2"><strong>Issue:</strong>
                                            <?php echo htmlspecialchars($job['issue_description']); ?></p>
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span><strong>Submitted:</strong>
                                                <?php
                                                if (isset($job['created_at'])) {
                                                    if ($job['created_at'] instanceof DateTime) {
                                                        echo $job['created_at']->format('F d, Y');
                                                    } else {
                                                        echo date('F d, Y', strtotime($job['created_at']));
                                                    }
                                                } else {
                                                    echo 'N/A';
                                                }
                                                ?>
                                            </span>
                                            <span><strong>Technician:</strong>
                                                <?php echo htmlspecialchars($job['technician_name'] ?? 'N/A'); ?></span>
                                        </div>
                                        <?php if (!empty($job['final_cost'])): ?>
                                            <p class="mt-3"><strong>Final Cost:</strong>
                                                $<?php echo htmlspecialchars($job['final_cost']); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($job['repair_update'])): ?>
                                            <div class="mt-3">
                                                <strong>Update:</strong>
                                                <p class="text-muted mb-0"><?php echo htmlspecialchars($job['repair_update']); ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Repair Form -->
        <div id="formSection" class="form-section">
            <div class="mb-4">
                <button id="backToDashboardBtn" class="btn btn-secondary rounded-pill"><i
                        class="fas fa-arrow-left me-2"></i> Back to Portal</button>
            </div>
            <div class="card p-4">
                <h4 class="card-title fw-bold">Submit a Repair Request</h4>
                <p class="text-muted">Fill out the form below to submit your watch for repair.</p>
                <form id="repairForm" class="mt-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="brand" class="form-label fw-bold">Watch Brand</label>
                            <input type="text" class="form-control rounded-pill" id="brand" name="brand"
                                placeholder="e.g., Rolex, Omega, Seiko" required>
                        </div>
                        <div class="col-md-6">
                            <label for="model" class="form-label fw-bold">Watch Model</label>
                            <input type="text" class="form-control rounded-pill" id="model" name="model"
                                placeholder="e.g., Submariner, Speedmaster" required>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="issue" class="form-label fw-bold">Issue Description</label>
                        <textarea class="form-control rounded-3" id="issue" name="issue" rows="3"
                            placeholder="Describe the issue..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label fw-bold">Phone Number</label>
                        <input type="tel" class="form-control rounded-pill" id="phone" name="phone"
                            placeholder="+1 (555) 123-4567" required>
                    </div>
                    <div class="mb-4">
                        <p class="form-label fw-bold">Preferred Contact Method</p>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactEmail"
                                value="Email" checked>
                            <label class="form-check-label" for="contactEmail">Email</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactPhone"
                                value="Phone">
                            <label class="form-check-label" for="contactPhone">Phone</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactText"
                                value="Text Message">
                            <label class="form-check-label" for="contactText">Text Message</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 rounded-pill">Submit Repair Request</button>
                </form>
            </div>
        </div>
    </main>

    <div id="messageModal" class="custom-modal">
        <div class="custom-modal-content">
            <span id="modalIcon"></span>
            <h4 id="modalTitle"></h4>
            <p id="messageText"></p>
            <button class="btn btn-primary" id="closeModal">OK</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const dashboardSection = document.getElementById('dashboardSection');
        const formSection = document.getElementById('formSection');
        const newRepairBtn = document.getElementById('newRepairBtn');
        const backToDashboardBtn = document.getElementById('backToDashboardBtn');
        const repairForm = document.getElementById('repairForm');

        // This is a more robust way to handle the form and dashboard sections.
        newRepairBtn.addEventListener('click', () => {
            dashboardSection.style.display = 'none';
            formSection.style.display = 'block';
        });

        backToDashboardBtn.addEventListener('click', () => {
            formSection.style.display = 'none';
            dashboardSection.style.display = 'block';
        });

        repairForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('./submit_request.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    const modal = document.getElementById('messageModal');
                    document.getElementById('messageText').textContent = data.message;
                    document.getElementById('modalTitle').textContent = data.success ? 'Success' : 'Error';
                    document.getElementById('modalIcon').className = data.success ? 'fas fa-check-circle text-success fa-3x mb-3' : 'fas fa-times-circle text-danger fa-3x mb-3';
                    modal.style.display = 'flex';
                    // Replaced the inline function with a proper one
                    const closeModalFunction = () => {
                        modal.style.display = 'none';
                        if (data.success) location.reload();
                    };
                    document.getElementById('closeModal').onclick = closeModalFunction;
                })
                .catch(err => alert('Error submitting request'));
        });
    </script>
</body>

</html>