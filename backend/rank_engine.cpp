/**
 * ============================================================================
 * DSA Project: Student Ranking & Performance Analysis Engine
 * Data Structures & Algorithms Lab Project
 *
 * Implements:
 * 1. Custom Max-Heap (Priority Queue) for O(N log N) rank determination
 * 2. Custom MergeSort (Divide & Conquer) for stable multi-key sorting
 * 3. Greedy Grade Optimizer (Fractional Knapsack / Marginal Return Strategy)
 * 4. Statistical Analysis Engine (Mean, Median, StdDev, Percentiles)
 * ============================================================================
 */

#include <iostream>
#include <vector>
#include <string>
#include <sstream>
#include <cmath>
#include <iomanip>
#include <algorithm>
#include <fstream>
#include <map>

using namespace std;

// Struct to hold individual subject mark
struct SubjectMark {
    string subjectCode;
    string subjectName;
    double marksObtained;
    double maxMarks;
    string teacherName;
};

// ============================================================================
// DATA STRUCTURE & ALGORITHM 3: Greedy Grade Optimizer Structs
// ============================================================================
struct GreedySubjectPlan {
    string subjectCode;
    string subjectName;
    double currentMarks;
    double maxMarks;
    double hoursAllocated;
    double projectedMarksGain;
    double projectedNewMarks;
    double marginalReturnRatio; // marks gained per hour of study
};

struct GreedyStudentPlan {
    double totalBudgetHours;
    double totalProjectedMarksGain;
    double projectedNewPercentage;
    int currentRank;
    int projectedNewRank;
    int rankImprovement;
    vector<GreedySubjectPlan> recommendations;

    GreedyStudentPlan() : totalBudgetHours(12.0), totalProjectedMarksGain(0.0),
                          projectedNewPercentage(0.0), currentRank(0),
                          projectedNewRank(0), rankImprovement(0) {}
};

// Struct to hold complete student record
struct StudentRecord {
    int studentId;
    string rollNo;
    string name;
    int classId;
    string className;
    vector<SubjectMark> subjects;
    double totalMarks;
    double totalMaxMarks;
    double percentage;
    int overallRank;
    int classRank;
    double percentile;
    string performanceTier;
    GreedyStudentPlan greedyPlan;

    StudentRecord() : studentId(0), classId(0), totalMarks(0.0), 
                      totalMaxMarks(0.0), percentage(0.0), 
                      overallRank(0), classRank(0), percentile(0.0) {}
};

// Struct for class statistics
struct ClassStats {
    int classId;
    string className;
    int totalStudents;
    double averagePercentage;
    double highestPercentage;
    double lowestPercentage;
    double medianPercentage;
    double standardDeviation;
    map<string, double> subjectAverages;
    map<string, double> subjectHighest;
    map<string, double> subjectLowest;
};

// ============================================================================
// DATA STRUCTURE 1: Custom Max-Heap (Priority Queue)
// Used for extracting students in descending order of marks/percentage
// ============================================================================
class StudentMaxHeap {
private:
    vector<StudentRecord> heap;

    int parent(int i) { return (i - 1) / 2; }
    int leftChild(int i) { return 2 * i + 1; }
    int rightChild(int i) { return 2 * i + 2; }

    void siftUp(int i) {
        while (i > 0 && heap[parent(i)].percentage < heap[i].percentage) {
            swap(heap[parent(i)], heap[i]);
            i = parent(i);
        }
    }

    void siftDown(int i) {
        int maxIndex = i;
        int l = leftChild(i);
        int r = rightChild(i);

        if (l < (int)heap.size() && heap[l].percentage > heap[maxIndex].percentage) {
            maxIndex = l;
        }

        if (r < (int)heap.size() && heap[r].percentage > heap[maxIndex].percentage) {
            maxIndex = r;
        }

        if (i != maxIndex) {
            swap(heap[i], heap[maxIndex]);
            siftDown(maxIndex);
        }
    }

public:
    StudentMaxHeap() {}

    void insert(const StudentRecord& s) {
        heap.push_back(s);
        siftUp((int)heap.size() - 1);
    }

    bool isEmpty() const {
        return heap.empty();
    }

    int size() const {
        return (int)heap.size();
    }

    StudentRecord extractMax() {
        if (heap.empty()) {
            throw runtime_error("Heap is empty!");
        }
        StudentRecord result = heap[0];
        heap[0] = heap.back();
        heap.pop_back();
        if (!heap.empty()) {
            siftDown(0);
        }
        return result;
    }
};

