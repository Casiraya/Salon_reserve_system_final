<?php
require_once "../../config/database.php";
header('Content-Type: application/json');

$period = $_GET['period'] ?? 'daily'; // Default to daily if not specified

try {
    $data = [];
    
    // 1. CARDS DATA
    $data['staffCount'] = $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn();
    $data['activeStaffCount'] = $pdo->query("SELECT COUNT(*) FROM staff WHERE status = 'active'")->fetchColumn();
    $data['customerCount'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $data['appointmentCount'] = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
    
    $stmt = $pdo->query("SELECT SUM(s.price) FROM appointments a JOIN services s ON a.service_id = s.service_id WHERE a.status = 'completed'");
    $data['totalRevenue'] = $stmt->fetchColumn() ?: 0;

    // 2. REVENUE CHART (Last 7 Days)
    $stmt = $pdo->query("
        SELECT DATE(a.appointment_datetime) as day, SUM(s.price) as amount
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        WHERE a.status = 'completed' AND a.appointment_datetime >= DATE(NOW()) - INTERVAL 7 DAY
        GROUP BY day
        ORDER BY day ASC
    ");
    $revenueRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['revenueChart'] = [];
    foreach($revenueRaw as $row) {
        $data['revenueChart'][] = [
            'label' => date("M d", strtotime($row['day'])),
            'amount' => (float)$row['amount']
        ];
    }

    // 3. SERVICE POPULARITY
    $stmt = $pdo->query("
        SELECT s.service_name, COUNT(*) as bookings
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        WHERE a.status = 'completed'
        GROUP BY s.service_id
        ORDER BY bookings DESC
        LIMIT 5
    ");
    $data['serviceChart'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. STAFF PERFORMANCE
    $stmt = $pdo->query("
        SELECT st.first_name, st.last_name, COUNT(*) as completed_appointments
        FROM appointments a
        JOIN staff st ON a.staff_id = st.staff_id
        WHERE a.status = 'completed'
        GROUP BY st.staff_id
        ORDER BY completed_appointments DESC
        LIMIT 5
    ");
    $data['staffChart'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. SALES REPORT (Dynamic based on ?period=)
    if ($period === 'monthly') {
        // Last 12 Months
        $stmt = $pdo->query("
            SELECT DATE_FORMAT(a.appointment_datetime, '%Y-%m') as label, SUM(s.price) as amount
            FROM appointments a
            JOIN services s ON a.service_id = s.service_id
            WHERE a.status='completed' AND a.appointment_datetime >= DATE(NOW()) - INTERVAL 12 MONTH
            GROUP BY label
            ORDER BY label ASC
        ");
    } elseif ($period === 'yearly') {
        // Last 5 Years
        $stmt = $pdo->query("
            SELECT YEAR(a.appointment_datetime) as label, SUM(s.price) as amount
            FROM appointments a
            JOIN services s ON a.service_id = s.service_id
            WHERE a.status='completed'
            GROUP BY label
            ORDER BY label ASC
        ");
    } else {
        // Default: Daily (Last 7 Days)
        $stmt = $pdo->query("
            SELECT DATE(a.appointment_datetime) as label, SUM(s.price) as amount
            FROM appointments a
            JOIN services s ON a.service_id = s.service_id
            WHERE a.status='completed' AND a.appointment_datetime >= DATE(NOW()) - INTERVAL 7 DAY
            GROUP BY label
            ORDER BY label ASC
        ");
    }
    
    $salesRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['salesChart'] = [];
    
    // Format labels for cleaner display
    foreach($salesRaw as $row) {
        $label = $row['label'];
        // Format Monthly nicely (e.g., "2025-11" -> "Nov 2025")
        if($period === 'monthly') {
            $label = date("M Y", strtotime($row['label'] . "-01"));
        } 
        // Format Daily nicely (e.g., "2025-11-25" -> "Nov 25")
        elseif($period === 'daily') {
            $label = date("M d", strtotime($row['label']));
        }
        
        $data['salesChart'][] = [
            'label' => $label,
            'amount' => (float)$row['amount']
        ];
    }

    // 6. UPCOMING APPOINTMENTS HTML
    $stmt = $pdo->query("
        SELECT a.appointment_id, a.appointment_datetime, a.status, 
               u.first_name AS customer_first, u.last_name AS customer_last, 
               s.first_name AS staff_first, s.last_name AS staff_last, 
               se.service_name AS service_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.user_id
        LEFT JOIN staff s ON a.staff_id = s.staff_id
        LEFT JOIN services se ON a.service_id = se.service_id
        WHERE a.appointment_datetime >= NOW()
        ORDER BY a.appointment_datetime ASC
        LIMIT 5
    ");
    $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $html = '';
    if(empty($upcoming)) {
        $html = '<p class="no-appointments">No upcoming appointments.</p>';
    } else {
        $html .= '<table class="appointments-table"><thead><tr><th>Customer</th><th>Staff</th><th>Service</th><th>Date & Time</th><th>Status</th></tr></thead><tbody>';
        foreach($upcoming as $appt) {
            $statusClass = strtolower($appt['status']);
            $date = date("M d, Y H:i", strtotime($appt['appointment_datetime']));
            $custName = htmlspecialchars($appt['customer_first'] . ' ' . $appt['customer_last']);
            $staffName = htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last']);
            $service = htmlspecialchars($appt['service_name']);
            $status = ucfirst($appt['status']);
            
            $html .= "<tr>
                <td>{$custName}</td>
                <td>{$staffName}</td>
                <td>{$service}</td>
                <td>{$date}</td>
                <td><span class='status {$statusClass}'>{$status}</span></td>
            </tr>";
        }
        $html .= '</tbody></table>';
    }
    $data['upcomingHtml'] = $html;

    echo json_encode($data);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>