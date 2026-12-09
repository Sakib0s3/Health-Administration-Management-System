<?php
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/config.php';

$success = "";
$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $name = $_POST['name'];
    if ($role !== 'patient' && $role !== 'doctor') { die('Invalid role'); }
    $password = password_hash($password, PASSWORD_DEFAULT);

    // Check if username exists
    $sql = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "Username already exists";
    } else {
        // Add user
        $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $password, $role);
        $stmt->execute();
        $user_id = $conn->insert_id;

        if ($role == 'patient') {
            $dob = $_POST['dob'];
            $sql = "INSERT INTO patients (user_id, name, dob) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $user_id, $name, $dob);
            if ($stmt->execute()) {
                $success = "Patient registered successfully";
            } else {
                $error = "Error registering patient";
                $conn->query("DELETE FROM users WHERE id = " . (int)$user_id);
            }
        } elseif ($role == 'doctor') {
            $specialty = $_POST['specialty'];
            $permanent_bill = $_POST['permanent_bill'];
            $sql = "INSERT INTO doctors (user_id, name, specialty, permanent_bill) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issd", $user_id, $name, $specialty, $permanent_bill);
            if ($stmt->execute()) {
                $success = "Doctor registered successfully";
            } else {
                $error = "Error registering doctor";
                $conn->query("DELETE FROM users WHERE id = " . (int)$user_id);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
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
            background-image: url('images/4.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-color: rgba(255, 255, 255, 0.9);
            z-index: 0;
        }
        .register-container {
            width: 50%;
            margin-left: 50%;
            background: #FFFFFF;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 0.5px solid #007B82;
            position: relative;
            z-index: 1;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 70vh;
        }
        h2 {
            margin-bottom: 15px;
            color: #00555B;
            font-size: 22px;
            text-align: center;
            padding: 5px 15px;
            background-color: #E6F0F1;
            border-radius: 5px;
            display: inline-block;
        }
        input, select, button {
            padding: 10px;
            margin: 8px 0;
            width: 100%;
            box-sizing: border-box;
            background-color: #F5F9F9;
            border: 1px solid #007B82;
            border-radius: 5px;
            color: #333333;
            font-size: 13px;
        }
        button {
            background: #00555B;
            color: #FFFFFF;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            font-size: 15px;
            transition: background 0.3s;
        }
        button:hover {
            background: #007B82;
        }
        p.success {
            color: #28A745;
            margin: 8px 0;
            font-size: 13px;
            text-align: center;
        }
        p.error {
            color: #DC3545;
            margin: 8px 0;
            font-size: 13px;
            text-align: center;
        }
        a {
            display: inline-block;
            margin-top: 10px;
            color: #00555B;
            text-decoration: none;
            font-size: 13px;
            text-align: center;
        }
        a:hover {
            color: #007B82;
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
            .register-container {
                width: 90%;
                margin-left: 5%;
                margin-top: 200px;
                padding: 15px;
                min-height: auto;
                justify-content: flex-start;
                align-items: stretch;
            }
            input, select, button, p, a {
                font-size: 12px;
            }
            h2 {
                font-size: 20px;
            }
            button {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="left-background"></div>
    <div class="register-container">
        <h2>Register</h2>
        <form action="register.php" method="POST">
            <select name="role" id="role" required onchange="toggleFields()">
                <option value="">Select Role</option>
                <option value="patient">Patient</option>
                <option value="doctor">Doctor</option>
            </select>
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="name" placeholder="Name" required>
            <input type="date" name="dob" id="dob" placeholder="Date of Birth" style="display: none;">
            <input type="text" name="specialty" id="specialty" placeholder="Specialty" style="display: none;">
            <input type="number" name="permanent_bill" id="permanent_bill" placeholder="Permanent Visiting Bill" step="0.01" style="display: none;">
            <button type="submit">Register</button>
        </form>
        <?php if ($success) { ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <a href="index.html">Go to Login</a>
        <?php } elseif ($error) { ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php } else { ?>
            <a href="index.html">Back to Login</a>
        <?php } ?>
        <script>
            function toggleFields() {
                var role = document.getElementById("role").value;
                document.getElementById("dob").style.display = role === "patient" ? "block" : "none";
                document.getElementById("specialty").style.display = role === "doctor" ? "block" : "none";
                document.getElementById("permanent_bill").style.display = role === "doctor" ? "block" : "none";
                document.getElementById("dob").required = role === "patient";
                document.getElementById("specialty").required = role === "doctor";
                document.getElementById("permanent_bill").required = role === "doctor";
            }
        </script>
    </div>
</body>
</html>
<?php
$conn->close();
?>