// ============================================================================
// DATA STRUCTURE 2: Custom MergeSort (Divide and Conquer)
// Used for stable sorting with tie-breaker (percentage desc, then rollNo asc)
// ============================================================================
void merge(vector<StudentRecord>& arr, int left, int mid, int right) {
    int n1 = mid - left + 1;
    int n2 = right - mid;

    vector<StudentRecord> L(n1);
    vector<StudentRecord> R(n2);

    for (int i = 0; i < n1; i++) L[i] = arr[left + i];
    for (int j = 0; j < n2; j++) R[j] = arr[mid + 1 + j];

    int i = 0, j = 0, k = left;

    while (i < n1 && j < n2) {
        bool condition;
        // Primary key: Percentage descending
        if (abs(L[i].percentage - R[j].percentage) > 0.0001) {
            condition = (L[i].percentage >= R[j].percentage);
        } else {
            // Secondary key: Total marks descending
            if (abs(L[i].totalMarks - R[j].totalMarks) > 0.0001) {
                condition = (L[i].totalMarks >= R[j].totalMarks);
            } else {
                // Tie breaker: Roll number alphabetically
                condition = (L[i].rollNo <= R[j].rollNo);
            }
        }

        if (condition) {
            arr[k] = L[i];
            i++;
        } else {
            arr[k] = R[j];
            j++;
        }
        k++;
    }

    while (i < n1) {
        arr[k] = L[i];
        i++;
        k++;
    }

    while (j < n2) {
        arr[k] = R[j];
        j++;
        k++;
    }
}

void mergeSort(vector<StudentRecord>& arr, int left, int right) {
    if (left < right) {
        int mid = left + (right - left) / 2;
        mergeSort(arr, left, mid);
        mergeSort(arr, mid + 1, right);
        merge(arr, left, mid, right);
    }
}

// Helper to determine performance tier based on percentage
string getPerformanceTier(double pct) {
    if (pct >= 85.0) return "Distinction";
    if (pct >= 75.0) return "First Class";
    if (pct >= 60.0) return "Second Class";
    if (pct >= 40.0) return "Pass";
    return "Needs Improvement";
}

// Compute total marks and percentage for a student record
void computeTotals(StudentRecord& s) {
    s.totalMarks = 0.0;
    s.totalMaxMarks = 0.0;
    for (const auto& sm : s.subjects) {
        s.totalMarks += sm.marksObtained;
        s.totalMaxMarks += sm.maxMarks;
    }
    if (s.totalMaxMarks > 0.0) {
        s.percentage = (s.totalMarks / s.totalMaxMarks) * 100.0;
    } else {
        s.percentage = 0.0;
    }
    s.performanceTier = getPerformanceTier(s.percentage);
}

