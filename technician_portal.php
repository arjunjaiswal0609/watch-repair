<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'technician') {
    header("Location: index.html");
    exit();
}

$userID = $_SESSION['user_id'];

$sql_tech_id = "SELECT technician_id FROM Technicians WHERE user_id = ?";
$params_tech_id = [$userID];
$stmt_tech_id = sqlsrv_query($conn, $sql_tech_id, $params_tech_id);
$technician = sqlsrv_fetch_array($stmt_tech_id, SQLSRV_FETCH_ASSOC);
$technicianId = $technician['technician_id'];
sqlsrv_free_stmt($stmt_tech_id);

$jobs = [];
$sql_jobs = "
    SELECT 
        rj.job_id,
        rj.watch_brand,
        rj.watch_model,
        rj.issue_description,
        rj.status,
        rj.estimated_cost,
        rj.final_cost,
        rj.created_at,
        c.first_name,
        c.last_name,
        c.phone_number
    FROM Repair_Jobs rj
    INNER JOIN Customers c ON rj.customer_id = c.customer_id
    WHERE rj.technician_id = ?
    ORDER BY rj.created_at DESC
";
$params_jobs = [$technicianId];
$stmt_jobs = sqlsrv_query($conn, $sql_jobs, $params_jobs);

if ($stmt_jobs === false) {
    die(print_r(sqlsrv_errors(), true));
}

while ($row = sqlsrv_fetch_array($stmt_jobs, SQLSRV_FETCH_ASSOC)) {
    $jobs[] = $row;
}
sqlsrv_free_stmt($stmt_jobs);

$activeJobs = 0;
$completedJobs = 0;
$totalRevenue = 0;

