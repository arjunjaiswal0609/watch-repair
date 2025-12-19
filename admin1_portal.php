<?php
session_start();
include 'db_connect.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index2.html"); // Redirect to login page if not authenticated as admin
    exit();
}

// Function to fetch data from the database
function fetchData($conn, $sql, $params = []) {
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $data = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data[] = $row;
    }
    sqlsrv_free_stmt($stmt);
    return $data;
}

// Fetch all necessary data for the dashboard
$jobs = fetchData($conn, "SELECT r.*, c.first_name AS customer_fname, c.last_name AS customer_lname, c.phone_number AS customer_phone, c.address AS customer_address, t.first_name as technician_fname, t.last_name as technician_lname FROM Repair_Jobs r LEFT JOIN Customers c ON r.customer_id = c.customer_id LEFT JOIN Technicians t ON r.technician_id = t.technician_id ORDER BY r.created_at DESC");
$inventory = fetchData($conn, "SELECT * FROM Inventory");
$technicians = fetchData($conn, "SELECT * FROM Technicians");

// Calculate dashboard metrics
$totalJobs = count($jobs);
$activeJobs = count(array_filter($jobs, function($job) { return $job['status'] === 'In Progress'; }));
$readyForPickup = count(array_filter($jobs, function($job) { return $job['status'] === 'Ready'; }));
$lowStockItems = count(array_filter($inventory, function($item) { return $item['stock_quantity'] < 5; })); // Assuming a low stock threshold of 5

// Map status to a badge color
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Received': return 'bg-yellow-200 text-yellow-800';
        case 'In Progress': return 'bg-blue-200 text-blue-800';
        case 'Ready': return 'bg-green-200 text-green-800';
        case 'Collected': return 'bg-gray-200 text-gray-800';
        default: return 'bg-gray-200 text-gray-800';
    }
}