// ============================================================================
// DATA STRUCTURE & ALGORITHM 3: GREEDY GRADE & EFFORT OPTIMIZER
// Paradigm: Greedy Choice Strategy (Fractional Knapsack / Marginal Benefit Ratio)
// ============================================================================
void generateGreedyStudyPlan(StudentRecord& student, const vector<StudentRecord>& allClassStudents, double studyBudgetHours = 12.0) {
    student.greedyPlan.totalBudgetHours = studyBudgetHours;
    student.greedyPlan.currentRank = student.classRank;
    student.greedyPlan.totalProjectedMarksGain = 0.0;
    student.greedyPlan.recommendations.clear();

    if (student.subjects.empty()) return;

    // Step 1: For each subject, calculate potential point deficit and effort required
    vector<GreedySubjectPlan> candidateItems;
    for (const auto& sm : student.subjects) {
        double roomToImprove = max(0.0, sm.maxMarks - sm.marksObtained);
        if (roomToImprove <= 0.0) continue; // Already at 100%

        // Estimated hours needed for maximum gain in this subject
        // Diminishing returns: lower scores yield faster initial points
        double hoursNeeded = max(2.0, roomToImprove * 0.22);
        double marginalRatio = roomToImprove / hoursNeeded; // Points gained per revision hour

        GreedySubjectPlan item;
        item.subjectCode = sm.subjectCode;
        item.subjectName = sm.subjectName;
        item.currentMarks = sm.marksObtained;
        item.maxMarks = sm.maxMarks;
        item.hoursAllocated = 0.0;
        item.projectedMarksGain = 0.0;
        item.projectedNewMarks = sm.marksObtained;
        item.marginalReturnRatio = marginalRatio;
        candidateItems.push_back(item);
    }

    // Step 2: Greedy Choice Property
    // Sort candidate subjects descending by marginalReturnRatio (maximum return on effort first)
    sort(candidateItems.begin(), candidateItems.end(), [](const GreedySubjectPlan& a, const GreedySubjectPlan& b) {
        return a.marginalReturnRatio > b.marginalReturnRatio;
    });

    // Step 3: Greedily allocate study budget hours across prioritized subjects
    double remainingHours = studyBudgetHours;
    double totalGain = 0.0;

    for (auto& item : candidateItems) {
        if (remainingHours <= 0.0) {
            student.greedyPlan.recommendations.push_back(item);
            continue;
        }

        double maxRoom = item.maxMarks - item.currentMarks;
        double fullHours = max(2.0, maxRoom * 0.22);

        // Greedily take as much study time as needed or remaining
        double hoursToGive = min(remainingHours, fullHours);
        item.hoursAllocated = hoursToGive;

        // Marks gained proportional to effort (Fractional Knapsack allocation)
        double fraction = hoursToGive / fullHours;
        item.projectedMarksGain = round((fraction * maxRoom) * 100.0) / 100.0;
        item.projectedNewMarks = min(item.maxMarks, item.currentMarks + item.projectedMarksGain);

        totalGain += item.projectedMarksGain;
        remainingHours -= hoursToGive;

        student.greedyPlan.recommendations.push_back(item);
    }

    student.greedyPlan.totalProjectedMarksGain = totalGain;
    double newTotalMarks = student.totalMarks + totalGain;
    student.greedyPlan.projectedNewPercentage = (student.totalMaxMarks > 0) ? (newTotalMarks / student.totalMaxMarks) * 100.0 : student.percentage;

    // Step 4: Calculate projected new rank in the class
    int newClassRank = 1;
    for (const auto& other : allClassStudents) {
        if (other.studentId == student.studentId) continue;
        if (other.percentage > student.greedyPlan.projectedNewPercentage) {
            newClassRank++;
        }
    }
    student.greedyPlan.projectedNewRank = newClassRank;
    student.greedyPlan.rankImprovement = max(0, student.classRank - newClassRank);
}

// ============================================================================
// STATISTICAL ANALYSIS ENGINE
// Calculates Mean, Median, Standard Deviation, Percentiles & Greedy Optimization
// ============================================================================
void calculateAnalytics(vector<StudentRecord>& allStudents, map<int, ClassStats>& classStatsMap) {
    if (allStudents.empty()) return;

    // 1. Calculate totals for each student
    for (auto& s : allStudents) {
        computeTotals(s);
    }

    // 2. Sort all students globally using MergeSort for overall ranking
    mergeSort(allStudents, 0, (int)allStudents.size() - 1);

    // Assign overall ranks and calculate global percentiles
    int n = (int)allStudents.size();
    for (int i = 0; i < n; i++) {
        allStudents[i].overallRank = i + 1;
        // Percentile = (Count of students scored strictly below) / total * 100
        int countBelow = 0;
        for (int j = 0; j < n; j++) {
            if (allStudents[j].percentage < allStudents[i].percentage) {
                countBelow++;
            }
        }
        allStudents[i].percentile = (n > 1) ? ((double)countBelow / (n - 1)) * 100.0 : 100.0;
    }

    // 3. Group by class and calculate class-wise ranks, statistics, and Greedy plans
    map<int, vector<int>> classStudentIndices;
    for (int i = 0; i < n; i++) {
        classStudentIndices[allStudents[i].classId].push_back(i);
    }

    for (auto& pair : classStudentIndices) {
        int cId = pair.first;
        auto& indices = pair.second;
        int classSize = (int)indices.size();

        ClassStats cStat;
        cStat.classId = cId;
        cStat.className = allStudents[indices[0]].className;
        cStat.totalStudents = classSize;
        cStat.highestPercentage = 0.0;
        cStat.lowestPercentage = 100.0;

        double sumPct = 0.0;
        vector<double> pcts;
        map<string, vector<double>> subMarksMap;

        // Assign class ranks (they are already sorted by overall mergeSort)
        for (int r = 0; r < classSize; r++) {
            int idx = indices[r];
            allStudents[idx].classRank = r + 1;
            double p = allStudents[idx].percentage;
            pcts.push_back(p);
            sumPct += p;

            if (p > cStat.highestPercentage) cStat.highestPercentage = p;
            if (p < cStat.lowestPercentage) cStat.lowestPercentage = p;

            // Collect subject-wise marks
            for (const auto& sm : allStudents[idx].subjects) {
                subMarksMap[sm.subjectCode].push_back(sm.marksObtained);
            }
        }

        cStat.averagePercentage = (classSize > 0) ? (sumPct / classSize) : 0.0;

        // Median percentage
        sort(pcts.begin(), pcts.end());
        if (classSize % 2 == 0) {
            cStat.medianPercentage = (pcts[classSize / 2 - 1] + pcts[classSize / 2]) / 2.0;
        } else {
            cStat.medianPercentage = pcts[classSize / 2];
        }

        // Standard Deviation
        double varianceSum = 0.0;
        for (double p : pcts) {
            varianceSum += pow(p - cStat.averagePercentage, 2);
        }
        cStat.standardDeviation = (classSize > 0) ? sqrt(varianceSum / classSize) : 0.0;

        // Subject statistics
        for (auto& sPair : subMarksMap) {
            const string& code = sPair.first;
            const auto& marksList = sPair.second;
            double subSum = 0.0;
            double subHigh = -1.0;
            double subLow = 9999.0;
            for (double m : marksList) {
                subSum += m;
                if (m > subHigh) subHigh = m;
                if (m < subLow) subLow = m;
            }
            cStat.subjectAverages[code] = marksList.empty() ? 0.0 : (subSum / marksList.size());
            cStat.subjectHighest[code] = (subHigh < 0) ? 0.0 : subHigh;
            cStat.subjectLowest[code] = (subLow > 1000) ? 0.0 : subLow;
        }

        classStatsMap[cId] = cStat;

        // Build list of class students for Greedy rank projection
        vector<StudentRecord> classCohort;
        for (int idx : indices) {
            classCohort.push_back(allStudents[idx]);
        }

        // Generate Greedy Study Plan for each student in this class
        for (int idx : indices) {
            generateGreedyStudyPlan(allStudents[idx], classCohort, 12.0);
        }
    }
}

