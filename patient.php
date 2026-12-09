<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'patient') {
    header("Location: index.html");
    exit();
}
require_once __DIR__ . '/config.php';

$user_id = $_SESSION['user_id'];

// Get patient ID
$sql = "SELECT id FROM patients WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();
$patient_id = $patient['id'];

// Handle form actions first
mysqli_report(MYSQLI_REPORT_OFF);
ob_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['book_appointment'])) {
        $doctor_id = $_POST['doctor_id'];
        $appointment_date = $_POST['appointment_date'];

        // Get doctor name for success message
        $sql = "SELECT name FROM doctors WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $doctor = $result->fetch_assoc();
        $doctor_name = $doctor['name'];

        // Insert appointment
        $sql = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, status) VALUES (?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $patient_id, $doctor_id, $appointment_date);
        if ($stmt->execute()) {
            echo "<p style='color: green;'>Appointment booked with " . htmlspecialchars($doctor_name) . "</p>";
        } else {
            echo "<p style='color: red;'>Error booking appointment</p>";
        }
    } elseif (isset($_POST['cancel'])) {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $_POST['appointment_id'], $patient_id);
        $stmt->execute();
        echo $stmt->affected_rows == 1 ? "<p style='color: green;'>Appointment cancelled</p>" : "<p style='color: red;'>Could not cancel</p>";
    } elseif (isset($_POST['pay_bill'])) {
        $bill_id = $_POST['bill_id'];

        // Update bill status to paid
        $sql = "UPDATE bills b JOIN appointments a ON b.appointment_id = a.id SET b.status = 'paid', b.paid_at = NOW() WHERE b.id = ? AND a.patient_id = ? AND b.status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $bill_id, $patient_id);
        if ($stmt->execute() && $stmt->affected_rows == 1) {
            echo "<p style='color: green;'>Bill paid successfully</p>";
        } else {
            echo "<p style='color: red;'>Could not pay this bill</p>";
        }
    }
}
$flash = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #E6ECEC;
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .left-background {
            width: 50%;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background-image: url('images/charcoal_sketch.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-color: rgba(255, 255, 255, 0.9);
            z-index: 0;
        }
        .container {
            width: 50%;
            margin-left: 50%;
            background-color: #FFFFFF;
            border-radius: 10px;
            padding: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #007B82;
            position: relative;
            z-index: 1;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 70vh;
        }
        header {
            background: #00555B;
            color: #FFFFFF;
            padding: 10px 0;
            text-align: center;
            position: relative;
            border-radius: 10px 10px 0 0;
            margin: -10px -10px 10px -10px;
            width: 100%;
        }
        .logout {
            position: absolute;
            top: 8px;
            right: 10px;
            color: #FFFFFF;
            text-decoration: none;
            background: #007B82;
            border: 1px solid #FFFFFF;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            transition: background 0.3s;
        }
        .logout:hover {
            background: #00555B;
        }
        .form-container {
            background: #F5F9F9;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            width: 100%;
        }
        .list-container {
            background: #F5F9F9;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            width: 100%;
        }
        input, button, select {
            padding: 8px;
            margin: 3px 0;
            width: 100%;
            box-sizing: border-box;
            background-color: #FFFFFF;
            border: 1px solid #007B82;
            border-radius: 5px;
            color: #333333;
            font-size: 12px;
        }
        button {
            background: #00555B;
            color: #FFFFFF;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            font-size: 14px;
            transition: background 0.3s;
        }
        button:hover {
            background: #007B82;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            background-color: #FFFFFF;
            border-radius: 5px;
            overflow: hidden;
            table-layout: fixed;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #007B82;
            color: #333333;
            font-size: 12px;
            word-wrap: break-word;
        }
        th {
            background: #00555B;
            color: #FFFFFF;
        }
        tr:hover {
            background: #E6ECEC;
        }
        .action-button {
            padding: 5px 10px;
            background: #00555B;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 12px;
        }
        .action-button:hover {
            background: #007B82;
        }
        .pay-button {
            background-color: #DC3545;
        }
        .pay-button:hover {
            background-color: #A71D2A;
        }
        .paid-checkmark {
            display: inline-block;
            width: 20px;
            height: 20px;
            background-color: #28A745;
            color: #FFFFFF;
            border-radius: 50%;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
        }
        p {
            margin: 3px 0;
            color: #333333;
            font-size: 12px;
        }
        p[style*="color: green"] {
            color: #28A745 !important;
        }
        p[style*="color: red"] {
            color: #DC3545 !important;
        }
        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            .left-background {
                position: static;
                width: 100%;
                height: 200px;
            }
            .container {
                width: 90%;
                margin-left: 5%;
                margin-top: 200px;
                padding: 8px;
                min-height: auto;
                justify-content: flex-start;
                align-items: stretch;
            }
            input, button, select, th, td, .action-button, p {
                font-size: 11px;
            }
            .form-container, .list-container {
                padding: 8px;
            }
            .logout {
                font-size: 11px;
                padding: 5px 10px;
            }
            .paid-checkmark {
                width: 18px;
                height: 18px;
                line-height: 18px;
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="left-background"></div>
    <div class="container">
        <header>
            <h1>Patient Dashboard</h1>
            <a href="logout.php" class="logout">Logout</a>
        </header>
        <?php echo $flash; ?>
        <!-- Book Appointment -->
        <div class="form-container">
            <h2>Book Appointment with a Specific Doctor</h2>
            <form action="patient.php" method="POST">
                <select name="doctor_id" required>
                    <option value="">Select Doctor</option>
                    <?php
                    $sql = "SELECT d.id, d.name, d.specialty 
                            FROM doctors d 
                            JOIN users u ON d.user_id = u.id 
                            WHERE u.role = 'doctor'";
                    $result = $conn->query($sql);
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . " (" . htmlspecialchars($row['specialty']) . ")</option>";
                    }
                    ?>
                </select>
                <input type="datetime-local" name="appointment_date" required>
                <button type="submit" name="book_appointment">Book Appointment</button>
            </form>
        </div>
        <!-- Appointments List -->
        <div class="list-container">
            <h2>Your Appointments</h2>
            <table>
                <tr>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT a.id, d.name, a.appointment_date, a.status 
                        FROM appointments a 
                        JOIN doctors d ON a.doctor_id = d.id 
                        WHERE a.patient_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_date']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                        echo "<td>";
                        if ($row['status'] == 'pending') {
                            echo "<form action='patient.php' method='POST'><input type='hidden' name='appointment_id' value='" . $row['id'] . "'><button type='submit' name='cancel' class='action-button'>Cancel</button></form>";
                        }
                        echo "</td></tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No appointments found</td></tr>";
                }
                ?>
            </table>
        </div>
        <!-- Prescriptions List -->
        <div class="list-container">
            <h2>Your Prescriptions</h2>
            <table>
                <tr>
                    <th>Appointment Date</th>
                    <th>Medication</th>
                    <th>Dosage</th>
                </tr>
                <?php
                $sql = "SELECT a.appointment_date, p.medication, p.dosage 
                        FROM prescriptions p 
                        JOIN appointments a ON p.appointment_id = a.id 
                        WHERE a.patient_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['appointment_date']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['medication']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['dosage']) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>No prescriptions found</td></tr>";
                }
                ?>
            </table>
        </div>
        <!-- Bills List -->
        <div class="list-container">
            <h2>Your Bills</h2>
            <table>
                <tr>
                    <th>Appointment Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT b.id, a.appointment_date, b.amount, b.status 
                        FROM bills b 
                        JOIN appointments a ON b.appointment_id = a.id 
                        WHERE a.patient_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['appointment_date']) . "</td>";
                        echo "<td>$" . htmlspecialchars($row['amount']) . "</td>";
                        echo "<td" . ($row['status'] == 'paid' ? ' style="color: #28A745;"' : ' style="color: #DC3545;"') . ">" . htmlspecialchars($row['status']) . "</td>";
                        echo "<td>";
                        if ($row['status'] == 'pending') {
                            echo "<form action='patient.php' method='POST' style='display:inline;'>";
                            echo "<input type='hidden' name='bill_id' value='" . $row['id'] . "'>";
                            echo "<button type='submit' name='pay_bill' class='action-button pay-button'>Pay</button>";
                            echo "</form>";
                        } else {
                            echo "<span class='paid-checkmark'>✔</span>";
                        }
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No bills found</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
<?php
$conn->close();
?>
</body>
</html>
