<?php
/**
 * Dynamic Questionnaire Form Page
 * Generates forms based on questionnaire type
 */
session_start();

// Get questionnaire type from URL
$questionnaireType = isset($_GET['type']) ? $_GET['type'] : '';

// Load questionnaire definitions
$questionnaires = require 'questionnaire_definitions.php';

if (!isset($questionnaires[$questionnaireType])) {
    header('Location: /');
    exit;
}

$questionnaire = $questionnaires[$questionnaireType];

// Get selected questionnaires from POST (from index.html) or session
if (isset($_POST['selected_questionnaires'])) {
    $_SESSION['selected_questionnaires'] = $_POST['selected_questionnaires'];
    $_SESSION['session_id'] = $_POST['session_id'] ?? 'session_' . time() . '_' . bin2hex(random_bytes(4));
}

// Get from session or initialize
if (!isset($_SESSION['selected_questionnaires'])) {
    $_SESSION['selected_questionnaires'] = json_encode([$questionnaireType]);
}

$selectedQuestionnaires = json_decode($_SESSION['selected_questionnaires'], true);
$sessionId = $_SESSION['session_id'] ?? 'session_' . time() . '_' . bin2hex(random_bytes(4));
$currentIndex = array_search($questionnaireType, $selectedQuestionnaires);

// Store in session
if ($currentIndex === false) {
    $selectedQuestionnaires[] = $questionnaireType;
    $currentIndex = count($selectedQuestionnaires) - 1;
    $_SESSION['selected_questionnaires'] = json_encode($selectedQuestionnaires);
}
$_SESSION['session_id'] = $sessionId;
$_SESSION['current_questionnaire'] = $questionnaireType;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($questionnaire['name']); ?> Questionnaire - Survey System</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <!-- Custom Styles -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .glass-effect {
            backdrop-filter: blur(16px) saturate(180%);
            background-color: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.125);
        }
        
        .section-gradient {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .submit-gradient {
            background: #667eea;
        }
        
        .submit-gradient:hover {
            background: #5568d3;
        }
        
        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .custom-checkbox:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .custom-radio:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .error {
            border-color: #ef4444 !important;
            background-color: #fef2f2;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        .required {
            color: #ef4444;
        }
        
        #progressBar {
            transition: width 0.3s ease;
        }
        
        /* Success Notification Modal */
        .notification-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .notification-overlay.show {
            opacity: 1;
            visibility: visible;
        }
        
        .notification-modal {
            background: white;
            border-radius: 20px;
            padding: 0;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transform: scale(0.8) translateY(20px);
            transition: transform 0.3s ease;
            overflow: hidden;
        }
        
        .notification-overlay.show .notification-modal {
            transform: scale(1) translateY(0);
        }
        
        .notification-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }
        
        .notification-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: scaleIn 0.5s ease;
        }
        
        .notification-icon i {
            font-size: 40px;
            color: white;
        }
        
        @keyframes scaleIn {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .notification-body {
            padding: 30px;
            text-align: center;
        }
        
        .notification-title {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
        }
        
        .notification-message {
            font-size: 16px;
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        
        .notification-button {
            background: #667eea;
            color: white;
            padding: 12px 32px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
        }
        
        .notification-button:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
    </style>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#667eea',
                        secondary: '#764ba2',
                        accent: '#f093fb'
                    }
                }
            }
        }
    </script>
</head>