// ============================================================================
// JSON PARSER & SERIALIZER (Lightweight, No External Libraries Needed)
// ============================================================================
string escapeJson(const string& s) {
    ostringstream o;
    for (char c : s) {
        if (c == '"') o << "\\\"";
        else if (c == '\\') o << "\\\\";
        else if (c == '\b') o << "\\b";
        else if (c == '\f') o << "\\f";
        else if (c == '\n') o << "\\n";
        else if (c == '\r') o << "\\r";
        else if (c == '\t') o << "\\t";
        else o << c;
    }
    return o.str();
}

string serializeResultsToJson(const vector<StudentRecord>& students, const map<int, ClassStats>& classStatsMap) {
    ostringstream oss;
    oss << "{\n";
    oss << "  \"status\": \"success\",\n";
    oss << "  \"engine\": \"C++ DSA Ranking & Analysis Engine\",\n";
    oss << "  \"algorithms_used\": [\"Custom Max-Heap\", \"Custom MergeSort\", \"Greedy Marginal-Return Optimizer\", \"Statistical Engine\"],\n";
    oss << "  \"total_students\": " << students.size() << ",\n";
    
    // Students array
    oss << "  \"rankings\": [\n";
    for (size_t i = 0; i < students.size(); i++) {
        const auto& s = students[i];
        oss << "    {\n";
        oss << "      \"student_id\": " << s.studentId << ",\n";
        oss << "      \"roll_no\": \"" << escapeJson(s.rollNo) << "\",\n";
        oss << "      \"name\": \"" << escapeJson(s.name) << "\",\n";
        oss << "      \"class_id\": " << s.classId << ",\n";
        oss << "      \"class_name\": \"" << escapeJson(s.className) << "\",\n";
        oss << "      \"total_marks\": " << fixed << setprecision(2) << s.totalMarks << ",\n";
        oss << "      \"total_max_marks\": " << fixed << setprecision(2) << s.totalMaxMarks << ",\n";
        oss << "      \"percentage\": " << fixed << setprecision(2) << s.percentage << ",\n";
        oss << "      \"overall_rank\": " << s.overallRank << ",\n";
        oss << "      \"class_rank\": " << s.classRank << ",\n";
        oss << "      \"percentile\": " << fixed << setprecision(2) << s.percentile << ",\n";
        oss << "      \"tier\": \"" << escapeJson(s.performanceTier) << "\",\n";

        // Subject list with teacher who entered mark
        oss << "      \"subjects\": [\n";
        for (size_t j = 0; j < s.subjects.size(); j++) {
            const auto& sm = s.subjects[j];
            oss << "        {\n";
            oss << "          \"code\": \"" << escapeJson(sm.subjectCode) << "\",\n";
            oss << "          \"name\": \"" << escapeJson(sm.subjectName) << "\",\n";
            oss << "          \"marks\": " << fixed << setprecision(2) << sm.marksObtained << ",\n";
            oss << "          \"max_marks\": " << fixed << setprecision(2) << sm.maxMarks << ",\n";
            oss << "          \"teacher\": \"" << escapeJson(sm.teacherName) << "\"\n";
            oss << "        }" << (j + 1 < s.subjects.size() ? "," : "") << "\n";
        }
        oss << "      ],\n";

        // Greedy Study Plan output
        oss << "      \"greedy_plan\": {\n";
        oss << "        \"budget_hours\": " << fixed << setprecision(1) << s.greedyPlan.totalBudgetHours << ",\n";
        oss << "        \"projected_marks_gain\": " << fixed << setprecision(2) << s.greedyPlan.totalProjectedMarksGain << ",\n";
        oss << "        \"projected_new_percentage\": " << fixed << setprecision(2) << s.greedyPlan.projectedNewPercentage << ",\n";
        oss << "        \"current_rank\": " << s.greedyPlan.currentRank << ",\n";
        oss << "        \"projected_new_rank\": " << s.greedyPlan.projectedNewRank << ",\n";
        oss << "        \"rank_improvement\": " << s.greedyPlan.rankImprovement << ",\n";
        oss << "        \"recommendations\": [\n";
        for (size_t k = 0; k < s.greedyPlan.recommendations.size(); k++) {
            const auto& gp = s.greedyPlan.recommendations[k];
            oss << "          {\n";
            oss << "            \"code\": \"" << escapeJson(gp.subjectCode) << "\",\n";
            oss << "            \"name\": \"" << escapeJson(gp.subjectName) << "\",\n";
            oss << "            \"current_marks\": " << fixed << setprecision(2) << gp.currentMarks << ",\n";
            oss << "            \"max_marks\": " << fixed << setprecision(2) << gp.maxMarks << ",\n";
            oss << "            \"hours_allocated\": " << fixed << setprecision(1) << gp.hoursAllocated << ",\n";
            oss << "            \"projected_marks_gain\": " << fixed << setprecision(2) << gp.projectedMarksGain << ",\n";
            oss << "            \"projected_new_marks\": " << fixed << setprecision(2) << gp.projectedNewMarks << ",\n";
            oss << "            \"marginal_ratio\": " << fixed << setprecision(2) << gp.marginalReturnRatio << "\n";
            oss << "          }" << (k + 1 < s.greedyPlan.recommendations.size() ? "," : "") << "\n";
        }
        oss << "        ]\n";
        oss << "      }\n";

        oss << "    }" << (i + 1 < students.size() ? "," : "") << "\n";
    }
    oss << "  ],\n";

    // Class statistics
    oss << "  \"class_analysis\": {\n";
    size_t count = 0;
    for (const auto& pair : classStatsMap) {
        int cId = pair.first;
        const auto& cs = pair.second;
        oss << "    \"" << cId << "\": {\n";
        oss << "      \"class_id\": " << cs.classId << ",\n";
        oss << "      \"class_name\": \"" << escapeJson(cs.className) << "\",\n";
        oss << "      \"total_students\": " << cs.totalStudents << ",\n";
        oss << "      \"average_percentage\": " << fixed << setprecision(2) << cs.averagePercentage << ",\n";
        oss << "      \"highest_percentage\": " << fixed << setprecision(2) << cs.highestPercentage << ",\n";
        oss << "      \"lowest_percentage\": " << fixed << setprecision(2) << cs.lowestPercentage << ",\n";
        oss << "      \"median_percentage\": " << fixed << setprecision(2) << cs.medianPercentage << ",\n";
        oss << "      \"standard_deviation\": " << fixed << setprecision(2) << cs.standardDeviation << ",\n";

        // Subject averages
        oss << "      \"subject_averages\": {\n";
        size_t sjCount = 0;
        for (const auto& sa : cs.subjectAverages) {
            oss << "        \"" << escapeJson(sa.first) << "\": " << fixed << setprecision(2) << sa.second;
            sjCount++;
            if (sjCount < cs.subjectAverages.size()) oss << ",";
            oss << "\n";
        }
        oss << "      }\n";
        oss << "    }" << (++count < classStatsMap.size() ? "," : "") << "\n";
    }
    oss << "  }\n";
    oss << "}\n";
    return oss.str();
}

