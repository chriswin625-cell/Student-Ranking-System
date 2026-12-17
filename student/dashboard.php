<?php
/**
 * Student Dashboard - Ranks, Subject Marks, and Performance Analysis
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Student Dashboard";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dsa_engine.php';

requireRole('student');

$currentUser = currentUser();
$studentProfile = $currentUser['profile'];

if (!$studentProfile) {
    die("Student profile not found. Please contact administrator.");
}

$studentId = (int)$studentProfile['id'];
$analysis = DsaRankEngine::getStudentAnalysis($studentId);

if (!$analysis || empty($analysis['student'])) {
    // If no marks have been entered yet for this student
    $studentData = [
        'overall_rank' => 'N/A',
        'class_rank' => 'N/A',
        'total_marks' => 0,
        'total_max_marks' => 0,
        'percentage' => 0,
        'percentile' => 0,
        'tier' => 'Pending Marks',
        'subjects' => []
    ];
    $classStats = null;
    $subjectAnalysis = [];
} else {
    $studentData = $analysis['student'];
    $classStats = $analysis['class_stats'];
    $subjectAnalysis = $analysis['subject_analysis'];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, <?= clean($currentUser['name']) ?></h1>
        <p class="page-subtitle">
            Roll Number: <strong><?= clean($studentProfile['roll_no']) ?></strong> &bull; 
            Class: <strong><?= clean($studentProfile['class_name'] . ' (' . $studentProfile['section'] . ')') ?></strong> &bull; 
            Academic Year: <strong>2026-2027</strong>
        </p>
    </div>
    <div>
        <a href="change_password.php" class="btn btn-secondary btn-sm">🔒 Change Password</a>
    </div>
</div>

<!-- KPI Metrics Grid (Calculated by C++ DSA Ranking Engine) -->
<div class="metrics-grid">
    <div class="metric-card accent-rank">
        <div class="metric-label">Overall Rank</div>
        <div class="metric-value">#<?= clean($studentData['overall_rank']) ?></div>
        <div class="metric-sub">Across all batches (DSA Max-Heap)</div>
    </div>

    <div class="metric-card accent-percentage">
        <div class="metric-label">Class Rank</div>
        <div class="metric-value">#<?= clean($studentData['class_rank']) ?></div>
        <div class="metric-sub">In Class <?= clean($studentProfile['class_name']) ?></div>
    </div>

    <div class="metric-card accent-percentile">
        <div class="metric-label">Overall Percentage</div>
        <div class="metric-value"><?= number_format($studentData['percentage'], 2) ?>%</div>
        <div class="metric-sub"><?= number_format($studentData['total_marks'], 2) ?> / <?= number_format($studentData['total_max_marks'], 2) ?> Marks</div>
    </div>

    <div class="metric-card accent-tier">
        <div class="metric-label">Percentile & Standing</div>
        <div class="metric-value"><?= number_format($studentData['percentile'], 1) ?>th</div>
        <div class="metric-sub">
            <span class="badge badge-<?= $studentData['percentage'] >= 75 ? 'success' : ($studentData['percentage'] >= 60 ? 'primary' : 'warning') ?>">
                <?= clean($studentData['tier']) ?>
            </span>
        </div>
    </div>
</div>

<!-- Marks Breakdown & Teacher Info Table -->
<div class="card">
    <div class="card-title">
        <span>📋 Subject Marks &amp; Teacher Details</span>
        <span class="card-header-action" style="font-size: 0.8rem; color: #64748b;">
            * Marks entered &amp; verified by respective subject faculty
        </span>
    </div>

    <?php if (empty($subjectAnalysis)): ?>
        <p style="color: #64748b; padding: 1rem 0;">No marks have been recorded for your account yet. Check back once your teachers enter marks.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Marks Obtained</th>
                        <th>Max Marks</th>
                        <th>Percentage</th>
                        <th>Entered By Faculty</th>
                        <th>Class Standing</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjectAnalysis as $sub): ?>
                        <tr>
                            <td><strong><?= clean($sub['code']) ?></strong></td>
                            <td><?= clean($sub['name']) ?></td>
                            <td><strong style="font-size: 1.05rem;"><?= number_format($sub['marks'], 2) ?></strong></td>
                            <td><?= number_format($sub['max_marks'], 2) ?></td>
                            <td>
                                <span class="badge badge-<?= $sub['percentage'] >= 75 ? 'success' : ($sub['percentage'] >= 40 ? 'primary' : 'danger') ?>">
                                    <?= number_format($sub['percentage'], 2) ?>%
                                </span>
                            </td>
                            <td>
                                <span class="teacher-tag">
                                    👨‍🏫 <?= clean($sub['teacher']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($sub['difference'] >= 0): ?>
                                    <span style="color: var(--success); font-weight: 600; font-size: 0.85rem;">
                                        ▲ +<?= number_format($sub['difference'], 2) ?> vs Class Avg
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--danger); font-weight: 600; font-size: 0.85rem;">
                                        ▼ <?= number_format($sub['difference'], 2) ?> vs Class Avg
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
    
    <!-- Class-wise Analysis Card -->
    <div class="card">
        <div class="card-title">
            <span>📊 Class-wise Comparative Analysis</span>
        </div>

        <?php if (!$classStats): ?>
            <p style="color: #64748b;">Class statistics will appear when marks are uploaded.</p>
        <?php else: ?>
            <div style="margin-bottom: 1.25rem; background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid var(--border-color);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                    <span>Class Average: <strong><?= number_format($classStats['average_percentage'], 2) ?>%</strong></span>
                    <span>Class Highest: <strong><?= number_format($classStats['highest_percentage'], 2) ?>%</strong></span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                    <span>Class Lowest: <strong><?= number_format($classStats['lowest_percentage'], 2) ?>%</strong></span>
                    <span>Class Median: <strong><?= number_format($classStats['median_percentage'], 2) ?>%</strong></span>
                </div>
            </div>

            <h4 style="font-size: 0.95rem; margin-bottom: 0.85rem; color: #334155;">Subject-wise Score vs Class Average:</h4>
            
            <?php foreach ($subjectAnalysis as $sub): ?>
                <div style="margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.25rem;">
                        <span><strong><?= clean($sub['name']) ?></strong></span>
                        <span>Your: <strong><?= number_format($sub['marks'], 1) ?></strong> | Class Avg: <strong><?= number_format($sub['class_avg'], 1) ?></strong></span>
                    </div>
                    <div class="comp-bar-container">
                        <div class="comp-bar-fill <?= $sub['difference'] >= 0 ? 'bar-above' : 'bar-below' ?>" 
                             style="width: <?= min(100, max(5, $sub['percentage'])) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Student Performance Analysis Card -->
    <div class="card">
        <div class="card-title">
            <span>🧠 Student Performance Diagnostic</span>
        </div>

        <?php if (!empty($subjectAnalysis)): ?>
            <div style="margin-bottom: 1.25rem;">
                <div style="padding: 0.85rem 1rem; background: var(--success-light); border: 1px solid #a7f3d0; border-radius: 8px; margin-bottom: 0.75rem;">
                    <strong style="color: #065f46; display: block; font-size: 0.85rem; text-transform: uppercase;">🌟 Key Academic Strength</strong>
                    <span style="font-size: 0.95rem; color: #064e3b;">
                        Top performance in <strong><?= clean($analysis['strongest_subject'] ?? 'All subjects') ?></strong> with above-average mastery.
                    </span>
                </div>

                <div style="padding: 0.85rem 1rem; background: var(--warning-light); border: 1px solid #fde68a; border-radius: 8px; margin-bottom: 1rem;">
                    <strong style="color: #92400e; display: block; font-size: 0.85rem; text-transform: uppercase;">🎯 Focus Area for Improvement</strong>
                    <span style="font-size: 0.95rem; color: #78350f;">
                        Target additional practice in <strong><?= clean($analysis['weakest_subject'] ?? 'None') ?></strong> to boost your overall ranking.
                    </span>
                </div>

                <div style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.6;">
                    <p><strong>DSA Ranking Algorithm Note:</strong> Your rank (#<?= clean($studentData['class_rank']) ?>) is evaluated dynamically by our C++ Max-Heap priority queue engine. Tied percentages are stably resolved using Divide-and-Conquer MergeSort based on aggregate marks.</p>
                </div>
            </div>
        <?php else: ?>
            <p style="color: #64748b;">Diagnostic data will be compiled once subject evaluations are available.</p>
        <?php endif; ?>
    </div>

</div>

<!-- C++ Greedy Grade & Effort Optimizer Card (New Greedy Algorithm Module) -->
<?php 
$greedyPlan = $studentData['greedy_plan'] ?? null;
if ($greedyPlan && !empty($greedyPlan['recommendations'])): 
?>
<div class="card" style="margin-top: 1.5rem; border: 2px solid #8b5cf6; background: #faf5ff;">
    <div class="card-title" style="color: #6b21a8; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <span>🎯 C++ Greedy Grade &amp; Effort Optimizer</span>
        <span class="badge" style="background: #e9d5ff; color: #581c87; font-size: 0.8rem;">
            Greedy Method (Fractional Knapsack Paradigm)
        </span>
    </div>

    <p style="font-size: 0.9rem; color: #581c87; margin-bottom: 1.25rem;">
        Using the <strong>Greedy Choice Property</strong>, our C++ backend sorts your subjects by <em>Marginal Return Ratio</em> (points gained per study hour) and greedily allocates a <strong><?= clean($greedyPlan['budget_hours']) ?>-hour study budget</strong> to maximize your rank jump!
    </p>

    <!-- Greedy Projected Outcomes Banner -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div style="background: #ffffff; padding: 1rem; border-radius: 8px; border: 1px solid #d8b4fe; text-align: center;">
            <div style="font-size: 0.8rem; text-transform: uppercase; color: #6b21a8; font-weight: 600;">Projected Marks Gain</div>
            <div style="font-size: 1.6rem; font-weight: 700; color: var(--success); margin: 0.25rem 0;">+<?= number_format($greedyPlan['projected_marks_gain'], 2) ?></div>
            <div style="font-size: 0.8rem; color: #64748b;">Additional score</div>
        </div>

        <div style="background: #ffffff; padding: 1rem; border-radius: 8px; border: 1px solid #d8b4fe; text-align: center;">
            <div style="font-size: 0.8rem; text-transform: uppercase; color: #6b21a8; font-weight: 600;">Projected New Percentage</div>
            <div style="font-size: 1.6rem; font-weight: 700; color: #6b21a8; margin: 0.25rem 0;"><?= number_format($greedyPlan['projected_new_percentage'], 2) ?>%</div>
            <div style="font-size: 0.8rem; color: #64748b;">Current: <?= number_format($studentData['percentage'], 2) ?>%</div>
        </div>

        <div style="background: #ffffff; padding: 1rem; border-radius: 8px; border: 1px solid #d8b4fe; text-align: center;">
            <div style="font-size: 0.8rem; text-transform: uppercase; color: #6b21a8; font-weight: 600;">Projected Class Rank</div>
            <div style="font-size: 1.6rem; font-weight: 700; color: #d97706; margin: 0.25rem 0;">#<?= clean($greedyPlan['projected_new_rank']) ?></div>
            <div style="font-size: 0.8rem; color: #64748b;">
                <?php if ($greedyPlan['rank_improvement'] > 0): ?>
                    <strong style="color: var(--success);">▲ Jump of <?= clean($greedyPlan['rank_improvement']) ?> rank(s)!</strong>
                <?php else: ?>
                    <span>Solidifies top tier ranking</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Greedy Step-by-Step Priority Plan Table -->
    <h4 style="font-size: 0.95rem; color: #581c87; margin-bottom: 0.75rem;">📋 Priority Schedule (Allocated by Maximum Marginal Gain):</h4>
    <div class="table-responsive">
        <table class="data-table" style="background: #ffffff;">
            <thead>
                <tr style="background: #f3e8ff;">
                    <th>Priority</th>
                    <th>Subject</th>
                    <th>Current Score</th>
                    <th>Return Ratio (&Delta;pts/hr)</th>
                    <th>Greedy Time Allocated</th>
                    <th>Expected Gain</th>
                    <th>Projected Score</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $pIndex = 1;
                foreach ($greedyPlan['recommendations'] as $rec): 
                ?>
                    <tr>
                        <td>
                            <strong style="color: #6b21a8;">#<?= $pIndex++ ?></strong>
                        </td>
                        <td>
                            <strong><?= clean($rec['name']) ?></strong>
                            <small style="color: #64748b;">(<?= clean($rec['code']) ?>)</small>
                        </td>
                        <td><?= number_format($rec['current_marks'], 1) ?> / <?= clean($rec['max_marks']) ?></td>
                        <td>
                            <span class="badge" style="background: #ede9fe; color: #5b21b6;">
                                <?= number_format($rec['marginal_ratio'], 2) ?> pts/hr
                            </span>
                        </td>
                        <td>
                            <strong><?= number_format($rec['hours_allocated'], 1) ?> Hours</strong>
                        </td>
                        <td>
                            <?php if ($rec['projected_marks_gain'] > 0): ?>
                                <strong style="color: var(--success);">+<?= number_format($rec['projected_marks_gain'], 2) ?> pts</strong>
                            <?php else: ?>
                                <span style="color: #94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= number_format($rec['projected_new_marks'], 1) ?></strong> / <?= clean($rec['max_marks']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1rem; font-size: 0.82rem; color: #6b21a8; background: #ffffff; padding: 0.75rem 1rem; border-radius: 6px; border: 1px dashed #d8b4fe;">
        <strong>Academic Rationale:</strong> Solves the <em>Academic Effort Allocation Problem</em> using the <strong>Greedy Method (Fractional Knapsack Strategy)</strong>. At each iteration, study time is greedily given to the subject with the highest marginal return ratio ($\frac{\text{Potential Marks Gain}}{\text{Required Effort}}$), maximizing total GPA improvement within finite study hours.
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
