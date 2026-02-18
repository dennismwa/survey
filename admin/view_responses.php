<?php
date_default_timezone_set('Africa/Nairobi');
// admin/view_responses.php - Updated Version with All WOD Fields
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Database connection
$servername = "localhost";
$username = "vxjtgclw_nairobi_survey";
$password = "FB=4x?80r=]wK;03";
$dbname = "vxjtgclw_nairobi_survey";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
     $conn->query("SET time_zone = '+03:00'");
     
    // Check if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'survey_responses'");
    if ($table_check->num_rows == 0) {
        throw new Exception("survey_responses table does not exist");
    }
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    // Filter by questionnaire type
    $questionnaire_filter = isset($_GET['questionnaire_type']) ? $_GET['questionnaire_type'] : '';
    
    // Search functionality
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $where_conditions = [];
    
    if ($questionnaire_filter) {
        $questionnaire_escaped = $conn->real_escape_string($questionnaire_filter);
        $where_conditions[] = "questionnaire_type = '$questionnaire_escaped'";
    }
    
    if ($search) {
        $search_escaped = $conn->real_escape_string($search);
        $search_conditions = [
            "id LIKE '%$search_escaped%'",
            "gender LIKE '%$search_escaped%'",
            "age LIKE '%$search_escaped%'",
            "education LIKE '%$search_escaped%'",
            "occupation LIKE '%$search_escaped%'",
            "sub_county LIKE '%$search_escaped%'",
            "ward LIKE '%$search_escaped%'",
            "estate LIKE '%$search_escaped%'",
            "enumerator_name LIKE '%$search_escaped%'",
            "survey_location LIKE '%$search_escaped%'",
            "questionnaire_type LIKE '%$search_escaped%'"
        ];
        $where_conditions[] = "(" . implode(" OR ", $search_conditions) . ")";
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : '';
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM survey_responses $where_clause";
    $count_result = $conn->query($count_query);
    
    if (!$count_result) {
        throw new Exception("Count query failed: " . $conn->error);
    }
    
    $total_records = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // Get responses with key fields for the table view
    $query = "SELECT id, questionnaire_type, session_id, gender, age, education, occupation, 
             sub_county, ward, estate, submission_time,
             enumerator_name, survey_location, questionnaire_data
          FROM survey_responses 
          $where_clause 
          ORDER BY submission_time DESC 
          LIMIT $per_page OFFSET $offset";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Main query failed: " . $conn->error);
    }
    
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Responses - Survey Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>