// Minimal JSON Parser for incoming student marks payload
bool parseStudentsFromJson(const string& jsonStr, vector<StudentRecord>& outStudents) {
    outStudents.clear();
    size_t pos = 0;
    while ((pos = jsonStr.find("\"student_id\"", pos)) != string::npos) {
        StudentRecord s;
        // Extract student_id
        size_t colon = jsonStr.find(":", pos);
        size_t comma = jsonStr.find_first_of(",}\n", colon);
        s.studentId = stoi(jsonStr.substr(colon + 1, comma - colon - 1));

        // Extract roll_no
        size_t rPos = jsonStr.find("\"roll_no\"", pos);
        if (rPos != string::npos && rPos < pos + 300) {
            size_t q1 = jsonStr.find("\"", rPos + 9);
            size_t q2 = jsonStr.find("\"", q1 + 1);
            s.rollNo = jsonStr.substr(q1 + 1, q2 - q1 - 1);
        }

        // Extract name
        size_t nPos = jsonStr.find("\"name\"", pos);
        if (nPos != string::npos && nPos < pos + 300) {
            size_t q1 = jsonStr.find("\"", nPos + 6);
            size_t q2 = jsonStr.find("\"", q1 + 1);
            s.name = jsonStr.substr(q1 + 1, q2 - q1 - 1);
        }

        // Extract class_id
        size_t cPos = jsonStr.find("\"class_id\"", pos);
        if (cPos != string::npos && cPos < pos + 300) {
            size_t cColon = jsonStr.find(":", cPos);
            size_t cComma = jsonStr.find_first_of(",}\n", cColon);
            s.classId = stoi(jsonStr.substr(cColon + 1, cComma - cColon - 1));
        }

        // Extract class_name
        size_t cnPos = jsonStr.find("\"class_name\"", pos);
        if (cnPos != string::npos && cnPos < pos + 300) {
            size_t q1 = jsonStr.find("\"", cnPos + 12);
            size_t q2 = jsonStr.find("\"", q1 + 1);
            s.className = jsonStr.substr(q1 + 1, q2 - q1 - 1);
        }

        // Extract subjects array inside this student
        size_t subArrayPos = jsonStr.find("\"subjects\"", pos);
        size_t nextStudentPos = jsonStr.find("\"student_id\"", pos + 12);
        if (subArrayPos != string::npos && (nextStudentPos == string::npos || subArrayPos < nextStudentPos)) {
            size_t subEndPos = jsonStr.find("]", subArrayPos);
            size_t smPos = subArrayPos;
            while ((smPos = jsonStr.find("\"code\"", smPos)) != string::npos && smPos < subEndPos) {
                SubjectMark sm;
                // Code
                size_t q1 = jsonStr.find("\"", smPos + 6);
                size_t q2 = jsonStr.find("\"", q1 + 1);
                sm.subjectCode = jsonStr.substr(q1 + 1, q2 - q1 - 1);

                // Name
                size_t smnPos = jsonStr.find("\"name\"", smPos);
                if (smnPos != string::npos && smnPos < subEndPos) {
                    size_t sq1 = jsonStr.find("\"", smnPos + 6);
                    size_t sq2 = jsonStr.find("\"", sq1 + 1);
                    sm.subjectName = jsonStr.substr(sq1 + 1, sq2 - sq1 - 1);
                }

                // Marks
                size_t mPos = jsonStr.find("\"marks\"", smPos);
                if (mPos != string::npos && mPos < subEndPos) {
                    size_t mColon = jsonStr.find(":", mPos);
                    size_t mComma = jsonStr.find_first_of(",}\n", mColon);
                    sm.marksObtained = stod(jsonStr.substr(mColon + 1, mComma - mColon - 1));
                }

                // Max Marks
                size_t mmPos = jsonStr.find("\"max_marks\"", smPos);
                if (mmPos != string::npos && mmPos < subEndPos) {
                    size_t mmColon = jsonStr.find(":", mmPos);
                    size_t mmComma = jsonStr.find_first_of(",}\n", mmColon);
                    sm.maxMarks = stod(jsonStr.substr(mmColon + 1, mmComma - mmColon - 1));
                } else {
                    sm.maxMarks = 100.0;
                }

                // Teacher
                size_t tPos = jsonStr.find("\"teacher\"", smPos);
                if (tPos != string::npos && tPos < subEndPos) {
                    size_t tq1 = jsonStr.find("\"", tPos + 9);
                    size_t tq2 = jsonStr.find("\"", tq1 + 1);
                    sm.teacherName = jsonStr.substr(tq1 + 1, tq2 - tq1 - 1);
                }

                s.subjects.push_back(sm);
                smPos = jsonStr.find_first_of("{}", smPos + 6);
            }
        }

        outStudents.push_back(s);
        pos = (nextStudentPos != string::npos) ? nextStudentPos : jsonStr.length();
    }
    return !outStudents.empty();
}

