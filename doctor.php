<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'doctor') {
    header("Location: index.html");
    exit();
}
require_once __DIR__ . '/config.php';

$user_id = $_SESSION['user_id'];

// Get doctor ID
$sql = "SELECT id FROM doctors WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_id = $doctor['id'];

// Handle form actions first
mysqli_report(MYSQLI_REPORT_OFF);
ob_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['accept'])) {
        $appointment_id = $_POST['appointment_id'];
        $patient_id = $_POST['patient_id'];

        // Accept and bill in one transaction
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE appointments SET status = 'accepted' WHERE id = ? AND doctor_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $appointment_id, $doctor_id);
        $stmt->execute();
        $ok = $stmt->affected_rows == 1;
        if ($ok) {
            $stmt = $conn->prepare("INSERT INTO bills (appointment_id, amount) SELECT ?, permanent_bill FROM doctors WHERE id = ?");
            $stmt->bind_param("ii", $appointment_id, $doctor_id);
            $ok = $stmt->execute();
        }
        if ($ok) {
            $conn->commit();
            echo "<p style='color: green;'>Appointment accepted and bill issued</p>";
        } else {
            $conn->rollback();
            echo "<p style='color: red;'>Could not accept appointment</p>";
        }
    } elseif (isset($_POST['add_prescription'])) {
        $appointment_id = $_POST['appointment_id'];
        $medication = $_POST['medication'];
        $dosage = $_POST['dosage'];
        $sql = "INSERT INTO prescriptions (appointment_id, medication, dosage) SELECT id, ?, ? FROM appointments WHERE id = ? AND doctor_id = ? AND status = 'accepted'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssii", $medication, $dosage, $appointment_id, $doctor_id);
        if ($stmt->execute() && $stmt->affected_rows == 1) {
            echo "<p style='color: green;'>Prescription added successfully</p>";
        } else {
            echo "<p style='color: red;'>Error adding prescription</p>";
        }
    } elseif (isset($_POST['add_bill'])) {
        $appointment_id = $_POST['appointment_id'];

        // Get patient_id from appointment
        $sql = "SELECT patient_id FROM appointments WHERE id = ? AND doctor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $appointment_id, $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $appointment = $result->fetch_assoc();
            $patient_id = $appointment['patient_id'];

            // Fetch doctor's permanent bill
            $sql = "SELECT permanent_bill FROM doctors WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $doctor_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $doctor = $result->fetch_assoc();
            $bill_amount = $doctor['permanent_bill'];

            // Insert bill
            $sql = "INSERT IGNORE INTO bills (appointment_id, amount) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("id", $appointment_id, $bill_amount);
            if ($stmt->execute() && $stmt->affected_rows == 1) {
                echo "<p style='color: green;'>Bill added successfully ($" . htmlspecialchars($bill_amount) . ")</p>";
            } else {
                echo "<p style='color: red;'>This appointment already has a bill</p>";
            }
        } else {
            echo "<p style='color: red;'>Error: Invalid appointment</p>";
        }
    }
}
$flash = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard</title>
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
            background-image: url('images/3.jpg');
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
            margin: 0 3px;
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
        }
    </style>
</head>
<body>
    <div class="left-background"></div>
    <div class="container">
        <header>
            <h1>Doctor Dashboard</h1>
            <a href="logout.php" class="logout">Logout</a>
        </header>
        <?php echo $flash; ?>
        <!-- Appointments List -->
        <div class="list-container">
            <h2>Your Appointments</h2>
            <table>
                <tr>
                    <th>Patient</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT a.id, p.id AS patient_id, p.name, a.appointment_date, a.status 
                        FROM appointments a 
                        JOIN patients p ON a.patient_id = p.id 
                        WHERE a.doctor_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $doctor_id);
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
                            echo "<form action='doctor.php' method='POST' style='display:inline;'>";
                            echo "<input type='hidden' name='appointment_id' value='" . $row['id'] . "'>";
                            echo "<input type='hidden' name='patient_id' value='" . $row['patient_id'] . "'>";
                            echo "<button type='submit' name='accept' class='action-button'>Accept</button>";
                            echo "</form>";
                        }
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No appointments found</td></tr>";
                }
                ?>
            </table>
        </div>
        <!-- Add Prescription -->
        <div class="form-container">
            <h2>Add Prescription</h2>
            <form action="doctor.php" method="POST">
                <select name="appointment_id" required>
                    <option value="">Select Appointment</option>
                    <?php
                    $sql = "SELECT a.id, p.name, a.appointment_date 
                            FROM appointments a 
                            JOIN patients p ON a.patient_id = p.id 
                            WHERE a.doctor_id = ? AND a.status = 'accepted'";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $doctor_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . " (" . htmlspecialchars($row['appointment_date']) . ")</option>";
                    }
                    ?>
                </select>
                <input type="text" name="medication" placeholder="Medication" required>
                <input type="text" name="dosage" placeholder="Dosage" required>
                <button type="submit" name="add_prescription">Add Prescription</button>
            </form>
        </div>
        <!-- Add Bill -->
        <div class="form-container">
            <h2>Add Bill</h2>
            <form action="doctor.php" method="POST">
                <select name="appointment_id" required>
                    <option value="">Select Appointment</option>
                    <?php
                    $sql = "SELECT a.id, p.name, a.appointment_date 
                            FROM appointments a 
                            JOIN patients p ON a.patient_id = p.id 
                            WHERE a.doctor_id = ? AND a.status = 'accepted'";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $doctor_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . " (" . htmlspecialchars($row['appointment_date']) . ")</option>";
                    }
                    ?>
                </select>
                <button type="submit" name="add_bill">Add Bill</button>
            </form>
        </div>
        <!-- Bills List -->
        <div class="list-container">
            <h2>Issued Bills</h2>
            <table>
                <tr>
                    <th>Patient</th>
                    <th>Appointment Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
                <?php
                $sql = "SELECT p.name, a.appointment_date, b.amount, b.status 
                        FROM bills b 
                        JOIN appointments a ON b.appointment_id = a.id 
                        JOIN patients p ON a.patient_id = p.id 
                        WHERE a.doctor_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $doctor_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_date']) . "</td>";
                        echo "<td>$" . htmlspecialchars($row['amount']) . "</td>";
                        echo "<td" . ($row['status'] == 'paid' ? ' style="color: #28A745;"' : ' style="color: #DC3545;"') . ">" . htmlspecialchars($row['status']) . "</td>";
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
