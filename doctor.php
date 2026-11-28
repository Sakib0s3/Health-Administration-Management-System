<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'doctor') {
    header("Location: index.html");
    exit();
}
$conn = new mysqli("localhost", "root", "", "health_admin");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Get doctor ID
$sql = "SELECT id FROM doctors WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$doctor_id = $doctor['id'];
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
            background-color: #f4f4f4;
        }
        .container {
            width: 80%;
            margin: auto;
            overflow: hidden;
        }
        header {
            background: #333;
            color: #fff;
            padding: 10px 0;
            text-align: center;
            position: relative;
        }
        .logout {
            position: absolute;
            top: 5px;
            right: 20px;
            color: #fff;
            text-decoration: none;
            background: #555;
            border: 1px solid #fff;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 14px;
            transition: background 0.3s;
        }
        .logout:hover {
            background: #777;
            text-decoration: none;
        }
        .form-container {
            background: #fff;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .list-container {
            background: #fff;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        input, button, select {
            padding: 10px;
            margin: 5px 0;
            width: 100%;
            box-sizing: border-box;
        }
        button {
            background: #333;
            color: #fff;
            border: none;
            cursor: pointer;
        }
        button:hover {
            background: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #333;
            color: #fff;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .action-button {
            padding: 5px 10px;
            margin: 0 5px;
            background: #333;
            color: #fff;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        .action-button:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <header>
        <h1>Doctor Dashboard</h1>
        <a href="logout.php" class="logout">Logout</a>
    </header>
    <div class="container">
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
                $sql = "SELECT a.id, p.name, a.appointment_date, a.status 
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
                <input type="number" step="0.01" name="amount" placeholder="Amount (e.g., 50.00)" required>
                <select name="status" required>
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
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
                        JOIN patients p ON b.patient_id = p.id 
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
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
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
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['accept'])) {
        $appointment_id = $_POST['appointment_id'];
        $sql = "UPDATE appointments SET status = 'accepted' WHERE id = ? AND doctor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $appointment_id, $doctor_id);
        if ($stmt->execute()) {
            echo "<p style='color: green;'>Appointment accepted successfully</p>";
        } else {
            echo "<p style='color: red;'>Error accepting appointment</p>";
        }
    } elseif (isset($_POST['add_prescription'])) {
        $appointment_id = $_POST['appointment_id'];
        $medication = $_POST['medication'];
        $dosage = $_POST['dosage'];
        $sql = "INSERT INTO prescriptions (appointment_id, medication, dosage) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $appointment_id, $medication, $dosage);
        if ($stmt->execute()) {
            echo "<p style='color: green;'>Prescription added successfully</p>";
        } else {
            echo "<p style='color: red;'>Error adding prescription</p>";
        }
    } elseif (isset($_POST['add_bill'])) {
        $appointment_id = $_POST['appointment_id'];
        $amount = $_POST['amount'];
        $status = $_POST['status'];

        // Get patient_id from appointment
        $sql = "SELECT patient_id FROM appointments WHERE id = ? AND doctor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $appointment_id, $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $appointment = $result->fetch_assoc();
            $patient_id = $appointment['patient_id'];

            // Insert bill
            $sql = "INSERT INTO bills (patient_id, appointment_id, amount, status) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iids", $patient_id, $appointment_id, $amount, $status);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Bill added successfully</p>";
            } else {
                echo "<p style='color: red;'>Error adding bill</p>";
            }
        } else {
            echo "<p style='color: red;'>Error: Invalid appointment</p>";
        }
    }
}
$conn->close();
?>
</body>
</html>