// ============================================================================
// CONSOLE INTERACTIVE MODE & DEMO FOR VIVA / LAB EVALUATION
// ============================================================================
void runInteractiveDemo() {
    cout << "\n===================================================================\n";
    cout << "   STUDENT RANKING & PERFORMANCE SYSTEM - C++ DSA ENGINE\n";
    cout << "   Algorithms: Max-Heap | MergeSort | Greedy Grade Optimizer\n";
    cout << "===================================================================\n\n";

    // Create realistic sample student records
    vector<StudentRecord> sampleStudents;

    StudentRecord s1;
    s1.studentId = 1; s1.rollNo = "ST101"; s1.name = "Aarav Sharma"; s1.classId = 1; s1.className = "CSE-Year2 A";
    s1.subjects = {
        {"CS201", "Data Structures", 95.0, 100.0, "Prof. Sarah Johnson"},
        {"CS202", "Algorithms", 91.0, 100.0, "Prof. Alan Turing"},
        {"CS203", "DBMS", 89.0, 100.0, "Prof. Alan Turing"},
        {"CS204", "Discrete Math", 93.5, 100.0, "Prof. Ada Lovelace"}
    };

    StudentRecord s2;
    s2.studentId = 2; s2.rollNo = "ST102"; s2.name = "Diya Patel"; s2.classId = 1; s2.className = "CSE-Year2 A";
    s2.subjects = {
        {"CS201", "Data Structures", 88.5, 100.0, "Prof. Sarah Johnson"},
        {"CS202", "Algorithms", 84.0, 100.0, "Prof. Alan Turing"},
        {"CS203", "DBMS", 90.0, 100.0, "Prof. Alan Turing"},
        {"CS204", "Discrete Math", 86.0, 100.0, "Prof. Ada Lovelace"}
    };

    StudentRecord s3;
    s3.studentId = 4; s3.rollNo = "ST104"; s3.name = "Ananya Iyer"; s3.classId = 1; s3.className = "CSE-Year2 A";
    s3.subjects = {
        {"CS201", "Data Structures", 98.0, 100.0, "Prof. Sarah Johnson"},
        {"CS202", "Algorithms", 94.0, 100.0, "Prof. Alan Turing"},
        {"CS203", "DBMS", 96.5, 100.0, "Prof. Alan Turing"},
        {"CS204", "Discrete Math", 97.0, 100.0, "Prof. Ada Lovelace"}
    };

    StudentRecord s4;
    s4.studentId = 5; s4.rollNo = "ST105"; s4.name = "Vikram Singh"; s4.classId = 1; s4.className = "CSE-Year2 A";
    s4.subjects = {
        {"CS201", "Data Structures", 64.5, 100.0, "Prof. Sarah Johnson"},
        {"CS202", "Algorithms", 68.0, 100.0, "Prof. Alan Turing"},
        {"CS203", "DBMS", 70.0, 100.0, "Prof. Alan Turing"},
        {"CS204", "Discrete Math", 62.0, 100.0, "Prof. Ada Lovelace"}
    };

    sampleStudents.push_back(s1);
    sampleStudents.push_back(s2);
    sampleStudents.push_back(s3);
    sampleStudents.push_back(s4);

    map<int, ClassStats> statsMap;
    calculateAnalytics(sampleStudents, statsMap);

    cout << "[1] DEMONSTRATING CUSTOM MAX-HEAP EXTRACTION (PRIORITY QUEUE):\n";
    StudentMaxHeap heap;
    for (const auto& s : sampleStudents) {
        heap.insert(s);
        cout << " -> Inserted into Max-Heap: " << s.name << " (" << fixed << setprecision(2) << s.percentage << "%)\n";
    }

    cout << "\nExtracting from Max-Heap in Priority Order:\n";
    int rankOrder = 1;
    while (!heap.isEmpty()) {
        StudentRecord top = heap.extractMax();
        cout << " Rank #" << rankOrder++ << ": " << top.name 
             << " | Roll: " << top.rollNo 
             << " | Marks: " << top.totalMarks << "/" << top.totalMaxMarks
             << " (" << top.percentage << "%) - " << top.performanceTier << "\n";
    }

    cout << "\n[2] DEMONSTRATING CLASS-WISE STATISTICAL ANALYSIS:\n";
    for (const auto& pair : statsMap) {
        const auto& cs = pair.second;
        cout << "Class: " << cs.className << "\n";
        cout << " - Total Students Analyzed: " << cs.totalStudents << "\n";
        cout << " - Class Average: " << cs.averagePercentage << "%\n";
        cout << " - Class Highest: " << cs.highestPercentage << "%\n";
        cout << " - Class Lowest:  " << cs.lowestPercentage << "%\n";
        cout << " - Median Score:  " << cs.medianPercentage << "%\n";
        cout << " - Standard Dev:  " << cs.standardDeviation << "\n";
    }

    cout << "\n[3] DEMONSTRATING GREEDY GRADE OPTIMIZER (FRACTIONAL KNAPSACK STRATEGY):\n";
    cout << "Simulating revision recommendation for Student: " << sampleStudents.back().name << "\n";
    cout << "Current Score: " << sampleStudents.back().percentage << "% | Current Class Rank: #" << sampleStudents.back().classRank << "\n";
    cout << "Study Budget Available: " << sampleStudents.back().greedyPlan.totalBudgetHours << " Hours\n";
    cout << "\nGreedy Allocation Strategy (Sorted by Marginal Return Ratio):\n";
    for (const auto& rec : sampleStudents.back().greedyPlan.recommendations) {
        if (rec.hoursAllocated > 0) {
            cout << " -> Subject: " << rec.subjectName 
                 << " | Return Ratio: " << fixed << setprecision(2) << rec.marginalReturnRatio << " pts/hr"
                 << " | Allocated: " << rec.hoursAllocated << " hrs"
                 << " | Expected Gain: +" << rec.projectedMarksGain << " marks"
                 << " (New: " << rec.projectedNewMarks << "/" << rec.maxMarks << ")\n";
        }
    }
    cout << "\nOutcome of Greedy Allocation:\n";
    cout << " - Total Projected Marks Gain: +" << sampleStudents.back().greedyPlan.totalProjectedMarksGain << " Marks\n";
    cout << " - Projected New Percentage:   " << sampleStudents.back().greedyPlan.projectedNewPercentage << "%\n";
    cout << " - Projected New Class Rank:   #" << sampleStudents.back().greedyPlan.projectedNewRank 
         << " (Rank Boost: +" << sampleStudents.back().greedyPlan.rankImprovement << " positions!)\n";

    cout << "\n===================================================================\n";
}

