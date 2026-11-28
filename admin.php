<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: index.html");
    exit();
}
$conn = new mysqli("localhost", "root", "", "health_admin");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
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
        <h1>Admin Dashboard</h1>
        <a href="logout.php" class="logout">Logout</a>
    </header>
    <div class="container">
        <!-- Add Doctor -->
        <div class="form-container">
            <h2>Add Doctor</h2>
            <form action="admin.php" method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="text" name="password" placeholder="Password" required>
                <input type="text" name="name" placeholder="Doctor Name" required>
                <input type="text" name="specialty" placeholder="Specialty" required>
                <input type="number" name="permanent_bill" placeholder="Permanent Visiting Bill" step="0.01" required>
                <button type="submit" name="add_doctor">Add Doctor</button>
            </form>
        </div>
        <!-- Doctors List -->
        <div class="list-container">
            <h2>Doctors</h2>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Specialty</th>
                    <th>Username</th>
                    <th>Permanent Bill</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT d.id, d.name, d.specialty, d.permanent_bill, u.username 
                        FROM doctors d 
                        JOIN users u ON d.user_id = u.id 
                        WHERE u.role = 'doctor'";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['specialty']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                        echo "<td>$" . htmlspecialchars($row['permanent_bill']) . "</td>";
                        echo "<td>";
                        echo "<form action='admin.php' method='POST' style='display:inline;'>";
                        echo "<input type='hidden' name='doctor_id' value='" . $row['id'] . "'>";
                        echo "<button type='submit' name='remove_doctor' class='action-button'>Remove</button>";
                        echo "</form>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>No doctors found</td></tr>";
                }
                ?>
            </table>
        </div>
        <!-- Add Patient -->
        <div class="form-container">
            <h2>Add Patient</h2>
            <form action="admin.php" method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="text" name="password" placeholder="Password" required>
                <input type="text" name="name" placeholder="Patient Name" required>
                <input type="date" name="dob" placeholder="Date of Birth" required>
                <button type="submit" name="add_patient">Add Patient</button>
            </form>
        </div>
        <!-- Patients List -->
        <div class="list-container">
            <h2>Patients</h2>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Date of Birth</th>
                    <th>Username</th>
                    <th>Action</th>
                </tr>
                <?php
                $sql = "SELECT p.id, p.name, p.dob, u.username 
                        FROM patients p 
                        JOIN users u ON p.user_id = u.id 
                        WHERE u.role = 'patient'";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['dob']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                        echo "<td>";
                        echo "<form action='admin.php' method='POST' style='display:inline;'>";
                        echo "<input type='hidden' name='patient_id' value='" . $row['id'] . "'>";
                        echo "<button type='submit' name='remove_patient' class='action-button'>Remove</button>";
                        echo "</form>";
                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No patients found</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_doctor'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        $name = $_POST['name'];
        $specialty = $_POST['specialty'];
        $permanent_bill = $_POST['permanent_bill'];

        // Check if username exists
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo "<p style='color: red;'>Error: Username already exists</p>";
        } else {
            // Add user
            $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, 'doctor')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $username, $password);
            $stmt->execute();
            $user_id = $conn->insert_id;

            // Add doctor
            $sql = "INSERT INTO doctors (user_id, name, specialty, permanent_bill) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issd", $user_id, $name, $specialty, $permanent_bill);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Doctor added successfully</p>";
            } else {
                echo "<p style='color: red;'>Error adding doctor</p>";
            }
        }
    } elseif (isset($_POST['add_patient'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        $name = $_POST['name'];
        $dob = $_POST['dob'];

        // Check if username exists
        $sql = "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo "<p style='color: red;'>Error: Username already exists</p>";
        } else {
            // Add user
            $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, 'patient')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $username, $password);
            $stmt->execute();
            $user_id = $conn->insert_id;

            // Add patient
            $sql = "INSERT INTO patients (user_id, name, dob) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $user_id, $name, $dob);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Patient added successfully</p>";
            } else {
                echo "<p style='color: red;'>Error adding patient</p>";
            }
        }
    } elseif (isset($_POST['remove_doctor'])) {
        $doctor_id = $_POST['doctor_id'];
        $sql = "SELECT user_id FROM doctors WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user_id = $result->fetch_assoc()['user_id'];
            $sql = "DELETE FROM doctors WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $doctor_id);
            $stmt->execute();
            $sql = "DELETE FROM users WHERE id = ? AND role = 'doctor'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Doctor removed successfully</p>";
            } else {
                echo "<p style='color: red;'>Error removing doctor</p>";
            }
        }
    } elseif (isset($_POST['remove_patient'])) {
        $patient_id = $_POST['patient_id'];
        $sql = "SELECT user_id FROM patients WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $patient_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user_id = $result->fetch_assoc()['user_id'];
            $sql = "DELETE FROM patients WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $patient_id);
            $stmt->execute();
            $sql = "DELETE FROM users WHERE id = ? AND role = 'patient'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>Patient removed successfully</p>";
            } else {
                echo "<p style='color: red;'>Error removing patient</p>";
            }
        }
    }
}
$conn->close();
?>
</body>
</html>