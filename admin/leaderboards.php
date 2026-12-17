<?php
/**
 * Administrator Portal - Master Rankings & DSA Analytics Report
 * Runs C++ Max-Heap & MergeSort Engine
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Institutional Leaderboard";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dsa_engine.php';

requireRole('admin');

$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$classes = dbFetchAll("SELECT id, class_name, section FROM classes ORDER BY class_name ASC");

// Run C++ DSA Ranking Engine
$results = DsaRankEngine::getRankings($filterClassId > 0 ? $filterClassId : null);
$rankings = $results['rankings'] ?? [];
$classStats = $results['class_analysis'] ?? [];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Institutional Student Rankings</h1>
        <p class="page-subtitle">Ranks calculated dynamically via C++ Max-Heap priority queue and stable MergeSort algorithms.</p>
    </div>
    <div>
        <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print / Export Report</button>
    </div>
</div>

<!-- Class Filter Selector -->
<div class="card" style="padding: 1rem 1.5rem; margin-bottom: 1.5rem;">
    <form method="GET" action="leaderboards.php" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px;">
            <label class="form-label" style="font-size: 0.82rem; margin-bottom: 0.2rem;">Select Cohort Filter</label>
            <select name="class_id" class="form-select" onchange="this.form.submit()">
                <option value="0">All Classes (Global Ranking)</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= clean($c['id']) ?>" <?= ($filterClassId == $c['id']) ? 'selected' : '' ?>>
                        <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($filterClassId > 0): ?>
            <a href="leaderboards.php" class="btn btn-secondary btn-sm" style="margin-bottom: 2px;">View Global Ranks</a>
        <?php endif; ?>
    </form>
</div>

<!-- Class-wise Statistical Analysis Cards -->
<?php if (!empty($classStats)): ?>
    <div style="margin-bottom: 1.5rem;">
        <h3 style="font-size: 1.1rem; margin-bottom: 0.75rem; color: #1e293b;">📊 Class-wise Statistical Distributions</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            <?php foreach ($classStats as $cId => $cs): 
                if ($filterClassId > 0 && $filterClassId != $cId) continue;
            ?>
                <div class="card" style="margin-bottom: 0;">
                    <div style="font-weight: 700; font-size: 1.05rem; color: var(--primary-dark); margin-bottom: 0.5rem;">
                        <?= clean($cs['class_name']) ?>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; font-size: 0.85rem; color: #334155;">
                        <div>Students: <strong><?= clean($cs['total_students']) ?></strong></div>
                        <div>Average: <strong><?= number_format($cs['average_percentage'], 2) ?>%</strong></div>
                        <div>Highest: <strong style="color: var(--success);"><?= number_format($cs['highest_percentage'], 2) ?>%</strong></div>
                        <div>Lowest: <strong style="color: var(--danger);"><?= number_format($cs['lowest_percentage'], 2) ?>%</strong></div>
                        <div>Median: <strong><?= number_format($cs['median_percentage'], 2) ?>%</strong></div>
                        <div>Std Dev: <strong>&sigma; = <?= number_format($cs['standard_deviation'], 2) ?></strong></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Complete Leaderboard Table -->
<div class="card">
    <div class="card-title">
        <span>🏆 Complete Ranked Student List (<?= count($rankings) ?> Total)</span>
        <span class="badge badge-success"><?= clean($results['engine'] ?? 'C++ DSA Engine') ?></span>
    </div>

    <?php if (empty($rankings)): ?>
        <p style="color: #64748b; padding: 1.5rem 0; text-align: center;">No student mark records found.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Overall Rank</th>
                        <th>Class Rank</th>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Subject Breakdown (Marks &amp; Evaluator)</th>
                        <th>Total Marks</th>
                        <th>Percentage</th>
                        <th>Percentile</th>
                        <th>Standing</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rankings as $s): ?>
                        <tr>
                            <td>
                                <strong style="font-size: 1.1rem; color: <?= $s['overall_rank'] == 1 ? '#d97706' : ($s['overall_rank'] == 2 ? '#64748b' : ($s['overall_rank'] == 3 ? '#b45309' : 'inherit')) ?>;">
                                    <?= $s['overall_rank'] == 1 ? '🥇 #1' : ($s['overall_rank'] == 2 ? '🥈 #2' : ($s['overall_rank'] == 3 ? '🥉 #3' : '#' . $s['overall_rank'])) ?>
                                </strong>
                            </td>
                            <td><strong>#<?= clean($s['class_rank']) ?></strong></td>
                            <td><strong><?= clean($s['roll_no']) ?></strong></td>
                            <td><?= clean($s['name']) ?></td>
                            <td><?= clean($s['class_name']) ?></td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                    <?php foreach ($s['subjects'] as $sm): ?>
                                        <div style="font-size: 0.8rem; background: #f8fafc; padding: 0.2rem 0.45rem; border-radius: 4px; border: 1px solid #f1f5f9;">
                                            <strong><?= clean($sm['code']) ?>:</strong> <?= number_format($sm['marks'], 1) ?>/<?= clean($sm['max_marks']) ?>
                                            <span style="color: #64748b;"> &bull; Evaluator: <?= clean($sm['teacher']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td><strong><?= number_format($s['total_marks'], 2) ?></strong> / <?= number_format($s['total_max_marks'], 2) ?></td>
                            <td><strong style="color: var(--primary); font-size: 1rem;"><?= number_format($s['percentage'], 2) ?>%</strong></td>
                            <td><?= number_format($s['percentile'], 1) ?>th</td>
                            <td>
                                <span class="badge badge-<?= $s['percentage'] >= 75 ? 'success' : ($s['percentage'] >= 60 ? 'primary' : 'warning') ?>">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