// ============================================================================
// MAIN ENTRY POINT
// Accepts input from stdin or file, runs algorithms, outputs JSON or Console
// ============================================================================
int main(int argc, char* argv[]) {
    if (argc == 1) {
        string inputData = "";
        string line;
        
        while (getline(cin, line)) {
            inputData += line + "\n";
        }

        if (inputData.find("\"student_id\"") != string::npos) {
            vector<StudentRecord> students;
            map<int, ClassStats> classStatsMap;
            parseStudentsFromJson(inputData, students);
            calculateAnalytics(students, classStatsMap);
            cout << serializeResultsToJson(students, classStatsMap);
            return 0;
        } else {
            runInteractiveDemo();
            return 0;
        }
    }

    string mode = argv[1];
    if (mode == "--demo" || mode == "-d") {
        runInteractiveDemo();
        return 0;
    }

    if (mode == "--file" && argc >= 3) {
        ifstream inFile(argv[2]);
        if (!inFile) {
            cerr << "Error opening file: " << argv[2] << "\n";
            return 1;
        }
        string inputData((istreambuf_iterator<char>(inFile)), istreambuf_iterator<char>());
        vector<StudentRecord> students;
        map<int, ClassStats> classStatsMap;
        parseStudentsFromJson(inputData, students);
        calculateAnalytics(students, classStatsMap);
        cout << serializeResultsToJson(students, classStatsMap);
        return 0;
    }

    return 0;
}
