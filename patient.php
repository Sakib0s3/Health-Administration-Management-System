<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'patient') {
    header("Location: index.html");
    exit();
}
$conn = new mysqli("localhost", "root", "", "health_admin");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Get patient ID
$sql = "SELECT id FROM patients WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();
$patient_id = $patient['id'];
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
            background: #333;
            color: #fff;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        .action-button:hover {
            background: #555;
        }
        p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <header>
        <h1>Patient Dashboard</h1>
        <a href="logout.php" class="logout">Logout</a>
    </header>
    <div class="container">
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
                </tr>
                <?php
                $sql = "SELECT d.name, a.appointment_date, a.status 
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
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>No appointments found</td></tr>";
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
                        WHERE b.patient_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $patient_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['appointment_date']) . "</td>";
                        echo "<td>$" . htmlspecialchars($row['amount']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                        echo "<td>";
                        if ($row['status'] == 'pending') {
                            echo "<form action='patient.php' method='POST' style='display:inline;'>";
                            echo "<input type='hidden' name='bill_id' value='" . $row['id'] . "'>";
                            echo "<button type='submit' name='pay_bill' class='action-button'>Pay</button>";
                            echo "</form>";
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
    } elseif (isset($_POST['pay_bill'])) {
        $bill_id = $_POST['bill_id'];

        // Update bill status to paid
        $sql = "UPDATE bills SET status = 'paid' WHERE id = ? AND patient_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $bill_id, $patient_id);
        if ($stmt->execute()) {
            echo "<p style='color: green;'>Bill paid successfully</p>";
        } else {
            echo "<p style='color: red;'>Error paying bill</p>";
        }
    }
}
$conn->close();
?>
</body>
</html>