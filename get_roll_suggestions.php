<?php
include 'studentlate_db.php';

$year   = $_POST['year']   ?? '';
$branch = $_POST['branch'] ?? '';
$term   = $_POST['term']   ?? '';
$context = $_POST['context'] ?? 'main'; // 'main' or 'report'

if ($year && $branch && $term) {
    $stmt = $conn->prepare("
        SELECT s.roll_number, s.full_name
        FROM signup s
        JOIN student_assignment sa ON s.id = sa.signup_id
        WHERE sa.year = ? 
          AND sa.branch = ?
          AND (s.roll_number LIKE ? OR s.full_name LIKE ?)
        ORDER BY s.roll_number ASC
    ");
    $like = "%$term%";
    $stmt->bind_param("ssss", $year, $branch, $like, $like);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $roll = htmlspecialchars($row['roll_number']);
            $name = htmlspecialchars($row['full_name']);
            
            // Different click handlers for main form vs reports
            if ($context === 'report') {
                echo "<div class='suggestion' onclick=\"selectReportRoll('$roll')\">$roll - $name</div>";
            } else {
                echo "<div class='suggestion' onclick=\"selectRoll('$roll')\">$roll - $name</div>";
            }
        }
    } else {
        echo "<div class='suggestion'>No results found</div>";
    }

    $stmt->close();
}
?>