<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="gradient-bg shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo/Brand -->
                <div class="flex items-center flex-shrink-0">
                    <a href="dashboard.php" class="flex items-center">
                        <i class="fas fa-list text-white text-xl sm:text-2xl mr-2 sm:mr-3"></i>
                        <span class="text-white text-lg sm:text-xl font-bold">View Responses</span>
                    </a>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-3 lg:space-x-4">
                    <a href="dashboard.php" class="text-white hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-home mr-1"></i>
                        <span class="hidden lg:inline">Dashboard</span>
                    </a>
                    <a href="generate_report.php" class="text-white hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-chart-pie mr-1"></i>
                        <span class="hidden lg:inline">Reports</span>
                    </a>
                    <div class="flex items-center text-white text-sm px-3 py-2">
                        <i class="fas fa-user-circle mr-2"></i>
                        <span class="hidden lg:inline"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                        <span class="lg:hidden"><?php echo htmlspecialchars(substr($_SESSION['admin_name'] ?? 'Admin', 0, 10)); ?></span>
                    </div>
                    <a href="logout.php" class="bg-white bg-opacity-20 text-white px-3 py-2 rounded-lg hover:bg-opacity-30 transition-all duration-200 text-sm">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        <span class="hidden lg:inline">Logout</span>
                    </a>
                </div>
                
                <!-- Mobile Menu Button -->
                <div class="md:hidden">
                    <button id="mobileMenuBtn" class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Menu Dropdown -->
            <div id="mobileMenu" class="hidden md:hidden pb-4 border-t border-white border-opacity-20">
                <div class="flex flex-col space-y-2 mt-2">
                    <a href="dashboard.php" class="text-white hover:bg-white hover:bg-opacity-20 px-4 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-home mr-2"></i>Dashboard
                    </a>
                    <a href="generate_report.php" class="text-white hover:bg-white hover:bg-opacity-20 px-4 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-chart-pie mr-2"></i>Generate Report
                    </a>
                    <a href="export_excel.php" class="text-white hover:bg-white hover:bg-opacity-20 px-4 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-file-excel mr-2"></i>Export Excel
                    </a>
                    <div class="text-white px-4 py-2 border-t border-white border-opacity-20 mt-2 pt-2">
                        <i class="fas fa-user-circle mr-2"></i>
                        <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>
                    </div>
                    <a href="logout.php" class="bg-white bg-opacity-20 text-white px-4 py-2 rounded-lg hover:bg-opacity-30 transition-all duration-200 text-center">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-4 sm:py-6 lg:py-8 px-4 sm:px-6 lg:px-8">
        
        <!-- Header with Stats -->
        <div class="mb-4 sm:mb-6 lg:mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Survey Responses</h1>
                    <p class="text-gray-600 mt-1 sm:mt-2 text-sm sm:text-base">Showing <?php echo number_format($total_records); ?> total responses</p>
                </div>
                <div class="mt-4 md:mt-0 flex flex-col sm:flex-row gap-2 sm:space-x-3">
                    <a href="export_excel.php?export=all<?php echo $questionnaire_filter ? '&questionnaire_type=' . urlencode($questionnaire_filter) : ''; ?>" class="bg-green-600 hover:bg-green-700 text-white px-3 sm:px-4 py-2 rounded-lg transition-colors duration-200 text-sm sm:text-base text-center">
                        <i class="fas fa-file-excel mr-2"></i>Export<?php echo $questionnaire_filter ? ' ' . ucfirst(str_replace('_', ' ', $questionnaire_filter)) : ' All'; ?>
                    </a>
                    <button onclick="location.reload()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg transition-colors duration-200 text-sm sm:text-base">
                        <i class="fas fa-sync mr-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-4 sm:mb-6 lg:mb-8 border border-gray-100">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Questionnaire Type Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Filter by Questionnaire Type</label>
                        <select name="questionnaire_type" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">All Types</option>
                            <option value="drivers" <?php echo $questionnaire_filter === 'drivers' ? 'selected' : ''; ?>>Drivers</option>
                            <option value="pedestrians" <?php echo $questionnaire_filter === 'pedestrians' ? 'selected' : ''; ?>>Pedestrians</option>
                            <option value="vendors" <?php echo $questionnaire_filter === 'vendors' ? 'selected' : ''; ?>>Vendors</option>
                            <option value="government_officials" <?php echo $questionnaire_filter === 'government_officials' ? 'selected' : ''; ?>>Government Officials</option>
                        </select>
                    </div>
                    
                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search Responses</label>
                        <div class="relative">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by ID, demographics, location..." 
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div class="flex space-x-2">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors duration-200">
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                    <a href="view_responses.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors duration-200">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Responses Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-gray-900">
                        <i class="fas fa-table text-blue-500 mr-2"></i>Survey Responses
                    </h2>
                    <div class="text-sm text-gray-600">
                        <?php if ($total_pages > 1): ?>
                            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Questionnaire Type</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Demographics</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location Info</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enumerator</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    #<?php echo $row['id']; ?>
                                </td>
                                
                                <!-- Questionnaire Type Column -->
                                <td class="px-4 py-4 text-sm text-gray-500">
                                    <?php 
                                    $type = $row['questionnaire_type'] ?? 'N/A';
                                    $typeIcons = [
                                        'drivers' => 'fa-car',
                                        'pedestrians' => 'fa-walking',
                                        'vendors' => 'fa-store',
                                        'government_officials' => 'fa-building'
                                    ];
                                    $typeColors = [
                                        'drivers' => 'blue',
                                        'pedestrians' => 'green',
                                        'vendors' => 'orange',
                                        'government_officials' => 'purple'
                                    ];
                                    $icon = $typeIcons[$type] ?? 'fa-clipboard';
                                    $color = $typeColors[$type] ?? 'gray';
                                    ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-800">
                                        <i class="fas <?php echo $icon; ?> mr-1"></i>
                                        <?php echo ucwords(str_replace('_', ' ', $type)); ?>
                                    </span>
                                    <?php if ($row['session_id']): ?>
                                        <div class="text-xs text-gray-400 mt-1">
                                            Session: <?php echo substr($row['session_id'], 0, 8); ?>...
                                        </div>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Demographics Column -->
                                <td class="px-4 py-4 text-sm text-gray-500">
                                    <div class="space-y-1">
                                        <div>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                                <?php echo ucfirst(str_replace('_', ' ', $row['gender'] ?? 'N/A')); ?>
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            Age: <?php echo ucfirst(str_replace('_', '-', $row['age'] ?? 'N/A')); ?>
                                        </div>
                                        <div class="text-xs text-gray-400 truncate" style="max-width: 120px;">
                                            Edu: <?php echo ucfirst(str_replace('_', ' ', $row['education'] ?? 'N/A')); ?>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Location Info Column -->
                                <td class="px-4 py-4 text-sm text-gray-500">
                                    <div class="space-y-1">
                                        <?php if ($row['sub_county']): ?>
                                            <div class="truncate" style="max-width: 120px;">
                                                <i class="fas fa-map-marker-alt text-xs mr-1"></i>
                                                <?php echo htmlspecialchars($row['sub_county']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($row['ward']): ?>
                                            <div class="text-xs text-gray-400 truncate" style="max-width: 120px;">
                                                Ward: <?php echo htmlspecialchars($row['ward']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($row['survey_location']): ?>
                                            <div class="text-xs text-blue-600 truncate" style="max-width: 120px;" title="Survey Location">
                                                <i class="fas fa-crosshairs mr-1"></i>
                                                <?php echo htmlspecialchars($row['survey_location']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                
                                <!-- Enumerator Column -->
                                <td class="px-4 py-4 text-sm text-gray-500">
                                    <?php if ($row['enumerator_name']): ?>
                                        <div class="truncate" style="max-width: 100px;">
                                            <i class="fas fa-user-tie text-xs mr-1"></i>
                                            <?php echo htmlspecialchars($row['enumerator_name']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                
                                <!-- Submitted Column -->
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="space-y-1">
                                        <div><?php echo date('M j, Y', strtotime($row['submission_time'])); ?></div>
                                        <div class="text-xs text-gray-400"><?php echo date('H:i', strtotime($row['submission_time'])); ?></div>
                                    </div>
                                </td>
                                
                                <!-- Actions Column -->
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <a href="view_response.php?id=<?php echo $row['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_response.php?id=<?php echo $row['id']; ?>" 
                                           class="text-green-600 hover:text-green-900" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteResponse(<?php echo $row['id']; ?>)" 
                                                class="text-red-600 hover:text-red-900" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-inbox text-4xl text-gray-300 mb-4"></i>
                                        <h3 class="text-lg font-medium text-gray-900">No responses found</h3>
                                        <p class="text-gray-500">
                                            <?php if ($search): ?>
                                                Try adjusting your search criteria
                                            <?php else: ?>
                                                Survey responses will appear here once submitted
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="flex-1 flex justify-between sm:hidden">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" 
                               class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Previous
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" 
                               class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Next
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-700">
                                Showing <span class="font-medium"><?php echo ($offset + 1); ?></span> to 
                                <span class="font-medium"><?php echo min($offset + $per_page, $total_records); ?></span> of 
                                <span class="font-medium"><?php echo $total_records; ?></span> results
                            </p>
                        </div>
                        
                        <div>
                            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php 
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                for ($i = $start_page; $i <= $end_page; $i++): 
                                ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="relative inline-flex items-center px-4 py-2 border text-sm font-medium 
                                              <?php echo ($i == $page) ? 'border-blue-500 bg-blue-50 text-blue-600' : 'border-gray-300 bg-white text-gray-500 hover:bg-gray-50'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        });
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('mobileMenu');
            const btn = document.getElementById('mobileMenuBtn');
            if (!menu.contains(event.target) && !btn.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });
        
        function deleteResponse(id) {
            if (confirm('Are you sure you want to delete this response? This action cannot be undone.')) {
                fetch('delete_response.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting response: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting response');
                });
            }
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>