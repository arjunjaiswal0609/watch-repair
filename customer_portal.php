<?php
session_start();
include 'db_connect.php';

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: index2.html");
    exit();
}

$userID = $_SESSION['user_id'];

// Get the customer's repair jobs from the database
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

// Map status to a badge color for better UI
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Received':
            return 'bg-secondary';
        case 'In Progress':
            return 'bg-warning text-dark';
        case 'Ready for Pickup':
            return 'bg-success';
        case 'Collected':
            return 'bg-primary';
        default:
            return 'bg-light text-dark';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
/* New professional, eye-catching CSS */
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
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}
.dashboard-header h1 {
    color: #ffffff;
    font-weight: 600;
}
.dashboard-header .btn-outline-light {
    color: #ffffff;
    border-color: #ffffff;
    transition: 0.3s;
}
.dashboard-header .btn-outline-light:hover {
    background-color: #ffffff;
    color: #2a5298;
}
.card {
    border-radius: 1rem;
    box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}
.job-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.status-badge {
    font-size: 0.85em;
    padding: 0.45em 0.85em;
    border-radius: 50rem;
    font-weight: 500;
}
.bg-secondary { background-color: #6c757d !important; color: #fff !important; }
.bg-warning { background-color: #ffc107 !important; color: #212529 !important; }
.bg-success { background-color: #28a745 !important; color: #fff !important; }
.bg-primary { background-color: #007bff !important; color: #fff !important; }
.bg-light { background-color: #f1f3f5 !important; color: #212529 !important; }
.form-section { display: none; }
#repairForm .form-control {
    border-radius: 50px;
    transition: 0.3s;
}
#repairForm .form-control:focus {
    box-shadow: 0 0 5px rgba(42,82,152,0.5);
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
    overflow: hidden;
    background-color: rgba(0, 0, 0, 0.45);
    justify-content: center;
    align-items: center;
}
.custom-modal-content {
    background-color: #ffffff;
    padding: 2rem;
    border-radius: 0.75rem;
    text-align: center;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
    max-width: 400px;
    width: 90%;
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
                <button id="newRepairBtn" class="btn btn-dark rounded-pill"><i class="fas fa-plus-circle me-2"></i> New Repair Request</button>
            </div>
            
            <?php if (empty($jobs)): ?>
    <div class="alert alert-info text-center" role="alert">
        You do not have any active or past repair requests.
    </div>
<?php else: ?>
    <div class="row row-cols-1 g-4">
        <?php foreach ($jobs as $job): ?>
            <div class="col">
                <div class="card p-4 job-card shadow-sm">
                    
                    <!-- Header with Watch Model + Status -->
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="fw-bold mb-0">
                            <?php echo htmlspecialchars($job['watch_brand']) . ' ' . htmlspecialchars($job['watch_model']); ?>
                        </h5>
                        
                        <?php 
                            // Status badge mapping
                            $status = strtolower($job['status']);
                            $badgeClass = "bg-primary"; // default

                            if ($status === "ready for pickup") {
                                $badgeClass = "bg-success";
                            } elseif ($status === "completed") {
                                $badgeClass = "bg-secondary";
                            } elseif ($status === "received") {
                                $badgeClass = "bg-warning text-dark";
                            }
                        ?>
                        <span class="badge <?php echo $badgeClass; ?> status-badge">
                            <?php echo htmlspecialchars($job['status']); ?>
                        </span>
                    </div>

                    <!-- Issue -->
                    <p class="text-muted mb-2">
                        <strong>Issue:</strong> <?php echo htmlspecialchars($job['issue_description']); ?>
                    </p>

                    <!-- Submitted Date & Technician -->
                    <div class="d-flex justify-content-between small text-muted">
                        <span>
                            <strong>Submitted:</strong> 
                            <?php 
                                if ($job['created_at'] instanceof DateTime) {
                                    echo $job['created_at']->format('F d, Y');
                                } else {
                                    echo date('F d, Y', strtotime($job['created_at']));
                                }
                            ?>
                        </span>
                        <span><strong>Technician:</strong> <?php echo htmlspecialchars($job['technician_name']); ?></span>
                    </div>

                    <!-- Estimated & Final Cost -->
                    <div class="d-flex justify-content-between mt-3">
                        <?php if (!empty($job['estimated_cost'])): ?>
                            <span><strong>Estimated Cost:</strong> $<?php echo htmlspecialchars($job['estimated_cost']); ?></span>
                        <?php endif; ?>

                        <?php if (!empty($job['final_cost'])): ?>
                            <span><strong>Final Cost:</strong> $<?php echo htmlspecialchars($job['final_cost']); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Update -->
                    <?php if (!empty($job['repair_update'])): ?>
                        <div class="mt-3">
                            <strong>Update:</strong>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars($job['repair_update']); ?></p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>


        <div id="formSection" class="form-section">
            <div class="mb-4">
                <button id="backToDashboardBtn" class="btn btn-secondary rounded-pill"><i class="fas fa-arrow-left me-2"></i> Back to Portal</button>
            </div>
            <div class="card p-4">
                <h4 class="card-title fw-bold">Submit a Repair Request</h4>
                <p class="text-muted">Fill out the form below to submit your watch for repair. We'll contact you within 24 hours to confirm receipt and provide an initial assessment.</p>
                <form id="repairForm" class="mt-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="brand" class="form-label fw-bold">Watch Brand</label>
                            <input type="text" class="form-control rounded-pill" id="brand" name="brand" placeholder="e.g., Rolex, Omega, Seiko" required>
                        </div>
                        <div class="col-md-6">
                            <label for="model" class="form-label fw-bold">Watch Model</label>
                            <input type="text" class="form-control rounded-pill" id="model" name="model" placeholder="e.g., Submariner, Speedmaster" required>
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="issue" class="form-label fw-bold">Issue Description</label>
                        <textarea class="form-control rounded-3" id="issue" name="issue" rows="3" placeholder="Please describe the issue with your watch in detail..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label fw-bold">Phone Number</label>
                        <input type="tel" class="form-control rounded-pill" id="phone" name="phone" placeholder="+1 (555) 123-4567" required>
                    </div>
                    <div class="mb-4">
                        <p class="form-label fw-bold">Preferred Contact Method</p>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactEmail" value="Email" checked>
                            <label class="form-check-label" for="contactEmail">Email</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactPhone" value="Phone">
                            <label class="form-check-label" for="contactPhone">Phone</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contactMethod" id="contactText" value="Text Message">
                            <label class="form-check-label" for="contactText">Text Message</label>
                        </div>
                    </div>
                    <div class="p-3 bg-light rounded-3 mb-4">
                        <h6 class="fw-bold">What happens next?</h6>
                        <ol class="small text-muted mb-0">
                            <li>We'll send you a confirmation email with your request number</li>
                            <li>Schedule a time to drop off your watch at our location</li>
                            <li>Receive an initial assessment and cost estimate within 24-48 hours</li>
                            <li>Track your repair progress online through this portal</li>
                        </ol>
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
            const dashboardSection = document.getElementById('dashboardSection');
            const formSection = document.getElementById('formSection');
            const newRepairBtn = document.getElementById('newRepairBtn');
            const backToDashboardBtn = document.getElementById('backToDashboardBtn');
            const repairForm = document.getElementById('repairForm');

            // Show the form and hide the dashboard
            newRepairBtn.addEventListener('click', function() {
                dashboardSection.style.display = 'none';
                formSection.style.display = 'block';
            });

            // Show the dashboard and hide the form
            backToDashboardBtn.addEventListener('click', function() {
                formSection.style.display = 'none';
                dashboardSection.style.display = 'block';
            });
            
            // Handle form submission
            repairForm.addEventListener('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                fetch(`${API_URL}submit_request.php`, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    showMessage(data.message, !data.success);
                    if (data.success) {
                        // Reload the page to show the new request on the dashboard
                        window.location.reload(); 
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('An error occurred while submitting the request.', true);
                });
            });
        });
    </script>
</body>
</html>