foreach ($jobs as $job) {
    if ($job['status'] === 'Completed') {
        $completedJobs++;
        $totalRevenue += $job['final_cost'];
    } else {
        $activeJobs++;
    }
}
$technicianName = "Technician User"; 
$sql_tech_name = "SELECT first_name FROM Technicians WHERE user_id = ?";
$stmt_tech_name = sqlsrv_query($conn, $sql_tech_name, [$userID]);
if ($stmt_tech_name) {
    $tech_row = sqlsrv_fetch_array($stmt_tech_name, SQLSRV_FETCH_ASSOC);
    if ($tech_row) {
        $technicianName = htmlspecialchars($tech_row['first_name']);
    }
    sqlsrv_free_stmt($stmt_tech_name);
}

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Received': return 'badge bg-secondary';
        case 'In Progress': return 'badge bg-primary';
        case 'Ready': return 'badge bg-info text-dark';
        case 'Completed': return 'badge bg-success';
        default: return 'badge bg-light text-dark';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Panel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; display: flex; flex-direction: column; min-height: 100vh; }
        .dashboard-header { background-color: #0d1b2a; color: white; }
        .job-card { border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: transform 0.2s ease-in-out; }
        .job-card:hover { transform: translateY(-5px); }
        .summary-card { background-color: #ffffff; border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .tabs .btn { border-radius: 50rem; }
        .tabs .btn.active { background-color: #0d1b2a; color: white; }
        .form-update { display: none; }
    </style>
</head>
<body>
    <header class="dashboard-header py-3 mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0"><i class="fas fa-tools me-2"></i> Technician Panel</h1>
            <div class="d-flex align-items-center">
                <span class="me-3">Welcome, <?php echo $technicianName; ?></span>
                <a href="logout.php" class="btn btn-outline-light rounded-pill">Logout</a>
            </div>
        </div>
    </header>

    <main class="container flex-grow-1">
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="p-4 summary-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="h5 mb-0 text-muted">Active Jobs</h4>
                        <i class="fas fa-clock fa-2x text-primary"></i>
                    </div>
                    <h3 class="display-4 fw-bold mt-2"><?php echo $activeJobs; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 summary-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="h5 mb-0 text-muted">Completed</h4>
                        <i class="fas fa-check-circle fa-2x text-success"></i>
                    </div>
                    <h3 class="display-4 fw-bold mt-2"><?php echo $completedJobs; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 summary-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="h5 mb-0 text-muted">Total Revenue</h4>
                        <i class="fas fa-dollar-sign fa-2x text-warning"></i>
                    </div>
                    <h3 class="display-4 fw-bold mt-2">$<?php echo number_format($totalRevenue, 2); ?></h3>
                </div>
            </div>
        </div>

        <div class="d-flex mb-4 tabs">
            <button class="btn btn-outline-dark me-2 active" id="activeJobsTab">Active Jobs (<?php echo $activeJobs; ?>)</button>
            <button class="btn btn-outline-dark" id="completedJobsTab">Completed (<?php echo $completedJobs; ?>)</button>
        </div>

        <div id="jobList" class="row row-cols-1 g-4">
            <?php foreach ($jobs as $job): ?>
                <?php
                    $isCompleted = ($job['status'] === 'Completed');
                    $displayStyle = ($isCompleted) ? 'style="display: none;" class="job-card completed-job"' : 'class="job-card active-job"';
                ?>
                <div class="col" <?php echo $displayStyle; ?>>
                    <div class="card p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0">
                                #<?php echo htmlspecialchars($job['job_id']); ?> - <?php echo htmlspecialchars($job['watch_brand'] . ' ' . $job['watch_model']); ?>
                            </h5>
                            <span class="<?php echo getStatusBadgeClass($job['status']); ?> status-badge">
                                <?php echo htmlspecialchars($job['status']); ?>
                            </span>
                        </div>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($job['issue_description']); ?></p>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Customer:</strong> <?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?></p>
                                <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($job['phone_number']); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1"><strong>Submitted:</strong> <?php echo date('d/m/Y', $job['created_at']->getTimestamp()); ?></p>
                                <?php if ($job['estimated_cost']): ?>
                                    <p class="mb-1"><strong>Estimated Cost:</strong> $<?php echo htmlspecialchars($job['estimated_cost']); ?></p>
                                <?php endif; ?>
                                <?php if ($job['final_cost']): ?>
                                    <p class="mb-1"><strong>Final Cost:</strong> $<?php echo htmlspecialchars($job['final_cost']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button class="btn btn-primary btn-sm rounded-pill px-3 update-btn" data-job-id="<?php echo $job['job_id']; ?>">
                                <i class="fas fa-edit me-1"></i> Update
                            </button>
                        </div>
                        
                        <div class="form-update mt-4" data-job-id="<?php echo $job['job_id']; ?>">
                            <form class="updateForm">
                                <input type="hidden" name="job_id" value="<?php echo $job['job_id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Status</label>
                                    <select class="form-select status-select" name="status">
                                        <option value="Received" <?php echo ($job['status'] === 'Received') ? 'selected' : ''; ?>>Received</option>
                                        <option value="In Progress" <?php echo ($job['status'] === 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="Ready" <?php echo ($job['status'] === 'Ready') ? 'selected' : ''; ?>>Ready</option>
                                        <option value="Completed" <?php echo ($job['status'] === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Final Cost ($)</label>
                                    <input type="number" class="form-control final-cost" name="final_cost" value="<?php echo htmlspecialchars($job['final_cost']); ?>" step="0.01">
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-success rounded-pill me-2">Save</button>
                                    <button type="button" class="btn btn-secondary rounded-pill cancel-btn">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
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
        const API_URL = "./";
        
        const showMessage = (msg, isError = false, timeout = 3000) => {
            let modal = document.getElementById('messageModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'messageModal';
                modal.className = 'custom-modal';
                modal.innerHTML = `
                    <div class="custom-modal-content">
                        <span id="modalIcon"></span>
                        <h4 id="modalTitle"></h4>
                        <p id="messageText"></p>
                        <button class="btn btn-primary" id="closeModal">OK</button>
                    </div>
                `;
                document.body.appendChild(modal);
            }

            const messageText = document.getElementById('messageText');
            const modalTitle = document.getElementById('modalTitle');
            const icon = document.getElementById('modalIcon');
            const closeBtn = document.getElementById('closeModal');

            messageText.textContent = msg;
            modalTitle.textContent = isError ? "Error" : "Success";
            icon.className = isError ? "fas fa-times-circle text-danger fa-3x mb-3" : "fas fa-check-circle text-success fa-3x mb-3";

            modal.style.display = 'flex';

            const hideModal = () => {
                modal.style.display = "none";
            };

            closeBtn.onclick = hideModal;
            modal.onclick = (e) => {
                if (e.target === modal) {
                    hideModal();
                }
            };
            setTimeout(hideModal, timeout);
        };

        document.addEventListener('DOMContentLoaded', function() {
            const activeJobsTab = document.getElementById('activeJobsTab');
            const completedJobsTab = document.getElementById('completedJobsTab');
            const jobList = document.getElementById('jobList');

            const showJobs = (status) => {
                const activeJobs = document.querySelectorAll('.active-job');
                const completedJobs = document.querySelectorAll('.completed-job');

                activeJobs.forEach(job => job.style.display = 'none');
                completedJobs.forEach(job => job.style.display = 'none');

                if (status === 'active') {
                    activeJobs.forEach(job => job.style.display = 'block');
                    activeJobsTab.classList.add('active');
                    completedJobsTab.classList.remove('active');
                } else {
                    completedJobs.forEach(job => job.style.display = 'block');
                    completedJobsTab.classList.add('active');
                    activeJobsTab.classList.remove('active');
                }
            };

            activeJobsTab.addEventListener('click', () => showJobs('active'));
            completedJobsTab.addEventListener('click', () => showJobs('completed'));
            showJobs('active');

            jobList.addEventListener('click', function(e) {
                if (e.target.classList.contains('update-btn')) {
                    const jobId = e.target.getAttribute('data-job-id');
                    const formSection = document.querySelector(`.form-update[data-job-id='${jobId}']`);
                    formSection.style.display = 'block';
                    e.target.style.display = 'none';
                }

                if (e.target.classList.contains('cancel-btn')) {
                    const formSection = e.target.closest('.form-update');
                    const jobId = formSection.getAttribute('data-job-id');
                    const updateBtn = document.querySelector(`.update-btn[data-job-id='${jobId}']`);
                    formSection.style.display = 'none';
                    updateBtn.style.display = 'block';
                }
            });

            jobList.addEventListener('submit', async function(e) {
                e.preventDefault();
                if (e.target.classList.contains('updateForm')) {
                    const form = e.target;
                    const formData = new FormData(form);

                    try {
                        const response = await fetch(`${API_URL}update1_job.php`, {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();
                        showMessage(data.message, !data.success);
                        if (data.success) {
                            window.location.reload();
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        showMessage('An error occurred while updating the job.', true);
                    }
                }
            });
        });
    </script>
</body>
</html>
