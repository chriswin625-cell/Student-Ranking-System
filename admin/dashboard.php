<?php
/**
 * Administrator Portal - Master Dashboard & Analytical Control
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Admin Dashboard";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dsa_engine.php';

requireRole('admin');

$currentUser = currentUser();

// Metrics aggregation
$totalStudents = dbFetchOne("SELECT COUNT(*) AS total FROM students")['total'];
$totalTeachers = dbFetchOne("SELECT COUNT(*) AS total FROM teachers")['total'];
$totalClasses  = dbFetchOne("SELECT COUNT(*) AS total FROM classes")['total'];
$totalSubjects = dbFetchOne("SELECT COUNT(*) AS total FROM subjects")['total'];
$totalMarks    = dbFetchOne("SELECT COUNT(*) AS total FROM marks")['total'];

// Run C++ DSA Ranking Engine to fetch top performers
$rankResults = DsaRankEngine::getRankings();
$topStudents = array_slice($rankResults['rankings'] ?? [], 0, 5);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Administrator Control Center</h1>
        <p class="page-subtitle">Full administrative control over students, teachers, classes, and ranking analytics.</p>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="students.php" class="btn btn-primary btn-sm">➕ Add Student</a>
        <a href="teachers.php" class="btn btn-secondary btn-sm">➕ Add Teacher</a>
        <a href="allocations.php" class="btn btn-secondary btn-sm">🔗 Allocations</a>
        <a href="leaderboards.php" class="btn btn-secondary btn-sm">🏆 Leaderboards</a>
    </div>
</div>

<!-- Metrics Overview Cards -->
<div class="metrics-grid">
    <div class="metric-card accent-rank">
        <div class="metric-label">Total Students</div>
        <div class="metric-value"><?= clean($totalStudents) ?></div>
        <div class="metric-sub">Enrolled across all classes</div>
    </div>

    <div class="metric-card accent-percentage">
        <div class="metric-label">Faculty Members</div>
        <div class="metric-value"><?= clean($totalTeachers) ?></div>
        <div class="metric-sub">Active course teachers</div>
    </div>

    <div class="metric-card accent-percentile">
        <div class="metric-label">Classes &amp; Subjects</div>
        <div class="metric-value"><?= clean($totalClasses) ?> / <?= clean($totalSubjects) ?></div>
        <div class="metric-sub">Sections / Curriculum subjects</div>
    </div>

    <div class="metric-card accent-tier">
        <div class="metric-label">Marks Evaluated</div>
        <div class="metric-value"><?= clean($totalMarks) ?></div>
        <div class="metric-sub">Verified faculty submissions</div>
    </div>
</div>

<!-- System Status & C++ DSA Engine Banner -->
<div class="card" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-color: #bfdbfe; margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h3 style="color: #1e40af; font-size: 1.1rem; margin-bottom: 0.25rem;">
                ⚡ C++ Data Structures Ranking Engine Active
            </h3>
            <p style="color: #1e3a8a; font-size: 0.88rem; margin: 0;">
                Ranks &amp; analytics computed using custom Max-Heap (Priority Queue) and stable MergeSort divide-and-conquer algorithm.
            </p>
        </div>
        <div>
            <span class="badge badge-success" style="font-size: 0.85rem; padding: 0.35rem 0.85rem;">
                <?= clean($rankResults['engine'] ?? 'Engine Connected') ?>
            </span>
        </div>
    </div>
</div>

<!-- Top Performers Leaderboard Preview -->
<div class="card">
    <div class="card-title">
        <span>🏆 Global Top 5 Students (HeapSort Priority Queue)</span>
        <a href="leaderboards.php" class="card-header-action btn btn-secondary btn-sm">Full Institutional Leaderboard &rarr;</a>
    </div>

    <?php if (empty($topStudents)): ?>
        <p style="color: #64748b;">No student rankings available yet. Once marks are entered, the leaderboard will populate.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Total Marks</th>
                        <th>Percentage</th>
                        <th>Percentile</th>
                        <th>Standing</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topStudents as $s): ?>
                        <tr>
                            <td>
                                <strong style="font-size: 1.1rem; color: <?= $s['overall_rank'] == 1 ? '#d97706' : ($s['overall_rank'] == 2 ? '#64748b' : '#b45309') ?>;">
                                    <?= $s['overall_rank'] == 1 ? '🥇 #1' : ($s['overall_rank'] == 2 ? '🥈 #2' : ($s['overall_rank'] == 3 ? '🥉 #3' : '#' . $s['overall_rank'])) ?>
                                </strong>
                            </td>
                            <td><strong><?= clean($s['roll_no']) ?></strong></td>
                            <td><?= clean($s['name']) ?></td>
                            <td><?= clean($s['class_name']) ?></td>
                            <td><?= number_format($s['total_marks'], 2) ?> / <?= number_format($s['total_max_marks'], 2) ?></td>
                            <td><strong style="color: var(--primary);"><?= number_format($s['percentage'], 2) ?>%</strong></td>
                            <td><?= number_format($s['percentile'], 1) ?>th</td>
                            <td>
                                <span class="badge badge-<?= $s['percentage'] >= 75 ? 'success' : 'primary' ?>">
                                    <?= clean($s['tier']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Administrative Shortcuts Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
    <div class="card">
        <h4 style="margin-bottom: 0.5rem;">👥 Manage Users</h4>
        <p style="color: #64748b; font-size: 0.88rem; margin-bottom: 1rem;">Add students with default password (123456), reset passwords, and manage faculty accounts.</p>
        <div style="display: flex; gap: 0.5rem;">
            <a href="students.php" class="btn btn-secondary btn-sm" style="flex: 1;">Students &rarr;</a>
            <a href="teachers.php" class="btn btn-secondary btn-sm" style="flex: 1;">Teachers &rarr;</a>
        </div>
    </div>

    <div class="card">
        <h4 style="margin-bottom: 0.5rem;">🏫 Academic Structure</h4>
        <p style="color: #64748b; font-size: 0.88rem; margin-bottom: 1rem;">Configure classes, sections, subjects, and allocate teachers to subjects.</p>
        <div style="display: flex; gap: 0.5rem;">
            <a href="classes.php" class="btn btn-secondary btn-sm" style="flex: 1;">Classes &rarr;</a>
            <a href="subjects.php" class="btn btn-secondary btn-sm" style="flex: 1;">Subjects &rarr;</a>
            <a href="allocations.php" class="btn btn-secondary btn-sm" style="flex: 1;">Allocations &rarr;</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