<body class="gradient-bg min-h-screen">
    
    <!-- Progress Bar -->
    <div class="fixed top-0 left-0 w-full h-1 bg-white bg-opacity-20 z-50">
        <div id="progressBar" class="h-full bg-primary" style="width: 0%"></div>
    </div>
    
    <div class="container mx-auto px-4 py-8 max-w-4xl">
        
        <!-- Back Button - link triggers fresh load on index, avoids selection-stuck issue -->
        <a href="/" class="inline-flex items-center gap-2 text-white hover:text-white/90 bg-white/20 hover:bg-white/30 backdrop-blur-sm px-4 py-3 rounded-xl font-medium transition-all duration-200 mb-6 shadow-lg border border-white/20 active:scale-95 touch-manipulation">
            <i class="fas fa-arrow-left flex-shrink-0"></i>
            <span class="hidden sm:inline">Back to questionnaire selection</span>
            <span class="sm:hidden">Back</span>
        </a>
        
        <!-- Header -->
        <div class="glass-effect rounded-3xl mb-8 overflow-hidden shadow-2xl hover-lift" data-aos="fade-up">
            <div class="section-gradient p-8 text-white text-center">
                <div class="mb-4">
                    <i class="fas fa-<?php echo $questionnaire['icon']; ?> text-5xl opacity-90"></i>
                </div>
                <h1 class="text-3xl md:text-4xl font-bold mb-2">
                    <?php echo htmlspecialchars($questionnaire['name']); ?> Questionnaire
                </h1>
                <p class="text-lg opacity-90">
                    <?php echo htmlspecialchars($questionnaire['description']); ?>
                </p>
            </div>
        </div>

        <!-- Survey Form -->
        <form id="surveyForm" class="space-y-8">
            <input type="hidden" name="questionnaire_type" value="<?php echo htmlspecialchars($questionnaireType); ?>">
            <input type="hidden" name="session_id" value="<?php echo htmlspecialchars($sessionId); ?>">
            
            <?php if ($questionnaireType !== 'government_officials'): ?>
            <!-- Enumerator Information Section (not shown for Government Officials) -->
            <div class="glass-effect rounded-3xl overflow-hidden shadow-xl hover-lift" data-aos="fade-up" data-aos-delay="50">
                <div class="bg-blue-500 p-6">
                    <div class="flex items-center text-white">
                        <div class="bg-white bg-opacity-20 rounded-full w-12 h-12 flex items-center justify-center mr-4">
                            <i class="fas fa-clipboard-user text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold">Enumerator Information</h2>
                            <p class="opacity-90">Survey team details</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-8 bg-white space-y-6">
                    <div class="space-y-4">
                        <label class="block text-lg font-semibold text-gray-800">
                            <i class="fas fa-user text-primary mr-2"></i>
                            Enumerator Name: <span class="required">*</span>
                        </label>
                        <input type="text" name="enumerator_name" placeholder="Enter enumerator's full name" required
                               class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200">
                    </div>
                </div>
            </div>
            <?php else: ?>
            <input type="hidden" name="enumerator_name" value="Government Official">
            <?php endif; ?>

            <?php if ($questionnaireType !== 'government_officials' && $questionnaireType !== 'pedestrians'): ?>
            <!-- Basic Information Section (not shown for Government Officials or Pedestrians - they have their own Respondent Profile) -->
            <div class="glass-effect rounded-3xl overflow-hidden shadow-xl hover-lift" data-aos="fade-up" data-aos-delay="100">
                <div class="section-gradient p-6">
                    <div class="flex items-center text-white">
                        <div class="bg-white bg-opacity-20 rounded-full w-12 h-12 flex items-center justify-center mr-4">
                            <span class="font-bold text-lg">I</span>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold">Basic Information</h2>
                            <p class="opacity-90">Tell us about yourself</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-8 bg-white space-y-8">
                    <!-- Gender -->
                    <div class="space-y-4">
                        <label class="block text-lg font-semibold text-gray-800">
                            <i class="fas fa-venus-mars text-primary mr-2"></i>
                            Gender:
                        </label>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="gender" value="male" class="custom-radio mr-3">
                                <span>Male</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="gender" value="female" class="custom-radio mr-3">
                                <span>Female</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="gender" value="other" class="custom-radio mr-3">
                                <span>Other</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="gender" value="prefer_not_say" class="custom-radio mr-3">
                                <span>Prefer not to say</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Age -->
                    <div class="space-y-4">
                        <label class="block text-lg font-semibold text-gray-800">
                            <i class="fas fa-birthday-cake text-primary mr-2"></i>
                            Age Group:
                        </label>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="below_18" class="custom-radio mr-3">
                                <span>Below 18</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="18_25" class="custom-radio mr-3">
                                <span>18-25</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="26_35" class="custom-radio mr-3">
                                <span>26-35</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="36_45" class="custom-radio mr-3">
                                <span>36-45</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="46_60" class="custom-radio mr-3">
                                <span>46-60</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="age" value="over_60" class="custom-radio mr-3">
                                <span>Over 60</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Education -->
                    <div class="space-y-4">
                        <label class="block text-lg font-semibold text-gray-800">
                            <i class="fas fa-graduation-cap text-primary mr-2"></i>
                            Education:
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="education" value="no_formal" class="custom-radio mr-3">
                                <span>No formal education</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="education" value="primary" class="custom-radio mr-3">
                                <span>Primary</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="education" value="secondary" class="custom-radio mr-3">
                                <span>Secondary</span>
                            </label>
                            <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                <input type="radio" name="education" value="university" class="custom-radio mr-3">
                                <span>University</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Questionnaire-Specific Sections -->
            <?php 
            $sectionNum = in_array($questionnaireType, ['government_officials', 'pedestrians']) ? 1 : 2;
            foreach ($questionnaire['sections'] as $section): 
            ?>
            <div class="glass-effect rounded-3xl overflow-hidden shadow-xl hover-lift" data-aos="fade-up" data-aos-delay="<?php echo $sectionNum * 50; ?>">
                <div class="section-gradient p-6">
                    <div class="flex items-center text-white">
                        <div class="bg-white bg-opacity-20 rounded-full w-12 h-12 flex items-center justify-center mr-4">
                            <span class="font-bold text-lg"><?php echo $sectionNum; ?></span>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($section['title']); ?></h2>
                        </div>
                    </div>
                </div>
                
                <div class="p-8 bg-white space-y-8">
                    <?php foreach ($section['questions'] as $qIndex => $question): ?>
                    <div class="space-y-4 question-field" data-question-id="<?php echo htmlspecialchars($question['id']); ?>">
                        <label class="block text-lg font-semibold text-gray-800">
                            <?php if ($question['required']): ?>
                                <span class="required">*</span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($question['question']); ?>
                        </label>
                        
                        <?php 
                        $has_other_option = false;
                        $other_option_value = '';
                        if (in_array($question['type'], ['radio', 'checkbox']) && !empty($question['options'])) {
                            foreach ($question['options'] as $opt) {
                                if (stripos($opt, 'Other') !== false) {
                                    $has_other_option = true;
                                    $other_option_value = $opt;
                                    break;
                                }
                            }
                        }
                        ?>
                        <?php if ($question['type'] === 'radio'): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($question['options'] as $option): ?>
                                <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                    <input type="radio" name="<?php echo htmlspecialchars($question['id']); ?>" 
                                           value="<?php echo htmlspecialchars($option); ?>" 
                                           <?php echo $question['required'] ? 'required' : ''; ?>
                                           class="custom-radio mr-3" data-other-option="<?php echo $has_other_option && $option === $other_option_value ? '1' : '0'; ?>">
                                    <span><?php echo htmlspecialchars($option); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($has_other_option): ?>
                            <div class="mt-3 other-specify-wrap" id="other-specify-<?php echo htmlspecialchars($question['id']); ?>" style="display:none;">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Please specify:</label>
                                <input type="text" name="<?php echo htmlspecialchars($question['id']); ?>_other" 
                                       placeholder="Please specify" 
                                       class="w-full p-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200 other-specify-input">
                            </div>
                            <?php endif; ?>
                        
                        <?php elseif ($question['type'] === 'checkbox'): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <?php foreach ($question['options'] as $option): ?>
                                <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-primary hover:bg-opacity-10 transition-all duration-200">
                                    <input type="checkbox" name="<?php echo htmlspecialchars($question['id']); ?>[]" 
                                           value="<?php echo htmlspecialchars($option); ?>"
                                           <?php if (isset($question['max_selections'])): ?>
                                           data-max="<?php echo $question['max_selections']; ?>"
                                           <?php endif; ?>
                                           class="custom-checkbox mr-3" data-other-option="<?php echo $has_other_option && $option === $other_option_value ? '1' : '0'; ?>">
                                    <span><?php echo htmlspecialchars($option); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($has_other_option): ?>
                            <div class="mt-3 other-specify-wrap" id="other-specify-<?php echo htmlspecialchars($question['id']); ?>" style="display:none;">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Please specify:</label>
                                <input type="text" name="<?php echo htmlspecialchars($question['id']); ?>_other" 
                                       placeholder="Please specify" 
                                       class="w-full p-3 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200 other-specify-input">
                            </div>
                            <?php endif; ?>
                            <?php if (isset($question['max_selections'])): ?>
                            <p class="text-sm text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>
                                Please select up to <?php echo $question['max_selections']; ?> options
                            </p>
                            <?php endif; ?>
                        
                        <?php elseif ($question['type'] === 'textarea'): ?>
                            <textarea name="<?php echo htmlspecialchars($question['id']); ?>" 
                                      rows="4"
                                      placeholder="<?php echo htmlspecialchars($question['placeholder'] ?? ''); ?>"
                                      <?php echo $question['required'] ? 'required' : ''; ?>
                                      class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200"></textarea>
                        
                        <?php elseif ($question['type'] === 'text'): ?>
                            <input type="text" name="<?php echo htmlspecialchars($question['id']); ?>" 
                                   placeholder="<?php echo htmlspecialchars($question['placeholder'] ?? ''); ?>"
                                   <?php echo $question['required'] ? 'required' : ''; ?>
                                   class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200">
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php 
            $sectionNum++;
            endforeach; 
            ?>
            
            <!-- Location Section (near bottom, before submit) -->
            <div class="glass-effect rounded-3xl overflow-hidden shadow-xl hover-lift" data-aos="fade-up">
                <div class="bg-emerald-600 p-6">
                    <div class="flex items-center text-white">
                        <div class="bg-white bg-opacity-20 rounded-full w-12 h-12 flex items-center justify-center mr-4">
                            <i class="fas fa-map-marker-alt text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold">Survey Location</h2>
                            <p class="opacity-90">Where was this questionnaire completed?</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-8 bg-white space-y-6">
                    <!-- Manual Location (Landmark/Address) -->
                    <div class="bg-blue-50 p-6 rounded-xl border border-blue-100">
                        <label class="block text-lg font-semibold text-gray-800 mb-3">
                            <i class="fas fa-map-pin text-blue-600 mr-2"></i>
                            Location (Landmark or Address)
                        </label>
                        <input type="text" name="survey_location" 
                               placeholder="e.g., Westlands Shopping Mall, Kenneth Matiba Road near Bus Stop, University of Nairobi"
                               class="w-full p-4 border-2 border-gray-200 rounded-xl focus:border-primary focus:outline-none transition-colors duration-200">
                        <p class="text-sm text-gray-600 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Provide a recognizable landmark, building, or area name
                        </p>
                    </div>
                    
                    <!-- GPS Section -->
                    <div class="bg-emerald-50 p-6 rounded-xl border border-emerald-100">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
                            <h4 class="text-lg font-semibold text-gray-800">
                                <i class="fas fa-crosshairs text-emerald-600 mr-2"></i>
                                GPS Coordinates (Optional)
                            </h4>
                            <button type="button" id="getLocationBtn" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-medium transition-all duration-200 shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                                <i class="fas fa-location-crosshairs"></i>
                                <span>Get My Location</span>
                            </button>
                        </div>
                        
                        <!-- Manual coordinates -->
                        <div class="mb-4 p-4 bg-white rounded-xl border border-emerald-100">
                            <button type="button" id="toggleManualGPS" class="text-emerald-700 hover:text-emerald-800 font-medium text-sm flex items-center gap-2 mb-3">
                                <i class="fas fa-keyboard"></i>
                                <span id="toggleManualText">Enter coordinates manually</span>
                            </button>
                            <div id="manualGPSInputs" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Latitude</label>
                                    <input type="number" step="any" id="manualLatitude" placeholder="e.g., -1.2921" 
                                           class="w-full p-3 border-2 border-gray-200 rounded-xl focus:border-emerald-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Longitude</label>
                                    <input type="number" step="any" id="manualLongitude" placeholder="e.g., 36.8219" 
                                           class="w-full p-3 border-2 border-gray-200 rounded-xl focus:border-emerald-500 focus:outline-none">
                                </div>
                                <button type="button" id="useManualCoords" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-sm font-medium col-span-full sm:col-span-1">
                                    Use These Coordinates
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <input type="hidden" name="latitude" id="latitude">
                            <input type="hidden" name="longitude" id="longitude">
                            <input type="hidden" name="location_accuracy" id="locationAccuracy">
                            <input type="hidden" name="location_method" value="manual" id="locationMethod">
                            
                            <div class="bg-white p-4 rounded-xl border border-emerald-100">
                                <label class="block text-sm font-medium text-gray-600 mb-1">Latitude</label>
                                <div id="latitudeDisplay" class="text-gray-500 font-mono">Not captured</div>
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-emerald-100">
                                <label class="block text-sm font-medium text-gray-600 mb-1">Longitude</label>
                                <div id="longitudeDisplay" class="text-gray-500 font-mono">Not captured</div>
                            </div>
                        </div>
                        <p id="locationStatus" class="text-sm mt-3"></p>
                    </div>
                    
                    <!-- Privacy notice -->
                    <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl border border-gray-200">
                        <i class="fas fa-shield-alt text-gray-500 mt-1"></i>
                        <p class="text-sm text-gray-600">
                            <strong>Privacy:</strong> Location data is used solely for research to understand geographic patterns. All information is kept confidential.
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="glass-effect rounded-3xl overflow-hidden shadow-xl p-8" data-aos="fade-up">
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <button type="submit" class="submit-gradient text-white px-8 py-4 rounded-xl font-semibold text-lg hover:shadow-2xl transition-all duration-300 hover:scale-105">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Submit Questionnaire
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Success Notification Modal -->
    <div id="successNotification" class="notification-overlay">
        <div class="notification-modal">
            <div class="notification-header">
                <div class="notification-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2 style="font-size: 28px; font-weight: 700; margin: 0;">Success!</h2>
            </div>
            <div class="notification-body">
                <p class="notification-title">Questionnaire Submitted</p>
                <p class="notification-message">
                    Thank you for your participation! Your questionnaire has been submitted successfully. Your responses are valuable for our research.
                </p>
                <button class="notification-button" onclick="closeNotification()">
                    <i class="fas fa-home mr-2"></i>Return to Home
                </button>
            </div>
        </div>
    </div>

    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });
        
        // Progress bar
        function updateProgress() {
            const form = document.getElementById('surveyForm');
            const fields = form.querySelectorAll('input[required], textarea[required]');
            const filled = Array.from(fields).filter(f => {
                if (f.type === 'radio' || f.type === 'checkbox') {
                    return form.querySelector(`input[name="${f.name}"]:checked`);
                }
                return f.value.trim() !== '';
            }).length;
            const progress = (filled / fields.length) * 100;
            document.getElementById('progressBar').style.width = progress + '%';
        }
        
        document.getElementById('surveyForm').addEventListener('input', updateProgress);
        document.getElementById('surveyForm').addEventListener('change', updateProgress);
        
        // Checkbox max selection limit
        document.querySelectorAll('input[type="checkbox"][data-max]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const max = parseInt(this.getAttribute('data-max'));
                const name = this.name;
                const checked = document.querySelectorAll(`input[name="${name}"]:checked`);
                if (checked.length > max) {
                    this.checked = false;
                    alert(`Please select no more than ${max} options.`);
                }
            });
        });
        
        // Other (specify) – show/hide text input when Other is selected
        document.querySelectorAll('.other-specify-wrap').forEach(function(wrap) {
            const id = wrap.id.replace('other-specify-', '');
            const otherInput = wrap.querySelector('.other-specify-input');
            const questionField = wrap.closest('.question-field');
            if (!questionField || !otherInput) return;
            const radios = questionField.querySelectorAll('input[type="radio"][data-other-option="1"]');
            const checkboxes = questionField.querySelectorAll('input[type="checkbox"][data-other-option="1"]');
            function toggleOtherSpecify() {
                let show = false;
                if (radios.length) {
                    show = questionField.querySelector('input[type="radio"][name="' + id + '"]:checked')?.getAttribute('data-other-option') === '1';
                } else if (checkboxes.length) {
                    show = questionField.querySelector('input[type="checkbox"][data-other-option="1"]:checked') !== null;
                }
                wrap.style.display = show ? 'block' : 'none';
                otherInput.removeAttribute('required');
                if (show) otherInput.setAttribute('required', 'required');
                if (!show) otherInput.value = '';
            }
            questionField.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function(inp) {
                inp.addEventListener('change', toggleOtherSpecify);
            });
            toggleOtherSpecify();
        });
        
        // Location: Get current position
        const getLocationBtn = document.getElementById('getLocationBtn');
        const locationStatus = document.getElementById('locationStatus');
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const accuracyInput = document.getElementById('locationAccuracy');
        const methodInput = document.getElementById('locationMethod');
        const latitudeDisplay = document.getElementById('latitudeDisplay');
        const longitudeDisplay = document.getElementById('longitudeDisplay');
        
        if (getLocationBtn) {
            getLocationBtn.addEventListener('click', function() {
                if (!navigator.geolocation) {
                    locationStatus.textContent = 'Geolocation is not supported by this browser.';
                    locationStatus.className = 'text-sm text-red-600 mt-3';
                    return;
                }
                const originalHtml = getLocationBtn.innerHTML;
                getLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';
                getLocationBtn.disabled = true;
                locationStatus.textContent = 'Requesting location permission...';
                locationStatus.className = 'text-sm text-blue-600 mt-3';
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        latitudeInput.value = lat;
                        longitudeInput.value = lng;
                        accuracyInput.value = accuracy;
                        methodInput.value = 'gps';
                        latitudeDisplay.textContent = lat.toFixed(6);
                        longitudeDisplay.textContent = lng.toFixed(6);
                        latitudeDisplay.className = 'text-emerald-700 font-mono font-medium';
                        longitudeDisplay.className = 'text-emerald-700 font-mono font-medium';
                        locationStatus.innerHTML = '<i class="fas fa-check-circle text-emerald-600 mr-1"></i>Location captured (±' + Math.round(accuracy) + 'm accuracy)';
                        locationStatus.className = 'text-sm text-emerald-600 mt-3';
                        getLocationBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Location captured';
                        getLocationBtn.disabled = false;
                        getLocationBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
                        getLocationBtn.classList.add('bg-emerald-500');
                    },
                    function(error) {
                        let msg = 'Unable to get location. ';
                        if (error.code === 1) msg += 'Permission denied.';
                        else if (error.code === 2) msg += 'Location unavailable.';
                        else if (error.code === 3) msg += 'Request timed out.';
                        locationStatus.textContent = msg;
                        locationStatus.className = 'text-sm text-red-600 mt-3';
                        getLocationBtn.innerHTML = originalHtml;
                        getLocationBtn.disabled = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            });
        }
        
        // Location: Toggle manual GPS inputs
        const toggleManualGPS = document.getElementById('toggleManualGPS');
        const manualGPSInputs = document.getElementById('manualGPSInputs');
        const toggleManualText = document.getElementById('toggleManualText');
        if (toggleManualGPS && manualGPSInputs) {
            toggleManualGPS.addEventListener('click', function() {
                const isHidden = manualGPSInputs.classList.contains('hidden');
                manualGPSInputs.classList.toggle('hidden');
                toggleManualText.textContent = isHidden ? 'Hide manual input' : 'Enter coordinates manually';
            });
        }
        
        // Location: Use manual coordinates
        const useManualCoords = document.getElementById('useManualCoords');
        const manualLatitude = document.getElementById('manualLatitude');
        const manualLongitude = document.getElementById('manualLongitude');
        if (useManualCoords && manualLatitude && manualLongitude) {
            useManualCoords.addEventListener('click', function() {
                const lat = parseFloat(manualLatitude.value);
                const lng = parseFloat(manualLongitude.value);
                if (isNaN(lat) || isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                    locationStatus.textContent = 'Please enter valid coordinates (lat: -90 to 90, lng: -180 to 180).';
                    locationStatus.className = 'text-sm text-red-600 mt-3';
                    return;
                }
                latitudeInput.value = lat;
                longitudeInput.value = lng;
                accuracyInput.value = '';
                methodInput.value = 'manual';
                latitudeDisplay.textContent = lat.toFixed(6);
                longitudeDisplay.textContent = lng.toFixed(6);
                latitudeDisplay.className = 'text-emerald-700 font-mono font-medium';
                longitudeDisplay.className = 'text-emerald-700 font-mono font-medium';
                locationStatus.innerHTML = '<i class="fas fa-check-circle text-emerald-600 mr-1"></i>Manual coordinates set';
                locationStatus.className = 'text-sm text-emerald-600 mt-3';
            });
        }
        
        // Form submission
        document.getElementById('surveyForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
            
            try {
                const response = await fetch('submit_survey.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    // Clear session storage and show success
                    sessionStorage.removeItem('selectedQuestionnaires');
                    sessionStorage.removeItem('currentQuestionnaireIndex');
                    sessionStorage.removeItem('sessionId');
                    showSuccessNotification();
                } else {
                    alert('Error: ' + (result.message || 'Failed to submit. Please try again.'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
        
        updateProgress();
        
        // Success notification functions
        function showSuccessNotification() {
            const notification = document.getElementById('successNotification');
            notification.classList.add('show');
        }
        
        function closeNotification() {
            const notification = document.getElementById('successNotification');
            notification.classList.remove('show');
            setTimeout(() => {
                window.location.href = '/';
            }, 300);
        }
        
        // Close on overlay click
        document.getElementById('successNotification').addEventListener('click', function(e) {
            if (e.target === this) {
                closeNotification();
            }
        });
    </script>
</body>
</html>