// Map inventory status to a badge color
function getInventoryStatusBadgeClass($stock) {
    if ($stock < 5) {
        return 'bg-red-200 text-red-800';
    } else {
        return 'bg-green-200 text-green-800';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .tab-button.active { background-color: #f3f4f6; color: #1f2937; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); }
        .badge { font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 9999px; font-weight: 600; }
        .sidebar { width: 250px; min-height: 100vh; background-color: #1f2937; color: white; }
        .sidebar-link.active { background-color: #374151; }
        .card { background-color: white; border-radius: 0.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .modal { display: none; }
        .modal-content { max-width: 600px; }
        .modal.flex { display: flex; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex">
    <!-- Sidebar Navigation -->
    <div id="sidebar" class="sidebar lg:relative fixed inset-y-0 left-0 z-50">
        <div class="p-6">
            <h1 class="text-2xl font-bold">Admin Panel</h1>
        </div>
        <nav class="mt-8">
            <a href="#dashboard" class="sidebar-link flex items-center px-6 py-3 text-gray-300 hover:text-white rounded-md active">
                <i class="fas fa-home mr-3"></i> Dashboard
            </a>
            <a href="#jobs" class="sidebar-link flex items-center px-6 py-3 text-gray-300 hover:text-white rounded-md mt-2">
                <i class="fas fa-clipboard-list mr-3"></i> Job Management
            </a>
            <a href="#inventory" class="sidebar-link flex items-center px-6 py-3 text-gray-300 hover:text-white rounded-md mt-2">
                <i class="fas fa-box mr-3"></i> Inventory
            </a>
            <a href="#reports" class="sidebar-link flex items-center px-6 py-3 text-gray-300 hover:text-white rounded-md mt-2">
                <i class="fas fa-chart-line mr-3"></i> Reports
            </a>
        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="main-content flex-grow flex flex-col">
        <header class="bg-white shadow-md py-4 px-6 flex justify-between items-center z-40">
            <h2 id="page-title" class="text-2xl font-semibold text-gray-800">Dashboard</h2>
            <div class="flex items-center space-x-4">
                <span class="text-gray-600">Welcome, Admin</span>
                <a href="logout.php" class="text-red-500 hover:text-red-700 font-semibold transition-colors duration-200">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </div>
        </header>

        <main id="content" class="p-6 overflow-y-auto">
            <!-- Dashboard Content -->
            <div id="dashboard-content" class="tab-content">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-hammer fa-2x text-gray-600"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo $totalJobs; ?></h4>
                        <p class="text-sm text-gray-500">Total Jobs</p>
                    </div>
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-sync-alt fa-2x text-blue-500"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo $activeJobs; ?></h4>
                        <p class="text-sm text-gray-500">Active Jobs</p>
                    </div>
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-box-open fa-2x text-green-500"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo $readyForPickup; ?></h4>
                        <p class="text-sm text-gray-500">Ready for Pickup</p>
                    </div>
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-exclamation-triangle fa-2x text-yellow-500"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo $lowStockItems; ?></h4>
                        <p class="text-sm text-gray-500">Low Stock Items</p>
                    </div>
                </div>
                <div class="card p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800">Recent Jobs</h3>
                    <p class="text-sm text-gray-500 mb-4">Latest repair requests and their status</p>
                    <?php if (empty($jobs)): ?>
                        <p class="text-center text-gray-500">No recent jobs to display.</p>
                    <?php else: ?>
                        <?php foreach (array_slice($jobs, 0, 3) as $job): ?>
                            <div class="flex items-center justify-between p-4 border-b border-gray-200 last:border-b-0">
                                <div class="flex items-center space-x-4">
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <span class="text-gray-900 font-semibold"><?php echo htmlspecialchars($job['watch_brand']) . ' ' . htmlspecialchars($job['watch_model']); ?></span>
                                            <span class="badge <?php echo getStatusBadgeClass($job['status']); ?>"><?php echo htmlspecialchars($job['status']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($job['customer_fname'] . ' ' . $job['customer_lname']); ?> &bull; <?php echo htmlspecialchars($job['issue_description']); ?></p>
                                    </div>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="openJobDetailsModal('<?php echo $job['job_id']; ?>')" class="text-gray-400 hover:text-gray-600">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="openEditJobModal('<?php echo $job['job_id']; ?>')" class="text-gray-400 hover:text-gray-600">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Job Management Content -->
            <div id="jobs-content" class="tab-content hidden">
                <div class="card p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Job Management</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Watch</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Technician</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($jobs as $job): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($job['job_id']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php echo htmlspecialchars($job['customer_fname'] . ' ' . $job['customer_lname']); ?>
                                            <div class="flex items-center text-gray-500 mt-1 space-x-2">
                                                <a href="tel:<?php echo htmlspecialchars($job['customer_phone']); ?>" class="hover:text-blue-500" title="Call"><i class="fas fa-phone"></i></a>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($job['watch_brand'] . ' ' . $job['watch_model']); ?></td>
                                        <td class="px-6 py-4 max-w-xs overflow-hidden text-ellipsis"><?php echo htmlspecialchars($job['issue_description']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><span class="badge <?php echo getStatusBadgeClass($job['status']); ?>"><?php echo htmlspecialchars($job['status']); ?></span></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            echo !empty($job['technician_fname']) ? htmlspecialchars($job['technician_fname'] . ' ' . $job['technician_lname']) : 'Unassigned';
                                            ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $job['created_at']->format('Y-m-d'); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button onclick="openJobDetailsModal('<?php echo $job['job_id']; ?>')" class="text-blue-600 hover:text-blue-900 mr-2"><i class="fas fa-eye"></i></button>
                                            <button onclick="openEditJobModal('<?php echo $job['job_id']; ?>')" class="text-indigo-600 hover:text-indigo-900"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Inventory Content -->
            <div id="inventory-content" class="tab-content hidden">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-box fa-2x text-gray-600"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo count($inventory); ?></h4>
                        <p class="text-sm text-gray-500">Total Items</p>
                    </div>
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-dollar-sign fa-2x text-gray-600"></i></div>
                        <h4 class="text-xl font-bold text-gray-800">$<?php echo number_format(array_sum(array_map(function($item) { return $item['stock_quantity'] * $item['unit_cost']; }, $inventory)), 2); ?></h4>
                        <p class="text-sm text-gray-500">Total Value</p>
                    </div>
                    <div class="card p-6 flex flex-col items-center justify-center text-center">
                        <div class="p-3 bg-gray-200 rounded-full mb-3"><i class="fas fa-exclamation-triangle fa-2x text-yellow-500"></i></div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo $lowStockItems; ?></h4>
                        <p class="text-sm text-gray-500">Low Stock Alerts</p>
                    </div>
                </div>
                <div class="card p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Inventory Items</h3>
                        <button onclick="openModal('addInventoryModal')" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Add Item</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Part Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Value</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($inventory as $item): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($item['part_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($item['stock_quantity']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($item['unit_cost'], 2); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($item['stock_quantity'] * $item['unit_cost'], 2); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="badge <?php echo getInventoryStatusBadgeClass($item['stock_quantity']); ?>">
                                                <?php echo $item['stock_quantity'] < 5 ? 'Low Stock' : 'In Stock'; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button onclick="openEditInventoryModal('<?php echo $item['part_id']; ?>')" class="text-indigo-600 hover:text-indigo-900"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Reports Content -->
            <div id="reports-content" class="tab-content hidden">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <div class="card p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Job Status Distribution</h3>
                        <canvas id="jobsChart"></canvas>
                    </div>
                    <div class="card p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Repairs by Watch Brand</h3>
                        <canvas id="repairsByBrandChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modals -->
    <div id="jobDetailsModal" class="modal fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center z-50">
        <div class="modal-content bg-white p-6 rounded-lg shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Job Details</h3>
                <button onclick="closeModal('jobDetailsModal')" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <div id="job-details-content"></div>
        </div>
    </div>

    <div id="editJobModal" class="modal fixed inset-0 bg-gray-600 bg-opacity-50 items-center justify-center z-50">
        <div class="modal-content bg-white p-6 rounded-lg shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Edit Job</h3>
                <button onclick="closeModal('editJobModal')" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form id="editJobForm" method="POST" action="admin_update_jobs.php">
                <input type="hidden" name="job_id" id="edit-job-id">
                <div class="mb-4">
                    <label for="edit-status" class="block text-gray-700 font-bold mb-2">Status</label>
                    <select name="status" id="edit-status" class="w-full px-3 py-2 border rounded-md">
                        <option value="Received">Received</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Ready">Ready for Pickup</option>
                        <option value="Collected">Collected</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="edit-technician" class="block text-gray-700 font-bold mb-2">Assign Technician</label>
                    <select name="technician_id" id="edit-technician" class="w-full px-3 py-2 border rounded-md">
                        <option value="NULL">Unassigned</option>
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?php echo htmlspecialchars($tech['technician_id']); ?>"><?php echo htmlspecialchars($tech['first_name'] . ' ' . $tech['last_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="edit-final-cost" class="block text-gray-700 font-bold mb-2">Final Cost</label>
                    <input type="number" step="0.01" name="final_cost" id="edit-final-cost" class="w-full px-3 py-2 border rounded-md" placeholder="Enter final cost">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Save Changes</button>
            </form>
        </div>
    </div>

    <div id="addInventoryModal" class="modal fixed inset-0 bg-gray-600 bg-opacity-50 items-center justify-center z-50">
        <div class="modal-content bg-white p-6 rounded-lg shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Add New Part</h3>
                <button onclick="closeModal('addInventoryModal')" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form id="addInventoryForm" method="POST" action="add_new_part.php">
                <div class="mb-4">
                    <label for="new-part-name" class="block text-gray-700 font-bold mb-2">Part Name</label>
                    <input type="text" name="part_name" id="new-part-name" class="w-full px-3 py-2 border rounded-md" required>
                </div>
                <div class="mb-4">
                    <label for="new-quantity" class="block text-gray-700 font-bold mb-2">Quantity</label>
                    <input type="number" name="stock_quantity" id="new-quantity" class="w-full px-3 py-2 border rounded-md" required>
                </div>
                <div class="mb-4">
                    <label for="new-unit-cost" class="block text-gray-700 font-bold mb-2">Unit Cost</label>
                    <input type="number" step="0.01" name="unit_cost" id="new-unit-cost" class="w-full px-3 py-2 border rounded-md" required>
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Add Part</button>
            </form>
        </div>
    </div>
    
    <div id="editInventoryModal" class="modal fixed inset-0 bg-gray-600 bg-opacity-50 items-center justify-center z-50">
        <div class="modal-content bg-white p-6 rounded-lg shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-semibold">Edit Inventory</h3>
                <button onclick="closeModal('editInventoryModal')" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form id="editInventoryForm" method="POST" action="update_inventory.php">
                <input type="hidden" name="part_id" id="edit-part-id">
                <div class="mb-4">
                    <label for="edit-part-name" class="block text-gray-700 font-bold mb-2">Part Name</label>
                    <input type="text" name="part_name" id="edit-part-name" class="w-full px-3 py-2 border rounded-md">
                </div>
                <div class="mb-4">
                    <label for="edit-quantity" class="block text-gray-700 font-bold mb-2">Quantity</label>
                    <input type="number" name="stock_quantity" id="edit-quantity" class="w-full px-3 py-2 border rounded-md">
                </div>
                <div class="mb-4">
                    <label for="edit-unit-cost" class="block text-gray-700 font-bold mb-2">Unit Cost</label>
                    <input type="number" step="0.01" name="unit_cost" id="edit-unit-cost" class="w-full px-3 py-2 border rounded-md">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">Save Changes</button>
            </form>
        </div>
    </div>
    
    <script>
        // Data passed from PHP
        const jobs = <?php echo json_encode($jobs); ?>;
        const inventory = <?php echo json_encode($inventory); ?>;
        const technicians = <?php echo json_encode($technicians); ?>;

        // Utility function for showing/hiding modals
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('flex');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('flex');
        }

        // Job details modal functions
        function openJobDetailsModal(jobId) {
            const job = jobs.find(j => j.job_id == jobId);
            const content = document.getElementById('job-details-content');
            
            if (job) {
                let technicianName = job.technician_fname && job.technician_lname ? `${job.technician_fname} ${job.technician_lname}` : 'Unassigned';
                const date = job.created_at ? new Date(job.created_at.date).toLocaleDateString() : 'N/A';
                
                content.innerHTML = `
                    <p><strong>Job ID:</strong> ${job.job_id}</p>
                    <p><strong>Customer:</strong> ${job.customer_fname} ${job.customer_lname}</p>
                    <p><strong>Watch:</strong> ${job.watch_brand} ${job.watch_model}</p>
                    <p><strong>Issue:</strong> ${job.issue_description}</p>
                    <p><strong>Status:</strong> ${job.status}</p>
                    <p><strong>Technician:</strong> ${technicianName}</p>
                    <p><strong>Date:</strong> ${date}</p>
                `;
                openModal('jobDetailsModal');
            }
        }
        
        // Edit job modal functions
        function openEditJobModal(jobId) {
            const job = jobs.find(j => j.job_id == jobId);
            if (job) {
                document.getElementById('edit-job-id').value = job.job_id;
                document.getElementById('edit-status').value = job.status;
                
                // Set the correct technician from the list
                const technicianSelect = document.getElementById('edit-technician');
                const technicianId = job.technician_id || 'NULL';
                technicianSelect.value = technicianId;
                
                // Set final cost if it exists
                document.getElementById('edit-final-cost').value = job.final_cost || '';
                
                openModal('editJobModal');
            }
        }

        // Edit inventory modal functions
        function openEditInventoryModal(partId) {
            const item = inventory.find(i => i.part_id == partId);
            if (item) {
                document.getElementById('edit-part-id').value = item.part_id;
                document.getElementById('edit-part-name').value = item.part_name;
                document.getElementById('edit-quantity').value = item.stock_quantity;
                document.getElementById('edit-unit-cost').value = item.unit_cost;
                openModal('editInventoryModal');
            }
        }
        
        // Tab switching logic
        const tabs = document.querySelectorAll('.sidebar-link');
        const contents = document.querySelectorAll('.tab-content');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                const target = e.currentTarget.getAttribute('href').substring(1);
                
                tabs.forEach(t => t.classList.remove('active'));
                contents.forEach(c => c.classList.add('hidden'));

                document.getElementById(`${target}-content`).classList.remove('hidden');
                document.getElementById('page-title').textContent = target.charAt(0).toUpperCase() + target.slice(1).replace('-', ' ');
                e.currentTarget.classList.add('active');

                if (target === 'reports') {
                    renderCharts();
                }
            });
        });

        // Form submission handling for modals
        document.getElementById('editJobForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('admin_update_jobs.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                closeModal('editJobModal');
                window.location.reload(); // Reload to show updated data
            } else {
                alert('Error updating job: ' + result.message);
            }
        });
        
        document.getElementById('addInventoryForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('add_new_part.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                closeModal('addInventoryModal');
                window.location.reload(); 
            } else {
                alert('Error adding new part: ' + result.message);
            }
        });
        
        document.getElementById('editInventoryForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch('invenrty_update.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                closeModal('editInventoryModal');
                window.location.reload(); 
            } else {
                alert('Error updating inventory: ' + result.message);
            }
        });

        // Chart.js rendering for Reports tab
        function renderCharts() {
            // Check if charts already exist to prevent re-creation
            if (window.myJobsChart) window.myJobsChart.destroy();
            if (window.myBrandsChart) window.myBrandsChart.destroy();
            
            // Job Status Distribution Chart
            const statusCounts = jobs.reduce((acc, job) => {
                acc[job.status] = (acc[job.status] || 0) + 1;
                return acc;
            }, {});
            
            const statusLabels = Object.keys(statusCounts);
            const statusData = {
                labels: statusLabels,
                datasets: [{
                    data: Object.values(statusCounts),
                    backgroundColor: ['#fde68a', '#bfdbfe', '#a7f3d0', '#d1d5db'],
                    hoverOffset: 4
                }]
            };

            const jobStatusCtx = document.getElementById('jobsChart').getContext('2d');
            window.myJobsChart = new Chart(jobStatusCtx, { type: 'pie', data: statusData });

            // Repairs by Watch Brand Chart
            const brandCounts = jobs.reduce((acc, job) => {
                acc[job.watch_brand] = (acc[job.watch_brand] || 0) + 1;
                return acc;
            }, {});
            
            const brandData = {
                labels: Object.keys(brandCounts),
                datasets: [{
                    label: 'Repairs by Brand',
                    data: Object.values(brandCounts),
                    backgroundColor: '#3b82f6',
                }]
            };
            
            const repairsByBrandCtx = document.getElementById('repairsByBrandChart').getContext('2d');
            window.myBrandsChart = new Chart(repairsByBrandCtx, { type: 'bar', data: brandData });
        }
    </script>
</body>
</html>
