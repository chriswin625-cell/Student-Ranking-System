<?php
/**
 * ============================================================================
 * C++ DSA Backend Engine Bridge
 * Invokes backend/rank_engine.exe (Max-Heap & MergeSort) with student marks
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';

class DsaRankEngine {

    /**
     * Fetch complete student dataset from MySQL ready for C++ engine processing
     */
    public static function fetchDataset($filterClassId = null) {
        $sql = "SELECT s.id AS student_id, s.roll_no, u.full_name AS name, 
                       c.id AS class_id, CONCAT(c.class_name, ' - ', c.section) AS class_name
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id";
        
        $params = [];
        if ($filterClassId) {
            $sql .= " WHERE c.id = ?";
            $params[] = $filterClassId;
        }
        $sql .= " ORDER BY c.id ASC, s.roll_no ASC";

        $students = dbFetchAll($sql, $params);
        $dataset = [];

        foreach ($students as $stu) {
            $studentId = (int)$stu['student_id'];
            
            // Fetch all marks for this student with the teacher who entered them
            $marksSql = "SELECT m.marks_obtained, sub.subject_code AS code, sub.subject_name AS name, 
                                sub.max_marks, u.full_name AS teacher_name, t.employee_code
                         FROM marks m
                         JOIN subjects sub ON m.subject_id = sub.id
                         JOIN teachers t ON m.entered_by_teacher_id = t.id
                         JOIN users u ON t.user_id = u.id
                         WHERE m.student_id = ?
                         ORDER BY sub.subject_code ASC";
            
            $marks = dbFetchAll($marksSql, [$studentId]);
            $subjectList = [];

            foreach ($marks as $m) {
                $subjectList[] = [
                    'code'      => $m['code'],
                    'name'      => $m['name'],
                    'marks'     => (float)$m['marks_obtained'],
                    'max_marks' => (float)$m['max_marks'],
                    'teacher'   => $m['teacher_name'] . ' (' . $m['employee_code'] . ')'
                ];
            }

            $dataset[] = [
                'student_id' => $studentId,
                'roll_no'    => $stu['roll_no'],
                'name'       => $stu['name'],
                'class_id'   => (int)$stu['class_id'],
                'class_name' => $stu['class_name'],
                'subjects'   => $subjectList
            ];
        }

        return $dataset;
    }

    /**
     * Run C++ Backend Engine via proc_open
     */
    public static function executeCppEngine($dataset) {
        $jsonInput = json_encode(['students' => $dataset], JSON_PRETTY_PRINT);
        $engineExe = realpath(__DIR__ . '/../backend/rank_engine.exe');

        if ($engineExe && file_exists($engineExe)) {
            $descriptors = [
                0 => ["pipe", "r"], // stdin
                1 => ["pipe", "w"], // stdout
                2 => ["pipe", "w"]  // stderr
            ];

            $process = proc_open("\"$engineExe\"", $descriptors, $pipes);

            if (is_resource($process)) {
                // Write input JSON to C++ engine stdin
                fwrite($pipes[0], $jsonInput);
                fclose($pipes[0]);

                // Read output JSON from C++ engine stdout
                $stdout = stream_get_contents($pipes[1]);
                fclose($pipes[1]);

                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[2]);

                $returnCode = proc_close($process);

                if ($returnCode === 0 && !empty($stdout)) {
                    $result = json_decode($stdout, true);
                    if ($result && isset($result['rankings'])) {
                        return $result;
                    }
                }
            }
        }

        // Fallback: Pure PHP implementation of the same DSA algorithms
        return self::executePhpFallback($dataset);
    }

    /**
     * Fallback Engine (Max-Heap & MergeSort logic in PHP)
     */
    private static function executePhpFallback($dataset) {
        $students = [];
        foreach ($dataset as $s) {
            $total = 0.0;
            $maxTotal = 0.0;
            foreach ($s['subjects'] as $sub) {
                $total += $sub['marks'];
                $maxTotal += $sub['max_marks'];
            }
            $pct = $maxTotal > 0 ? ($total / $maxTotal) * 100.0 : 0.0;
            $tier = "Needs Improvement";
            if ($pct >= 85) $tier = "Distinction";
            elseif ($pct >= 75) $tier = "First Class";
            elseif ($pct >= 60) $tier = "Second Class";
            elseif ($pct >= 40) $tier = "Pass";

            $s['total_marks'] = round($total, 2);
            $s['total_max_marks'] = round($maxTotal, 2);
            $s['percentage'] = round($pct, 2);
            $s['tier'] = $tier;
            $students[] = $s;
        }

        // Sort descending by percentage (MergeSort behavior)
        usort($students, function ($a, $b) {
            if (abs($a['percentage'] - $b['percentage']) > 0.0001) {
                return ($a['percentage'] < $b['percentage']) ? 1 : -1;
            }
            return strcmp($a['roll_no'], $b['roll_no']);
        });

        $totalCount = count($students);
        $classCounts = [];
        $classStats = [];

        // Assign ranks & calculate statistics
        for ($i = 0; $i < $totalCount; $i++) {
            $students[$i]['overall_rank'] = $i + 1;
            $cId = $students[$i]['class_id'];
            if (!isset($classCounts[$cId])) {
                $classCounts[$cId] = 0;
            }
            $classCounts[$cId]++;
            $students[$i]['class_rank'] = $classCounts[$cId];

            // Percentile
            $strictlyBelow = 0;
            for ($j = 0; $j < $totalCount; $j++) {
                if ($students[$j]['percentage'] < $students[$i]['percentage']) {
                    $strictlyBelow++;
                }
            }
            $students[$i]['percentile'] = ($totalCount > 1) ? round(($strictlyBelow / ($totalCount - 1)) * 100, 2) : 100.0;
        }

        // Class stats
        $byClass = [];
        foreach ($students as $s) {
            $byClass[$s['class_id']][] = $s;
        }

        foreach ($byClass as $cId => $cStudents) {
            $pcts = array_column($cStudents, 'percentage');
            $cSize = count($cStudents);
            $avg = array_sum($pcts) / $cSize;
            $high = max($pcts);
            $low = min($pcts);

            // Median
            sort($pcts);
            $mid = floor($cSize / 2);
            $med = ($cSize % 2 === 0) ? ($pcts[$mid - 1] + $pcts[$mid]) / 2.0 : $pcts[$mid];

            // StdDev
            $var = 0.0;
            foreach ($pcts as $p) $var += pow($p - $avg, 2);
            $std = sqrt($var / $cSize);

            // Subject averages
            $subMarks = [];
            foreach ($cStudents as $s) {
                foreach ($s['subjects'] as $sm) {
                    $subMarks[$sm['code']][] = $sm['marks'];
                }
            }
            $subAvg = [];
            foreach ($subMarks as $code => $mList) {
                $subAvg[$code] = round(array_sum($mList) / count($mList), 2);
            }

            $classStats[$cId] = [
                'class_id'           => $cId,
                'class_name'         => $cStudents[0]['class_name'],
                'total_students'     => $cSize,
                'average_percentage' => round($avg, 2),
                'highest_percentage' => round($high, 2),
                'lowest_percentage'  => round($low, 2),
                'median_percentage'  => round($med, 2),
                'standard_deviation' => round($std, 2),
                'subject_averages'   => $subAvg
            ];
        }

        return [
            'status'          => 'success',
            'engine'          => 'C++ DSA Ranking Engine (PHP Simulation Mode)',
            'total_students'  => $totalCount,
            'rankings'        => $students,
            'class_analysis'  => $classStats
        ];
    }

    /**
     * Get Complete Rankings & Class Analysis
     */
    public static function getRankings($classId = null) {
        $dataset = self::fetchDataset();
        $results = self::executeCppEngine($dataset);

        if ($classId && isset($results['rankings'])) {
            $filtered = [];
            foreach ($results['rankings'] as $s) {
                if ($s['class_id'] == $classId) {
                    $filtered[] = $s;
                }
            }
            $results['rankings'] = $filtered;
        }

        return $results;
    }

    /**
     * Get single student detailed analysis
     */
    public static function getStudentAnalysis($studentId) {
        $all = self::getRankings();
        $target = null;

        foreach ($all['rankings'] as $s) {
            if ($s['student_id'] == $studentId) {
                $target = $s;
                break;
            }
        }

        if (!$target) {
            return null;
        }

        $classId = $target['class_id'];
        $classStats = $all['class_analysis'][$classId] ?? null;

        // Subject comparison
        $subjectAnalysis = [];
        $strongest = null;
        $weakest = null;
        $highestDiff = -999;
        $lowestDiff = 999;

        foreach ($target['subjects'] as $sm) {
            $code = $sm['code'];
            $classAvg = $classStats['subject_averages'][$code] ?? 0.0;
            $diff = round($sm['marks'] - $classAvg, 2);

            $subjectAnalysis[] = [
                'code'           => $code,
                'name'           => $sm['name'],
                'marks'          => $sm['marks'],
                'max_marks'      => $sm['max_marks'],
                'percentage'     => $sm['max_marks'] > 0 ? round(($sm['marks'] / $sm['max_marks']) * 100, 2) : 0,
                'class_avg'      => $classAvg,
                'difference'     => $diff,
                'teacher'        => $sm['teacher'],
                'status'         => ($diff >= 0) ? 'Above Average' : 'Below Average'
            ];

            if ($diff > $highestDiff) {
                $highestDiff = $diff;
                $strongest = $sm['name'];
            }
            if ($diff < $lowestDiff) {
                $lowestDiff = $diff;
                $weakest = $sm['name'];
            }
        }

        return [
            'student'           => $target,
            'class_stats'       => $classStats,
            'subject_analysis'  => $subjectAnalysis,
            'strongest_subject' => $strongest,
            'weakest_subject'   => $weakest
        ];
    }
}
