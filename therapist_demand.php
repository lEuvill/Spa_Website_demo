<?php
include 'db_connection.php';

$query = "
    SELECT 
        t.id,
        t.name,
        COUNT(a.id) AS total_sessions,
        SUM(a.actual_duration) AS total_minutes
    FROM therapists t
    LEFT JOIN appointments a 
        ON t.id = a.therapist_id 
        AND a.status = 'completed'
    GROUP BY t.id
    ORDER BY total_sessions DESC
";

$result = $conn->query($query);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
