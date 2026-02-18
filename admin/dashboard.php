<?php
date_default_timezone_set('Africa/Nairobi');
// admin/dashboard.php - Clean Production Version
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
    // Get statistics with error handling
    $total_responses = 0;
    $today_responses = 0;
    $this_week_responses = 0;
    $this_month_responses = 0;
    $questionnaire_stats = [];
    
    try {
        $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses");
        if ($result) {
            $total_responses = $result->fetch_assoc()['count'];
        }
    } catch (Exception $e) {
        // Silent error handling
    }
    
    try {
        $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses WHERE DATE(submission_time) = CURDATE()");
        if ($result) {
            $today_responses = $result->fetch_assoc()['count'];
        }
    } catch (Exception $e) {
        // Silent error handling
    }
    
    try {
        $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses WHERE WEEK(submission_time) = WEEK(NOW())");
        if ($result) {
            $this_week_responses = $result->fetch_assoc()['count'];
        }
    } catch (Exception $e) {
        // Silent error handling
    }
    
    try {
        $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses WHERE MONTH(submission_time) = MONTH(NOW()) AND YEAR(submission_time) = YEAR(NOW())");
        if ($result) {
            $this_month_responses = $result->fetch_assoc()['count'];
        }
    } catch (Exception $e) {
        // Silent error handling
    }
    
    // Get statistics by questionnaire type
    try {
        $stats_query = "SELECT questionnaire_type, COUNT(*) as count FROM survey_responses GROUP BY questionnaire_type";
        $stats_result = $conn->query($stats_query);
        if ($stats_result) {
            while ($row = $stats_result->fetch_assoc()) {
                $questionnaire_stats[$row['questionnaire_type']] = $row['count'];
            }
        }
    } catch (Exception $e) {
        // Silent error handling
    }
    
    // Recent submissions with error handling
    $recent_results = null;
    try {
        $recent_query = "SELECT id, questionnaire_type, gender, age, education, submission_time FROM survey_responses ORDER BY submission_time DESC LIMIT 10";
        $recent_results = $conn->query($recent_query);
    } catch (Exception $e) {
        // Silent error handling
    }
    
} catch (Exception $e) {
    die("System temporarily unavailable. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Dashboard - Nairobi Walkability Study</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .glass-effect {
            backdrop-filter: blur(16px) saturate(180%);
            background-color: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.125);
        }
        
        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        /* Mobile menu toggle */
        .mobile-menu {
            display: none;
        }
        
        @media (max-width: 768px) {
            .mobile-menu {
                display: block;
            }
            .desktop-menu {
                display: none;
            }
        }
        
        /* Smooth animations */
        .card-stat {
            transition: all 0.3s ease;
        }
        
        .card-stat:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="gradient-bg shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo/Brand -->
                <div class="flex items-center flex-shrink-0">
                    <a href="dashboard.php" class="flex items-center">
                        <i class="fas fa-chart-line text-white text-xl sm:text-2xl mr-2 sm:mr-3"></i>
                        <span class="text-white text-lg sm:text-xl font-bold">Dashboard</span>
                    </a>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-3 lg:space-x-4">
                    <a href="dashboard.php" class="text-white hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-home mr-1"></i>
                        <span class="hidden lg:inline">Home</span>
                    </a>
                    <a href="view_responses.php" class="text-white hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-list mr-1"></i>
                        <span class="hidden lg:inline">Responses</span>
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
                        <i class="fas fa-home mr-2"></i>Home
                    </a>
                    <a href="view_responses.php" class="text-white hover:bg-white hover:bg-opacity-20 px-4 py-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-list mr-2"></i>View Responses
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

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 sm:py-6 lg:py-8 px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-6 sm:mb-8">
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Survey Dashboard</h1>
            <p class="text-gray-600 mt-1 sm:mt-2 text-sm sm:text-base">Monitor survey responses and analyze data insights</p>
        </div>

        <!-- Questionnaire Type Statistics -->
        <?php if (!empty($questionnaire_stats)): ?>
        <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6 sm:mb-8 border border-gray-100">
            <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-chart-pie text-purple-500 mr-2"></i>Responses by Questionnaire Type
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <?php 
                $icons = [
                    'drivers' => 'fa-car',
                    'pedestrians' => 'fa-walking',
                    'vendors' => 'fa-store',
                    'government_officials' => 'fa-building'
                ];
                $colors = [
                    'drivers' => 'blue',
                    'pedestrians' => 'green',
                    'vendors' => 'orange',
                    'government_officials' => 'purple'
                ];
                foreach ($questionnaire_stats as $type => $count): 
                    $icon = $icons[$type] ?? 'fa-clipboard';
                    $color = $colors[$type] ?? 'gray';
                    $name = ucwords(str_replace('_', ' ', $type));
                ?>
                <div class="bg-<?php echo $color; ?>-50 rounded-lg p-4 border border-<?php echo $color; ?>-200 hover:shadow-md transition-shadow duration-200">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <p class="text-sm font-medium text-<?php echo $color; ?>-600"><?php echo $name; ?></p>
                            <p class="text-2xl font-bold text-<?php echo $color; ?>-900"><?php echo number_format($count); ?></p>
                        </div>
                        <div class="bg-<?php echo $color; ?>-100 rounded-full p-3">
                            <i class="fas <?php echo $icon; ?> text-<?php echo $color; ?>-600 text-xl"></i>
                        </div>
                    </div>
                    <a href="export_excel.php?type=<?php echo urlencode($type); ?>" 
                       class="block w-full bg-<?php echo $color; ?>-600 hover:bg-<?php echo $color; ?>-700 text-white text-center py-2 px-3 rounded-lg transition-colors duration-200 text-sm font-medium">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 card-stat border border-gray-100">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Total Responses</h3>
                        <p class="text-xl sm:text-2xl font-bold text-gray-900"><?php echo number_format($total_responses); ?></p>
                    </div>
                    <div class="bg-blue-100 rounded-full p-2 sm:p-3 ml-3">
                        <i class="fas fa-users text-blue-600 text-lg sm:text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 card-stat border border-gray-100">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Today</h3>
                        <p class="text-xl sm:text-2xl font-bold text-gray-900"><?php echo number_format($today_responses); ?></p>
                    </div>
                    <div class="bg-green-100 rounded-full p-2 sm:p-3 ml-3">
                        <i class="fas fa-calendar-day text-green-600 text-lg sm:text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 card-stat border border-gray-100">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">This Week</h3>
                        <p class="text-xl sm:text-2xl font-bold text-gray-900"><?php echo number_format($this_week_responses); ?></p>
                    </div>
                    <div class="bg-purple-100 rounded-full p-2 sm:p-3 ml-3">
                        <i class="fas fa-calendar-week text-purple-600 text-lg sm:text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 card-stat border border-gray-100">
                <div class="flex items-center justify-between">
                    <div class="flex-1">
                        <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">This Month</h3>
                        <p class="text-xl sm:text-2xl font-bold text-gray-900"><?php echo number_format($this_month_responses); ?></p>
                    </div>
                    <div class="bg-orange-100 rounded-full p-2 sm:p-3 ml-3">
                        <i class="fas fa-calendar-alt text-orange-600 text-lg sm:text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6 sm:mb-8 border border-gray-100">
            <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-bolt text-yellow-500 mr-2"></i>Quick Actions
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <a href="view_responses.php" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg border border-blue-200 transition-colors duration-200 group">
                    <div class="flex items-center">
                        <i class="fas fa-eye text-blue-600 text-lg group-hover:scale-110 transition-transform duration-200"></i>
                        <span class="ml-3 text-blue-800 font-medium">View All Responses</span>
                    </div>
                </a>
                
                <a href="export_excel.php" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg border border-green-200 transition-colors duration-200 group">
                    <div class="flex items-center">
                        <i class="fas fa-file-excel text-green-600 text-lg group-hover:scale-110 transition-transform duration-200"></i>
                        <span class="ml-3 text-green-800 font-medium">Export to Excel</span>
                    </div>
                </a>
                
                <a href="generate_report.php" class="bg-purple-50 hover:bg-purple-100 p-4 rounded-lg border border-purple-200 transition-colors duration-200 group">
                    <div class="flex items-center">
                        <i class="fas fa-chart-pie text-purple-600 text-lg group-hover:scale-110 transition-transform duration-200"></i>
                        <span class="ml-3 text-purple-800 font-medium">Generate Report</span>
                    </div>
                </a>
                
                <button onclick="location.reload()" class="bg-orange-50 hover:bg-orange-100 p-4 rounded-lg border border-orange-200 transition-colors duration-200 group text-left">
                    <div class="flex items-center">
                        <i class="fas fa-sync-alt text-orange-600 text-lg group-hover:scale-110 transition-transform duration-200"></i>
                        <span class="ml-3 text-orange-800 font-medium">Refresh Data</span>
                    </div>
                </button>
            </div>
        </div>

        <!-- Recent Submissions Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-200">
                <h3 class="text-base sm:text-lg font-bold text-gray-900">
                    <i class="fas fa-clock text-blue-500 mr-2"></i>Recent Submissions
                </h3>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">Type</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Gender</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Age</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Education</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($recent_results && $recent_results->num_rows > 0): ?>
                            <?php while ($row = $recent_results->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm font-medium text-gray-900">
                                    #<?php echo $row['id']; ?>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-500 hidden sm:table-cell">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                        <?php echo ucwords(str_replace('_', ' ', $row['questionnaire_type'] ?? 'N/A')); ?>
                                    </span>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-500 hidden md:table-cell">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?php echo ucfirst(str_replace('_', ' ', $row['gender'] ?? 'N/A')); ?>
                                    </span>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-500 hidden lg:table-cell">
                                    <?php echo ucfirst(str_replace('_', '-', $row['age'] ?? 'N/A')); ?>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-500 hidden lg:table-cell">
                                    <?php echo ucfirst(str_replace('_', ' ', $row['education'] ?? 'N/A')); ?>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-gray-500">
                                    <span class="hidden sm:inline"><?php echo date('M j, Y H:i', strtotime($row['submission_time'])); ?></span>
                                    <span class="sm:hidden"><?php echo date('M j', strtotime($row['submission_time'])); ?></span>
                                </td>
                                <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm font-medium">
                                    <div class="flex flex-col sm:flex-row gap-1 sm:gap-2">
                                        <a href="view_response.php?id=<?php echo $row['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900">
                                            <i class="fas fa-eye mr-1"></i><span class="hidden sm:inline">View</span>
                                        </a>
                                        <a href="edit_response.php?id=<?php echo $row['id']; ?>" 
                                           class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-edit mr-1"></i><span class="hidden sm:inline">Edit</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-4 sm:px-6 py-8 sm:py-12 text-center text-gray-500">
                                    <div class="flex flex-col items-center">
                                        <i class="fas fa-inbox text-3xl sm:text-4xl text-gray-300 mb-3 sm:mb-4"></i>
                                        <h3 class="text-base sm:text-lg font-medium text-gray-900">No survey responses yet</h3>
                                        <p class="text-sm sm:text-base text-gray-500">Survey responses will appear here once submitted</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($recent_results && $recent_results->num_rows > 0): ?>
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-gray-200 text-center">
                <a href="view_responses.php" class="text-blue-600 hover:text-blue-800 font-medium text-sm sm:text-base">
                    View All Responses <i class="fas fa-arrow-right ml-1"></i>
                </a>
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
        
        // Auto-refresh every 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>

<?php if (isset($conn)) $conn->close(); ?>