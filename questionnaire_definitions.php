<?php
/**
 * Questionnaire Definitions
 * Defines the structure for each questionnaire type
 */

return [
    'drivers' => [
        'name' => 'Drivers',
        'description' => 'Driver Questionnaire – Kenneth Matiba Road (Private, PSV/Matatu, Taxi/E-hailing, Delivery)',
        'icon' => 'fa-car',
        'sections' => [
            [
                'title' => 'Driver Profile',
                'questions' => [
                    [
                        'id' => 'driver_type',
                        'question' => 'What type of driver are you? (select one)',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Private vehicle',
                            'PSV/Matatu',
                            'Taxi/E-hailing',
                            'Delivery/Commercial'
                        ]
                    ],
                    [
                        'id' => 'road_usage_frequency',
                        'question' => 'How often do you use this road?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Daily',
                            'Several times per week',
                            'Weekly',
                            'Rarely'
                        ]
                    ],
                    [
                        'id' => 'usage_times',
                        'question' => 'At what times do you most frequently use Kenneth Matiba Road?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Morning peak',
                            'Midday',
                            'Evening peak',
                            'Night'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Interface with Pedestrian Facilities',
                'questions' => [
                    [
                        'id' => 'pedestrian_zones_clarity',
                        'question' => 'How clear are pedestrian zones (sidewalks, crossings, kerb lines) to you as a driver?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very clear',
                            'Clear',
                            'Neutral',
                            'Unclear',
                            'Very unclear'
                        ]
                    ],
                    [
                        'id' => 'obstructions_frequency',
                        'question' => 'How often do obstructions spill into the carriageway (stalls, double parking, loading)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Safety and Operations',
                'questions' => [
                    [
                        'id' => 'street_lighting_adequacy',
                        'question' => 'How adequate is street lighting for seeing pedestrians at night?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very adequate',
                            'Adequate',
                            'Fair',
                            'Inadequate',
                            'Very inadequate'
                        ]
                    ],
                    [
                        'id' => 'conflict_points_frequency',
                        'question' => 'How frequently do conflict points with pedestrians occur (driveways, bus stops, loading bays)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'yield_to_pedestrians',
                        'question' => 'How often do you yield to pedestrians at designated crossings?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'enforcement_visibility',
                        'question' => 'How visible/effective is enforcement related to speed, parking and loading?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Behaviour and Culture',
                'questions' => [
                    [
                        'id' => 'driver_distractions',
                        'question' => 'How frequently do you observe driver distractions (e.g., phone use) among other drivers?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'pedestrian_compliance',
                        'question' => 'How often do pedestrians comply with rules (using crosswalks, waiting for signals)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Priorities and Suggestions',
                'questions' => [
                    [
                        'id' => 'improvements_priority',
                        'question' => 'Which changes would most improve safety and operations here? (tick up to three)',
                        'type' => 'checkbox',
                        'required' => false,
                        'max_selections' => 3,
                        'options' => [
                            'Clearer crossings/signals',
                            'Better lighting',
                            'Traffic calming',
                            'Dedicated loading bays',
                            'Stronger enforcement',
                            'Vendor management',
                            'Parking management',
                            'Other (specify) ____'
                        ]
                    ],
                    [
                        'id' => 'conflict_locations',
                        'question' => 'Please list the top two locations with frequent pedestrian–vehicle conflicts:',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'single_improvement',
                        'question' => 'What single change would most improve safety for pedestrians and drivers along this road?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ]
                ]
            ]
        ]
    ],
    
    'pedestrians' => [
        'name' => 'Pedestrians',
        'description' => 'Pedestrian Walkability Survey',
        'icon' => 'fa-walking',
        'sections' => [
            [
                'title' => 'Respondent Profile',
                'questions' => [
                    [
                        'id' => 'gender',
                        'question' => 'What is your gender? (select one)',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Male',
                            'Female',
                            'Prefer not to say'
                        ]
                    ],
                    [
                        'id' => 'age_group',
                        'question' => 'What is your age group? (select one)',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Under 18',
                            '18–35',
                            '36–50',
                            'Over 50'
                        ]
                    ],
                    [
                        'id' => 'mobility_challenges',
                        'question' => 'Do you have any mobility challenges (e.g., wheelchair, cane, visual or hearing impairment)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Yes',
                            'No'
                        ]
                    ],
                    [
                        'id' => 'road_usage_frequency',
                        'question' => 'How often do you use Kenneth Matiba Road as a pedestrian?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Daily',
                            'Several times per week',
                            'Weekly',
                            'Rarely'
                        ]
                    ],
                    [
                        'id' => 'main_purpose',
                        'question' => 'What is your main purpose for being on this road today?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Work',
                            'School',
                            'Shopping/errands',
                            'Transit/connecting to buses',
                            'Leisure/recreation',
                            'Other (specify) ____'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Condition and Adequacy of Pedestrian Facilities',
                'questions' => [
                    [
                        'id' => 'sidewalk_width_rating',
                        'question' => 'How would you rate the sidewalk width along this road segment?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Excellent',
                            'Good',
                            'Fair',
                            'Poor',
                            'Very poor'
                        ]
                    ],
                    [
                        'id' => 'sidewalk_continuity',
                        'question' => 'How continuous are the sidewalks (few gaps/obstacles)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Fully continuous',
                            'Mostly continuous',
                            'Moderately continuous',
                            'Slightly continuous',
                            'Not continuous'
                        ]
                    ],
                    [
                        'id' => 'sidewalk_maintenance',
                        'question' => 'How would you rate the maintenance of sidewalks (cleanliness, potholes, drainage)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very well maintained',
                            'Well maintained',
                            'Moderately maintained',
                            'Poorly maintained',
                            'Very poorly maintained'
                        ]
                    ],
                    [
                        'id' => 'disability_accessibility',
                        'question' => 'How accessible are sidewalks and crossings for people with disabilities (ramps, tactile paving)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very accessible',
                            'Accessible',
                            'Neutral',
                            'Inaccessible',
                            'Very inaccessible'
                        ]
                    ],
                    [
                        'id' => 'sidewalk_blockages',
                        'question' => 'How often do you encounter sidewalk blockages (vendors, parked vehicles, poles, construction)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'amenities_adequacy',
                        'question' => 'How adequate are amenities for pedestrians (benches, shade, trees)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very adequate',
                            'Adequate',
                            'Fair',
                            'Inadequate',
                            'Very inadequate'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Safety and Security',
                'questions' => [
                    [
                        'id' => 'daytime_safety',
                        'question' => 'How safe do you feel walking here during daytime?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very safe',
                            'Safe',
                            'Neutral',
                            'Unsafe',
                            'Very unsafe'
                        ]
                    ],
                    [
                        'id' => 'night_safety',
                        'question' => 'How safe do you feel walking here at night?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very safe',
                            'Safe',
                            'Neutral',
                            'Unsafe',
                            'Very unsafe'
                        ]
                    ],
                    [
                        'id' => 'street_lighting',
                        'question' => 'How adequate is street lighting for pedestrian visibility and safety?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very adequate',
                            'Adequate',
                            'Fair',
                            'Inadequate',
                            'Very inadequate'
                        ]
                    ],
                    [
                        'id' => 'crime_harassment_frequency',
                        'question' => 'How frequently do you experience/witness crime or harassment along this road?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'enforcement_cctv_presence',
                        'question' => 'How often do you notice visible enforcement or CCTV presence?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'environmental_factors_impact',
                        'question' => 'To what extent do environmental factors (noise, air pollution) affect your walking comfort?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Not at all',
                            'Slightly',
                            'Moderately',
                            'Significantly',
                            'Extremely'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Crossings and User Behaviour',
                'questions' => [
                    [
                        'id' => 'driver_yield',
                        'question' => 'How often do drivers yield to pedestrians at crossings?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'crosswalk_usage',
                        'question' => 'How often do you use designated crosswalks when crossing?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'distracted_driving_observation',
                        'question' => 'How frequently do you observe distracted driving (e.g., phone use by drivers)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'mutual_respect',
                        'question' => 'How would you describe mutual respect between drivers and pedestrians?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very respectful',
                            'Respectful',
                            'Neutral',
                            'Disrespectful',
                            'Very disrespectful'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Priorities and Suggestions',
                'questions' => [
                    [
                        'id' => 'improvements_priority',
                        'question' => 'Which improvements would most improve pedestrian experience here? (tick up to three)',
                        'type' => 'checkbox',
                        'required' => false,
                        'max_selections' => 3,
                        'options' => [
                            'Wider sidewalks',
                            'Safer signalized crossings',
                            'Tactile paving/ramps',
                            'Better lighting',
                            'Designated vendor areas',
                            'Traffic calming (e.g., speed humps)',
                            'Benches/shade/trees',
                            'Other (specify) ____'
                        ]
                    ],
                    [
                        'id' => 'additional_comments',
                        'question' => 'Any additional comments or suggestions:',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ]
                ]
            ]
        ]
    ],
    
    'vendors' => [
        'name' => 'Vendors',
        'description' => 'Street Vendor Questionnaire',
        'icon' => 'fa-store',
        'sections' => [
            [
                'title' => 'Vendor Profile',
                'questions' => [
                    [
                        'id' => 'vendor_type',
                        'question' => 'What type of vendor are you? (select one)',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Fixed stall',
                            'Mobile',
                            'Hawker'
                        ]
                    ],
                    [
                        'id' => 'trading_location',
                        'question' => 'Where exactly is your trading location/segment?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'operating_hours',
                        'question' => 'What are your usual operating hours?',
                        'type' => 'checkbox',
                        'required' => false,
                        'options' => [
                            'Morning',
                            'Midday',
                            'Evening',
                            'Night',
                            'Throughout the day'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Space and Access',
                'questions' => [
                    [
                        'id' => 'designated_space',
                        'question' => 'Do you have a designated trading space allocated by the authorities?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Yes',
                            'No'
                        ]
                    ],
                    [
                        'id' => 'space_sufficiency',
                        'question' => 'If you have a designated space, is it sufficient without blocking sidewalks?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very Sufficient',
                            'Sufficient',
                            'Fairly Sufficient',
                            'Not Sufficient',
                            'Very Insufficient'
                        ]
                    ],
                    [
                        'id' => 'customer_access',
                        'question' => 'How easy is it for customers to reach your stall without stepping into the carriageway?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very easy',
                            'Easy',
                            'Neutral',
                            'Hard',
                            'Very hard'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Safety and Services',
                'questions' => [
                    [
                        'id' => 'street_lighting',
                        'question' => 'How adequate is street lighting near your stall/area of operation?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very adequate',
                            'Adequate',
                            'Fair',
                            'Inadequate',
                            'Very inadequate'
                        ]
                    ],
                    [
                        'id' => 'crime_harassment_frequency',
                        'question' => 'How frequently do you experience crime or harassment risks?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'enforcement_fairness',
                        'question' => 'How fair and consistent is enforcement (police/county inspectorate) towards vendors?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very fair and consistent',
                            'Fair and consistent',
                            'Neutral',
                            'Unfair or inconsistent',
                            'Very unfair or very inconsistent'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Conflicts and Improvements',
                'questions' => [
                    [
                        'id' => 'conflicts_pedestrians',
                        'question' => 'How frequently do you experience conflicts with pedestrians (space, flow)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'conflicts_vehicles',
                        'question' => 'How frequently do you experience conflicts with vehicles (loading, parking)?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Never',
                            'Rarely',
                            'Sometimes',
                            'Often',
                            'Always'
                        ]
                    ],
                    [
                        'id' => 'improvements_priority',
                        'question' => 'Which improvements would help you trade safely without blocking walking space? (tick up to three)',
                        'type' => 'checkbox',
                        'required' => false,
                        'max_selections' => 3,
                        'options' => [
                            'Designated vendor areas/market bays',
                            'Better waste management',
                            'Improved lighting',
                            'Benches/shade',
                            'Loading or collection time slots',
                            'Clear sidewalk markings/kerbs',
                            'Other (specify) ____'
                        ]
                    ],
                    [
                        'id' => 'additional_comments',
                        'question' => 'Any additional comments or suggestions:',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ]
                ]
            ]
        ]
    ],
    
    'government_officials' => [
        'name' => 'Government Officials',
        'description' => 'Government Officials Questionnaire',
        'icon' => 'fa-building',
        'sections' => [
            [
                'title' => 'Institutional Profile',
                'questions' => [
                    [
                        'id' => 'institution_department',
                        'question' => 'Which institution/department do you represent?',
                        'type' => 'text',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'role_designation',
                        'question' => 'What is your role/designation?',
                        'type' => 'text',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'role_relation_pedestrian',
                        'question' => 'How directly does your role relate to pedestrian facilities on this corridor?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very directly',
                            'Directly',
                            'Indirectly',
                            'Not directly'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Diagnostic Ratings (Please rate each item)',
                'questions' => [
                    [
                        'id' => 'facilities_condition',
                        'question' => 'What is the overall condition of pedestrian facilities on Kenneth Matiba Road?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Excellent',
                            'Good',
                            'Fair',
                            'Poor',
                            'Very poor'
                        ]
                    ],
                    [
                        'id' => 'facilities_adequacy_peak',
                        'question' => 'What is the adequacy of facilities for peak pedestrian volumes?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very adequate',
                            'Adequate',
                            'Fair',
                            'Inadequate',
                            'Very inadequate'
                        ]
                    ],
                    [
                        'id' => 'lighting_effectiveness',
                        'question' => 'How effective is the night-time lighting for pedestrian safety?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very effective',
                            'Effective',
                            'Neutral',
                            'Ineffective',
                            'Very ineffective'
                        ]
                    ],
                    [
                        'id' => 'enforcement_effectiveness',
                        'question' => 'How effective is the enforcement (police/county) on speed, parking and sidewalk encroachment?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very effective',
                            'Effective',
                            'Neutral',
                            'Ineffective',
                            'Very ineffective'
                        ]
                    ],
                    [
                        'id' => 'traffic_risk_contribution',
                        'question' => 'What is the contribution of traffic risk factors (speed, inadequate crossings) to pedestrian risk?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Not at all',
                            'Slightly',
                            'Moderately',
                            'Significantly',
                            'Extremely'
                        ]
                    ],
                    [
                        'id' => 'driver_compliance',
                        'question' => 'How compliant are drivers at pedestrian crossings?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Always',
                            'Often',
                            'Sometimes',
                            'Rarely',
                            'Never'
                        ]
                    ],
                    [
                        'id' => 'enforcement_impact',
                        'question' => 'What is the impact of enforcement on user behaviour along this road?',
                        'type' => 'radio',
                        'required' => true,
                        'options' => [
                            'Very strong',
                            'Strong',
                            'Moderate',
                            'Little',
                            'None'
                        ]
                    ]
                ]
            ],
            [
                'title' => 'Open-Ended Inputs',
                'questions' => [
                    [
                        'id' => 'challenges_sidewalks_crossings',
                        'question' => 'What are the key challenges with sidewalks and crossings, especially for vulnerable users?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'binding_constraints',
                        'question' => 'What are the binding constraints to improving pedestrian facilities?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'priority_interventions',
                        'question' => 'What priority interventions do you recommend?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'implementation_risks',
                        'question' => 'What implementation risks do you foresee and how would you mitigate them?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ],
                    [
                        'id' => 'quick_win_actions',
                        'question' => 'What quick-win actions (≤6 months) and longer-term measures would you propose?',
                        'type' => 'textarea',
                        'required' => false,
                        'placeholder' => ''
                    ]
                ]
            ]
        ]
    ]
];

