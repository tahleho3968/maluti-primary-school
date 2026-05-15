<?php
require '../includes/db_connect.php';

$class = $_GET['class'] ?? '';
$term = $_GET['term'] ?? '';

function getTermDateRange($term) {
    switch (strtolower($term)) {
        case 'term 1': return ['2025-01-01', '2025-04-30'];
        case 'term 2': return ['2025-05-01', '2025-08-31'];
        case 'term 3': return ['2025-09-01', '2025-12-31'];
        default: return ['2025-01-01', '2025-12-31'];
    }
}

// Average Exam Scores per Subject
$examStmt = $pdo->prepare("SELECT subject, AVG(score) as avg_score FROM exam_results er
    JOIN student_profiles sp ON er.student_id = sp.user_id
    WHERE sp.class = ? GROUP BY subject");
$examStmt->execute([$class]);
$examData = $examStmt->fetchAll(PDO::FETCH_ASSOC);

// Attendance Data
[$termStart, $termEnd] = getTermDateRange($term);
$attStmt = $pdo->prepare("SELECT a.status, COUNT(*) as count FROM attendance a
    JOIN student_profiles sp ON a.student_id = sp.user_id
    WHERE sp.class = ? AND a.date BETWEEN ? AND ? GROUP BY a.status");
$attStmt->execute([$class, $termStart, $termEnd]);
$attendanceData = $attStmt->fetchAll(PDO::FETCH_ASSOC);

// School Fees Data
$feesStmt = $pdo->prepare("SELECT 
    SUM(amount_paid) AS total_paid, 
    SUM(total_due - amount_paid) AS total_due
    FROM fees f
    JOIN student_profiles sp ON f.student_id = sp.user_id
    WHERE sp.class = ? AND f.term = ?");
$feesStmt->execute([$class, $term]);
$feeData = $feesStmt->fetch(PDO::FETCH_ASSOC);
?>

<canvas id="examBarChart" width="400" height="200"></canvas>
<canvas id="attendancePieChart" width="400" height="200"></canvas>
<canvas id="feePieChart" width="400" height="200"></canvas>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const examData = <?php echo json_encode($examData); ?>;
const attendanceData = <?php echo json_encode($attendanceData); ?>;
const feeData = <?php echo json_encode($feeData); ?>;

// Exam Scores Bar Chart
new Chart(document.getElementById('examBarChart'), {
    type: 'bar',
    data: {
        labels: examData.map(row => row.subject),
        datasets: [{
            label: 'Average Score',
            data: examData.map(row => row.avg_score),
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {responsive: true, scales: {y: {beginAtZero: true}}}
});

// Attendance Pie Chart
new Chart(document.getElementById('attendancePieChart'), {
    type: 'pie',
    data: {
        labels: attendanceData.map(row => row.status),
        datasets: [{
            data: attendanceData.map(row => row.count),
            backgroundColor: ['#4caf50', '#f44336']
        }]
    },
    options: {responsive: true}
});

// Fees Pie Chart
new Chart(document.getElementById('feePieChart'), {
    type: 'pie',
    data: {
        labels: ['Total Paid', 'Amount Due'],
        datasets: [{
            data: [feeData.total_paid || 0, feeData.total_due || 0],
            backgroundColor: ['#2196f3', '#ff9800']
        }]
    },
    options: {responsive: true}
});
</script>
